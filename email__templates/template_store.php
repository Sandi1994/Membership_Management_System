<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

const TEMPLATE_EVENTS = [
    'Member Registration', 'Member Application Submitted', 'Member Application Approved',
    'Member Application Rejected', 'Payment Success', 'Payment Declined', 'Payment On Hold',
    'Membership Renewed', 'Membership Upgrade', 'Membership Reactivated', 'Membership Cancelled',
    'Renewal Reminder',
];

function find_template(mysqli $conn): array
{
    $id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
    $record = $id ? $conn->execute_query('SELECT * FROM email_template WHERE et_id = ?', [$id])->fetch_assoc() : null;
    if (!$record) {
        http_response_code(404);
        exit('Email template unavailable.');
    }
    return $record;
}

function template_write_error(Throwable $error): string
{
    return $error instanceof mysqli_sql_exception && $error->getCode() === 1062
        ? 'An active template already exists for this event. Delete it before activating another.'
        : request_error($error);
}

