<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$paymentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$query = db()->prepare('SELECT pay.*, pr.student_id, pr.title, u.full_name, u.email FROM payments pay JOIN projects pr ON pr.id=pay.project_id JOIN users u ON u.id=pr.student_id WHERE pay.id=?');
$query->execute([(int) $paymentId]);
$payment = $query->fetch();
if (!$payment || $payment['status'] !== 'successful' || (!is_admin($user) && (int) $payment['student_id'] !== (int) $user['id'])) {
    http_response_code(404);
    exit('Receipt not found.');
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Receipt <?= h($payment['reference']) ?></title><link rel="icon" type="image/jpeg" href="assets/images/crownpeak-business-hub.jpeg?v=<?= filemtime(__DIR__ . '/assets/images/crownpeak-business-hub.jpeg') ?>"><link href="assets/css/app.css" rel="stylesheet"></head>
<body class="receipt-page">
<main class="receipt-card">
    <img class="brand-logo" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System">
    <div class="receipt-heading"><div class="eyebrow text-gold">PAYMENT RECEIPT</div><h1>Thank you for your payment</h1><p class="text-muted">Your payment has been verified and applied to the project below.</p></div>
    <dl class="receipt-details">
        <div><dt>Receipt reference</dt><dd><?= h($payment['reference']) ?></dd></div>
        <div><dt>Paid by</dt><dd><?= h($payment['full_name']) ?> · <?= h($payment['email']) ?></dd></div>
        <div><dt>Project</dt><dd><?= h($payment['title']) ?></dd></div>
        <div><dt>Payment date</dt><dd><?= h(date('j M Y, g:i a', strtotime($payment['paid_at'] ?? $payment['created_at']))) ?></dd></div>
        <div><dt>Payment method</dt><dd><?= h(ucwords(str_replace('_', ' ', $payment['method']))) ?></dd></div>
        <div><dt>Amount paid</dt><dd class="receipt-total"><?= h(money((int) $payment['amount_kobo'])) ?></dd></div>
    </dl>
    <div class="receipt-actions"><button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / save as PDF</button><a class="btn btn-outline-secondary" href="index.php?page=project&id=<?= (int) $payment['project_id'] ?>">Back to project</a></div>
    <p class="small text-muted mt-4 mb-0">Crownpeak · Student Project Tracking System</p>
</main>
</body></html>
