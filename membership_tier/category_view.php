<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/membership.php';

$account = current_account($conn);
$role = (int)($account['role_id'] ?? 0);
$canManage = $role === MANAGER;
$canViewInactive = in_array($role, [MANAGER, STAFF], true);
$canApply = in_array($role, [NON_MEMBER, MEMBER], true);
$showDetails = array_key_exists('category_no', $_GET);

if ($showDetails) {
    $categoryNo = whole_number(field($_GET, 'category_no'), 1, PHP_INT_MAX);
    $category = $categoryNo ? category_by_number($conn, $categoryNo) : null;
    if (!$category || (!$canViewInactive && (!(bool)$category['is_active'] || (bool)$category['is_deleted']))) {
        http_response_code(404);
        exit('Category unavailable.');
    }
    workspace_start($category['name'], $account, 'membership_tier/category_view.php',
        description: 'Membership tier details, fees, and eligibility.');
    ?>
    <section class="workspace-panel tier-detail-panel">
        <div class="workspace-panel-heading">
            <div class="d-flex gap-3 align-items-center">
                <span class="workspace-icon workspace-icon-gold"><i class="bi bi-award" aria-hidden="true"></i></span>
                <div><h2>Tier <?= (int)$category['category_no'] ?></h2><p>Upgrade rank <?= h($category['tier_rank']) ?></p></div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($category['is_deleted']): ?>
                    <?php state_badge('Deleted'); state_badge($category['is_active'] ? 'Active' : 'Inactive'); ?>
                <?php else: ?>
                    <?php state_badge($category['is_active'] ? 'Active' : 'Inactive'); ?>
                <?php endif; ?>
            </div>
        </div>
        <dl class="workspace-details">
            <div><dt>New membership fee</dt><dd><?= h(money($category['new_membership_fee'])) ?></dd></div>
            <div><dt>Joining fee</dt><dd><?= h(money($category['joining_fee'])) ?></dd></div>
            <div><dt>Renewal fee</dt><dd><?= h(money($category['renewal_fee'])) ?></dd></div>
            <div><dt>Upgrade fee</dt><dd><?= $category['upgrade_fee'] === null ? 'Fee difference' : h(money($category['upgrade_fee'])) ?></dd></div>
        </dl>
    </section>

    <section class="workspace-panel tier-detail-panel">
        <div class="workspace-panel-heading"><h2>Eligibility</h2></div>
        <?php if ($category['eligibility_notes'] !== ''): ?>
            <p class="timeline-note text-secondary"><?= h($category['eligibility_notes']) ?></p>
        <?php endif; ?>
        <dl class="workspace-details">
            <div><dt>Required background</dt><dd><?= h(TRACKS[$category['required_track']] ?? 'Any background') ?></dd></div>
            <div><dt>Minimum qualification</dt><dd><?= h(QUALIFICATIONS[$category['min_qualification']] ?? '—') ?></dd></div>
            <div><dt>Minimum experience</dt><dd><?= h($category['min_years']) ?> years</dd></div>
            <div><dt>Supporting evidence</dt><dd><?= $category['evidence_required'] ? 'Required' : 'Optional' ?></dd></div>
        </dl>
    </section>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-success" href="category_view.php"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Membership tiers</a>
        <?php if ($canManage): ?>
            <?php if ($category['is_deleted']): ?>
                <a class="btn btn-outline-secondary" href="delete_category.php?category_no=<?= (int)$category['category_no'] ?>">Restore tier</a>
            <?php else: ?>
                <a class="btn btn-success" href="update_category.php?category_no=<?= (int)$category['category_no'] ?>"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit tier</a>
                <a class="btn btn-outline-secondary" href="delete_category.php?category_no=<?= (int)$category['category_no'] ?>">Delete tier</a>
            <?php endif; ?>
        <?php elseif ($canApply): ?>
            <a class="btn btn-success" href="../membership_application/application.php?tier_id=<?= (int)$category['category_id'] ?>">Apply for this tier</a>
        <?php endif; ?>
    </div>
    <?php
    workspace_end();
    exit;
}

$search = mb_substr(field($_GET, 'q'), 0, 100);
$status = $canViewInactive ? field($_GET, 'status') : 'active';
$statusOptions = ['active' => 'Active', 'inactive' => 'Inactive'];
if (!isset($statusOptions[$status])) {
    $status = 'active';
}
$like = '%' . $search . '%';
$order = $canManage ? 'category_no' : 'tier_rank, name';
$categories = $conn->execute_query(
    "SELECT category_id, category_no, name, new_membership_fee, joining_fee, renewal_fee, upgrade_fee,
            eligibility_notes, evidence_required, is_active, is_deleted
     FROM membership_category
     WHERE ((? = 'active' AND is_active = 1 AND is_deleted = 0)
         OR (? = 'inactive' AND is_active = 0))
       AND (? = '' OR name LIKE ? OR eligibility_notes LIKE ? OR CAST(category_no AS CHAR) LIKE ?)
     ORDER BY $order",
    [$status, $status, $search, $like, $like, $like]
)->fetch_all(MYSQLI_ASSOC);
$tierIcons = [
    'student' => 'mortarboard-fill',
    'affiliate' => 'people-fill',
    'associate' => 'briefcase-fill',
    'member' => 'patch-check-fill',
    'fellow' => 'trophy-fill',
];
$hasFilters = $search !== '' || ($canViewInactive && $status !== 'active');
workspace_start('Membership tiers', $account, 'membership_tier/category_view.php', showHeading: false);
?>
<section class="workspace-hero tier-directory-hero" aria-labelledby="tier-title">
    <div>
        <p class="tier-hero-kicker"><i class="bi bi-stars" aria-hidden="true"></i> Find the right membership</p>
        <h1 id="tier-title">Membership tiers</h1>
        <p><?= $canManage ? 'Manage tier fees, availability, and eligibility requirements.' : 'Compare membership fees and eligibility requirements to find the tier that fits.' ?></p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn-gold px-3 flex-shrink-0" href="create_category.php"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Create tier</a>
    <?php endif; ?>
