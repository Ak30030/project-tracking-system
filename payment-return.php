<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/business.php';

$user = current_user();
$reference = trim((string) ($_GET['reference'] ?? $_GET['trxref'] ?? ''));
if (!$user || $reference === '') {
    flash('danger', 'Sign in to view this payment result.');
    redirect('index.php?page=login');
}

$statement = db()->prepare('SELECT p.*, pr.student_id, pr.title FROM payments p JOIN projects pr ON pr.id=p.project_id WHERE p.reference=?');
$statement->execute([$reference]);
$payment = $statement->fetch();
if (!$payment || (!is_admin($user) && (int) $payment['student_id'] !== (int) $user['id'])) {
    http_response_code(404);
    exit('Payment not found.');
}

try {
    if ($payment['status'] !== 'successful') {
        $verify = paystack_verify_reference($reference);
        $data = $verify['data'] ?? [];
        if (($data['status'] ?? '') !== 'success'
            || (int) ($data['amount'] ?? 0) !== (int) $payment['amount_kobo']
            || strtoupper((string) ($data['currency'] ?? '')) !== 'GHS'
            || (string) ($data['reference'] ?? '') !== $reference) {
            throw new RuntimeException('Paystack could not verify this transaction yet. Your project balance has not been changed.');
        }
        apply_successful_payment((int) $payment['id'], $data);
    }
    flash('success', 'Payment verified and applied to your project.');
} catch (Throwable $exception) {
    flash('warning', $exception->getMessage());
}

redirect('index.php?page=project&id=' . (int) $payment['project_id']);
