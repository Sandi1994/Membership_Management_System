<?php

require_once __DIR__ . '/template_store.php';

$account = require_account($conn, '../', [MANAGER]);
$template = find_template($conn);
$id = (int)$template['et_id'];
$active = (bool)$template['is_active'];
$isDeleted = !$active;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = field($_POST, 'action');
        if (!in_array($action, ['delete', 'restore'], true)) {
            throw new DomainException('Choose a valid delete action.');
        }
        $restore = $action === 'restore';
        $managerId = (int)$account['user_id'];
        transaction($conn, function () use ($conn, $id, $restore, $managerId): void {
            $isActive = $restore ? 1 : 0;
            $conn->execute_query('UPDATE email_template SET is_active = ? WHERE et_id = ? AND is_active <> ?', [$isActive, $id, $isActive]);
            if ($conn->affected_rows) {
                audit($conn, $managerId, $managerId, $restore ? 'Email template restored' : 'Email template soft-deleted',
                    'email_template', $id, $restore ? 'Deleted' : 'Active', $restore ? 'Active' : 'Deleted');
            }
        });
        flash_redirect('template_view.php?id=' . $id, $restore ? 'Email template restored.' : 'Email template deleted. It remains available for restoration.');
    } catch (Throwable $failure) {
        $error = template_write_error($failure);
    }
}
workspace_start($isDeleted ? 'Delete email template' : 'Restore email template', $account, 'email__templates/template_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($template['et_title']) ?></h2>
    <p><?= $active ? 'This soft delete removes the template from use while keeping it and its email history for restoration.' : 'Restoring makes this template available for future emails again.' ?></p>
    <form method="post">
        <?php csrf_input(); ?>
        <button class="btn <?= $active ? 'btn-outline-danger' : 'btn-success' ?>" name="action" value="<?= $active ? 'delete' : 'restore' ?>" type="submit">
            <?= $active ? 'Delete template' : 'Restore template' ?>
        </button>
        <a class="btn btn-outline-success" href="template_view.php?id=<?= $id ?>">Back</a>
    </form>
</section>
<?php workspace_end(); ?>

