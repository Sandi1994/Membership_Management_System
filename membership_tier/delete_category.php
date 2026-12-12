<?php

require_once __DIR__ . '/category_store.php';
require_once __DIR__ . '/../includes/workspace.php';

$manager = require_account($conn, '../', [MANAGER]);
$number = whole_number(field($_GET, 'category_no'), 1, PHP_INT_MAX);
$category = $number ? category_by_number($conn, $number) : null;
if (!$category) {
    http_response_code(404);
    exit('Category unavailable.');
}
$error = '';
$isActive = (bool)$category['is_active'];
$isDeleted = !$isActive;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = field($_POST, 'action');
        if (!in_array($action, ['delete', 'restore'], true)) {
            throw new DomainException('Choose a valid delete action.');
        }
        $restore = $action === 'restore';
        transaction($conn, function () use ($conn, $category, $manager, $restore): void {
            $active = $restore ? 1 : 0;
            $conn->execute_query('UPDATE membership_category SET is_active = ? WHERE category_id = ? AND is_active <> ?',
                [$active, $category['category_id'], $active]);
            if ($conn->affected_rows) {
                audit($conn, (int)$manager['user_id'], (int)$manager['user_id'], $restore ? 'Tier restored' : 'Tier soft-deleted',
                    'membership_category', (int)$category['category_id'], $restore ? 'Deleted' : 'Active', $restore ? 'Active' : 'Deleted');
            }
        });
        flash_redirect('category_view.php?category_no=' . $number, $restore ? 'Category restored.' : 'Category deleted. It remains available for restoration.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start($isDeleted ? 'Delete category' : 'Restore category', $manager, 'membership_tier/category_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($category['name']) ?></h2>
    <p><?= $isActive ? 'This soft delete hides the category from applicants and keeps its existing records. A manager can restore it later.' : 'Restoring makes this category available to applicants again.' ?></p>
    <form method="post">
        <?php csrf_input(); ?>
        <button type="submit" class="btn <?= $isActive ? 'btn-outline-danger' : 'btn-success' ?>"
                name="action" value="<?= $isActive ? 'delete' : 'restore' ?>"><?= $isActive ? 'Delete category' : 'Restore category' ?></button>
        <a class="btn btn-outline-success" href="category_view.php?category_no=<?= $number ?>">Back</a>
    </form>
</section>
<?php workspace_end(); ?>

