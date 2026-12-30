<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/email_service.php';

try {
    $grace = queue_grace_notifications($conn);
    echo "Grace-period notifications queued: $grace", PHP_EOL;

    $lapsed = process_lapsed_memberships($conn);
    echo "Memberships moved to Lapsed after grace period: $lapsed", PHP_EOL;

    $lapsedEmails = queue_lapsed_notifications($conn);
    echo "Lapsed notifications queued: $lapsedEmails", PHP_EOL;

    $due = queue_reminders($conn);
    echo "New renewal reminders queued: $due", PHP_EOL;
    if ($mailFrom === '') {
        echo 'Email is queued. Configure MEMBERSHIP_MAIL_FROM, MEMBERSHIP_SMTP_USERNAME and MEMBERSHIP_SMTP_PASSWORD for SMTP delivery.', PHP_EOL;
        exit;
    }
    $counts = dispatch_mail($conn, $mailFrom);
    echo "Accepted for delivery: {$counts['sent']}. Failed: {$counts['failed']}. Skipped: {$counts['skipped']}.", PHP_EOL;
    exit($counts['failed'] > 0 ? 1 : 0);
} catch (Throwable $failure) {
    fwrite(STDERR, 'Reminder job failed. ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}

