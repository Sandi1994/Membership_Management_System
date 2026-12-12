<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

$viewer = require_account($conn, '../', [MANAGER, STAFF]);
$isManager = (int)$viewer['role_id'] === MANAGER;
$showDeleted = $isManager && field($_GET, 'show_deleted') === '1';
$search = mb_substr(field($_GET, 'q'), 0, 100);
$clearUrl = 'user_find.php' . ($showDeleted ? '?show_deleted=1' : '');
$like = '%' . $search . '%';
$users = $conn->execute_query(
    "SELECT u.user_id, u.user_no, u.f_name, u.l_name, u.email, u.is_active, u.role_id, ur.role_name
     FROM users u LEFT JOIN user_role ur ON ur.role_id = u.role_id
     WHERE u.is_deleted = ? AND (CAST(u.user_no AS CHAR) LIKE ?
        OR CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR u.email LIKE ?)
     ORDER BY u.user_id DESC",
    [(int)$showDeleted, $like, $like, $like]
)->fetch_all(MYSQLI_ASSOC);

$status = match (field($_GET, 'status')) {
    'soft_deleted' => 'The account was soft-deleted. Its data is retained and can be restored.',
    'restored' => 'The account has been restored successfully.',
    'hard_deleted' => 'User permanently deleted.',
    default => '',
};
$error = match (field($_GET, 'error')) {
    'related_records' => 'This user has related database records. Soft-delete the account to retain its history.',
    'must_soft_delete' => 'Soft-delete the account before permanently deleting it.',
    'invalid_request' => 'Refresh the page and submit the action again.',
    'invalid_target' => 'The selected user could not be found or cannot be changed.',
    '' => '',
    default => 'The requested action could not be completed.',
};

if ($isManager) {
    $now = time();
    $_SESSION['delete_confirmations'] = array_filter(
        $_SESSION['delete_confirmations'] ?? [],
        static fn (array $entry): bool => ($entry['created'] ?? 0) >= $now - 300
    );
}

workspace_start($showDeleted ? 'Deleted accounts' : 'User accounts', $viewer, 'user/user_find.php',
    description: 'Find an account by name, email address or user number.');
show_error($error);
?>
<?php if ($status !== ''): ?><div class="alert alert-success" role="status"><?= h($status) ?></div><?php endif; ?>

<section class="workspace-panel">
    <?php if ($isManager): ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
            <nav class="d-flex gap-2 flex-wrap" aria-label="Account status filters">
                <a class="btn btn-sm <?= $showDeleted ? 'btn-outline-success' : 'btn-success' ?>"
                   <?= $showDeleted ? '' : 'aria-current="page"' ?> href="user_find.php">Current accounts</a>
                <a class="btn btn-sm <?= $showDeleted ? 'btn-success' : 'btn-outline-success' ?>"
                   <?= $showDeleted ? 'aria-current="page"' : '' ?> href="user_find.php?show_deleted=1">Deleted accounts</a>
            </nav>
            <a class="btn btn-success" href="user_create.php"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Create user account</a>
        </div>
    <?php endif; ?>
    <form method="get" action="user_find.php" class="row g-3 align-items-end">
        <?php if ($showDeleted): ?><input type="hidden" name="show_deleted" value="1"><?php endif; ?>
        <div class="col-sm">
            <label for="q" class="form-label">Search users</label>
            <input type="search" id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100"
                   placeholder="User number, name or email">
        </div>
        <div class="col-sm-auto d-flex gap-2">
            <button type="submit" class="btn btn-success"><i class="bi bi-search me-1" aria-hidden="true"></i> Search</button>
            <?php if ($search !== ''): ?><a class="btn btn-outline-success" href="<?= h($clearUrl) ?>">Clear</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="workspace-panel user-list" aria-labelledby="user-results">
    <div class="workspace-panel-heading">
        <div>
            <h2 id="user-results">Account directory</h2>
            <p><?= count($users) ?> <?= count($users) === 1 ? 'account found' : 'accounts found' ?></p>
        </div>
    </div>
    <?php if (!$users): ?>
        <div class="workspace-empty"><i class="bi bi-people" aria-hidden="true"></i><p>No accounts match this view.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th scope="col">Account</th><th scope="col">User no.</th><th scope="col">Role</th>
                    <th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $id = (int)$user['user_id'];
                        $name = trim($user['f_name'] . ' ' . $user['l_name']);
                        $ownAccount = $id === (int)$viewer['user_id'];
                        $manageAccount = !$ownAccount && ($isManager || !in_array((int)$user['role_id'], [MANAGER, STAFF], true));
                        $viewUrl = 'user_view.php?user_id=' . $id;
                        if ($isManager && !$ownAccount) {
                            $deleteToken = bin2hex(random_bytes(32));
                            $_SESSION['delete_confirmations'][$id] = ['token' => $deleteToken, 'created' => $now];
                        }
                        ?>
                        <tr>
                            <td class="user-identity">
                                <a class="fw-semibold" href="<?= h($viewUrl) ?>"><?= h($name) ?></a>
                                <div class="text-secondary small"><?= h($user['email']) ?></div>
                            </td>
                            <td><?= h($user['user_no'] ?? '—') ?></td>
                            <td><?= h($user['role_name'] ?? '—') ?></td>
                            <td><?php state_badge($showDeleted ? 'Deleted' : ($user['is_active'] ? 'Active' : 'Inactive')); ?></td>
                            <td>
                                <div class="user-actions">
                                    <a class="btn btn-sm btn-outline-success" href="<?= h($viewUrl) ?>">View</a>
                                    <?php if ($manageAccount): ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="user_delete.php?user_no=<?= h($user['user_no']) ?>">
                                            <?= $showDeleted ? 'Restore' : 'Delete' ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($isManager && $showDeleted && !$ownAccount): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#permanentDeleteModal"
                                                data-user-id="<?= $id ?>" data-user-name="<?= h($name) ?>"
                                                data-confirmation-token="<?= h($deleteToken) ?>">
                                            Permanently delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($isManager): ?>
    <div class="modal fade" id="permanentDeleteModal" tabindex="-1" aria-labelledby="permanentDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title text-danger" id="permanentDeleteModalLabel">Permanently delete account</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="user_action.php">
                    <div class="modal-body">
                        <p>Permanently delete <strong id="deleteUserName"></strong>?</p>
                        <p class="small text-danger">Permanent deletion is available only after soft deletion. Account history will be removed if the database has no related records.</p>
                        <?php csrf_input(); ?>
                        <input type="hidden" name="action" value="hard_delete">
                        <input type="hidden" name="user_id" id="deleteUserId">
                        <input type="hidden" name="show_deleted" value="<?= $showDeleted ? '1' : '0' ?>">
                        <input type="hidden" name="confirm_delete" value="1">
                        <input type="hidden" name="confirmation_token" id="deleteConfirmationToken">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Permanently delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
    document.getElementById('permanentDeleteModal').addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        if (!trigger) return;
        document.getElementById('deleteUserName').textContent = trigger.dataset.userName;
        document.getElementById('deleteUserId').value = trigger.dataset.userId;
        document.getElementById('deleteConfirmationToken').value = trigger.dataset.confirmationToken;
    });
    </script>
<?php endif; ?>

<?php workspace_end(); ?>
