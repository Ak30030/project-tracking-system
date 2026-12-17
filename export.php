<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user = require_role(['super_admin', 'admin']);
$type = (string) ($_GET['type'] ?? 'projects');
$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
if (!in_array($type, ['projects', 'payments', 'commissions'], true)
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)
    || $from > $to) {
    http_response_code(400);
    exit('Invalid export type or date range.');
}

$queries = [
    'projects' => [
        "SELECT p.id,p.title,u.full_name AS student,p.status,p.total_kobo,p.paid_kobo,p.created_at
         FROM projects p JOIN users u ON u.id=p.student_id
         WHERE DATE(p.created_at) BETWEEN ? AND ? ORDER BY p.created_at DESC",
        ['Project ID', 'Title', 'Student', 'Status', 'Total (GHS)', 'Paid (GHS)', 'Created'],
        static fn(array $row): array => [$row['id'], $row['title'], $row['student'], $row['status'], number_format((int)$row['total_kobo'] / 100, 2, '.', ''), number_format((int)$row['paid_kobo'] / 100, 2, '.', ''), $row['created_at']],
    ],
    'payments' => [
        "SELECT pay.id,pay.reference,p.title,u.full_name AS student,pay.amount_kobo,pay.method,pay.status,pay.created_at
         FROM payments pay JOIN projects p ON p.id=pay.project_id JOIN users u ON u.id=p.student_id
         WHERE DATE(pay.created_at) BETWEEN ? AND ? ORDER BY pay.created_at DESC",
        ['Payment ID', 'Reference', 'Project', 'Student', 'Amount (GHS)', 'Method', 'Status', 'Created'],
        static fn(array $row): array => [$row['id'], $row['reference'], $row['title'], $row['student'], number_format((int)$row['amount_kobo'] / 100, 2, '.', ''), $row['method'], $row['status'], $row['created_at']],
    ],
    'commissions' => [
        "SELECT c.id,u.full_name AS referrer,student.full_name AS student,p.title,
                c.amount_kobo-COALESCE((SELECT SUM(cr.amount_kobo) FROM commission_reversals cr WHERE cr.commission_id=c.id),0) AS amount_kobo,
                c.status,c.payout_ref,c.created_at
         FROM commissions c JOIN users u ON u.id=c.referrer_id JOIN payments pay ON pay.id=c.payment_id
         JOIN projects p ON p.id=pay.project_id JOIN users student ON student.id=p.student_id
         WHERE DATE(c.created_at) BETWEEN ? AND ? ORDER BY c.created_at DESC",
        ['Commission ID', 'Referrer', 'Student', 'Project', 'Amount (GHS)', 'Status', 'Payout reference', 'Created'],
        static fn(array $row): array => [$row['id'], $row['referrer'], $row['student'], $row['title'], number_format((int)$row['amount_kobo'] / 100, 2, '.', ''), $row['status'], $row['payout_ref'], $row['created_at']],
    ],
];

[$sql, $headers, $format] = $queries[$type];
$statement = db()->prepare($sql);
$statement->execute([$from, $to]);
$filename = 'crownpeak-' . $type . '-' . $from . '-to-' . $to . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
$output = fopen('php://output', 'wb');
if ($output === false) {
    http_response_code(500);
    exit('The CSV export could not be opened.');
}
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, $headers);
while ($row = $statement->fetch()) {
    $values = $format($row);
    foreach ($values as &$value) {
        $value = (string) $value;
        if (preg_match('/^[\s]*[=+\-@]/', $value)) {
            $value = "'" . $value;
        }
    }
    unset($value);
    fputcsv($output, $values);
}
fclose($output);
