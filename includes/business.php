<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function apply_successful_payment(int $paymentId, ?array $paystackData = null): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT * FROM payments WHERE id = ? FOR UPDATE');
        $query->execute([$paymentId]);
        $payment = $query->fetch();
        if (!$payment) {
            throw new RuntimeException('Payment record was not found.');
        }
        if (in_array($payment['status'], ['successful', 'partially_refunded', 'refunded'], true)) {
            $pdo->commit();
            return;
        }
        if ($payment['status'] !== 'pending') {
            throw new RuntimeException('This payment is not awaiting confirmation.');
        }

        $projectQuery = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
        $projectQuery->execute([$payment['project_id']]);
        $project = $projectQuery->fetch();
        if (!$project) {
            throw new RuntimeException('The project for this payment was not found.');
        }

        $data = $paystackData === null ? null : json_encode($paystackData, JSON_THROW_ON_ERROR);
        $pdo->prepare("UPDATE payments SET status = 'successful', paystack_data = COALESCE(?, paystack_data), paid_at = NOW() WHERE id = ?")
            ->execute([$data, $paymentId]);
        $paidAmount = (int) $payment['amount_kobo'];
        $newPaid = (int) $project['paid_kobo'] + $paidAmount;
        $newStatus = $newPaid >= (int) $project['total_kobo']
            ? (($project['status'] === 'pending_payment' || $project['status'] === 'awaiting_balance') ? 'paid' : $project['status'])
            : (($project['status'] === 'pending_payment') ? 'paid' : $project['status']);
        $pdo->prepare('UPDATE projects SET paid_kobo = ?, status = ? WHERE id = ?')
            ->execute([$newPaid, $newStatus, $project['id']]);

        $referrerId = $project['referrer_id'];
        if ($referrerId) {
            create_payment_commission($pdo, $project, $payment, (int) $referrerId);
        }

        $pdo->commit();
        $studentMessage = 'Payment of ' . money($paidAmount) . ' received for ' . $project['title'] . '. Balance: ' . money(max(0, (int) $project['total_kobo'] - $newPaid)) . '.';
        notify_user((int) $project['student_id'], 'Payment confirmed', $studentMessage, 'payment_success');
        $admins = $pdo->query("SELECT id FROM users WHERE role IN ('super_admin','admin') AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            notify_user((int) $adminId, 'New payment received', 'New payment: ' . money($paidAmount) . ' for ' . $project['title'] . '.', 'payment_admin');
        }
        audit('payment_confirmed', 'payment', $paymentId, ['status' => 'pending'], ['status' => 'successful', 'amount_kobo' => $paidAmount]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function create_payment_commission(PDO $pdo, array $project, array $payment, int $referrerId): void
{
    $referrerQuery = $pdo->prepare('SELECT commission_rule_id FROM referrer_profiles WHERE user_id = ?');
    $referrerQuery->execute([$referrerId]);
    $referrerRule = $referrerQuery->fetchColumn();

    $ruleQuery = $pdo->prepare("SELECT * FROM commission_rules WHERE is_active = 1 AND (
        (scope = 'referrer' AND referrer_id = ?) OR
        (scope = 'package' AND package_id = ?) OR
        (scope = 'global')
    ) ORDER BY CASE WHEN scope = 'referrer' THEN 1 WHEN scope = 'package' THEN 2 ELSE 3 END LIMIT 1");
    $ruleQuery->execute([$referrerId, $project['package_id']]);
    $rule = $referrerRule ? null : $ruleQuery->fetch();
    if ($referrerRule) {
        $specific = $pdo->prepare('SELECT * FROM commission_rules WHERE id = ? AND is_active = 1');
        $specific->execute([$referrerRule]);
        $rule = $specific->fetch();
    }
    if (!$rule) {
        $global = $pdo->query("SELECT * FROM commission_rules WHERE is_active = 1 AND scope = 'global' ORDER BY id DESC LIMIT 1");
        $rule = $global->fetch();
    }
    if (!$rule) {
        return;
    }

    if ($rule['type'] === 'percentage') {
        $commissionKobo = (int) round((int) $payment['amount_kobo'] * (float) $rule['value'] / 100);
    } else {
        $earnedQuery = $pdo->prepare("SELECT COALESCE(SUM(c.amount_kobo), 0)
            FROM commissions c JOIN payments p ON p.id = c.payment_id
            WHERE c.referrer_id = ? AND p.project_id = ? AND c.status != 'reversed'");
        $earnedQuery->execute([$referrerId, $project['id']]);
        $remaining = max(0, ((int) round((float) $rule['value'] * 100)) - (int) $earnedQuery->fetchColumn());
        $commissionKobo = min($remaining, (int) round((float) $rule['value'] * 100));
    }
    if ($commissionKobo > 0) {
        $holdDays = max(0, min(90, (int) app_setting('commission_hold_days', env_value('PTS_COMMISSION_HOLD_DAYS', '7'))));
        $pdo->prepare("INSERT INTO commissions (referrer_id, payment_id, amount_kobo, status, eligible_at) VALUES (?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL ? DAY))")
            ->execute([$referrerId, $payment['id'], $commissionKobo, $holdDays]);
        notify_user($referrerId, 'Referral commission pending', 'A commission of ' . money($commissionKobo) . ' has been recorded.', 'referral_commission');
    }
}

function paystack_request(string $path, array $payload): array
{
    if (PAYSTACK_SECRET_KEY === '') {
        throw new RuntimeException('Paystack is not configured. Add PTS_PAYSTACK_SECRET_KEY to the local PHP environment before starting checkout.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for Paystack requests.');
    }
    $curl = curl_init('https://api.paystack.co/' . ltrim($path, '/'));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json',
            'Cache-Control: no-cache',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if (!is_string($response)) {
        throw new RuntimeException('Paystack request failed: ' . $error);
    }
    $decoded = json_decode($response, true);
    if ($status < 200 || $status >= 300 || !is_array($decoded) || empty($decoded['status'])) {
        $message = is_array($decoded) ? (string) ($decoded['message'] ?? 'Unknown Paystack error') : 'Invalid response from Paystack.';
        throw new RuntimeException('Paystack rejected the request: ' . $message);
    }
    return $decoded;
}

function paystack_verify_reference(string $reference): array
{
    if (PAYSTACK_SECRET_KEY === '') {
        throw new RuntimeException('Paystack is not configured. Add PTS_PAYSTACK_SECRET_KEY to the local PHP environment.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for Paystack verification.');
    }
    $curl = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Cache-Control: no-cache',
        ],
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if (!is_string($response)) {
        throw new RuntimeException('Paystack verification request failed: ' . $error);
    }
    $decoded = json_decode($response, true);
    if ($status < 200 || $status >= 300 || !is_array($decoded) || empty($decoded['status'])) {
        $message = is_array($decoded) ? (string) ($decoded['message'] ?? 'Unknown Paystack error') : 'Invalid response from Paystack.';
        throw new RuntimeException('Paystack could not verify the transaction: ' . $message);
    }
    return $decoded;
}

function paystack_get(string $path): array
{
    if (PAYSTACK_SECRET_KEY === '') {
        throw new RuntimeException('Paystack is not configured.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for Paystack requests.');
    }
    $curl = curl_init('https://api.paystack.co/' . ltrim($path, '/'));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Cache-Control: no-cache',
        ],
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if (!is_string($response)) {
        throw new RuntimeException('Paystack request failed: ' . $error);
    }
    $decoded = json_decode($response, true);
    if ($status < 200 || $status >= 300 || !is_array($decoded) || empty($decoded['status'])) {
        $message = is_array($decoded) ? (string) ($decoded['message'] ?? 'Unknown Paystack error') : 'Invalid response from Paystack.';
        throw new RuntimeException('Paystack request failed: ' . $message);
    }
    return $decoded;
}

