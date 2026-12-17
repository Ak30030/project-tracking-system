<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/business.php';

if (PAYSTACK_SECRET_KEY === '') {
    http_response_code(503);
    exit('Paystack is not configured.');
}
$raw = file_get_contents('php://input');
$signature = (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '');
$expected = hash_hmac('sha512', $raw ?: '', PAYSTACK_SECRET_KEY);
if ($signature === '' || !hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid signature.');
}

$event = json_decode($raw ?: '', true);
if (!is_array($event)) {
    http_response_code(400);
    exit('Invalid event payload.');
}
$eventType = (string) ($event['event'] ?? '');
if (in_array($eventType, ['refund.processed', 'refund.failed'], true)) {
    $providerId = (string) ($event['data']['id'] ?? '');
    if ($providerId === '') {
        http_response_code(400);
        exit('Missing refund ID.');
    }
    $eventKey = 'REF-' . $providerId;
    $insert = db()->prepare('INSERT IGNORE INTO webhook_events (reference, event_type, payload) VALUES (?, ?, ?)');
    $insert->execute([$eventKey, $eventType, json_encode($event, JSON_THROW_ON_ERROR)]);
    if ($insert->rowCount() === 0) {
        $processed = db()->prepare('SELECT processed_at FROM webhook_events WHERE reference=? AND event_type=?');
        $processed->execute([$eventKey, $eventType]);
        if ($processed->fetchColumn()) {
            http_response_code(200);
            exit('Already processed.');
        }
    }
    try {
        $refundQuery = db()->prepare('SELECT id FROM refunds WHERE provider_id=? LIMIT 1');
        $refundQuery->execute([$providerId]);
        $refundId = $refundQuery->fetchColumn();
        if ($refundId) {
            if ($eventType === 'refund.processed') {
                process_successful_refund((int) $refundId);
            } else {
                db()->prepare("UPDATE refunds SET status='failed' WHERE id=? AND status='pending'")->execute([$refundId]);
            }
        }
        db()->prepare('UPDATE webhook_events SET processed_at=NOW() WHERE reference=? AND event_type=?')
            ->execute([$eventKey, $eventType]);
        http_response_code(200);
        exit('Refund event processed.');
    } catch (Throwable $exception) {
        error_log('Paystack refund webhook processing failed for ' . $providerId . ': ' . $exception->getMessage());
        http_response_code(500);
        exit('Refund processing failed; Paystack may retry this event.');
    }
}
if ($eventType !== 'charge.success') {
    http_response_code(200);
    exit('Event ignored.');
}
$reference = (string) ($event['data']['reference'] ?? '');
if ($reference === '') {
    http_response_code(400);
    exit('Missing payment reference.');
}

$pdo = db();
$insert = $pdo->prepare('INSERT IGNORE INTO webhook_events (reference, event_type, payload) VALUES (?, ?, ?)');
$insert->execute([$reference, (string) $event['event'], json_encode($event, JSON_THROW_ON_ERROR)]);
if ($insert->rowCount() === 0) {
    $processed = $pdo->prepare('SELECT processed_at FROM webhook_events WHERE reference=? AND event_type=?');
    $processed->execute([$reference, $eventType]);
    if ($processed->fetchColumn()) {
        http_response_code(200);
        exit('Already processed.');
    }
}

try {
    $paymentQuery = $pdo->prepare("SELECT * FROM payments WHERE reference=? AND method='paystack'");
    $paymentQuery->execute([$reference]);
    $payment = $paymentQuery->fetch();
    if (!$payment || $payment['status'] !== 'pending') {
        $pdo->prepare('UPDATE webhook_events SET processed_at=NOW() WHERE reference=? AND event_type=?')->execute([$reference, $eventType]);
        http_response_code(200);
        exit('No pending payment.');
    }
    $verified = paystack_verify_reference($reference);
    $data = $verified['data'] ?? [];
    if (($data['status'] ?? '') !== 'success'
        || (int) ($data['amount'] ?? 0) !== (int) $payment['amount_kobo']
        || strtoupper((string) ($data['currency'] ?? '')) !== 'GHS'
        || (string) ($data['reference'] ?? '') !== $reference) {
        throw new RuntimeException('Paystack verification data did not match the pending payment.');
    }
    apply_successful_payment((int) $payment['id'], $data);
    $pdo->prepare('UPDATE webhook_events SET processed_at=NOW() WHERE reference=? AND event_type=?')->execute([$reference, $eventType]);
    http_response_code(200);
    exit('Payment verified.');
} catch (Throwable $exception) {
    error_log('Paystack webhook processing failed for ' . $reference . ': ' . $exception->getMessage());
    http_response_code(500);
    exit('Payment verification failed; Paystack may retry this event.');
}
