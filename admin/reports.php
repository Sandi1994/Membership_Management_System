<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/reporting.php';
require_once __DIR__ . '/../includes/workspace.php';

$directoryOnly = $directoryOnly ?? false;
$account = require_account($conn, '../', [MANAGER, STAFF]);
$tier = whole_number(field($_GET, 'tier'), 1, PHP_INT_MAX) ?? 0;
$state = field($_GET, 'status');
$states = ['Active', 'Expiring', 'Grace', 'Lapsed', 'Cancelled'];
$search = mb_substr(field($_GET, 'q'), 0, 100);
$from = field($_GET, 'from') ?: local_day()->modify('first day of January')->format('Y-m-d');
$to = field($_GET, 'to') ?: local_day()->format('Y-m-d');
$error = !valid_day($from) || !valid_day($to) || $from > $to ? 'Choose a valid collection date range.' : '';

$members = current_memberships($conn, $tier, $search);
$rules = settings($conn);
$counts = array_fill_keys($states, 0);
$visible = [];
foreach ($members as $member) {
    $member['status'] = membership_status($member, $rules);
    if (isset($counts[$member['status']])) {
        $counts[$member['status']]++;
    }
    if ($state === '' || $member['status'] === $state) {
        $visible[] = $member;
    }
}
if (field($_GET, 'export') === 'csv') {
    export_membership_csv($visible);
}
$collection = ($error || $directoryOnly) ? [] : $conn->execute_query(
    "SELECT DATE_FORMAT(p.verified_at, '%Y-%m') AS month, COUNT(*) AS payments, SUM(p.amount) AS amount
     FROM payments p JOIN membership_subscription s ON s.subscription_id = p.subscription_id
     WHERE p.status = 'Success' AND p.verified_at >= ? AND p.verified_at < DATE_ADD(?, INTERVAL 1 DAY)
       AND (? = 0 OR s.category_id = ?)
     GROUP BY DATE_FORMAT(p.verified_at, '%Y-%m') ORDER BY month DESC",
    [$from, $to, $tier, $tier]
)->fetch_all(MYSQLI_ASSOC);
$tiers = $conn->query('SELECT category_id, name FROM membership_category ORDER BY tier_rank, name')->fetch_all(MYSQLI_ASSOC);
$page = whole_number(field($_GET, 'page'), 1, 100000) ?? 1;
$filters = ['tier' => $tier, 'status' => $state, 'q' => $search, 'from' => $from, 'to' => $to];
workspace_start($directoryOnly ? 'Member directory' : 'Membership reports', $account,
    $directoryOnly ? 'memberships/membership_list.php' : 'admin/reports.php');
show_error($error);
?>
<section class="workspace-panel">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Name or membership number</label>
            <input class="form-control" name="q" id="q" maxlength="100" value="<?= h($search) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="tier">Membership tier</label>
            <select class="form-select" name="tier" id="tier">
                <option value="">All tiers</option>
                <?php foreach ($tiers as $row): ?>
                    <option value="<?= h($row['category_id']) ?>" <?= (int)$row['category_id'] === $tier ? 'selected' : '' ?>><?= h($row['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Membership status</label>
            <select class="form-select" name="status" id="status">
                <option value="">All statuses</option>
                <?php foreach ($states as $value): ?><option <?= $value === $state ? 'selected' : '' ?>><?= h($value) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php if (!$directoryOnly): ?>
        <div class="col-sm">
            <label class="form-label" for="from">Collections from</label>
            <input class="form-control" type="date" name="from" id="from" value="<?= h($from) ?>">
        </div>
        <div class="col-sm">
            <label class="form-label" for="to">Collections through</label>
            <input class="form-control" type="date" name="to" id="to" value="<?= h($to) ?>">
        </div>
        <?php endif; ?>
        <div class="col-sm-auto d-flex gap-2">
            <button class="btn btn-success" type="submit">Apply filters</button>
            <a class="btn btn-outline-secondary" href="<?= $directoryOnly ? '../memberships/membership_list.php' : 'reports.php' ?>">Clear</a>
        </div>
    </form>
</section>
<section class="workspace-panel">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="mb-0">Member directory</h2>
        <a href="?<?= h(http_build_query($filters + ['export' => 'csv'])) ?>" class="btn btn-outline-success btn-sm">Download CSV</a>
    </div>
    <div class="row row-cols-2 row-cols-md-5 gy-2 mb-3">
    <?php foreach ($counts as $label => $count): ?>
        <div class="col"><div class="small text-secondary"><?= h($label) ?></div><div class="summary-value"><?= h($count) ?></div></div>
    <?php endforeach; ?>
    </div>
    <?php if (!$visible): ?><p class="text-secondary mb-0">No members match your filters.</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>No.</th><th>Name</th><th>Tier</th><th>Valid through</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($visible, ($page - 1) * 50, 50) as $row): ?>
                <tr>
                    <td><?= h($row['membership_no']) ?></td>
                    <td>
                        <?php if (!$row['is_deleted'] || (int)$account['role_id'] === MANAGER): ?>
                            <a href="../memberships/membership_admin_view.php?user_id=<?= h($row['user_id']) ?>"><?= h($row['f_name'] . ' ' . $row['l_name']) ?></a>
                        <?php else: ?><?= h($row['f_name'] . ' ' . $row['l_name']) ?><?php endif; ?>
                    </td>
                    <td><?= h($row['tier']) ?></td><td><?= h(date_label($row['end_date'])) ?></td>
                    <td><?php state_badge($row['status']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <nav class="d-flex gap-2 mt-3" aria-label="Member report pages">
        <?php if ($page > 1): ?><a href="?<?= h(http_build_query($filters + ['page' => $page - 1])) ?>" class="btn btn-sm btn-outline-success">Previous page</a><?php endif; ?>
        <?php if (count($visible) > $page * 50): ?><a href="?<?= h(http_build_query($filters + ['page' => $page + 1])) ?>" class="btn btn-sm btn-outline-success">Next page</a><?php endif; ?>
    </nav>
</section>
<?php if (!$directoryOnly): ?>
<section class="workspace-panel">
    <h2>Monthly verified collections</h2>
    <p class="text-secondary">Collections use the selected tier and the payment verification date range.</p>
    <?php if (!$collection): ?><p class="mb-0 text-secondary">No collections in this range.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Month</th><th>Verified payments</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($collection as $month): ?>
                    <tr><td><?= h($month['month']) ?></td><td><?= h($month['payments']) ?></td><td><?= h(money($month['amount'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php workspace_end(); ?>

