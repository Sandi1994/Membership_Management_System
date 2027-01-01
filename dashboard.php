<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/email_service.php';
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
$dashboardEyebrow = $office ? ($isManager ? 'MANAGEMENT OVERVIEW' : 'MEMBERSHIP OPERATIONS') : 'YOUR MEMBERSHIP SPACE';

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
    $quickActions = [
        ['Review applications', 'Open the review queue', 'clipboard-check', 'membership_application/review.php'],
        ['Verify payments', 'Check payment evidence', 'credit-card', 'payments/payment_view.php'],
        ['View reports', 'See membership and payment totals', 'bar-chart-line', 'admin/reports.php'],
        [$isManager ? 'Manage membership tiers' : 'Browse membership tiers', 'Review fees and eligibility', 'award', 'membership_tier/category_view.php'],
    ];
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
    $statusLabel = [
        'Expiring' => 'Requires Renewal',
        'Grace' => 'Grace Period',
        'Lapsed' => 'Membership Lapsed',
    ][$status] ?? $status;
    $statusTone = [
        'Active' => 'green',
        'Expiring' => 'warning',
        'Grace' => 'gold',
        'Lapsed' => 'danger',
        'Pending' => 'blue',
    ][$status] ?? 'green';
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
        ['Membership status', $statusLabel, $term ? $term['tier'] : 'Your current membership', 'patch-check', $statusTone],
        ['Latest application', $latestApplication['m_status'] ?? 'None yet',
            $latestApplication ? $latestApplication['request_type'] . ' · ' . $latestApplication['tier'] : 'No applications submitted', 'file-earmark-text', 'gold'],
        ['Latest payment', $latestPayment['status'] ?? 'None yet',
            $latestPayment ? money($latestPayment['amount']) : 'No payments recorded', 'receipt', 'blue'],
    ];
    $quickActions = [
        ['My applications', 'Apply or follow a request', 'file-earmark-text', 'membership_application/application.php'],
        ['My membership', 'View membership status and dates', 'person-vcard', 'memberships/membership_view.php'],
        ['Browse membership tiers', 'Compare fees and eligibility', 'award', 'membership_tier/category_view.php'],
        ['My payments', 'Review payment history and receipts', 'receipt', 'payments/payment_view.php'],
    ];
}
workspace_start('Dashboard', $account, 'dashboard.php', '', showHeading: false);
?>
<section class="workspace-hero dashboard-welcome" aria-labelledby="dashboard-title">
    <div class="dashboard-hero-copy">
        <p class="dashboard-eyebrow"><span aria-hidden="true"></span><?= h($dashboardEyebrow) ?></p>
        <h1 id="dashboard-title">Welcome, <?= h($account['f_name']) ?>!</h1>
        <p><?= $office ? 'See what needs review and which memberships are coming up for renewal.' : 'Track your membership, applications and payments.' ?></p>
    </div>
    <svg class="dashboard-illustration" viewBox="0 0 360 220" fill="none" aria-hidden="true" focusable="false">
        <rect x="65" y="43" width="242" height="158" rx="20" fill="#0B5E55" fill-opacity=".44" stroke="#F8E9A1" stroke-opacity=".35" stroke-width="2" transform="rotate(7 65 43)"/>
        <rect x="37" y="27" width="242" height="158" rx="20" fill="#F9F6E8" fill-opacity=".94" stroke="#F8E9A1" stroke-width="2"/>
        <path d="M57 27h202a20 20 0 0 1 20 20v14H37V47a20 20 0 0 1 20-20Z" fill="#F8E9A1"/>
        <text x="147" y="47" fill="#1F463B" font-size="10" font-weight="800" letter-spacing="1.5">MEMBERCONNECT</text>
        <circle cx="94" cy="112" r="33" fill="#D8E9D7"/>
        <circle cx="94" cy="102" r="11" fill="#1F6B58"/>
        <path d="M72 135c3-14 11-21 22-21s19 7 22 21" fill="#1F6B58"/>
        <path d="M143 99h91M143 116h73M143 134h50" stroke="#437765" stroke-width="6" stroke-linecap="round"/>
        <rect x="59" y="158" width="77" height="12" rx="6" fill="#E9D8B2"/>
        <circle cx="269" cy="155" r="37" fill="#087F78" stroke="#F8E9A1" stroke-width="5"/>
        <path d="m269 131 7 8 11-1 2 11 8 7-7 9 1 11-11 2-7 8-8-7-11 1-2-11-8-7 7-9-1-11 11-2 8-8Z" fill="#F8E9A1"/>
        <path d="m259 155 7 7 14-15" stroke="#1F6B58" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M56 43h44" stroke="#1F6B58" stroke-width="5" stroke-linecap="round"/>
        <circle cx="112" cy="43" r="4" fill="#1F6B58"/><circle cx="126" cy="43" r="4" fill="#1F6B58"/>
        <circle cx="53" cy="193" r="13" fill="#087F78" stroke="#F8E9A1" stroke-width="2"/>
        <path d="m47 193 4 4 8-9" stroke="#F8E9A1" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M309 76h18M318 67v18M25 94h12M31 88v12" stroke="#F8E9A1" stroke-opacity=".8" stroke-width="2" stroke-linecap="round"/>
    </svg>
    <div class="dashboard-hero-controls">
        <time class="workspace-hero-meta" datetime="<?= h(local_day()->format('Y-m-d')) ?>">
            <i class="bi bi-calendar3" aria-hidden="true"></i> <?= h(local_day()->format('D, j M Y')) ?>
        </time>
        <?php if ($office): ?>
            <form method="post" action="email__templates/reminder_management.php">
                <?php csrf_input(); ?>
                <button class="btn btn-gold" name="batch_action" value="run" type="submit">
                    <i class="bi bi-play-fill" aria-hidden="true"></i> Run batch now
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>

