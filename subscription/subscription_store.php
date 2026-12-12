<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

function subscription_record(mysqli $conn, int $id): ?array
{
    return $conn->execute_query(
        "SELECT s.*, c.name AS tier, m.membership_no, m.user_id, CONCAT(u.f_name, ' ', u.l_name) AS member_name
         FROM membership_subscription s JOIN members m ON m.member_id = s.member_id
         JOIN users u ON u.user_id = m.user_id JOIN membership_category c ON c.category_id = s.category_id
         WHERE s.subscription_id = ?",
        [$id]
    )->fetch_assoc();
}

function subscription_for_account(mysqli $conn, array $account, bool $office): array
{
    $id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
    $term = $id ? subscription_record($conn, $id) : null;
    if (!$term || (!$office && (int)$term['user_id'] !== (int)$account['user_id'])) {
        http_response_code(404);
        exit('Subscription unavailable.');
    }
    return $term;
}

