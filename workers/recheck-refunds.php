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

$pending = db()->query("SELECT id,provider_id FROM refunds WHERE status='pending' AND provider_id IS NOT NULL ORDER BY created_at LIMIT 100")->fetchAll();
$processed = 0;
$failed = 0;
$errors = 0;
foreach ($pending as $refund) {
    try {
        $response = paystack_get('refund/' . rawurlencode((string) $refund['provider_id']));
        $status = strtolower((string) ($response['data']['status'] ?? ''));
        if (in_array($status, ['processed', 'success', 'successful'], true)) {
            process_successful_refund((int) $refund['id']);
            $processed++;
        } elseif (in_array($status, ['failed', 'reversed'], true)) {
            db()->prepare("UPDATE refunds SET status='failed' WHERE id=? AND status='pending'")->execute([$refund['id']]);
            $failed++;
        }
    } catch (Throwable $exception) {
        error_log('Refund recheck failed for provider ID ' . $refund['provider_id'] . ': ' . $exception->getMessage());
        $errors++;
    }
}
fwrite(STDOUT, "Refund recheck finished. Processed: $processed; failed: $failed; errors: $errors.\n");
if ($errors > 0) {
    exit(1);
}
