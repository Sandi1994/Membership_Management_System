<?php

function show_application(array $app, array $files): void
{
    ?>
    <section class="workspace-panel">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h2 class="mb-0"><?= h($app['request_type']) ?> application #<?= h($app['application_id']) ?></h2>
            <?php state_badge($app['m_status']); ?>
        </div>
        <dl class="row mb-0">
            <dt class="col-sm-4">Applicant</dt>
            <dd class="col-sm-8"><?= h($app['f_name'] . ' ' . $app['l_name']) ?> · <?= h($app['user_no']) ?></dd>
            <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= h($app['email']) ?></dd>
            <dt class="col-sm-4">Tier and quoted fee</dt>
            <dd class="col-sm-8"><?= h($app['tier']) ?>
                <?= $app['quoted_fee'] === null ? '' : ' · ' . h(money($app['quoted_fee'])) ?></dd>
            <dt class="col-sm-4">Automatic eligibility check</dt>
            <dd class="col-sm-8"><?= h($app['eligibility_result'] ?? 'Unavailable') ?></dd>
            <dt class="col-sm-4">Submitted</dt><dd class="col-sm-8"><?= h(date_label($app['submitted_date'])) ?></dd>
            <dt class="col-sm-4">Qualification</dt><dd class="col-sm-8"><?= h($app['qualification']) ?></dd>
            <dt class="col-sm-4">Years of experience</dt><dd class="col-sm-8"><?= h($app['industry_experience']) ?></dd>
            <dt class="col-sm-4">Professional background</dt>
            <dd class="col-sm-8"><?= h(TRACKS[$app['professional_track']] ?? $app['professional_track']) ?></dd>
            <dt class="col-sm-4">Profession and organisation</dt>
            <dd class="col-sm-8"><?= h(implode(' · ', array_filter([$app['profession'], $app['organisation']]))) ?></dd>
            <dt class="col-sm-4">Contact</dt>
            <dd class="col-sm-8"><?= h(implode(' · ', array_filter([$app['address'], $app['city'], $app['phone']]))) ?></dd>
            <dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8"><?= h(date_label($app['dob'])) ?></dd>
            <dt class="col-sm-4">Supporting evidence</dt>
            <dd class="col-sm-8">
                <?php if (!$files): ?>None attached<?php endif; ?>
                <?php foreach ($files as $file): ?>
                    <a class="d-block" href="../payments/download.php?kind=application&amp;id=<?= h($file['doc_id']) ?>">
                        <?= h($file['file_path']) ?>
                    </a>
                <?php endforeach; ?>
            </dd>
        </dl>
    </section>
    <section class="workspace-panel">
        <h2>Review history</h2>
        <p class="mb-2">Staff check
            <?php if ($app['checker_name']): ?>
                · <?= h($app['checker_name']) ?> · <?= h(date_label($app['checked_date'])) ?>
            <?php else: ?>· Awaiting review<?php endif; ?>
        </p>
        <?php if ($app['check_notes']): ?><p class="timeline-note"><?= h($app['check_notes']) ?></p><?php endif; ?>
        <p class="mb-0">Manager decision
            <?php if ($app['manager_name']): ?>
                · <?= h($app['manager_name']) ?> · <?= h(date_label($app['approved_date'])) ?>
            <?php else: ?>· Awaiting decision<?php endif; ?>
        </p>
        <?php if ($app['remarks']): ?><p class="timeline-note mt-2 mb-0"><?= h($app['remarks']) ?></p><?php endif; ?>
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

