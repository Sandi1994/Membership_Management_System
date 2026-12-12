<?php

require_once __DIR__ . '/category_store.php';
require_once __DIR__ . '/../includes/workspace.php';

$manager = require_account($conn, '../', [MANAGER]);
$editingCategory = $editingCategory ?? false;
$categoryNo = null;
$category = ['is_active' => '1'];
if ($editingCategory) {
    $categoryNo = whole_number(field($_GET, 'category_no'), 1, PHP_INT_MAX);
    $category = $categoryNo ? category_by_number($conn, $categoryNo) : null;
    if (!$category) {
        http_response_code(404);
        exit('Category unavailable.');
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $savedNo = save_category($conn, (int)$manager['user_id'], $_POST, $categoryNo);
        flash_redirect('category_view.php?category_no=' . $savedNo, 'Category saved.');
    } catch (mysqli_sql_exception $failure) {
        $error = $failure->getCode() === 1062 ? 'This category name is already in use.' : request_error($failure);
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$form = $_SERVER['REQUEST_METHOD'] === 'POST' ? array_filter($_POST, 'is_string') : $category;
$cancelUrl = $editingCategory ? 'category_view.php?category_no=' . $categoryNo : 'category_list.php';
$actionUrl = $editingCategory ? 'update_category.php?category_no=' . $categoryNo : 'create_category.php';
workspace_start($editingCategory ? 'Edit membership tier' : 'Create membership tier',
    $manager, 'membership_tier/category_list.php', description: 'Set the fees and eligibility requirements for this tier.');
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
                    <select class="form-select" id="is_active" name="is_active">
                        <?php foreach (['1' => 'Active', '0' => 'Deleted'] as $value => $label): ?>
                            <option value="<?= $value ?>" <?= (int)($form['is_active'] ?? 1) === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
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
        <?php require __DIR__ . '/eligibility_fields.php'; ?>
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
<?php workspace_end(); ?>
