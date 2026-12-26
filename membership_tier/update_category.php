<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/membership.php';

$manager = require_account($conn, '../', [MANAGER]);
$categoryNo = whole_number(field($_GET, 'category_no'), 1, PHP_INT_MAX);
$category = $categoryNo ? category_by_number($conn, $categoryNo) : null;
if (!$category) {
    http_response_code(404);
    exit('Category unavailable.');
}
if ((bool)$category['is_deleted']) {
    flash_redirect('delete_category.php?category_no=' . $categoryNo, 'Restore this tier before editing it.');
}
$error = '';
$form = $category;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_filter($_POST, 'is_string');
    try {
        check_form_token();
        $savedNo = save_category($conn, (int)$manager['user_id'], $_POST, $categoryNo);
        flash_redirect('category_view.php?category_no=' . $savedNo, 'Category updated.');
    } catch (mysqli_sql_exception $failure) {
        $error = $failure->getCode() === 1062 ? 'This category name is already in use.' : request_error($failure);
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$editingCategory = true;
$cancelUrl = 'category_view.php?category_no=' . $categoryNo;
$actionUrl = 'update_category.php?category_no=' . $categoryNo;
workspace_start('Update membership tier', $manager, 'membership_tier/category_view.php',
    description: 'Update the tier name, fees, eligibility, and availability.');
show_error($error);
?>
<section class="workspace-panel">
    <form id="membership-tier-form" method="post" action="<?= h($actionUrl) ?>">
        <?php csrf_input(); ?>
        <fieldset class="workspace-form-section">
            <legend><i class="bi bi-award" aria-hidden="true"></i> Tier details</legend>
            <div class="row g-3">
                <div class="col-sm-8">
                    <label class="form-label" for="name">
                        Category name <span class="text-danger required-marker" aria-hidden="true">*</span>
                    </label>
                    <input class="form-control" id="name" name="name" maxlength="255" required
                           placeholder="For example, Associate" value="<?= h($form['name'] ?? '') ?>">
                </div>
                <div class="col-sm-4">
                    <label class="form-label" for="is_active">Status</label>
                    <?php if ($editingCategory): ?>
                        <select class="form-select" id="is_active" name="is_active">
                            <?php foreach (['1' => 'Active', '0' => 'Inactive'] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= (string)($form['is_active'] ?? '1') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <select class="form-select" id="is_active" disabled aria-describedby="active-status-help">
                            <option selected>Active</option>
                        </select>
                        <div class="form-text" id="active-status-help">New tiers start active. Status can be changed later.</div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="eligibility_notes">Eligibility description</label>
                    <textarea class="form-control" id="eligibility_notes" name="eligibility_notes" maxlength="500" rows="3"
                              aria-describedby="eligibility-help"><?= h($form['eligibility_notes'] ?? '') ?></textarea>
                    <div class="form-text" id="eligibility-help">Applicants will see this description when comparing tiers.</div>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" id="evidence_required" name="evidence_required" type="checkbox" value="1"
                               <?= !empty($form['evidence_required']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="evidence_required">Require supporting evidence</label>
                    </div>
                </div>
            </div>
        </fieldset>
        <fieldset class="workspace-form-section">
            <legend><i class="bi bi-cash-coin" aria-hidden="true"></i> Fees in LKR</legend>
            <div class="row g-3">
                <?php foreach ([
                    'new_membership_fee' => ['New membership fee', true, ''],
                    'joining_fee' => ['Joining fee', false, 'Optional one-time charge.'],
                    'renewal_fee' => ['Renewal fee', true, ''],
                    'upgrade_fee' => ['Upgrade fee', false, 'Leave blank to use the fee difference.'],
                ] as $fieldName => [$label, $required, $help]): ?>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="<?= h($fieldName) ?>">
                            <?= h($label) ?>
                            <?php if ($required): ?><span class="text-danger required-marker" aria-hidden="true">*</span><?php endif; ?>
                        </label>
                        <input class="form-control" type="number" name="<?= h($fieldName) ?>" id="<?= h($fieldName) ?>"
                               min="0" max="99999999.99" step="0.01" placeholder="0.00" <?= $required ? 'required' : '' ?>
                               <?= $help !== '' ? 'aria-describedby="' . h($fieldName) . '_help"' : '' ?>
                               value="<?= h($form[$fieldName] ?? '') ?>">
                        <?php if ($help !== ''): ?><div class="form-text" id="<?= h($fieldName) ?>_help"><?= h($help) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset class="workspace-form-section">
    <legend><i class="bi bi-check2-circle" aria-hidden="true"></i> Automatic eligibility</legend>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="required_track">Required background</label>
            <select class="form-select" name="required_track" id="required_track">
                <?php foreach (['Any' => 'Any background'] + array_diff_key(TRACKS, ['Other' => true]) as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= ($form['required_track'] ?? 'Any') === $value ? 'selected' : '' ?>>
                        <?= h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="min_qualification">Minimum qualification</label>
            <select class="form-select" name="min_qualification" id="min_qualification">
                <?php foreach (QUALIFICATIONS as $level => $label): ?>
                    <option value="<?= $level ?>" <?= (string)($form['min_qualification'] ?? '0') === (string)$level ? 'selected' : '' ?>>
                        <?= h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="min_years">Minimum experience (years)</label>
            <input class="form-control" type="number" name="min_years" id="min_years" min="0" max="80"
                   required value="<?= h($form['min_years'] ?? 0) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="tier_rank">Upgrade rank</label>
            <input class="form-control" type="number" name="tier_rank" id="tier_rank" min="0" max="1000"
                   required value="<?= h($form['tier_rank'] ?? 0) ?>">
            <div class="form-text">Members can upgrade to a higher rank.</div>
        </div>
    </div>
</fieldset>
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a class="btn btn-outline-success" href="<?= h($cancelUrl) ?>">Cancel</a>
            <button class="btn btn-success" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i> Save tier</button>
        </div>
    </form>
</section>
<script>
(() => {
    const form = document.getElementById('membership-tier-form');
    const messages = new WeakMap();
    let nextMessageId = 0;
    let firstInvalidField = null;

    for (const field of form.querySelectorAll('[required]')) {
        for (const label of field.labels ?? []) {
            if (label.querySelector('.required-marker')) {
                continue;
            }
            const marker = document.createElement('span');
            marker.className = 'text-danger required-marker';
            marker.setAttribute('aria-hidden', 'true');
            marker.textContent = ' *';
            label.append(marker);
        }
    }

    function updateFeedback(field) {
        let message = messages.get(field);
        if (!field.willValidate || field.validity.valid) {
            if (message) {
                message.hidden = true;
                message.textContent = '';
                field.classList.remove('is-invalid');
                field.removeAttribute('aria-invalid');
            }
            return;
        }

        if (!message) {
            message = document.createElement('div');
            message.id = `${form.id}-error-${++nextMessageId}`;
            message.className = 'text-danger small mt-1';
            field.after(message);
            messages.set(field, message);

            const description = field.getAttribute('aria-describedby');
            field.setAttribute('aria-describedby', description ? `${description} ${message.id}` : message.id);
        }

        message.textContent = field.validity.valueMissing && !field.validity.badInput
            ? 'This field is required.'
            : field.validationMessage;
        message.hidden = false;
        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
    }

    // The browser blocks submission and fires invalid on each invalid control.
    form.addEventListener('invalid', (event) => {
        updateFeedback(event.target);
        event.preventDefault();
        if (!firstInvalidField) {
            firstInvalidField = event.target;
            window.setTimeout(() => {
                firstInvalidField.focus();
                firstInvalidField = null;
            }, 0);
        }
    }, true);

    function refreshFeedback() {
        for (const field of form.elements) {
            if (messages.has(field)) {
                updateFeedback(field);
            }
        }
    }

    form.addEventListener('input', refreshFeedback);
    form.addEventListener('change', refreshFeedback);
    form.addEventListener('focusout', (event) => {
        if (event.target.required && event.target.validity.valueMissing) {
            updateFeedback(event.target);
        }
    });
})();
</script>
<?php
workspace_end();
