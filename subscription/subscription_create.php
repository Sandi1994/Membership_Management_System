<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$id = (int)$account['user_id'];
$terms = membership_terms($conn, member_record($conn, $id));
$current = $terms['current'];
$status = membership_status($current, settings($conn));
$mode = strtolower(trim((string)($_GET['mode'] ?? $_POST['mode'] ?? 'renewal')));
if (!in_array($mode, ['renewal', 'upgrade', 'renew_upgrade'], true)) {
    $mode = 'renewal';
}

// Same-tier renewal is available while Expiring or in Grace. Combined renewal-upgrade
// is limited to Expiring, while standalone upgrade is available while Active.
$allowedStatuses = match ($mode) {
    'upgrade' => ['Active'],
    'renew_upgrade' => ['Expiring'],
    default => ['Expiring', 'Grace'],
};
$canRequest = $current && in_array($status, $allowedStatuses, true)
    && !empty($current['tier_active']) && !$terms['pending'] && !$terms['future']
    && !open_application($conn, $id);

$tiers = [];
if ($canRequest) {
    $tiers = array_values(array_filter(active_tiers($conn), static function (array $tier) use ($current, $mode): bool {
        if ($mode === 'renewal') {
            return (int)$tier['category_id'] === (int)$current['category_id'];
        }
        return (int)$tier['tier_rank'] > (int)$current['tier_rank'];
    }));
}

$selected = $mode === 'renewal'
    ? (int)($current['category_id'] ?? 0)
    : (int)field($_POST, 'category_id');

// Build a live, read-only quote from the same fee fields used by
// start_membership_change(), so the preview matches the amount saved to the subscription.
$currentAnnualFee = (string)($current['annual_fee_snapshot'] ?? $current['new_membership_fee'] ?? '0.00');
$selectedTier = null;
foreach ($tiers as $availableTier) {
    if ((int)$availableTier['category_id'] === $selected) {
        $selectedTier = $availableTier;
        break;
    }
}
if ($mode === 'renewal' && $current) {
    $selectedTier = [
        'category_id' => (int)$current['category_id'],
        'name' => $current['tier'],
        'new_membership_fee' => $current['new_membership_fee'],
        'renewal_fee' => $current['renewal_fee'],
        'upgrade_fee' => null,
    ];
}
$previewFee = null;
$previewBreakdown = [];
if ($selectedTier) {
    if ($mode === 'renewal') {
        $previewFee = (string)$selectedTier['renewal_fee'];
        $previewBreakdown[] = ['Membership renewal fee · ' . $selectedTier['name'], $previewFee];
    } else {
        $newAnnualFee = (string)$selectedTier['new_membership_fee'];
        if ($selectedTier['upgrade_fee'] !== null) {
            $upgradeFee = (string)$selectedTier['upgrade_fee'];
            $previewBreakdown[] = ['Upgrade fee · ' . $selectedTier['name'], $upgradeFee];
        } else {
            $differenceCents = max(0, amount_cents($newAnnualFee) - amount_cents($currentAnnualFee));
            $previewFee = decimal_amount($differenceCents);
            $previewBreakdown[] = ['New tier annual fee · ' . $selectedTier['name'], $newAnnualFee];
            $previewBreakdown[] = ['Less: current annual fee', '-' . $currentAnnualFee];
            $upgradeFee = decimal_amount($differenceCents);
            $previewBreakdown[] = ['Upgrade fee difference', $upgradeFee];
        }
        if ($mode === 'renew_upgrade') {
            $renewalFee = (string)$selectedTier['renewal_fee'];
            $previewBreakdown[] = ['Renewal fee · ' . $selectedTier['name'], $renewalFee];
            $previewFee = decimal_amount(amount_cents($renewalFee) + amount_cents($upgradeFee));
        } else {
            $previewFee = $upgradeFee;
        }
    }
}

