<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

$viewer = require_account($conn, '../', [MANAGER, STAFF]);
$isManager = (int)$viewer['role_id'] === MANAGER;
$isStaff = (int)$viewer['role_id'] === STAFF;
$userId = whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX) ?? 0;
$userNo = whole_number(field($_GET, 'user_no'), 1, PHP_INT_MAX) ?? 0;
$isDetails = (bool)($userId || $userNo);
$showDeleted = ($isManager || $isStaff) && field($_GET, 'show_deleted') === '1';
$search = mb_substr(field($_GET, 'q'), 0, 100);
$users = [];
$user = null;

$status = match (field($_GET, 'status')) {
    'soft_deleted' => 'Account deactivated. Its data is retained and can be reactivated.',
    'restored' => 'Account reactivated successfully.',
    'hard_deleted' => 'The account was permanently deleted.',
    'updated' => 'User details updated successfully.',
    'created' => 'User account created.',
    default => '',
};
$error = match (field($_GET, 'error')) {
    'related_records' => 'This account has related records and cannot be permanently deleted.',
    'must_soft_delete' => 'Deactivate the account before permanently deleting it.',
    'invalid_request' => 'Refresh the page and submit the action again.',
    'invalid_target' => 'The selected user could not be found or cannot be changed.',
    'action_failed' => 'The account action could not be completed.',
    default => '',
};

if ($isDetails) {
    $stmt = $conn->prepare(
        "SELECT u.user_id, u.user_no, u.f_name, u.l_name, u.email, u.is_active, u.role_id,
                u.is_deleted, u.created_date, ur.role_name,
                (SELECT membership_no FROM members WHERE user_id = u.user_id LIMIT 1) AS membership_no
         FROM users u LEFT JOIN user_role ur ON ur.role_id = u.role_id
         WHERE (? = 0 OR u.user_id = ?) AND (? = 0 OR u.user_no = ?) LIMIT 1"
    );
    $stmt->bind_param('iiii', $userId, $userId, $userNo, $userNo);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$user) {
        header('Location: user_view.php?error=invalid_target', true, 303);
        exit;
    }
    if ((int)$user['is_deleted'] === 1 && !$isManager && !$isStaff) {
        http_response_code(403);
        exit('Only the Membership Manager can view deleted accounts.');
    }
} else {
    $like = '%' . $search . '%';
    $users = $conn->execute_query(
        "SELECT u.user_id, u.user_no, u.f_name, u.l_name, u.email, u.is_active, u.role_id, ur.role_name
         FROM users u LEFT JOIN user_role ur ON ur.role_id = u.role_id
         WHERE u.is_deleted = ? AND (CAST(u.user_no AS CHAR) LIKE ?
            OR CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR u.email LIKE ?)
         ORDER BY u.user_id DESC",
        [(int)$showDeleted, $like, $like, $like]
    )->fetch_all(MYSQLI_ASSOC);
}

if ($isDetails) {
    $fullName = trim($user['f_name'] . ' ' . $user['l_name']);
    $accountState = (int)$user['is_active'] && !(int)$user['is_deleted'] ? 'Active' : 'Inactive';
    $ownAccount = (int)$user['user_id'] === (int)$viewer['user_id'];
    $canManage = !$ownAccount && ($isManager || (!$user['is_deleted'] && !in_array((int)$user['role_id'], [MANAGER, STAFF], true)));
    $backUrl = 'user_view.php' . ((int)$user['is_deleted'] ? '?show_deleted=1' : '');
    workspace_start('User details', $viewer, 'user/user_view.php', description: 'Account information and available actions.', bodyClass: 'user-details-body');
    show_error($error);
    if ($status !== ''): ?><div class="alert alert-success" role="status"><?= h($status) ?></div><?php endif; ?>
    <section class="workspace-panel user-details-panel">
        <div class="workspace-panel-heading">
            <div class="d-flex gap-3 align-items-center">
                <span class="workspace-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                <div><h2><?= h($fullName) ?></h2><p>User no. <?= h($user['user_no']) ?></p></div>
            </div>
            <?php state_badge($accountState); ?>
        </div>
        <dl class="workspace-details">
            <div><dt>Email address</dt><dd><?= h($user['email']) ?></dd></div>
            <div><dt>Role</dt><dd><?= h($user['role_name'] ?? '—') ?></dd></div>
            <div><dt>Joined</dt><dd><?= h(date_label($user['created_date'])) ?></dd></div>
            <?php if ($user['membership_no']): ?><div><dt>Membership no.</dt><dd><?= h($user['membership_no']) ?></dd></div><?php endif; ?>
        </dl>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="<?= h($backUrl) ?>" class="btn btn-outline-success"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> User accounts</a>
            <?php if ($canManage): ?>
                <a href="user_edit.php?user_no=<?= h($user['user_no']) ?>" class="btn btn-success"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit account</a>
                <?php if ((int)$user['is_deleted'] === 1): ?>
                    <a href="user_delete.php?user_no=<?= h($user['user_no']) ?>&amp;action=reactivate" class="btn btn-outline-success">Reactivate account</a>
                    <?php if ($isManager): ?><a href="user_delete.php?user_no=<?= h($user['user_no']) ?>&amp;action=hard_delete" class="btn btn-delete">Permanently delete</a><?php endif; ?>
                <?php else: ?>
                    <a href="user_delete.php?user_no=<?= h($user['user_no']) ?>&amp;action=deactivate" class="btn btn-delete">Deactivate account</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($user['membership_no'] && (int)$user['is_active'] === 1): ?>
                <a href="../memberships/membership_edit.php?user_id=<?= h($user['user_id']) ?>" class="btn btn-outline-success">Edit member profile</a>
            <?php endif; ?>
        </div>
    </section>
    <?php workspace_end(); exit; ?>
<?php }

