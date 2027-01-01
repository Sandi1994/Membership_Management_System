<?php

require_once __DIR__ . '/membership.php';

/** Return the public, human-readable payment reference (for example PAY-000002). */
function payment_reference_number(int $paymentId): string
{
    return 'PAY-' . str_pad((string)$paymentId, 6, '0', STR_PAD_LEFT);
}

function start_renewal(mysqli $conn, int $userId, string $note = ''): int
{
    $member = member_record($conn, $userId);
    $terms = membership_terms($conn, $member);
    $current = $terms['current'];
    if (!$current) {
        throw new DomainException('There is no current membership to renew.');
    }
    return start_membership_change($conn, $userId, (int)$current['category_id'], $note);
}

/** Create a renewal (same tier) or upgrade (higher tier) request. */
function start_membership_change(mysqli $conn, int $userId, int $categoryId, string $note = '', string $requestMode = 'standard'): int
{
    if (mb_strlen($note) > 255) {
        throw new DomainException('Enter a note of up to 255 characters.');
    }
    return transaction($conn, function () use ($conn, $userId, $categoryId, $note, $requestMode): int {
        lock_user($conn, $userId);
        $member = member_record($conn, $userId);
        $terms = membership_terms($conn, $member);
        $current = $terms['current'];
        $status = membership_status($current, settings($conn));
        // Same-tier renewals are allowed during Expiring and the configured Grace period.
        // Combined renew-and-upgrade remains available only while Expiring.
        $eligibleStatus = $requestMode === 'upgrade' ? ['Active']
            : ($requestMode === 'renew_upgrade' ? ['Expiring'] : ['Expiring', 'Grace']);
        if (!$current || !in_array($status, $eligibleStatus, true)
            || !$current['tier_active'] || $terms['future'] || $terms['pending'] || open_application($conn, $userId)) {
            throw new DomainException('This membership change is unavailable while another request is open or your membership is not eligible.');
        }
        $tier = $conn->execute_query(
            'SELECT * FROM membership_category WHERE category_id = ? AND is_active = 1 AND is_deleted = 0',
            [$categoryId]
        )->fetch_assoc();
        if (!$tier) {
            throw new DomainException('Choose an available membership tier.');
        }
        $sameTier = (int)$tier['category_id'] === (int)$current['category_id'];
        if (!$sameTier && (int)$tier['tier_rank'] <= (int)$current['tier_rank']) {
            throw new DomainException('You can renew your current tier or upgrade to a higher tier only.');
        }
        if ($requestMode === 'renew_upgrade' && ($sameTier || $status !== 'Expiring')) {
            throw new DomainException('Choose a higher tier to renew and upgrade your membership.');
        }
        if ($requestMode === 'upgrade' && $sameTier) {
            throw new DomainException('Choose a higher tier for an active-membership upgrade.');
        }
        $type = $requestMode === 'renew_upgrade' ? 'Renewal' : ($sameTier ? 'Renewal' : 'Upgrade');
        $annualFee = (string)$tier['new_membership_fee'];
        $currentAnnual = (string)($current['annual_fee_snapshot'] ?? $current['new_membership_fee']);
        $upgradeFee = (string)($tier['upgrade_fee'] ?? decimal_amount(max(0, amount_cents($annualFee) - amount_cents($currentAnnual))));
        $fee = match ($requestMode) {
            'renew_upgrade' => decimal_amount(amount_cents((string)$tier['renewal_fee']) + amount_cents($upgradeFee)),
            'upgrade' => $upgradeFee,
            default => (string)$tier['renewal_fee'],
        };
        $conn->execute_query(
            "INSERT INTO membership_subscription
                (member_id, category_id, s_type, s_status, record_created_date, previous_subscription_id,
                 fee_due, annual_fee_snapshot, request_note)
             VALUES (?, ?, ?, 'Pending', NOW(), ?, ?, ?, ?)",
            [$member['member_id'], $categoryId, $type, $current['subscription_id'], $fee, $annualFee, $note]
        );
        $id = (int)$conn->insert_id;
        audit($conn, $userId, $userId, $type . ' requested', 'membership_subscription', $id, null, 'Pending');
        return $id;
    });
}

