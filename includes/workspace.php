<?php

require_once __DIR__ . '/account.php';
require_once __DIR__ . '/forms.php';

function workspace_assets(string $baseUrl): void
{
    ?>
    <link href="<?= h($baseUrl) ?>assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= h($baseUrl) ?>assets/css/icons.css" rel="stylesheet">
    <link href="<?= h($baseUrl) ?>assets/css/workspace.css" rel="stylesheet">
    <script src="<?= h($baseUrl) ?>assets/js/bootstrap.bundle.min.js" defer></script>
    <script src="<?= h($baseUrl) ?>assets/js/forms.js" defer></script>
    <?php
}

function workspace_header(?array $account, string $current, string $baseUrl, bool $publicPage = false): void
{
    $role = (int)($account['role_id'] ?? 0);
    $manager = $role === MANAGER;
    $office = $manager || $role === STAFF;
    $tiers = ['Membership tiers', 'award', 'membership_tier/category_list.php'];
    if (!$account || $publicPage) {
        $navigation = [
            ['Home', 'house', 'index.php'],
            ['Membership', 'award', [
                ['Membership overview', 'person-vcard', 'index.php#categories'],
                $tiers,
            ]],
            ['About', 'info-circle', 'index.php#about'],
            ['Benefits', 'check2-circle', 'index.php#benefits'],
            ['Contact', 'envelope', 'index.php#contact'],
        ];
    } else {
        $membership = $office ? [
            ['Applications', 'file-earmark-text', 'membership_application/review.php'],
            ['Member directory', 'person-vcard', 'memberships/membership_list.php'],
            ['Subscriptions', 'arrow-repeat', 'subscription/subscription_list.php'],
            $tiers,
        ] : [
            ['My applications', 'file-earmark-text', 'membership_application/application.php'],
            ['My membership', 'person-vcard', 'memberships/membership_view.php'],
            ['My subscriptions', 'arrow-repeat', 'subscription/subscription_list.php'],
            $tiers,
        ];
        $payments = [
            [$office ? 'Payment review' : 'My payments', 'credit-card', 'payments/payment_list.php'],
            [$office ? 'Receipts and certificates' : 'My receipts and certificates', 'receipt', 'payments/payment_list.php?stage=Success'],
        ];
        if (!$office) {
            $payments[] = ['Submit payment', 'plus-circle', 'payments/payment_create.php'];
        }
        $navigation = [
            ['Dashboard', 'grid-1x2', 'dashboard.php'],
            ['Membership', 'person-vcard', $membership],
            ['Payments', 'credit-card', $payments],
        ];
        if ($office) {
            $operations = [
                ['Reports', 'bar-chart-line', 'admin/reports.php'],
                ['Renewal reminders', 'bell', 'email__templates/reminders.php'],
            ];
            if ($manager) {
                $operations[] = ['Email templates', 'envelope', 'email__templates/template_list.php'];
                $operations[] = ['Audit log', 'journal-check', 'audit_logs/audit_list.php'];
                $operations[] = ['Settings', 'sliders', 'admin/settings.php'];
            }
            $navigation[] = ['User accounts', 'people', 'user/user_find.php'];
            $navigation[] = ['Operations', 'gear', $operations];
        } else {
            $navigation[] = ['My profile', 'person-circle', 'my_profile.php'];
        }
    }
    $name = $account ? trim($account['f_name'] . ' ' . $account['l_name']) : '';
    $roleLabel = match ($role) {
        MANAGER => 'Membership Manager',
        STAFF => 'Membership Staff',
        MEMBER => 'Member',
        default => 'Non-member',
    };
    $initials = $account ? mb_strtoupper(mb_substr($account['f_name'], 0, 1) . mb_substr($account['l_name'], 0, 1)) : '';
    ?>
<a class="workspace-skip" href="#workspace-main">Skip to content</a>
<header class="workspace-header">
    <nav class="navbar navbar-expand-lg" aria-label="<?= !$account || $publicPage ? 'Public website' : 'Workspace' ?>">
        <div class="container workspace-shell">
            <a class="navbar-brand workspace-brand" href="<?= h($baseUrl) ?><?= $account && !$publicPage ? 'dashboard.php' : 'index.php' ?>">
                <span class="workspace-brand-icon"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></span>
                <span>Membership System</span>
            </a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#workspace-navigation"
                    aria-controls="workspace-navigation" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse workspace-nav" id="workspace-navigation">
                <ul class="navbar-nav mx-lg-auto">
                    <?php foreach ($navigation as [$label, $icon, $destination]): ?>
                        <?php if (is_array($destination)): ?>
                            <?php $selected = in_array($current, array_column($destination, 2), true); ?>
                            <li class="nav-item dropdown">
                                <button type="button" class="nav-link dropdown-toggle<?= $selected ? ' selected' : '' ?>"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i> <?= h($label) ?>
                                </button>
                                <ul class="dropdown-menu">
                                    <?php foreach ($destination as [$linkLabel, $linkIcon, $path]): ?>
                                        <li><a class="dropdown-item<?= $current === $path ? ' active' : '' ?>"
                                            <?= $current === $path ? 'aria-current="page"' : '' ?> href="<?= h($baseUrl . $path) ?>">
                                            <i class="bi bi-<?= h($linkIcon) ?>" aria-hidden="true"></i> <?= h($linkLabel) ?>
                                        </a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link<?= $current === $destination ? ' selected' : '' ?>"
                                <?= $current === $destination ? 'aria-current="page"' : '' ?> href="<?= h($baseUrl . $destination) ?>">
                                <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i> <?= h($label) ?>
                            </a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
                <div class="workspace-account">
                    <?php if ($account): ?>
                        <div class="dropdown">
                            <button type="button" class="workspace-account-button dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="workspace-avatar" aria-hidden="true"><?= h($initials ?: 'U') ?></span>
                                <span class="workspace-account-name"><?= h($name) ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li class="dropdown-header">
                                    <?= h($roleLabel) ?>
                                    <?php if ($publicPage): ?>
                                        <span class="d-block">User no. <?= h($account['user_no'] ?? '—') ?></span>
                                        <?php if (!empty($account['membership_no'])): ?><span class="d-block">Membership no. <?= h($account['membership_no']) ?></span><?php endif; ?>
                                        <span class="d-block text-break"><?= h($account['email']) ?></span>
                                    <?php endif; ?>
                                </li>
                                <?php if ($publicPage): ?>
                                    <li><a class="dropdown-item" href="<?= h($baseUrl) ?>dashboard.php">
                                        <i class="bi bi-grid-1x2" aria-hidden="true"></i> Dashboard
                                    </a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="<?= h($baseUrl) ?>index.php">
                                        <i class="bi bi-house" aria-hidden="true"></i> Public website
                                    </a></li>
                                <?php endif; ?>
                                <?php if ($office || $publicPage): ?>
                                    <li><a class="dropdown-item<?= $current === 'my_profile.php' ? ' active' : '' ?>" href="<?= h($baseUrl) ?>my_profile.php">
                                        <i class="bi bi-person-circle" aria-hidden="true"></i> My profile
                                    </a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= h($baseUrl) ?>auth/logout.php">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out
                                </a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-outline-success btn-sm" href="<?= h($baseUrl) ?>auth/login.php">Sign in</a>
                        <a class="btn btn-success btn-sm" href="<?= h($baseUrl) ?>auth/register.php">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
    <?php
}

