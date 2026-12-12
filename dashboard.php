<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/reminders.php';
require_once __DIR__ . '/includes/workspace.php';

$account = require_account($conn, '', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$role = (int)$account['role_id'];
$userId = (int)$account['user_id'];
$isManager = $role === MANAGER;
$office = $isManager || $role === STAFF;
$rules = settings($conn);

$applicationUser = $office ? 0 : $userId;
$activity = $conn->execute_query(
    "SELECT a.application_id, a.request_type, a.m_status, a.submitted_date,
            c.name AS tier, CONCAT(u.f_name, ' ', u.l_name) AS applicant
     FROM membership_application a JOIN membership_category c ON c.category_id = a.m_category_id
     JOIN users u ON u.user_id = a.user_id
     WHERE (? = 0 OR a.user_id = ?) AND a.m_status <> 'Deleted'
     ORDER BY a.submitted_date DESC, a.application_id DESC LIMIT 5",
    [$applicationUser, $applicationUser]
)->fetch_all(MYSQLI_ASSOC);
$applicationPage = $office ? 'membership_application/review.php' : 'membership_application/application.php';

if ($office) {
    $stage = $isManager ? 'Checked' : 'Pending';
    $applications = $conn->execute_query('SELECT COUNT(*) FROM membership_application WHERE m_status = ?', [$stage])->fetch_row()[0];
    $payments = $conn->query("SELECT COUNT(*) FROM payments WHERE status IN ('Pending','On Hold')")->fetch_row()[0];
    $active = 0;
    $expiring = 0;
    foreach (current_memberships($conn) as $row) {
        $state = membership_status($row, $rules);
        $active += (int)in_array($state, ['Active', 'Expiring'], true);
        $expiring += (int)($state === 'Expiring' && !$row['has_renewal'] && $row['is_active'] && !$row['is_deleted']);
    }
    $queued = $conn->query(
        "SELECT COUNT(CASE WHEN delivery_status = 'Pending' THEN 1 END) AS pending,
                COUNT(CASE WHEN delivery_status = 'Failed' THEN 1 END) AS failed
         FROM email_archive WHERE message_body IS NOT NULL"
    )->fetch_assoc();
    $cards = [
        [$isManager ? 'Applications to decide' : 'Applications to check', $applications,
            $isManager ? 'Checked by staff' : 'Waiting for staff review', 'clipboard-check', 'gold'],
        ['Payments to verify', $payments, 'Pending or on hold', 'credit-card', 'blue'],
        ['Current memberships', $active, 'Within their membership period', 'patch-check', 'green'],
        ['Renewals coming up', $expiring, 'Due within ' . $rules['first_reminder'] . ' days without a scheduled renewal', 'calendar2-week', 'gold'],
    ];
} else {
    $terms = membership_terms($conn, member_record($conn, $userId));
    $term = $terms['current'];
    $application = open_application($conn, $userId);
    $status = membership_status($term, $rules);
    if ($status === 'Non-member') {
        $status = ($terms['pending'] || $application) ? 'Pending' : $status;
    }
    $latestApplication = $activity[0] ?? null;
    $latestPayment = $conn->execute_query(
        'SELECT p.status, p.amount FROM payments p
         JOIN membership_subscription s ON s.subscription_id = p.subscription_id
         JOIN members m ON m.member_id = s.member_id
         WHERE m.user_id = ?
         ORDER BY p.payemnt_date DESC, p.payment_id DESC LIMIT 1',
        [$userId]
    )->fetch_assoc();
    $cards = [
        ['Membership status', $status, $term ? $term['tier'] : 'Your current membership', 'patch-check', 'green'],
        ['Latest application', $latestApplication['m_status'] ?? 'None yet',
            $latestApplication ? $latestApplication['request_type'] . ' · ' . $latestApplication['tier'] : 'No applications submitted', 'file-earmark-text', 'gold'],
        ['Latest payment', $latestPayment['status'] ?? 'None yet',
            $latestPayment ? money($latestPayment['amount']) : 'No payments recorded', 'receipt', 'blue'],
    ];
}
workspace_start('Dashboard', $account, 'dashboard.php', '', showHeading: false);
?>
<section class="workspace-hero" aria-labelledby="dashboard-title">
    <div class="dashboard-hero-copy">
        <h1 id="dashboard-title">Welcome, <?= h($account['f_name']) ?>!</h1>
        <p><?= $office ? 'See what needs review and which memberships are coming up for renewal.' : 'Track your membership, applications and payments.' ?></p>
    </div>
    <svg class="dashboard-illustration" viewBox="0 0 420 210" fill="none" aria-hidden="true" focusable="false">
        <path d="M19 194H407" stroke="#E9D8B2" stroke-opacity=".65" stroke-width="2"/>
        <path d="M49 193V139H107V193M132 193V104H190V193M215 193V72H273V193M298 193V39H356V193" fill="#E9D8B2" fill-opacity=".12" stroke="#F3E4C2" stroke-opacity=".62" stroke-width="2"/>
        <path d="m38 120 78-35 76 9 77-47 83-19" stroke="#F3E4C2" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="m334 25 20 2-8 18" stroke="#F3E4C2" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="116" cy="85" r="5" fill="#F3E4C2"/><circle cx="192" cy="94" r="5" fill="#F3E4C2"/><circle cx="269" cy="47" r="5" fill="#F3E4C2"/>
        <path d="M78 166h20M161 132h20M244 108h20M327 83h20" stroke="#F3E4C2" stroke-opacity=".45" stroke-width="2" stroke-linecap="round"/>
    </svg>
    <div class="dashboard-hero-controls">
        <time class="workspace-hero-meta" datetime="<?= h(local_day()->format('Y-m-d')) ?>">
            <i class="bi bi-calendar3" aria-hidden="true"></i> <?= h(local_day()->format('D, j M Y')) ?>
        </time>
        <?php if ($office): ?>
            <form method="post" action="email__templates/reminders.php">
                <?php csrf_input(); ?>
                <button class="btn btn-gold" name="batch_action" value="run" type="submit">
                    <i class="bi bi-play-fill" aria-hidden="true"></i> Run batch now
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>

<dl class="dashboard-metrics<?= $office ? '' : ' dashboard-metrics-personal' ?>">
    <?php foreach ($cards as [$label, $value, $note, $icon, $tone]): ?>
        <div class="dashboard-metric">
            <dt>
                <span class="workspace-icon<?= $tone === 'green' ? '' : ' workspace-icon-' . h($tone) ?>"><i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i></span>
                <span><?= h($label) ?></span>
            </dt>
            <dd><strong class="dashboard-metric-value"><?= h($value) ?></strong><span class="dashboard-metric-note"><?= h($note) ?></span></dd>
        </div>
    <?php endforeach; ?>
</dl>

<div class="dashboard-columns">
    <section class="workspace-panel" aria-labelledby="recent-applications">
        <div class="workspace-panel-heading">
            <h2 id="recent-applications">Recent applications</h2>
            <a class="btn btn-sm btn-outline-success" href="<?= h($applicationPage) ?>">View applications</a>
        </div>
        <?php if ($activity): ?>
            <ul class="dashboard-activity">
                <?php foreach ($activity as $row): ?>
                    <li><a href="<?= h($applicationPage . '?id=' . $row['application_id']) ?>">
                        <span class="workspace-icon"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                        <span class="dashboard-activity-main">
                            <span class="dashboard-activity-title"><?= h($office ? $row['applicant'] : $row['tier']) ?></span>
                            <span class="dashboard-activity-meta">
                                #<?= h($row['application_id']) ?> · <?= $office ? h($row['tier']) . ' · ' : '' ?><?= h($row['request_type']) ?> · <?= h(date_label($row['submitted_date'])) ?>
                            </span>
                        </span>
                        <?php state_badge($row['m_status']); ?>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="workspace-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                <p><?= $office ? 'No applications have been submitted yet.' : 'Your submitted applications and their status will appear here.' ?></p>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($office): ?>
        <section class="workspace-panel dashboard-batch" aria-labelledby="reminder-batch">
            <div class="workspace-panel-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="workspace-icon workspace-icon-gold"><i class="bi bi-bell" aria-hidden="true"></i></span>
                    <h2 id="reminder-batch">Reminder batch</h2>
                </div>
            </div>
            <dl class="workspace-details">
                <div><dt>Queued emails</dt><dd><?= h($queued['pending']) ?></dd></div>
                <div><dt>Failed emails</dt><dd><?= h($queued['failed']) ?></dd></div>
            </dl>
            <?php if (!mail_sender_configured($mailFrom)): ?>
                <p class="small text-secondary mt-3 mb-0">Email sending needs a configured sender. You can still queue due reminders.</p>
            <?php endif; ?>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <a class="btn btn-sm btn-outline-success" href="email__templates/reminders.php">View email activity</a>
            </div>
        </section>
    <?php else: ?>
        <section class="workspace-panel" aria-labelledby="membership-period">
            <div class="workspace-panel-heading"><h2 id="membership-period">Membership period</h2></div>
            <?php if ($term): ?>
                <dl class="workspace-details">
                    <div><dt>Start date</dt><dd><?= h(date_label($term['start_date'])) ?></dd></div>
                    <div><dt>Expiry date</dt><dd><?= h(date_label($term['end_date'])) ?></dd></div>
                </dl>
                <a class="btn btn-sm btn-outline-success mt-3" href="memberships/membership_view.php">View membership</a>
            <?php elseif ($application || $terms['pending']): ?>
                <p class="text-secondary">Your membership period will appear after your application and payment are verified.</p>
                <a class="btn btn-sm btn-outline-success" href="memberships/membership_view.php">View request status</a>
            <?php else: ?>
                <p class="text-secondary">Browse fees and eligibility before choosing a tier.</p>
                <a class="btn btn-sm btn-outline-success" href="membership_tier/category_list.php">Compare membership tiers</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<?php workspace_end(); ?>
