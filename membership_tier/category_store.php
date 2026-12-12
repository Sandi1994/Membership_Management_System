<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';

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

    $active = field($data, 'is_active') === '1' ? 1 : 0;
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
                'SELECT category_id, name, new_membership_fee FROM membership_category WHERE category_no = ? FOR UPDATE',
                [$categoryNo]
            )->fetch_assoc();
            if (!$before) {
                throw new DomainException('This membership category is unavailable.');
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