function process_successful_refund(int $refundId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $refundQuery = $pdo->prepare('SELECT * FROM refunds WHERE id=? FOR UPDATE');
        $refundQuery->execute([$refundId]);
        $refund = $refundQuery->fetch();
        if (!$refund) {
            throw new RuntimeException('Refund record was not found.');
        }
        if ($refund['status'] === 'successful') {
            $pdo->commit();
            return;
        }
        $paymentQuery = $pdo->prepare('SELECT * FROM payments WHERE id=? FOR UPDATE');
        $paymentQuery->execute([$refund['payment_id']]);
        $payment = $paymentQuery->fetch();
        $projectQuery = $pdo->prepare('SELECT * FROM projects WHERE id=? FOR UPDATE');
        $projectQuery->execute([$payment['project_id']]);
        $project = $projectQuery->fetch();
        $pdo->prepare("UPDATE refunds SET status='successful' WHERE id=?")->execute([$refundId]);
        $sumQuery = $pdo->prepare("SELECT COALESCE(SUM(amount_kobo),0) FROM refunds WHERE payment_id=? AND status='successful'");
        $sumQuery->execute([$payment['id']]);
        $refundedTotal = (int) $sumQuery->fetchColumn();
        $paymentStatus = $refundedTotal >= (int) $payment['amount_kobo'] ? 'refunded' : 'partially_refunded';
        $pdo->prepare('UPDATE payments SET status=? WHERE id=?')->execute([$paymentStatus, $payment['id']]);
        $pdo->prepare('UPDATE projects SET paid_kobo=GREATEST(0, paid_kobo-?) WHERE id=?')
            ->execute([$refund['amount_kobo'], $project['id']]);

        $commissionQuery = $pdo->prepare('SELECT * FROM commissions WHERE payment_id=?');
        $commissionQuery->execute([$payment['id']]);
        foreach ($commissionQuery->fetchAll() as $commission) {
            $reversedQuery = $pdo->prepare('SELECT COALESCE(SUM(amount_kobo),0) FROM commission_reversals WHERE commission_id=?');
            $reversedQuery->execute([$commission['id']]);
            $alreadyReversed = (int) $reversedQuery->fetchColumn();
            $targetReversed = min((int) $commission['amount_kobo'], (int) round((int) $commission['amount_kobo'] * $refundedTotal / max(1, (int) $payment['amount_kobo'])));
            $reversalAmount = max(0, $targetReversed - $alreadyReversed);
            if ($reversalAmount > 0) {
                $pdo->prepare('INSERT INTO commission_reversals (commission_id, refund_id, amount_kobo) VALUES (?, ?, ?)')
                    ->execute([$commission['id'], $refundId, $reversalAmount]);
            }
            if ($refundedTotal >= (int) $payment['amount_kobo']) {
                $pdo->prepare("UPDATE commissions SET status='reversed' WHERE id=?")->execute([$commission['id']]);
            }
        }
        $pdo->commit();
        notify_user((int) $project['student_id'], 'Payment refund completed', 'A refund of ' . money((int) $refund['amount_kobo']) . ' has been applied to ' . $project['title'] . '.', 'refund_processed');
        audit('refund_processed', 'refund', $refundId, ['status' => 'pending'], ['status' => 'successful', 'amount_kobo' => (int) $refund['amount_kobo']]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function start_paystack_payment(array $project, array $user, int $amountKobo, string $type): string
{
    $reference = 'CPH-' . strtoupper(bin2hex(random_bytes(12)));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $projectQuery = $pdo->prepare('SELECT total_kobo,paid_kobo FROM projects WHERE id=? FOR UPDATE');
        $projectQuery->execute([$project['id']]);
        $currentProject = $projectQuery->fetch();
        if (!$currentProject) {
            throw new RuntimeException('Project not found.');
        }
        $pendingQuery = $pdo->prepare("SELECT COALESCE(SUM(amount_kobo),0) FROM payments WHERE project_id=? AND status='pending'");
        $pendingQuery->execute([$project['id']]);
        $available = max(0, (int) $currentProject['total_kobo'] - (int) $currentProject['paid_kobo'] - (int) $pendingQuery->fetchColumn());
        if ($amountKobo < 1 || $amountKobo > $available) {
            throw new RuntimeException($available === 0 ? 'A payment is already pending or this project is fully paid.' : 'The requested amount exceeds the available balance after pending payments.');
        }
        $pdo->prepare("INSERT INTO payments (project_id, reference, amount_kobo, type, method, status) VALUES (?, ?, ?, ?, 'paystack', 'pending')")
            ->execute([$project['id'], $reference, $amountKobo, $type]);
        $paymentId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    try {
        $response = paystack_request('transaction/initialize', [
            'email' => $user['email'],
            'amount' => $amountKobo,
            'reference' => $reference,
            'currency' => 'GHS',
            'callback_url' => APP_URL . '/payment-return.php',
            'metadata' => [
                'project_id' => (int) $project['id'],
                'student_id' => (int) $user['id'],
                'payment_id' => $paymentId,
                'payment_type' => $type,
            ],
        ]);
        if (empty($response['data']['authorization_url'])) {
            throw new RuntimeException('Paystack did not return a checkout link.');
        }
        return (string) $response['data']['authorization_url'];
    } catch (Throwable $exception) {
        $pdo->prepare("UPDATE payments SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([$paymentId]);
        throw $exception;
    }
}

function valid_upload(array $file, array $allowedExtensions): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Select a file to upload. Uploads are limited to 20 MB.');
    }
    if ((int) $file['size'] < 1 || (int) $file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Files must be smaller than 20 MB.');
    }
    $originalName = basename((string) $file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException('That file type is not allowed.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) ?: 'application/octet-stream';
    $storedName = bin2hex(random_bytes(24)) . '.' . $extension;
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0750, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Upload storage could not be created.');
    }
    if (!move_uploaded_file((string) $file['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName)) {
        throw new RuntimeException('The file could not be stored.');
    }
    return [$originalName, $storedName, $mime, (int) $file['size']];
}
