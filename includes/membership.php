<?php

require_once __DIR__ . '/forms.php';

const QUALIFICATIONS = [
    0 => 'No formal finance qualification',
    1 => 'Currently studying finance',
    2 => 'Finance diploma',
    3 => 'Finance degree or professional qualification',
];
const TRACKS = [
    'Student' => 'Finance student',
    'Related' => 'Work connected to finance (for example, law or IT)',
    'Finance' => 'Working directly in finance',
    'Other' => 'Other',
];

function transaction(mysqli $conn, callable $save): mixed
{
    $conn->begin_transaction();
    try {
        $result = $save();
        $conn->commit();
        return $result;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

function lock_user(mysqli $conn, int $userId): array
{
    $user = $conn->execute_query(
        'SELECT * FROM users WHERE user_id = ? AND is_active = 1 AND is_deleted = 0 FOR UPDATE',
        [$userId]
    )->fetch_assoc();
    if (!$user) {
        throw new DomainException('This account is unavailable.');
    }
    return $user;
}


/** Return a readable application reference without adding a database column. */
function application_reference(int $applicationId): string
{
    return 'APP-' . str_pad((string)$applicationId, 6, '0', STR_PAD_LEFT);
}

function notify_member(mysqli $conn, array $user, string $notificationUniqueKey, string $subject, string $body,
    ?int $subscription = null, ?int $payment = null, ?int $reminderDays = null, ?string $event = null): bool
{
    $template = $event ? $conn->execute_query(
        'SELECT et_id, et_title, et_body FROM email_template WHERE active_event = ?', [$event]
    )->fetch_assoc() : null;
    if ($template) {
        $tokens = [
            '{first_name}' => $user['f_name'] ?? '',
            '{last_name}' => $user['l_name'] ?? '',
            '{membership_tier}' => $user['tier'] ?? '',
            '{end_date}' => !empty($user['end_date']) ? date_label($user['end_date']) : '',
            '{details}' => $body,
        ];
        $subject = $template['et_title'];
        $body = strtr($template['et_body'], $tokens);
    }
    $identity = $conn->execute_query(
        'SELECT user_no, f_name, l_name FROM users WHERE user_id = ?', [(int)$user['user_id']]
    )->fetch_assoc();
    if (!$identity) {
        throw new DomainException('The email recipient account is unavailable.');
    }
    $conn->execute_query(
        "INSERT INTO email_archive
            (et_id, user_id, original_user_id, original_user_no, original_user_name,
             subscription_id, payment_id, recipeint_email, delivery_status,
             subject_line, message_body, notification_unique_key, reminder_days)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE email_id = email_id",
        [$template['et_id'] ?? null, $user['user_id'], $user['user_id'], $identity['user_no'],
            trim($identity['f_name'] . ' ' . $identity['l_name']), $subscription, $payment,
            $user['email'], $subject, $body, $notificationUniqueKey, $reminderDays]
    );
    return $conn->affected_rows === 1;
}

function settings(mysqli $conn): array
{
    return $conn->query('SELECT * FROM membership_settings WHERE setting_id = 1')->fetch_assoc();
}

function category_by_number(mysqli $conn, int $number): ?array
{
    return $conn->execute_query('SELECT * FROM membership_category WHERE category_no = ?', [$number])->fetch_assoc();
}

function save_category(mysqli $conn, int $managerId, array $data, ?int $categoryNo = null): int
{
    $name = field($data, 'name');
    $notes = field($data, 'eligibility_notes');
    $track = field($data, 'required_track');
    $qualification = whole_number(field($data, 'min_qualification'), 0, 3);
    $experience = whole_number(field($data, 'min_years'), 0, 80);
    $rank = whole_number(field($data, 'tier_rank'), 0, 1000);
    $new = field($data, 'new_membership_fee');
    $joining = field($data, 'joining_fee') ?: '0.00';
    $renewal = field($data, 'renewal_fee');
    $upgrade = field($data, 'upgrade_fee');
    $fees = $upgrade === '' ? [$new, $joining, $renewal] : [$new, $joining, $renewal, $upgrade];

    foreach ($fees as $fee) {
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $fee)) {
            throw new DomainException('Enter valid non-negative fees with up to two decimal places.');
        }
    }
    if ($name === '' || mb_strlen($name) > 255 || mb_strlen($notes) > 500 ||
        !in_array($track, ['Any', 'Student', 'Related', 'Finance'], true) ||
        $qualification === null || $experience === null || $rank === null ||
        amount_cents($new) + amount_cents($joining) > 9999999999) {
        throw new DomainException('Check the category name, fee total and eligibility fields.');
    }

    $active = $categoryNo === null ? 1 : (field($data, 'is_active') === '1' ? 1 : 0);
    $evidence = field($data, 'evidence_required') === '1' ? 1 : 0;
    $values = [$name, $new, $joining, $renewal, $upgrade === '' ? null : $upgrade, $notes,
        $active, $evidence, $track, $qualification, $experience, $rank];

    return transaction($conn, function () use ($conn, $managerId, $categoryNo, $name, $new, $values): int {
        $oldFee = null;
        if ($categoryNo === null) {
            $conn->execute_query(
                'INSERT INTO membership_category (name, new_membership_fee, joining_fee, renewal_fee, upgrade_fee,
                    eligibility_notes, is_active, evidence_required, required_track, min_qualification, min_years, tier_rank)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                $values
            );
            $id = (int)$conn->insert_id;
            $categoryNo = 300000 + $id;
            $conn->execute_query('UPDATE membership_category SET category_no = ? WHERE category_id = ?', [$categoryNo, $id]);
        } else {
            $before = $conn->execute_query(
                'SELECT category_id, name, new_membership_fee, is_deleted FROM membership_category WHERE category_no = ? FOR UPDATE',
                [$categoryNo]
            )->fetch_assoc();
            if (!$before) {
                throw new DomainException('This membership category is unavailable.');
            }
            if ((bool)$before['is_deleted']) {
                throw new DomainException('Restore this tier before editing it.');
            }
            $id = (int)$before['category_id'];
            $oldFee = mb_substr($before['name'] . ' / ' . money($before['new_membership_fee']), 0, 255);
            $conn->execute_query(
                'UPDATE membership_category SET name = ?, new_membership_fee = ?, joining_fee = ?, renewal_fee = ?,
                    upgrade_fee = ?, eligibility_notes = ?, is_active = ?, evidence_required = ?, required_track = ?,
                    min_qualification = ?, min_years = ?, tier_rank = ? WHERE category_id = ?',
                [...$values, $id]
            );
        }
        audit($conn, $managerId, $managerId, $oldFee === null ? 'Tier added' : 'Tier updated',
            'membership_category', $id, $oldFee, mb_substr($name . ' / ' . money($new), 0, 255));
        return $categoryNo;
    });
}

