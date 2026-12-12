<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$id = (int)$account['user_id'];
$terms = membership_terms($conn, member_record($conn, $id));
$current = $terms['current'];
$status = membership_status($current, settings($conn));
$canRenew = in_array($status, ['Active', 'Expiring', 'Grace'], true) && $current['tier_active']
    && !$terms['pending'] && !$terms['future'] && !open_application($conn, $id);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $new = start_renewal($conn, $id, field($_POST, 'note'));
        flash_redirect('subscription_view.php?id=' . $new, 'Renewal requested. Submit payment when ready.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Request renewal', $account, 'subscription/subscription_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <?php if ($canRenew): ?>
        <h2><?= h($current['tier']) ?></h2>
        <p>Renew for <?= h(money($current['renewal_fee'])) ?>. The new period starts after your current period ends.</p>
        <form method="post">
            <?php csrf_input(); ?>
            <label class="form-label" for="note">Note for membership staff (optional)</label>
            <textarea id="note" name="note" class="form-control mb-3" rows="3" maxlength="255"><?= h(field($_POST, 'note')) ?></textarea>
            <button class="btn btn-success" type="submit">Request renewal</button>
        </form>
    <?php else: ?>
        <p>Renewal is unavailable for your current membership or while another request is open.</p>
        <a href="../memberships/membership_view.php">View available membership actions</a>
    <?php endif; ?>
</section>
<a class="btn btn-outline-success" href="subscription_list.php">Back to subscriptions</a>
<?php workspace_end(); ?>

