<?php

require_once __DIR__ . '/template_store.php';

$account = require_account($conn, '../', [MANAGER]);
$state = field($_GET, 'status') === 'deleted' ? 'deleted' : 'active';
$templates = $conn->execute_query(
    'SELECT et_id, et_title, et_type, created_at FROM email_template WHERE is_active = ? ORDER BY et_type, et_id DESC',
    [$state === 'active' ? 1 : 0]
)->fetch_all(MYSQLI_ASSOC);
workspace_start('Email templates', $account, 'email__templates/template_list.php');
?>
<section class="workspace-panel">
    <div class="d-flex gap-2 flex-wrap mb-3">
        <a class="btn btn-success" href="template_create.php">Create template</a>
        <a class="btn btn-outline-success" href="?status=<?= $state === 'active' ? 'deleted' : 'active' ?>"><?= $state === 'active' ? 'View deleted' : 'View active' ?></a>
        <a class="btn btn-outline-success" href="reminder_management.php">Reminders and email history</a>
    </div>
    <?php if (!$templates): ?><p class="mb-0 text-secondary">No <?= h($state) ?> templates.</p><?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Subject</th><th>Event</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($templates as $row): ?>
                    <tr>
                        <td><a href="template_view.php?id=<?= h($row['et_id']) ?>"><?= h($row['et_title']) ?></a></td>
                        <td><?= h($row['et_type']) ?></td><td><?= h(date_label($row['created_at'])) ?></td>
                        <td><a href="template_edit.php?id=<?= h($row['et_id']) ?>">Edit</a>
                            <a class="ms-2" href="template_delete.php?id=<?= h($row['et_id']) ?>"><?= $state === 'active' ? 'Delete' : 'Restore' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>

