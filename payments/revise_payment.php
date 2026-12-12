<?php

require_once __DIR__ . '/../includes/payments.php';

function revise_payment(mysqli $conn, int $userId, int $paymentId, ?array $data): void
{
    transaction($conn, function () use ($conn, $userId, $paymentId, $data): void {
        lock_user($conn, $userId);
        $old = payment_record($conn, $paymentId);
        if (!$old || (int)$old['user_id'] !== $userId || $old['s_status'] !== 'Pending' ||
            !in_array($old['status'], ['Pending', 'On Hold'], true)) {
            throw new DomainException('This payment is no longer available for changes.');
        }

        if ($data === null) {
            $conn->execute_query("UPDATE payments SET status = 'Withdrawn' WHERE payment_id = ?", [$paymentId]);
            audit($conn, $userId, $userId, 'Payment withdrawn', 'payments', $paymentId, $old['status'], 'Withdrawn');
            return;
        }

        $methodId = whole_number(field($data, 'method_id'), 1, PHP_INT_MAX);
        $reference = field($data, 'reference');
        $method = $methodId ? $conn->execute_query('SELECT requires_proof FROM payment_method WHERE pm_id = ?', [$methodId])->fetch_assoc() : null;
        if (!$method || $reference === '' || mb_strlen($reference) > 50) {
            throw new DomainException('Choose a payment method and enter a reference of up to 50 characters.');
        }
        $sameMethod = $methodId === (int)$old['pm_id'];
        $proof = optional_proof('payment_proof', (bool)$method['requires_proof'] && !($sameMethod && $old['has_proof']));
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

