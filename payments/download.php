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
    "SELECT p.payment_id, p.amount, p.reference_no, p.payemnt_date, pm.description AS method,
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
        'Payment reference' => 'PAY-' . str_pad((string)$doc['payment_id'], 6, '0', STR_PAD_LEFT),
        'Transaction reference' => $doc['reference_no'],
        'Payment method' => $doc['method'],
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
        :root { --mc-green:#195b49; --mc-deep:#174536; --mc-teal:#168477; --mc-gold:#c9ad55; --mc-ink:#203b32; --mc-muted:#68766f; --mc-pale:#f3f7f2; }
        * { box-sizing:border-box; }
        body { color:var(--mc-ink); background:#edf2ec; font-family:Arial,Helvetica,sans-serif; }
        main { max-width:58rem; margin:2rem auto; padding:1.25rem; overflow-wrap:anywhere; }
        .brand-lockup { display:flex; align-items:center; gap:.8rem; }
        .brand-mark { width:42px; height:42px; border-radius:12px; background:var(--mc-gold); display:inline-flex; align-items:center; justify-content:center; padding:8px; flex:none; }
        .brand-mark svg { width:27px; height:27px; display:block; }
        .brand-name { color:var(--mc-green); font-weight:800; letter-spacing:.12em; font-size:.78rem; }
        .document-heading { background:var(--mc-deep); color:#fff; border-radius:14px 14px 0 0; padding:1.5rem 1.7rem; border-bottom:5px solid var(--mc-gold); }
        .document-heading .brand-name { color:#fff; }
        .document-heading h1 { margin:1.2rem 0 .25rem; font-size:2rem; font-weight:750; }
        .document-heading p { color:#e1ebe5; }
        .receipt-sheet { background:#fff; border:1px solid #dce6dc; border-radius:14px; overflow:hidden; box-shadow:0 12px 30px rgba(23,69,54,.07); }
        .receipt-content { padding:1.6rem 1.8rem 1.8rem; }
        .receipt-status { display:inline-block; border-radius:999px; padding:.4rem .8rem; background:#e6f3eb; color:#176348; font-weight:700; font-size:.78rem; }
        .receipt-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        .receipt-item { padding:.85rem 1rem; background:var(--mc-pale); border:1px solid #e0e9df; border-radius:9px; min-width:0; }
        .receipt-item dt { color:#61756a; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.07em; margin-bottom:.35rem; }
        .receipt-item dd { margin:0; font-weight:600; overflow-wrap:anywhere; }
        .receipt-item.amount { background:#edf5ef; border-left:4px solid var(--mc-teal); }
        .receipt-item.amount dd { color:var(--mc-green); font-size:1.35rem; }
        .receipt-footer { border-top:1px solid #e2e9e1; margin-top:1.3rem; padding-top:1rem; color:var(--mc-muted); font-size:.82rem; }
        .certificate-page { box-sizing:border-box; width:100%; min-height:650px; margin:0 auto; padding:3rem 3.5rem; background:linear-gradient(112deg,#e9f2e3 0%,#f7f4df 50%,#e8f1e4 100%); border:5px solid var(--mc-green); box-shadow:0 8px 28px rgba(25,52,41,.08); text-align:center; position:relative; }
        .certificate-page:before { content:""; position:absolute; inset:9px; border:2px solid var(--mc-gold); pointer-events:none; }
        .certificate-brand { display:flex; justify-content:center; align-items:center; gap:.75rem; margin-bottom:1.1rem; padding:.65rem 1rem; border-bottom:3px solid var(--mc-gold); }
        .certificate-kicker { color:var(--mc-green); font-size:.76rem; font-weight:800; letter-spacing:.15em; text-transform:uppercase; }
        .certificate-rule { width:76px; height:4px; margin:1rem auto; background:var(--mc-gold); }
        .certificate-title { margin:1rem 0 .5rem; color:var(--mc-deep); font-family:Georgia,"Times New Roman",serif; font-size:2.45rem; font-weight:600; }
        .certificate-intro { color:var(--mc-muted); margin:1.5rem 0 .6rem; }
        .certificate-name { margin:.3rem 0 1rem; color:var(--mc-deep); font-family:Georgia,"Times New Roman",serif; font-size:2rem; font-weight:700; }
        .certificate-copy { color:#52645a; margin:.4rem 0; }
        .certificate-tier { display:inline-block; color:var(--mc-deep); background:#f5edcf; border:1px solid #dfca83; border-radius:999px; padding:.45rem 1.35rem; font-size:1.15rem; font-weight:800; margin:.65rem 0 1rem; }
        .certificate-meta { display:grid; grid-template-columns:repeat(3,1fr); gap:1rem; margin:1.8rem auto 0; padding:1rem .5rem; border-top:2px solid var(--mc-gold); border-bottom:1px solid #dce8df; background:#f1f6f1; max-width:760px; }
        .certificate-meta strong { display:block; color:var(--mc-green); font-size:.72rem; letter-spacing:.06em; text-transform:uppercase; }
        .certificate-meta span { display:block; margin-top:.35rem; }
        .certificate-number { margin:1.5rem auto 0; padding:.55rem 1rem; display:inline-block; color:var(--mc-green); background:#f7f1dc; border-radius:5px; font-size:.8rem; font-weight:700; letter-spacing:.04em; }
        .print-action { margin-top:1rem; }
        @media(max-width:650px) { .receipt-grid{grid-template-columns:1fr}.certificate-page{padding:2rem 1.4rem}.certificate-meta{grid-template-columns:1fr}.certificate-title{font-size:1.8rem} }
        @media print {
            body { background:#fff; }
            .print-action { display:none !important; }
            main { max-width:none; margin:0; padding:0; }
            .certificate-page { width:100%; min-height:185mm; margin:0; padding:24mm 22mm; background:linear-gradient(112deg,#e9f2e3 0%,#f7f4df 50%,#e8f1e4 100%); box-shadow:none; break-inside:avoid; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .receipt-sheet { box-shadow:none; border:0; }
            .document-heading,.receipt-item,.receipt-status { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            @page { size:<?= $kind === 'receipt' ? 'A4 portrait' : 'A4 landscape' ?>; margin:10mm; }
        }
    </style>
</head>
<body>
<main>
    <?php if ($kind === 'certificate'): ?>
        <section class="certificate-page">
            <div class="certificate-brand">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><path fill="#fff" d="M2 11.5 16 5l14 6.5L16 18 2 11.5Zm5 3.1 9 4.2 9-4.2v6.1c-5.1 4.2-12.9 4.2-18 0v-6.1Z"/><path d="M28.5 12v8" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/><circle cx="28.5" cy="21.5" r="1.5" fill="#fff"/></svg></span>
                <span class="certificate-kicker">MemberConnect<br>Membership &amp; Subscription Management</span>
            </div>
            <div class="certificate-rule"></div>
            <h1 class="certificate-title">Certificate of Membership</h1>
            <p class="certificate-intro">This is to certify that</p>
            <div class="certificate-name"><?= h($doc['member_name']) ?></div>
            <p class="certificate-copy">has been granted membership of the institute</p>
            <div class="certificate-tier"><?= h($doc['tier']) ?> Membership</div>
            <p class="certificate-copy">and is recognised as a member in good standing for the membership period stated below.</p>
            <div class="certificate-meta">
                <div><strong>Membership number</strong><span><?= h($doc['membership_no'] ?? 'Unavailable') ?></span></div>
                <div><strong>Membership period</strong><span><?= h(date_label($doc['start_date']) . ' to ' . date_label($doc['end_date'])) ?></span></div>
                <div><strong>Date issued</strong><span><?= h(date_label($doc['cert_issued'])) ?></span></div>
            </div>
            <div class="certificate-number">Certificate reference: <?= h($number) ?></div>
        </section>
    <?php else: ?>
        <section class="receipt-sheet">
            <header class="document-heading">
                <div class="brand-lockup">
                    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><path fill="#fff" d="M2 11.5 16 5l14 6.5L16 18 2 11.5Zm5 3.1 9 4.2 9-4.2v6.1c-5.1 4.2-12.9 4.2-18 0v-6.1Z"/><path d="M28.5 12v8" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/><circle cx="28.5" cy="21.5" r="1.5" fill="#fff"/></svg></span>
                    <span class="brand-name">MEMBERCONNECT<br><small>MEMBERSHIP &amp; SUBSCRIPTION MANAGEMENT</small></span>
                </div>
                <h1>Payment receipt</h1>
                <p class="mb-0"><?= h($number) ?></p>
            </header>
            <div class="receipt-content">
                <p><span class="receipt-status">Payment verified</span></p>
                <dl class="receipt-grid">
                    <?php foreach ($fields as $label => $value): ?>
                        <div class="receipt-item <?= $label === 'Amount verified' ? 'amount' : '' ?>">
                            <dt><?= h($label) ?></dt><dd><?= h($value) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <div class="receipt-footer">Thank you for your payment. This receipt confirms that your payment has been verified by the Membership Management Team.</div>
            </div>
        </section>
    <?php endif; ?>
    <div class="print-action">
        <button type="button" class="btn btn-success" onclick="window.print()">Print / Save as PDF</button>
    </div>
</main>
</body>
</html>

