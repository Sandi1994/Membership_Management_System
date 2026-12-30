<?php

// Lightweight one-page MemberConnect PDFs using built-in Helvetica fonts.
function pdf_text(string $value): ?string
{
    $text = @iconv('UTF-8', 'Windows-1252', $value);
    return $text === false ? null : preg_replace('/[\x00-\x1F\x7F]/', ' ', $text);
}

function pdf_literal(string $text): string
{
    return '(' . strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
}

function pdf_text_at(string &$commands, string $text, float $x, float $y, int $size = 12, bool $bold = false, string $rgb = '0.10 0.25 0.20'): void
{
    $safe = pdf_text($text);
    if ($safe === null) {
        return;
    }
    $font = $bold ? '/F2' : '/F1';
    $commands .= "$rgb rg BT $font $size Tf $x $y Td " . pdf_literal($safe) . " Tj ET\n";
}

function pdf_logo(string &$commands, float $x, float $y, float $scale = 1): void
{
    // MemberConnect logo: gold rounded-style tile with a white graduation cap.
    $commands .= "0.84 0.72 0.39 rg " . $x . " " . $y . " " . (36*$scale) . " " . (36*$scale) . " re f\n";
    // Mortarboard top (white diamond) and lower cap band.
    $commands .= "1 1 1 rg " . ($x+6*$scale) . " " . ($y+20*$scale) . " m "
        . ($x+18*$scale) . " " . ($y+26*$scale) . " l "
        . ($x+30*$scale) . " " . ($y+20*$scale) . " l "
        . ($x+18*$scale) . " " . ($y+14*$scale) . " l h f\n";
    $commands .= "1 1 1 rg " . ($x+11*$scale) . " " . ($y+18*$scale) . " m "
        . ($x+11*$scale) . " " . ($y+12*$scale) . " l "
        . ($x+18*$scale) . " " . ($y+9*$scale) . " l "
        . ($x+25*$scale) . " " . ($y+12*$scale) . " l "
        . ($x+25*$scale) . " " . ($y+18*$scale) . " l "
        . ($x+18*$scale) . " " . ($y+21*$scale) . " l h f\n";
    // Tassel.
    $commands .= "1 1 1 RG 1.2 w " . ($x+29*$scale) . " " . ($y+20*$scale) . " m "
        . ($x+31*$scale) . " " . ($y+14*$scale) . " l S\n";
    $commands .= "1 1 1 rg " . ($x+29.5*$scale) . " " . ($y+11*$scale) . " " . (2*$scale) . " " . (3*$scale) . " re f\n";
}

