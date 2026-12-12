<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

$viewer = require_account($conn, '../', [MANAGER, STAFF]);

// Role permissions:
// 3 = Membership Manager
// 4 = Membership Ops
$roleId = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : 0;
$isManager = ($roleId === 3);
$isOps = ($roleId === 4);

if (!$isManager && !$isOps) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

// The page URL uses user_no. The internal user_id is still used in UPDATE.
$userNo = 0;

if (isset($_GET['user_no'])) {
    $userNo = (int)$_GET['user_no'];
} elseif (isset($_POST['user_no'])) {
    $userNo = (int)$_POST['user_no'];
}

if ($userNo < 1) {
    header('Location: user_find.php?error=invalid_target');
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];
$errors = array();
$success = false;

// Load account by user_no. Membership details are intentionally not joined here.
$stmt = $conn->prepare(
    'SELECT u.user_id, u.user_no, u.f_name, u.l_name, u.email,
            u.is_active, u.is_deleted, u.role_id, u.created_date, ur.role_name
     FROM users u
     LEFT JOIN user_role ur ON ur.role_id = u.role_id
     WHERE u.user_no = ? LIMIT 1'
);

if (!$stmt) {
    error_log('User edit lookup prepare failed: ' . $conn->error);
    die('Could not load the selected user.');
}

$stmt->bind_param('i', $userNo);
$stmt->execute();
$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$user) {
    header('Location: user_find.php?error=invalid_target');
    exit();
}

$userId = (int)$user['user_id'];

// Prevent editing the currently signed-in account through User Find.
if ($userId === (int)$_SESSION['user_id']) {
    header('Location: user_find.php?error=invalid_target');
    exit();
}

// Only Manager can edit deleted accounts.
if (!$isManager && ((int)$user['is_deleted'] === 1 || in_array((int)$user['role_id'], [MANAGER, STAFF], true))) {
    header('HTTP/1.1 403 Forbidden');
    exit('Only the Membership Manager can edit staff or deleted accounts.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = isset($_POST['csrf_token'])
        ? (string)$_POST['csrf_token'] : '';

    if (!hash_equals($csrfToken, $postedToken)) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    }

    $firstName = isset($_POST['f_name']) ? trim($_POST['f_name']) : '';
    $lastName = isset($_POST['l_name']) ? trim($_POST['l_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if ($firstName === '') {
        $errors[] = 'First name is required.';
    }

    if ($lastName === '') {
        $errors[] = 'Last name is required.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Check whether another account already uses this email.
    if (count($errors) === 0) {
        $emailCheck = $conn->prepare(
            'SELECT user_id FROM users
             WHERE email = ? AND user_id <> ?
             LIMIT 1'
        );

        if (!$emailCheck) {
            $errors[] = 'Could not validate the email address.';
        } else {
            $emailCheck->bind_param('si', $email, $userId);
            $emailCheck->execute();
            $emailResult = $emailCheck->get_result();

            if ($emailResult && $emailResult->num_rows > 0) {
                $errors[] = 'This email address is already assigned to another user.';
            }

            $emailCheck->close();
        }
    }

    if (count($errors) === 0) {
        // Re-check the target account status immediately before updating.
        $statusCheck = $conn->prepare(
            'SELECT is_deleted FROM users WHERE user_id = ? LIMIT 1'
        );

        if (!$statusCheck) {
            $errors[] = 'Could not verify the account status.';
        } else {
            $statusCheck->bind_param('i', $userId);
            $statusCheck->execute();
            $statusResult = $statusCheck->get_result();
            $latestStatus = $statusResult ? $statusResult->fetch_assoc() : null;
            $statusCheck->close();

            if (!$latestStatus) {
                $errors[] = 'The selected user could not be found.';
            } elseif ((int)$latestStatus['is_deleted'] === 1 && !$isManager) {
                header('HTTP/1.1 403 Forbidden');
                exit('Only the Membership Manager can edit deleted accounts.');
            }
        }
    }

    if (count($errors) === 0) {
        $update = $conn->prepare(
            'UPDATE users
             SET f_name = ?, l_name = ?, email = ?
             WHERE user_id = ? AND (? = 3 OR (is_deleted = 0 AND role_id NOT IN (3, 4)))'
        );

        if (!$update) {
            $errors[] = 'Could not prepare the update. Please try again.';
        } else {
            $update->bind_param('sssii', $firstName, $lastName, $email, $userId, $roleId);

            if ($update->execute()) {
                $success = true;
                $user['f_name'] = $firstName;
                $user['l_name'] = $lastName;
                $user['email'] = $email;
            } else {
                error_log('User edit update failed: ' . $update->error);
                $errors[] = 'Could not save the changes. Please try again.';
            }

            $update->close();
        }
    }
}

// Keep user_no in the URL for both Back and form submission.
$backUrl = 'user_view.php?user_no=' . urlencode((string)$userNo);
$editUrl = 'user_edit.php?user_no=' . urlencode((string)$userNo);
workspace_start('Edit user account', $viewer, 'user/user_find.php', description: 'Update the name and email address on this account.');
?>
    <section class="workspace-panel">
        <div class="mb-4">
            <div class="text-muted small">User Number</div>
            <div class="fw-semibold"><?php echo h($user['user_no']); ?></div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                User details updated successfully.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger" role="alert"><?php echo h($error); ?></div>
        <?php endforeach; ?>

        <form method="post" action="<?php echo h($editUrl); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo h($csrfToken); ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="f_name" class="form-label fw-semibold">First Name</label>
                    <input type="text"
                           class="form-control"
                           id="f_name"
                           name="f_name"
                           maxlength="100"
                           required
                           value="<?php echo h(isset($_POST['f_name']) ? $_POST['f_name'] : $user['f_name']); ?>">
                </div>

                <div class="col-md-6">
                    <label for="l_name" class="form-label fw-semibold">Last Name</label>
                    <input type="text"
                           class="form-control"
                           id="l_name"
                           name="l_name"
                           maxlength="100"
                           required
                           value="<?php echo h(isset($_POST['l_name']) ? $_POST['l_name'] : $user['l_name']); ?>">
                </div>

                <div class="col-12">
                    <label for="email" class="form-label fw-semibold">Email Address</label>
                    <input type="email"
                           class="form-control"
                           id="email"
                           name="email"
                           maxlength="255"
                           required
                           value="<?php echo h(isset($_POST['email']) ? $_POST['email'] : $user['email']); ?>">
                </div>

                <div class="col-md-6">
                    <label for="account_role" class="form-label">User role</label>
                    <input type="text"
                           class="form-control"
                           id="account_role"
                           readonly
                           value="<?php echo h($user['role_name'] !== null ? $user['role_name'] : '—'); ?>">
                    <div class="form-text">Role changes are managed separately.</div>
                </div>

                <div class="col-md-6">
                    <label for="account_state" class="form-label">Account status</label>
                    <input type="text"
                           class="form-control"
                           id="account_state"
                           readonly
                           value="<?php
                               echo (int)$user['is_deleted'] === 1
                                   ? 'Deleted'
                                   : ((int)$user['is_active'] === 1 ? 'Active' : 'Inactive');
                           ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?php echo h($backUrl); ?>" class="btn btn-outline-success">
                    Cancel
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle me-1"></i>Save Changes
                </button>
            </div>
        </form>
    </section>
<?php workspace_end(); ?>
