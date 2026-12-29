<?php

const NON_MEMBER = 1;
const MEMBER = 2;
const MANAGER = 3;
const STAFF = 4;

function current_account(mysqli $conn): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $userId = (int)($_SESSION['user_id'] ?? 0);
    return $userId ? $conn->execute_query(
        'SELECT u.user_id, u.user_no, u.f_name, u.l_name, u.email, u.role_id, m.membership_no
         FROM users u LEFT JOIN members m ON m.user_id = u.user_id
         WHERE u.user_id = ? AND u.is_active = 1 AND u.is_deleted = 0',
        [$userId]
    )->fetch_assoc() : null;
}

function require_account(mysqli $conn, string $baseUrl, array $roles = []): array
{
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    $account = current_account($conn);
    if (!$account) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . $baseUrl . 'auth/login.php');
        exit;
    }

    $role = (int)$account['role_id'];
    $_SESSION['role_id'] = $role;
    if ($roles && !in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
    return $account;
}

function sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int)$user['user_id'],
        'user_no' => $user['user_no'],
        'email' => $user['email'],
        'role_id' => (int)$user['role_id'],
    ];
}


function audit(mysqli $conn, int $ownerId, int $actorId, string $action, string $entity, int $id,
    ?string $before, ?string $after): void
{
    $conn->execute_query(
        'INSERT INTO audit_log
            (user_id, action, entity_name, entity_id, old_value, new_value, logged_at, logged_by,
             subject_user_no_snapshot, subject_name_snapshot, actor_user_no_snapshot, actor_name_snapshot)
         SELECT subject.user_id, ?, ?, ?, ?, ?, NOW(), actor.user_id,
                subject.user_no, CONCAT(subject.f_name, \' \', subject.l_name),
                actor.user_no, CONCAT(actor.f_name, \' \', actor.l_name)
         FROM users subject JOIN users actor ON actor.user_id = ?
         WHERE subject.user_id = ?',
        [$action, $entity, $id, $before, $after, $actorId, $ownerId]
    );
    if ($conn->affected_rows !== 1) {
        throw new RuntimeException('Could not save the audit entry because the account or acting user is unavailable.');
    }
}

function create_account(mysqli $conn, string $first, string $last, string $email, string $password, int $role, ?int $createdBy = null): array
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $conn->begin_transaction();
    try {
        $conn->execute_query(
            'INSERT INTO users (f_name, l_name, email, password_hash, is_active, created_date, role_id, is_deleted)
             VALUES (?, ?, ?, ?, 1, NOW(), ?, 0)',
            [$first, $last, $email, $hash, $role]
        );
        $userId = (int)$conn->insert_id;
        $userNo = 100000 + $userId;
        $conn->execute_query('UPDATE users SET user_no = ? WHERE user_id = ?', [$userNo, $userId]);
        // Public registration and system setup are self-attributed; manager-created accounts
        // retain the manager as the acting user.
        $actorId = $createdBy ?? $userId;
        audit($conn, $userId, $actorId, 'Account created', 'users', $userId, null, (string)$role);
        $conn->commit();
        return ['user_id' => $userId, 'user_no' => $userNo, 'email' => $email, 'role_id' => $role];
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}


function validate_account_details(string $first, string $last, string $email, string $password): void
{
    if ($first === '' || $last === '' || mb_strlen($first) > 255 || mb_strlen($last) > 255) {
        throw new DomainException('Enter a first and last name of up to 255 characters each.');
    }
    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid email address.');
    }
    if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")
        || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        throw new DomainException('Use a password from 8 to 72 bytes with upper and lower case letters, a digit and a symbol.');
    }
}
