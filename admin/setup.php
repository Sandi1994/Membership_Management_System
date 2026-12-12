<?php

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/workspace.php';

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
if (!$isLocal) {
    http_response_code(403);
    exit('Open initial setup through localhost on the XAMPP computer.');
}
$hasManager = (bool)$conn->query('SELECT user_id FROM users WHERE role_id = 3 LIMIT 1')->fetch_row();
$error = '';
if (!$hasManager && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $first = field($_POST, 'f_name');
        $last = field($_POST, 'l_name');
        $email = field($_POST, 'email');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        validate_account_details($first, $last, $email, $password);
        if (!(int)$conn->query("SELECT GET_LOCK(CONCAT('first_manager:', LEFT(DATABASE(), 50)), 5)")->fetch_row()[0]) {
            throw new DomainException('Setup is already in progress. Please try again.');
        }
        try {
            if ($conn->query('SELECT user_id FROM users WHERE role_id = 3 LIMIT 1')->fetch_row()) {
                throw new DomainException('A manager account already exists. Please sign in.');
            }
            $manager = create_account($conn, $first, $last, $email, $password, MANAGER);
        } finally {
            $conn->query("DO RELEASE_LOCK(CONCAT('first_manager:', LEFT(DATABASE(), 50)))");
        }
        sign_in($manager);
        header('Location: ../dashboard.php', true, 303);
        exit;
    } catch (Throwable $failure) {
        $error = $failure instanceof mysqli_sql_exception && $failure->getCode() === 1062
            ? 'This email address is already registered. Choose a separate manager email.' : request_error($failure);
    }
}
workspace_start('Create the first manager', null, 'admin/setup.php');
?>
    <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= h($error) ?></p><?php endif; ?>
    <section class="workspace-panel">
        <?php if ($hasManager): ?>
            <p>A manager account already exists.</p>
            <a class="btn btn-success" href="../auth/login.php">Sign in</a>
        <?php else: ?>
            <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= h(form_token()) ?>">
                <?php foreach (['f_name' => 'First name', 'l_name' => 'Last name', 'email' => 'Email'] as $name => $label): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="<?= h($name) ?>"><?= h($label) ?></label>
                        <input class="form-control" name="<?= h($name) ?>" id="<?= h($name) ?>"
                               type="<?= $name === 'email' ? 'email' : 'text' ?>" required maxlength="255" value="<?= h(field($_POST, $name)) ?>">
                    </div>
                <?php endforeach; ?>
                <div class="col-md-6">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    <div class="form-text">Use at least 8 characters, with upper and lower case letters, a digit and a symbol.</div>
                </div>
                <div class="col-12"><button class="btn btn-success" type="submit">Create manager and sign in</button></div>
            </form>
        <?php endif; ?>
    </section>
    <a href="../index.php">Back to home</a>
<?php workspace_end(); ?>
