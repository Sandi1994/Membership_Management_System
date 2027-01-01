<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

function subscription_record(mysqli $conn, int $id): ?array
{
    return $conn->execute_query(
        "SELECT s.*, c.name AS tier, prev.category_id AS previous_category_id, prevcat.name AS previous_tier, m.membership_no, m.user_id, CONCAT(u.f_name, ' ', u.l_name) AS member_name
         FROM membership_subscription s JOIN members m ON m.member_id = s.member_id
         JOIN users u ON u.user_id = m.user_id JOIN membership_category c ON c.category_id = s.category_id
         LEFT JOIN membership_subscription prev ON prev.subscription_id = s.previous_subscription_id
         LEFT JOIN membership_category prevcat ON prevcat.category_id = prev.category_id
         WHERE s.subscription_id = ?",
        [$id]
    )->fetch_assoc() ?: null;
}


$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$office = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$owner = $office ? (whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX) ?? 0) : (int)$account['user_id'];
$search = mb_substr(field($_GET, 'q'), 0, 100);
$like = '%' . $search . '%';
$rows = $conn->execute_query(
    "SELECT s.*, c.name AS tier, prev.category_id AS previous_category_id, prevcat.name AS previous_tier, CONCAT(u.f_name, ' ', u.l_name) AS member_name, m.membership_no
     FROM membership_subscription s JOIN members m ON m.member_id = s.member_id
     JOIN users u ON u.user_id = m.user_id JOIN membership_category c ON c.category_id = s.category_id
     LEFT JOIN membership_subscription prev ON prev.subscription_id = s.previous_subscription_id
     LEFT JOIN membership_category prevcat ON prevcat.category_id = prev.category_id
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
$rules = settings($conn);
$memberTerms = null;
$canStartMemberChange = false;
if (!$office) {
    $memberTerms = membership_terms($conn, member_record($conn, (int)$account['user_id']));
    $memberCurrent = $memberTerms['current'];
    $memberCurrentStatus = membership_status($memberCurrent, $rules);
    $canStartMemberChange = $memberCurrent
        && $memberCurrentStatus === 'Expiring'
        && !empty($memberCurrent['tier_active'])
        && !$memberTerms['pending']
        && !$memberTerms['future']
        && !open_application($conn, (int)$account['user_id']);
}
workspace_start($office ? 'Membership subscriptions' : 'My membership', $account, 'subscription/subscription_view.php');
?>
<?php if (!$office): ?>
<style>
.member-history-hero{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:1.5rem;padding:clamp(1.35rem,3vw,2rem);margin-bottom:1.15rem;border:1px solid rgba(255,255,255,.35);border-radius:1.2rem;color:#fffef8;background:linear-gradient(118deg,#294536 0%,#315b48 54%,#087f78 100%);box-shadow:0 14px 32px rgba(37,59,49,.12)}
.member-history-hero:before,.member-history-hero:after{content:"";position:absolute;z-index:-1;border:1px solid rgba(248,233,161,.25);border-radius:50%;pointer-events:none}.member-history-hero:before{width:17rem;height:17rem;right:5rem;top:-12rem;box-shadow:0 0 0 1.4rem rgba(248,233,161,.06),0 0 0 3rem rgba(248,233,161,.04)}.member-history-hero:after{width:8rem;height:8rem;right:-2rem;bottom:-5rem;background:rgba(248,233,161,.07)}
.member-history-hero .mh-eyebrow{display:inline-flex;align-items:center;gap:.45rem;margin-bottom:.65rem;color:#ffefb5;font-size:.75rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase}.member-history-hero h2{margin:0 0 .45rem;color:#fffef8;font-size:clamp(1.35rem,2.6vw,1.85rem);font-weight:800;letter-spacing:-.035em}.member-history-hero p{max-width:58ch;margin:0;color:rgba(255,254,248,.8);line-height:1.6}.member-history-art{position:relative;display:grid;place-items:center;flex:none;width:6.5rem;height:6.5rem;margin-right:.5rem;border-radius:1.55rem;color:#6c5721;background:linear-gradient(145deg,#fff2bf,#ead68f);box-shadow:0 12px 26px rgba(0,0,0,.14);font-size:2.35rem;transform:rotate(4deg)}.member-history-art .mh-spark{position:absolute;right:-.6rem;top:-.65rem;color:#fff2bd;font-size:1.1rem;transform:rotate(-12deg)}
.member-history-status{display:flex;align-items:center;gap:.7rem;padding:.85rem 1rem;margin:0 0 1rem;border:1px solid #dcebdd;border-radius:.85rem;color:#315b48;background:linear-gradient(110deg,#f1f7ed,#fffdf5)}.member-history-status .mh-status-icon{display:grid;place-items:center;flex:none;width:2.35rem;height:2.35rem;border-radius:.7rem;color:#087f78;background:#e0efe3;font-size:1.1rem}.member-history-status strong{display:block;color:#294536}.member-history-status small{display:block;color:#718075;line-height:1.45}.member-history-panel{border:1px solid #e5ece2;border-radius:1.1rem;background:rgba(255,254,248,.96);box-shadow:0 9px 26px rgba(35,51,75,.045)}.member-history-panel .table thead th{border-bottom-color:#e5ece2;color:#718075;background:#f5f8ef;font-size:.75rem;letter-spacing:.04em;text-transform:uppercase}.member-history-panel .table tbody td{padding-top:.9rem;padding-bottom:.9rem;border-color:#edf1e9;vertical-align:middle}.member-history-panel .form-control{border-color:#dce7dc;border-radius:.7rem}.member-history-panel .btn{border-radius:.7rem;font-weight:700}
.member-record-shortcuts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem;margin:0 0 1rem}
.member-record-link{display:flex;align-items:center;gap:.85rem;min-width:0;padding:1rem 1.05rem;border:1px solid #e1eadf;border-radius:.9rem;color:#294536;background:linear-gradient(135deg,#fffef9,#f2f7ed);text-decoration:none;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
.member-record-link:hover{transform:translateY(-2px);border-color:#b8d2bd;box-shadow:0 8px 20px rgba(37,59,49,.08);color:#087f78}
.member-record-icon{display:grid;place-items:center;flex:none;width:2.8rem;height:2.8rem;border-radius:.8rem;color:#087f78;background:#e5f0e2;font-size:1.25rem}
.member-record-link strong{display:block;font-weight:800}.member-record-link small{display:block;margin-top:.15rem;color:#718075;line-height:1.4}.member-record-arrow{margin-left:auto;color:#a48637}
@media(max-width:575.98px){.member-record-shortcuts{grid-template-columns:1fr}}
@media(max-width:575.98px){.member-history-hero{align-items:flex-start}.member-history-art{width:4.4rem;height:4.4rem;border-radius:1.1rem;font-size:1.7rem}.member-history-status{align-items:flex-start}}
</style>
<section class="member-history-hero" aria-label="Membership history introduction">
    <div>
        <span class="mh-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> MemberConnect self-service</span>
        <h2>Your membership journey</h2>
        <p>Keep track of your membership periods, renewals, upgrades and payment activity — all in one place.</p>
    </div>
    <div class="member-history-art" aria-hidden="true"><i class="bi bi-journal-check"></i><i class="bi bi-stars mh-spark"></i></div>
</section>
<?php if ($memberTerms && $memberTerms['future']): ?>
    <div class="member-history-status" role="status">
        <span class="mh-status-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
        <div><strong><?= $memberTerms['future']['s_type'] === 'Renewal' ? 'Your renewal is confirmed' : 'Your next membership period is confirmed' ?></strong>
            <small><?= h(date_label($memberTerms['future']['start_date']) . ' – ' . date_label($memberTerms['future']['end_date'])) ?>. Your current membership remains in effect until the new period begins.</small></div>
    </div>
<?php elseif ($canStartMemberChange): ?>
    <section class="workspace-panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div><h2 class="mb-1">Your membership is approaching renewal</h2>
                <p class="text-secondary mb-0">You can renew your current tier or explore an eligible upgrade.</p></div>
            <a class="btn btn-success" href="subscription_create.php"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Renew or upgrade</a>
        </div>
    </section>
<?php endif; ?>
<?php endif; ?>

<?php if (!$office): ?>
<section class="member-record-shortcuts" aria-label="Membership records">
    <a class="member-record-link" href="../payments/payment_view.php">
        <span class="member-record-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <span><strong>Payment history</strong><small>View payments, statuses and receipts.</small></span>
        <i class="bi bi-arrow-up-right member-record-arrow" aria-hidden="true"></i>
    </a>
    <a class="member-record-link" href="#membership-history">
        <span class="member-record-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
        <span><strong>Membership history</strong><small>View previous memberships, renewals and upgrades.</small></span>
        <i class="bi bi-arrow-down-right member-record-arrow" aria-hidden="true"></i>
    </a>
</section>
<?php endif; ?>

<?php if ($term): ?>
<section class="workspace-panel">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <?php $termLabel = $term['s_type'] === 'Renewal' ? (((int)($term['previous_category_id'] ?? 0) !== (int)$term['category_id']) ? 'Renewal & upgrade' : 'Membership renewal') : ($term['s_type'] === 'Upgrade' ? 'Membership upgrade' : ($term['s_type'] === 'Reactivation' ? 'Membership reactivation' : 'New membership')); ?>
        <div><h2><?= h($termLabel . ' · ' . $term['tier']) ?> <small class="text-secondary">#<?= $id ?></small></h2>
            <?php state_badge(membership_status($term, $rules)); ?></div>
        <?php if (!$office && $term['s_status'] === 'Pending'): ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-success btn-sm" href="../payments/payment_create.php?subscription_id=<?= $id ?>">Submit payment</a>
                <a class="btn btn-outline-success btn-sm" href="subscription_update.php?id=<?= $id ?>">Edit note</a>
                <a class="btn btn-outline-danger btn-sm" href="subscription_delete.php?id=<?= $id ?>">Withdraw</a>
            </div>
        <?php endif; ?>
    </div>
    <dl class="row mt-3 mb-0">
        <dt class="col-sm-4">Member</dt><dd class="col-sm-8"><?= h($term['member_name']) ?></dd>
        <dt class="col-sm-4">Membership number</dt><dd class="col-sm-8"><?= h($term['membership_no'] ?: 'Not assigned') ?></dd>
        <dt class="col-sm-4">Fee due</dt><dd class="col-sm-8"><?= $term['fee_due'] === null ? '—' : h(money($term['fee_due'])) ?></dd>
        <dt class="col-sm-4">Membership period</dt><dd class="col-sm-8"><?= $term['start_date'] ? h(date_label($term['start_date']) . ' – ' . date_label($term['end_date'])) : 'Starts after payment verification' ?></dd>
        <?php if ($term['start_date'] && ($term['s_type'] === 'Upgrade' || ($term['s_type'] === 'Renewal' && (int)($term['previous_category_id'] ?? 0) !== (int)$term['category_id']))): ?><dt class="col-sm-4">Upgrade effective date</dt><dd class="col-sm-8"><?= h(date_label($term['start_date'])) ?></dd><?php endif; ?>
        <dt class="col-sm-4">Request date</dt><dd class="col-sm-8"><?= h(date_label($term['record_created_date'])) ?></dd>
        <dt class="col-sm-4">Note</dt><dd class="col-sm-8"><?= h($term['request_note'] ?: '—') ?></dd>
        <?php if ($term['application_id']): ?><dt class="col-sm-4">Application</dt><dd class="col-sm-8"><a class="btn btn-outline-success btn-sm" href="../membership_application/<?= $office ? 'review' : 'application' ?>.php?id=<?= (int)$term['application_id'] ?>"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>View application</a></dd><?php endif; ?>
    </dl>
    <div class="mt-4 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><h3 class="h5 mb-1">Payment records</h3><p class="text-secondary mb-0 small">Payment details and receipts are available in your payment history.</p></div>
        <a class="btn btn-outline-success btn-sm" href="../payments/payment_view.php"><i class="bi bi-wallet2 me-1" aria-hidden="true"></i> View payments</a>
    </div>
</section>
<?php endif; ?>

<section class="workspace-panel member-history-panel" id="membership-history">
    <div class="workspace-panel-heading"><h2><?= $office ? 'Subscription records' : 'Membership history and requests' ?></h2></div>
    <form method="get" class="row g-2 mb-3 align-items-end">
        <?php if ($office && $owner): ?><input type="hidden" name="user_id" value="<?= $owner ?>"><?php endif; ?>
        <div class="col-sm"><label class="form-label" for="q">Search <?= $office ? 'member, membership number, tier or type' : 'tier or request type' ?></label>
            <input class="form-control" type="search" id="q" name="q" maxlength="100" value="<?= h($search) ?>"></div>
        <div class="col-sm-auto"><button class="btn btn-outline-success" type="submit">Search</button></div>
    </form>
    <?php if (!$rows): ?><p class="text-secondary mb-0">No membership records found.</p><?php else: ?>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Reference</th><?php if ($office): ?><th>Member</th><?php endif; ?><th>Request</th><th>Period</th><th>Upgrade date</th><th>Status</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?><tr>
            <td><span class="small fw-semibold text-secondary">REF: SUB-<?= str_pad((string)(int)$row['subscription_id'], 6, '0', STR_PAD_LEFT) ?></span></td>
            <?php if ($office): ?><td><?= h($row['member_name']) ?><?= $row['membership_no'] ? ' · ' . h($row['membership_no']) : '' ?></td><?php endif; ?>
            <?php $rowLabel = $row['s_type'] === 'Renewal' ? (((int)($row['previous_category_id'] ?? 0) !== (int)$row['category_id']) ? 'Renewal & upgrade' : 'Renewal') : ($row['s_type'] === 'Upgrade' ? 'Upgrade' : ($row['s_type'] === 'Reactivation' ? 'Reactivation' : 'New membership')); ?>
            <td><?= h($rowLabel . ' · ' . $row['tier']) ?></td>
            <td><?= $row['start_date'] ? h(date_label($row['start_date']) . ' – ' . date_label($row['end_date'])) : 'Awaiting verification' ?></td>
            <td><?= $row['start_date'] && ($row['s_type'] === 'Upgrade' || ($row['s_type'] === 'Renewal' && (int)($row['previous_category_id'] ?? 0) !== (int)$row['category_id'])) ? h(date_label($row['start_date'])) : '—' ?></td>
            <td><?php state_badge(membership_status($row, $rules)); ?></td>
            <td><a class="btn btn-outline-success btn-sm" href="subscription_view.php?id=<?= (int)$row['subscription_id'] ?><?= $office && $owner ? '&user_id=' . $owner : '' ?>"><i class="bi bi-eye me-1" aria-hidden="true"></i>View</a></td>
        </tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
