<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/application_details.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$userId = (int)$account['user_id'];
$error = '';
$editApp = null;
$editingApplication = $editingApplication ?? false;
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
if ($editingApplication) {
    $editApp = $id ? application_record($conn, $id) : null;
    if (!$editApp || (int)$editApp['user_id'] !== $userId) {
        http_response_code(404);
        exit('Application unavailable.');
    }
    if ($editApp['m_status'] !== 'Pending') {
        flash_redirect('application.php?id=' . $id, 'This application has already been reviewed.');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $created = submit_application($conn, $userId, $_POST, $editingApplication ? $id : null);
        flash_redirect('application.php?id=' . $created,
            $editingApplication ? 'Application updated.' : 'Application submitted. Staff will review your details.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

if (isset($_GET['id']) && !$editingApplication) {
    $app = $id ? application_record($conn, $id) : null;
    if (!$app || (int)$app['user_id'] !== $userId) {
        http_response_code(404);
        exit('Application unavailable.');
    }
    workspace_start('Application details', $account, 'membership_application/application.php');
    show_application($app, application_files($conn, $id));
    ?>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-success" href="application.php">My applications</a>
        <?php if ($app['m_status'] === 'Pending'): ?>
            <a class="btn btn-success" href="application_edit.php?id=<?= $id ?>">Edit application</a>
        <?php endif; ?>
        <?php if (in_array($app['m_status'], ['Pending', 'Checked'], true) || $app['payment_stage'] === 'Pending'): ?>
            <a class="btn btn-outline-danger" href="application_delete.php?id=<?= $id ?>">Withdraw application</a>
        <?php endif; ?>
        <?php if ($app['payment_stage'] === 'Pending'): ?>
            <a class="btn btn-success" href="../payments/payment_create.php">Continue to payment</a>
        <?php endif; ?>
    </div>
    <?php
    workspace_end();
    exit;
}

$member = member_record($conn, $userId);
$terms = membership_terms($conn, $member);
$status = membership_status($terms['current'], settings($conn));
$open = open_application($conn, $userId);
$type = allowed_request($terms, $status);
$tiers = $type && (!$open || $editApp) ? eligible_tiers($conn, $type, $terms['current']) : [];
$applications = $conn->execute_query(
    'SELECT a.application_id, a.request_type, a.m_status, a.submitted_date, c.name AS tier
     FROM membership_application a JOIN membership_category c ON c.category_id = a.m_category_id
     WHERE a.user_id = ? ORDER BY a.application_id DESC',
    [$userId]
)->fetch_all(MYSQLI_ASSOC);

$lastApplication = $conn->execute_query(
    'SELECT qualification, qualification_level, professional_track, industry_experience
     FROM membership_application WHERE user_id = ? AND m_status = ? ORDER BY application_id DESC LIMIT 1',
    [$userId, 'Approved']
)->fetch_assoc();
$lastApplication = $editApp ?? $lastApplication;
$prefill = [
    'track' => $lastApplication['professional_track'] ?? '',
    'qualification_level' => $lastApplication['qualification_level'] ?? '',
    'qualification_details' => $lastApplication['qualification'] ?? '',
    'years' => $lastApplication['industry_experience'] ?? '0',
];
if ($editApp) {
    $prefill['tier_id'] = (string)$editApp['m_category_id'];
}
$input = $_POST + $prefill + ($editApp ?? []) + ($member ?? []) + $_GET;
$formAction = $editingApplication ? 'application_edit.php?id=' . $id : 'application.php';

workspace_start($editingApplication ? 'Edit application #' . $id : 'My applications', $account,
    'membership_application/application.php', description: 'Check request status or apply for a membership tier.');
show_error($error);
?>
<?php if (($open || $terms['pending']) && !$editApp): ?>
    <div class="alert alert-info" role="status">
        You have a request in progress.
        <a class="alert-link" href="../memberships/membership_view.php">View its status and available actions.</a>
    </div>
<?php elseif ($tiers): ?>
<div class="application-columns">
    <section class="workspace-panel application-form" aria-labelledby="application-form-title">
        <div class="workspace-panel-heading">
            <div>
                <h2 id="application-form-title"><?= h($editApp ? 'Update your application' : match ($type) {
                    'Upgrade' => 'Request a membership upgrade',
                    'Reactivation' => 'Request membership reactivation',
                    default => 'Apply for membership',
                }) ?></h2>
                <p>Staff check your eligibility and supporting evidence before a manager makes a decision.</p>
            </div>
            <a class="btn btn-sm btn-outline-success" href="#application-history">Application history</a>
        </div>
        <form method="post" action="<?= h($formAction) ?>" enctype="multipart/form-data">
            <?php csrf_input(); ?>
            <fieldset class="workspace-form-section">
                <legend><i class="bi bi-mortarboard" aria-hidden="true"></i> Tier and qualifications</legend>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex flex-wrap justify-content-between gap-1">
                            <label for="tier_id" class="form-label">Membership tier</label>
                            <a class="small d-md-none" href="#tier-guide">View tier guide</a>
                        </div>
                        <select name="tier_id" id="tier_id" class="form-select" required>
                            <option value="">Choose a tier</option>
                            <?php foreach ($tiers as $tier): ?>
                                <option value="<?= h($tier['category_id']) ?>"
                                    <?= field($input, 'tier_id') === (string)$tier['category_id'] ? 'selected' : '' ?>>
                                    <?= h($tier['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="track" class="form-label">Professional background</label>
                        <select name="track" id="track" class="form-select" required>
                            <option value="">Choose your background</option>
                            <?php foreach (TRACKS as $key => $label): ?>
                                <option value="<?= h($key) ?>" <?= field($input, 'track') === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="qualification_level" class="form-label">Qualification level</label>
                        <select name="qualification_level" id="qualification_level" class="form-select" required>
                            <option value="">Choose a qualification level</option>
                            <?php foreach (QUALIFICATIONS as $key => $label): ?>
                                <option value="<?= h($key) ?>" <?= (string)(is_scalar($input['qualification_level']) ? $input['qualification_level'] : '') === (string)$key ? 'selected' : '' ?>>
                                    <?= h($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="years" class="form-label">Years of relevant experience</label>
                        <input type="number" min="0" max="80" id="years" name="years" class="form-control" required value="<?= h(field($input, 'years')) ?>">
                    </div>
                    <div class="col-12">
                        <label for="qualification_details" class="form-label">Course or qualification and institution</label>
                        <input type="text" id="qualification_details" name="qualification_details" class="form-control" maxlength="255"
                               value="<?= h(field($input, 'qualification_details')) ?>" aria-describedby="qualification-help">
                        <div class="form-text" id="qualification-help">Leave blank if you selected no formal finance qualification.</div>
                    </div>

                </div>
            </fieldset>
            <fieldset class="workspace-form-section">
                <legend><i class="bi bi-person-vcard" aria-hidden="true"></i> Personal and contact details</legend>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="dob" class="form-label">Date of birth</label>
                        <input type="date" id="dob" name="dob" class="form-control" required min="1900-01-01"
                               max="<?= h(local_day()->format('Y-m-d')) ?>" value="<?= h(field($input, 'dob')) ?>">
                    </div>
                    <?php foreach ([
                        'phone' => ['Telephone', 30, true, 'tel', 'tel'],
                        'address' => ['Street address', 255, true, 'text', 'street-address'],
                        'city' => ['City', 255, true, 'text', 'address-level2'],
                        'profession' => ['Occupation', 255, true, 'text', 'organization-title'],
                        'organisation' => ['Employer or institution (optional)', 255, false, 'text', 'organization'],
                    ] as $name => [$label, $limit, $required, $inputType, $autocomplete]): ?>
                        <div class="col-md-6">
                            <label for="<?= h($name) ?>" class="form-label"><?= h($label) ?></label>
                            <input type="<?= h($inputType) ?>" id="<?= h($name) ?>" name="<?= h($name) ?>" class="form-control"
                                   value="<?= h(field($input, $name)) ?>" maxlength="<?= h($limit) ?>" autocomplete="<?= h($autocomplete) ?>"
                                   <?= $required ? 'required' : '' ?>>
                        </div>
                    <?php endforeach; ?>

                </div>
            </fieldset>
            <fieldset class="workspace-form-section">
                <legend><i class="bi bi-paperclip" aria-hidden="true"></i> Documents</legend>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="proof" class="form-label">Supporting evidence</label>
                        <input type="file" name="proof" id="proof" class="form-control" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="proof-help">
                        <div class="form-text" id="proof-help">One PDF, JPG or PNG up to 2 MB. <?= $editApp ? 'Leave blank to keep your evidence for the same tier.' : 'Check the tier guide to see if evidence is required.' ?></div>
                    </div>

                </div>
            </fieldset>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button class="btn btn-success" type="submit">
                    <?= $editApp ? 'Check eligibility and save' : 'Check eligibility and submit' ?>
                </button>
                <?php if ($editApp): ?><a class="btn btn-outline-success" href="application.php?id=<?= $id ?>">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
    <aside class="workspace-panel application-guide" id="tier-guide" tabindex="-1" aria-labelledby="tier-guide-title">
        <div class="workspace-panel-heading">
            <div class="d-flex gap-3 align-items-center">
                <span class="workspace-icon workspace-icon-gold"><i class="bi bi-award" aria-hidden="true"></i></span>
                <div>
                    <h2 id="tier-guide-title">Tier guide</h2>
                    <p>Compare eligibility, fees and evidence.</p>
                </div>
            </div>
        </div>
        <?php $chosenTier = field($input, 'tier_id') ?: (string)$tiers[0]['category_id']; ?>
        <?php foreach ($tiers as $tier): ?>
            <details name="application-tiers" id="application-tier-<?= (int)$tier['category_id'] ?>" <?= $chosenTier === (string)$tier['category_id'] ? 'open' : '' ?>>
                <summary><?= h($tier['name']) ?></summary>
                <div>
                    <dl class="mb-2">
                        <dt><?= $type === 'Upgrade' ? 'New membership fee' : 'Membership fee' ?></dt>
                        <dd><?= h(money($tier['new_membership_fee'])) ?></dd>
                        <?php if ($type === 'New'): ?>
                            <dt>Joining fee</dt><dd><?= h(money($tier['joining_fee'])) ?></dd>
                        <?php endif; ?>
                    </dl>
                    <?php if ($tier['eligibility_notes'] !== ''): ?><p class="small text-secondary mb-2"><?= h($tier['eligibility_notes']) ?></p><?php endif; ?>
                    <span class="state <?= $tier['evidence_required'] ? 'state-warning' : 'state-neutral' ?>">
                        <?= $tier['evidence_required'] ? 'Evidence required' : 'Evidence optional' ?>
                    </span>
                </div>
            </details>
        <?php endforeach; ?>
        <?php if ($type === 'Upgrade'): ?>
            <p class="form-text mb-0">Your quoted upgrade fee follows the selected tier’s fee settings. Your expiry date stays the same.</p>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline-success mt-2 d-md-none" href="#tier_id">Back to tier selection</a>
    </aside>
</div>
<script>
document.getElementById('tier_id').addEventListener('change', event => {
    const tier = document.getElementById('application-tier-' + event.target.value);
    if (tier) tier.open = true;
});
</script>
<?php else: ?>
    <div class="workspace-panel">
        <p class="text-secondary">There are no available application options for your current membership.</p>
        <a class="btn btn-outline-success" href="../memberships/membership_view.php">Open My membership</a>
    </div>
<?php endif; ?>

<section class="workspace-panel application-history" aria-labelledby="application-history">
    <div class="workspace-panel-heading">
        <h2 id="application-history">Application history</h2>
        <?php if ($editApp): ?><a class="btn btn-sm btn-outline-success" href="application.php">Back to my applications</a><?php endif; ?>
    </div>
    <?php if (!$applications): ?>
        <div class="workspace-empty">
            <i class="bi bi-inbox" aria-hidden="true"></i>
            <p>You have no submitted applications.</p>
        </div>
    <?php else: ?>
        <ul class="dashboard-activity">
            <?php foreach ($applications as $row): ?>
                <li><a href="application.php?id=<?= h($row['application_id']) ?>">
                    <span class="workspace-icon"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                    <span class="dashboard-activity-main">
                        <span class="dashboard-activity-title"><?= h($row['tier']) ?></span>
                        <span class="dashboard-activity-meta">#<?= h($row['application_id']) ?> · <?= h($row['request_type']) ?> · <?= h(date_label($row['submitted_date'])) ?></span>
                    </span>
                    <?php state_badge($row['m_status']); ?>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