function active_tiers(mysqli $conn): array
{
    return $conn->query(
        'SELECT * FROM membership_category WHERE is_active = 1 AND is_deleted = 0 ORDER BY tier_rank, name'
    )->fetch_all(MYSQLI_ASSOC);
}

function member_record(mysqli $conn, int $userId): ?array
{
    return $conn->execute_query('SELECT * FROM members WHERE user_id = ?', [$userId])->fetch_assoc();
}

function membership_terms(mysqli $conn, ?array $member): array
{
    $terms = ['current' => null, 'future' => null, 'pending' => null];
    if (!$member) {
        return $terms;
    }

    $result = $conn->execute_query(
        "SELECT s.*, c.name AS tier, c.tier_rank, c.new_membership_fee, c.renewal_fee, c.is_active AS tier_active
         FROM membership_subscription s JOIN membership_category c ON c.category_id = s.category_id
         WHERE s.member_id = ? AND s.s_status <> 'Inactive'
           AND (s.cancelled_at IS NULL OR s.start_date IS NULL OR DATE(s.cancelled_at) >= DATE(s.start_date))
         ORDER BY s.start_date DESC, s.subscription_id DESC",
        [$member['member_id']]
    );
    $today = local_day()->format('Y-m-d');
    while ($term = $result->fetch_assoc()) {
        if ($term['s_status'] === 'Pending') {
            $terms['pending'] ??= $term;
        } elseif ($term['start_date'] && substr($term['start_date'], 0, 10) <= $today) {
            $terms['current'] ??= $term;
        } elseif ($term['start_date'] && $term['s_status'] === 'Active') {
            $terms['future'] ??= $term;
        }
    }
    return $terms;
}

