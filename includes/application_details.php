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
                <p>
                    Application Reference:
                    <strong><?= h(application_reference((int)$app['application_id'])) ?></strong>
                    · <?= h($app['tier']) ?> membership request
                    · Submitted <?= h(date_label($app['submitted_date'])) ?>
                </p>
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
    <?php
    $applicationRejected = ($app['m_status'] ?? '') === 'Rejected';
    $staffCleared = in_array(($app['m_status'] ?? ''), ['Checked', 'Approved'], true);
    $paymentStatus = $app['payment_status'] ?? null;
    $paymentSubmitted = !empty($app['payment_id']);
    $paymentVerified = $paymentStatus === 'Success';
    $subscriptionActive = ($app['payment_stage'] ?? '') === 'Active';
    ?>
    <section class="workspace-panel application-review-panel">
        <div class="application-detail-section-heading">
            <span class="workspace-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></span>
            <div>
                <h2>Application progress</h2>
                <p>Follow the application, payment verification and membership activation stages.</p>
            </div>
        </div>
        <ol class="application-review-timeline">
            <li class="is-complete">
                <span class="application-review-node"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                <div>
                    <div class="application-review-title"><strong>Application submitted</strong><span>Completed</span></div>
                    <p>Your application and eligibility details have been submitted.</p>
                    <p class="timeline-note">Reference: <?= h(application_reference((int)$app['application_id'])) ?> · <?= h(date_label($app['submitted_date'])) ?></p>
                </div>
            </li>
            <li class="<?= $applicationRejected || $staffCleared ? 'is-complete' : 'is-waiting' ?>">
                <span class="application-review-node"><i class="bi <?= $applicationRejected || $staffCleared ? 'bi-check-lg' : 'bi-hourglass-split' ?>" aria-hidden="true"></i></span>
                <div>
                    <div class="application-review-title"><strong>Staff application review</strong><span><?= $applicationRejected ? 'Rejected' : ($staffCleared ? 'Approved for payment' : 'Awaiting review') ?></span></div>
                    <p><?= !empty($app['checker_name']) ? h($app['checker_name'] . ' · ' . date_label($app['checked_date'])) : 'Membership Ops will review your application and supporting documents.' ?></p>
                    <?php
                    // Older rejected applications may have the same reason in both columns.
                    // Prefer remarks, fall back to check_notes, and display it only once.
                    $reviewNote = $applicationRejected
                        ? (!empty($app['remarks']) ? $app['remarks'] : ($app['check_notes'] ?? ''))
                        : ($app['check_notes'] ?? '');
                    ?>
                    <?php if ($reviewNote !== ''): ?>
                        <p class="timeline-note">
                            <?= $applicationRejected ? '<strong>Reason for rejection:</strong> ' : '' ?><?= h($reviewNote) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </li>
            <li class="<?= $paymentSubmitted ? 'is-complete' : 'is-waiting' ?>">
                <span class="application-review-node"><i class="bi <?= $paymentSubmitted ? 'bi-check-lg' : 'bi-hourglass-split' ?>" aria-hidden="true"></i></span>
                <div>
                    <div class="application-review-title"><strong>Payment submission</strong><span><?= $paymentSubmitted ? 'Submitted · ' . h($paymentStatus) : ($staffCleared ? 'Awaiting payment' : 'Not available yet') ?></span></div>
                    <p><?= $paymentSubmitted ? 'Payment submitted on ' . h(date_label($app['payment_submitted_at'])) . '.' : ($staffCleared ? 'Your application has been cleared. Please submit the required fee and payment evidence.' : 'This stage becomes available after staff approves your application.') ?></p>
                    <?php if ($paymentStatus === 'On Hold' || $paymentStatus === 'Decline'): ?><p class="timeline-note">Payment review: <?= h($paymentStatus) ?><?= !empty($app['payment_notes']) ? ' · ' . h($app['payment_notes']) : '' ?></p><?php endif; ?>
                </div>
            </li>
            <li class="<?= $paymentVerified ? 'is-complete' : 'is-waiting' ?>">
                <span class="application-review-node"><i class="bi <?= $paymentVerified ? 'bi-check-lg' : 'bi-hourglass-split' ?>" aria-hidden="true"></i></span>
                <div>
                    <div class="application-review-title"><strong>Staff payment verification</strong><span><?= $paymentVerified ? 'Verified' : ($paymentSubmitted ? 'Awaiting verification' : 'Not started') ?></span></div>
                    <p><?= $paymentVerified && !empty($app['payment_verifier']) ? h($app['payment_verifier'] . ' · ' . date_label($app['payment_verified_at'])) : 'Membership Ops will verify the payment amount, reference and supporting evidence.' ?></p>
                </div>
            </li>
            <li class="<?= $subscriptionActive ? 'is-complete' : 'is-waiting' ?>">
                <span class="application-review-node"><i class="bi <?= $subscriptionActive ? 'bi-check-lg' : 'bi-hourglass-split' ?>" aria-hidden="true"></i></span>
                <div>
                    <div class="application-review-title"><strong>Membership activation</strong><span><?= $subscriptionActive ? 'Active' : ($paymentVerified ? 'Being completed' : 'Not activated') ?></span></div>
                    <p><?= $subscriptionActive ? 'Your membership is active. Your membership number, receipt and certificate are now available.' : 'Your membership will be activated automatically after staff successfully verifies your payment.' ?></p>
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

