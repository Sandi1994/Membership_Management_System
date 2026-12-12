<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, STAFF, MANAGER]);
$office = in_array((int)$account['role_id'], [STAFF, MANAGER], true);
$targetId = $office ? (whole_number(field($_GET, 'user_id'), 1, PHP_INT_MAX) ?? 0) : (int)$account['user_id'];
$member = member_record($conn, $targetId);
if (!$member || !$member['membership_no']) {
    http_response_code(404);
    exit('Member profile unavailable.');
}

$fields = [
    'address' => ['Street address', 255, true, 'text'],
    'city' => ['City', 255, true, 'text'],
    'phone' => ['Telephone', 30, true, 'tel'],
    'profession' => ['Occupation', 255, true, 'text'],
    'organisation' => ['Employer or institution', 255, false, 'text'],
];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $updated = [];
        foreach ($fields as $name => [$label, $max, $required, $type]) {
            $updated[$name] = field($_POST, $name);
            if (($required && $updated[$name] === '') || mb_strlen($updated[$name]) > $max) {
                throw new DomainException('Enter a valid value for ' . strtolower($label) . '.');
            }
        }
        transaction($conn, function () use ($conn, $targetId, $member, $updated, $account): void {
            lock_user($conn, $targetId);
            $conn->execute_query(
                'UPDATE members SET address = ?, city = ?, phone = ?, profession = ?, organisation = ? WHERE member_id = ?',
                [...array_values($updated), $member['member_id']]
            );
            if ($conn->affected_rows) {
                audit($conn, $targetId, (int)$account['user_id'], 'Member profile updated', 'members',
                    (int)$member['member_id'], null, 'Contact and professional details');
            }
        });
        flash_redirect('membership_edit.php' . ($office ? '?user_id=' . $targetId : ''), 'Member profile saved.');
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}

workspace_start('Member profile', $account, $office ? 'memberships/membership_list.php' : 'my_profile.php');
show_error($error);
?>
<section class="workspace-panel">
    <h2><?= h($member['f_name'] . ' ' . $member['l_name']) ?> · <?= h($member['membership_no']) ?></h2>
    <form method="post" class="row g-3">
        <?php csrf_input(); ?>
        <?php foreach ($fields as $name => [$label, $max, $required, $type]): ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= h($name) ?>"><?= h($label) ?><?= $required ? '' : ' (optional)' ?></label>
                <input class="form-control" id="<?= h($name) ?>" name="<?= h($name) ?>" type="<?= h($type) ?>"
                       maxlength="<?= $max ?>" value="<?= h(field($_POST + $member, $name)) ?>" <?= $required ? 'required' : '' ?>>
            </div>
        <?php endforeach; ?>
        <div class="col-12"><button type="submit" class="btn btn-success">Save profile</button></div>
    </form>
</section>
<?php workspace_end(); ?>

