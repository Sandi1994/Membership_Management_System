<?php

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

form_token();
$error = '';
$token = field($_POST, 'token') ?: field($_GET, 'token');
$validToken = preg_match('/\A[a-f0-9]{64}\z/i', $token) === 1;
$resetUser = $validToken ? $conn->execute_query(
    'SELECT user_id FROM users WHERE password_reset_token_hash = ? AND password_reset_expires > NOW() AND is_active = 1 AND is_deleted = 0',
    [hash('sha256', $token)]
)->fetch_assoc() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!$validToken || !$resetUser) {
            throw new DomainException('This reset link is invalid or expired. Request a new link.');
        }
        if (!is_string($password) || !is_string($confirm) || $password !== $confirm) {
            throw new DomainException('Passwords do not match.');
        }
        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")
            || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
            throw new DomainException('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.');
        }

        $conn->execute_query(
            'UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL,
                password_reset_token_hash = NULL, password_reset_expires = NULL
             WHERE user_id = ? AND password_reset_token_hash = ? AND password_reset_expires > NOW() AND is_active = 1 AND is_deleted = 0',
            [password_hash($password, PASSWORD_DEFAULT), (int)$resetUser['user_id'], hash('sha256', $token)]
        );
        if ($conn->affected_rows !== 1) {
            throw new DomainException('This reset link is invalid or expired. Request a new link.');
        }
        $_SESSION['auth_notice'] = 'Password updated. Sign in with the new password.';
        header('Location: login.php', true, 303);
        exit;
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose a new password | MemberConnect</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/forms.js?v=20261213-no-required-note" defer></script>
</head>
<body class="member-reset-page">
<div class="login-wrapper">
    <section class="login-section">
        <div class="back-link"><a href="login.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a></div>
        <main class="login-content">
            <div class="login-heading">
                <h2>Choose a new password</h2>
                <p>Use a strong password not used elsewhere.</p>
            </div>
            <?php show_error($error); ?>
            <?php if ($resetUser): ?>
                <form method="post" action="">
                    <?php csrf_input(); ?>
                    <input type="hidden" name="token" value="<?= h($token) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="password">New password</label>
                        <div class="input-group custom-input"><span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required></div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="confirm_password">Confirm new password</label>
                        <div class="input-group custom-input"><span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
                            <input class="form-control" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required></div>
                    </div>
                    <button class="btn login-btn w-100" type="submit">Update password</button>
                </form>
            <?php else: ?>
                <div class="alert alert-warning" role="status">This reset link is invalid or expired. Request a new password reset link.</div>
                <a class="btn login-btn w-100" href="forgot_password.php">Request another reset link</a>
            <?php endif; ?>
        </main>
    </section>
    <section class="welcome-section" aria-label="Membership portal welcome">
        <div class="welcome-decoration decoration-one"></div><div class="welcome-decoration decoration-two"></div>
        <div class="welcome-security-art" aria-hidden="true">
            <div class="security-art-shield"><i class="bi bi-shield-lock-fill"></i></div>
            <span class="security-art-check"><i class="bi bi-check-lg"></i></span>
            <div class="security-art-lines"><span></span><span></span><span></span></div>
            <span class="security-art-label">SECURE RESET</span>
        </div>
        <div class="welcome-content">
            <div class="brand-logo"><div class="brand-icon"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></div><span>Member<span class="brand-highlight">Connect</span></span></div>
            <div class="welcome-message"><span class="welcome-tag">ACCOUNT SECURITY</span><h1>Choose a<br><span>new password.</span></h1><p>The reset link can be used once within one hour.</p></div>
            <div class="welcome-bottom"><span>MEMBERSHIP</span><span class="bottom-dot"></span><span>DEVELOPMENT</span><span class="bottom-dot"></span><span>EXCELLENCE</span></div>
        </div>
    </section>
</div>
</body>
</html>
