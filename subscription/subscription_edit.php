<?php

require_once __DIR__ . '/subscription_store.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$term = subscription_for_account($conn, $account, false);
$id = (int)$term['subscription_id'];
$userId = (int)$account['user_id'];
$note = $term['request_note'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $note = field($_POST, 'note');
        if (mb_strlen($note) > 255) {
            throw new DomainException('Enter a note of up to 255 characters.');
        }
        transaction($conn, function () use ($conn, $id, $userId, $note): void {
            lock_user($conn, $userId);
            $row = subscription_record($conn, $id);
            if (!$row || $row['s_status'] !== 'Pending' || (int)$row['user_id'] !== $userId) {
                throw new DomainException('This request is no longer available to edit.');
            }
            $conn->execute_query('UPDATE membership_subscription SET request_note = ? WHERE subscription_id = ?', [$note, $id]);
            audit($conn, $userId, $userId, 'Subscription note edited', 'membership_subscription', $id, 'Pending', 'Pending');
        });
        flash_redirect('subscription_view.php?id=' . $id, 'Subscription note saved.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Edit subscription request', $account, 'subscription/subscription_list.php');
show_error($error);
?>
<section class="workspace-panel">
    <?php if ($term['s_status'] === 'Pending'): ?>
        <form method="post">
            <?php csrf_input(); ?>
            <label class="form-label" for="note">Note for membership staff</label>
            <textarea id="note" name="note" class="form-control mb-3" maxlength="255" rows="3"><?= h($note) ?></textarea>
            <button class="btn btn-success" type="submit">Save note</button>
        </form>
    <?php else: ?><p class="mb-0">This request has already been processed.</p><?php endif; ?>
</section>
<a class="btn btn-outline-success" href="subscription_view.php?id=<?= $id ?>">Back to subscription</a>
<?php workspace_end(); ?>

