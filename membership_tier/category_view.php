<?php

require_once __DIR__ . '/category_store.php';
require_once __DIR__ . '/../includes/workspace.php';

$manager = require_account($conn, '../', [MANAGER]);
$categoryNo = whole_number(field($_GET, 'category_no'), 1, PHP_INT_MAX);
if (!$categoryNo) {
    header('Location: category_list.php');
    exit;
}
$category = category_by_number($conn, $categoryNo);
if (!$category) {
    http_response_code(404);
    exit('Category unavailable.');
}

workspace_start($category['name'], $manager, 'membership_tier/category_list.php',
    description: 'Membership tier details and pricing.');
?>
<section class="workspace-panel">
    <div class="workspace-panel-heading">
        <div class="d-flex gap-3 align-items-center">
            <span class="workspace-icon workspace-icon-gold"><i class="bi bi-award" aria-hidden="true"></i></span>
            <div><h2>Category <?= $categoryNo ?></h2><p>Upgrade rank <?= h($category['tier_rank']) ?></p></div>
        </div>
        <?php state_badge($category['is_active'] ? 'Active' : 'Deleted'); ?>
    </div>
    <dl class="workspace-details">
        <div><dt>New membership fee</dt><dd><?= h(money($category['new_membership_fee'])) ?></dd></div>
        <div><dt>Joining fee</dt><dd><?= h(money($category['joining_fee'])) ?></dd></div>
        <div><dt>Renewal fee</dt><dd><?= h(money($category['renewal_fee'])) ?></dd></div>
        <div><dt>Upgrade fee</dt><dd><?= $category['upgrade_fee'] === null ? 'Fee difference' : h(money($category['upgrade_fee'])) ?></dd></div>
    </dl>
</section>

<section class="workspace-panel">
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
    <a class="btn btn-outline-success" href="category_list.php"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Membership tiers</a>
    <a class="btn btn-success" href="update_category.php?category_no=<?= $categoryNo ?>"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit tier</a>
    <a class="btn btn-outline-secondary" href="delete_category.php?category_no=<?= $categoryNo ?>"><?= $category['is_active'] ? 'Delete tier' : 'Restore tier' ?></a>
</div>
<?php workspace_end(); ?>
