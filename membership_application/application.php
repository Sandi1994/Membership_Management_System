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
    <div class="application-detail-actions d-flex gap-2 flex-wrap">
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
    'SELECT a.application_id, a.request_type, a.m_status, a.submitted_date, a.qualification, a.qualification_level, a.professional_track, a.industry_experience, a.eligibility_result, c.name AS tier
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
    'years' => $lastApplication['industry_experience'] ?? '',
];
if ($editApp) {
    $prefill['tier_id'] = (string)$editApp['m_category_id'];
}
$profile = $conn->execute_query(
    'SELECT title, dob, gender, address, city, phone, profession, organisation
     FROM users WHERE user_id = ?', [$userId]
)->fetch_assoc() ?: [];
$input = $_POST + $prefill + ($editApp ?? []) + ($member ?? []) + $profile + $_GET;
$phoneInput = preg_replace('/\D+/', '', field($input, 'phone'));
if (strlen($phoneInput) === 11 && str_starts_with($phoneInput, '94')) {
    $phoneInput = '0' . substr($phoneInput, 2);
}
$formAction = $editingApplication ? 'application_edit.php?id=' . $id : 'application.php';

workspace_start($editingApplication ? 'Edit application #' . $id : 'My applications', $account,
    'membership_application/application.php', description: 'Check request status or apply for a membership tier.');
show_error($error);
?>
<?php if (($open || $terms['pending']) && !$editApp): ?>
    <div class="application-progress-notice" role="status">
        <span class="application-progress-notice-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
        <div class="application-progress-notice-copy">
            <strong>Your application is in progress</strong>
            <p><?= $open ? h($open['tier'] . ' · ' . $open['m_status'] . ' review') : 'A membership request is currently being processed.' ?></p>
        </div>
        <a class="btn btn-success" href="<?= $open ? 'application.php?id=' . h($open['application_id']) : '../memberships/membership_view.php' ?>">
            View request <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>
