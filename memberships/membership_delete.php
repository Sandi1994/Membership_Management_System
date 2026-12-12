<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER]);
$manager = (int)$account['role_id'] === MANAGER;
$actor = (int)$account['user_id'];
$userId = $manager ? (whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX) ?? 0) : $actor;
$member = member_record($conn, $userId);
if (!$member || !$member['membership_no']) {
    http_response_code(404);
    exit('Membership unavailable.');
}
$current = membership_terms($conn, $member)['current'];
$status = membership_status($current, settings($conn));
$back = $manager ? 'membership_admin_view.php?user_id=' . $userId : 'membership_view.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        if (field($_POST, 'confirm') !== '1') {
            throw new DomainException('Confirm the membership cancellation.');
        }
        close_request($conn, $userId, true, actorId: $actor);
        flash_redirect($back, 'Membership cancelled.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Cancel membership', $account, $manager ? 'memberships/membership_list.php' : 'memberships/membership_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($member['f_name'] . ' ' . $member['l_name']) ?> · <?= h($member['membership_no']) ?></h2>
    <?php if (in_array($status, ['Active', 'Expiring', 'Grace'], true)): ?>
        <p>Cancellation ends the current membership and any scheduled renewal. The account, receipts, and subscription history stay available.</p>
        <form method="post">
            <?php csrf_input(); ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirm" required>
                <label class="form-check-label" for="confirm">I confirm this cancellation.</label>
            </div>
            <button type="submit" class="btn btn-outline-danger">Cancel membership</button>
        </form>
    <?php else: ?><p class="mb-0">There is no current membership to cancel.</p><?php endif; ?>
</section>
<a class="btn btn-outline-success" href="<?= h($back) ?>">Back to membership</a>
<?php workspace_end(); ?>

