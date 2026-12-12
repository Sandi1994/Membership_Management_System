<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$term = subscription_for_account($conn, $account, false);
$id = (int)$term['subscription_id'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        close_request($conn, (int)$account['user_id'], false, subscriptionId: $id);
        flash_redirect('subscription_view.php?id=' . $id, 'Subscription request withdrawn.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Withdraw subscription request', $account, 'subscription/subscription_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <p>Withdraw the <?= h(strtolower($term['s_type'])) ?> request for <?= h($term['tier']) ?>?</p>
    <?php if ($term['s_status'] === 'Pending'): ?>
        <form method="post">
            <?php csrf_input(); ?>
            <button class="btn btn-outline-danger" type="submit">Withdraw request</button>
        </form>
    <?php endif; ?>
</section>
<a class="btn btn-outline-success" href="subscription_view.php?id=<?= $id ?>">Back to subscription</a>
<?php workspace_end(); ?>

