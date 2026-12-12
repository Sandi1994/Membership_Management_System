<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

function log_entry(mysqli $conn): array
{
    $id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
    $entry = $id ? $conn->execute_query(
        "SELECT a.*, subject.user_no, CONCAT(actor.f_name, ' ', actor.l_name) AS actor_name,
                CONCAT(editor.f_name, ' ', editor.l_name) AS editor_name,
                CONCAT(deleter.f_name, ' ', deleter.l_name) AS deleter_name
         FROM audit_log a JOIN users actor ON actor.user_id = a.logged_by JOIN users subject ON subject.user_id = a.user_id
         LEFT JOIN users editor ON editor.user_id = a.note_updated_by
         LEFT JOIN users deleter ON deleter.user_id = a.deleted_by WHERE a.log_id = ?",
        [$id]
    )->fetch_assoc() : null;
    if (!$entry) {
        http_response_code(404);
        exit('Audit entry unavailable.');
    }
    return $entry;
}