$periodStart = null;
$periodEnd = null;
if ($current && in_array($mode, ['renewal', 'renew_upgrade'], true) && !empty($current['end_date'])) {
    $periodStart = (new DateTimeImmutable(substr($current['end_date'], 0, 10)))->modify('+1 day');
    $periodEnd = $periodStart->modify('+1 year')->modify('-1 day');
} elseif ($current && $mode === 'upgrade' && !empty($current['end_date'])) {
    // Upgrades take effect on payment approval and run to the current membership end date.
    $periodEnd = new DateTimeImmutable(substr($current['end_date'], 0, 10));
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        if (!$canRequest) {
            throw new DomainException('This membership change is unavailable for your current status or while another request is pending.');
        }
        if ($mode === 'renewal') {
            $selected = (int)$current['category_id'];
        } elseif (!$selected || !in_array($selected, array_map(static fn(array $tier): int => (int)$tier['category_id'], $tiers), true)) {
            throw new DomainException('Please select an eligible higher membership tier.');
        }

        $new = start_membership_change($conn, $id, $selected, field($_POST, 'note'), $mode === 'renew_upgrade' ? 'renew_upgrade' : ($mode === 'upgrade' ? 'upgrade' : 'standard'));
        $label = $mode === 'renew_upgrade' ? 'Renewal and upgrade' : ($mode === 'upgrade' ? 'Upgrade' : 'Renewal');
        flash_redirect('subscription_view.php?id=' . $new, "$label request created. You can now continue with payment.");
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

$pageTitle = $mode === 'upgrade' ? 'Upgrade membership' : ($mode === 'renew_upgrade' ? 'Renew and upgrade membership' : 'Renew membership');
workspace_start($pageTitle, $account, 'subscription/subscription_view.php');
show_error($error);
?>
<style>
.member-change-page { --mc-green:#294536; --mc-teal:#087f78; --mc-gold:#f4df91; --mc-ink:#263b31; --mc-muted:#718075; }
.member-change-page .mc-hero { position:relative; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1.35rem 1.5rem; margin-bottom:1.1rem; border-radius:1.1rem; color:#fffef8; background:linear-gradient(115deg,#294536,#087f78); }
.member-change-page .mc-hero:after { content:""; position:absolute; width:12rem; height:12rem; right:3.5rem; top:-8rem; border:1px solid rgba(255,255,255,.18); border-radius:50%; box-shadow:0 0 0 1.4rem rgba(255,255,255,.05),0 0 0 2.8rem rgba(255,255,255,.035); }
.member-change-page .mc-eyebrow { color:#ffedaa; font-size:.75rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
.member-change-page .mc-hero h2 { color:#fffef8; margin:.3rem 0; font-size:1.45rem; font-weight:800; }
.member-change-page .mc-hero p { color:rgba(255,255,255,.82); margin:0; }
.member-change-page .mc-art { position:relative; z-index:1; display:grid; place-items:center; flex:none; width:5rem; height:5rem; border-radius:1.2rem; color:#6d5720; background:linear-gradient(145deg,#fff1b9,#e9d58a); font-size:2rem; transform:rotate(4deg); box-shadow:0 8px 20px rgba(0,0,0,.12); }
.member-change-page .mc-card { padding:clamp(1.1rem,2.5vw,1.7rem); border:1px solid #e5ece2; border-radius:1.1rem; background:rgba(255,254,248,.97); box-shadow:0 9px 26px rgba(35,51,75,.055); }
.member-change-page .mc-card h3 { color:var(--mc-ink); font-size:1.12rem; font-weight:800; margin:0 0 .35rem; }
.member-change-page .mc-muted { color:var(--mc-muted); line-height:1.6; }
.member-change-page .mc-current { display:flex; align-items:center; gap:.85rem; padding:.9rem 1rem; margin:1.1rem 0; border:1px solid #e5ece2; border-radius:.85rem; background:linear-gradient(135deg,#f8faf4,#edf4e9); }
.member-change-page .mc-current-icon { display:grid; place-items:center; flex:none; width:2.6rem; height:2.6rem; border-radius:.8rem; color:var(--mc-teal); background:#e0efe6; font-size:1.15rem; }
.member-change-page .form-label { color:var(--mc-ink); font-weight:700; }
.member-change-page .form-select,.member-change-page .form-control { border-color:#d8e2d6; border-radius:.7rem; padding:.72rem .85rem; }
.member-change-page .form-select:focus,.member-change-page .form-control:focus { border-color:#78b9ad; box-shadow:0 0 0 .2rem rgba(8,127,120,.12); }
.member-change-page .mc-note { display:flex; align-items:center; gap:.55rem; color:var(--mc-muted); font-size:.85rem; margin-top:.55rem; }
.member-change-page .mc-actions { display:flex; flex-wrap:wrap; align-items:center; gap:.65rem; margin-top:1.2rem; }
.member-change-page .mc-actions .btn { width:auto; border-radius:.7rem; padding:.62rem 1rem; font-weight:750; }
.member-change-page .btn-success { background:#087f78; border-color:#087f78; }
.member-change-page .btn-success:hover { background:#076b65; border-color:#076b65; }
.member-change-page .mc-tip { display:flex; gap:.7rem; align-items:flex-start; padding:.85rem 1rem; margin-top:1rem; border-radius:.8rem; color:#536b59; background:#f2f6eb; font-size:.88rem; }
.member-change-page .mc-quote { margin-top:1.15rem; padding:1rem 1.1rem; border:1px solid #e2ebdf; border-radius:.9rem; background:linear-gradient(135deg,#f8faf4,#f0f6ec); }
.member-change-page .mc-quote-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:.7rem; }
.member-change-page .mc-quote-head h4 { margin:0; color:var(--mc-ink); font-size:1rem; font-weight:800; }
.member-change-page .mc-period { display:flex; align-items:center; gap:.6rem; color:#526b59; font-size:.9rem; }
.member-change-page .mc-breakdown { width:100%; margin:.55rem 0 0; }
.member-change-page .mc-breakdown td { padding:.38rem 0; border:0; color:#586b5e; }
.member-change-page .mc-breakdown td:last-child { text-align:right; white-space:nowrap; font-weight:650; color:#294536; }
.member-change-page .mc-total { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding-top:.7rem; margin-top:.5rem; border-top:1px dashed #cbd9ca; color:#294536; font-weight:800; }
.member-change-page .mc-total strong { color:#087f78; font-size:1.25rem; }
@media(max-width:575.98px) { .member-change-page .mc-hero { align-items:flex-start; } .member-change-page .mc-art { width:3.8rem;height:3.8rem;font-size:1.5rem; } }
</style>

<div class="member-change-page">
    <?php if ($canRequest): ?>
        <section class="mc-hero" aria-label="Membership self-service">
            <div>
                <div class="mc-eyebrow"><i class="bi bi-stars me-1" aria-hidden="true"></i> MemberConnect · Self service</div>
                <h2><?= $mode === 'upgrade' ? 'Take the next step in your membership' : ($mode === 'renew_upgrade' ? 'Renew and move to a higher membership tier' : 'Continue your membership journey') ?></h2>
                <p><?= $mode === 'upgrade' ? 'Explore the next eligible membership grade.' : ($mode === 'renew_upgrade' ? 'Choose a higher tier and complete both changes in one payment.' : 'Renew your current membership for the next membership period.') ?></p>
            </div>
            <div class="mc-art" aria-hidden="true"><i class="bi <?= $mode === 'upgrade' ? 'bi-graph-up-arrow' : 'bi-calendar2-check' ?>"></i></div>
        </section>

        <section class="mc-card">
            <?php if (in_array($mode, ['upgrade', 'renew_upgrade'], true)): ?>
                <h3>Choose your new membership tier</h3>
                <p class="mc-muted mb-3"><?= $mode === 'renew_upgrade' ? 'Your renewal and upgrade will be processed together in one payment.' : 'Select a higher tier. Eligibility and the applicable upgrade fee will be handled through the existing approval workflow.' ?></p>
            <?php else: ?>
                <h3>Review your renewal details</h3>
                <p class="mc-muted mb-3">Your current membership tier is retained. Your next membership period begins the day after your current membership ends.</p>
            <?php endif; ?>

            <div class="mc-current">
                <span class="mc-current-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                <div><div class="small text-secondary">Current membership</div><strong><?= h($current['tier']) ?></strong></div>
                <span class="badge rounded-pill ms-auto" style="background:#e1f0e6;color:#286444"><?= h($status) ?></span>
            </div>

            <form method="post">
                <?php csrf_input(); ?>
                <input type="hidden" name="mode" value="<?= h($mode) ?>">
                <label class="form-label" for="category_id"><?= in_array($mode, ['upgrade', 'renew_upgrade'], true) ? 'Available higher membership tiers' : 'Membership tier' ?> <span class="text-danger">*</span></label>
                <?php if ($mode === 'renewal'): ?>
                    <select class="form-select" id="category_id_display" disabled aria-label="Current membership tier">
                        <option selected><?= h($current['tier']) ?></option>
                    </select>
                    <input type="hidden" id="category_id" name="category_id" value="<?= (int)$current['category_id'] ?>">
                    <div class="mc-note"><i class="bi bi-lock-fill" aria-hidden="true"></i> Your existing membership tier is fixed for renewal.</div>
                <?php else: ?>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Select a higher tier</option>
                        <?php foreach ($tiers as $tier): ?>
                            <option value="<?= (int)$tier['category_id'] ?>" data-tier-name="<?= h($tier['name']) ?>" data-new-fee="<?= h((string)$tier['new_membership_fee']) ?>" data-upgrade-fee="<?= $tier['upgrade_fee'] === null ? '' : h((string)$tier['upgrade_fee']) ?>" data-renewal-fee="<?= h((string)$tier['renewal_fee']) ?>" <?= $selected === (int)$tier['category_id'] ? 'selected' : '' ?>><?= h($tier['name']) ?> · <?= h(money($tier['new_membership_fee'])) ?> annual fee</option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <section class="mc-quote" aria-live="polite" id="membership-quote">
                    <div class="mc-quote-head">
                        <h4><i class="bi bi-receipt-cutoff me-1" aria-hidden="true"></i> <?= $mode === 'renewal' ? 'Renewal fee breakdown' : ($mode === 'renew_upgrade' ? 'Renewal &amp; upgrade fee breakdown' : 'Upgrade fee breakdown') ?></h4>
                        <span class="badge rounded-pill" style="background:#e1f0e6;color:#286444">Fee summary</span>
                    </div>
                    <div class="mc-period mb-2">
                        <i class="bi bi-calendar-range" aria-hidden="true"></i>
                        <?php if (in_array($mode, ['renewal', 'renew_upgrade'], true) && $periodStart && $periodEnd): ?>
                            <span>Next membership period: <strong><?= h(date_label($periodStart->format('Y-m-d')) . ' – ' . date_label($periodEnd->format('Y-m-d'))) ?></strong></span>
                        <?php elseif ($mode === 'upgrade' && $periodEnd): ?>
                            <span>Upgrade effective date: <strong>After approval</strong> · Membership valid until <strong><?= h(date_label($periodEnd->format('Y-m-d'))) ?></strong></span>
                        <?php endif; ?>
                    </div>
                    <div id="quote-lines">
                        <?php if ($previewBreakdown): ?>
                            <table class="table table-sm mc-breakdown mb-0"><tbody>
                                <?php foreach ($previewBreakdown as [$description, $amount]): ?>
                                    <tr><td><?= h($description) ?></td><td><?= h(money(ltrim($amount, '-'))) ?><?= str_starts_with($amount, '-') ? ' (deduction)' : '' ?></td></tr>
                                <?php endforeach; ?>
                            </tbody></table>
                            <div class="mc-total"><span>Total payable</span><strong><?= h(money($previewFee)) ?></strong></div>
                        <?php elseif (in_array($mode, ['upgrade', 'renew_upgrade'], true)): ?>
                            <p class="mc-muted mb-0">Select an eligible higher tier to view the complete fee breakdown.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <label class="form-label mt-3" for="note">Note for membership staff (optional)</label>
                <textarea id="note" name="note" class="form-control" rows="3" maxlength="255" placeholder="<?= $mode === 'upgrade' ? 'Add details about your qualifications or experience if relevant' : 'Add a note for membership staff if needed' ?>"><?= h(field($_POST, 'note')) ?></textarea>
                <div class="mc-note"><i class="bi bi-info-circle" aria-hidden="true"></i> <?= $mode === 'upgrade' ? 'You may include relevant qualification or experience details to support your upgrade.' : 'Your renewal will retain your current membership grade.' ?></div>

                <div class="mc-actions">
                    <button class="btn btn-success" type="submit"><i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i> <?= $mode === 'upgrade' ? 'Continue to Payment' : 'Continue to Payment' ?></button>
                    <a class="btn btn-outline-secondary" href="../memberships/membership_view.php"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> Cancel</a>
                </div>
                <?php if (in_array($mode, ['upgrade', 'renew_upgrade'], true)): ?>
                <script>
                (function () {
                    const select = document.getElementById('category_id');
                    const lines = document.getElementById('quote-lines');
                    if (!select || !lines) return;
                    const currentAnnual = <?= json_encode((float)$currentAnnualFee) ?>;
                    const combined = <?= $mode === 'renew_upgrade' ? 'true' : 'false' ?>;
                    const formatMoney = value => 'LKR ' + Number(value).toLocaleString('en-LK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    const escapeText = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
                    function renderQuote() {
                        const option = select.options[select.selectedIndex];
                        if (!option || !option.value) {
                            lines.innerHTML = '<p class="mc-muted mb-0">Select an eligible higher tier to view its upgrade fee and price breakdown.</p>';
                            return;
                        }
                        const tierName = option.dataset.tierName || option.textContent.trim();
                        const newAnnual = Number(option.dataset.newFee || 0);
                        const configuredUpgrade = option.dataset.upgradeFee;
                        let amount, upgradeAmount, rows;
                        if (configuredUpgrade !== '') {
                            upgradeAmount = Number(configuredUpgrade);
                            rows = '<tr><td>Upgrade fee · ' + escapeText(tierName) + '</td><td>' + formatMoney(upgradeAmount) + '</td></tr>'; 
                        } else {
                            upgradeAmount = Math.max(0, newAnnual - currentAnnual);
                            rows = '<tr><td>Upgrade fee difference</td><td>' + formatMoney(upgradeAmount) + '</td></tr>';
                        }
                        if (combined) {
                            const renewalAmount = Number(option.dataset.renewalFee || 0);
                            rows += '<tr><td>Renewal fee · ' + escapeText(tierName) + '</td><td>' + formatMoney(renewalAmount) + '</td></tr>';
                            amount = upgradeAmount + renewalAmount;
                        } else {
                            amount = upgradeAmount;
                        }
                        lines.innerHTML = '<table class="table table-sm mc-breakdown mb-0"><tbody>' + rows + '</tbody></table>'
                            + '<div class="mc-total"><span>Total payable</span><strong>' + formatMoney(amount) + '</strong></div>';
                    }
                    select.addEventListener('change', renderQuote);
                    renderQuote();
                }());
                </script>
                <?php endif; ?>
            </form>
            <div class="mc-tip"><i class="bi bi-shield-check fs-5" aria-hidden="true"></i><span>Payment and membership changes will follow the existing staff review and approval process.</span></div>
        </section>
    <?php else: ?>
        <section class="mc-card">
            <div class="d-flex align-items-center gap-3 mb-2"><span class="mc-current-icon"><i class="bi bi-calendar-x" aria-hidden="true"></i></span><h3 class="mb-0">Membership change unavailable</h3></div>
            <p class="mc-muted mb-3">Same-tier renewal is available while Expiring or during the 14-day Grace period. Renew & Upgrade is available while Expiring, and a standalone upgrade is available while Active. No new request can be submitted while another request is pending.</p>
            <a class="btn btn-outline-success" href="../memberships/membership_view.php"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to membership</a>
        </section>
    <?php endif; ?>
</div>
<?php workspace_end(); ?>
