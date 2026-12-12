<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$office = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$term = subscription_for_account($conn, $account, $office);
$id = (int)$term['subscription_id'];
$pending = $term['s_status'] === 'Pending';
workspace_start('Subscription #' . $id, $account, 'subscription/subscription_list.php');
?>
<section class="workspace-panel">
    <h2><?= h($term['s_type'] . ' · ' . $term['tier']) ?></h2>
    <p><?php state_badge(membership_status($term, settings($conn))); ?></p>
    <dl class="row">
        <dt class="col-sm-4">Account</dt><dd class="col-sm-8"><?= h($term['member_name']) ?></dd>
        <dt class="col-sm-4">Fee</dt><dd class="col-sm-8"><?= $term['fee_due'] === null ? '—' : h(money($term['fee_due'])) ?></dd>
        <dt class="col-sm-4">Membership period</dt>
        <dd class="col-sm-8"><?= $term['start_date'] ? h(date_label($term['start_date']) . ' – ' . date_label($term['end_date'])) : ($term['s_status'] === 'Pending' ? 'Starts after verification' : '—') ?></dd>
        <dt class="col-sm-4">Note</dt><dd class="col-sm-8 timeline-note"><?= h($term['request_note'] ?: '—') ?></dd>
    </dl>
    <div class="d-flex gap-2 flex-wrap">
        <?php if ($term['application_id']): ?>
            <a class="btn btn-outline-success" href="../membership_application/<?= $office ? 'review' : 'application' ?>.php?id=<?= h($term['application_id']) ?>">View linked application</a>
        <?php endif; ?>
        <?php if (!$office && $pending): ?>
            <a class="btn btn-success" href="../payments/payment_create.php">Open payment</a>
            <a class="btn btn-outline-success" href="subscription_edit.php?id=<?= $id ?>">Edit request note</a>
            <a class="btn btn-outline-danger" href="subscription_delete.php?id=<?= $id ?>">Withdraw request</a>
        <?php endif; ?>
    </div>
</section>
<a class="btn btn-outline-success" href="subscription_list.php">Back to subscriptions</a>
<?php workspace_end(); ?>

