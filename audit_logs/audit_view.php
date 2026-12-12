<?php

require_once __DIR__ . '/audit_store.php';

$account = require_account($conn, '../', [MANAGER]);
$record = log_entry($conn);
$id = (int)$record['log_id'];
workspace_start('Audit entry #' . $id, $account, 'audit_logs/audit_list.php');
?>
<section class="workspace-panel">
    <h2><?= h($record['action']) ?></h2>
    <dl class="row">
        <dt class="col-sm-4">Logged</dt><dd class="col-sm-8"><?= h($record['logged_at'] . ' · ' . $record['actor_name']) ?></dd>
        <dt class="col-sm-4">User number</dt><dd class="col-sm-8"><?= h($record['user_no']) ?></dd>
        <dt class="col-sm-4">Record</dt><dd class="col-sm-8"><?= h($record['entity_name'] . ' #' . $record['entity_id']) ?></dd>
        <dt class="col-sm-4">Change</dt><dd class="col-sm-8"><?= h(($record['old_value'] ?? '—') . ' → ' . ($record['new_value'] ?? '—')) ?></dd>
        <?php if ($record['deleted_at']): ?>
            <dt class="col-sm-4">Soft-deleted</dt><dd class="col-sm-8"><?= h($record['deleted_at'] . ' · ' . $record['deleter_name']) ?></dd>
        <?php endif; ?>
    </dl>
    <h2>Manager note</h2>
    <p class="timeline-note"><?= h($record['manager_note'] ?: 'No note attached.') ?></p>
    <?php if ($record['note_updated_at']): ?><p class="small">Last changed <?= h($record['note_updated_at'] . ' · ' . $record['editor_name']) ?></p><?php endif; ?>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-success" href="audit_edit.php?id=<?= $id ?>">Edit note</a>
        <a class="btn btn-outline-danger" href="audit_delete.php?id=<?= $id ?>"><?= $record['deleted_at'] ? 'Restore entry' : 'Delete entry' ?></a>
        <a class="btn btn-outline-success" href="audit_list.php<?= $record['deleted_at'] ? '?deleted=1' : '' ?>">Back to audit log</a>
    </div>
</section>
<?php workspace_end(); ?>