function workspace_start(string $title, ?array $account, string $current, string $baseUrl = '../',
    string $description = '', bool $showHeading = true): void
{
    $message = $_SESSION['membership_message'] ?? '';
    unset($_SESSION['membership_message']);
    $dashboardPage = $current === 'dashboard.php';
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Membership System</title>
    <?php workspace_assets($baseUrl); ?>
</head>
<body class="workspace-body<?= $dashboardPage ? ' dashboard-body' : '' ?>">
<?php workspace_header($account, $current, $baseUrl); ?>
<main class="<?= $dashboardPage ? 'container-fluid dashboard-main' : 'container workspace-shell workspace-main' ?>" id="workspace-main" tabindex="-1">
    <?php if ($showHeading): ?>
        <div class="workspace-heading">
            <h1><?= h($title) ?></h1>
            <?php if ($description !== ''): ?><p><?= h($description) ?></p><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="alert alert-success" role="status"><?= h($message) ?></div>
    <?php endif; ?>
    <?php
}

function workspace_end(): void
{
    echo "</main>\n</body>\n</html>";
}

function show_error(string $message): void
{
    if ($message !== '') {
        echo '<div class="alert alert-danger" role="alert">' . h($message) . '</div>';
    }
}

function state_badge(string $state): void
{
    echo '<span class="state state-' . state_class($state) . '">' . h($state) . '</span>';
}

function csrf_input(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . h(form_token()) . '">';
}
