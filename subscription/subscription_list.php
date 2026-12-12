<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$office = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$owner = $office ? (whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX) ?? 0) : (int)$account['user_id'];
$search = mb_substr(field($_GET, 'q'), 0, 100);
$like = '%' . $search . '%';
$page = whole_number(field($_GET, 'page'), 1, 100000) ?? 1;
$rows = $conn->execute_query(
    "SELECT s.*, c.name AS tier, CONCAT(u.f_name, ' ', u.l_name) AS member_name, m.membership_no
     FROM membership_subscription s JOIN members m ON m.member_id = s.member_id
     JOIN users u ON u.user_id = m.user_id JOIN membership_category c ON c.category_id = s.category_id
     WHERE (? = 0 OR m.user_id = ?) AND (CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR CAST(m.membership_no AS CHAR) LIKE ?
           OR c.name LIKE ? OR s.s_type LIKE ?)
     ORDER BY s.subscription_id DESC LIMIT 51 OFFSET ?",
    [$owner, $owner, $like, $like, $like, $like, ($page - 1) * 50]
)->fetch_all(MYSQLI_ASSOC);
$rules = settings($conn);
$filters = $office ? ['user_id' => $owner, 'q' => $search] : ['q' => $search];
workspace_start($office ? 'Subscriptions' : 'My subscriptions', $account, 'subscription/subscription_list.php');
?>
<section class="workspace-panel">
    <?php if (!$office): ?>
        <div class="d-flex gap-2 flex-wrap mb-3">
            <a class="btn btn-success" href="subscription_create.php">Request renewal</a>
            <a class="btn btn-outline-success" href="../membership_application/application.php">Membership applications</a>
        </div>
    <?php endif; ?>
    <form method="get" class="row g-2 mb-3 align-items-end">
        <?php if ($office && $owner): ?><input type="hidden" name="user_id" value="<?= $owner ?>"><?php endif; ?>
        <div class="col-sm">
            <label class="form-label" for="q"><?= $office ? 'Name, membership number, tier or type' : 'Tier or subscription type' ?></label>
            <input class="form-control" type="search" id="q" name="q" maxlength="100" value="<?= h($search) ?>">
        </div>
        <div class="col-sm-auto"><button class="btn btn-outline-success" type="submit">Search</button></div>
    </form>
    <?php if (!$rows): ?><p class="mb-0 text-secondary">No subscriptions match your search.</p><?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>ID</th><?php if ($office): ?><th>Member</th><?php endif; ?><th>Type and tier</th><th>Period</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($rows, 0, 50) as $term): ?>
                    <tr>
                        <td><a href="subscription_view.php?id=<?= h($term['subscription_id']) ?>">#<?= h($term['subscription_id']) ?></a></td>
                        <?php if ($office): ?><td><?= h($term['member_name']) ?></td><?php endif; ?>
                        <td><?= h($term['s_type'] . ' · ' . $term['tier']) ?></td>
                        <td><?= $term['start_date'] ? h(date_label($term['start_date']) . ' – ' . date_label($term['end_date'])) : ($term['s_status'] === 'Pending' ? 'Awaiting payment' : '—') ?></td>
                        <td><?php state_badge(membership_status($term, $rules)); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <nav class="d-flex gap-2 mt-3" aria-label="Subscription pages">
        <?php if ($page > 1): ?><a class="btn btn-outline-success btn-sm" href="?<?= h(http_build_query($filters + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
        <?php if (count($rows) > 50): ?><a class="btn btn-outline-success btn-sm" href="?<?= h(http_build_query($filters + ['page' => $page + 1])) ?>">Next</a><?php endif; ?>
    </nav>
</section>
<?php workspace_end(); ?>

