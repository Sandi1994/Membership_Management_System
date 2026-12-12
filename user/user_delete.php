<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/user_store.php';

$account = require_account($conn, '../', [MANAGER, STAFF]);
$no = whole_number(field($_GET, 'user_no'), 1, PHP_INT_MAX);
$row = $no ? $conn->execute_query(
    'SELECT user_id, f_name, l_name, role_id, is_deleted FROM users WHERE user_no = ?', [$no]
)->fetch_assoc() : null;
if (!$row || (int)$row['user_id'] === (int)$account['user_id'] ||
    ((int)$account['role_id'] === STAFF && ($row['is_deleted'] || in_array((int)$row['role_id'], [MANAGER, STAFF], true)))) {
    http_response_code(404);
    exit('Account unavailable for this action.');
}
$restore = (bool)$row['is_deleted'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = field($_POST, 'action');
        if (!in_array($action, ['restore', 'delete'], true)) {
            throw new DomainException('Choose a valid account action.');
        }
        $restoring = $action === 'restore';
        set_user_active($conn, $account, (int)$row['user_id'], $restoring);
        flash_redirect('user_view.php?user_no=' . $no, $restoring ? 'Account restored.' : 'Account soft-deleted. Its data is retained.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start($restore ? 'Restore user account' : 'Delete user account', $account, 'user/user_find.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($row['f_name'] . ' ' . $row['l_name']) ?> · <?= $no ?></h2>
    <p><?= $restore ? 'This will restore sign-in access.' : 'This soft delete removes sign-in access and keeps the account and its history.' ?></p>
    <form method="post">
        <?php csrf_input(); ?>
        <button class="btn <?= $restore ? 'btn-success' : 'btn-outline-danger' ?>" name="action"
                value="<?= $restore ? 'restore' : 'delete' ?>" type="submit">
            <?= $restore ? 'Restore user' : 'Delete user' ?>
        </button>
        <a class="btn btn-outline-success" href="user_view.php?user_no=<?= $no ?>">Back</a>
    </form>
</section>
<?php workspace_end(); ?>