function record_payment(mysqli $conn, int $userId, array $posted): int
{
    $subscriptionId = whole_number(field($posted, 'subscription_id'), 1, PHP_INT_MAX);
    $methodId = whole_number(field($posted, 'method_id'), 1, PHP_INT_MAX);
    $reference = field($posted, 'reference');
    if (!$subscriptionId || !$methodId || mb_strlen($reference) > 50) {
        throw new DomainException('Choose a payment method and enter a valid reference of up to 50 characters.');
    }
    $method = $conn->execute_query(
        'SELECT description, requires_proof FROM payment_method WHERE pm_id = ? AND is_deleted = 0', [$methodId]
    )->fetch_assoc();
    if (!$method) {
        throw new DomainException('Choose an available payment method.');
    }
    $isCash = strtolower(trim((string)$method['description'])) === 'cash';
    if ($isCash) {
        // Cash has no bank/transaction reference. Staff will confirm physical receipt.
        $reference = 'CASH';
    } elseif ($reference === '') {
        throw new DomainException('Enter the transaction reference for the selected payment method.');
    }
    if (mb_strlen($reference) > 50) {
        throw new DomainException('Enter a reference of up to 50 characters.');
    }
    $proof = optional_proof('payment_proof', !$isCash && (bool)$method['requires_proof']);

    return transaction($conn, function () use ($conn, $userId, $subscriptionId, $methodId, $reference, $proof): int {
        lock_user($conn, $userId);
        $terms = membership_terms($conn, member_record($conn, $userId));
        $pending = $terms['pending'];
        if (!$pending || (int)$pending['subscription_id'] !== $subscriptionId || $pending['fee_due'] === null) {
            throw new DomainException('The quoted subscription is no longer awaiting payment.');
        }
        if (payment_in_review($conn, $subscriptionId)) {
            throw new DomainException('A payment for this subscription is already awaiting a decision.');
        }

        $conn->execute_query(
            "INSERT INTO payments (subscription_id, pm_id, amount, reference_no, payemnt_date, status,
                    slip_path, mime_type, file_content)
             VALUES (?, ?, ?, ?, NOW(), 'Pending', ?, ?, ?)",
            [$subscriptionId, $methodId, $pending['fee_due'], $reference, ...($proof ?? ['', null, null])]
        );
        return (int)$conn->insert_id;
    });
}

function payment_in_review(mysqli $conn, int $subscriptionId): bool
{
    return (bool)$conn->execute_query(
        "SELECT payment_id FROM payments WHERE subscription_id = ? AND status IN ('Pending','On Hold') LIMIT 1",
        [$subscriptionId]
    )->fetch_assoc();
}

function payment_record(mysqli $conn, int $id): ?array
{
    return $conn->execute_query(
        'SELECT p.payment_id, p.subscription_id, p.pm_id, p.amount, p.reference_no, p.slip_path,
            p.payemnt_date, p.status, p.verified_at, p.verification_notes, p.file_content IS NOT NULL AS has_proof,
            pm.description AS method, s.s_type, s.s_status, s.fee_due, s.member_id, s.category_id,
            s.application_id, s.previous_subscription_id, c.name AS tier,
            m.user_id, u.f_name, u.l_name, u.email, u.user_no,
            CONCAT(v.f_name, " ", v.l_name) AS verifier
         FROM payments p JOIN payment_method pm ON pm.pm_id = p.pm_id
         JOIN membership_subscription s ON s.subscription_id = p.subscription_id
         JOIN membership_category c ON c.category_id = s.category_id
         JOIN members m ON m.member_id = s.member_id JOIN users u ON u.user_id = m.user_id
         LEFT JOIN users v ON v.user_id = p.verified_by
         WHERE p.payment_id = ?',
        [$id]
    )->fetch_assoc();
}