function membership_status(?array $term, array $settings): string
{
    if (!$term) {
        return 'Non-member';
    }
    if (in_array($term['s_status'], ['Cancelled', 'Lapsed', 'Inactive', 'Pending'], true)) {
        return $term['s_status'];
    }

    $today = local_day();
    if ($term['start_date'] && new DateTimeImmutable(substr($term['start_date'], 0, 10)) > $today) {
        return 'Scheduled';
    }
    if (!$term['end_date'] || !valid_day(substr($term['end_date'], 0, 10))) {
        return 'Lapsed';
    }
    $end = new DateTimeImmutable(substr($term['end_date'], 0, 10));
    $daysRemaining = (int)$today->diff($end)->format('%r%a');
    if ($daysRemaining >= 0) {
        return $daysRemaining <= (int)$settings['first_reminder'] ? 'Expiring' : 'Active';
    }
    return -$daysRemaining <= (int)$settings['grace_days'] ? 'Grace' : 'Lapsed';
}

function open_application(mysqli $conn, int $userId): ?array
{
    return $conn->execute_query(
        "SELECT a.*, c.name AS tier
         FROM membership_application a
         JOIN membership_category c ON c.category_id = a.m_category_id
         LEFT JOIN membership_subscription s ON s.application_id = a.application_id
         LEFT JOIN payments p ON p.payment_id = (
             SELECT MAX(p2.payment_id)
             FROM payments p2
             WHERE p2.subscription_id = s.subscription_id
         )
         WHERE a.user_id = ?
           AND (
               a.m_status = 'Pending'
               OR (a.m_status = 'Checked' AND COALESCE(p.status, '') <> 'Success'
                   AND COALESCE(s.s_status, '') <> 'Active')
               OR (a.m_status = 'Approved'
                   AND (s.subscription_id IS NULL OR s.s_status = 'Pending'))
           )
         ORDER BY a.application_id DESC
         LIMIT 1",
        [$userId]
    )->fetch_assoc();
}

function allowed_request(array $terms, string $status): ?string
{
    if ($terms['pending'] || $terms['future']) {
        return null;
    }
    return match ($status) {
        'Non-member', 'Cancelled' => 'New',
        'Active', 'Expiring' => 'Upgrade',
        'Lapsed' => 'Reactivation',
        default => null,
    };
}

function eligible_tiers(mysqli $conn, string $type, ?array $current): array
{
    return array_values(array_filter(active_tiers($conn), static function (array $tier) use ($type, $current): bool {
        return $type !== 'Upgrade' || (int)$tier['tier_rank'] > (int)$current['tier_rank'];
    }));
}

function amount_cents(string $amount): int
{
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
    return (int)$whole * 100 + (int)str_pad($fraction, 2, '0');
}