<dl class="dashboard-metrics<?= $office ? '' : ' dashboard-metrics-personal' ?>">
    <?php foreach ($cards as $index => [$label, $value, $note, $icon, $tone]): ?>
        <div class="dashboard-metric dashboard-metric-<?= h($tone) ?>">
            <dt>
                <span class="workspace-icon<?= $tone === 'green' ? '' : ' workspace-icon-' . h($tone) ?>"><i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i></span>
                <span class="dashboard-metric-label"><?= h($label) ?></span>
                <span class="dashboard-metric-index" aria-hidden="true"><?= h(str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
            </dt>
            <dd><strong class="dashboard-metric-value"><?= h($value) ?></strong><span class="dashboard-metric-note"><?= h($note) ?></span></dd>
        </div>
    <?php endforeach; ?>
</dl>

<section class="dashboard-actions" aria-labelledby="dashboard-actions-title">
    <div class="dashboard-section-heading">
        <div><span class="dashboard-section-kicker">GET STARTED</span><h2 id="dashboard-actions-title">Quick actions</h2></div>
        <p>Common tasks, ready when needed.</p>
    </div>
    <nav class="dashboard-shortcuts" aria-label="Dashboard quick actions">
        <?php foreach ($quickActions as [$label, $description, $icon, $href]): ?>
            <a class="dashboard-shortcut" href="<?= h($href) ?>">
                <span class="dashboard-shortcut-icon"><i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i></span>
                <span class="dashboard-shortcut-copy"><strong><?= h($label) ?></strong><small><?= h($description) ?></small></span>
                <i class="bi bi-arrow-up-right dashboard-shortcut-arrow" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
    </nav>
</section>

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
                            <span class="dashboard-application-reference">REF: <?= h(application_reference((int)$row['application_id'])) ?></span>
                            <span class="dashboard-activity-meta">
                                <?= $office ? h($row['tier']) . ' · ' : '' ?><?= h($row['request_type']) ?> · Submitted <?= h(date_label($row['submitted_date'])) ?>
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
                <a class="btn btn-sm btn-outline-success" href="email__templates/reminder_management.php">View email activity</a>
            </div>
        </section>
    <?php else: ?>
        <section class="workspace-panel" aria-labelledby="membership-period">
            <div class="workspace-panel-heading"><h2 id="membership-period">Membership period</h2></div>
            <?php if ($term): ?>
                <div class="dashboard-period-art" aria-hidden="true"><i class="bi bi-calendar2-check"></i><span><i class="bi bi-check-lg"></i></span></div>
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
                <a class="btn btn-sm btn-outline-success" href="membership_tier/category_view.php">Compare membership tiers</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<?php workspace_end(); ?>
