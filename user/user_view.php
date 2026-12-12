<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

$viewer = require_account($conn, '../', [MANAGER, STAFF]);

$roleId = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : 0;
$isManager = ($roleId === 3);
$isOps = ($roleId === 4);

if (!$isManager && !$isOps) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$userNo = isset($_GET['user_no']) ? (int)$_GET['user_no'] : 0;
if ($userId < 1 && $userNo < 1) {
    header('Location: user_find.php?error=invalid_target');
    exit();
}

$sql = "SELECT
            u.user_id,
            u.user_no,
            u.f_name,
            u.l_name,
            u.email,
            u.is_active,
            u.role_id,
            u.is_deleted,
            u.created_date,
            ur.role_name,
            (SELECT membership_no FROM members WHERE user_id = u.user_id) AS membership_no
        FROM users u
        LEFT JOIN user_role ur ON ur.role_id = u.role_id
        WHERE u.user_id = ? OR u.user_no = ? 
        LIMIT 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Could not prepare user details query.');
}

$stmt->bind_param('ii', $userId, $userNo);
$stmt->execute();
$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$user) {
    header('Location: user_find.php?error=invalid_target');
    exit();
}

// Membership Staff cannot view deleted accounts, including by direct URL.
if ((int)$user['is_deleted'] === 1 && !$isManager) {
    header('HTTP/1.1 403 Forbidden');
    exit('You do not have permission to view deleted accounts.');
}

$fullName = trim($user['f_name'] . ' ' . $user['l_name']);
$backUrl = 'user_find.php';
if ((int)$user['is_deleted'] === 1) {
    $backUrl .= '?show_deleted=1';
}
workspace_start('User details', $viewer, 'user/user_find.php', description: 'Account information and available actions.');
$accountState = (int)$user['is_deleted'] ? 'Deleted' : ((int)$user['is_active'] ? 'Active' : 'Inactive');
$mayEdit = (int)$user['user_id'] !== (int)$viewer['user_id'] &&
    ($isManager || (!(int)$user['is_deleted'] && !in_array((int)$user['role_id'], [MANAGER, STAFF], true)));
?>
<section class="workspace-panel">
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
        <?php if ($user['membership_no']): ?>
            <div><dt>Membership no.</dt><dd><?= h($user['membership_no']) ?></dd></div>
        <?php endif; ?>
    </dl>
    <div class="d-flex flex-wrap gap-2 mt-4">
        <a href="<?= h($backUrl) ?>" class="btn btn-outline-success"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> User accounts</a>
        <?php if ($mayEdit): ?>
            <a href="user_edit.php?user_no=<?= h($user['user_no']) ?>" class="btn btn-success"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit account</a>
        <?php endif; ?>
        <?php if ($user['membership_no'] && (int)$user['is_active'] === 1): ?>
            <a href="../memberships/membership_edit.php?user_id=<?= h($user['user_id']) ?>" class="btn btn-outline-success">Edit member profile</a>
        <?php endif; ?>
        <?php if ($mayEdit): ?>
            <a href="user_delete.php?user_no=<?= h($user['user_no']) ?>" class="btn btn-outline-secondary">
                <?= (int)$user['is_deleted'] ? 'Restore account' : 'Delete account' ?>
            </a>
        <?php endif; ?>
    </div>
</section>
<?php workspace_end(); ?>
