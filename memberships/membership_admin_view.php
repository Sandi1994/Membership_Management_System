<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [MANAGER, STAFF]);
$id = whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX);
$member = $id ? $conn->execute_query(
    'SELECT m.*, u.f_name, u.l_name, u.email, u.user_no, u.is_active
     FROM members m JOIN users u ON u.user_id = m.user_id WHERE m.user_id = ? AND m.membership_no IS NOT NULL',
    [$id]
)->fetch_assoc() : null;
if (!$member) {
    http_response_code(404);
    exit('Member unavailable.');
}
$terms = membership_terms($conn, $member);
$current = $terms['current'];
$status = membership_status($current, settings($conn));
workspace_start('Membership #' . $member['membership_no'], $account, 'memberships/membership_list.php');
?>
<section class="workspace-panel">
    <h2><?= h($member['f_name'] . ' ' . $member['l_name']) ?></h2>
    <p><?php state_badge($status); ?></p>
    <dl class="row mb-0">
        <dt class="col-sm-4">Tier</dt><dd class="col-sm-8"><?= h($current['tier'] ?? '—') ?></dd>
        <dt class="col-sm-4">Expiry</dt><dd class="col-sm-8"><?= h(date_label($current['end_date'] ?? null)) ?></dd>
        <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= h($member['email']) ?></dd>
        <dt class="col-sm-4">Telephone</dt><dd class="col-sm-8"><?= h($member['phone']) ?></dd>
        <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= h($member['address'] . ', ' . $member['city']) ?></dd>
        <dt class="col-sm-4">Occupation</dt><dd class="col-sm-8"><?= h($member['profession']) ?></dd>
        <dt class="col-sm-4">Organisation</dt><dd class="col-sm-8"><?= h($member['organisation']) ?></dd>
    </dl>
    <div class="d-flex gap-2 flex-wrap mt-3">
        <?php if ($member['is_active']): ?>
            <a class="btn btn-success" href="membership_edit.php?user_id=<?= $id ?>">Edit member profile</a>
        <?php endif; ?>
        <a class="btn btn-outline-success" href="../subscription/subscription_list.php?user_id=<?= $id ?>">View subscriptions</a>
        <a class="btn btn-outline-success" href="../user/user_view.php?user_no=<?= h($member['user_no']) ?>">View user account</a>
        <?php if ((int)$account['role_id'] === MANAGER && $member['is_active'] && in_array($status, ['Active', 'Expiring', 'Grace'], true)): ?>
            <a class="btn btn-outline-danger" href="membership_delete.php?user_id=<?= $id ?>">Review cancellation</a>
        <?php endif; ?>
    </div>
</section>
<a class="btn btn-outline-success" href="membership_list.php">Back to member directory</a>
<?php workspace_end(); ?>

