<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/email_service.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$office = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$owner = $office ? 0 : (int)$account['user_id'];
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
$error = '';

if (isset($_GET['id'])) {
    $payment = $id ? payment_record($conn, $id) : null;
    if (!$payment || (!$office && (int)$payment['user_id'] !== $owner)) {
        http_response_code(404);
        exit('Payment unavailable.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            check_form_token();
            $decision = field($_POST, 'decision');
            verify_payment($conn, $account, $id, $decision, field($_POST, 'notes'));
            try {
                $emailStatus = send_notification_now(
                    $conn,
                    (int)$payment['user_id'],
                    'payment:' . $id . ':' . $decision,
                    $mailFrom
                );
                if ($emailStatus === 'Failed') {
                    error_log('Payment decision email failed for payment ID ' . $id);
                }
            } catch (Throwable $mailError) {
                error_log('Payment decision email: ' . $mailError->getMessage());
            }
            flash_redirect('payment_list.php?id=' . $id, 'Payment decision saved.');
        } catch (Throwable $failure) {
            $error = request_error($failure);
            $payment = payment_record($conn, $id) ?? $payment;
        }
    }
    workspace_start('Payment #' . $id, $account, 'payments/payment_list.php');
    show_error($error);
    ?>
    <section class="workspace-panel">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h2 class="mb-0"><?= h($payment['s_type'] . ' · ' . $payment['tier']) ?></h2>
            <?php state_badge($payment['status']); ?>
        </div>
        <dl class="row mb-0">
            <dt class="col-sm-4">Account</dt>
            <dd class="col-sm-8"><?= h($payment['f_name'] . ' ' . $payment['l_name']) ?> · <?= h($payment['user_no']) ?></dd>
            <dt class="col-sm-4">Submitted amount</dt><dd class="col-sm-8"><?= h(money($payment['amount'])) ?></dd>
            <dt class="col-sm-4">Method</dt><dd class="col-sm-8"><?= h($payment['method']) ?></dd>
            <dt class="col-sm-4">Reference</dt><dd class="col-sm-8"><?= h($payment['reference_no']) ?></dd>
            <dt class="col-sm-4">Submitted</dt><dd class="col-sm-8"><?= h(date_label($payment['payemnt_date'])) ?></dd>
            <dt class="col-sm-4">Evidence</dt>
            <dd class="col-sm-8">
                <?php if ($payment['has_proof']): ?>
                    <a href="download.php?kind=payment&amp;id=<?= h($id) ?>"><?= h($payment['slip_path']) ?></a>
                <?php else: ?>None attached<?php endif; ?>
            </dd>
            <?php if ($payment['verifier']): ?>
                <dt class="col-sm-4">Last reviewed by</dt><dd class="col-sm-8"><?= h($payment['verifier']) ?> · <?= h(date_label($payment['verified_at'])) ?></dd>
            <?php endif; ?>
            <?php if ($payment['verification_notes']): ?>
                <dt class="col-sm-4">Review notes</dt><dd class="col-sm-8 timeline-note"><?= h($payment['verification_notes']) ?></dd>
            <?php endif; ?>
            <?php if ($payment['status'] === 'Success'): ?>
                <dt class="col-sm-4">Documents</dt>
                <dd class="col-sm-8 d-flex gap-3">
                    <a href="download.php?kind=receipt&amp;id=<?= h($id) ?>">Receipt (PDF)</a>
                    <a href="download.php?kind=certificate&amp;id=<?= h($id) ?>">Certificate (PDF)</a>
                </dd>
            <?php endif; ?>
        </dl>
    </section>
    <?php if (!$office && $payment['s_status'] === 'Pending' && in_array($payment['status'], ['Pending', 'On Hold'], true)): ?>
        <div class="d-flex gap-2 flex-wrap mb-3">
            <a href="payment_edit.php?id=<?= $id ?>" class="btn btn-success">Edit payment details</a>
            <a href="payment_delete.php?id=<?= $id ?>" class="btn btn-outline-danger">Withdraw payment</a>
        </div>
    <?php endif; ?>
    <?php if ((int)$account['role_id'] === STAFF && $payment['s_status'] === 'Pending'
        && in_array($payment['status'], ['Pending', 'On Hold'], true)): ?>
        <section class="workspace-panel">
            <h2>Verify payment</h2>
            <p class="text-secondary">Confirm the amount and reference against the institute’s payment record before verifying.</p>
            <form method="post">
                <?php csrf_input(); ?>
                <label for="notes" class="form-label">Review notes (required for hold or decline)</label>
                <textarea id="notes" name="notes" class="form-control mb-3" maxlength="255" rows="3"><?= h(field($_POST, 'notes')) ?></textarea>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-success" type="submit" name="decision" value="Success">Verify and issue documents</button>
                    <?php if ($payment['status'] === 'Pending'): ?>
                        <button class="btn btn-outline-secondary" type="submit" name="decision" value="On Hold">Place on hold</button>
                    <?php endif; ?>
                    <button class="btn btn-outline-danger" type="submit" name="decision" value="Decline">Decline payment</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
    <a class="btn btn-outline-success" href="payment_list.php">Back to payments</a>
    <?php
    workspace_end();
    exit;
}