</section>

<section class="workspace-panel tier-filter-panel" aria-label="Filter membership tiers">
    <div class="workspace-panel-heading"><div><h2><i class="bi bi-search me-2" aria-hidden="true"></i>Find a tier</h2><p>Search by tier name, number, or eligibility keyword.</p></div></div>
    <form action="category_view.php" method="get" class="row g-3 align-items-end">
        <div class="col-sm">
            <label for="q" class="form-label">Search tiers</label>
            <input type="search" id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100"
                   placeholder="<?= $canViewInactive ? 'Name, number or keyword' : 'Name or keyword' ?>">
        </div>
        <?php if ($canViewInactive): ?>
            <div class="col-sm-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach ($statusOptions as $value => $label): ?>
                        <option value="<?= h($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-sm-auto d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-success"><i class="bi bi-search me-1" aria-hidden="true"></i> Search</button>
            <?php if ($hasFilters): ?><a class="btn btn-outline-success" href="category_view.php">Clear</a><?php endif; ?>
        </div>
    </form>
</section>

<section aria-labelledby="tier-results-heading">
    <div class="tier-results-heading"><div><p class="tier-section-kicker">DIRECTORY</p><h2 id="tier-results-heading">Available membership options</h2></div><span class="tier-count"><?= count($categories) ?> <?= count($categories) === 1 ? 'tier' : 'tiers' ?></span></div>
    <?php if (!$categories): ?>
        <div class="workspace-empty"><i class="bi bi-award" aria-hidden="true"></i><p><?= $hasFilters ? 'No tiers match these filters.' : 'There are no tiers to show yet.' ?></p></div>
    <?php else: ?>
        <div class="tier-grid<?= count($categories) === 1 ? ' tier-grid-single' : '' ?>">
            <?php foreach ($categories as $category): ?>
                <?php
                $icon = $tierIcons[mb_strtolower($category['name'])] ?? 'award-fill';
                $active = (bool)$category['is_active'];
                $deleted = (bool)$category['is_deleted'];
                $number = (int)$category['category_no'];
                ?>
                <article class="workspace-panel tier-card">
                    <div class="tier-card-content">
                        <header class="tier-card-heading">
                            <span class="workspace-icon workspace-icon-gold"><i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i></span>
                            <div class="me-auto"><h3><?= h($category['name']) ?></h3><?php if ($canManage): ?><small class="text-secondary">Category <?= $number ?></small><?php endif; ?></div>
                            <?php if ($canViewInactive): ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if ($deleted): ?>
                                        <?php state_badge('Deleted'); state_badge($active ? 'Active' : 'Inactive'); ?>
                                    <?php else: ?>
                                        <?php state_badge($active ? 'Active' : 'Inactive'); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </header>
                        <?php if ($category['eligibility_notes'] !== ''): ?><p class="tier-eligibility"><?= h($category['eligibility_notes']) ?></p><?php endif; ?>
                        <p class="tier-evidence"><i class="bi bi-file-earmark-check me-1" aria-hidden="true"></i><?= $category['evidence_required'] ? 'Evidence required' : 'Evidence optional' ?></p>
                    </div>
                    <div class="tier-card-pricing">
                        <dl class="tier-price"><dt>New membership fee</dt><dd><?= h(money($category['new_membership_fee'])) ?></dd></dl>
                        <dl class="tier-other-fees">
                            <div><dt>Joining fee</dt><dd><?= h(money($category['joining_fee'])) ?></dd></div>
                            <div><dt>Renewal fee</dt><dd><?= h(money($category['renewal_fee'])) ?></dd></div>
                            <div><dt>Upgrade fee</dt><dd><?= $category['upgrade_fee'] === null ? 'Fee difference' : h(money($category['upgrade_fee'])) ?></dd></div>
                        </dl>
                    </div>
                    <footer class="tier-card-actions">
                        <a class="btn btn-sm btn-outline-success" href="category_view.php?category_no=<?= $number ?>"><i class="bi bi-eye me-1" aria-hidden="true"></i> View details</a>
                        <?php if ($canManage): ?>
                            <?php if ($deleted): ?>
                                <a class="btn btn-sm btn-outline-secondary" href="delete_category.php?category_no=<?= $number ?>">Restore</a>
                            <?php else: ?>
                                <a class="btn btn-sm btn-success" href="update_category.php?category_no=<?= $number ?>">Update</a>
                                <a class="btn btn-sm btn-outline-secondary" href="delete_category.php?category_no=<?= $number ?>">Delete</a>
                            <?php endif; ?>
                        <?php elseif ($canApply && $active && !$deleted): ?>
                            <a class="btn btn-sm btn-success" href="../membership_application/application.php?tier_id=<?= (int)$category['category_id'] ?>">Apply</a>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
