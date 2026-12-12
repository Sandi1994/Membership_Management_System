<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/pdf_document.php';

$account = require_account($conn, '../', [NON_MEMBER, MEMBER, MANAGER, STAFF]);
$kind = field($_GET, 'kind');
$id = whole_number(field($_GET, 'id'), 1, PHP_INT_MAX) ?? 0;
$canReview = in_array((int)$account['role_id'], [MANAGER, STAFF], true);
$accessUser = $canReview ? 0 : (int)$account['user_id'];

function missing_record(): never
{
    http_response_code(404);
    exit('Document unavailable.');
}

function send_file(string $name, string $mime, string $content): never
{
    header('Content-Type: ' . $mime);
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name));
    header('Content-Length: ' . strlen($content));
    echo $content;
    exit;
}

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if ($kind === 'application' || $kind === 'payment') {
    $sql = $kind === 'application'
        ? 'SELECT d.file_path AS name, d.mime_type, d.file_content
           FROM application_documents d JOIN membership_application a ON a.application_id = d.application_id
           WHERE d.doc_id = ? AND d.is_deleted = 0 AND (? = 0 OR a.user_id = ?)'
        : 'SELECT p.slip_path AS name, p.mime_type, p.file_content
           FROM payments p JOIN membership_subscription s ON s.subscription_id = p.subscription_id
           JOIN members m ON m.member_id = s.member_id
           WHERE p.payment_id = ? AND (? = 0 OR m.user_id = ?)';
    $file = $conn->execute_query($sql, [$id, $accessUser, $accessUser])->fetch_assoc();
    if (!$file || $file['file_content'] === null ||
        !in_array($file['mime_type'], ['application/pdf', 'image/jpeg', 'image/png'], true)) {
        missing_record();
    }
    send_file($file['name'], $file['mime_type'], $file['file_content']);
}

if (!in_array($kind, ['receipt', 'certificate'], true)) {
    missing_record();
}
$doc = $conn->execute_query(
    "SELECT p.amount, p.reference_no, p.payemnt_date, pm.description AS method,
            s.s_type, s.s_status, s.start_date, s.end_date, s.cancelled_at, m.membership_no,
            COALESCE(cert.member_name, CONCAT(u.f_name, ' ', u.l_name)) AS member_name,
            COALESCE(cert.tier_name, c.name) AS tier,
            r.receipt_no, r.issued_at AS receipt_issued, cert.certificate_no, cert.issued_at AS cert_issued
     FROM payments p JOIN payment_method pm ON pm.pm_id = p.pm_id
     JOIN membership_subscription s ON s.subscription_id = p.subscription_id
     JOIN membership_category c ON c.category_id = s.category_id
     JOIN members m ON m.member_id = s.member_id JOIN users u ON u.user_id = m.user_id
     LEFT JOIN payment_receipts r ON r.payment_id = p.payment_id
     LEFT JOIN membership_certificates cert ON cert.subscription_id = s.subscription_id
     WHERE p.payment_id = ? AND p.status = 'Success' AND (? = 0 OR m.user_id = ?)",
    [$id, $accessUser, $accessUser]
)->fetch_assoc();
if (!$doc || !$doc[$kind . '_no']) {
    missing_record();
}

$fields = [
    'Member' => $doc['member_name'],
    'Membership number' => $doc['membership_no'] ?? 'Unavailable',
    'Membership tier' => $doc['tier'],
    'Membership period' => date_label($doc['start_date']) . ' to ' . date_label($doc['end_date']),
];
$number = $doc[$kind . '_no'];
if ($kind === 'receipt') {
    $title = 'Payment receipt';
    $fields += [
        'Amount verified' => money($doc['amount']),
        'Payment method and reference' => $doc['method'] . ' / ' . $doc['reference_no'],
        'Issued' => date_label($doc['receipt_issued']),
    ];
} else {
    $title = 'Membership certificate';
    $fields['Issued'] = date_label($doc['cert_issued']);
    if ($doc['s_status'] === 'Cancelled') {
        $fields['Membership record'] = 'Cancelled ' . date_label($doc['cancelled_at']);
    } elseif ($doc['s_status'] === 'Inactive') {
        $fields['Membership record'] = 'Superseded by an upgrade';
    }
}
if (field($_GET, 'format') !== 'print') {
    $pdf = membership_pdf($title, $number, $fields);
    if ($pdf !== null) {
        send_file($number . '.pdf', 'application/pdf', $pdf);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($number) ?> | <?= h($title) ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <style>
        body { color: #193429; }
        main { max-width: 46rem; margin: 2rem auto; padding: 1.5rem; overflow-wrap: anywhere; }
        .document-heading { border-top: .5rem solid #25634f; border-bottom: 1px solid #dce6db; padding: 1.5rem 0; }
        @media print { .print-action { display: none; } main { margin: 0 auto; } }
    </style>
</head>
<body>
<main>
    <header class="document-heading">
        <p class="mb-2">Membership and Subscription Management System</p>
        <h1><?= h($title) ?></h1>
        <p class="mb-0"><?= h($number) ?></p>
    </header>
    <dl class="pt-4">
        <?php foreach ($fields as $label => $value): ?>
            <dt><?= h($label) ?></dt><dd class="mb-3"><?= h($value) ?></dd>
        <?php endforeach; ?>
    </dl>
    <div class="print-action">
        <button type="button" class="btn btn-success" onclick="window.print()">Print / Save as PDF</button>
    </div>
</main>
</body>
</html>

