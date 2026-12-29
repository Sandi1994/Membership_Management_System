<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/application_details.php';
require_once __DIR__ . '/../includes/email_service.php';

$account = require_account($conn, '../', [MANAGER, STAFF]);
$role = (int)$account['role_id'];
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX);
$error = '';

if (isset($_GET['id'])) {
    $app = $id ? application_record($conn, $id) : null;
    if (!$app) {
        http_response_code(404);
        exit('Application unavailable.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            check_form_token();
            $decision = field($_POST, 'decision');
            decide_application($conn, $account, $id, $decision, field($_POST, 'notes'));
            try {
                $emailStatus = send_notification_now(
                    $conn,
                    (int)$app['user_id'],
                    'application:' . $id . ':' . $decision,
                    $mailFrom
                );
                if ($emailStatus === 'Failed') {
                    error_log('Application decision email failed for application ID ' . $id);
                }
            } catch (Throwable $mailError) {
                error_log('Application decision email: ' . $mailError->getMessage());
            }
            flash_redirect('review.php?id=' . $id, 'Application decision saved.');
        } catch (Throwable $failure) {
            $error = request_error($failure);
            $app = application_record($conn, $id) ?? $app;
        }
    }

    workspace_start('Review application', $account, 'membership_application/review.php');
    show_error($error);
    show_application($app, application_files($conn, $id));
    $canReview = in_array($role, [STAFF, MANAGER], true)
        && $app['m_status'] === 'Pending';
    ?>
    <?php if ($canReview): ?>
        <section class="workspace-panel">
            <h2>Staff application review</h2>
            <p class="text-secondary">Review the applicant's details and supporting evidence. Approving clears the application for payment; membership is activated only after staff verifies the payment.</p>
            <form method="post">
                <?php csrf_input(); ?>
                <label for="notes" class="form-label">Review notes <span class="text-secondary">(a reason is required to reject)</span></label>
                <textarea id="notes" name="notes" class="form-control mb-3" maxlength="255" rows="3"><?= h(field($_POST, 'notes')) ?></textarea>
                <button class="btn btn-success" type="submit" name="decision" value="approve">Approve and request payment</button>
                <button class="btn btn-outline-danger" type="submit" name="decision" value="reject">Reject application</button>
            </form>
        </section>
    <?php endif; ?>
    <a class="btn btn-outline-success" href="review.php">Back to applications</a>
    <?php
    workspace_end();
    exit;
}

$stage = field($_GET, 'stage') ?: ($role === STAFF ? 'Pending' : 'All');
$stages = ['Pending', 'Checked', 'Approved', 'Rejected', 'Withdrawn', 'All'];
if (!in_array($stage, $stages, true)) {
    $stage = 'All';
}
$search = mb_substr(field($_GET, 'q'), 0, 100);
$like = '%' . $search . '%';
$page = whole_number(field($_GET, 'page'), 1, 100000) ?? 1;
$apps = $conn->execute_query(
    "SELECT a.application_id, a.m_status, a.request_type, a.submitted_date,
            a.qualification, a.qualification_level, a.professional_track, a.industry_experience, a.eligibility_result,
            CONCAT(u.f_name, ' ', u.l_name) AS applicant, u.user_no, c.name AS tier
     FROM membership_application a JOIN users u ON u.user_id = a.user_id
     JOIN membership_category c ON c.category_id = a.m_category_id
     WHERE (? = 'All' OR a.m_status = ?)
       AND (CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR CAST(u.user_no AS CHAR) LIKE ?
            OR CAST(a.application_id AS CHAR) LIKE ?
            OR CONCAT('APP-', LPAD(a.application_id, 6, '0')) LIKE ?)
     ORDER BY a.submitted_date DESC, a.application_id DESC LIMIT 51 OFFSET ?",
    [$stage, $stage, $like, $like, $like, $like, ($page - 1) * 50]
)->fetch_all(MYSQLI_ASSOC);
$more = count($apps) > 50;

workspace_start('Membership applications', $account, 'membership_application/review.php');
?>
<section class="workspace-panel">
    <form method="get" class="row g-2 align-items-end mb-3">
        <div class="col-sm">
            <label class="form-label" for="q">Name, user number or application number</label>
            <input id="q" name="q" class="form-control" value="<?= h($search) ?>" maxlength="100">
        </div>
        <div class="col-sm-auto">
            <label class="form-label" for="stage">Status</label>
            <select class="form-select" name="stage" id="stage">
                <?php foreach ($stages as $state): ?>
                    <option <?= $stage === $state ? 'selected' : '' ?>><?= h($state) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-auto"><button class="btn btn-success" type="submit">Filter</button></div>
    </form>
    <?php if (!$apps): ?><p class="mb-0 text-secondary">No applications match your filters.</p><?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Application</th><th>Applicant</th><th>Type</th><th>Tier</th><th>Qualification</th><th>Background</th><th>Experience</th><th>Eligibility</th><th>Submitted</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($apps, 0, 50) as $app): ?>
                        <tr>
                            <td><a href="?id=<?= h($app['application_id']) ?>">APP-<?= h(str_pad((string)$app['application_id'], 6, '0', STR_PAD_LEFT)) ?></a></td>
                            <td><?= h($app['applicant']) ?> <span class="small text-secondary"><?= h($app['user_no']) ?></span></td>
                            <td><?= h($app['request_type']) ?></td><td><?= h($app['tier']) ?></td>
                            <td><?= h($app['qualification'] ?: (QUALIFICATIONS[(int)$app['qualification_level']] ?? 'Not provided')) ?></td>
                            <td><?= h(TRACKS[$app['professional_track']] ?? $app['professional_track']) ?></td>
                            <td><?= h($app['industry_experience']) ?> years</td>
                            <td><?php if ($app['eligibility_result'] === null): ?><span class="badge text-bg-secondary">Not checked</span><?php elseif ((int)$app['eligibility_result'] === 1): ?><span class="badge text-bg-success">Passed</span><?php else: ?><span class="badge text-bg-danger">Failed</span><?php endif; ?></td>
                            <td><?= h(date_label($app['submitted_date'])) ?></td><td><?php state_badge($app['m_status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($page > 1 || $more): ?>
        <nav class="mt-3 d-flex gap-2" aria-label="Application pages">
            <?php foreach (['Previous' => $page - 1, 'Next' => $page + 1] as $label => $number): ?>
                <?php if ($number > 0 && ($label === 'Previous' || $more)): ?>
                    <a class="btn btn-outline-success btn-sm" href="?<?= h(http_build_query(['stage' => $stage, 'q' => $search, 'page' => $number])) ?>"><?= h($label) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</section>
<?php workspace_end(); ?>

