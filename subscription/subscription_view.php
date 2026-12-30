<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$office = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$owner = $office ? (whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX) ?? 0) : (int)$account['user_id'];
$search = mb_substr(field($_GET, 'q'), 0, 100);
$like = '%' . $search . '%';
$rows = $conn->execute_query(
    "SELECT s.*, c.name AS tier, CONCAT(u.f_name, ' ', u.l_name) AS member_name, m.membership_no
     FROM membership_subscription s JOIN members m ON m.member_id = s.member_id
     JOIN users u ON u.user_id = m.user_id JOIN membership_category c ON c.category_id = s.category_id
     WHERE (? = 0 OR m.user_id = ?) AND (CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR CAST(m.membership_no AS CHAR) LIKE ?
           OR c.name LIKE ? OR s.s_type LIKE ?)
     ORDER BY s.subscription_id DESC LIMIT 100",
    [$owner, $owner, $like, $like, $like, $like]
)->fetch_all(MYSQLI_ASSOC);
$term = null;
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
if ($id) {
    $term = subscription_record($conn, $id);
    if (!$term || (!$office && (int)$term['user_id'] !== (int)$account['user_id'])) {
        http_response_code(404);
        exit('Membership record unavailable.');
    }
}
$payments = [];
if ($term) {
    $payments = $conn->execute_query(
        "SELECT p.payment_id, p.amount, p.reference_no, p.payemnt_date, p.status, p.verified_at,
                pm.description AS method
         FROM payments p JOIN payment_method pm ON pm.pm_id = p.pm_id
         WHERE p.subscription_id = ? AND p.is_deleted = 0 ORDER BY p.payment_id DESC",
        [$id]
    )->fetch_all(MYSQLI_ASSOC);
}
$rules = settings($conn);
workspace_start($office ? 'Membership subscriptions' : 'My membership', $account, 'subscription/subscription_view.php');
?>
<?php if (!$office): ?>
    <section class="workspace-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><h2 class="mb-1">Membership renewal and upgrade</h2>
                <p class="text-secondary mb-0">Manage your membership requests, payments and subscription history here.</p></div>
            <a class="btn btn-success" href="subscription_create.php">Renew or upgrade</a>
        </div>
        <a class="btn btn-outline-success btn-sm mt-3" href="../membership_application/application.php">Membership applications</a>
    </section>
<?php endif; ?>

<?php if ($term): ?>
<section class="workspace-panel">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div><h2><?= h((($term['s_type'] === 'Renewal' ? 'Membership renewal' : ($term['s_type'] === 'Upgrade' ? 'Membership upgrade' : ($term['s_type'] === 'Reactivation' ? 'Membership reactivation' : 'New membership'))) . ' · ' . $term['tier'])) ?> <small class="text-secondary">#<?= $id ?></small></h2>
            <?php state_badge(membership_status($term, $rules)); ?></div>
        <?php if (!$office && $term['s_status'] === 'Pending'): ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-success btn-sm" href="../payments/payment_create.php?subscription_id=<?= $id ?>">Submit payment</a>
                <a class="btn btn-outline-success btn-sm" href="subscription_edit.php?id=<?= $id ?>">Edit note</a>
                <a class="btn btn-outline-danger btn-sm" href="subscription_delete.php?id=<?= $id ?>">Withdraw</a>
            </div>
        <?php endif; ?>
    </div>
    <dl class="row mt-3 mb-0">
        <dt class="col-sm-4">Member</dt><dd class="col-sm-8"><?= h($term['member_name']) ?></dd>
        <dt class="col-sm-4">Membership number</dt><dd class="col-sm-8"><?= h($term['membership_no'] ?: 'Not assigned') ?></dd>
        <dt class="col-sm-4">Fee due</dt><dd class="col-sm-8"><?= $term['fee_due'] === null ? '—' : h(money($term['fee_due'])) ?></dd>
        <dt class="col-sm-4">Membership period</dt><dd class="col-sm-8"><?= $term['start_date'] ? h(date_label($term['start_date']) . ' – ' . date_label($term['end_date'])) : 'Starts after payment verification' ?></dd>
        <dt class="col-sm-4">Request date</dt><dd class="col-sm-8"><?= h(date_label($term['record_created_date'])) ?></dd>
        <dt class="col-sm-4">Note</dt><dd class="col-sm-8"><?= h($term['request_note'] ?: '—') ?></dd>
        <?php if ($term['application_id']): ?><dt class="col-sm-4">Application</dt><dd class="col-sm-8"><a href="../membership_application/<?= $office ? 'review' : 'application' ?>.php?id=<?= (int)$term['application_id'] ?>">View linked application</a></dd><?php endif; ?>
    </dl>
    <h3 class="mt-4">Payment history</h3>
    <?php if (!$payments): ?><p class="text-secondary mb-0">No payment has been submitted for this request.</p><?php else: ?>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Payment</th><th>Reference</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th><th>Receipt</th></tr></thead>
            <tbody><?php foreach ($payments as $payment): ?><tr>
                <td>#<?= (int)$payment['payment_id'] ?></td><td><?= h($payment['reference_no']) ?></td>
                <td><?= h($payment['method']) ?></td><td><?= h(money($payment['amount'])) ?></td>
                <td><?= h(date_label($payment['payemnt_date'])) ?></td><td><?php state_badge($payment['status']); ?></td>
                <td><a href="../payments/payment_view.php?id=<?= (int)$payment['payment_id'] ?>">View</a></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="workspace-panel">
    <div class="workspace-panel-heading"><h2><?= $office ? 'Subscription records' : 'Membership history and requests' ?></h2></div>
    <form method="get" class="row g-2 mb-3 align-items-end">
        <?php if ($office && $owner): ?><input type="hidden" name="user_id" value="<?= $owner ?>"><?php endif; ?>
        <div class="col-sm"><label class="form-label" for="q">Search <?= $office ? 'member, membership number, tier or type' : 'tier or request type' ?></label>
            <input class="form-control" type="search" id="q" name="q" maxlength="100" value="<?= h($search) ?>"></div>
        <div class="col-sm-auto"><button class="btn btn-outline-success" type="submit">Search</button></div>
    </form>
    <?php if (!$rows): ?><p class="text-secondary mb-0">No membership records found.</p><?php else: ?>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Reference</th><?php if ($office): ?><th>Member</th><?php endif; ?><th>Request</th><th>Period</th><th>Status</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?><tr>
            <td>#<?= (int)$row['subscription_id'] ?></td>
            <?php if ($office): ?><td><?= h($row['member_name']) ?><?= $row['membership_no'] ? ' · ' . h($row['membership_no']) : '' ?></td><?php endif; ?>
            <td><?= h((($row['s_type'] === 'Renewal' ? 'Renewal' : ($row['s_type'] === 'Upgrade' ? 'Upgrade' : ($row['s_type'] === 'Reactivation' ? 'Reactivation' : 'New membership'))) . ' · ' . $row['tier'])) ?></td>
            <td><?= $row['start_date'] ? h(date_label($row['start_date']) . ' – ' . date_label($row['end_date'])) : 'Awaiting verification' ?></td>
            <td><?php state_badge(membership_status($row, $rules)); ?></td>
            <td><a href="subscription_view.php?id=<?= (int)$row['subscription_id'] ?><?= $office && $owner ? '&user_id=' . $owner : '' ?>">View</a></td>
        </tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
