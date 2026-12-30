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
$editable = in_array($payment['status'], ['Pending', 'On Hold'], true) && $payment['s_status'] === 'Pending';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        update_payment_record($conn, (int)$account['user_id'], $id, $_POST);
        flash_redirect('payment_view.php?id=' . $id, 'Payment details saved. Cash payments await staff receipt confirmation; other methods await payment verification.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$methods = $conn->query('SELECT * FROM payment_method WHERE is_deleted = 0 ORDER BY pm_id')->fetch_all(MYSQLI_ASSOC);
$selectedMethod = (int)($_POST['method_id'] ?? $payment['pm_id']);
$reference = array_key_exists('reference', $_POST) ? field($_POST, 'reference') : (string)$payment['reference_no'];
$hasProof = (bool)$payment['has_proof'];
$referenceForFilename = trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $reference), '_');
$suggestedFilename = (string)$payment['user_no'] . '_' . ($referenceForFilename !== '' ? $referenceForFilename : 'PaymentReference');
workspace_start('Update payment ' . payment_reference_number((int)$payment['payment_id']), $account, 'payments/payment_view.php');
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
.pay-btn{border-radius:12px;padding:.7rem 1.15rem;font-weight:750}.pay-info{border:1px solid #e4eadf;border-radius:15px;padding:1rem;background:#fbfcf8;height:100%}.pay-info .label{font-size:.76rem;text-transform:uppercase;letter-spacing:.06em;color:#78847b;font-weight:800;margin-bottom:.3rem}.pay-info .value{color:#294a38;font-weight:650;overflow-wrap:anywhere}
.pay-table-wrap{border:1px solid #e3eade;border-radius:16px;overflow:hidden}.pay-table{margin:0;vertical-align:middle}.pay-table thead th{background:#eef4e6;color:#36533d;font-size:.8rem;text-transform:uppercase;letter-spacing:.035em;border:0;padding:1rem .85rem;white-space:nowrap}.pay-table tbody td{padding:1rem .85rem;border-color:#edf1e9}.pay-table tbody tr:hover{background:#fbfcf7}.pay-ref{font-weight:800;color:#087f78;text-decoration:none}.pay-ref:hover{text-decoration:underline}.pay-filter{background:#f8faf5;border:1px solid #e5ebdf;border-radius:16px;padding:1rem}.pay-empty{border:1px dashed #cbd9ca;background:#fbfcf8;border-radius:16px;padding:2rem;text-align:center;color:#6b786e}
@media(max-width:767.98px){.pay-hero{padding:1.2rem}.pay-shell{padding:1rem}.pay-table thead th,.pay-table tbody td{padding:.75rem .65rem}}
</style>
<div class="pay-hero">
    <div class="pay-kicker">MemberConnect · Payment maintenance</div>
    <h2>Update payment details</h2>
    <p>Review your saved information and make any necessary corrections. Cash payments await receipt confirmation; other payment methods require verification.</p>
</div>
<?php if (!$editable): ?>
    <section class="pay-shell text-center py-5">
        <div class="pay-icon">🔒</div><h3 class="pay-section-title">This payment can no longer be changed</h3>
        <p class="text-secondary mb-3">The payment has already been decided or the membership request is no longer pending.</p>
        <a class="btn btn-outline-success pay-btn" href="payment_view.php?id=<?= $id ?>">Return to payment details</a>
    </section>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-4">
        <aside class="pay-summary">
            <div class="pay-icon">✎</div><div class="small text-uppercase fw-bold mb-2">Payment record</div>
            <div class="h4 fw-bold mb-3"><?= h(payment_reference_number((int)$payment['payment_id'])) ?></div>
            <div class="small">Membership</div><div class="fw-bold mb-3"><?= h($payment['tier']) ?> · <?= h($payment['s_type']) ?></div>
            <div class="small">Amount submitted</div><div class="amount mb-3"><?= h(money($payment['amount'])) ?></div>
            <div class="small">Current status</div><div class="mt-1"><?php state_badge($payment['status']); ?></div>
            <hr class="border-light opacity-25 my-4">
            <p class="small mb-0">Your system-generated payment reference stays the same when you update the transaction details.</p>
        </aside>
    </div>
    <div class="col-lg-8">
        <section class="pay-shell">
            <h3 class="pay-section-title">Update information</h3>
            <form method="post" enctype="multipart/form-data" class="row g-3">
                <?php csrf_input(); ?>
                <div class="col-md-6 pay-field">
                    <label for="method_id" class="form-label pay-form-label">Payment method <span class="text-danger">*</span></label>
                    <select class="form-select" name="method_id" id="method_id" data-original-method="<?= h($payment['pm_id']) ?>" required>
                        <option value="">Choose a method</option>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?= h($method['pm_id']) ?>" data-requires-proof="<?= $method['requires_proof'] ? '1' : '0' ?>" <?= $selectedMethod === (int)$method['pm_id'] ? 'selected' : '' ?>><?= h($method['description']) ?><?= $method['requires_proof'] ? ' (evidence required)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 pay-field">
                    <label class="form-label pay-form-label">System payment reference</label>
                    <div class="form-control bg-light d-flex align-items-center fw-bold text-success" style="min-height:48px"><?= h(payment_reference_number((int)$payment['payment_id'])) ?></div>
                </div>
                <div class="col-12 pay-field">
                    <label for="reference" class="form-label pay-form-label">Transaction reference number <span class="text-secondary fw-normal">(required for non-cash payments)</span></label>
                    <input class="form-control" name="reference" id="reference" maxlength="50" value="<?= h($reference) ?>" autocomplete="off">
                    <div class="form-text">Cash payments do not need a transaction reference. Other methods require the reference supplied by your bank, payment slip or receipt.</div>
                </div>
                <div class="col-12 pay-field">
                    <label for="payment_proof" class="form-label pay-form-label"><?= $hasProof ? 'Replace payment evidence (optional)' : 'Payment evidence (if required)' ?></label>
                    <?php if ($hasProof): ?>
                        <div class="pay-help mb-2"><span class="fw-bold text-dark">Current attachment:</span> <a href="download.php?kind=payment&amp;id=<?= h($id) ?>"><?= h($payment['slip_path']) ?></a><div class="small mt-1">Your existing attachment will be kept unless you select a replacement.</div></div>
                    <?php else: ?>
                        <div class="pay-help mb-2">No payment evidence is currently attached.</div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="payment_proof" id="payment_proof" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="payment-help" <?= $hasProof ? 'data-existing-proof="1"' : '' ?>>
                    <div class="pay-help mt-2" id="payment-help">Upload one PDF, JPG or PNG file (maximum 2 MB). Evidence is required for Card, Payment slip and Voucher payments. Cash payments do not require an upload; staff will confirm receipt of cash at the institute.<div class="mt-2"><strong>File naming format:</strong> <code><?= h($suggestedFilename) ?>.pdf</code> (use the correct .jpg or .png extension). Use your user number, an underscore and your transaction reference. Example: <code>100026_ABC123.pdf</code>.</div></div>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                    <button class="btn btn-success pay-btn" type="submit">Save payment changes <span aria-hidden="true">→</span></button>
                    <a class="btn btn-outline-success pay-btn" href="payment_view.php?id=<?= $id ?>">Cancel</a>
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
            if (!isCash && method.value !== method.dataset.originalMethod && reference.value.trim().toUpperCase() === 'CASH') {
                reference.value = '';
            }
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
        if (!isCash && reference && !reference.value.trim()) {
            event.preventDefault();
            alert('Please enter the transaction reference for this payment method.');
            reference.focus();
            return;
        }
        const existingProofUsable = evidence.dataset.existingProof === '1' && method.value === method.dataset.originalMethod;
        if (required && !evidence.files.length && !existingProofUsable) {
            event.preventDefault();
            alert('Please upload payment evidence for the selected payment method.');
            evidence.focus();
        }
    });
});
</script>
<?php workspace_end(); ?>

