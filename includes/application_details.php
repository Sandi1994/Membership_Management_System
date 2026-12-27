<?php

function show_application(array $app, array $files): void
{
    ?>
    <section class="workspace-panel application-detail-hero">
        <div class="application-detail-hero-top">
            <span class="application-detail-icon"><i class="bi bi-file-earmark-check" aria-hidden="true"></i></span>
            <div class="application-detail-title">
                <span class="application-detail-kicker">APPLICATION OVERVIEW</span>
                <h2><?= h($app['request_type']) ?> application</h2>
                <p><?= h($app['tier']) ?> membership request · Submitted <?= h(date_label($app['submitted_date'])) ?></p>
            </div>
            <div class="application-detail-status"><?php state_badge($app['m_status']); ?></div>
        </div>
        <div class="application-detail-summary">
            <div><span>Membership tier</span><strong><?= h($app['tier']) ?></strong></div>
            <div><span>Quoted fee</span><strong><?= $app['quoted_fee'] === null ? 'Not set' : h(money($app['quoted_fee'])) ?></strong></div>
            <div><span>Eligibility check</span><strong class="application-check-value"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= h($app['eligibility_result'] === null ? 'Not checked' : ((int)$app['eligibility_result'] === 1 ? 'Passed' : 'Failed')) ?></strong></div>
        </div>
    </section>
    <section class="workspace-panel application-detail-panel">
        <div class="application-detail-section-heading"><span class="workspace-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></span><div><h2>Eligibility and experience</h2><p>Details used for the automatic tier check.</p></div></div>
        <dl class="workspace-details application-detail-grid">
            <div><dt>Qualification</dt><dd><?= h($app['qualification'] ?: 'Not provided') ?></dd></div>
            <div><dt>Qualification level</dt><dd><?= h(QUALIFICATIONS[(int)$app['qualification_level']] ?? 'Not provided') ?></dd></div>
            <div><dt>Years of experience</dt><dd><?= h($app['industry_experience'] ?? '0') ?></dd></div>
            <div><dt>Professional background</dt><dd><?= h(TRACKS[$app['professional_track']] ?? $app['professional_track']) ?></dd></div>
            <div><dt>Profession</dt><dd><?= h($app['profession'] ?: 'Not provided') ?></dd></div>
            <div><dt>Title</dt><dd><?= h($app['title'] ?: 'Not provided') ?></dd></div>
            <div><dt>Gender</dt><dd><?= h($app['gender'] ?: 'Not provided') ?></dd></div>
            <div><dt>Employer or institution</dt><dd><?= h($app['organisation'] ?: 'Not provided') ?></dd></div>
            <div><dt>Application type</dt><dd><?= h($app['request_type']) ?></dd></div>
        </dl>
    </section>
    <section class="workspace-panel application-detail-panel">
        <div class="application-detail-section-heading"><span class="workspace-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span><div><h2>Applicant and contact details</h2><p>Contact information saved with this application.</p></div></div>
        <dl class="workspace-details application-detail-grid">
            <div><dt>Applicant</dt><dd><?= h($app['f_name'] . ' ' . $app['l_name']) ?></dd></div>
            <div><dt>User number</dt><dd><?= h($app['user_no']) ?></dd></div>
            <div><dt>Email address</dt><dd class="text-break"><?= h($app['email']) ?></dd></div>
            <div><dt>Telephone</dt><dd><?= h($app['phone'] ?: 'Not provided') ?></dd></div>
            <div><dt>Address</dt><dd><?= h($app['address'] ?: 'Not provided') ?></dd></div>
            <div><dt>City</dt><dd><?= h($app['city'] ?: 'Not provided') ?></dd></div>
            <div><dt>Date of birth</dt><dd><?= h(date_label($app['dob'])) ?></dd></div>
        </dl>
    </section>
    <section class="workspace-panel application-detail-panel application-evidence-panel">
        <div class="application-detail-section-heading"><span class="workspace-icon workspace-icon-gold"><i class="bi bi-paperclip" aria-hidden="true"></i></span><div><h2>Supporting evidence</h2><p>Documents attached to this application.</p></div></div>
        <?php if (!$files): ?>
            <div class="application-no-evidence"><i class="bi bi-file-earmark-x" aria-hidden="true"></i><span>No supporting files attached.</span></div>
        <?php else: ?>
            <div class="application-evidence-list">
                <?php foreach ($files as $file): ?>
                    <a class="application-evidence-file" href="../payments/download.php?kind=application&amp;id=<?= h($file['doc_id']) ?>">
                        <span class="application-evidence-file-icon"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></span>
                        <span class="text-break"><strong><?= h($file['file_path']) ?></strong><small>Open attached evidence</small></span>
                        <i class="bi bi-arrow-down-circle" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="workspace-panel application-review-panel">
        <div class="application-detail-section-heading"><span class="workspace-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></span><div><h2>Review history</h2><p>Track progress from staff check to manager decision.</p></div></div>
        <ol class="application-review-timeline">
            <li class="<?= $app['checker_name'] ? 'is-complete' : 'is-waiting' ?>">
                <span class="application-review-node"><i class="bi <?= $app['checker_name'] ? 'bi-check-lg' : 'bi-hourglass-split' ?>" aria-hidden="true"></i></span>
                <div><div class="application-review-title"><strong>Staff check</strong><span><?= $app['checker_name'] ? 'Completed' : 'Awaiting review' ?></span></div>
                    <p><?= $app['checker_name'] ? h($app['checker_name'] . ' · ' . date_label($app['checked_date'])) : 'A staff member will review your details and evidence.' ?></p>
                    <?php if ($app['check_notes']): ?><p class="timeline-note"><?= h($app['check_notes']) ?></p><?php endif; ?>
                </div>
            </li>
            <li class="<?= $app['manager_name'] ? 'is-complete' : 'is-waiting' ?>">
                <span class="application-review-node"><i class="bi <?= $app['manager_name'] ? 'bi-check-lg' : 'bi-hourglass-split' ?>" aria-hidden="true"></i></span>
                <div><div class="application-review-title"><strong>Manager decision</strong><span><?= $app['manager_name'] ? 'Completed' : 'Awaiting decision' ?></span></div>
                    <p><?= $app['manager_name'] ? h($app['manager_name'] . ' · ' . date_label($app['approved_date'])) : 'The manager will make a decision after the staff check.' ?></p>
                    <?php if ($app['remarks']): ?><p class="timeline-note"><?= h($app['remarks']) ?></p><?php endif; ?>
                </div>
            </li>
        </ol>
    </section>
    <?php
}

function application_files(mysqli $conn, int $id): array
{
    return $conn->execute_query(
        'SELECT doc_id, file_path FROM application_documents WHERE application_id = ? AND is_deleted = 0 AND file_content IS NOT NULL',
        [$id]
    )->fetch_all(MYSQLI_ASSOC);
}

