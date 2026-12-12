<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/revise_payment.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
$payment = $id ? payment_record($conn, $id) : null;
if (!$payment || (int)$payment['user_id'] !== (int)$account['user_id']) {
    http_response_code(404);
    exit('Payment unavailable.');
}
$error = '';
$editable = in_array($payment['status'], ['Pending', 'On Hold'], true) && $payment['s_status'] === 'Pending';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        revise_payment($conn, (int)$account['user_id'], $id, $_POST);
        flash_redirect('payment_list.php?id=' . $id, 'Payment details saved for staff verification.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$methods = $conn->query('SELECT * FROM payment_method ORDER BY pm_id')->fetch_all(MYSQLI_ASSOC);
$selectedMethod = (int)($_POST['method_id'] ?? $payment['pm_id']);
$reference = field($_POST, 'reference') ?: $payment['reference_no'];
$hasProof = (bool)$payment['has_proof'];
workspace_start('Edit payment #' . $id, $account, 'payments/payment_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <?php if (!$editable): ?>
        <p class="mb-0">This payment has already been decided.</p>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data" class="row g-3">
            <?php csrf_input(); ?>
            <?php require __DIR__ . '/payment_fields.php'; ?>
            <div class="col-12"><button class="btn btn-success" type="submit">Save payment details</button></div>
        </form>
    <?php endif; ?>
</section>
<a class="btn btn-outline-success" href="payment_list.php?id=<?= $id ?>">Back to payment</a>
<?php workspace_end(); ?>

