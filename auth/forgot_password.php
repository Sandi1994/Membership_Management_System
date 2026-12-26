<?php

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

form_token();
$error = '';
$sent = false;
$email = field($_POST, 'email');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            throw new DomainException('Enter a valid email address.');
        }

        $user = $conn->execute_query(
            'SELECT user_id, email FROM users WHERE email = ? AND is_active = 1 AND is_deleted = 0',
            [$email]
        )->fetch_assoc();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $conn->execute_query(
                'UPDATE users SET password_reset_token_hash = ?, password_reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE user_id = ?',
                [$tokenHash, (int)$user['user_id']]
            );

            $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/membership_management/auth/forgot_password.php');
            $appPath = rtrim(dirname(dirname($scriptPath)), '/.');
            $baseUrl = trim((string)(getenv('MEMBERSHIP_BASE_URL') ?: ''));
            if ($baseUrl === '') {
                $baseUrl = 'http://localhost' . $appPath;
            }
            $parts = parse_url($baseUrl);
            if (filter_var($baseUrl, FILTER_VALIDATE_URL) === false || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
                error_log('Password reset email not sent: set a valid MEMBERSHIP_BASE_URL.');
            } elseif (!mail_sender_configured($mailFrom)) {
                error_log('Password reset email not sent: install PHPMailer and configure Gmail SMTP environment variables.');
            } else {
                $resetUrl = rtrim($baseUrl, '/') . '/auth/reset_password.php?token=' . rawurlencode($token);
                $subject = 'Membership portal password reset';
                $body = "A password reset was requested for this membership account.\r\n\r\n" .
                    "Use this link within one hour to choose a new password:\r\n$resetUrl\r\n\r\n" .
                    "If this request was not made by the account holder, ignore this email.";
                if (!send_portal_mail($user['email'], $subject, $body, $mailFrom)) {
                    error_log('Password reset email delivery failed for user ID ' . (int)$user['user_id'] . '. Check PHPMailer SMTP settings.');
                }
            }
        }
        $sent = true;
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
    <title>Forgot password | MemberConnect</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/forms.js?v=20261213-no-required-note" defer></script>
</head>
<body class="member-forgot-page">
<div class="login-wrapper">
    <section class="login-section">
        <div class="back-link"><a href="login.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a></div>
        <main class="login-content">
            <div class="login-heading">
                <h2>Reset password</h2>
                <p>Enter the email address linked to the account.</p>
            </div>
            <?php if ($sent): ?>
                <div class="alert alert-success" role="status">If an active account uses that email, reset instructions will be sent when outgoing mail is configured. Check the spam folder. If no email arrives, contact the system manager.</div>
            <?php endif; ?>
            <?php show_error($error); ?>
            <?php if (!$sent): ?>
                <form method="post" action="">
                    <?php csrf_input(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <div class="input-group custom-input">
                            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                            <input class="form-control" type="email" id="email" name="email" autocomplete="email" value="<?= h($email) ?>" required>
                        </div>
                    </div>
                    <button class="btn login-btn w-100" type="submit">Send reset link</button>
                </form>
                <p class="secure-note">Reset delivery requires PHPMailer and valid SMTP settings in the Apache environment.</p>
            <?php else: ?>
                <a class="btn login-btn w-100" href="login.php">Return to sign in</a>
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
            <div class="welcome-message">
                <span class="welcome-tag">ACCOUNT SECURITY</span>
                <h1>A secure way<br><span>back in.</span></h1>
                <p>Reset links expire after one hour and can be used once.</p>
            </div>
            <div class="welcome-bottom"><span>MEMBERSHIP</span><span class="bottom-dot"></span><span>DEVELOPMENT</span><span class="bottom-dot"></span><span>EXCELLENCE</span></div>
        </div>
    </section>
</div>
</body>
</html>
