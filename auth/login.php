<?php

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

form_token();
$error = '';
$notice = $_SESSION['auth_notice'] ?? '';
unset($_SESSION['auth_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $identifier = field($_POST, 'login_identifier');
        $password = $_POST['password'] ?? '';
        if ($identifier === '' || !is_string($password) || $password === '') {
            throw new DomainException('Enter your user number or email address and password.');
        }
        $where = ctype_digit($identifier) ? 'user_no' : 'email';
        $user = $conn->execute_query(
            "SELECT user_id, user_no, email, password_hash, role_id, failed_login_attempts, locked_until FROM users
             WHERE $where = ? AND is_active = 1 AND is_deleted = 0",
            [$identifier]
        )->fetch_assoc();

        if ($user && $user['locked_until'] !== null) {
            $lockEnd = new DateTimeImmutable($user['locked_until']);
            if ($lockEnd > new DateTimeImmutable()) {
                throw new DomainException('This account is temporarily locked after five unsuccessful sign-in attempts. Try again after ' . $lockEnd->format('g:i A') . '.');
            }
            $conn->execute_query('UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE user_id = ?', [(int)$user['user_id']]);
            $user['failed_login_attempts'] = 0;
            $user['locked_until'] = null;
        }

        if (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $conn->execute_query(
                    "UPDATE users SET
                        locked_until = CASE WHEN failed_login_attempts >= 4
                            THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE locked_until END,
                        failed_login_attempts = LEAST(failed_login_attempts + 1, 5)
                     WHERE user_id = ?",
                    [(int)$user['user_id']]
                );
                $state = $conn->execute_query(
                    'SELECT failed_login_attempts, locked_until FROM users WHERE user_id = ?',
                    [(int)$user['user_id']]
                )->fetch_assoc();
                if ($state && $state['locked_until'] !== null && new DateTimeImmutable($state['locked_until']) > new DateTimeImmutable()) {
                    throw new DomainException('Failed attempt 5 of 5 recorded. This account is temporarily locked for 15 minutes.');
                }
                if ($state) {
                    $attempt = min(5, (int)$state['failed_login_attempts']);
                    $remaining = max(0, 5 - $attempt);
                    throw new DomainException("Invalid user number, email or password. Failed attempt $attempt of 5 recorded; $remaining attempts remain before a 15-minute lock.");
                }
            }
            throw new DomainException('Invalid user number, email or password. Five failed attempts on an active account trigger a 15-minute lock.');
        }

        $conn->execute_query('UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE user_id = ?', [(int)$user['user_id']]);
        sign_in($user);
        header('Location: ../dashboard.php', true, 303);
        exit;
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | MemberConnect</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/forms.js?v=20261213-no-required-note" defer></script>
</head>
<body class="member-login-page">
<div class="login-wrapper">
    <section class="login-section">
        <div class="back-link"><a href="../index.php"><i class="bi bi-arrow-left"></i> Back to home</a></div>
        <div class="login-content">
            <div class="login-heading">
                <h2>Welcome Back</h2>
                <p>Sign in to continue your membership journey.</p>
            </div>
            <?php if ($notice !== ''): ?><div class="alert alert-success" role="status"><?= h($notice) ?></div><?php endif; ?>
            <?php show_error($error); ?>
            <p class="login-lockout-note"><strong>Please note:</strong> Your account will be locked after 5 unsuccessful sign-in attempts. If that happens, please wait 15 minutes before trying again.</p>
            <form method="post" action="">
                <?php csrf_input(); ?>
                <div class="mb-3">
                    <label class="form-label" for="login_identifier">User number or email address</label>
                    <div class="input-group custom-input">
                        <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                        <input class="form-control" id="login_identifier" name="login_identifier" autocomplete="username" placeholder="Enter your user number or email" value="<?= h(field($_POST, 'login_identifier')) ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group custom-input">
                        <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                        <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                        <button class="btn password-toggle" type="button" id="togglePassword" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="d-flex justify-content-end mb-4"><a class="forgot-link" href="forgot_password.php">Forgot password?</a></div>
                <button class="btn login-btn w-100" type="submit">Sign In <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></button>
            </form>
            <div class="register-link"><p>New to the portal? <a href="register.php">Create an account</a></p></div>
            <div class="secure-note"><i class="bi bi-shield-check" aria-hidden="true"></i> Secure MemberConnect Portal</div>
        </div>
        <footer class="login-footer">© <?= date('Y') ?> MemberConnect. All rights reserved.</footer>
    </section>
    <section class="welcome-section" aria-label="Membership portal welcome">
        <div class="welcome-decoration decoration-one"></div><div class="welcome-decoration decoration-two"></div>
        <div class="welcome-membership-art" aria-hidden="true">
            <div class="welcome-card-top"><span>MEMBERCONNECT</span><i class="bi bi-award-fill"></i></div>
            <div class="welcome-card-person"><i class="bi bi-person-fill"></i></div>
            <div class="welcome-card-lines"><span></span><span></span><span></span></div>
            <div class="welcome-card-footer"><span>MEMBERSHIP CARD</span><i class="bi bi-patch-check-fill"></i></div>
        </div>
        <div class="welcome-content">
            <div class="brand-logo"><div class="brand-icon"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></div><span>Member<span class="brand-highlight">Connect</span></span></div>
            <div class="welcome-message">
                <span class="welcome-tag">YOUR MEMBERSHIP, MADE SIMPLE</span>
                <h1>Your community.<br><span>Your next step.</span></h1>
                <p>Sign in to manage your account, follow your membership applications and stay connected with your professional community.</p>
                <div class="welcome-features">
                    <div><i class="bi bi-check-circle-fill"></i> Track your membership applications</div>
                    <div><i class="bi bi-check-circle-fill"></i> Keep your profile up to date</div>
                    <div><i class="bi bi-check-circle-fill"></i> Manage your membership online</div>
                    <div><i class="bi bi-check-circle-fill"></i> Access your account anytime</div>
                </div>
            </div>
            <div class="welcome-bottom"><span>MEMBERSHIP</span><span class="bottom-dot"></span><span>DEVELOPMENT</span><span class="bottom-dot"></span><span>EXCELLENCE</span></div>
        </div>
    </section>
</div>
<script src="../assets/js/bootstrap.bundle.min.js" defer></script>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const input = document.getElementById('password');
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    this.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    this.firstElementChild.className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
});
</script>
</body>
</html>
