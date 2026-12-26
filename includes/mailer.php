<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

if (!class_exists(PHPMailer::class)) {
    $manualSources = [
        __DIR__ . '/PHPMailer-master/src',
        __DIR__ . '/PHPMailer/src',
        dirname(__DIR__) . '/lib/PHPMailer/src',
    ];
    foreach ($manualSources as $source) {
        if (is_file($source . '/PHPMailer.php') && is_file($source . '/SMTP.php') && is_file($source . '/Exception.php')) {
            require_once $source . '/Exception.php';
            require_once $source . '/SMTP.php';
            require_once $source . '/PHPMailer.php';
            break;
        }
    }
}

function mail_sender_configured(string $from): bool
{
    return class_exists(PHPMailer::class)
        && filter_var($from, FILTER_VALIDATE_EMAIL) !== false
        && filter_var(getenv('MEMBERSHIP_SMTP_USERNAME') ?: '', FILTER_VALIDATE_EMAIL) !== false
        && (getenv('MEMBERSHIP_SMTP_PASSWORD') ?: '') !== ''
        && (getenv('MEMBERSHIP_SMTP_HOST') ?: 'smtp.gmail.com') !== '';
}

function send_portal_mail(string $to, string $subject, string $body, string $from): bool
{
    if (!mail_sender_configured($from)) {
        error_log('Portal email not sent: install PHPMailer and configure SMTP username, password, and sender.');
        return false;
    }

    try {
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = getenv('MEMBERSHIP_SMTP_HOST') ?: 'smtp.gmail.com';
        $mailer->SMTPAuth = true;
        $mailer->Username = getenv('MEMBERSHIP_SMTP_USERNAME') ?: '';
        $mailer->Password = getenv('MEMBERSHIP_SMTP_PASSWORD') ?: '';
        $mailer->Timeout = 20;

        $encryption = strtolower(getenv('MEMBERSHIP_SMTP_ENCRYPTION') ?: 'tls');
        if ($encryption === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mailer->Port = (int)(getenv('MEMBERSHIP_SMTP_PORT') ?: 465);
        } else {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Port = (int)(getenv('MEMBERSHIP_SMTP_PORT') ?: 587);
        }

        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom($from, 'Membership Management System');
        $mailer->addAddress($to);
        $mailer->Subject = $subject;
        $mailer->Body = $body;
        $mailer->isHTML(false);
        $mailer->send();
        return true;
    } catch (Throwable $failure) {
        error_log('Portal email delivery failed: ' . $failure->getMessage());
        return false;
    }
}
