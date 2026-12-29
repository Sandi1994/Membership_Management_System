<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/membership.php';
require_once __DIR__ . '/includes/email_service.php';

header('Content-Type: text/plain');

echo "Email configuration check\n\n";

echo "Sender address: "
    . (filter_var($mailFrom, FILTER_VALIDATE_EMAIL) ? "OK" : "MISSING / INVALID") . "\n";

echo "SMTP username: "
    . (filter_var(getenv('MEMBERSHIP_SMTP_USERNAME') ?: '', FILTER_VALIDATE_EMAIL) ? "OK" : "MISSING / INVALID") . "\n";

echo "SMTP password: "
    . ((getenv('MEMBERSHIP_SMTP_PASSWORD') ?: '') !== '' ? "OK" : "MISSING") . "\n";

echo "SMTP host: "
    . ((getenv('MEMBERSHIP_SMTP_HOST') ?: 'smtp.gmail.com') !== '' ? "OK" : "MISSING") . "\n";

echo "PHPMailer: "
    . (class_exists(\PHPMailer\PHPMailer\PHPMailer::class) ? "LOADED" : "NOT LOADED") . "\n";

echo "\nOverall configuration: "
    . (mail_sender_configured($mailFrom) ? "READY" : "NOT READY") . "\n";