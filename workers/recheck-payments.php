<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/business.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}
if (PAYSTACK_SECRET_KEY === '') {
    fwrite(STDERR, "Paystack is not configured. Set PTS_PAYSTACK_SECRET_KEY before running this worker.\n");
    exit(1);
}

$pdo = db();
$pending = $pdo->query("SELECT * FROM payments WHERE method='paystack' AND status='pending' AND created_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE) ORDER BY created_at LIMIT 100")->fetchAll();
$verifiedCount = 0;
$errors = 0;
foreach ($pending as $payment) {
    try {
        $response = paystack_verify_reference((string) $payment['reference']);
        $data = $response['data'] ?? [];
        if (($data['status'] ?? '') === 'success'
            && (int) ($data['amount'] ?? 0) === (int) $payment['amount_kobo']
            && strtoupper((string) ($data['currency'] ?? '')) === 'GHS'
            && (string) ($data['reference'] ?? '') === (string) $payment['reference']) {
            apply_successful_payment((int) $payment['id'], $data);
            $verifiedCount++;
        }
    } catch (Throwable $exception) {
        error_log('Payment recheck failed for ' . $payment['reference'] . ': ' . $exception->getMessage());
        $errors++;
    }
}
fwrite(STDOUT, 'Payment recheck finished. Verified: ' . $verifiedCount . '; errors: ' . $errors . ".\n");
if ($errors > 0) {
    exit(1);
}
