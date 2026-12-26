<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

$actor = require_account($conn, '../', [MANAGER, STAFF]);
$isManager = (int)$actor['role_id'] === MANAGER;
$userNo = whole_number(field($_GET, 'user_no'), 1, PHP_INT_MAX);
$action = field($_GET, 'action');
// Keep older links working after the user-facing action was renamed from soft delete to deactivate.
if ($action === 'soft_delete') {
    $action = 'deactivate';
}
if (!in_array($action, ['deactivate', 'reactivate', 'hard_delete'], true)) {
    http_response_code(400);
    exit('Choose a valid account action.');
}

$user = $userNo ? $conn->execute_query(
    'SELECT user_id, user_no, f_name, l_name, role_id, is_deleted FROM users WHERE user_no = ? LIMIT 1', [$userNo]
)->fetch_assoc() : null;
if (!$user || (int)$user['user_id'] === (int)$actor['user_id']) {
    http_response_code(404);
    exit('Account unavailable for this action.');
}
$targetIsStaff = in_array((int)$user['role_id'], [MANAGER, STAFF], true);
if (!$isManager && $targetIsStaff) {
    http_response_code(403);
    exit('Staff cannot change manager or staff accounts.');
}
if ($action !== 'deactivate' && !$isManager) {
    http_response_code(403);
    exit('Only the Membership Manager can reactivate or permanently delete accounts.');
}
$isDeleted = (bool)$user['is_deleted'];
if (($action === 'deactivate' && $isDeleted) || ($action !== 'deactivate' && !$isDeleted)) {
    header('Location: user_view.php' . ($isDeleted && $isManager ? '?show_deleted=1' : ''), true, 303);
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        if (field($_POST, 'action') !== $action) {
            throw new DomainException('Refresh the page and submit the action again.');
        }

        if ($action === 'deactivate' || $action === 'reactivate') {
            $restore = $action === 'reactivate';
            transaction($conn, function () use ($conn, $actor, $user, $restore, $isManager): void {
                $target = $conn->execute_query(
                    'SELECT role_id, is_active, is_deleted FROM users WHERE user_id = ? FOR UPDATE', [(int)$user['user_id']]
                )->fetch_assoc();
                if (!$target || (!$isManager && in_array((int)$target['role_id'], [MANAGER, STAFF], true)) ||
                    (bool)$target['is_deleted'] !== $restore) {
                    throw new DomainException('The account has already changed state. Refresh and try again.');
                }
                $conn->execute_query('UPDATE users SET is_active = ?, is_deleted = ? WHERE user_id = ?',
                    [$restore ? 1 : 0, $restore ? 0 : 1, (int)$user['user_id']]);
                audit($conn, (int)$user['user_id'], (int)$actor['user_id'],
                    $restore ? 'Account reactivated' : 'Account deactivated', 'users', (int)$user['user_id'],
                    $restore ? 'Inactive' : ((int)$target['is_active'] ? 'Active' : 'Inactive'),
                    $restore ? 'Active' : 'Inactive');
            });
            flash_redirect($restore ? 'user_view.php' : ($isManager ? 'user_view.php?show_deleted=1' : 'user_view.php'),
                $restore ? 'Account reactivated.' : 'Account deactivated. Its data is retained.');
        }

        if (!$isManager || field($_POST, 'confirm_hard_delete') !== '1') {
            throw new DomainException('Manager confirmation is required for permanent deletion.');
        }
        $targetId = (int)$user['user_id'];
        try {
            transaction($conn, function () use ($conn, $targetId, $actor, $user): void {
                $target = $conn->execute_query(
                    'SELECT is_deleted FROM users WHERE user_id = ? FOR UPDATE', [$targetId]
                )->fetch_assoc();
                if (!$target || !(bool)$target['is_deleted']) {
                    throw new DomainException('The account is no longer inactive or could not be found.');
                }
                audit($conn, $targetId, (int)$actor['user_id'], 'Account permanently deleted', 'users', $targetId,
                    'Inactive', 'Permanently deleted');
                $conn->execute_query('DELETE FROM users WHERE user_id = ? AND is_deleted = 1', [$targetId]);
                if ($conn->affected_rows !== 1) {
                    throw new DomainException('The account could not be permanently deleted.');
                }
            });
        } catch (mysqli_sql_exception $failure) {
            if ($failure->getCode() === 1451) {
                throw new DomainException('Other records still reference this account. Permanent deletion was cancelled, and no audit history was removed.');
            }
            throw $failure;
        }
        flash_redirect('user_view.php?show_deleted=1', 'User permanently deleted.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

$fullName = trim($user['f_name'] . ' ' . $user['l_name']);
$title = match ($action) {
    'deactivate' => 'Deactivate user account',
    'reactivate' => 'Reactivate user account',
    default => 'Permanently delete account',
};
workspace_start($title, $actor, 'user/user_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($fullName) ?> · <?= h($userNo) ?></h2>
    <?php if ($action === 'deactivate'): ?>
        <p>This deactivates the account and blocks sign-in. Account details and history are retained, and a manager can reactivate the account later.</p>
        <form method="post" class="d-flex flex-wrap gap-2">
            <?php csrf_input(); ?><input type="hidden" name="action" value="deactivate">
            <button class="btn btn-delete" type="submit">Deactivate account</button>
            <a class="btn btn-outline-success" href="user_view.php?user_no=<?= h($userNo) ?>">Cancel</a>
        </form>
    <?php elseif ($action === 'reactivate'): ?>
        <p>Reactivate this account and allow sign-in again.</p>
        <form method="post" class="d-flex flex-wrap gap-2">
            <?php csrf_input(); ?><input type="hidden" name="action" value="reactivate">
            <button class="btn btn-success" type="submit">Reactivate account</button>
            <a class="btn btn-outline-success" href="user_view.php?user_no=<?= h($userNo) ?>">Cancel</a>
        </form>
    <?php else: ?>
        <div class="alert alert-warning" role="alert">Permanent deletion removes the user record and cannot be undone. Related records may prevent deletion. Only the Membership Manager can continue.</div>
        <form method="post" class="d-flex flex-column align-items-start gap-3">
            <?php csrf_input(); ?><input type="hidden" name="action" value="hard_delete">
            <div class="form-check"><input class="form-check-input" type="checkbox" value="1" id="confirmHardDelete" name="confirm_hard_delete" required>
                <label class="form-check-label" for="confirmHardDelete">Confirm permanent deletion of this account</label></div>
            <div class="d-flex flex-wrap gap-2"><button class="btn btn-delete" type="submit">Permanently delete</button>
                <a class="btn btn-outline-success" href="user_view.php?user_no=<?= h($userNo) ?>">Cancel</a></div>
        </form>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
