<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER]);
$userId = (int)$account['user_id'];
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
$current = open_application($conn, $userId);
if (!$id || !$current || (int)$current['application_id'] !== $id) {
    http_response_code(404);
    exit('Open application unavailable.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        close_request($conn, $userId, false, applicationId: $id);
        flash_redirect('application.php?id=' . $id, 'Application withdrawn.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
workspace_start('Withdraw application #' . $id, $account, 'membership_application/application.php');
show_error($error);
?>
<section class="workspace-panel">
    <p>Withdraw your application for <?= h($current['tier']) ?>? It will remain in your application history.</p>
    <form method="post">
        <?php csrf_input(); ?>
        <button class="btn btn-outline-danger" type="submit">Withdraw application</button>
        <a class="btn btn-outline-success" href="application.php?id=<?= $id ?>">Back</a>
    </form>
</section>
<?php workspace_end(); ?>