function decimal_amount(int $cents): string
{
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

function submit_application(mysqli $conn, int $userId, array $data, ?int $applicationId = null): int
{
    $tierId = whole_number(field($data, 'tier_id'), 1, PHP_INT_MAX);
    $qualification = whole_number(field($data, 'qualification_level'), 0, 3);
    $years = whole_number(field($data, 'years'), 0, 80);
    $track = field($data, 'track');
    $qualificationDetails = field($data, 'qualification_details');
    $dob = field($data, 'dob');
    $details = [];
    foreach (['address' => 255, 'city' => 255, 'phone' => 30, 'profession' => 255] as $key => $limit) {
        $details[$key] = field($data, $key);
        if ($details[$key] === '' || mb_strlen($details[$key]) > $limit) {
            throw new DomainException('Complete your address, city, telephone and profession.');
        }
    }
    $localPhone = preg_replace('/\D+/', '', $details['phone']);
    if (!preg_match('/^0[0-9]{9}$/D', $localPhone)) {
        throw new DomainException('Enter a Sri Lankan telephone number as 10 digits starting with 0, for example 0712345678.');
    }
    $details['phone'] = '+94' . substr($localPhone, 1);
    $title = field($data, 'title');
    $organisation = field($data, 'organisation');
    $gender = field($data, 'gender');
    if ($tierId === null || $qualification === null || $years === null || !isset(TRACKS[$track]) ||
        !valid_day($dob) || $dob < '1900-01-01' || $dob > local_day()->format('Y-m-d') ||
        mb_strlen($qualificationDetails) > 255 || mb_strlen($title) > 100 ||
        mb_strlen($organisation) > 255 || mb_strlen($gender) > 255) {
        throw new DomainException('Choose a tier and enter a valid date of birth, qualification and years of experience.');
    }
    if ($qualification > 0 && $qualificationDetails === '') {
        throw new DomainException('Enter the name of your course or qualification and its institution.');
    }

    return transaction($conn, function () use (
        $conn, $userId, $tierId, $qualification, $years, $track, $qualificationDetails, $dob,
        $details, $title, $organisation, $gender, $applicationId
    ): int {
        $user = lock_user($conn, $userId);
        if (!in_array((int)$user['role_id'], [NON_MEMBER, MEMBER], true)) {
            throw new DomainException('This account cannot apply for membership.');
        }
        $member = member_record($conn, $userId);
        $terms = membership_terms($conn, $member);
        $type = allowed_request($terms, membership_status($terms['current'], settings($conn)));
        $existing = open_application($conn, $userId);
        if (!$type || ($applicationId === null && $existing)) {
            throw new DomainException('Finish or withdraw your current request before starting another.');
        }
        if ($applicationId !== null && (!$existing || (int)$existing['application_id'] !== $applicationId ||
            $existing['m_status'] !== 'Pending' || $existing['request_type'] !== $type)) {
            throw new DomainException('This application is no longer available to edit.');
        }

        $tier = $conn->execute_query(
            'SELECT * FROM membership_category WHERE category_id = ? AND is_active = 1 AND is_deleted = 0',
            [$tierId]
        )->fetch_assoc();
        if (!$tier || ($type === 'Upgrade' && (int)$tier['tier_rank'] <= (int)$terms['current']['tier_rank'])) {
            throw new DomainException('Choose an available tier for this request.');
        }
        // Store the automatic eligibility outcome instead of blocking the request.
        // 1 = Passed; 0 = Failed. Staff can review applications that do not meet the criteria.
        $eligibilityResult = ($tier['required_track'] === 'Any' || $tier['required_track'] === $track)
            && $qualification >= (int)$tier['min_qualification']
            && $years >= (int)$tier['min_years'] ? 1 : 0;
        // Existing supporting evidence belongs to the application, not to a particular
        // tier. Keep it when the applicant edits details or changes tiers. A new upload
        // is required only when the selected tier requires evidence and none exists.
        $keepEvidence = $applicationId !== null && $conn->execute_query(
            'SELECT doc_id FROM application_documents WHERE application_id = ? AND is_deleted = 0 AND file_content IS NOT NULL LIMIT 1',
            [$applicationId]
        )->fetch_assoc();
        $proof = optional_proof('proof', (bool)$tier['evidence_required'] && !$keepEvidence);

        $annualFee = $tier['new_membership_fee'];
        $fee = $annualFee;
        if ($type === 'New' && empty($member['membership_no'])) {
            $fee = decimal_amount(amount_cents($annualFee) + amount_cents($tier['joining_fee']));
        } elseif ($type === 'Upgrade') {
            $currentFee = $terms['current']['annual_fee_snapshot'] ?? $terms['current']['new_membership_fee'];
            $fee = $tier['upgrade_fee'] ?? decimal_amount(max(0, amount_cents($annualFee) - amount_cents($currentFee)));
        }
        if ($sameTier && $existing['quoted_fee'] !== null) {
            $fee = $existing['quoted_fee'];
            $annualFee = $existing['annual_fee_snapshot'] ?? $annualFee;
        }

        $qualificationText = $qualificationDetails ?: QUALIFICATIONS[$qualification];
        $values = [$qualificationText, $years, $qualification, $track, $title, $dob, $details['address'],
            $details['city'], $details['phone'], $details['profession'], $organisation, $gender, $fee, $annualFee];
        if ($applicationId !== null) {
            $conn->execute_query(
                "UPDATE membership_application SET m_category_id = ?, eligibility_result = ?, qualification = ?,
                    industry_experience = ?, qualification_level = ?, professional_track = ?, title = ?, dob = ?,
                    address = ?, city = ?, phone = ?, profession = ?, organisation = ?, gender = ?, quoted_fee = ?,
                    annual_fee_snapshot = ? WHERE application_id = ?",
                [$tierId, $eligibilityResult, ...$values, $applicationId]
            );
            $id = $applicationId;
            // Only archive the previous attachment when the applicant uploads
            // a replacement. Changing the tier or editing other fields must not
            // remove the existing supporting evidence.
            if ($proof) {
                $conn->execute_query('UPDATE application_documents SET is_deleted = 1 WHERE application_id = ? AND is_deleted = 0', [$id]);
            }
            audit($conn, $userId, $userId, 'Application edited', 'membership_application', $id, 'Pending', 'Pending');
        } else {
            $conn->execute_query(
                "INSERT INTO membership_application
                 (member_id, user_id, m_category_id, m_status, submitted_date, request_type, eligibility_result,
                  qualification, industry_experience, qualification_level, professional_track, title, dob, address,
                  city, phone, profession, organisation, gender, quoted_fee, annual_fee_snapshot)
                 VALUES (?, ?, ?, 'Pending', NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$member['member_id'] ?? null, $userId, $tierId, $type, $eligibilityResult, ...$values]
            );
            $id = (int)$conn->insert_id;
        }
        if ($proof) {
            $conn->execute_query(
                "INSERT INTO application_documents
                 (application_id, doc_type, file_path, uploaded_date, mime_type, file_content)
                 VALUES (?, 'Eligibility evidence', ?, NOW(), ?, ?)",
                [$id, ...$proof]
            );
        }
        if ($applicationId === null) {
            $reference = application_reference($id);

            notify_member(
                $conn,
                $user,
                'application:' . $id . ':submitted',
                'Membership application received',
                "Your application reference number is {$reference}.\n\n"
                . "Your application for {$tier['name']} was received and is awaiting staff review.",
                event: 'Member Application Submitted'
            );
        }
        return $id;
    });
}

function application_record(mysqli $conn, int $id): ?array
{
    return $conn->execute_query(
        'SELECT a.*, u.f_name, u.l_name, u.user_no, u.email, c.name AS tier,
                CONCAT(checker.f_name, " ", checker.l_name) AS checker_name,
                CONCAT(activator.f_name, " ", activator.l_name) AS activator_name,
                s.s_status AS payment_stage, s.subscription_id,
                p.payment_id, p.status AS payment_status, p.payemnt_date AS payment_submitted_at,
                p.verified_at AS payment_verified_at, p.verification_notes AS payment_notes,
                CONCAT(verifier.f_name, " ", verifier.l_name) AS payment_verifier
         FROM membership_application a JOIN users u ON u.user_id = a.user_id
         JOIN membership_category c ON c.category_id = a.m_category_id
         LEFT JOIN users checker ON checker.user_id = a.checked_by
         LEFT JOIN users activator ON activator.user_id = a.approved_by
         LEFT JOIN membership_subscription s ON s.application_id = a.application_id
         LEFT JOIN payments p ON p.payment_id = (
             SELECT MAX(p2.payment_id) FROM payments p2 WHERE p2.subscription_id = s.subscription_id
         )
         LEFT JOIN users verifier ON verifier.user_id = p.verified_by
         WHERE a.application_id = ?',
        [$id]
    )->fetch_assoc();
}

/** Membership Ops normally reviews applications; Membership Manager also has full access. Payment verification activates membership. */
function decide_application(mysqli $conn, array $account, int $id, string $action, string $notes): void
{
    if (!in_array((int)$account['role_id'], [STAFF, MANAGER], true) ||
        !in_array($action, ['approve', 'reject'], true)) {
        throw new DomainException('You are not authorised to make this application decision.');
    }
    if (mb_strlen($notes) > 255 || ($action === 'reject' && trim($notes) === '')) {
        throw new DomainException('Enter a reason for rejection of up to 255 characters.');
    }
    $app = application_record($conn, $id);
    if (!$app) {
        throw new DomainException('Application unavailable.');
    }

    transaction($conn, function () use ($conn, $account, $id, $action, $notes, $app): void {
        $user = lock_user($conn, (int)$app['user_id']);
        $app = application_record($conn, $id);
        if (!$app || $app['m_status'] !== 'Pending') {
            throw new DomainException('Only applications awaiting staff review can be decided.');
        }
        $actorId = (int)$account['user_id'];
        $status = $action === 'approve' ? 'Checked' : 'Rejected';

        if ($action === 'approve') {
            prepare_approved_subscription($conn, $app, $user);
        }
        $conn->execute_query(
            "UPDATE membership_application
             SET m_status = ?, checked_by = ?, checked_date = NOW(), check_notes = ?,
                 remarks = ? WHERE application_id = ?",
            [
                $status,
                $actorId,
                $action === 'reject' ? '' : $notes,
                $action === 'reject' ? $notes : '',
                $id
            ]
        );

        $reference = application_reference((int)$app['application_id']);
        $body = "Application reference: {$reference}\n"
            . "Membership tier: {$app['tier']}";

        if ($action === 'reject') {
            $body .= "\n\nYour membership application has been reviewed by our Membership Team. "
                . "Unfortunately, we are unable to approve it at this time."
                . "\n\nReason for rejection: {$notes}"
                . "\n\nPlease review the reason above. If you believe there has been a misunderstanding "
                . "or would like further clarification, please contact the Membership Team.";
        }

        notify_member(
            $conn,
            $user,
            'application:' . $id . ':' . $action,
            $action === 'approve'
                ? 'Membership application approved for payment'
                : 'Membership application rejected',
            $body,
            event: $action === 'approve'
                ? 'Member Application Approved'
                : 'Member Application Rejected'
        );

        audit($conn, (int)$user['user_id'], $actorId,
            $action === 'approve' ? 'Application approved for payment' : 'Application rejected',
            'membership_application', $id, 'Pending', $status);
    });
}

function prepare_approved_subscription(mysqli $conn, array $app, array $user): void
{
    $member = member_record($conn, (int)$user['user_id']);
    $terms = membership_terms($conn, $member);
    if ($app['quoted_fee'] === null || !$app['dob']) {
        throw new DomainException('Ask the applicant to submit a new application with complete details.');
    }
    $current = $terms['current'];
    $status = membership_status($current, settings($conn));
    if (allowed_request($terms, $status) !== $app['request_type']) {
        throw new DomainException('The applicant’s membership status has changed. Return a decision with the reason.');
    }

    if (!$member) {
        $conn->execute_query(
            'INSERT INTO members (user_id, title, f_name, l_name, dob, address, city, email, profession, organisation, gender, phone)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $user['user_id'], $app['title'], $user['f_name'], $user['l_name'], $app['dob'], $app['address'],
                $app['city'], $user['email'], $app['profession'], $app['organisation'], $app['gender'], $app['phone'],
            ]
        );
        $memberId = (int)$conn->insert_id;
    } else {
        $memberId = (int)$member['member_id'];
    }

    $conn->execute_query(
        "INSERT INTO membership_subscription
         (member_id, category_id, s_type, s_status, record_created_date, application_id, previous_subscription_id,
          fee_due, annual_fee_snapshot)
         VALUES (?, ?, ?, 'Pending', NOW(), ?, ?, ?, ?)",
        [
            $memberId, $app['m_category_id'], $app['request_type'], $app['application_id'],
            $current['subscription_id'] ?? null, $app['quoted_fee'], $app['annual_fee_snapshot'],
        ]
    );
    $conn->execute_query(
        'UPDATE membership_application SET member_id = ? WHERE application_id = ?',
        [$memberId, $app['application_id']]
    );
}

