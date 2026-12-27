<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/workspace.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$userId = (int)$_SESSION['user_id'];

$error = '';
$success = '';
$editMode = isset($_GET['edit']) && $_GET['edit'] === '1';

// CSRF token
if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

// Retrieve logged-in user's information
function getProfile($conn, $userId) {

    $stmt = $conn->prepare(
        "SELECT
            u.user_id,
            u.user_no,
            u.f_name,
            u.l_name,
            u.email,
            u.role_id,
            u.is_active,
            u.is_deleted,
            ur.role_name,
            u.title, u.dob, u.gender, u.address, u.city, u.phone, u.profession, u.organisation
         FROM users u
         LEFT JOIN user_role ur
            ON ur.role_id = u.role_id
         WHERE u.user_id = ?
         LIMIT 1"
    );

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    $stmt->close();

    return $user;
}

try {

    $user = getProfile($conn, $userId);

    if (
        !$user ||
        (int)$user['is_deleted'] === 1 ||
        (int)$user['is_active'] !== 1
    ) {
        session_unset();
        session_destroy();

        header("Location: auth/login.php");
        exit();
    }

} catch (Throwable $exception) {

    error_log('Profile retrieval error: ' . $exception->getMessage());

    http_response_code(500);
    exit('Unable to load your profile. Please try again later.');
}


// Process profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

$postedToken = isset($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';

    if (
        !is_string($postedToken) || !hash_equals(
            $_SESSION['profile_csrf'],
            $postedToken
        )
    ) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

            $firstName = isset($_POST['f_name'])
                ? trim($_POST['f_name'])
                : '';

            $lastName = isset($_POST['l_name'])
                ? trim($_POST['l_name'])
                : '';

            $email = isset($_POST['email'])
                ? trim($_POST['email'])
                : '';
        if (
            $firstName === '' ||
            $lastName === '' ||
            $email === ''
        ) {

            $error = 'Please complete all required fields.';

        } elseif (
            mb_strlen($firstName) > 255 ||
            mb_strlen($lastName) > 255 ||
            mb_strlen($email) > 255
        ) {

            $error = 'One or more fields exceed the maximum allowed length.';

        } elseif (
            !preg_match("/^[\p{L}\p{M}][\p{L}\p{M}\s.'-]*$/u", $firstName) ||
            !preg_match("/^[\p{L}\p{M}][\p{L}\p{M}\s.'-]*$/u", $lastName)
        ) {

            $error = 'Please enter valid first and last names.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Please enter a valid email address.';

        } elseif (trim((string)($_POST['phone'] ?? '')) === '') {

            $error = 'Please enter your telephone number.';

        } elseif (!preg_match('/^0[0-9]{9}$/', trim((string)($_POST['phone'] ?? '')))) {

            $error = 'Please enter a valid Sri Lankan telephone number with 10 digits, starting with 0.';

        } else {

            try {

                // Check whether another user already uses this email.
                $checkStmt = $conn->prepare(
                    "SELECT user_id
                     FROM users
                     WHERE email = ?
                       AND user_id <> ?
                     LIMIT 1"
                );

                $checkStmt->bind_param(
                    'si',
                    $email,
                    $userId
                );

                $checkStmt->execute();

                $checkResult = $checkStmt->get_result();

                $emailExists = $checkResult->num_rows > 0;

                $checkStmt->close();

                if ($emailExists) {

                    $error = 'This email address is already registered to another account.';

                } else {

                    // Update only the logged-in user's own record.
                    $updateStmt = $conn->prepare(
                        "UPDATE users
                         SET f_name = ?,
                             l_name = ?,
                             email = ?
                         WHERE user_id = ?
                           AND is_deleted = 0
                           AND is_active = 1"
                    );

                    $updateStmt->bind_param(
                        'sssi',
                        $firstName,
                        $lastName,
                        $email,
                        $userId
                    );

                    $updateStmt->execute();

                    $updateStmt->close();

                    $profileValues = [];
                    foreach (['title', 'dob', 'gender', 'address', 'city', 'phone', 'profession', 'organisation'] as $fieldName) {
                        $profileValues[$fieldName] = trim((string)($_POST[$fieldName] ?? ''));
                    }
                    $profileStmt = $conn->prepare(
                        "UPDATE users SET title = ?, dob = NULLIF(?, ''), gender = ?, address = ?, city = ?,
                         phone = ?, profession = ?, organisation = ? WHERE user_id = ? AND is_deleted = 0 AND is_active = 1"
                    );
                    $profileStmt->bind_param(
                        'ssssssssi',
                        $profileValues['title'], $profileValues['dob'], $profileValues['gender'],
                        $profileValues['address'], $profileValues['city'], $profileValues['phone'],
                        $profileValues['profession'], $profileValues['organisation'], $userId
                    );
                    $profileStmt->execute();
                    $profileStmt->close();

                    // Refresh session information.
                    $_SESSION['email'] = $email;

                    // Fetch updated details.
                    $user = getProfile($conn, $userId);

                    // Prevent form resubmission.
                    $_SESSION['profile_success'] =
                        'Your profile has been updated successfully.';

                    header("Location: my_profile.php");
                    exit();
                }

            } catch (Throwable $exception) {

                error_log(
                    'Profile update error: ' .
                    $exception->getMessage()
                );

                $error = 'Unable to update your profile. Please try again.';
            }
        }

        // Preserve entered values when validation fails.
        $user['f_name'] = $firstName;
        $user['l_name'] = $lastName;
        $user['email'] = $email;
        foreach (['title', 'dob', 'gender', 'address', 'city', 'phone', 'profession', 'organisation'] as $fieldName) {
            $user[$fieldName] = trim((string)($_POST[$fieldName] ?? ''));
        }

        $editMode = true;
    }
}