function verify_payment(mysqli $conn, array $staff, int $id, string $decision, string $notes): void
{
    if ((int)$staff['role_id'] !== STAFF || !in_array($decision, ['Success', 'On Hold', 'Decline'], true)) {
        throw new DomainException('Your role cannot make this payment decision.');
    }
    if (mb_strlen($notes) > 255 || ($decision !== 'Success' && $notes === '')) {
        throw new DomainException('Enter a reason of up to 255 characters for a hold or decline.');
    }
    $payment = payment_record($conn, $id);
    if (!$payment) {
        throw new DomainException('Payment unavailable.');
    }
    transaction($conn, function () use ($conn, $staff, $id, $decision, $notes, $payment): void {
        $user = lock_user($conn, (int)$payment['user_id']);
        $payment = payment_record($conn, $id);
        if (!$payment || $payment['s_status'] !== 'Pending'
            || !in_array($payment['status'], ['Pending', 'On Hold'], true) || $payment['status'] === $decision) {
            throw new DomainException('The payment has already moved to another stage.');
        }

        $actor = (int)$staff['user_id'];
        $subscriptionId = (int)$payment['subscription_id'];
        if ($decision === 'Success') {
            if ($payment['fee_due'] === null || $payment['amount'] !== $payment['fee_due']) {
                throw new DomainException('This payment does not match the subscription fee.');
            }
            activate_subscription($conn, $user, $payment, $actor);
            $conn->execute_query(
                'INSERT INTO payment_receipts (payment_id, receipt_no, issued_at, issued_by) VALUES (?, ?, NOW(), ?)',
                [$id, 'RCPT-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT), $actor]
            );
        }

        $conn->execute_query(
            'UPDATE payments SET status = ?, verified_at = NOW(), verified_by = ?, verification_notes = ?
             WHERE payment_id = ?',
            [$decision, $actor, $notes, $id]
        );
        audit($conn, (int)$user['user_id'], $actor, 'Payment decision', 'payments', $id, $payment['status'], $decision);
        $subject = $decision === 'Success' ? 'Membership ' . strtolower($payment['s_type']) . ' payment verified' :
            'Membership payment ' . strtolower($decision === 'Decline' ? 'declined' : $decision);
        $message = $decision === 'Success'
            ? 'Your payment was verified. Sign in to see your membership period, receipt and certificate.'
            : "Payment #$id for {$payment['tier']} was marked $decision. $notes";
        $event = match ($decision) {
            'On Hold' => 'Payment On Hold',
            'Decline' => 'Payment Declined',
            default => match ($payment['s_type']) {
                'Renewal' => 'Membership Renewed',
                'Upgrade' => 'Membership Upgrade',
                'Reactivation' => 'Membership Reactivated',
                default => 'Payment Success',
            },
        };
        notify_member($conn, $user, "payment:$id:$decision", $subject, $message, $subscriptionId, $id, event: $event);
    });
}

function activate_subscription(mysqli $conn, array $user, array $payment, int $actor): void
{
    $member = member_record($conn, (int)$user['user_id']);
    $terms = membership_terms($conn, $member);
    $current = $terms['current'];
    $status = membership_status($current, settings($conn));
    $id = (int)$payment['subscription_id'];
    $type = $payment['s_type'];
    if ($terms['future'] || (int)($terms['pending']['subscription_id'] ?? 0) !== $id
        || (int)($payment['previous_subscription_id'] ?? 0) !== (int)($current['subscription_id'] ?? 0)
        || ($type === 'Upgrade' && !in_array($status, ['Active', 'Expiring', 'Grace'], true))) {
        throw new DomainException('The membership period has changed. Review this payment before recording a decision.');
    }

    $start = local_day();
    if (in_array($type, ['Renewal', 'Renewal & Upgrade'], true)) {
        $start = (new DateTimeImmutable(substr($current['end_date'], 0, 10)))->modify('+1 day');
    }
    $end = $type === 'Upgrade' ? new DateTimeImmutable(substr($current['end_date'], 0, 10))
        : $start->modify('+1 year')->modify('-1 day');
    if ($end < local_day()) {
        throw new DomainException('The requested period has ended. Start a new membership request after resolving this payment.');
    }

    $memberId = (int)$member['member_id'];
    $memberNo = $member['membership_no'] ?? (200000 + $memberId);
    $conn->execute_query(
        'UPDATE members SET membership_no = ?, joined_date = COALESCE(joined_date, NOW()),
            f_name = ?, l_name = ?, email = ? WHERE member_id = ?',
        [$memberNo, $user['f_name'], $user['l_name'], $user['email'], $memberId]
    );
    if ($payment['application_id']) {
        $conn->execute_query(
            'UPDATE members m JOIN membership_application a ON a.application_id = ?
             SET m.title = a.title, m.dob = a.dob, m.address = a.address, m.city = a.city,
                 m.phone = a.phone, m.profession = a.profession, m.organisation = a.organisation, m.gender = a.gender
             WHERE m.member_id = ?',
            [$payment['application_id'], $memberId]
        );
    }
    if ($type === 'Upgrade') {
        $conn->execute_query(
            "UPDATE membership_subscription SET s_status = 'Inactive' WHERE subscription_id = ?",
            [$current['subscription_id']]
        );
    }
    $conn->execute_query(
        "UPDATE membership_subscription SET s_status = 'Active', start_date = ?, end_date = ? WHERE subscription_id = ?",
        [$start->format('Y-m-d'), $end->format('Y-m-d'), $id]
    );
    $conn->execute_query('UPDATE users SET role_id = ? WHERE user_id = ? AND role_id = ?',
        [MEMBER, $user['user_id'], NON_MEMBER]);
    $conn->execute_query(
        'INSERT INTO membership_certificates (subscription_id, certificate_no, member_name, tier_name, issued_at, issued_by)
         VALUES (?, ?, ?, ?, NOW(), ?)',
        [$id, 'CERT-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT),
         trim($user['f_name'] . ' ' . $user['l_name']), $payment['tier'], $actor]
    );
    audit($conn, (int)$user['user_id'], $actor, 'Subscription verified', 'membership_subscription', $id,
        'Pending', ($start > local_day() ? 'Scheduled' : 'Active'));
}

function close_request(mysqli $conn, int $userId, bool $cancelMembership,
    ?int $applicationId = null, ?int $subscriptionId = null, ?int $actorId = null): void
{
    transaction($conn, function () use ($conn, $userId, $cancelMembership, $applicationId, $subscriptionId, $actorId): void {
        $user = lock_user($conn, $userId);
        $terms = membership_terms($conn, member_record($conn, $userId));
        $app = open_application($conn, $userId);
        $pendingId = (int)($terms['pending']['subscription_id'] ?? 0);
        $status = membership_status($terms['current'], settings($conn));
        if (($applicationId !== null && (int)($app['application_id'] ?? 0) !== $applicationId)
            || ($subscriptionId !== null && $pendingId !== $subscriptionId)) {
            throw new DomainException('This request is no longer available to withdraw.');
        }
        if ($cancelMembership && !in_array($status, ['Active', 'Expiring', 'Grace'], true)) {
            throw new DomainException('There is no current membership to cancel.');
        }
        if (!$cancelMembership && !$app && !$pendingId) {
            throw new DomainException('There is no open request to withdraw.');
        }
        if ($pendingId && payment_in_review($conn, $pendingId)) {
            throw new DomainException('Wait for staff to decide your submitted payment before closing this request.');
        }
        if ($app) {
            $conn->execute_query(
                "UPDATE membership_application SET m_status = 'Withdrawn' WHERE application_id = ?",
                [$app['application_id']]
            );
            audit($conn, $userId, $actorId ?? $userId, 'Application withdrawn', 'membership_application',
                (int)$app['application_id'], $app['m_status'], 'Withdrawn');
        }
        if ($pendingId) {
            $conn->execute_query(
                "UPDATE membership_subscription SET s_status = 'Cancelled', cancelled_at = NOW() WHERE subscription_id = ?",
                [$pendingId]
            );
            audit($conn, $userId, $actorId ?? $userId, 'Subscription withdrawn', 'membership_subscription', $pendingId, 'Pending', 'Cancelled');
        }
        if ($cancelMembership) {
            $currentId = (int)$terms['current']['subscription_id'];
            $futureId = $terms['future']['subscription_id'] ?? null;
            $conn->execute_query(
                "UPDATE membership_subscription SET s_status = 'Cancelled', cancelled_at = NOW() WHERE subscription_id IN (?, ?)",
                [$currentId, $futureId]
            );
            $conn->execute_query('UPDATE users SET role_id = ? WHERE user_id = ? AND role_id = ?', [NON_MEMBER, $userId, MEMBER]);
            audit($conn, $userId, $actorId ?? $userId, 'Membership cancelled', 'membership_subscription', $currentId, $status, 'Cancelled');
            notify_member($conn, $user, "subscription:$currentId:cancelled", 'Membership cancelled',
                'Your membership was cancelled. Sign in to view your history or apply again.', $currentId, event: 'Membership Cancelled');
        }
    });
}

function update_payment_record(mysqli $conn, int $userId, int $paymentId, array $data): void
{
    transaction($conn, function () use ($conn, $userId, $paymentId, $data): void {
        lock_user($conn, $userId);
        $old = payment_record($conn, $paymentId);
        if (!$old || (int)$old['user_id'] !== $userId || $old['s_status'] !== 'Pending'
            || !in_array($old['status'], ['Pending', 'On Hold'], true)) {
            throw new DomainException('This payment is no longer available for changes.');
        }

        $methodId = whole_number(field($data, 'method_id'), 1, PHP_INT_MAX);
        $reference = field($data, 'reference');
        $method = $methodId
            ? $conn->execute_query('SELECT description, requires_proof FROM payment_method WHERE pm_id = ? AND is_deleted = 0', [$methodId])->fetch_assoc()
            : null;
        if (!$method) {
            throw new DomainException('Choose an available payment method.');
        }
        $isCash = strtolower(trim((string)$method['description'])) === 'cash';
        if ($isCash) {
            $reference = 'CASH';
        } elseif ($reference === '' || strtoupper($reference) === 'CASH') {
            throw new DomainException('Enter the transaction reference for the selected payment method.');
        }
        if (mb_strlen($reference) > 50) {
            throw new DomainException('Enter a reference of up to 50 characters.');
        }

        $sameMethod = $methodId === (int)$old['pm_id'];
        $proof = optional_proof('payment_proof', !$isCash && (bool)$method['requires_proof'] && !($sameMethod && $old['has_proof']));
        if ($proof || !$sameMethod) {
            $conn->execute_query(
                'UPDATE payments SET slip_path = ?, mime_type = ?, file_content = ? WHERE payment_id = ?',
                [...($proof ?? ['', null, null]), $paymentId]
            );
        }
        $conn->execute_query(
            "UPDATE payments SET pm_id = ?, reference_no = ?, status = 'Pending',
                verified_by = NULL, verified_at = NULL, verification_notes = '' WHERE payment_id = ?",
            [$methodId, $reference, $paymentId]
        );
        audit($conn, $userId, $userId, 'Payment details edited', 'payments', $paymentId, $old['status'], 'Pending');
    });
}

function withdraw_payment_record(mysqli $conn, int $userId, int $paymentId): void
{
    transaction($conn, function () use ($conn, $userId, $paymentId): void {
        lock_user($conn, $userId);
        $old = payment_record($conn, $paymentId);
        if (!$old || (int)$old['user_id'] !== $userId || $old['s_status'] !== 'Pending'
            || !in_array($old['status'], ['Pending', 'On Hold'], true)) {
            throw new DomainException('This payment is no longer available to withdraw.');
        }
        $conn->execute_query("UPDATE payments SET status = 'Withdrawn' WHERE payment_id = ?", [$paymentId]);
        audit($conn, $userId, $userId, 'Payment withdrawn', 'payments', $paymentId, $old['status'], 'Withdrawn');
    });
}

