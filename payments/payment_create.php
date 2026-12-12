<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$userId = (int)$account['user_id'];
$pending = membership_terms($conn, member_record($conn, $userId))['pending'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $id = record_payment($conn, $userId, $_POST);
        flash_redirect('payment_list.php?id=' . $id, 'Payment submitted for staff verification.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$methods = $conn->query('SELECT * FROM payment_method ORDER BY pm_id')->fetch_all(MYSQLI_ASSOC);
$selectedMethod = (int)field($_POST, 'method_id');
$reference = field($_POST, 'reference');
$hasProof = false;
workspace_start('Submit membership payment', $account, 'payments/payment_create.php');
show_error($error);
?>
<section class="workspace-panel">
    <?php if (!$pending || $pending['fee_due'] === null): ?>
        <p class="mb-0">You have no membership requests awaiting payment.</p>
    <?php elseif (payment_in_review($conn, (int)$pending['subscription_id'])): ?>
        <p class="mb-0">Staff are reviewing the payment for this request. <a href="payment_list.php">View your payments</a>.</p>
    <?php else: ?>
        <h2><?= h($pending['tier']) ?> · <?= h($pending['s_type']) ?></h2>
        <p class="summary-value"><?= h(money($pending['fee_due'])) ?></p>
        <?php if (amount_cents($pending['fee_due']) === 0): ?>
            <p>Select Cash and use NO-FEE as the reference so staff can confirm the request.</p>
        <?php else: ?>
            <p>Enter the reference from the payment you made through the institute.</p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="row g-3">
            <?php csrf_input(); ?>
            <input type="hidden" name="subscription_id" value="<?= h($pending['subscription_id']) ?>">
            <?php require __DIR__ . '/payment_fields.php'; ?>
            <div class="col-12"><button class="btn btn-success" type="submit">Submit payment for verification</button></div>
        </form>
    <?php endif; ?>
</section>
<a class="btn btn-outline-success" href="payment_list.php">My payments</a>
<?php workspace_end(); ?>

