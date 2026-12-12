<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [MANAGER]);
$actor = (int)$account['user_id'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $action = field($_POST, 'action');
        if ($action === 'schedule') {
            $grace = whole_number(field($_POST, 'grace'), 0, 90);
            $first = whole_number(field($_POST, 'first'), 1, 90);
            $second = whole_number(field($_POST, 'second'), 1, 90);
            $last = whole_number(field($_POST, 'last'), 1, 90);
            if ($grace === null || !$first || !$second || !$last || !($first > $second && $second > $last)) {
                throw new DomainException('Enter a grace period from 0 to 90 days and three reminder days from largest to smallest.');
            }
            transaction($conn, function () use ($conn, $actor, $grace, $first, $second, $last): void {
                $before = $conn->query('SELECT * FROM membership_settings WHERE setting_id = 1 FOR UPDATE')->fetch_assoc();
                $conn->execute_query(
                    'UPDATE membership_settings SET grace_days = ?, first_reminder = ?, second_reminder = ?, last_reminder = ?
                     WHERE setting_id = 1',
                    [$grace, $first, $second, $last]
                );
                audit($conn, $actor, $actor, 'Reminder settings updated', 'membership_settings', 1,
                    "Grace {$before['grace_days']} days; reminders {$before['first_reminder']}, {$before['second_reminder']}, {$before['last_reminder']}",
                    "Grace $grace days; reminders $first, $second, $last");
            });
            flash_redirect('settings.php#schedule', 'Reminder and grace period settings saved.');
        } elseif ($action === 'role') {
            $userNo = whole_number(field($_POST, 'user_no'), 1, PHP_INT_MAX);
            $newRole = whole_number(field($_POST, 'new_role'), 1, 4);
            if (!$userNo || !in_array($newRole, [NON_MEMBER, STAFF, MANAGER], true)) {
                throw new DomainException('Enter a user number and choose a role.');
            }
            transaction($conn, function () use ($conn, $actor, $userNo, $newRole): void {
                $target = $conn->execute_query(
                    'SELECT user_id, role_id FROM users WHERE user_no = ? AND is_active = 1 AND is_deleted = 0 FOR UPDATE',
                    [$userNo]
                )->fetch_assoc();
                if (!$target || (int)$target['user_id'] === $actor || (int)$target['role_id'] === MEMBER
                    || member_record($conn, (int)$target['user_id']) || open_application($conn, (int)$target['user_id'])) {
                    throw new DomainException('Choose another active account without a membership record or an open application.');
                }
                $targetId = (int)$target['user_id'];
                if ((int)$target['role_id'] !== $newRole) {
                    $conn->execute_query('UPDATE users SET role_id = ? WHERE user_id = ?', [$newRole, $targetId]);
                    audit($conn, $targetId, $actor, 'Account role changed', 'users', $targetId,
                        (string)$target['role_id'], (string)$newRole);
                }
            });
            flash_redirect('settings.php#accounts', 'Account role saved.');
        } else {
            throw new DomainException('Choose an available settings action.');
        }
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

$rules = settings($conn);
workspace_start('Membership settings', $account, 'admin/settings.php');
show_error($error);
?>
<p><a class="btn btn-outline-success" href="../membership_tier/category_list.php">Manage membership categories</a></p>
<section class="workspace-panel" id="schedule">
    <h2>Renewal schedule</h2>
    <p class="text-secondary">Reminder days are counted before expiry. Members become Expiring at the first reminder threshold.</p>
    <form method="post" action="settings.php#schedule" class="row g-3">
        <?php csrf_input(); ?>
        <?php foreach (['grace' => ['Grace period (days)', 'grace_days'], 'first' => ['First reminder', 'first_reminder'],
            'second' => ['Second reminder', 'second_reminder'], 'last' => ['Last reminder', 'last_reminder']] as $key => [$label, $column]): ?>
            <div class="col-sm-6 col-lg-3">
                <label for="<?= h($key) ?>" class="form-label"><?= h($label) ?></label>
                <input id="<?= h($key) ?>" name="<?= h($key) ?>" class="form-control" type="number"
                       min="<?= $key === 'grace' ? '0' : '1' ?>" max="90" value="<?= h($rules[$column]) ?>" required>
            </div>
        <?php endforeach; ?>
        <div class="col-12"><button class="btn btn-success" name="action" value="schedule" type="submit">Save schedule</button></div>
    </form>
</section>
<section class="workspace-panel" id="accounts">
    <h2>Account roles</h2>
    <p class="text-secondary">Find a user number in the <a href="../user/user_find.php">user directory</a>. Assign staff roles to separate staff accounts.</p>
    <form method="post" action="settings.php#accounts" class="row g-3 align-items-end">
        <?php csrf_input(); ?>
        <div class="col-sm">
            <label for="user_no" class="form-label">User number</label>
            <input id="user_no" name="user_no" class="form-control" type="number" min="1" required>
        </div>
        <div class="col-sm">
            <label for="new_role" class="form-label">Role</label>
            <select id="new_role" name="new_role" class="form-select"><option value="4">Membership Staff</option><option value="3">Membership Manager</option><option value="1">Non-member</option></select>
        </div>
        <div class="col-sm-auto"><button class="btn btn-success" type="submit" name="action" value="role">Save role</button></div>
    </form>
</section>
<?php workspace_end(); ?>

