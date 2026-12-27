<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$userId = (int)$account['user_id'];
$member = member_record($conn, $userId);
$terms = membership_terms($conn, $member);
$app = open_application($conn, $userId);
$current = $terms['current'];
$future = $terms['future'];
$pending = $terms['pending'];
$currentStatus = membership_status($current, settings($conn));
$paymentOpen = $pending && payment_in_review($conn, (int)$pending['subscription_id']);
$canChange = in_array($currentStatus, ['Active', 'Expiring', 'Grace'], true);
$canRenew = $canChange && !$app && !$pending && !$future && $current['tier_active'];
$canApply = !$app && allowed_request($terms, $currentStatus);
$history = $member ? $conn->execute_query(
    "SELECT p.payment_id, p.amount, p.reference_no, p.payemnt_date, p.status, p.verification_notes,
            c.name AS tier, pm.description AS method, s.s_type, s.start_date, s.end_date,
            r.receipt_no, cert.certificate_no
     FROM payments p JOIN payment_method pm ON pm.pm_id = p.pm_id
     JOIN membership_subscription s ON s.subscription_id = p.subscription_id
     JOIN membership_category c ON c.category_id = s.category_id
     LEFT JOIN payment_receipts r ON r.payment_id = p.payment_id
     LEFT JOIN membership_certificates cert ON cert.subscription_id = s.subscription_id
     WHERE s.member_id = ?
     ORDER BY p.payemnt_date DESC, p.payment_id DESC",
    [$member['member_id']]
)->fetch_all(MYSQLI_ASSOC) : [];

