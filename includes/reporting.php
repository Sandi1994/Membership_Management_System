<?php

require_once __DIR__ . '/membership.php';

function current_memberships(mysqli $conn, int $tier = 0, string $search = ''): array
{
    $like = '%' . $search . '%';
    return $conn->execute_query(
        "SELECT s.subscription_id, s.start_date, s.end_date, s.s_status, s.category_id, c.name AS tier,
                m.member_id, m.membership_no, u.user_id, u.user_no, u.f_name, u.l_name, u.email,
                u.is_active, u.is_deleted,
                EXISTS (SELECT 1 FROM membership_subscription next_term
                    WHERE next_term.member_id = m.member_id AND next_term.s_status = 'Active'
                      AND next_term.start_date >= CURRENT_DATE() + INTERVAL 1 DAY) AS has_renewal,
                DATEDIFF(s.end_date, CURRENT_DATE()) AS days_remaining
         FROM members m JOIN users u ON u.user_id = m.user_id
         JOIN membership_subscription s ON s.subscription_id = (
              SELECT term.subscription_id FROM membership_subscription term
              WHERE term.member_id = m.member_id AND term.start_date < CURRENT_DATE() + INTERVAL 1 DAY
                AND term.s_status NOT IN ('Pending','Inactive')
                AND (term.cancelled_at IS NULL OR DATE(term.cancelled_at) >= DATE(term.start_date))
              ORDER BY term.start_date DESC, term.subscription_id DESC LIMIT 1
         )
         JOIN membership_category c ON c.category_id = s.category_id
         WHERE m.membership_no IS NOT NULL AND (? = 0 OR s.category_id = ?)
           AND (CONCAT(u.f_name, ' ', u.l_name) LIKE ? OR CAST(m.membership_no AS CHAR) LIKE ?)
         ORDER BY u.l_name, u.f_name, m.membership_no",
        [$tier, $tier, $like, $like]
    )->fetch_all(MYSQLI_ASSOC);
}

function export_membership_csv(array $members): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="membership-report.csv"');
    header('Cache-Control: private, no-store');
    $stream = fopen('php://output', 'wb');
    // The BOM lets Excel recognize UTF-8 names on Windows.
    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv($stream, ['Member number', 'Name', 'Tier', 'Status', 'Start date', 'Expiry date'], ',', '"', '');
    foreach ($members as $member) {
        $fields = [
            $member['membership_no'], $member['f_name'] . ' ' . $member['l_name'], $member['tier'], $member['status'],
            substr($member['start_date'], 0, 10), substr((string)$member['end_date'], 0, 10),
        ];
        $fields = array_map(static function ($value): string {
            $value = (string)$value;
            return preg_match('/^[\s\p{Z}\p{Cf}]*[=+@\-]|^[\r\n\t]/u', $value) ? "'" . $value : $value;
        }, $fields);
        fputcsv($stream, $fields, ',', '"', '');
    }
    fclose($stream);
    exit;
}

