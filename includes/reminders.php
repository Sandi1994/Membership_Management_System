<?php

require_once __DIR__ . '/reporting.php';
require_once __DIR__ . '/mailer.php';

function reminder_candidates(mysqli $conn): array
{
    return array_values(array_filter(current_memberships($conn), static function (array $member): bool {
        return $member['is_active'] && !$member['is_deleted'] && !$member['has_renewal'] &&
            $member['s_status'] === 'Active' && $member['days_remaining'] !== null && (int)$member['days_remaining'] >= 0;
    }));
}

function queue_reminders(mysqli $conn): int
{
    $rules = settings($conn);
    $days = array_map('intval', [$rules['first_reminder'], $rules['second_reminder'], $rules['last_reminder']]);
    $added = 0;
    foreach (reminder_candidates($conn) as $member) {
        $remaining = (int)$member['days_remaining'];
        if (!in_array($remaining, $days, true)) {
            continue;
        }
        $id = (int)$member['subscription_id'];
        $expires = date_label($member['end_date']);
        $added += (int)notify_member($conn, $member, "reminder:$id:$remaining", 'Membership renewal reminder',
            "Your {$member['tier']} membership expires on $expires. Sign in to renew.", $id, null, $remaining, 'Renewal Reminder');
    }
    return $added;
}

function dispatch_mail(mysqli $conn, string $from): array
{
    if (!mail_sender_configured($from)) {
        throw new DomainException('Set a valid MEMBERSHIP_MAIL_FROM to send messages.');
    }
    $locked = (int)$conn->query("SELECT GET_LOCK(CONCAT('membership_mail:', DATABASE()), 0)")->fetch_row()[0];
    if (!$locked) {
        throw new DomainException('The email job is already running.');
    }
    $counts = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
    try {
        $rules = settings($conn);
        $days = array_map('intval', [$rules['first_reminder'], $rules['second_reminder'], $rules['last_reminder']]);
        $validReminders = [];
        foreach (reminder_candidates($conn) as $member) {
            if (in_array((int)$member['days_remaining'], $days, true)) {
                $validReminders[$member['subscription_id']] = (int)$member['days_remaining'];
            }
        }
        $batch = $conn->query(
            "SELECT a.email_id, a.subscription_id, a.reminder_days, a.subject_line, a.message_body,
                    a.original_user_name, u.is_active, u.is_deleted, u.email
             FROM email_archive a JOIN users u ON u.user_id = a.user_id
             WHERE a.delivery_status IN ('Pending','Failed') AND a.message_body IS NOT NULL
             ORDER BY a.email_id LIMIT 250"
        );
        while ($message = $batch->fetch_assoc()) {
            $skip = !$message['is_active'] || $message['is_deleted'] || !filter_var($message['email'], FILTER_VALIDATE_EMAIL)
                || ($message['reminder_days'] !== null && ($validReminders[$message['subscription_id']] ?? -1) !== (int)$message['reminder_days']);
            if ($skip) {
                $state = 'Skipped';
            } else {
                $sent = send_portal_mail(
                    $message['email'],
                    $message['subject_line'],
                    $message['message_body'],
                    $from,
                    null,
                    (string)($message['original_user_name'] ?? '')
                );
                $state = $sent ? 'Sent' : 'Failed';
            }
            $counts[strtolower($state)]++;
            $conn->execute_query(
                "UPDATE email_archive SET delivery_status = ?, recipeint_email = ?,
                     sent_at = IF(? = 'Sent', NOW(), NULL) WHERE email_id = ?",
                [$state, $message['email'], $state, $message['email_id']]
            );
        }
    } finally {
        $conn->query("DO RELEASE_LOCK(CONCAT('membership_mail:', DATABASE()))");
    }
    return $counts;
}

