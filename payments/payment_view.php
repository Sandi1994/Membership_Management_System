<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/email_service.php';

// Keep the existing shared download.php for application-document links, while allowing
// payment evidence, receipts and certificates to be opened through this page.
if (isset($_GET['download'])) {
    $_GET['kind'] = field($_GET, 'download');
    require __DIR__ . '/download.php';
    exit;
}

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$office = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$owner = $office ? 0 : (int)$account['user_id'];
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
$error = '';

// Process an applicant's withdrawal directly from the payment list.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && field($_POST, 'action') === 'withdraw_payment') {
    if ($office) {
        http_response_code(403);
        exit('You are not allowed to withdraw this payment.');
    }
    try {
        check_form_token();
        $withdrawId = whole_number(field($_POST, 'payment_id'), 1, PHP_INT_MAX);
        if (!$withdrawId) {
            throw new DomainException('Select a valid payment to withdraw.');
        }
        withdraw_payment_record($conn, (int)$account['user_id'], $withdrawId);
        $returnQuery = http_build_query([
            'stage' => field($_POST, 'stage') ?: 'All',
            'q' => field($_POST, 'q'),
            'page' => whole_number(field($_POST, 'page'), 1, 100000) ?? 1,
        ]);
        flash_redirect('payment_view.php?' . $returnQuery, 'Payment submission withdrawn.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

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
            flash_redirect('payment_view.php?id=' . $id, 'Payment decision saved.');
        } catch (Throwable $failure) {
            $error = request_error($failure);
            $payment = payment_record($conn, $id) ?? $payment;
        }
    }
    workspace_start('Payment ' . payment_reference_number((int)$payment['payment_id']), $account, 'payments/payment_view.php');
    show_error($error);
    ?>
    <style>
    .payment-detail-page{color:#294638}
    .payment-detail-hero{position:relative;overflow:hidden;border:1px solid #dce7d8;border-radius:22px;padding:1.5rem 1.7rem;background:linear-gradient(120deg,#f8f8e9 0%,#eff5e9 58%,#e6f1e8 100%);margin-bottom:1.25rem}
    .payment-detail-hero:after{content:"";position:absolute;width:180px;height:180px;border:22px solid rgba(194,166,73,.13);border-radius:50%;right:-55px;top:-105px;pointer-events:none}
    .payment-detail-kicker{font-size:.74rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#087f76}
    .payment-detail-title{font-size:clamp(1.35rem,2.4vw,1.8rem);font-weight:800;color:#244b39;margin:.25rem 0}
    .payment-detail-subtitle{color:#68786d;margin:0}
    .payment-detail-ref{display:inline-flex;align-items:center;gap:.45rem;padding:.45rem .75rem;border:1px solid #d7e3d5;border-radius:999px;background:rgba(255,255,255,.7);color:#24634f;font-size:.85rem;font-weight:750}
    .payment-detail-card{border:1px solid #e0e8dc;border-radius:20px;background:#fffefa;box-shadow:0 10px 28px rgba(39,69,48,.045);padding:1.35rem}
    .payment-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem}
    .payment-detail-item{min-width:0;border:1px solid #e5ebdf;border-radius:15px;padding:1rem 1.05rem;background:linear-gradient(145deg,#fffefa,#f8faf4)}
    .payment-detail-item--amount{background:linear-gradient(135deg,#28523e,#1d493c);border-color:#28523e;color:#fff}
    .payment-detail-label{font-size:.72rem;font-weight:800;letter-spacing:.085em;text-transform:uppercase;color:#7b887e;margin-bottom:.4rem}
    .payment-detail-item--amount .payment-detail-label{color:#d7e5d9}
    .payment-detail-value{font-size:1rem;font-weight:700;color:#294638;overflow-wrap:anywhere}
    .payment-detail-item--amount .payment-detail-value{font-size:clamp(1.55rem,3vw,2rem);color:#fff;letter-spacing:-.025em}
    .payment-detail-item--reference .payment-detail-value{color:#087f76}
    .payment-detail-evidence{display:flex;align-items:center;gap:.75rem;min-width:0}
    .payment-detail-file-icon{display:grid;place-items:center;flex:0 0 40px;height:40px;border-radius:12px;background:#f8eeee;color:#a34d49;font-size:.65rem;font-weight:850}
    .payment-detail-file-name{min-width:0;flex:1;overflow-wrap:anywhere;font-size:.88rem;font-weight:650;color:#294638}
    .payment-detail-action{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;padding:.55rem .9rem;border:1px solid #d6e4d7;border-radius:10px;background:#edf5ed;color:#176b58;text-decoration:none;font-size:.84rem;font-weight:750;white-space:nowrap}
    .payment-detail-action:hover{background:#e1eee2;color:#125442}
    .payment-detail-documents{display:flex;flex-wrap:wrap;gap:.75rem}
    .payment-detail-document{display:inline-flex;align-items:center;gap:.6rem;padding:.75rem .95rem;border:1px solid #dce7d9;border-radius:12px;background:#f7faf4;color:#176b58;text-decoration:none;font-weight:750}
    .payment-detail-document:hover{border-color:#c9d9c8;background:#eef5e9;color:#125442}
    .payment-detail-document-mark{display:grid;place-items:center;width:32px;height:32px;border-radius:9px;background:#e5f0e5;color:#087f76;font-size:.85rem}
    .payment-detail-section-title{font-size:1.05rem;font-weight:800;color:#294638;margin:0 0 1rem}
    .payment-detail-notes{white-space:pre-wrap;line-height:1.6}
    .payment-detail-back{border-radius:11px;font-weight:750;padding:.65rem 1rem}
    @media(max-width:640px){.payment-detail-hero{padding:1.2rem}.payment-detail-card{padding:1rem}.payment-detail-grid{grid-template-columns:1fr}.payment-detail-evidence{flex-wrap:wrap}.payment-detail-file-name{flex-basis:calc(100% - 55px)}.payment-detail-action{margin-left:52px}}
    </style>
    <main class="payment-detail-page">
        <header class="payment-detail-hero">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index:1">
                <div>
                    <div class="payment-detail-kicker">MemberConnect · Payment record</div>
                    <h1 class="payment-detail-title">Payment <?= h(payment_reference_number((int)$payment['payment_id'])) ?></h1>
                    <p class="payment-detail-subtitle">Review the submitted payment information and verification details.</p>
                </div>
                <div class="d-flex flex-column align-items-start align-items-sm-end gap-2">
                    <?php state_badge($payment['status']); ?>
                    <span class="payment-detail-ref">Payment record #<?= h((int)$payment['payment_id']) ?></span>
                </div>
            </div>
        </header>

        <section class="payment-detail-card mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <div class="payment-detail-kicker">Membership payment</div>
                    <h2 class="payment-detail-title mb-1"><?= h($payment['s_type'] . ' · ' . $payment['tier']) ?></h2>
                    <p class="payment-detail-subtitle">Submitted <?= h(date_label($payment['payemnt_date'])) ?></p>
                </div>
                <div class="payment-detail-item payment-detail-item--amount" style="min-width:min(100%,245px)">
                    <div class="payment-detail-label">Amount submitted</div>
                    <div class="payment-detail-value"><?= h(money($payment['amount'])) ?></div>
                </div>
            </div>

            <div class="payment-detail-grid">
                <div class="payment-detail-item">
                    <div class="payment-detail-label">Account</div>
                    <div class="payment-detail-value"><?= h($payment['f_name'] . ' ' . $payment['l_name']) ?> · <?= h($payment['user_no']) ?></div>
                </div>
                <div class="payment-detail-item">
                    <div class="payment-detail-label">Payment method</div>
                    <div class="payment-detail-value"><?= h($payment['method']) ?></div>
                </div>
                <div class="payment-detail-item payment-detail-item--reference">
                    <div class="payment-detail-label">System payment reference</div>
                    <div class="payment-detail-value"><?= h(payment_reference_number((int)$payment['payment_id'])) ?></div>
                </div>
                <div class="payment-detail-item">
                    <div class="payment-detail-label">Transaction reference</div>
                    <div class="payment-detail-value"><?= h($payment['reference_no'] ?: 'Not provided') ?></div>
                </div>
                <div class="payment-detail-item">
                    <div class="payment-detail-label">Payment evidence</div>
                    <?php if ($payment['has_proof']): ?>
                        <div class="payment-detail-evidence">
                            <span class="payment-detail-file-icon" aria-hidden="true">PDF</span>
                            <span class="payment-detail-file-name"><?= h(basename((string)$payment['slip_path'])) ?></span>
                            <a class="payment-detail-action" href="payment_view.php?download=payment&amp;id=<?= h($id) ?>" target="_blank" rel="noopener">View evidence ↗</a>
                        </div>
                    <?php else: ?>
                        <div class="payment-detail-value">No evidence attached</div>
                    <?php endif; ?>
                </div>
                <?php if ($payment['verifier']): ?>
                    <div class="payment-detail-item">
                        <div class="payment-detail-label">Last reviewed by</div>
                        <div class="payment-detail-value"><?= h($payment['verifier']) ?> · <?= h(date_label($payment['verified_at'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($payment['verification_notes']): ?>
                <div class="payment-detail-item mt-3">
                    <div class="payment-detail-label">Review notes</div>
                    <div class="payment-detail-value payment-detail-notes"><?= h($payment['verification_notes']) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($payment['status'] === 'Success'): ?>
                <div class="border-top mt-4 pt-4">
                    <h3 class="payment-detail-section-title">Available documents</h3>
                    <div class="payment-detail-documents">
                        <a class="payment-detail-document" href="payment_view.php?download=receipt&amp;id=<?= h($id) ?>">
                            <span class="payment-detail-document-mark" aria-hidden="true">▤</span> Payment receipt
                        </a>
                        <a class="payment-detail-document" href="payment_view.php?download=certificate&amp;id=<?= h($id) ?>&amp;format=print">
                            <span class="payment-detail-document-mark" aria-hidden="true">✧</span> Membership certificate
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php if (!$office && $payment['s_status'] === 'Pending' && in_array($payment['status'], ['Pending', 'On Hold'], true)): ?>
        <div class="d-flex gap-2 flex-wrap mb-3">
            <a href="payment_update.php?id=<?= $id ?>" class="btn btn-success">Edit payment details</a>
        </div>
    <?php endif; ?>
    <?php if ((int)$account['role_id'] === STAFF && $payment['s_status'] === 'Pending'
        && in_array($payment['status'], ['Pending', 'On Hold'], true)): ?>
        <section class="workspace-panel">
            <h2><?= strtolower(trim((string)$payment['method'])) === 'cash' ? 'Confirm cash receipt' : 'Verify payment' ?></h2>
            <p class="text-secondary"><?= strtolower(trim((string)$payment['method'])) === 'cash' ? 'Confirm that the cash has physically been received by the institute. Do not mark this payment successful before receiving the cash.' : 'Confirm the amount and transaction reference against the institute’s payment record and supporting evidence.' ?></p>
            <form method="post">
                <?php csrf_input(); ?>
                <label for="notes" class="form-label">Review notes (required for hold or decline)</label>
                <textarea id="notes" name="notes" class="form-control mb-3" maxlength="255" rows="3"><?= h(field($_POST, 'notes')) ?></textarea>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-success" type="submit" name="decision" value="Success"><?= strtolower(trim((string)$payment['method'])) === 'cash' ? 'Confirm cash received and complete' : 'Verify payment and issue documents' ?></button>
                    <?php if ($payment['status'] === 'Pending'): ?>
                        <button class="btn btn-outline-secondary" type="submit" name="decision" value="On Hold">Place on hold</button>
                    <?php endif; ?>
                    <button class="btn btn-outline-danger" type="submit" name="decision" value="Decline">Decline payment</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
    <a class="btn btn-outline-success" href="payment_view.php">Back to payments</a>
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
    "SELECT p.payment_id, p.amount, p.reference_no, p.payemnt_date, p.status, s.s_status,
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
workspace_start($pageTitle, $account, 'payments/payment_view.php' . ($documents ? '?stage=Success' : ''),
    description: $documents ? 'Open a verified payment to download its receipt and any available membership certificate.' : 'Find payment records and check their status.');
?>
<style>
.pay-hero{position:relative;overflow:hidden;border:1px solid rgba(48,82,61,.12);border-radius:22px;padding:1.5rem 1.7rem;background:linear-gradient(120deg,#fffdf5 0%,#f0f7ed 62%,#e5f2e8 100%);box-shadow:0 12px 30px rgba(35,65,47,.06);margin-bottom:1.25rem}
.pay-hero:after{content:"";position:absolute;width:190px;height:190px;border:24px solid rgba(191,157,54,.10);border-radius:50%;right:-65px;top:-105px}
.pay-kicker{font-size:.76rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#0d8279}
.pay-hero h2{font-size:1.5rem;font-weight:750;color:#294a38;margin:.25rem 0 .35rem}
.pay-hero p{color:#68766d;margin:0;max-width:680px}
.pay-shell{border:1px solid rgba(48,82,61,.12);border-radius:22px;background:rgba(255,255,255,.88);box-shadow:0 12px 30px rgba(35,65,47,.055);padding:1.35rem}
.pay-section-title{font-size:1.3rem;font-weight:750;color:#294a38;margin-bottom:1rem}
.pay-summary{height:100%;border-radius:18px;padding:1.25rem;background:linear-gradient(145deg,#31533e,#244333);color:#fff;position:relative;overflow:hidden}
.pay-summary:after{content:"";position:absolute;width:125px;height:125px;border:18px solid rgba(255,255,255,.08);border-radius:50%;right:-45px;bottom:-60px}
.pay-summary .small{color:rgba(255,255,255,.72)}.pay-summary .amount{font-size:clamp(1.7rem,3vw,2.25rem);font-weight:800;letter-spacing:-.03em}
.pay-icon{display:inline-grid;place-items:center;width:48px;height:48px;border-radius:15px;background:#e8c95c;color:#294a38;font-size:1.45rem;margin-bottom:1rem}
.pay-form-label{font-weight:700;color:#294a38}.pay-help{border-radius:13px;background:#f4f7ef;border:1px solid #e2eadc;padding:.85rem 1rem;color:#66756a;font-size:.88rem}
.pay-field .form-control,.pay-field .form-select{min-height:48px;border-radius:12px;border-color:#d5dfd5}.pay-field .form-control:focus,.pay-field .form-select:focus{border-color:#0d8279;box-shadow:0 0 0 .2rem rgba(13,130,121,.12)}
.pay-btn{border-radius:12px;padding:.7rem 1.15rem;font-weight:750}.pay-info{border:1px solid #e4eadf;border-radius:15px;padding:1rem;background:#fbfcf8;height:100%}.pay-info .label{font-size:.76rem;text-transform:uppercase;letter-spacing:.06em;color:#78847b;font-weight:800;margin-bottom:.3rem}.pay-info .value{color:#294a38;font-weight:650;overflow-wrap:anywhere}
.pay-evidence{display:flex;align-items:center;gap:.65rem;margin-top:.2rem;min-width:0}
.pay-evidence-icon{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border-radius:8px;background:#f8eeee;color:#a34d49;font-size:.62rem;font-weight:800;letter-spacing:.02em}
.pay-evidence-name{flex:1;min-width:0;color:#294a38;font-size:.88rem;font-weight:600;overflow-wrap:anywhere;line-height:1.35}
.pay-evidence-action{flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;padding:.4rem .7rem;border-radius:8px;background:#eaf3e9;color:#176b58;text-decoration:none;font-size:.8rem;font-weight:700}
.pay-evidence-action:hover{background:#dcebdc;color:#125442}
@media(max-width:575.98px){.pay-evidence{flex-wrap:wrap}.pay-evidence-name{flex-basis:calc(100% - 48px)}.pay-evidence-action{margin-left:42px}}
.pay-table-wrap{border:1px solid #e3eade;border-radius:16px;overflow:hidden}.pay-table{margin:0;vertical-align:middle}.pay-table thead th{background:#eef4e6;color:#36533d;font-size:.8rem;text-transform:uppercase;letter-spacing:.035em;border:0;padding:1rem .85rem;white-space:nowrap}.pay-table tbody td{padding:1rem .85rem;border-color:#edf1e9}.pay-table tbody tr:hover{background:#fbfcf7}.pay-ref{font-weight:800;color:#087f78;text-decoration:none}.pay-ref:hover{text-decoration:underline}.pay-filter{background:#f8faf5;border:1px solid #e5ebdf;border-radius:16px;padding:1rem}.pay-empty{border:1px dashed #cbd9ca;background:#fbfcf8;border-radius:16px;padding:2rem;text-align:center;color:#6b786e}
@media(max-width:767.98px){.pay-hero{padding:1.2rem}.pay-shell{padding:1rem}.pay-table thead th,.pay-table tbody td{padding:.75rem .65rem}}
</style>
<div class="pay-hero"><div class="pay-kicker">MemberConnect · Payment centre</div><h2><?= h($pageTitle) ?></h2><p><?= $documents ? 'Your verified payment documents are available here.' : 'Keep track of your membership payments, review their status and open a record for more details.' ?></p></div>
<section class="pay-shell">
    <form method="get" class="pay-filter row g-3 align-items-end mb-4">
        <div class="col-lg"><label class="form-label pay-form-label" for="q">Search payments</label><input id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100" placeholder="Name, user number or payment reference"></div>
        <div class="col-sm-7 col-lg-3"><label class="form-label pay-form-label" for="stage">Payment status</label><select class="form-select" name="stage" id="stage"><?php foreach ($stages as $state): ?><option <?= $stage === $state ? 'selected' : '' ?>><?= h($state) ?></option><?php endforeach; ?></select></div>
        <div class="col-sm-auto"><button class="btn btn-success pay-btn" type="submit"><span aria-hidden="true">⌕</span> Filter payments</button></div>
    </form>
    <?php if (!$payments): ?>
        <div class="pay-empty"><div class="display-6 mb-2">▤</div><h3 class="h5 fw-bold text-dark">No payments found</h3><p class="mb-0">Try changing the search text or selecting a different status.</p></div>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h3 class="pay-section-title mb-1">Payment records</h3><p class="text-secondary small mb-0">Select a payment reference to see its full details.</p></div><span class="badge rounded-pill text-bg-light border px-3 py-2"><?= count($payments) > 50 ? '50+' : count($payments) ?> records shown</span></div>
        <div class="pay-table-wrap"><div class="table-responsive"><table class="table pay-table">
            <thead><tr><th>Payment reference</th><th>Account</th><th>Membership</th><th>Amount</th><th>Submitted</th><th>Status</th><?php if (!$office): ?><th>Action</th><?php endif; ?></tr></thead>
            <tbody><?php foreach (array_slice($payments, 0, 50) as $payment): ?><tr>
                <td><a class="pay-ref" href="?id=<?= h($payment['payment_id']) ?>"><?= h(payment_reference_number((int)$payment['payment_id'])) ?></a></td>
                <td class="fw-semibold"><?= h($payment['payer']) ?></td><td><?= h($payment['tier'] . ' · ' . $payment['s_type']) ?></td>
                <td class="fw-semibold text-nowrap"><?= h(money($payment['amount'])) ?></td><td class="text-nowrap"><?= h(date_label($payment['payemnt_date'])) ?></td><td><?php state_badge($payment['status']); ?></td>
                <?php if (!$office): ?><td><?php if (in_array($payment['status'], ['Pending', 'On Hold'], true) && $payment['s_status'] === 'Pending'): ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to withdraw this payment submission?');"><?php csrf_input(); ?><input type="hidden" name="action" value="withdraw_payment"><input type="hidden" name="payment_id" value="<?= h($payment['payment_id']) ?>"><input type="hidden" name="stage" value="<?= h($stage) ?>"><input type="hidden" name="q" value="<?= h($search) ?>"><input type="hidden" name="page" value="<?= h($page) ?>"><button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Withdraw</button></form>
                <?php else: ?><span class="text-secondary">—</span><?php endif; ?></td><?php endif; ?>
            </tr><?php endforeach; ?></tbody>
        </table></div></div>
    <?php endif; ?>
    <?php if ($page > 1 || $more): ?><nav class="mt-4 d-flex gap-2" aria-label="Payment pages"><?php foreach (['Previous' => $page - 1, 'Next' => $page + 1] as $label => $number): ?><?php if ($number > 0 && ($label === 'Previous' || $more)): ?><a class="btn btn-outline-success pay-btn" href="?<?= h(http_build_query(['stage' => $stage, 'q' => $search, 'page' => $number])) ?>"><?= h($label) ?></a><?php endif; ?><?php endforeach; ?></nav><?php endif; ?>
</section>
<?php workspace_end(); ?>

