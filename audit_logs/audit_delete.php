<?php

require_once __DIR__ . '/../includes/audit.php';

$account = require_account($conn, '../', [MANAGER]);
$record = audit_log_entry($conn, whole_number(field($_GET, 'id'), 1, PHP_INT_MAX) ?? 0);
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
                $conn->execute_query('UPDATE audit_log SET deleted_at = NULL, deleted_by = NULL, deleter_name_snapshot = NULL WHERE log_id = ? AND deleted_at IS NOT NULL', [$id]);
            } else {
                $conn->execute_query(
                    "UPDATE audit_log SET deleted_at = NOW(), deleted_by = ?,
                        deleter_name_snapshot = (SELECT CONCAT(f_name, ' ', l_name) FROM users WHERE user_id = ?)
                     WHERE log_id = ? AND deleted_at IS NULL", [$manager, $manager, $id]);
            }
            if ($conn->affected_rows) {
                audit($conn, (int)($record['user_id'] ?? $manager), $manager, $restore ? 'Audit entry restored' : 'Audit entry soft-deleted',
                    'audit_log', $id, $restore ? 'Deleted' : 'Current', $restore ? 'Current' : 'Deleted');
            }
        });
        flash_redirect('audit_view.php?id=' . $id, $restore ? 'Audit entry restored.' : 'Audit entry deleted. It remains available for restoration.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start($isDeleted ? 'Restore audit entry' : 'Delete audit entry', $account, 'audit_logs/audit_view.php');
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

