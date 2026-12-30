<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/reminders.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [MANAGER, STAFF]);
$mailConfigured = mail_sender_configured($mailFrom);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = $_POST['batch_action'] ?? 'queue';
        if (!in_array($action, ['run', 'queue'], true)) {
            throw new DomainException('Choose a reminder batch action.');
        }
        $lapsed = process_lapsed_memberships($conn);
        $added = queue_reminders($conn);
        $message = "Memberships moved to Lapsed: $lapsed. New reminders queued today: $added.";
        $tone = 'success';
        $event = 'Renewal reminders queued';
        if ($action === 'run') {
            $event = 'Reminder batch run';
            if (!$mailConfigured) {
                $message .= ' Email sending needs a valid configured sender. Messages are kept in the queue.';
                $tone = 'info';
            } else {
                try {
                    $counts = dispatch_mail($conn, $mailFrom);
                    $message .= " Accepted for delivery: {$counts['sent']}. Failed: {$counts['failed']}. Skipped: {$counts['skipped']}.";
                    $tone = $counts['failed'] ? 'warning' : 'success';
                } catch (DomainException $failure) {
                    $message .= ' ' . $failure->getMessage();
                    $tone = 'warning';
                } catch (Throwable $failure) {
                    error_log('Membership reminder delivery: ' . $failure->getMessage());
                    $message .= ' Delivery stopped early. Check recent email activity for the recorded statuses.';
                    $tone = 'warning';
                }
            }
        }
        $actor = (int)$account['user_id'];
        try {
            audit($conn, $actor, $actor, $event, 'membership_settings', 1, null, $message);
        } catch (mysqli_sql_exception $failure) {
            error_log('Membership reminder audit: ' . $failure->getMessage());
        }
        $_SESSION['reminder_batch_result'] = ['message' => $message, 'tone' => $tone];
        header('Location: reminders.php', true, 303);
        exit;
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

$result = $_SESSION['reminder_batch_result'] ?? null;
unset($_SESSION['reminder_batch_result']);
$rules = settings($conn);
$expiring = array_values(array_filter(reminder_candidates($conn), static function (array $member) use ($rules): bool {
    return (int)$member['days_remaining'] <= (int)$rules['first_reminder'];
}));
usort($expiring, static fn(array $a, array $b): int => $a['days_remaining'] <=> $b['days_remaining']);
$archive = $conn->query(
    "SELECT user_no, subject_line, queued_at, sent_at, delivery_status
     FROM email_archive a JOIN users u ON u.user_id = a.user_id
     WHERE a.subject_line IS NOT NULL ORDER BY a.email_id DESC LIMIT 50"
)->fetch_all(MYSQLI_ASSOC);
workspace_start('Renewal reminders', $account, 'email__templates/reminders.php',
    description: 'Run the reminder batch, check upcoming expiries and review email delivery.');
show_error($error);
?>
<?php if ($result): ?>
    <div class="alert alert-<?= h($result['tone']) ?>" role="status"><?= h($result['message']) ?></div>
<?php endif; ?>

<section class="workspace-panel">
    <div class="workspace-panel-heading">
        <div class="d-flex gap-3 align-items-center">
            <span class="workspace-icon workspace-icon-gold"><i class="bi bi-bell" aria-hidden="true"></i></span>
            <div>
                <h2>Reminder batch</h2>
                <p>Reminders are due <?= h($rules['first_reminder']) ?>, <?= h($rules['second_reminder']) ?>
                    and <?= h($rules['last_reminder']) ?> days before expiry.</p>
            </div>
        </div>
        <?php if ((int)$account['role_id'] === MANAGER): ?>
            <a class="btn btn-sm btn-outline-success" href="template_list.php">Manage email templates</a>
        <?php endif; ?>
    </div>
    <p class="text-secondary"><?= $mailConfigured
        ? 'Run the batch to queue due reminders and process up to 250 queued or failed emails, including application and payment notices.'
        : 'The batch queues due reminders. Sending requires a valid MEMBERSHIP_MAIL_FROM and PHP mail delivery.' ?></p>
    <form method="post" class="d-flex flex-wrap gap-2">
        <?php csrf_input(); ?>
        <button class="btn btn-success" name="batch_action" value="run" type="submit">
            <i class="bi bi-play-fill" aria-hidden="true"></i> Run batch now
        </button>
        <?php if ($mailConfigured): ?>
            <button class="btn btn-outline-success" name="batch_action" value="queue" type="submit">Queue only</button>
        <?php endif; ?>
    </form>
</section>

<section class="workspace-panel">
    <div class="workspace-panel-heading"><h2>Upcoming expiries</h2></div>
    <?php if (!$expiring): ?>
        <div class="workspace-empty">
            <i class="bi bi-calendar2-week" aria-hidden="true"></i>
            <p>No memberships need renewal in this window.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Member</th><th>Tier</th><th>Expiry</th><th>Days remaining</th></tr></thead>
                <tbody>
                <?php foreach ($expiring as $row): ?>
                    <tr><td><?= h($row['f_name'] . ' ' . $row['l_name']) ?> · <?= h($row['membership_no']) ?></td>
                        <td><?= h($row['tier']) ?></td><td><?= h(date_label($row['end_date'])) ?></td><td><?= h($row['days_remaining']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="workspace-panel">
    <div class="workspace-panel-heading"><h2>Recent email activity</h2></div>
    <?php if (!$archive): ?>
        <div class="workspace-empty"><i class="bi bi-inbox" aria-hidden="true"></i><p>No email activity yet.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>User no.</th><th>Subject</th><th>Queued</th><th>Sent</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($archive as $row): ?>
                    <tr><td><?= h($row['user_no']) ?></td><td><?= h($row['subject_line']) ?></td><td><?= h($row['queued_at']) ?></td>
                        <td><?= h($row['sent_at'] ?? '—') ?></td><td><?php state_badge($row['delivery_status']); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
