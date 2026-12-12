<?php

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

form_token();
$error = '';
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
            "SELECT user_id, user_no, email, password_hash, role_id FROM users
             WHERE $where = ? AND is_active = 1 AND is_deleted = 0",
            [$identifier]
        )->fetch_assoc();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new DomainException('Invalid user number, email or password.');
        }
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
    <title>Sign In | Membership Portal</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/forms.js" defer></script>
</head>
<body>
<div class="login-wrapper">
    <section class="login-section">
        <div class="back-link"><a href="../index.php"><i class="bi bi-arrow-left"></i> Back to home</a></div>
        <div class="login-content">
            <div class="login-heading">
                <h2>Welcome Back</h2>
                <p>Sign in to continue your membership journey.</p>
            </div>
            <?php show_error($error); ?>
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
            <div class="secure-note"><i class="bi bi-shield-check" aria-hidden="true"></i> Secure Membership Portal</div>
        </div>
        <footer class="login-footer">© 2026 Membership and Subscription Management System. All rights reserved.</footer>
    </section>
    <section class="welcome-section" aria-label="Membership portal welcome">
        <div class="welcome-decoration decoration-one"></div><div class="welcome-decoration decoration-two"></div>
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