$pageTitle = $showDeleted ? 'Deactivated accounts' : 'User accounts';
workspace_start($pageTitle, $viewer, 'user/user_view.php', description: 'Find an account by name, email address or user number.');
show_error($error);
if ($status !== ''): ?><div class="alert alert-success" role="status"><?= h($status) ?></div><?php endif; ?>
<section class="workspace-panel">
    <?php if ($isManager || $isStaff): ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
            <nav class="d-flex gap-2 flex-wrap" aria-label="Account status filters">
                <a class="btn btn-sm <?= $showDeleted ? 'btn-outline-success' : 'btn-success' ?>" <?= $showDeleted ? '' : 'aria-current="page"' ?> href="user_view.php">Current accounts</a>
                <a class="btn btn-sm <?= $showDeleted ? 'btn-success' : 'btn-outline-success' ?>" <?= $showDeleted ? 'aria-current="page"' : '' ?> href="user_view.php?show_deleted=1">Deactivated accounts</a>
            </nav>
            <?php if ($isManager): ?><a class="btn btn-success" href="user_create.php"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Create user account</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <form method="get" action="user_view.php" class="row g-3 align-items-end">
        <?php if ($showDeleted): ?><input type="hidden" name="show_deleted" value="1"><?php endif; ?>
        <div class="col-sm">
            <label for="q" class="form-label">Search users</label>
            <input type="search" id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100"
                   placeholder="User number, name or email" aria-describedby="userSearchHint">
            <div class="form-text" id="userSearchHint">Results filter as you type.</div>
        </div>
        <div class="col-sm-auto d-flex gap-2">
            <button type="submit" class="btn btn-success"><i class="bi bi-search me-1" aria-hidden="true"></i> Search</button>
            <?php if ($search !== ''): ?><a class="btn btn-outline-success" href="user_view.php<?= $showDeleted ? '?show_deleted=1' : '' ?>">Clear</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="workspace-panel user-list" aria-labelledby="user-results">
    <div class="workspace-panel-heading"><div><h2 id="user-results">Account directory</h2>
        <p aria-live="polite"><span id="userResultCount"><?= count($users) ?></span> <span id="userResultLabel"><?= count($users) === 1 ? 'account found' : 'accounts found' ?></span></p></div></div>
    <?php if (!$users): ?>
        <div class="workspace-empty"><i class="bi bi-people" aria-hidden="true"></i><p>No accounts match this view.</p></div>
    <?php else: ?>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th scope="col">Account</th><th scope="col">User no.</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $row): ?>
                <?php
                $id = (int)$row['user_id'];
                $name = trim($row['f_name'] . ' ' . $row['l_name']);
                $searchText = mb_strtolower($name . ' ' . $row['email'] . ' ' . ($row['user_no'] ?? ''));
                $ownAccount = $id === (int)$viewer['user_id'];
                $canManage = !$ownAccount && ($isManager || (!$showDeleted && !in_array((int)$row['role_id'], [MANAGER, STAFF], true)));
                ?>
                <tr data-user-search="<?= h($searchText) ?>">
                    <td class="user-identity"><a class="fw-semibold" href="user_view.php?user_id=<?= $id ?>"><?= h($name) ?></a><div class="text-secondary small"><?= h($row['email']) ?></div></td>
                    <td><?= h($row['user_no'] ?? '—') ?></td><td><?= h($row['role_name'] ?? '—') ?></td>
                    <td><?php state_badge($showDeleted || !(int)$row['is_active'] ? 'Inactive' : 'Active'); ?></td>
                    <td><div class="user-actions">
                        <a class="btn btn-sm btn-outline-success" href="user_view.php?user_id=<?= $id ?>">View</a>
                        <?php if ($canManage && !$showDeleted): ?><a class="btn btn-sm btn-delete" href="user_delete.php?user_no=<?= h($row['user_no']) ?>&amp;action=deactivate">Deactivate</a><?php endif; ?>
                        <?php if ($isManager && $showDeleted && !$ownAccount): ?>
                            <a class="btn btn-sm btn-outline-success" href="user_delete.php?user_no=<?= h($row['user_no']) ?>&amp;action=reactivate">Reactivate</a>
                            <a class="btn btn-sm btn-delete" href="user_delete.php?user_no=<?= h($row['user_no']) ?>&amp;action=hard_delete">Permanently delete</a>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <tr id="userNoLiveResults" hidden><td colspan="5" class="text-center text-secondary py-4">No accounts match the typed search.</td></tr>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<script>
(() => {
    const input = document.getElementById('q');
    const rows = [...document.querySelectorAll('tr[data-user-search]')];
    if (!input || rows.length === 0) return;
    const count = document.getElementById('userResultCount');
    const label = document.getElementById('userResultLabel');
    const noResults = document.getElementById('userNoLiveResults');
    const filterUsers = () => {
        const query = input.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach(row => { const matches = row.dataset.userSearch.includes(query); row.hidden = !matches; if (matches) visible += 1; });
        count.textContent = String(visible);
        label.textContent = visible === 1 ? 'account found' : 'accounts found';
        noResults.hidden = visible !== 0;
    };
    input.addEventListener('input', filterUsers);
    filterUsers();
})();
</script>
<?php workspace_end(); ?>
