<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = current_account($conn);
$role = (int)($account['role_id'] ?? 0);
$canManage = $role === MANAGER;
$canApply = in_array($role, [NON_MEMBER, MEMBER], true);
$search = mb_substr(field($_GET, 'q'), 0, 100);
$status = $canManage ? field($_GET, 'status') : 'active';
$statusOptions = ['all' => 'All statuses', 'active' => 'Active', 'inactive' => 'Deleted'];
if (!isset($statusOptions[$status])) {
    $status = 'all';
}

$like = '%' . $search . '%';
$order = $canManage ? 'category_no' : 'tier_rank, name';
$categories = $conn->execute_query(
    "SELECT category_id, category_no, name, new_membership_fee, joining_fee, renewal_fee, upgrade_fee,
            eligibility_notes, evidence_required, is_active
     FROM membership_category
     WHERE (? = 'all' OR is_active = ?)
       AND (? = '' OR name LIKE ? OR eligibility_notes LIKE ? OR CAST(category_no AS CHAR) LIKE ?)
     ORDER BY $order",
    [$status, (int)($status === 'active'), $search, $like, $like, $like]
)->fetch_all(MYSQLI_ASSOC);

$tierIcons = [
    'student' => 'mortarboard-fill',
    'affiliate' => 'people-fill',
    'associate' => 'briefcase-fill',
    'member' => 'patch-check-fill',
    'fellow' => 'trophy-fill',
];
$hasFilters = $search !== '' || ($canManage && $status !== 'all');

workspace_start('Membership tiers', $account, 'membership_tier/category_list.php', showHeading: false);
?>
<section class="workspace-hero" aria-labelledby="tier-title">
    <div>
        <h1 id="tier-title">Membership tiers</h1>
        <p><?= $canManage ? 'Manage fees and eligibility for each membership tier.' : 'Compare fees and find the tier that fits your qualifications and experience.' ?></p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn-gold px-3 flex-shrink-0" href="create_category.php">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Create Category
        </a>
    <?php endif; ?>
</section>

<section class="workspace-panel" aria-label="Filter membership tiers">
    <form action="category_list.php" method="get" class="row g-3 align-items-end">
        <div class="col-sm">
            <label for="q" class="form-label">Search tiers</label>
            <input type="search" id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100"
                   placeholder="<?= $canManage ? 'Name, number or keyword' : 'Name or keyword' ?>">
        </div>
        <?php if ($canManage): ?>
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
            <?php if ($hasFilters): ?><a class="btn btn-outline-success" href="category_list.php">Clear</a><?php endif; ?>
        </div>
    </form>
</section>

<section aria-labelledby="tier-results-heading">
    <h2 id="tier-results-heading" class="mb-3">
        <?= count($categories) ?> <?= count($categories) === 1 ? 'tier' : 'tiers' ?>
    </h2>
    <?php if (!$categories): ?>
        <div class="workspace-empty">
            <i class="bi bi-award" aria-hidden="true"></i>
            <p><?= $hasFilters ? 'No tiers match these filters.' : 'There are no tiers to show yet.' ?></p>
        </div>
    <?php else: ?>
        <div class="tier-grid<?= count($categories) === 1 ? ' tier-grid-single' : '' ?>">
            <?php foreach ($categories as $category): ?>
                <?php
                $icon = $tierIcons[mb_strtolower($category['name'])] ?? 'award-fill';
                $active = (bool)$category['is_active'];
                $number = (int)$category['category_no'];
                ?>
                <article class="workspace-panel tier-card">
                    <div class="tier-card-content">
                        <header class="tier-card-heading">
                            <span class="workspace-icon workspace-icon-gold"><i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i></span>
                            <div class="me-auto">
                                <h3><?= h($category['name']) ?></h3>
                                <?php if ($canManage): ?><small class="text-secondary">Category <?= $number ?></small><?php endif; ?>
                            </div>
                            <?php if ($canManage) state_badge($active ? 'Active' : 'Deleted'); ?>
                        </header>
                        <?php if ($category['eligibility_notes'] !== ''): ?>
                            <p class="tier-eligibility"><?= h($category['eligibility_notes']) ?></p>
                        <?php endif; ?>
                        <p class="tier-evidence">
                            <i class="bi bi-file-earmark-check me-1" aria-hidden="true"></i>
                            <?= $category['evidence_required'] ? 'Evidence required' : 'Evidence optional' ?>
                        </p>
                    </div>

                    <div class="tier-card-pricing">
                        <dl class="tier-price">
                            <dt>New membership fee</dt>
                            <dd><?= h(money($category['new_membership_fee'])) ?></dd>
                        </dl>
                        <dl class="tier-other-fees">
                            <div><dt>Joining fee</dt><dd><?= h(money($category['joining_fee'])) ?></dd></div>
                            <div><dt>Renewal fee</dt><dd><?= h(money($category['renewal_fee'])) ?></dd></div>
                            <div><dt>Upgrade fee</dt><dd><?= $category['upgrade_fee'] === null ? 'Fee difference' : h(money($category['upgrade_fee'])) ?></dd></div>
                        </dl>
                    </div>

                    <?php if ($canManage || $canApply): ?>
                        <footer class="tier-card-actions">
                            <?php if ($canManage): ?>
                                <a class="btn btn-sm btn-success" href="category_view.php?category_no=<?= $number ?>">View details</a>
                                <a class="btn btn-sm btn-outline-success" href="update_category.php?category_no=<?= $number ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-secondary" href="delete_category.php?category_no=<?= $number ?>"><?= $active ? 'Delete' : 'Restore' ?></a>
                            <?php else: ?>
                                <a class="btn btn-sm btn-success" href="../membership_application/application.php?tier_id=<?= h($category['category_id']) ?>">Apply for this tier</a>
                            <?php endif; ?>
                        </footer>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>
