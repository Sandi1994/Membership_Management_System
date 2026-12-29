<?php

use PHPMailer\PHPMailer\PHPMailer;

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

/** Check that PHPMailer and the existing SMTP settings are available. */
function mail_sender_configured(string $from): bool
{
    return class_exists(PHPMailer::class)
        && filter_var($from, FILTER_VALIDATE_EMAIL) !== false
        && filter_var(getenv('MEMBERSHIP_SMTP_USERNAME') ?: '', FILTER_VALIDATE_EMAIL) !== false
        && (getenv('MEMBERSHIP_SMTP_PASSWORD') ?: '') !== ''
        && (getenv('MEMBERSHIP_SMTP_HOST') ?: 'smtp.gmail.com') !== '';
}

/** Escape text before placing it in the HTML email layout. */
function portal_email_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build the shared MemberConnect HTML email layout from a plain-text message. */
function portal_email_html(string $subject, string $body, string $recipientName = ''): string
{
    $safeSubject = portal_email_escape($subject);
    $safeName = portal_email_escape($recipientName);
    $safeBody = nl2br(portal_email_escape(trim($body)), false);
    $greeting = $safeName !== '' ? '<p style="margin:0 0 18px;color:#31443d;font-size:15px;line-height:1.7">Hello ' . $safeName . ',</p>' : '';

    return '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>'
        . $safeSubject . '</title></head><body style="margin:0;padding:24px 10px;background-color:#f3f7f3;font-family:Arial,Helvetica,sans-serif;color:#263a32">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e1eae3;border-radius:14px;overflow:hidden">'
        . '<tr><td style="padding:26px 32px;background:#176b5b;background-image:linear-gradient(120deg,#104b42,#176b5b);color:#ffffff">'
        . '<div style="font-size:25px;font-weight:700;letter-spacing:.2px">MemberConnect</div>'
        . '<div style="margin-top:5px;color:#e2f0e9;font-size:12px;letter-spacing:.5px">MEMBERSHIP &amp; SUBSCRIPTION MANAGEMENT</div>'
        . '</td></tr><tr><td style="padding:30px 32px 26px">'
        . '<h1 style="margin:0 0 20px;color:#176b5b;font-size:22px;line-height:1.35">' . $safeSubject . '</h1>'
        . $greeting
        . '<div style="color:#40534b;font-size:15px;line-height:1.8">' . $safeBody . '</div>'
        . '<div style="height:1px;background:#e8eee9;margin:26px 0 18px"></div>'
        . '<p style="margin:0;color:#176b5b;font-size:14px;font-weight:700">MemberConnect Membership Team</p>'
        . '<p style="margin:5px 0 0;color:#718078;font-size:12px;line-height:1.6">This is an automated notification from MemberConnect. Please do not reply to this email.</p>'
        . '</td></tr><tr><td style="padding:14px 32px;background:#f7faf7;color:#87938c;font-size:11px;text-align:center">&copy; ' . date('Y') . ' MemberConnect</td></tr>'
        . '</table></body></html>';
}

/** Send a branded HTML email with a plain-text alternative using existing SMTP settings. */
function send_portal_mail(
    string $to,
    string $subject,
    string $body,
    string $from,
    ?string $htmlBody = null,
    string $recipientName = ''
): bool {
    if (!mail_sender_configured($from)) {
        error_log('Portal email not sent: install PHPMailer and configure SMTP username, password, and sender.');
        return false;
    }

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('Portal email not sent: recipient email address is invalid.');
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
        $mailer->setFrom($from, 'MemberConnect');
        $mailer->addAddress($to, $recipientName);
        $mailer->Subject = $subject;
        $mailer->isHTML(true);
        $mailer->Body = $htmlBody ?? portal_email_html($subject, $body, $recipientName);
        $mailer->AltBody = trim($body);
        $mailer->send();
        return true;
    } catch (Throwable $failure) {
        error_log('Portal email delivery failed: ' . $failure->getMessage());
        return false;
    }
}
