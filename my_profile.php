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
            ur.role_name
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
    description: 'Manage the name and email address on your account.');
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
        <form method="post" action="my_profile.php?edit=1">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['profile_csrf']) ?>">
            <div class="row g-3">
                <?php foreach (['f_name' => 'First name', 'l_name' => 'Last name', 'email' => 'Email address'] as $key => $label): ?>
                    <div class="<?= $key === 'email' ? 'col-12' : 'col-md-6' ?>">
                        <label class="form-label" for="<?= h($key) ?>"><?= h($label) ?></label>
                        <input class="form-control" id="<?= h($key) ?>" name="<?= h($key) ?>" maxlength="255" required
                               type="<?= $key === 'email' ? 'email' : 'text' ?>" value="<?= h($user[$key]) ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-outline-success" href="my_profile.php">Cancel</a>
                <button class="btn btn-success" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i> Save changes</button>
            </div>
        </form>
    <?php else: ?>
        <dl class="workspace-details">
            <div><dt>First name</dt><dd><?= h($user['f_name']) ?></dd></div>
            <div><dt>Last name</dt><dd><?= h($user['l_name']) ?></dd></div>
            <div><dt>Email address</dt><dd><?= h($user['email']) ?></dd></div>
            <div><dt>Account role</dt><dd><?= h($roleLabel) ?></dd></div>
        </dl>
        <a class="btn btn-success mt-3" href="my_profile.php?edit=1"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit profile</a>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
