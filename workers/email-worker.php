<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

$endpoint = env_value('PTS_EMAIL_API_URL');
$apiKey = env_value('PTS_EMAIL_API_KEY');
$sender = env_value('PTS_EMAIL_SENDER');
if ($endpoint === '' || $apiKey === '' || $sender === '') {
    fwrite(STDERR, "Email provider is not configured. Set PTS_EMAIL_API_URL, PTS_EMAIL_API_KEY, and PTS_EMAIL_SENDER.\n");
    exit(1);
}
if (!filter_var($endpoint, FILTER_VALIDATE_URL) || !function_exists('curl_init')) {
    fwrite(STDERR, "The email API URL must be valid and PHP cURL must be enabled.\n");
    exit(1);
}

$pdo = db();
$pdo->exec("UPDATE email_log SET status='queued',claimed_at=NULL WHERE status='sending' AND claimed_at<DATE_SUB(NOW(),INTERVAL 10 MINUTE)");
$items = $pdo->query("SELECT * FROM email_log WHERE status='queued' AND attempts < 3 ORDER BY created_at LIMIT 50")->fetchAll();
$sent = 0;
$failed = 0;
foreach ($items as $item) {
    $claim = $pdo->prepare("UPDATE email_log SET status='sending',attempts=attempts+1,claimed_at=NOW() WHERE id=? AND status='queued' AND attempts<3");
    $claim->execute([$item['id']]);
    if ($claim->rowCount() !== 1) {
        continue;
    }

    $curl = curl_init($endpoint);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'to' => $item['email'],
            'from' => $sender,
            'subject' => $item['subject'],
            'message' => $item['body'],
        ], JSON_THROW_ON_ERROR),
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);
    $decoded = is_string($response) ? json_decode($response, true) : null;

    if ($httpStatus >= 200 && $httpStatus < 300 && is_array($decoded) && !empty($decoded['success'])) {
        $pdo->prepare("UPDATE email_log SET status='sent', claimed_at=NULL, provider_id=?, sent_at=NOW() WHERE id=?")
            ->execute([isset($decoded['message_id']) ? (string) $decoded['message_id'] : null, $item['id']]);
        $sent++;
    } else {
        $newStatus = (int) $item['attempts'] + 1 >= 3 ? 'failed' : 'queued';
        $pdo->prepare('UPDATE email_log SET status=?, claimed_at=NULL WHERE id=?')->execute([$newStatus, $item['id']]);
        error_log('Email send failed for queue item ' . $item['id'] . ': ' . ($curlError ?: (string) $httpStatus));
        $failed++;
    }
}
fwrite(STDOUT, "Email worker finished. Sent: $sent; failed or retried: $failed.\n");