function membership_pdf(string $title, string $number, array $fields): ?string
{
    $isCertificate = stripos($title, 'certificate') !== false;
    $w = $isCertificate ? 842 : 595;
    $h = $isCertificate ? 595 : 842;
    $commands = '';

    if ($isCertificate) {
        // Landscape certificate: stronger MemberConnect green and gold brand accents.
        $commands .= "1 1 1 rg 0 0 $w $h re f\n";
        $commands .= "0.10 0.38 0.29 rg 0 0 842 12 re f\n";
        $commands .= "0.10 0.38 0.29 RG 4 w 18 18 806 559 re S\n";
        $commands .= "0.84 0.72 0.39 RG 1.4 w 27 27 788 541 re S\n";
        pdf_logo($commands, 404, 520, 1);
        pdf_text_at($commands, 'MEMBERCONNECT  |  MEMBERSHIP & SUBSCRIPTION MANAGEMENT', 218, 493, 10, true, '0.10 0.38 0.29');
        $commands .= "0.84 0.72 0.39 rg 380 467 82 3 re f\n";
        pdf_text_at($commands, 'CERTIFICATE OF MEMBERSHIP', 190, 438, 27, true, '0.10 0.25 0.20');
        pdf_text_at($commands, 'This is to certify that', 350, 390, 13, false, '0.38 0.43 0.40');
        $member = (string)($fields['Member'] ?? '');
        $memberSafe = pdf_text($member);
        if ($memberSafe === null) return null;
        $memberSize = strlen($memberSafe) > 34 ? 21 : 26;
        $memberWidthApprox = strlen($memberSafe) * $memberSize * 0.48;
        pdf_text_at($commands, $memberSafe, max(80, ($w-$memberWidthApprox)/2), 350, $memberSize, true, '0.10 0.25 0.20');
        pdf_text_at($commands, 'has been granted', 365, 315, 12, false, '0.38 0.43 0.40');
        $commands .= "0.96 0.93 0.82 rg 270 274 302 28 re f\n";
        pdf_text_at($commands, (string)($fields['Membership tier'] ?? '') . ' Membership', 302, 283, 16, true, '0.10 0.38 0.29');
        pdf_text_at($commands, 'and is recognised as a member in good standing for the period below.', 246, 258, 11, false, '0.38 0.43 0.40');
        $meta = [
            ['MEMBERSHIP NUMBER', (string)($fields['Membership number'] ?? 'Unavailable')],
            ['MEMBERSHIP PERIOD', (string)($fields['Membership period'] ?? '')],
            ['DATE ISSUED', (string)($fields['Issued'] ?? '')],
        ];
        $xs = [105, 340, 600];
        $commands .= "0.94 0.97 0.94 rg 82 166 678 60 re f\n";
        foreach ($meta as $i => $item) {
            pdf_text_at($commands, $item[0], $xs[$i], 205, 9, true, '0.10 0.38 0.29');
            $value = pdf_text($item[1]);
            if ($value === null) return null;
            pdf_text_at($commands, $value, $xs[$i], 180, strlen($value) > 28 ? 9 : 11, false, '0.10 0.25 0.20');
        }
        $commands .= "0.84 0.72 0.39 RG 1.8 w 105 160 m 737 160 l S\n";
        pdf_text_at($commands, 'Certificate reference: ' . $number, 337, 130, 9, false, '0.42 0.47 0.44');
        pdf_text_at($commands, 'MEMBERCONNECT', 370, 65, 9, true, '0.10 0.38 0.29');
    } else {
        // Portrait payment receipt / invoice.
        $commands .= "1 1 1 rg 0 0 $w $h re f\n";
        $commands .= "0.10 0.38 0.29 rg 0 720 595 122 re f\n";
        pdf_logo($commands, 48, 770, 1);
        pdf_text_at($commands, 'MEMBERCONNECT', 96, 798, 17, true, '1 1 1');
        pdf_text_at($commands, 'MEMBERSHIP & SUBSCRIPTION MANAGEMENT', 96, 778, 8, true, '0.88 0.91 0.88');
        pdf_text_at($commands, 'PAYMENT RECEIPT', 48, 744, 21, true, '1 1 1');
        pdf_text_at($commands, $number, 48, 726, 10, false, '1 1 1');
        $y = 670;
        $commands .= "0.84 0.72 0.39 rg 48 690 499 4 re f\n";
        $commands .= "0.94 0.97 0.94 rg 44 62 507 610 re f\n";
        foreach ($fields as $label => $value) {
            $text = pdf_text((string)$value);
            if ($text === null) return null;
            pdf_text_at($commands, strtoupper((string)$label), 52, $y, 9, true, '0.10 0.38 0.29');
            $y -= 21;
            $lines = explode("\n", wordwrap($text, 68, "\n", true));
            foreach ($lines as $line) {
                pdf_text_at($commands, $line, 52, $y, 11, false, '0.10 0.25 0.20');
                $y -= 16;
            }
            $commands .= "0.88 0.90 0.87 RG 0.5 w 48 " . ($y-7) . " m 547 " . ($y-7) . " l S\n";
            $y -= 22;
        }
        if ($y < 55) return null;
        pdf_text_at($commands, 'Thank you for your payment.', 48, 52, 10, true, '0.10 0.38 0.29');
        pdf_text_at($commands, 'This receipt confirms that the payment has been verified.', 48, 35, 8, false, '0.42 0.47 0.44');
    }

    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $w $h] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        "<< /Length " . strlen($commands) . " >>\nstream\n" . $commands . "endstream",
    ];
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $crossReference = strlen($pdf);
    $pdf .= "xref\n0 7\n0000000000 65535 f \n";
    foreach ($offsets as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
    return $pdf . "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$crossReference\n%%EOF\n";
}