<?php elseif ($tiers): ?>
<div class="application-columns">
    <section class="workspace-panel application-form" aria-labelledby="application-form-title">
        <div class="workspace-panel-heading application-heading">
            <div class="d-flex align-items-start gap-3">
                <span class="application-heading-icon"><i class="bi bi-file-earmark-person" aria-hidden="true"></i></span>
                <div>
                    <span class="application-kicker">MEMBERSHIP REQUEST</span>
                    <h2 id="application-form-title"><?= h($editApp ? 'Update your application' : match ($type) {
                        'Upgrade' => 'Request a membership upgrade',
                        'Reactivation' => 'Request membership reactivation',
                        default => 'Apply for membership',
                    }) ?></h2>
                    <p>Match your experience to a tier, then send the details needed for a clear review.</p>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-success" href="#application-history"><i class="bi bi-clock-history me-1" aria-hidden="true"></i> Application history</a>
        </div>
        <div class="application-progress" aria-label="Application steps">
            <div class="application-progress-step is-current"><span>01</span><div><strong>Choose your tier</strong><small>Check the entry requirements</small></div></div>
            <div class="application-progress-line" aria-hidden="true"></div>
            <div class="application-progress-step"><span>02</span><div><strong>Your details</strong><small>Tell us about your background</small></div></div>
            <div class="application-progress-line" aria-hidden="true"></div>
            <div class="application-progress-step"><span>03</span><div><strong>Evidence</strong><small>Add supporting documents</small></div></div>
            <div class="application-progress-line" aria-hidden="true"></div>
            <div class="application-progress-step"><span>04</span><div><strong>Review &amp; submit</strong><small>Send your application</small></div></div>
        </div>
        <form id="membership-application-form" method="post" action="<?= h($formAction) ?>" enctype="multipart/form-data" novalidate>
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
                                    data-required-track="<?= h($tier['required_track']) ?>"
                                    data-min-qualification="<?= (int)$tier['min_qualification'] ?>"
                                    data-min-years="<?= (int)$tier['min_years'] ?>"
                                    data-evidence-required="<?= !empty($tier['evidence_required']) ? '1' : '0' ?>"
                                    <?= field($input, 'tier_id') === (string)$tier['category_id'] ? 'selected' : '' ?>>
                                    <?= h($tier['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="application-filter-status" id="tier-filter-status" aria-live="polite">Choose your background and qualification to narrow the tier list.</div>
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
                        <div class="application-filter-status" id="qualification-filter-status" aria-live="polite">Choose a background to see qualification levels accepted by its available tiers.</div>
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
                        <label for="title" class="form-label">Title</label>
                        <select id="title" name="title" class="form-select">
                            <option value="">Choose a title (optional)</option>
                            <?php foreach (['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof', 'Other'] as $titleOption): ?>
                                <option value="<?= h($titleOption) ?>" <?= field($input, 'title') === $titleOption ? 'selected' : '' ?>><?= h($titleOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="gender" class="form-label">Gender</label>
                        <select id="gender" name="gender" class="form-select">
                            <option value="">Choose gender (optional)</option>
                            <?php foreach (['Female', 'Male', 'Other', 'Prefer not to say'] as $genderOption): ?>
                                <option value="<?= h($genderOption) ?>" <?= field($input, 'gender') === $genderOption ? 'selected' : '' ?>><?= h($genderOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
                            <?php if ($name === 'phone'): ?>
                                <div class="input-group application-phone-group">
                                    <span class="input-group-text" aria-hidden="true">+94</span>
                                    <input type="tel" inputmode="numeric" id="phone" name="phone" class="form-control"
                                           value="<?= h($phoneInput) ?>" maxlength="10" pattern="0[0-9]{9}" placeholder="0712345678"
                                           title="Enter a Sri Lankan telephone number as 10 digits starting with 0, for example 0712345678."
                                           autocomplete="tel-national" aria-describedby="phone-help" required>
                                </div>
                                <div class="form-text" id="phone-help">Enter 10 local digits starting with 0. The +94 country code is shown separately.</div>
                            <?php else: ?>
                                <input type="<?= h($inputType) ?>" id="<?= h($name) ?>" name="<?= h($name) ?>" class="form-control"
                                       value="<?= h(field($input, $name)) ?>" maxlength="<?= h($limit) ?>" autocomplete="<?= h($autocomplete) ?>"
                                       <?= $required ? 'required' : '' ?>>
                            <?php endif; ?>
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
        <div class="tier-guide-art" aria-hidden="true">
            <svg viewBox="0 0 360 150" role="presentation" focusable="false">
                <circle class="tier-art-orbit" cx="288" cy="28" r="76" />
                <circle class="tier-art-orbit tier-art-orbit-two" cx="288" cy="28" r="54" />
                <rect class="tier-art-card" x="30" y="24" width="206" height="108" rx="16" />
                <rect class="tier-art-top" x="30" y="24" width="206" height="21" rx="16" />
                <circle class="tier-art-avatar" cx="74" cy="83" r="20" />
                <path class="tier-art-person" d="M45 119c3-17 13-25 29-25s26 8 29 25" />
                <path class="tier-art-line" d="M117 72h84M117 88h67M117 104h51" />
                <circle class="tier-art-medal-ring" cx="251" cy="99" r="29" />
                <path class="tier-art-medal" d="M251 81l5 7 9 1-4 8 2 9-9-2-8 4-1-9-6-6 8-4z" />
                <path class="tier-art-spark" d="M317 97v16m-8-8h16M277 121v11m-5-5h10" />
            </svg>
            <span>Membership at a glance</span>
        </div>
        <?php $chosenTier = field($input, 'tier_id'); ?>
        <div class="application-guide-empty" id="application-guide-empty"<?= $chosenTier !== '' ? ' hidden' : '' ?>>
            <span class="workspace-icon workspace-icon-gold"><i class="bi bi-hand-index-thumb" aria-hidden="true"></i></span>
            <strong>Choose a membership tier</strong>
            <p>The selected tier’s fees and requirements will appear here.</p>
        </div>
        <?php foreach ($tiers as $tier): ?>
            <?php $tierIsChosen = $chosenTier === (string)$tier['category_id']; ?>
            <details class="application-tier-guide" id="application-tier-<?= (int)$tier['category_id'] ?>"
                     data-application-tier="<?= (int)$tier['category_id'] ?>" <?= $tierIsChosen ? 'open' : 'hidden' ?>>
                <summary><span class="workspace-icon workspace-icon-gold"><i class="bi bi-award" aria-hidden="true"></i></span><span><?= h($tier['name']) ?></span></summary>
                <div class="application-tier-guide-body">
                    <dl class="application-tier-price">
                        <div><dt><?= $type === 'Upgrade' ? 'New membership fee' : 'Membership fee' ?></dt><dd><?= h(money($tier['new_membership_fee'])) ?></dd></div>
                        <?php if ($type === 'New'): ?><div><dt>Joining fee</dt><dd><?= h(money($tier['joining_fee'])) ?></dd></div><?php endif; ?>
                        <div><dt>Renewal fee</dt><dd><?= h(money($tier['renewal_fee'])) ?></dd></div>
                        <div><dt>Upgrade fee</dt><dd><?= $tier['upgrade_fee'] === null ? 'Fee difference' : h(money($tier['upgrade_fee'])) ?></dd></div>
                    </dl>
                    <?php if ($tier['eligibility_notes'] !== ''): ?><p class="application-tier-notes"><?= h($tier['eligibility_notes']) ?></p><?php endif; ?>
                    <span class="state <?= $tier['evidence_required'] ? 'state-warning' : 'state-neutral' ?>">
                        <?= $tier['evidence_required'] ? 'Supporting evidence required' : 'Supporting evidence optional' ?>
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
(() => {
    const phoneInput = document.getElementById('phone');
    const select = document.getElementById('tier_id');
    const applicationForm = document.getElementById('membership-application-form');
    const proofInput = document.getElementById('proof');
    const qualificationDetailsInput = document.getElementById('qualification_details');
    const qualificationLevelInput = document.getElementById('qualification_level');

    if (!applicationForm || !select || !phoneInput || !qualificationDetailsInput || !qualificationLevelInput) {
        return;
    }

    phoneInput.addEventListener('input', () => {
        phoneInput.value = phoneInput.value.replace(/\\D/g, '').slice(0, 10);
        phoneInput.setCustomValidity('');
    });

    const requiredFields = [
        { id: 'tier_id', message: 'Please choose a membership tier.' },
        { id: 'track', message: 'Please choose your professional background.' },
        { id: 'qualification_level', message: 'Please choose your qualification level.' },
        { id: 'years', message: 'Please enter your years of relevant experience.' },
        { id: 'dob', message: 'Please enter your date of birth.' },
        { id: 'address', message: 'Please enter your street address.' },
        { id: 'city', message: 'Please enter your city.' },
        { id: 'phone', message: 'Please enter your 10-digit telephone number starting with 0.' },
        { id: 'profession', message: 'Please enter your occupation.' }
    ].map(item => ({ ...item, element: document.getElementById(item.id) }));

    function syncQualificationDetailsRequirement() {
        const needsDetails = qualificationLevelInput.value !== '' && qualificationLevelInput.value !== '0';
        qualificationDetailsInput.required = needsDetails;
        qualificationDetailsInput.setCustomValidity(
            needsDetails && !qualificationDetailsInput.value.trim()
                ? 'Enter the name of your course or qualification and its institution.'
                : ''
        );
    }

    qualificationLevelInput.addEventListener('change', syncQualificationDetailsRequirement);
    qualificationDetailsInput.addEventListener('input', syncQualificationDetailsRequirement);
    syncQualificationDetailsRequirement();

    // Clear custom errors as the user corrects each field.
    requiredFields.forEach(({ element }) => {
        if (!element) return;
        element.addEventListener('input', () => element.setCustomValidity(''));
        element.addEventListener('change', () => element.setCustomValidity(''));
    });

    applicationForm.addEventListener('submit', event => {
        syncQualificationDetailsRequirement();

        let firstInvalid = null;

        for (const { element, message } of requiredFields) {
            if (!element) continue;
            let error = '';
            if (!String(element.value ?? '').trim()) {
                error = message;
            } else if (element.id === 'phone' && !/^0[0-9]{9}$/.test(element.value.trim())) {
                error = 'Enter exactly 10 digits starting with 0, for example 0712345678.';
            } else if (element.id === 'years' &&
                (!Number.isInteger(Number(element.value)) || Number(element.value) < 0 || Number(element.value) > 80)) {
                error = 'Enter a whole number of years between 0 and 80.';
            } else if (element.id === 'dob') {
                const dob = new Date(`${element.value}T00:00:00`);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                if (Number.isNaN(dob.getTime()) || dob > today || element.value < '1900-01-01') {
                    error = 'Enter a valid date of birth that is not in the future.';
                }
            }
            element.setCustomValidity(error);
            if (error && !firstInvalid) firstInvalid = element;
        }

        if (qualificationDetailsInput.required && !qualificationDetailsInput.value.trim()) {
            qualificationDetailsInput.setCustomValidity('Enter the name of your course or qualification and its institution.');
            firstInvalid ||= qualificationDetailsInput;
        } else {
            qualificationDetailsInput.setCustomValidity('');
        }

        const selectedTier = select.selectedOptions[0];
        const evidenceRequired = selectedTier && selectedTier.dataset.evidenceRequired === '1';
        const evidenceAttached = proofInput && proofInput.files && proofInput.files.length > 0;
        if (!firstInvalid && evidenceRequired && !evidenceAttached) {
            event.preventDefault();
            alert(`Supporting evidence is required for the ${selectedTier.textContent.trim()} membership tier. Please attach a PDF, JPG or PNG file (up to 2 MB).`);
            proofInput.focus();
            proofInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (firstInvalid) {
            event.preventDefault();
            applicationForm.classList.add('was-validated');
            firstInvalid.focus();
            firstInvalid.reportValidity();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
    });

    const guides = [...document.querySelectorAll('[data-application-tier]')];
    const empty = document.getElementById('application-guide-empty');
    const track = document.getElementById('track');
    const qualification = document.getElementById('qualification_level');
    const years = document.getElementById('years');
    const filterStatus = document.getElementById('tier-filter-status');
    const tierOptions = [...select.options].filter(option => option.value !== '');
    const qualificationFilterStatus = document.getElementById('qualification-filter-status');
    const qualificationOptions = [...qualification.options].filter(option => option.value !== '');
    function filterQualificationChoices() {
        const trackValue = track.value;
        const compatibleTiers = tierOptions.filter(option =>
            !trackValue || option.dataset.requiredTrack === 'Any' || option.dataset.requiredTrack === trackValue
        );
        let visibleCount = 0;
        for (const option of qualificationOptions) {
            const eligible = !trackValue || compatibleTiers.some(tier =>
                Number(option.value) >= Number(tier.dataset.minQualification)
            );
            option.hidden = !eligible;
            option.disabled = !eligible;
            if (eligible) visibleCount++;
        }
        // Clear a previously selected qualification if it is not valid for the new background.
        if (qualification.value && qualification.selectedOptions[0]?.disabled) {
            qualification.value = '';
        }
        qualificationFilterStatus.textContent = !trackValue
            ? 'Choose a background to see qualification levels accepted by its available tiers.'
            : visibleCount
                ? `${visibleCount} qualification level${visibleCount === 1 ? '' : 's'} can meet at least one available tier for this background.`
                : 'No qualification levels are currently available for tiers matching this background.';
    }
    function filterTierChoices() {
        const trackValue = track.value;
        const qualificationValue = qualification.value;
        const yearsValue = years.value;
        const answersComplete = trackValue !== '' && qualificationValue !== '' && yearsValue !== '';
        const matchingTiers = tierOptions.filter(option => {
            const trackMatches = option.dataset.requiredTrack === 'Any' || option.dataset.requiredTrack === trackValue;
            const qualificationMatches = Number(qualificationValue) >= Number(option.dataset.minQualification);
            const yearsMatches = Number(yearsValue) >= Number(option.dataset.minYears);
            return trackMatches && qualificationMatches && yearsMatches;
        }).length;
        filterStatus.textContent = !answersComplete
            ? 'Choose a tier and enter your background, qualification, and experience. Eligibility will be checked when you submit.'
            : `${matchingTiers} tier${matchingTiers === 1 ? '' : 's'} match your details. You may still submit another tier; a failed check will be recorded as 0.`;
    }
    function filterTierGuide() {
        const selectedId = select.value;
        let shown = false;
        for (const guide of guides) {
            const selected = selectedId !== '' && guide.dataset.applicationTier === selectedId;
            guide.hidden = !selected;
            guide.open = selected;
            shown ||= selected;
        }
        empty.hidden = shown;
    }
    function refreshEligibilityFilters() {
        filterQualificationChoices();
        filterTierChoices();
        filterTierGuide();
    }
    for (const field of [track, qualification, years]) {
        field.addEventListener('input', refreshEligibilityFilters);
        field.addEventListener('change', refreshEligibilityFilters);
    }
    refreshEligibilityFilters();
    select.addEventListener('change', filterTierGuide);
    filterTierGuide();
})();
</script>
<?php else: ?>
    <div class="workspace-panel">
        <p class="text-secondary">There are no available application options for your current membership.</p>
        <a class="btn btn-outline-success" href="../memberships/membership_view.php">Open My membership</a>
    </div>
<?php endif; ?>

<section class="workspace-panel application-history" aria-labelledby="application-history">
    <div class="workspace-panel-heading">
        <div class="application-history-heading">
            <span class="application-history-heading-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
            <div><h2 id="application-history">Application history</h2><p>Previous and current membership requests.</p></div>
        </div>
        <span class="application-history-count"><?= count($applications) ?> <?= count($applications) === 1 ? 'request' : 'requests' ?></span>
        <?php if ($editApp): ?><a class="btn btn-sm btn-outline-success" href="application.php">Back to my applications</a><?php endif; ?>
    </div>
    <?php if (!$applications): ?>
        <div class="application-history-empty">
            <span><i class="bi bi-inbox" aria-hidden="true"></i></span>
            <strong>No applications yet</strong>
            <p>Submitted membership requests will appear here.</p>
        </div>
    <?php else: ?>
        <ul class="application-history-list">
            <?php foreach ($applications as $row): ?>
                <li><a class="application-history-item" href="application.php?id=<?= h($row['application_id']) ?>">
                    <span class="application-history-file-icon"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                    <span class="application-history-copy">
                        <strong><?= h($row['tier']) ?></strong>
                        <small>Application #<?= h($row['application_id']) ?> <span>·</span> <?= h($row['request_type']) ?> <span>·</span> Submitted <?= h(date_label($row['submitted_date'])) ?></small>
                        <small><?= h($row['qualification'] ?: (QUALIFICATIONS[(int)$row['qualification_level']] ?? 'Qualification not provided')) ?> <span>·</span> <?= h(TRACKS[$row['professional_track']] ?? $row['professional_track']) ?> <span>·</span> <?= h($row['industry_experience']) ?> years' experience</small>
                    </span>
                    <span class="application-history-status"><small>Eligibility</small><?php if ($row['eligibility_result'] === null): ?><span class="badge text-bg-secondary">Not checked</span><?php elseif ((int)$row['eligibility_result'] === 1): ?><span class="badge text-bg-success">Passed</span><?php else: ?><span class="badge text-bg-danger">Failed</span><?php endif; ?><small class="mt-1">Status</small><?php state_badge($row['m_status']); ?></span>
                    <span class="application-history-arrow"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
