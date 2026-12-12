<?php

require_once __DIR__ . '/audit_store.php';

$account = require_account($conn, '../', [MANAGER]);
$showDeleted = field($_GET, 'deleted') === '1';
$page = whole_number(field($_GET, 'page'), 1, 100000) ?? 1;
$deletionCondition = $showDeleted ? 'a.deleted_at IS NOT NULL' : 'a.deleted_at IS NULL';
$rows = $conn->execute_query(
    "SELECT a.*, CONCAT(actor.f_name, ' ', actor.l_name) AS actor_name, subject.user_no
     FROM audit_log a JOIN users actor ON actor.user_id = a.logged_by JOIN users subject ON subject.user_id = a.user_id
     WHERE $deletionCondition ORDER BY a.log_id DESC LIMIT 51 OFFSET ?",
    [($page - 1) * 50]
)->fetch_all(MYSQLI_ASSOC);
workspace_start($showDeleted ? 'Deleted audit entries' : 'Audit log', $account, 'audit_logs/audit_list.php');
?>
<section class="workspace-panel">
    <div class="d-flex gap-2 flex-wrap mb-3">
        <a class="btn btn-success" href="audit_create.php">Add an audit note</a>
        <a class="btn btn-outline-success" href="<?= $showDeleted ? 'audit_list.php' : '?deleted=1' ?>"><?= $showDeleted ? 'View current log' : 'View deleted' ?></a>
    </div>
    <?php if (!$rows): ?><p class="mb-0 text-secondary">No entries on this page.</p><?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Date and time</th><th>Actor</th><th>User no.</th><th>Action</th><th>Record</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($rows, 0, 50) as $row): ?>
                    <tr>
                        <td><?= h($row['logged_at']) ?></td><td><?= h($row['actor_name']) ?></td><td><?= h($row['user_no']) ?></td>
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

