<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [MANAGER]);
$roles = [NON_MEMBER => 'Non-member', STAFF => 'Membership Staff', MANAGER => 'Membership Manager'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $role = whole_number(field($_POST, 'role'), 1, 4);
        if (!$role || !isset($roles[$role])) {
            throw new DomainException('Choose an available role.');
        }
        $first = field($_POST, 'f_name');
        $last = field($_POST, 'l_name');
        $email = field($_POST, 'email');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        validate_account_details($first, $last, $email, $password);
        $user = create_account($conn, $first, $last, $email, $password, $role, (int)$account['user_id']);
        flash_redirect('user_view.php?user_no=' . $user['user_no'], 'User account created.');
    } catch (Throwable $failure) {
        $error = $failure instanceof mysqli_sql_exception && $failure->getCode() === 1062
            ? 'This email address is already registered.' : request_error($failure);
    }
}
workspace_start('Create user account', $account, 'user/user_find.php');
show_error($error);
?>
<section class="workspace-panel">
    <form method="post" class="row g-3">
        <?php csrf_input(); ?>
        <?php foreach (['f_name' => 'First name', 'l_name' => 'Last name', 'email' => 'Email'] as $name => $label): ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= h($name) ?>"><?= h($label) ?></label>
                <input class="form-control" name="<?= h($name) ?>" id="<?= h($name) ?>"
                       type="<?= $name === 'email' ? 'email' : 'text' ?>" required maxlength="255"
                       value="<?= h(field($_POST, $name)) ?>">
            </div>
        <?php endforeach; ?>
        <div class="col-md-6">
            <label class="form-label" for="password">Initial password</label>
            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <div class="form-text">Use at least 8 characters, with upper and lower case letters, a digit and a symbol.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="role">Role</label>
            <select id="role" name="role" class="form-select" required>
                <?php foreach ($roles as $id => $label): ?>
                    <option value="<?= $id ?>" <?= (int)field($_POST, 'role') === $id ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12"><button class="btn btn-success" type="submit">Create account</button></div>
    </form>
</section>
<a class="btn btn-outline-success" href="user_find.php">Back to user directory</a>
<?php workspace_end(); ?>

