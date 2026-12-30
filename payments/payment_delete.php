<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/payments.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
$payment = $id ? payment_record($conn, $id) : null;
if (!$payment || (int)$payment['user_id'] !== (int)$account['user_id']) {
    http_response_code(404);
    exit('Payment unavailable.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        withdraw_payment_record($conn, (int)$account['user_id'], $id);
        flash_redirect('payment_view.php?id=' . $id, 'Payment submission withdrawn.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Withdraw payment #' . $id, $account, 'payments/payment_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <p>The payment will leave the verification queue. You can enter a new payment for this request.</p>
    <?php if (in_array($payment['status'], ['Pending', 'On Hold'], true) && $payment['s_status'] === 'Pending'): ?>
        <form method="post">
            <?php csrf_input(); ?>
            <button class="btn btn-outline-danger" type="submit">Withdraw payment submission</button>
        </form>
    <?php endif; ?>
</section>
<a class="btn btn-outline-success" href="payment_view.php?id=<?= $id ?>">Back to payment</a>
<?php workspace_end(); ?>

