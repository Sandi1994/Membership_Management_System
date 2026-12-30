<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [MEMBER]);
$userId = (int)$account['user_id'];
$member = member_record($conn, $userId);
$terms = membership_terms($conn, $member);
$current = $terms['current'];
$status = membership_status($current, settings($conn));

if (!$current || !in_array($status, ['Active', 'Expiring', 'Grace'], true)) {
    flash_redirect('membership_view.php', 'There is no active membership available to cancel.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        close_request($conn, $userId, true);
        flash_redirect('membership_view.php', 'Your membership has been cancelled. A confirmation email will be sent to your registered email address.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

workspace_start('Cancel membership', $account, 'memberships/membership_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <div class="d-flex align-items-start gap-3 mb-3">
        <span class="workspace-icon workspace-icon-gold"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
        <div>
            <h2 class="h5 mb-1">Cancel your membership?</h2>
            <p class="text-secondary mb-0">Please review what will happen before confirming.</p>
        </div>
    </div>

    <p>Are you sure you want to cancel your <strong><?= h($current['tier']) ?></strong> membership?</p>
    <ul class="text-secondary">
        <li>Your membership will be cancelled immediately.</li>
        <li>You will lose access to active-member benefits.</li>
        <li>Your account, membership number, payment history, receipts and certificates will remain available.</li>
        <li>You will receive a cancellation confirmation email at your registered email address.</li>
        <li>Previous payments will not be automatically refunded.</li>
    </ul>
    <div class="alert alert-warning" role="alert">
        This action cannot be undone. You will need to apply again if you wish to become a member in the future.
    </div>
    <form method="post" class="d-flex flex-wrap gap-2">
        <?php csrf_input(); ?>
        <button class="btn btn-danger" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> Yes, cancel my membership</button>
        <a class="btn btn-outline-success" href="membership_view.php">Keep my membership</a>
    </form>
</section>
<?php workspace_end(); ?>