$displayStatus = $current ? $currentStatus : ($app || $pending ? 'Pending' : 'Non-member');
$displayName = trim(($account['f_name'] ?? '') . ' ' . ($account['l_name'] ?? ''));
workspace_start('My membership', $account, 'memberships/membership_view.php');
?>
<style>
/* Membership page refresh — keeps the existing forest-green, teal, cream and gold palette. */
.membership-page { --mp-green:#344b3c; --mp-teal:#087f78; --mp-gold:#f8e9a1; --mp-muted:#718075; }
.membership-page .membership-hero {
    position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:center; justify-content:space-between;
    gap:1.5rem; padding:clamp(1.5rem,3.5vw,2.5rem); margin-bottom:1.2rem; border-radius:1.35rem;
    color:#fffef8; background:linear-gradient(115deg,#294536 0%,#344b3c 55%,#087f78 100%);
    box-shadow:0 16px 36px rgba(37,59,49,.15);
}
.membership-page .membership-hero:after { content:""; position:absolute; z-index:-1; width:18rem; aspect-ratio:1; right:-4rem; top:-10rem;
    border:1px solid rgba(248,233,161,.4); border-radius:50%; box-shadow:0 0 0 1.4rem rgba(248,233,161,.09),0 0 0 3rem rgba(248,233,161,.055),0 0 0 5rem rgba(248,233,161,.035); }
.membership-page .hero-copy { max-width:690px; }
.membership-page .eyebrow { display:inline-flex; align-items:center; gap:.45rem; padding:.38rem .7rem; margin-bottom:.85rem;
    border:1px solid rgba(248,233,161,.35); border-radius:99px; color:#fff0b8; background:rgba(255,255,255,.08); font-size:.76rem; font-weight:750; letter-spacing:.06em; text-transform:uppercase; }
.membership-page .membership-hero h2 { color:#fffef8; font-size:clamp(1.65rem,3vw,2.35rem); letter-spacing:-.04em; margin:0 0 .55rem; }
.membership-page .membership-hero p { max-width:60ch; color:rgba(255,254,248,.78); margin:0; line-height:1.65; }
.membership-page .hero-mark { display:grid; place-items:center; flex:none; width:6.5rem; height:6.5rem; border-radius:1.6rem;
    color:#6b5521; background:linear-gradient(145deg,#fff3c4,#e9d58a); box-shadow:0 10px 24px rgba(0,0,0,.12); font-size:2.5rem; transform:rotate(4deg); }
.membership-page .membership-layout { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(260px,.85fr); gap:1.1rem; align-items:stretch; margin-bottom:1.1rem; }
.membership-page .mp-card { min-width:0; padding:clamp(1.15rem,2.4vw,1.65rem); border:1px solid #e5ece2; border-radius:1.15rem; background:rgba(255,254,248,.94); box-shadow:0 9px 26px rgba(35,51,75,.055); }
.membership-page .mp-card h3 { display:flex; align-items:center; gap:.65rem; margin:0 0 1.1rem; color:#253b31; font-size:1.08rem; font-weight:760; letter-spacing:-.02em; }
.membership-page .mp-icon { display:grid; place-items:center; width:2.35rem; height:2.35rem; flex:none; border-radius:.75rem; color:#087f78; background:#e6f0df; font-size:1rem; }
.membership-page .mp-icon.gold { color:#71561b; background:#faedc3; }
.membership-page .status-line { display:flex; align-items:center; flex-wrap:wrap; gap:.65rem; margin-bottom:1rem; }
.membership-page .status-line .status-caption { color:var(--mp-muted); font-size:.86rem; font-weight:650; }
.membership-page .membership-details { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; margin:0; }
.membership-page .detail-tile { padding:.9rem 1rem; border:1px solid #e8eee7; border-radius:.85rem; background:linear-gradient(145deg,#fbfcf8,#f1f6ed); min-width:0; }
.membership-page .detail-tile dt { margin-bottom:.32rem; color:#748176; font-size:.75rem; font-weight:700; text-transform:uppercase; letter-spacing:.045em; }
.membership-page .detail-tile dd { margin:0; color:#253b31; font-size:.98rem; font-weight:730; overflow-wrap:anywhere; }
.membership-page .mp-muted { color:#718075; line-height:1.65; }
.membership-page .mp-actions { display:flex; flex-wrap:wrap; gap:.65rem; margin-top:1.2rem; }
.membership-page .mp-actions .btn { border-radius:.7rem; padding:.62rem 1rem; font-weight:700; }
.membership-page .mp-side { display:flex; flex-direction:column; justify-content:space-between; background:linear-gradient(150deg,#fffef8,#f3f7ed); }
.membership-page .side-art { display:flex; align-items:center; justify-content:center; min-height:105px; margin:.5rem 0 1rem; border-radius:1rem;
    color:#087f78; background:radial-gradient(circle at 50% 45%,#fff7d7 0,#f5f2d9 35%,#e7f0e2 76%); font-size:2.5rem; }
.membership-page .quick-link { display:flex; align-items:center; justify-content:space-between; gap:.7rem; padding:.8rem 0; border-top:1px solid #e8eee7; color:#087f78; text-decoration:none; font-weight:700; }
.membership-page .quick-link:hover { color:#075d57; }
.membership-page .quick-link i { color:#a48637; }
.membership-page .mp-section { margin-top:1.1rem; }
.membership-page .mp-section-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
.membership-page .mp-section-head h3 { margin:0; font-size:1.1rem; font-weight:760; }
.membership-page .mp-section-head p { margin:.25rem 0 0; color:#718075; font-size:.86rem; }
.membership-page .mp-table { margin:0; vertical-align:middle; }
.membership-page .mp-table thead th { padding:.85rem .75rem; border-bottom-color:#e5ece2; color:#718075; background:#f7f9f3; font-size:.73rem; letter-spacing:.05em; text-transform:uppercase; white-space:nowrap; }
.membership-page .mp-table tbody td { padding:.9rem .75rem; border-color:#edf1e9; }
.membership-page .mp-table tbody tr:last-child td { border-bottom:0; }
.membership-page .mp-table .small { line-height:1.55; }
.membership-page .mp-request { border-left:4px solid #c5a34a; }
.membership-page .mp-cancel { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.membership-page .mp-cancel p { margin:0; color:#718075; font-size:.9rem; }
@media(max-width:767.98px) { .membership-page .membership-layout { grid-template-columns:1fr; } .membership-page .hero-mark { width:4.5rem;height:4.5rem;font-size:1.8rem;border-radius:1.2rem; } }
@media(max-width:480px) { .membership-page .membership-hero { align-items:flex-start; } .membership-page .hero-mark { width:3.4rem;height:3.4rem;font-size:1.35rem; } .membership-page .membership-details { grid-template-columns:1fr; } }
</style>

<div class="membership-page">
    <section class="membership-hero" aria-label="Membership overview">
        <div class="hero-copy">
            <span class="eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Your MemberConnect space</span>
            <h2>Hello<?= $displayName !== '' ? ', ' . h(explode(' ', $displayName)[0]) : '' ?>!</h2>
            <p>Everything about your professional membership, applications and payments — together in one place.</p>
        </div>
        <div class="hero-mark" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></div>
    </section>

    <div class="membership-layout">
        <section class="mp-card" aria-labelledby="membership-status-heading">
            <div class="status-line">
                <span class="mp-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                <div>
                    <h3 id="membership-status-heading" class="mb-1">Membership overview</h3>
                    <span class="status-caption">Your current membership status</span>
                </div>
                <?php state_badge($displayStatus); ?>
            </div>

            <?php if ($current): ?>
                <dl class="membership-details">
                    <div class="detail-tile"><dt>Membership number</dt><dd><?= h($member['membership_no'] ?? '—') ?></dd></div>
                    <div class="detail-tile"><dt>Membership tier</dt><dd><?= h($current['tier']) ?></dd></div>
                    <div class="detail-tile"><dt>Start date</dt><dd><?= h(date_label($current['start_date'])) ?></dd></div>
                    <div class="detail-tile"><dt>End date</dt><dd><?= h(date_label($current['end_date'])) ?></dd></div>
                    <?php if ($currentStatus === 'Cancelled'): ?>
                        <div class="detail-tile"><dt>Cancellation date</dt><dd><?= h(date_label($current['cancelled_at'])) ?></dd></div>
                    <?php endif; ?>
                </dl>
            <?php else: ?>
                <p class="mp-muted mb-0">You’re not a member yet. Once your application is approved and staff verify your payment, your membership details will appear here.</p>
            <?php endif; ?>

            <?php if ($future): ?>
                <div class="mt-3 p-3 rounded-3" style="background:#f5f7ed;border:1px solid #e5ece2">
                    <div class="fw-bold mb-1"><i class="bi bi-calendar-check me-2" style="color:#087f78"></i>Upcoming renewal</div>
                    <span class="mp-muted"><?= h(date_label($future['start_date'])) ?> to <?= h(date_label($future['end_date'])) ?></span>
                </div>
            <?php endif; ?>

            <div class="mp-actions">
                <?php if ($canRenew): ?><a class="btn btn-success" href="../subscription/subscription_create.php"><i class="bi bi-arrow-repeat me-1"></i> Request renewal</a><?php endif; ?>
                <?php if ($canApply): ?>
                    <a href="../membership_application/application.php" class="btn btn-outline-success"><i class="bi bi-plus-circle me-1"></i><?= h(match ($currentStatus) {
                        'Active', 'Expiring' => 'Request an upgrade',
                        'Lapsed' => 'Request reactivation',
                        default => 'Apply for membership',
                    }) ?></a>
                <?php endif; ?>
                <?php if ($member && $member['membership_no']): ?><a class="btn btn-outline-secondary" href="membership_edit.php"><i class="bi bi-pencil-square me-1"></i> Edit details</a><?php endif; ?>
            </div>
        </section>

        <aside class="mp-card mp-side" aria-label="Membership shortcuts">
            <div>
                <h3><span class="mp-icon gold"><i class="bi bi-lightning-charge" aria-hidden="true"></i></span> Quick access</h3>
                <div class="side-art" aria-hidden="true"><i class="bi bi-journal-check"></i></div>
                <p class="mp-muted small mb-2">Stay up to date with your membership activity.</p>
            </div>
            <div>
                <a class="quick-link" href="../membership_application/application.php">My applications <i class="bi bi-arrow-up-right"></i></a>
                <a class="quick-link" href="../subscription/subscription_list.php">My subscriptions <i class="bi bi-arrow-up-right"></i></a>
                <a class="quick-link" href="../payments/payment_list.php">Payment records <i class="bi bi-arrow-up-right"></i></a>
            </div>
        </aside>
    </div>

    <?php if ($app || $pending): ?>
        <section class="mp-card mp-request mp-section" id="payment">
            <div class="mp-section-head">
                <div><h3><?= $pending ? 'Membership payment' : 'Application progress' ?></h3><p>Track the next step for your membership request.</p></div>
                <span class="mp-icon gold"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
            </div>
            <?php if ($app): ?>
                <p class="mb-3"><a href="../membership_application/application.php?id=<?= h($app['application_id']) ?>"><?= h($app['request_type']) ?> application #<?= h($app['application_id']) ?></a> · <?php state_badge($app['m_status']); ?></p>
            <?php endif; ?>
            <?php if ($pending): ?>
                <p class="mb-3"><?= h($pending['s_type']) ?> · <?= h($pending['tier']) ?> · <strong><?= h(money($pending['fee_due'])) ?></strong></p>
                <?php if ($paymentOpen): ?>
                    <p class="mp-muted mb-3">Your payment is awaiting staff review. <a href="../payments/payment_list.php">View payment details</a>.</p>
                <?php elseif ($pending['fee_due'] !== null): ?>
                    <a class="btn btn-success mb-2" href="../payments/payment_create.php"><i class="bi bi-upload me-1"></i> Submit payment for verification</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!$paymentOpen): ?>
                <?php if ($app): ?><a class="btn btn-outline-secondary btn-sm ms-1" href="../membership_application/application_delete.php?id=<?= h($app['application_id']) ?>">Withdraw request</a>
                <?php elseif ($pending): ?><a class="btn btn-outline-secondary btn-sm ms-1" href="../subscription/subscription_delete.php?id=<?= h($pending['subscription_id']) ?>">Withdraw renewal request</a><?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="mp-card mp-section" id="history">
        <div class="mp-section-head">
            <div><h3>Payment history &amp; documents</h3><p>Your submitted payments, verification status and available documents.</p></div>
            <span class="mp-icon"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i></span>
        </div>
        <?php if (!$history): ?>
            <div class="workspace-empty"><i class="bi bi-wallet2" aria-hidden="true"></i><strong>No payment records yet</strong><p>Your payment history and downloadable documents will appear here when available.</p><a href="../payments/payment_list.php" class="btn btn-outline-success btn-sm mt-2">Open my payments</a></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table mp-table">
                    <thead><tr><th>Membership</th><th>Payment</th><th>Submitted</th><th>Status</th><th>Documents</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $payment): ?>
                        <tr>
                            <td><strong><?= h($payment['tier']) ?></strong><br><span class="small text-secondary"><?= h($payment['s_type']) ?></span></td>
                            <td><strong><?= h(money($payment['amount'])) ?></strong><br><span class="small text-secondary"><?= h($payment['method'] . ' · ' . $payment['reference_no']) ?></span></td>
                            <td><?= h(date_label($payment['payemnt_date'])) ?></td>
                            <td><?php state_badge($payment['status']); ?><?php if ($payment['verification_notes']): ?><div class="small timeline-note mt-1"><?= h($payment['verification_notes']) ?></div><?php endif; ?></td>
                            <td>
                                <?php if ($payment['status'] === 'Success' && $payment['receipt_no']): ?><a class="d-block" href="../payments/download.php?kind=receipt&amp;id=<?= h($payment['payment_id']) ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Receipt</a><?php endif; ?>
                                <?php if ($payment['status'] === 'Success' && $payment['certificate_no']): ?><a class="d-block" href="../payments/download.php?kind=certificate&amp;id=<?= h($payment['payment_id']) ?>"><i class="bi bi-award me-1"></i>Certificate</a><a class="d-block small" href="../payments/download.php?kind=certificate&amp;id=<?= h($payment['payment_id']) ?>&amp;format=print">Print view</a><?php endif; ?>
                                <?php if ($payment['status'] !== 'Success' || (!$payment['receipt_no'] && !$payment['certificate_no'])): ?><span class="text-secondary small">—</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><a href="../payments/payment_list.php">View all payments</a> <span class="text-secondary mx-1">·</span> <a href="../subscription/subscription_list.php">View subscriptions</a></div>
        <?php endif; ?>
    </section>

    <?php if ($canChange && !$paymentOpen): ?>
        <section class="mp-card mp-section">
            <div class="mp-cancel">
                <div><h3 class="mb-1">Membership preferences</h3><p>Review your membership cancellation options.</p></div>
                <a class="btn btn-outline-danger" href="membership_delete.php"><i class="bi bi-x-circle me-1"></i> Review cancellation</a>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php workspace_end(); ?>
