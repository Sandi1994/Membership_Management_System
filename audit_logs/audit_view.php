<?php

require_once __DIR__ . '/../includes/audit.php';

$account = require_account($conn, '../', [MANAGER]);
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX) ?? 0;

if ($id > 0) {
    $record = audit_log_entry($conn, $id);
    workspace_start('Audit entry #' . $id, $account, 'audit_logs/audit_view.php');
    ?>
    <section class="workspace-panel">
        <h2><?= h($record['action']) ?></h2>
        <dl class="row">
            <dt class="col-sm-4">Logged</dt><dd class="col-sm-8"><?= h($record['logged_at'] . ' · ' . $record['actor_name']) ?></dd>
            <dt class="col-sm-4">User number</dt><dd class="col-sm-8"><?= h($record['user_no'] ?? '—') ?></dd>
            <dt class="col-sm-4">Record</dt><dd class="col-sm-8"><?= h($record['entity_name'] . ' #' . $record['entity_id']) ?></dd>
            <dt class="col-sm-4">Change</dt><dd class="col-sm-8"><?= h(($record['old_value'] ?? '—') . ' → ' . ($record['new_value'] ?? '—')) ?></dd>
            <?php if ($record['deleted_at']): ?>
                <dt class="col-sm-4">Deleted from current log</dt><dd class="col-sm-8"><?= h($record['deleted_at'] . ' · ' . ($record['deleter_name'] ?? 'Unknown manager')) ?></dd>
            <?php endif; ?>
        </dl>
        <h2>Manager note</h2>
        <p class="timeline-note"><?= h($record['manager_note'] ?: 'No note attached.') ?></p>
        <?php if ($record['note_updated_at']): ?><p class="small">Last changed <?= h($record['note_updated_at'] . ' · ' . ($record['editor_name'] ?? 'Unknown manager')) ?></p><?php endif; ?>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-success" href="audit_update.php?id=<?= h($id) ?>">Update note</a>
            <a class="btn btn-outline-danger" href="audit_delete.php?id=<?= h($id) ?>"><?= $record['deleted_at'] ? 'Restore entry' : 'Delete entry' ?></a>
            <a class="btn btn-outline-success" href="audit_view.php<?= $record['deleted_at'] ? '?deleted=1' : '' ?>">Back to audit log</a>
        </div>
    </section>
    <?php
    workspace_end();
    exit;
}

$showDeleted = field($_GET, 'deleted') === '1';
$page = whole_number(field($_GET, 'page'), 1, 100000) ?? 1;
$deletionCondition = $showDeleted ? 'a.deleted_at IS NOT NULL' : 'a.deleted_at IS NULL';
$rows = $conn->execute_query(
    "SELECT a.*,
            COALESCE(a.actor_name_snapshot, CONCAT(actor.f_name, ' ', actor.l_name), 'Deleted account') AS actor_name,
            COALESCE(a.subject_user_no_snapshot, subject.user_no) AS user_no
     FROM audit_log a LEFT JOIN users actor ON actor.user_id = a.logged_by
     LEFT JOIN users subject ON subject.user_id = a.user_id
     WHERE $deletionCondition ORDER BY a.log_id DESC LIMIT 51 OFFSET ?",
    [($page - 1) * 50]
)->fetch_all(MYSQLI_ASSOC);
workspace_start($showDeleted ? 'Deleted audit entries' : 'Audit log', $account, 'audit_logs/audit_view.php');
?>
<section class="workspace-panel">
    <div class="d-flex gap-2 flex-wrap mb-3">
        <a class="btn btn-success" href="audit_create.php">Add an audit note</a>
        <a class="btn btn-outline-success" href="<?= $showDeleted ? 'audit_view.php' : 'audit_view.php?deleted=1' ?>"><?= $showDeleted ? 'View current log' : 'View deleted' ?></a>
    </div>
    <?php if (!$rows): ?><p class="mb-0 text-secondary">No entries on this page.</p><?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Date and time</th><th>Actor</th><th>User no.</th><th>Action</th><th>Record</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($rows, 0, 50) as $row): ?>
                    <tr>
                        <td><?= h($row['logged_at']) ?></td><td><?= h($row['actor_name']) ?></td><td><?= h($row['user_no'] ?? '—') ?></td>
                        <td><a href="audit_view.php?id=<?= h($row['log_id']) ?>"><?= h($row['action']) ?></a></td>
                        <td><?= h(str_replace('_', ' ', $row['entity_name']) . ' #' . $row['entity_id']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <nav class="d-flex gap-2 mt-3" aria-label="Audit log pages">
        <?php if ($page > 1): ?><a href="?deleted=<?= (int)$showDeleted ?>&amp;page=<?= $page - 1 ?>" class="btn btn-sm btn-outline-success">Previous</a><?php endif; ?>
        <?php if (count($rows) > 50): ?><a href="?deleted=<?= (int)$showDeleted ?>&amp;page=<?= $page + 1 ?>" class="btn btn-sm btn-outline-success">Next</a><?php endif; ?>
    </nav>
</section>
<?php workspace_end(); ?>
