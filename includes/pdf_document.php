<?php

// One-page PDF using the standard Helvetica fonts built into PDF viewers.
// The HTML print view is used for text outside the WinAnsi character set.
function pdf_text(string $value): ?string
{
    $text = @iconv('UTF-8', 'Windows-1252', $value);
    return $text === false ? null : preg_replace('/[\x00-\x1F\x7F]/', ' ', $text);
}

function pdf_literal(string $text): string
{
    return '(' . strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
}

function membership_pdf(string $title, string $number, array $fields): ?string
{
    $commands = "0.12 0.30 0.24 rg 0 672 595 170 re f\n0.84 0.72 0.39 rg 44 687 64 3 re f\n";
    $commands .= "1 1 1 rg BT /F1 13 Tf 44 791 Td (Membership and Subscription Management System) Tj ET\n";
    $commands .= 'BT /F2 28 Tf 44 739 Td ' . pdf_literal($title) . " Tj ET\n";
    $commands .= 'BT /F1 12 Tf 44 715 Td ' . pdf_literal($number) . " Tj ET\n";

    $y = 632;
    foreach ($fields as $label => $value) {
        $text = pdf_text((string)$value);
        if ($text === null) {
            return null;
        }
        $commands .= "0.22 0.36 0.31 rg BT /F2 11 Tf 44 $y Td " . pdf_literal($label) . " Tj ET\n";
        $y -= 20;
        foreach (explode("\n", wordwrap($text, 65, "\n", true)) as $line) {
            $commands .= "0.10 0.19 0.16 rg BT /F1 12 Tf 44 $y Td " . pdf_literal($line) . " Tj ET\n";
            $y -= 15;
        }
        $y -= 17;
    }

    // Guard against long display names or unusually long tier names in older records.
    if ($y < 42) {
        return null;
    }

    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources
            << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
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
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    return $pdf . "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$crossReference\n%%EOF\n";
}

