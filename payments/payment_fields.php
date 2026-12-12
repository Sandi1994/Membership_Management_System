<div class="col-md-6">
    <label for="method_id" class="form-label">Payment method</label>
    <select class="form-select" name="method_id" id="method_id" required>
        <option value="">Choose a method</option>
        <?php foreach ($methods as $method): ?>
            <option value="<?= h($method['pm_id']) ?>" <?= $selectedMethod === (int)$method['pm_id'] ? 'selected' : '' ?>>
                <?= h($method['description']) ?><?= $method['requires_proof'] ? ' (evidence required)' : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-6">
    <label for="reference" class="form-label">Payment reference</label>
    <input class="form-control" name="reference" id="reference" maxlength="50" required value="<?= h($reference) ?>">
</div>
<div class="col-12">
    <label for="payment_proof" class="form-label"><?= $hasProof ? 'Replace payment evidence (optional)' : 'Payment slip or voucher' ?></label>
    <input type="file" class="form-control" name="payment_proof" id="payment_proof" accept=".pdf,.jpg,.jpeg,.png"
           aria-describedby="payment-help">
    <div class="form-text" id="payment-help">One PDF, JPG, or PNG up to 2 MB. Required for payment slips and vouchers.</div>
</div>

