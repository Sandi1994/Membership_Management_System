<?php

require_once __DIR__ . '/../includes/membership.php';

function set_user_active(mysqli $conn, array $actor, int $targetId, bool $active): void
{
    $role = (int)$actor['role_id'];
    if ((int)$actor['user_id'] === $targetId || ($active && $role !== MANAGER)) {
        throw new DomainException('This account is unavailable for that action.');
    }
    transaction($conn, function () use ($conn, $actor, $targetId, $active, $role): void {
        $target = $conn->execute_query('SELECT role_id, is_deleted FROM users WHERE user_id = ? FOR UPDATE', [$targetId])->fetch_assoc();
        if (!$target || ($role !== MANAGER && in_array((int)$target['role_id'], [MANAGER, STAFF], true))) {
            throw new DomainException('This account is unavailable for that action.');
        }
        if ((bool)$target['is_deleted'] !== $active) {
            throw new DomainException('This account is already in the selected state.');
        }
        $conn->execute_query('UPDATE users SET is_active = ?, is_deleted = ? WHERE user_id = ?',
            [$active ? 1 : 0, $active ? 0 : 1, $targetId]);
        audit($conn, $targetId, (int)$actor['user_id'], $active ? 'Account restored' : 'Account soft-deleted',
            'users', $targetId, $active ? 'Deleted' : 'Active', $active ? 'Active' : 'Deleted');
    });
}