// Success message after redirect
if (isset($_SESSION['profile_success'])) {

    $success = $_SESSION['profile_success'];

    unset($_SESSION['profile_success']);
}


// Profile display values
$fullName = trim(
    $user['f_name'] . ' ' . $user['l_name']
);

$initials = strtoupper(
    mb_substr($user['f_name'], 0, 1) .
    mb_substr($user['l_name'], 0, 1)
);

if ($initials === '') {
    $initials = 'U';
}

$roleLabel = $user['role_name'] ?: 'User';

$accountStatus = (
    (int)$user['is_active'] === 1
) ? 'Active' : 'Inactive';

workspace_start($editMode ? 'Edit my profile' : 'My profile', $user, 'my_profile.php', '',
    description: 'Manage your account and personal details.');
show_error($error);
?>
<?php if ($success !== ''): ?><div class="alert alert-success" role="status"><?= h($success) ?></div><?php endif; ?>
<section class="workspace-panel">
    <div class="workspace-panel-heading">
        <div class="d-flex align-items-center gap-3">
            <span class="workspace-icon workspace-icon-gold" aria-hidden="true"><?= h($initials) ?></span>
            <div><h2><?= h($fullName) ?></h2><p>User no. <?= h($user['user_no']) ?></p></div>
        </div>
        <?php state_badge($accountStatus); ?>
    </div>
    <?php if ($editMode): ?>
        <style>
            .profile-editor { --profile-green:#087f70; --profile-ink:#203b32; }
            .profile-editor .profile-intro { display:flex; align-items:center; gap:.85rem; padding:1rem 1.1rem; margin-bottom:1.35rem; border:1px solid #e3ede3; border-radius:1rem; background:linear-gradient(115deg,#f0f8ed,#fffdf3); }
            .profile-editor .profile-intro-icon { display:grid; place-items:center; width:2.65rem; height:2.65rem; flex:0 0 2.65rem; border-radius:.85rem; color:#087f70; background:#dff1e8; font-size:1.2rem; }
            .profile-editor .profile-intro strong { display:block; color:var(--profile-ink); }
            .profile-editor .profile-intro small { color:#6b7d73; }
            .profile-editor .profile-section { padding:1.15rem; margin-bottom:1rem; border:1px solid #e8eee7; border-radius:1rem; background:rgba(255,255,255,.72); }
            .profile-editor .profile-section-title { display:flex; align-items:center; gap:.65rem; margin:0 0 1rem; color:var(--profile-ink); font-size:1rem; font-weight:750; }
            .profile-editor .profile-section-title i { display:grid; place-items:center; width:2rem; height:2rem; border-radius:.65rem; color:#087f70; background:#e6f3eb; }
            .profile-editor .form-label { color:#344b40; font-size:.84rem; font-weight:700; margin-bottom:.42rem; }
            .profile-editor .form-control, .profile-editor .form-select { min-height:2.85rem; border:1px solid #dce6dc; border-radius:.7rem; background-color:#fff; color:#263b31; box-shadow:0 1px 2px rgba(30,60,45,.025); transition:border-color .18s,box-shadow .18s; }
            .profile-editor .form-control:focus, .profile-editor .form-select:focus { border-color:#159b89; box-shadow:0 0 0 .2rem rgba(21,155,137,.13); }
            /* Sri Lankan telephone field: joined country-code prefix and local number, matching the requested reference. */
            .profile-editor .phone-input-group { display:flex; flex-wrap:nowrap; width:100%; }
            .profile-editor .phone-input-group .phone-country-code { display:flex; align-items:center; justify-content:center; flex:0 0 3.25rem; min-height:2.5rem; padding:0 .65rem; color:#176b55; background:#e8f4eb; border:1px solid #d5e3d8; border-right:0; border-radius:.45rem 0 0 .45rem; font-weight:700; }
            .profile-editor .phone-input-group .form-control { flex:1 1 auto; width:1%; min-width:0; min-height:2.5rem; border:1px solid #d5e3d8; border-radius:0 .45rem .45rem 0; box-shadow:none; padding:.45rem .7rem; }
            .profile-editor .phone-input-group .form-control:focus { position:relative; z-index:2; border-color:#159b89; box-shadow:0 0 0 .18rem rgba(21,155,137,.13); }
            .profile-editor .form-text { color:#819087; font-size:.76rem; }
            .profile-editor .profile-actions { padding-top:.35rem; }
            .profile-editor .btn-success { border:0; background:linear-gradient(135deg,#078777,#087568); box-shadow:0 5px 13px rgba(8,117,104,.16); }
            .profile-editor .btn-success:hover { background:#06695f; }
            @media(max-width:575.98px){ .profile-editor .profile-section{padding:.9rem;} .profile-editor .profile-intro{align-items:flex-start;} }
        </style>
        <form class="profile-editor" method="post" action="my_profile.php?edit=1">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['profile_csrf']) ?>">
            <div class="profile-intro">
                <span class="profile-intro-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
                <div><strong>Keep your information up to date</strong><small>Your details help us manage your account and membership applications.</small></div>
            </div>
            <section class="profile-section">
                <h3 class="profile-section-title"><i class="bi bi-person-vcard" aria-hidden="true"></i> Account information</h3>
                <div class="row g-3">
                    <?php foreach (['f_name' => 'First name', 'l_name' => 'Last name', 'email' => 'Email address'] as $key => $label): ?>
                        <div class="<?= $key === 'email' ? 'col-12' : 'col-md-6' ?>">
                            <label class="form-label" for="<?= h($key) ?>"><?= h($label) ?> <span class="text-danger">*</span></label>
                            <input class="form-control" id="<?= h($key) ?>" name="<?= h($key) ?>" maxlength="255" required
                                   type="<?= $key === 'email' ? 'email' : 'text' ?>" value="<?= h($user[$key]) ?>" autocomplete="<?= $key === 'email' ? 'email' : ($key === 'f_name' ? 'given-name' : 'family-name') ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="profile-section">
                <h3 class="profile-section-title"><i class="bi bi-person-lines-fill" aria-hidden="true"></i> Personal details</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="title">Title</label>
                        <select class="form-select" id="title" name="title">
                            <option value="">Select title</option>
                            <?php foreach (['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof', 'Rev', 'Other'] as $option): ?>
                                <option value="<?= h($option) ?>" <?= (($user['title'] ?? '') === $option) ? 'selected' : '' ?>><?= h($option) ?></option>
                            <?php endforeach; ?>
                            <?php if (!empty($user['title']) && !in_array($user['title'], ['Mr','Mrs','Ms','Miss','Dr','Prof','Rev','Other'], true)): ?>
                                <option value="<?= h($user['title']) ?>" selected><?= h($user['title']) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="dob">Date of birth</label>
                        <input class="form-control" id="dob" name="dob" type="date" value="<?= h($user['dob'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="gender">Gender</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="">Select gender</option>
                            <?php foreach (['Female', 'Male', 'Other', 'Prefer not to say'] as $option): ?>
                                <option value="<?= h($option) ?>" <?= (($user['gender'] ?? '') === $option) ? 'selected' : '' ?>><?= h($option) ?></option>
                            <?php endforeach; ?>
                            <?php if (!empty($user['gender']) && !in_array($user['gender'], ['Female','Male','Other','Prefer not to say'], true)): ?>
                                <option value="<?= h($user['gender']) ?>" selected><?= h($user['gender']) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Telephone <span class="text-danger">*</span></label>
                        <div class="phone-input-group">
                            <span class="phone-country-code">+94</span>
                            <input class="form-control" id="phone" name="phone" type="tel" inputmode="numeric"
                                   maxlength="10" minlength="10" pattern="0[0-9]{9}" required
                                   value="<?= h((function ($value) { $digits = preg_replace('/\D+/', '', (string)$value); return (strlen($digits) === 11 && substr($digits, 0, 2) === '94') ? '0' . substr($digits, 2) : $digits; })($user['phone'] ?? '')) ?>"
                                   autocomplete="tel-national" placeholder="0712345678" aria-describedby="phoneHelp">
                        </div>
                        <div class="form-text" id="phoneHelp">Enter 10 local digits starting with 0. The +94 country code is shown separately.</div>
                    </div>
                </div>
            </section>
            <section class="profile-section">
                <h3 class="profile-section-title"><i class="bi bi-geo-alt" aria-hidden="true"></i> Address</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="address">Street address</label>
                        <input class="form-control" id="address" name="address" type="text" maxlength="255" value="<?= h($user['address'] ?? '') ?>" autocomplete="street-address" placeholder="House number, street and area">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="city">City</label>
                        <input class="form-control" id="city" name="city" type="text" maxlength="255" value="<?= h($user['city'] ?? '') ?>" autocomplete="address-level2">
                    </div>
                </div>
            </section>
            <section class="profile-section">
                <h3 class="profile-section-title"><i class="bi bi-briefcase" aria-hidden="true"></i> Professional information</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="profession">Occupation</label>
                        <input class="form-control" id="profession" name="profession" type="text" maxlength="255" value="<?= h($user['profession'] ?? '') ?>" autocomplete="organization-title">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="organisation">Employer / Institution</label>
                        <input class="form-control" id="organisation" name="organisation" type="text" maxlength="255" value="<?= h($user['organisation'] ?? '') ?>" autocomplete="organization">
                    </div>
                </div>
            </section>
            <div class="profile-actions d-flex flex-wrap justify-content-end gap-2 mt-3">
                <a class="btn btn-outline-secondary" href="my_profile.php"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancel</a>
                <button class="btn btn-success px-4" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Save changes</button>
            </div>
        </form>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const phoneInput = document.getElementById('phone');
            if (!phoneInput) return;
            phoneInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 10);
                this.setCustomValidity('');
            });
            phoneInput.addEventListener('blur', function () {
                this.setCustomValidity(this.value && !/^0[0-9]{9}$/.test(this.value)
                    ? 'Enter exactly 10 digits starting with 0.' : '');
            });
        });
        </script>
    <?php else: ?>
        <?php
            $profileFields = [
                'title' => 'Title', 'dob' => 'Date of birth', 'gender' => 'Gender',
                'address' => 'Street address', 'city' => 'City', 'phone' => 'Telephone',
                'profession' => 'Occupation', 'organisation' => 'Employer / Institution'
            ];
            $completedFields = 0;
            foreach ($profileFields as $fieldKey => $fieldLabel) {
                if (trim((string)($user[$fieldKey] ?? '')) !== '') $completedFields++;
            }
            $completionPercent = (int)round(($completedFields / count($profileFields)) * 100);
            $missingLabels = [];
            foreach ($profileFields as $fieldKey => $fieldLabel) {
                if (trim((string)($user[$fieldKey] ?? '')) === '') $missingLabels[] = $fieldLabel;
            }
            $displayGroups = [
                'Personal information' => ['icon' => 'bi-person-vcard', 'fields' => ['title' => 'Title', 'dob' => 'Date of birth', 'gender' => 'Gender']],
                'Contact information' => ['icon' => 'bi-geo-alt', 'fields' => ['phone' => 'Telephone', 'address' => 'Street address', 'city' => 'City']],
                'Professional information' => ['icon' => 'bi-briefcase', 'fields' => ['profession' => 'Occupation', 'organisation' => 'Employer / Institution']]
            ];
        ?>
        <style>
            .profile-overview{--po-ink:#203b32;--po-muted:#718078;--po-green:#087f70;color:var(--po-ink)}
            .profile-overview .profile-hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:1.5rem;padding:1.55rem 1.7rem;margin-bottom:1.25rem;border:1px solid #e3eadf;border-radius:1.2rem;background:linear-gradient(115deg,#edf7ed 0%,#fffdf3 62%,#f7f5e7 100%)}
            .profile-overview .profile-hero:after{content:"";position:absolute;width:190px;height:190px;border:26px solid rgba(8,127,112,.055);border-radius:50%;right:-55px;top:-95px}
            .profile-overview .hero-copy{position:relative;z-index:1}.profile-overview .hero-eyebrow{display:inline-flex;align-items:center;gap:.4rem;padding:.32rem .65rem;border-radius:2rem;background:#dcefe3;color:#087568;font-size:.73rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
            .profile-overview .hero-copy h3{margin:.7rem 0 .3rem;font-size:1.35rem;font-weight:800;color:#203b32}.profile-overview .hero-copy p{margin:0;color:#68796f;font-size:.9rem;max-width:520px}
            .profile-overview .completion-card{position:relative;z-index:1;flex:0 0 210px;padding:1rem 1.1rem;border:1px solid rgba(255,255,255,.9);border-radius:1rem;background:rgba(255,255,255,.76);box-shadow:0 8px 24px rgba(42,76,55,.06)}
            .profile-overview .completion-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:.65rem;font-size:.78rem;font-weight:750}.profile-overview .completion-number{font-size:1.25rem;color:#087f70;font-weight:850}
            .profile-overview .completion-track{height:8px;overflow:hidden;border-radius:10px;background:#e6eee5}.profile-overview .completion-fill{height:100%;border-radius:10px;background:linear-gradient(90deg,#0a8d7a,#b59a43);transition:width .3s}
            .profile-overview .completion-caption{display:block;margin-top:.55rem;color:#7b8980;font-size:.72rem}
            .profile-overview .profile-section-card{height:100%;padding:1.2rem 1.25rem;border:1px solid #e7ede5;border-radius:1rem;background:#fff;box-shadow:0 5px 18px rgba(40,67,49,.035)}
            .profile-overview .section-heading{display:flex;align-items:center;gap:.7rem;padding-bottom:.9rem;margin-bottom:.25rem;border-bottom:1px solid #edf1eb}.profile-overview .section-icon{display:grid;place-items:center;width:2.35rem;height:2.35rem;border-radius:.8rem;background:#e8f4eb;color:#087f70;font-size:1.05rem}.profile-overview .section-heading h4{margin:0;font-size:.98rem;font-weight:800;color:#203b32}.profile-overview .section-heading small{display:block;margin-top:.12rem;color:#87938b;font-size:.72rem}
            .profile-overview .detail-item{display:flex;align-items:flex-start;gap:.7rem;padding:.78rem 0;border-bottom:1px dashed #edf0eb}.profile-overview .detail-item:last-child{border-bottom:0;padding-bottom:.1rem}.profile-overview .detail-dot{display:grid;place-items:center;flex:0 0 1.75rem;width:1.75rem;height:1.75rem;border-radius:.58rem;background:#f4f7f1;color:#829187;font-size:.8rem}.profile-overview .detail-label{display:block;margin-bottom:.18rem;color:#849087;font-size:.73rem;font-weight:650}.profile-overview .detail-value{display:block;color:#263d32;font-size:.88rem;font-weight:750;overflow-wrap:anywhere}.profile-overview .detail-value.is-empty{color:#a0aaa2;font-weight:550;font-style:italic}
            .profile-overview .account-strip{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.2rem;margin-top:1.2rem;border:1px solid #e9eee6;border-radius:1rem;background:#f8faf5}.profile-overview .account-meta{display:flex;align-items:center;gap:.7rem}.profile-overview .account-meta i{display:grid;place-items:center;width:2.2rem;height:2.2rem;border-radius:.7rem;background:#f8efd2;color:#9b7623}.profile-overview .account-meta strong{display:block;font-size:.83rem}.profile-overview .account-meta small{color:#87938b;font-size:.72rem}.profile-overview .profile-cta{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}.profile-overview .btn-profile-edit{border:0;border-radius:.7rem;padding:.68rem 1.05rem;color:#fff;background:linear-gradient(135deg,#b77b24,#966016);box-shadow:0 5px 14px rgba(150,96,22,.18);font-weight:750}.profile-overview .btn-profile-edit:hover{color:#fff;background:#875511;transform:translateY(-1px)}
            .profile-overview .complete-note{padding:.85rem 1rem;margin-top:1rem;border:1px solid #f0e8cf;border-radius:.85rem;background:#fffaf0;color:#76633c;font-size:.8rem}.profile-overview .complete-note strong{color:#70551d}
            @media(max-width:767.98px){.profile-overview .profile-hero{align-items:stretch;flex-direction:column;padding:1.2rem}.profile-overview .completion-card{flex-basis:auto}.profile-overview .account-strip{align-items:flex-start;flex-direction:column}.profile-overview .profile-cta{width:100%}.profile-overview .profile-cta a{flex:1;text-align:center}}
        </style>
        <div class="profile-overview">
            <div class="profile-hero">
                <div class="hero-copy">
                    <span class="hero-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Your MemberConnect account</span>
                    <h3>Welcome, <?= h($user['f_name']) ?>!</h3>
                    <p>Your profile brings your account, contact and professional details together. Keep it up to date for a smoother membership application experience.</p>
                </div>
                <div class="completion-card" aria-label="Profile completion <?= $completionPercent ?> percent">
                    <div class="completion-top"><span>Profile completion</span><span class="completion-number"><?= $completionPercent ?>%</span></div>
                    <div class="completion-track"><div class="completion-fill" style="width:<?= $completionPercent ?>%"></div></div>
                    <span class="completion-caption"><?= $completedFields ?> of <?= count($profileFields) ?> personal details completed</span>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <section class="profile-section-card">
                        <div class="section-heading"><span class="section-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span><div><h4>Account information</h4><small>Your registered account details</small></div></div>
                        <?php foreach (['f_name' => ['First name','bi-person'], 'l_name' => ['Last name','bi-person'], 'email' => ['Email address','bi-envelope']] as $key => $meta): ?>
                            <div class="detail-item"><span class="detail-dot"><i class="bi <?= h($meta[1]) ?>" aria-hidden="true"></i></span><div><span class="detail-label"><?= h($meta[0]) ?></span><span class="detail-value"><?= h($user[$key] ?? '') ?: '<span class="is-empty">Not provided</span>' ?></span></div></div>
                        <?php endforeach; ?>
                    </section>
                </div>
                <?php foreach ($displayGroups as $groupTitle => $group): ?>
                    <div class="col-lg-6">
                        <section class="profile-section-card">
                            <div class="section-heading"><span class="section-icon"><i class="bi <?= h($group['icon']) ?>" aria-hidden="true"></i></span><div><h4><?= h($groupTitle) ?></h4><small>Your <?= strtolower(h($groupTitle)) ?> details</small></div></div>
                            <?php foreach ($group['fields'] as $key => $label): ?>
                                <?php $value = trim((string)($user[$key] ?? '')); ?>
                                <div class="detail-item"><span class="detail-dot"><i class="bi bi-check2" aria-hidden="true"></i></span><div><span class="detail-label"><?= h($label) ?></span><span class="detail-value <?= $value === '' ? 'is-empty' : '' ?>"><?= $value !== '' ? h($value) : 'Not provided yet' ?></span></div></div>
                            <?php endforeach; ?>
                        </section>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($missingLabels): ?>
                <div class="complete-note"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i> <strong>Make your profile more complete.</strong> Add <?= h(implode(', ', $missingLabels)) ?> to help keep your personal information ready when you apply for membership.</div>
            <?php else: ?>
                <div class="complete-note" style="border-color:#dceee2;background:#f2faf4;color:#47745a"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i> <strong>Great work!</strong> Your personal profile details are complete.</div>
            <?php endif; ?>

            <div class="account-strip">
                <div class="account-meta"><i class="bi bi-shield-check" aria-hidden="true"></i><div><strong><?= h($roleLabel) ?> account · User no. <?= h($user['user_no']) ?></strong><small>Your account is <?= strtolower(h($accountStatus)) ?> and ready to use.</small></div></div>
                <div class="profile-cta"><a class="btn btn-profile-edit" href="my_profile.php?edit=1"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit my profile</a></div>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
