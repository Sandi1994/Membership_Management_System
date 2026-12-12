<?php

require_once __DIR__ . '/audit_store.php';

$account = require_account($conn, '../', [MANAGER]);
$record = log_entry($conn);
$id = (int)$record['log_id'];
$manager = (int)$account['user_id'];
$isDeleted = (bool)$record['deleted_at'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = field($_POST, 'action');
        if (!in_array($action, ['delete', 'restore'], true)) {
            throw new DomainException('Choose a valid delete action.');
        }
        $restore = $action === 'restore';
        transaction($conn, function () use ($conn, $id, $manager, $restore, $record): void {
            if ($restore) {
                $conn->execute_query('UPDATE audit_log SET deleted_at = NULL, deleted_by = NULL WHERE log_id = ? AND deleted_at IS NOT NULL', [$id]);
            } else {
                $conn->execute_query('UPDATE audit_log SET deleted_at = NOW(), deleted_by = ? WHERE log_id = ? AND deleted_at IS NULL', [$manager, $id]);
            }
            if ($conn->affected_rows) {
                audit($conn, (int)$record['user_id'], $manager, $restore ? 'Audit entry restored' : 'Audit entry soft-deleted',
                    'audit_log', $id, $restore ? 'Deleted' : 'Current', $restore ? 'Current' : 'Deleted');
            }
        });
        flash_redirect('audit_view.php?id=' . $id, $restore ? 'Audit entry restored.' : 'Audit entry deleted. It remains available for restoration.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start($isDeleted ? 'Restore audit entry' : 'Delete audit entry', $account, 'audit_logs/audit_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <p>Entry #<?= $id ?> · <?= h($record['action']) ?></p>
    <form method="post">
        <?php csrf_input(); ?>
        <button class="btn <?= $isDeleted ? 'btn-success' : 'btn-outline-danger' ?>" type="submit"
                name="action" value="<?= $isDeleted ? 'restore' : 'delete' ?>"><?= $isDeleted ? 'Restore entry' : 'Delete entry' ?></button>
        <a class="btn btn-outline-success" href="audit_view.php?id=<?= $id ?>">Back</a>
    </form>
</section>
<?php workspace_end(); ?>

