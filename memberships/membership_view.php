<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$userId = (int)$account['user_id'];
$member = member_record($conn, $userId);
$terms = membership_terms($conn, $member);
$app = open_application($conn, $userId);
$current = $terms['current'];
$future = $terms['future'];
$pending = $terms['pending'];
$currentStatus = membership_status($current, settings($conn));
$paymentOpen = $pending && payment_in_review($conn, (int)$pending['subscription_id']);
$canChange = in_array($currentStatus, ['Active', 'Expiring', 'Grace'], true);
$canRenew = $canChange && !$app && !$pending && !$future && $current['tier_active'];
$canApply = !$app && allowed_request($terms, $currentStatus);
$history = $member ? $conn->execute_query(
    "SELECT p.payment_id, p.amount, p.reference_no, p.payemnt_date, p.status, p.verification_notes,
            c.name AS tier, pm.description AS method, s.s_type, s.start_date, s.end_date,
            r.receipt_no, cert.certificate_no
     FROM payments p JOIN payment_method pm ON pm.pm_id = p.pm_id
     JOIN membership_subscription s ON s.subscription_id = p.subscription_id
     JOIN membership_category c ON c.category_id = s.category_id
     LEFT JOIN payment_receipts r ON r.payment_id = p.payment_id
     LEFT JOIN membership_certificates cert ON cert.subscription_id = s.subscription_id
     WHERE s.member_id = ?
     ORDER BY p.payemnt_date DESC, p.payment_id DESC",
    [$member['member_id']]
)->fetch_all(MYSQLI_ASSOC) : [];

workspace_start('My membership', $account, 'memberships/membership_view.php');
?>
<section class="workspace-panel">
    <div class="d-flex gap-2 flex-wrap align-items-center mb-3">
        <h2 class="mb-0">Membership status</h2>
        <?php state_badge($current ? $currentStatus : ($app || $pending ? 'Pending' : 'Non-member')); ?>
    </div>
    <?php if ($current): ?>
        <dl class="row mb-0">
            <dt class="col-sm-3">Membership number</dt><dd class="col-sm-9"><?= h($member['membership_no'] ?? '—') ?></dd>
            <dt class="col-sm-3">Tier</dt><dd class="col-sm-9"><?= h($current['tier']) ?></dd>
            <dt class="col-sm-3">Membership period</dt>
            <dd class="col-sm-9"><?= h(date_label($current['start_date'])) ?> to <?= h(date_label($current['end_date'])) ?></dd>
            <?php if ($currentStatus === 'Cancelled'): ?>
                <dt class="col-sm-3">Cancelled</dt><dd class="col-sm-9"><?= h(date_label($current['cancelled_at'])) ?></dd>
            <?php endif; ?>
        </dl>
    <?php else: ?>
        <p class="text-secondary">Your membership begins after staff verify the payment for your approved application.</p>
    <?php endif; ?>
    <?php if ($member && $member['membership_no']): ?>
        <a href="membership_edit.php" class="d-inline-block mt-2">Edit contact and professional details</a>
    <?php endif; ?>
    <?php if ($future): ?>
        <p class="mt-3 mb-0"><strong>Renewal scheduled</strong> · <?= h(date_label($future['start_date'])) ?> to <?= h(date_label($future['end_date'])) ?></p>
    <?php endif; ?>
    <?php if ($canRenew || $canApply): ?>
        <div class="d-flex gap-2 flex-wrap mt-3">
            <?php if ($canRenew): ?>
                <a class="btn btn-success" href="../subscription/subscription_create.php">Request renewal</a>
            <?php endif; ?>
            <?php if ($canApply): ?>
                <a href="../membership_application/application.php" class="btn btn-outline-success"><?= h(match ($currentStatus) {
                    'Active', 'Expiring' => 'Request an upgrade',
                    'Lapsed' => 'Request reactivation',
                    default => 'Apply for membership',
                }) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php if ($app || $pending): ?>
    <section class="workspace-panel" id="payment">
        <h2><?= $pending ? 'Membership payment' : 'Request in progress' ?></h2>
        <?php if ($app): ?>
            <p><a href="../membership_application/application.php?id=<?= h($app['application_id']) ?>">
                <?= h($app['request_type']) ?> application #<?= h($app['application_id']) ?>
            </a> · <?php state_badge($app['m_status']); ?></p>
        <?php endif; ?>
        <?php if ($pending): ?>
            <p><?= h($pending['s_type']) ?> · <?= h($pending['tier']) ?> · <strong><?= h(money($pending['fee_due'])) ?></strong></p>
            <?php if ($paymentOpen): ?>
                <p class="mb-2">Staff will review your payment. <a href="../payments/payment_list.php">View your payments</a>.</p>
            <?php elseif ($pending['fee_due'] !== null): ?>
                <a class="btn btn-success mb-2" href="../payments/payment_create.php">Submit payment for verification</a>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!$paymentOpen): ?>
            <?php if ($app): ?>
                <a class="btn btn-outline-secondary btn-sm" href="../membership_application/application_delete.php?id=<?= h($app['application_id']) ?>">Withdraw request</a>
            <?php elseif ($pending): ?>
                <a class="btn btn-outline-secondary btn-sm" href="../subscription/subscription_delete.php?id=<?= h($pending['subscription_id']) ?>">Withdraw renewal request</a>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
<section class="workspace-panel" id="history">
    <h2>Payment history and documents</h2>
    <p><a href="../payments/payment_list.php">Open my payments</a> · <a href="../subscription/subscription_list.php">View subscriptions</a></p>
    <?php if (!$history): ?><p class="text-secondary mb-0">You have no payments yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Tier and type</th><th>Payment</th><th>Submitted</th><th>Status</th><th>Documents</th></tr></thead>
                <tbody>
                    <?php foreach ($history as $payment): ?>
                        <tr>
                            <td><?= h($payment['tier']) ?><br><span class="small text-secondary"><?= h($payment['s_type']) ?></span></td>
                            <td><?= h(money($payment['amount'])) ?><br><span class="small text-secondary"><?= h($payment['method'] . ' · ' . $payment['reference_no']) ?></span></td>
                            <td><?= h(date_label($payment['payemnt_date'])) ?></td>
                            <td><?php state_badge($payment['status']); ?>
                                <?php if ($payment['verification_notes']): ?>
                                    <div class="small timeline-note"><?= h($payment['verification_notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($payment['status'] === 'Success' && $payment['receipt_no']): ?>
                                    <a class="d-block" href="../payments/download.php?kind=receipt&amp;id=<?= h($payment['payment_id']) ?>">Receipt (PDF)</a>
                                <?php endif; ?>
                                <?php if ($payment['status'] === 'Success' && $payment['certificate_no']): ?>
                                    <a class="d-block" href="../payments/download.php?kind=certificate&amp;id=<?= h($payment['payment_id']) ?>">Certificate (PDF)</a>
                                    <a class="d-block small" href="../payments/download.php?kind=certificate&amp;id=<?= h($payment['payment_id']) ?>&amp;format=print">Print view</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php if ($canChange && !$paymentOpen): ?>
    <section class="workspace-panel">
        <h2>Cancel membership</h2>
        
        <a class="btn btn-outline-danger" href="membership_delete.php">Review cancellation</a>
    </section>
<?php endif; ?>
<?php workspace_end(); ?>

