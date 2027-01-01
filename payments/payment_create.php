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
        flash_redirect('payment_view.php?id=' . $id, 'Payment submitted. Cash payments await staff receipt confirmation; other methods await payment verification.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$methods = $conn->query('SELECT * FROM payment_method WHERE is_deleted = 0 ORDER BY pm_id')->fetch_all(MYSQLI_ASSOC);
$selectedMethod = (int)field($_POST, 'method_id');
$reference = field($_POST, 'reference');
$hasProof = false;
$referenceForFilename = trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $reference), '_');
$userNumber = (string)($account['user_no'] ?? 'YourUserNo');
$suggestedFilename = $userNumber . '_' . ($referenceForFilename !== '' ? $referenceForFilename : 'PaymentReference');
workspace_start('Submit membership payment', $account, 'payments/payment_create.php');
show_error($error);
?>
<style>
.pay-hero{position:relative;overflow:hidden;border:1px solid rgba(48,82,61,.12);border-radius:22px;padding:1.5rem 1.7rem;background:linear-gradient(120deg,#fffdf5 0%,#f0f7ed 62%,#e5f2e8 100%);box-shadow:0 12px 30px rgba(35,65,47,.06);margin-bottom:1.25rem}
.pay-hero:after{content:"";position:absolute;width:190px;height:190px;border:24px solid rgba(191,157,54,.10);border-radius:50%;right:-65px;top:-105px}
.pay-kicker{font-size:.76rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#0d8279}
.pay-hero h2{font-weight:800;color:#294a38;margin:.25rem 0 .35rem}
.pay-hero p{color:#68766d;margin:0;max-width:680px}
.pay-shell{border:1px solid rgba(48,82,61,.12);border-radius:22px;background:rgba(255,255,255,.88);box-shadow:0 12px 30px rgba(35,65,47,.055);padding:1.35rem}
.pay-section-title{font-weight:800;color:#294a38;margin-bottom:1rem}
.pay-summary{height:100%;border-radius:18px;padding:1.25rem;background:linear-gradient(145deg,#31533e,#244333);color:#fff;position:relative;overflow:hidden}
.pay-summary:after{content:"";position:absolute;width:125px;height:125px;border:18px solid rgba(255,255,255,.08);border-radius:50%;right:-45px;bottom:-60px}
.pay-summary .small{color:rgba(255,255,255,.72)}.pay-summary .amount{font-size:clamp(1.7rem,3vw,2.25rem);font-weight:800;letter-spacing:-.03em}
.pay-icon{display:inline-grid;place-items:center;width:48px;height:48px;border-radius:15px;background:#e8c95c;color:#294a38;font-size:1.45rem;margin-bottom:1rem}
.pay-form-label{font-weight:700;color:#294a38}.pay-help{border-radius:13px;background:#f4f7ef;border:1px solid #e2eadc;padding:.85rem 1rem;color:#66756a;font-size:.88rem}
.pay-field .form-control,.pay-field .form-select{min-height:48px;border-radius:12px;border-color:#d5dfd5}.pay-field .form-control:focus,.pay-field .form-select:focus{border-color:#0d8279;box-shadow:0 0 0 .2rem rgba(13,130,121,.12)}
.pay-field input[type="file"].form-control{display:block;width:100%;min-height:48px;height:48px;padding:.375rem .5rem;line-height:1.5;overflow:hidden}
.pay-field input[type="file"].form-control::file-selector-button{height:46px;margin:-.375rem .75rem -.375rem -.5rem;padding:.65rem 1rem;border:0;border-right:1px solid #d5dfd5;border-radius:11px 0 0 11px;background:#f1f5ed;color:#294a38;font-weight:650;vertical-align:middle}
.pay-field input[type="file"].form-control::file-selector-button:hover{background:#e7efe2}
.pay-btn{border-radius:12px;padding:.7rem 1.15rem;font-weight:750}.pay-info{border:1px solid #e4eadf;border-radius:15px;padding:1rem;background:#fbfcf8;height:100%}.pay-info .label{font-size:.76rem;text-transform:uppercase;letter-spacing:.06em;color:#78847b;font-weight:800;margin-bottom:.3rem}.pay-info .value{color:#294a38;font-weight:650;overflow-wrap:anywhere}
.pay-table-wrap{border:1px solid #e3eade;border-radius:16px;overflow:hidden}.pay-table{margin:0;vertical-align:middle}.pay-table thead th{background:#eef4e6;color:#36533d;font-size:.8rem;text-transform:uppercase;letter-spacing:.035em;border:0;padding:1rem .85rem;white-space:nowrap}.pay-table tbody td{padding:1rem .85rem;border-color:#edf1e9}.pay-table tbody tr:hover{background:#fbfcf7}.pay-ref{font-weight:800;color:#087f78;text-decoration:none}.pay-ref:hover{text-decoration:underline}.pay-filter{background:#f8faf5;border:1px solid #e5ebdf;border-radius:16px;padding:1rem}.pay-empty{border:1px dashed #cbd9ca;background:#fbfcf8;border-radius:16px;padding:2rem;text-align:center;color:#6b786e}
@media(max-width:767.98px){.pay-hero{padding:1.2rem}.pay-shell{padding:1rem}.pay-table thead th,.pay-table tbody td{padding:.75rem .65rem}}
</style>
<div class="pay-hero">
    <div class="pay-kicker">MemberConnect · Payments</div>
    <h2>Submit membership payment</h2>
    <p>Choose your payment method and provide the relevant details. Cash payments are confirmed when the institute receives the cash; other methods are checked by the membership team.</p>
</div>
<?php if (!$pending || $pending['fee_due'] === null): ?>
    <section class="pay-shell text-center py-5">
        <div class="pay-icon">✓</div><h3 class="pay-section-title">No payment is due right now</h3>
        <p class="text-secondary mb-3">There are no membership requests awaiting payment on your account.</p>
        <a class="btn btn-outline-success pay-btn" href="payment_view.php">View my payments</a>
    </section>
<?php elseif (payment_in_review($conn, (int)$pending['subscription_id'])): ?>
    <section class="pay-shell text-center py-5">
        <div class="pay-icon">⌛</div><h3 class="pay-section-title">Your payment is being reviewed</h3>
        <p class="text-secondary mb-3">Your payment is awaiting the next staff action. Cash payments await receipt confirmation; other methods await payment verification. You can follow its progress from My Payments.</p>
        <a class="btn btn-success pay-btn" href="payment_view.php">View payment status</a>
    </section>
<?php else: ?>
<div class="row g-4 align-items-stretch">
    <div class="col-lg-4">
        <aside class="pay-summary">
            <div class="pay-icon">₨</div><div class="small text-uppercase fw-bold mb-2">Payment summary</div>
            <div class="h5 fw-bold mb-1"><?= h($pending['tier']) ?></div>
            <div class="small mb-4"><?= h($pending['s_type']) ?> membership</div>
            <div class="small">Amount due</div><div class="amount"><?= h(money($pending['fee_due'])) ?></div>
            <hr class="border-light opacity-25 my-4">
            <div class="small">Please check the amount and payment method before submitting. Cash payments remain pending until staff confirms receipt. Payment slips and vouchers remain pending until staff verifies the evidence.</div>
        </aside>
    </div>
    <div class="col-lg-8">
        <section class="pay-shell h-100">
            <h3 class="pay-section-title">Payment information</h3>
            <?php if (amount_cents($pending['fee_due']) === 0): ?>
                <div class="alert alert-info rounded-3">This request has no fee. Select Cash; a transaction reference is not required. Staff will confirm receipt/waiver before the membership is activated.</div>
            <?php else: ?>
                <p class="text-secondary mb-4">Enter the transaction reference for card, payment slip or voucher payments. Cash payments do not need a transaction reference.</p>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="row g-3">
                <?php csrf_input(); ?>
                <input type="hidden" name="subscription_id" value="<?= h($pending['subscription_id']) ?>">
                <div class="col-md-6 pay-field">
                    <label for="method_id" class="form-label pay-form-label">Payment method <span class="text-danger">*</span></label>
                    <select class="form-select" name="method_id" id="method_id" required>
                        <option value="">Choose a method</option>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?= h($method['pm_id']) ?>" data-requires-proof="<?= $method['requires_proof'] ? '1' : '0' ?>" <?= $selectedMethod === (int)$method['pm_id'] ? 'selected' : '' ?>><?= h($method['description']) ?><?= $method['requires_proof'] ? ' (evidence required)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 pay-field">
                    <label for="reference" class="form-label pay-form-label">Transaction reference number <span class="text-secondary fw-normal" id="reference-required">(required for non-cash payments)</span></label>
                    <input class="form-control" name="reference" id="reference" maxlength="50" value="<?= h($reference) ?>" placeholder="Enter your bank / receipt reference">
                </div>
                <div class="col-12 pay-field">
                    <label for="payment_proof" class="form-label pay-form-label">Payment evidence <span class="text-secondary fw-normal">(if required)</span></label>
                    <input type="file" class="form-control" name="payment_proof" id="payment_proof" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="payment-help">
                    <div class="pay-help mt-2" id="payment-help">
                        <div class="fw-bold text-dark mb-1">Attachment guidelines</div>
                        Upload one PDF, JPG or PNG file (maximum 2 MB). Evidence is required for Card, Payment slip and Voucher payments. Cash payments do not require an upload; staff will confirm receipt of cash at the institute.
                        <div class="mt-2"><strong>File naming format:</strong> <code><?= h($suggestedFilename) ?>.pdf</code> (use the correct .jpg or .png extension). Use your user number, an underscore and your transaction reference. Example: <code>100026_ABC123.pdf</code>.</div>
                    </div>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                    <button class="btn btn-success pay-btn" type="submit">Submit payment details <span aria-hidden="true">→</span></button>
                    <a class="btn btn-outline-success pay-btn" href="payment_view.php">My payments</a>
                </div>
            </form>
        </section>
    </div>
</div>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[enctype="multipart/form-data"]');
    const method = document.getElementById('method_id');
    const evidence = document.getElementById('payment_proof');
    if (!form || !method || !evidence) return;
    const reference = document.getElementById('reference');
    const updateReferenceRequirement = function () {
        const option = method.options[method.selectedIndex];
        const isCash = option && option.textContent.trim().toLowerCase().startsWith('cash');
        if (reference) {
            reference.required = !isCash;
            reference.placeholder = isCash ? 'Not required for cash payments' : 'Enter your bank / receipt reference';
        }
    };
    method.addEventListener('change', updateReferenceRequirement);
    updateReferenceRequirement();
    form.addEventListener('submit', function (event) {
        const option = method.options[method.selectedIndex];
        const required = option && option.dataset.requiresProof === '1';
        const isCash = option && option.textContent.trim().toLowerCase().startsWith('cash');
        const reference = document.getElementById('reference');
        if (reference) reference.required = !isCash;
        if (!isCash && reference && !reference.value.trim()) {
            event.preventDefault();
            alert('Please enter the transaction reference for this payment method.');
            reference.focus();
            return;
        }
        if (required && !evidence.files.length) {
            event.preventDefault();
            alert('Please upload payment evidence for the selected payment method.');
            evidence.focus();
        }
    });
});
</script>
<?php workspace_end(); ?>

