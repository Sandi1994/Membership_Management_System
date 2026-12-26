<?php

require_once __DIR__ . '/../includes/audit.php';

$account = require_account($conn, '../', [MANAGER]);
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX) ?? 0;
$record = audit_log_entry($conn, $id);
$manager = (int)$account['user_id'];
$note = $record['manager_note'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $note = field($_POST, 'note');
        if (mb_strlen($note) > 500) {
            throw new DomainException('Enter up to 500 characters.');
        }
        transaction($conn, function () use ($conn, $id, $note, $manager, $record): void {
            $conn->execute_query(
                "UPDATE audit_log SET manager_note = ?, note_updated_at = NOW(), note_updated_by = ?,
                    editor_name_snapshot = (SELECT CONCAT(f_name, ' ', l_name) FROM users WHERE user_id = ?)
                 WHERE log_id = ?", [$note, $manager, $manager, $id]);
            audit($conn, (int)($record['user_id'] ?? $manager), $manager, 'Audit note updated', 'audit_log', $id, null, 'Note edited');
        });
        flash_redirect('audit_view.php?id=' . $id, 'Audit note saved.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Update audit note', $account, 'audit_logs/audit_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <form method="post">
        <?php csrf_input(); ?>
        <label class="form-label" for="note">Manager note for entry #<?= h($id) ?></label>
        <textarea class="form-control mb-3" name="note" id="note" rows="4" maxlength="500"><?= h($note) ?></textarea>
        <button class="btn btn-success" type="submit">Save note</button>
        <a class="btn btn-outline-success" href="audit_view.php?id=<?= h($id) ?>">Cancel</a>
    </form>
</section>
<?php workspace_end(); ?>
