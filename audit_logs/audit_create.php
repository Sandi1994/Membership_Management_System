<?php

require_once __DIR__ . '/../includes/audit.php';

$account = require_account($conn, '../', [MANAGER]);
$manager = (int)$account['user_id'];
$note = field($_POST, 'note');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $userNo = whole_number(field($_POST, 'user_no'), 1, PHP_INT_MAX);
        $user = $userNo ? $conn->execute_query('SELECT user_id FROM users WHERE user_no = ?', [$userNo])->fetch_assoc() : null;
        if (!$user || $note === '' || mb_strlen($note) > 500) {
            throw new DomainException('Enter an existing user number and a note up to 500 characters.');
        }
        $userId = (int)$user['user_id'];
        $id = transaction($conn, function () use ($conn, $userId, $manager, $note): int {
            audit($conn, $userId, $manager, 'Manager note added', 'users', $userId, null, null);
            $id = (int)$conn->insert_id;
            $conn->execute_query(
                "UPDATE audit_log SET manager_note = ?, note_updated_at = NOW(), note_updated_by = ?,
                    editor_name_snapshot = (SELECT CONCAT(f_name, ' ', l_name) FROM users WHERE user_id = ?)
                 WHERE log_id = ?",
                [$note, $manager, $manager, $id]
            );
            return $id;
        });
        flash_redirect('audit_view.php?id=' . $id, 'Audit note added.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Add an audit note', $account, 'audit_logs/audit_view.php');
show_error($error);
?>
<section class="workspace-panel">
    <form method="post" class="row g-3">
        <?php csrf_input(); ?>
        <div class="col-md-6">
            <label class="form-label" for="user_no">User number</label>
            <input class="form-control" name="user_no" id="user_no" type="number" min="1" required value="<?= h(field($_POST, 'user_no')) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="note">Audit note</label>
            <textarea class="form-control" name="note" id="note" rows="4" maxlength="500" required><?= h($note) ?></textarea>
        </div>
        <div class="col-12"><button type="submit" class="btn btn-success">Add note</button></div>
    </form>
</section>
<a class="btn btn-outline-success" href="audit_view.php">Back to audit log</a>
<?php workspace_end(); ?>

