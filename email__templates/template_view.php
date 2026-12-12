<?php

require_once __DIR__ . '/template_store.php';

$account = require_account($conn, '../', [MANAGER]);
$template = find_template($conn);
$id = (int)$template['et_id'];
workspace_start('Email template', $account, 'email__templates/template_list.php');
?>
<section class="workspace-panel">
    <h2><?= h($template['et_title']) ?></h2>
    <p><?= h($template['et_type']) ?> · <?php state_badge($template['is_active'] ? 'Active' : 'Deleted'); ?></p>
    <?php if ($template['et_description']): ?><p><?= h($template['et_description']) ?></p><?php endif; ?>
    <p class="timeline-note border rounded p-3"><?= h($template['et_body']) ?></p>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-success" href="template_edit.php?id=<?= $id ?>">Edit template</a>
        <a class="btn btn-outline-danger" href="template_delete.php?id=<?= $id ?>"><?= $template['is_active'] ? 'Delete template' : 'Restore template' ?></a>
        <a class="btn btn-outline-success" href="template_list.php">Back to templates</a>
    </div>
</section>
<?php workspace_end(); ?>

