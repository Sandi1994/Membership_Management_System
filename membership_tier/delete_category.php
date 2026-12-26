<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/membership.php';

$manager = require_account($conn, '../', [MANAGER]);
$number = whole_number(field($_GET, 'category_no'), 1, PHP_INT_MAX);
$category = $number ? category_by_number($conn, $number) : null;
if (!$category) {
    http_response_code(404);
    exit('Category unavailable.');
}
$error = '';
$isDeleted = (bool)$category['is_deleted'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = field($_POST, 'action');
        if (!in_array($action, ['delete', 'restore'], true)) {
            throw new DomainException('Choose a valid delete action.');
        }
        $restore = $action === 'restore';
        transaction($conn, function () use ($conn, $category, $manager, $restore): void {
            if ($restore) {
                $conn->execute_query(
                    'UPDATE membership_category SET is_deleted = 0, is_active = 1 WHERE category_id = ? AND is_deleted = 1',
                    [$category['category_id']]
                );
            } else {
                $conn->execute_query(
                    'UPDATE membership_category SET is_deleted = 1, is_active = 0 WHERE category_id = ? AND is_deleted = 0',
                    [$category['category_id']]
                );
            }
            if ($conn->affected_rows) {
                $before = $restore ? 'Deleted / Inactive' : ((bool)$category['is_active'] ? 'Active' : 'Inactive');
                $after = $restore ? 'Active (restored)' : 'Deleted / Inactive';
                audit($conn, (int)$manager['user_id'], (int)$manager['user_id'],
                    $restore ? 'Tier restored and activated' : 'Tier deleted and deactivated',
                    'membership_category', (int)$category['category_id'], $before, $after);
            }
        });
        $message = $restore
            ? 'Category restored and set to Active. It is available to applicants again.'
            : 'Category deleted and made inactive. It remains available for restoration.';
        flash_redirect('category_view.php?category_no=' . $number, $message);
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start($isDeleted ? 'Restore category' : 'Delete category', $manager, 'membership_tier/category_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($category['name']) ?></h2>
    <p><?= $isDeleted ? 'Restore clears the deleted flag and sets this tier to Active, making it available to applicants again. You can edit it after restoring.' : 'Deleting marks this tier as deleted and inactive, so applicants cannot select it. Existing records remain available, and a manager can restore it later.' ?></p>
    <form method="post">
        <?php csrf_input(); ?>
        <button type="submit" class="btn <?= $isDeleted ? 'btn-success' : 'btn-outline-danger' ?>"
                name="action" value="<?= $isDeleted ? 'restore' : 'delete' ?>"><?= $isDeleted ? 'Restore category' : 'Delete category' ?></button>
        <a class="btn btn-outline-success" href="category_view.php?category_no=<?= $number ?>">Back</a>
    </form>
</section>
<?php workspace_end(); ?>