$stage = field($_GET, 'stage') ?: ($office ? 'Awaiting review' : 'All');
$stages = ['Awaiting review', 'Pending', 'On Hold', 'Success', 'Decline', 'Withdrawn', 'All'];
if (!in_array($stage, $stages, true)) {
    $stage = 'All';
}
$search = mb_substr(field($_GET, 'q'), 0, 100);
$like = '%' . $search . '%';
$page = whole_number(field($_GET, 'page'), 1, 100000) ?? 1;
$payments = $conn->execute_query(
    "SELECT p.payment_id, p.amount, p.reference_no, p.payemnt_date, p.status,
            CONCAT(u.f_name, ' ', u.l_name) AS payer, c.name AS tier, s.s_type
     FROM payments p JOIN membership_subscription s ON s.subscription_id = p.subscription_id
     JOIN membership_category c ON c.category_id = s.category_id
     JOIN members m ON m.member_id = s.member_id JOIN users u ON u.user_id = m.user_id
     WHERE (? = 0 OR m.user_id = ?) AND (? = 'All' OR p.status = ? OR (? = 'Awaiting review' AND p.status IN ('Pending','On Hold')))
       AND (CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR p.reference_no LIKE ? OR CAST(u.user_no AS CHAR) LIKE ?)
     ORDER BY p.payemnt_date DESC, p.payment_id DESC LIMIT 51 OFFSET ?",
    [$owner, $owner, $stage, $stage, $stage, $like, $like, $like, ($page - 1) * 50]
)->fetch_all(MYSQLI_ASSOC);
$more = count($payments) > 50;

$documents = $stage === 'Success';
$pageTitle = $documents ? ($office ? 'Receipts and certificates' : 'My receipts and certificates')
    : ($office ? 'Membership payments' : 'My payments');
workspace_start($pageTitle, $account, 'payments/payment_list.php' . ($documents ? '?stage=Success' : ''),
    description: $documents ? 'Open a verified payment to download its receipt and any available membership certificate.' : 'Find payment records and check their status.');
?>
<section class="workspace-panel">
    <?php if (!$office): ?><p><a class="btn btn-success" href="payment_create.php">Submit payment</a></p><?php endif; ?>
    <form method="get" class="row g-2 align-items-end mb-3">
        <div class="col-sm">
            <label class="form-label" for="q">Name, user number or payment reference</label>
            <input id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100">
        </div>
        <div class="col-sm-auto">
            <label class="form-label" for="stage">Status</label>
            <select class="form-select" name="stage" id="stage">
                <?php foreach ($stages as $state): ?>
                    <option <?= $stage === $state ? 'selected' : '' ?>><?= h($state) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-auto"><button class="btn btn-success" type="submit">Filter</button></div>
    </form>
    <?php if (!$payments): ?><p class="mb-0 text-secondary">No payments match your filters.</p><?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Payment</th><th>Account</th><th>Tier and type</th><th>Amount</th><th>Submitted</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($payments, 0, 50) as $payment): ?>
                        <tr>
                            <td><a href="?id=<?= h($payment['payment_id']) ?>">#<?= h($payment['payment_id']) ?></a></td>
                            <td><?= h($payment['payer']) ?></td><td><?= h($payment['tier'] . ' · ' . $payment['s_type']) ?></td>
                            <td><?= h(money($payment['amount'])) ?></td>
                            <td><?= h(date_label($payment['payemnt_date'])) ?></td><td><?php state_badge($payment['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($page > 1 || $more): ?>
        <nav class="mt-3 d-flex gap-2" aria-label="Payment pages">
            <?php foreach (['Previous' => $page - 1, 'Next' => $page + 1] as $label => $number): ?>
                <?php if ($number > 0 && ($label === 'Previous' || $more)): ?>
                    <a class="btn btn-outline-success btn-sm" href="?<?= h(http_build_query(['stage' => $stage, 'q' => $search, 'page' => $number])) ?>"><?= h($label) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>

