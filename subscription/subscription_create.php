<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$id = (int)$account['user_id'];
$terms = membership_terms($conn, member_record($conn, $id));
$current = $terms['current'];
$status = membership_status($current, settings($conn));
$mode = strtolower(trim((string)($_GET['mode'] ?? $_POST['mode'] ?? 'renewal')));
if (!in_array($mode, ['renewal', 'upgrade'], true)) {
    $mode = 'renewal';
}

// Self-service changes are available only during the Expiring period.
$canRequest = $current && $status === 'Expiring'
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
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        if (!$canRequest) {
            throw new DomainException('Renewal or upgrade is available only while your membership is Expiring and no other request is pending.');
        }
        if ($mode === 'renewal') {
            $selected = (int)$current['category_id'];
        } elseif (!$selected || !in_array($selected, array_map(static fn(array $tier): int => (int)$tier['category_id'], $tiers), true)) {
            throw new DomainException('Please select an eligible higher membership tier.');
        }

        $new = start_membership_change($conn, $id, $selected, field($_POST, 'note'));
        $record = subscription_record($conn, $new);
        $label = $record['s_type'] === 'Upgrade' ? 'Upgrade' : 'Renewal';
        flash_redirect('subscription_view.php?id=' . $new, "$label request created. You can now continue with payment.");
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

$pageTitle = $mode === 'upgrade' ? 'Upgrade membership' : 'Renew membership';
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
@media(max-width:575.98px) { .member-change-page .mc-hero { align-items:flex-start; } .member-change-page .mc-art { width:3.8rem;height:3.8rem;font-size:1.5rem; } }
</style>

<div class="member-change-page">
    <?php if ($canRequest): ?>
        <section class="mc-hero" aria-label="Membership self-service">
            <div>
                <div class="mc-eyebrow"><i class="bi bi-stars me-1" aria-hidden="true"></i> MemberConnect · Self service</div>
                <h2><?= $mode === 'upgrade' ? 'Take the next step in your membership' : 'Continue your membership journey' ?></h2>
                <p><?= $mode === 'upgrade' ? 'Explore the next eligible membership grade.' : 'Renew your current membership for the next membership period.' ?></p>
            </div>
            <div class="mc-art" aria-hidden="true"><i class="bi <?= $mode === 'upgrade' ? 'bi-graph-up-arrow' : 'bi-calendar2-check' ?>"></i></div>
        </section>

        <section class="mc-card">
            <?php if ($mode === 'upgrade'): ?>
                <h3>Choose your new membership tier</h3>
                <p class="mc-muted mb-3">Select a higher tier. Eligibility and the applicable upgrade fee will be handled through the existing approval workflow.</p>
            <?php else: ?>
                <h3>Review your renewal details</h3>
                <p class="mc-muted mb-3">Your current membership tier is retained. Your next membership period begins the day after your current membership ends.</p>
            <?php endif; ?>

            <div class="mc-current">
                <span class="mc-current-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                <div><div class="small text-secondary">Current membership</div><strong><?= h($current['tier']) ?></strong></div>
                <span class="badge rounded-pill ms-auto" style="background:#e1f0e6;color:#286444">Expiring</span>
            </div>

            <form method="post">
                <?php csrf_input(); ?>
                <input type="hidden" name="mode" value="<?= h($mode) ?>">
                <label class="form-label" for="category_id"><?= $mode === 'upgrade' ? 'Available higher membership tiers' : 'Membership tier' ?> <span class="text-danger">*</span></label>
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
                            <option value="<?= (int)$tier['category_id'] ?>" <?= $selected === (int)$tier['category_id'] ? 'selected' : '' ?>><?= h($tier['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <label class="form-label mt-3" for="note">Note for membership staff (optional)</label>
                <textarea id="note" name="note" class="form-control" rows="3" maxlength="255" placeholder="<?= $mode === 'upgrade' ? 'Add details about your qualifications or experience if relevant' : 'Add a note for membership staff if needed' ?>"><?= h(field($_POST, 'note')) ?></textarea>
                <div class="mc-note"><i class="bi bi-info-circle" aria-hidden="true"></i> <?= $mode === 'upgrade' ? 'You may include relevant qualification or experience details to support your upgrade.' : 'Your renewal will retain your current membership grade.' ?></div>

                <div class="mc-actions">
                    <button class="btn btn-success" type="submit"><i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i> <?= $mode === 'upgrade' ? 'Continue to Payment' : 'Continue to Payment' ?></button>
                    <a class="btn btn-outline-secondary" href="../memberships/membership_view.php"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> Cancel</a>
                </div>
            </form>
            <div class="mc-tip"><i class="bi bi-shield-check fs-5" aria-hidden="true"></i><span>Payment and membership changes will follow the existing staff review and approval process.</span></div>
        </section>
    <?php else: ?>
        <section class="mc-card">
            <div class="d-flex align-items-center gap-3 mb-2"><span class="mc-current-icon"><i class="bi bi-calendar-x" aria-hidden="true"></i></span><h3 class="mb-0">Membership change unavailable</h3></div>
            <p class="mc-muted mb-3">Renewal and upgrade are available only while your membership is Expiring and when no other membership request is pending.</p>
            <a class="btn btn-outline-success" href="../memberships/membership_view.php"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to membership</a>
        </section>
    <?php endif; ?>
</div>
<?php workspace_end(); ?>
