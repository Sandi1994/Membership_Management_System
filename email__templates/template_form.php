<?php

require_once __DIR__ . '/template_store.php';
$editingTemplate = $editingTemplate ?? false;
$account = require_account($conn, '../', [MANAGER]);
$template = $editingTemplate ? find_template($conn) : null;
$managerId = (int)$account['user_id'];
$form = $template ?? ['et_title' => '', 'et_description' => '', 'et_body' => "Hello {first_name},\n\n{details}",
    'et_type' => '', 'is_active' => 1];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $subject = field($_POST, 'et_title');
        $description = field($_POST, 'et_description');
        $body = field($_POST, 'et_body');
        $event = field($_POST, 'et_type');
        $active = field($_POST, 'is_active') === '1' ? 1 : 0;
        $form = ['et_title' => $subject, 'et_description' => $description, 'et_body' => $body, 'et_type' => $event, 'is_active' => $active];
        if ($subject === '' || mb_strlen($subject) > 200 || preg_match('/[\r\n\0]/', $subject)
            || mb_strlen($description) > 255 || $body === '' || mb_strlen($body) > 5000
            || !in_array($event, TEMPLATE_EVENTS, true)) {
            throw new DomainException('Choose an event and enter a valid subject and message.');
        }
        $id = transaction($conn, function () use ($conn, $template, $managerId, $subject, $description, $body, $event, $active): int {
            $data = [$subject, $description, $body, $event, $active];
            if ($template) {
                $id = (int)$template['et_id'];
                $conn->execute_query('UPDATE email_template SET et_title = ?, et_description = ?, et_body = ?,
                     et_type = ?, is_active = ? WHERE et_id = ?', [...$data, $id]);
            } else {
                $conn->execute_query(
                    'INSERT INTO email_template (et_title, et_description, et_body, et_type, is_active, created_at, created_by)
                     VALUES (?, ?, ?, ?, ?, NOW(), ?)', [...$data, $managerId]
                );
                $id = (int)$conn->insert_id;
            }
            audit($conn, $managerId, $managerId, $template ? 'Email template updated' : 'Email template added',
                'email_template', $id, $template['et_title'] ?? null, $subject);
            return $id;
        });
        flash_redirect('template_view.php?id=' . $id, 'Email template saved.');
    } catch (Throwable $failure) {
        $error = template_write_error($failure);
    }
}
workspace_start($editingTemplate ? 'Edit email template' : 'Create email template', $account, 'email__templates/template_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <form method="post" class="row g-3">
        <?php csrf_input(); ?>
        <div class="col-md-6">
            <label class="form-label" for="et_type">Event</label>
            <select class="form-select" name="et_type" id="et_type" required>
                <option value="">Choose an event</option>
                <?php foreach (TEMPLATE_EVENTS as $event): ?>
                    <option <?= $event === $form['et_type'] ? 'selected' : '' ?>><?= h($event) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="et_title">Subject</label>
            <input class="form-control" name="et_title" id="et_title" required maxlength="200" value="<?= h($form['et_title']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="et_description">Description (optional)</label>
            <input class="form-control" name="et_description" id="et_description" maxlength="255" value="<?= h($form['et_description']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="et_body">Message</label>
            <textarea class="form-control" name="et_body" id="et_body" rows="7" maxlength="5000" required><?= h($form['et_body']) ?></textarea>
            <div class="form-text">Use {first_name}, {last_name}, and {details}. The system fills them in when it queues the email.</div>
        </div>
        <div class="col-12 form-check ms-2">
            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Use this template for new emails</label>
        </div>
        <div class="col-12"><button class="btn btn-success" type="submit">Save template</button></div>
    </form>
</section>
<a class="btn btn-outline-success" href="template_list.php">Back to templates</a>
<?php workspace_end(); ?>

