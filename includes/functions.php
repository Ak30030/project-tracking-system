<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page, and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $statement = db()->prepare("SELECT id, role, full_name, email, phone, status, phone_verified_at FROM users WHERE id = ?");
    $statement->execute([(int) $_SESSION['user_id']]);
    $user = $statement->fetch() ?: null;
    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        return null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php?page=login');
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}

function is_admin(?array $user = null): bool
{
    $user ??= current_user();
    return $user && in_array($user['role'], ['super_admin', 'admin'], true);
}

function audit(string $action, string $entity, ?int $entityId, ?array $before = null, ?array $after = null): void
{
    $user = current_user();
    db()->prepare('INSERT INTO audit_logs (actor_id, action, entity, entity_id, before_data, after_data) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([
            $user['id'] ?? null,
            $action,
            $entity,
            $entityId,
            $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
        ]);
}

function money(int $pesewas): string
{
    return 'GH₵' . number_format($pesewas / 100, 2);
}

function cedi_to_pesewas(string $amount): int
{
    $normalized = str_replace([',', 'GH₵', 'GHS', ' '], '', trim($amount));
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized)) {
        throw new InvalidArgumentException('Enter a valid amount in Ghana cedis.');
    }
    $parts = explode('.', $normalized, 2);
    return ((int) $parts[0] * 100) + (int) str_pad($parts[1] ?? '0', 2, '0');
}

function phone_e164(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '233' . substr($digits, 1);
    } elseif (strlen($digits) === 9) {
        $digits = '233' . $digits;
    }
    if (!preg_match('/^233\d{9}$/', $digits)) {
        throw new InvalidArgumentException('Enter a valid Ghanaian phone number, for example +233 24 123 4567.');
    }
    return '+' . $digits;
}

function status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function status_class(string $status): string
{
    return match ($status) {
        'completed', 'delivered', 'successful', 'approved', 'paid', 'accepted', 'active' => 'success',
        'pending', 'pending_payment', 'awaiting_balance', 'in_review', 'queued' => 'warning',
        'cancelled', 'failed', 'reversed', 'declined', 'inactive' => 'danger',
        'in_progress', 'assigned', 'on_hold' => 'info',
        default => 'secondary',
    };
}

function greeting(): string
{
    $hour = (int) date('G');
    return $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
}

function dashboard_message(string $role): string
{
    return match ($role) {
        'student' => 'Your projects, progress and next steps — all in one place.',
        'developer' => 'Your active work and project updates are ready when you are.',
        'referrer' => 'Track your referrals and commission as projects move forward.',
        default => 'Here is a clear view of what is happening across your workspace.',
    };
}

function app_setting(string $key, string $default = ''): string
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $query = db()->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?');
    $query->execute([$key]);
    $value = $query->fetchColumn();
    $cache[$key] = $value === false ? $default : (string) $value;
    return $cache[$key];
}

function sms_audience_options(): array
{
    return [
        'students' => ['Student accounts', ['student']],
        'developers' => ['Developer accounts', ['developer']],
        'referrers' => ['Referrer accounts', ['referrer']],
        'admins' => ['Admin accounts', ['admin', 'super_admin']],
        'all' => ['All active accounts', ['student', 'developer', 'referrer', 'admin', 'super_admin']],
    ];
}

function sms_recipients_for_audience(string $audience): array
{
    $audiences = sms_audience_options();
    if (!isset($audiences[$audience])) {
        throw new InvalidArgumentException('Choose a valid SMS audience.');
    }
    $roles = $audiences[$audience][1];
    $placeholders = implode(',', array_fill(0, count($roles), '?'));
    $statement = db()->prepare("SELECT u.id,u.full_name,u.phone FROM users u LEFT JOIN notification_preferences pref ON pref.user_id=u.id WHERE u.status='active' AND u.phone<>'' AND COALESCE(pref.allow_nonessential_sms,1)=1 AND u.role IN ($placeholders) ORDER BY u.id");
    $statement->execute($roles);
    return $statement->fetchAll();
}

function notify_user(int $userId, string $title, string $body, string $template = 'general'): void
{
    $pdo = db();
    $statement = $pdo->prepare('SELECT u.phone, u.email, u.full_name, COALESCE(pref.allow_nonessential_sms,1) AS allow_sms, COALESCE(pref.allow_email,1) AS allow_email FROM users u LEFT JOIN notification_preferences pref ON pref.user_id=u.id WHERE u.id = ?');
    $statement->execute([$userId]);
    $recipient = $statement->fetch();
    if (!$recipient) {
        throw new RuntimeException('Notification recipient was not found.');
    }
    $rendered = [];
    foreach (['sms', 'email', 'in_app'] as $channel) {
        $templateQuery = $pdo->prepare('SELECT body FROM message_templates WHERE template_key=? AND channel=? AND is_active=1');
        $templateQuery->execute([$template, $channel]);
        $customBody = $templateQuery->fetchColumn();
        $rendered[$channel] = is_string($customBody)
            ? strtr($customBody, ['{message}' => $body, '{name}' => $recipient['full_name'], '{title}' => $title])
            : $body;
    }
    $pdo->prepare("INSERT INTO notifications (user_id, channel, title, body, status) VALUES (?, 'in_app', ?, ?, 'queued')")
        ->execute([$userId, $title, $rendered['in_app']]);

    $essentialSms = in_array($template, ['registration_otp', 'login_otp', 'payment_success', 'payment_admin', 'refund_processed', 'account_created', 'password_reset'], true);
    if ($recipient['phone'] && ($essentialSms || (int) $recipient['allow_sms'] === 1)) {
        $pdo->prepare("INSERT INTO sms_log (user_id, phone, template, body, status) VALUES (?, ?, ?, ?, 'queued')")
            ->execute([$userId, $recipient['phone'], $template, substr($rendered['sms'], 0, 500)]);
    }
    if ($recipient['email'] && (int) $recipient['allow_email'] === 1) {
        $pdo->prepare("INSERT INTO email_log (user_id, email, template, subject, body, status) VALUES (?, ?, ?, ?, ?, 'queued')")
            ->execute([$userId, $recipient['email'], $template, $title, $rendered['email']]);
    }
}

function project_for_user(int $projectId, array $user): ?array
{
    $pdo = db();
    $sql = 'SELECT p.*, u.full_name AS student_name, u.email AS student_email, u.phone AS student_phone,
                   pkg.name AS package_name, c.name AS category_name
            FROM projects p
            JOIN users u ON u.id = p.student_id
            JOIN packages pkg ON pkg.id = p.package_id
            JOIN categories c ON c.id = p.category_id
            WHERE p.id = ?';
    $params = [$projectId];
    if ($user['role'] === 'student') {
        $referrerCheck = $pdo->prepare('SELECT 1 FROM referrer_profiles WHERE user_id = ?');
        $referrerCheck->execute([$user['id']]);
        if ($referrerCheck->fetchColumn()) {
            $sql .= ' AND (p.student_id = ? OR p.referrer_id = ?)';
            $params[] = $user['id'];
            $params[] = $user['id'];
        } else {
            $sql .= ' AND p.student_id = ?';
            $params[] = $user['id'];
        }
    } elseif ($user['role'] === 'developer') {
        $sql .= " AND EXISTS (SELECT 1 FROM assignments a WHERE a.project_id = p.id AND a.developer_id = ? AND a.status IN ('pending','accepted'))";
        $params[] = $user['id'];
    } elseif ($user['role'] === 'referrer') {
        $sql .= ' AND p.referrer_id = ?';
        $params[] = $user['id'];
    }
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetch() ?: null;
}

function safe_return_page(): string
{
    $page = (string) ($_POST['return_page'] ?? 'dashboard');
    return preg_match('/^[a-z_]+$/', $page) ? $page : 'dashboard';
}

function render_error(string $message): void
{
    flash('danger', $message);
    redirect('index.php?page=' . rawurlencode(safe_return_page()));
}

function public_referral_code(): ?string
{
    $queryCode = trim((string) ($_GET['ref'] ?? ''));
    $cookieCode = trim((string) ($_COOKIE['referral_code'] ?? ''));
    $code = $queryCode !== '' ? $queryCode : $cookieCode;
    return $code !== '' && preg_match('/^[a-zA-Z0-9_-]{3,32}$/', $code) ? strtoupper($code) : null;
}

function referral_url(string $code): string
{
    return APP_URL . '/index.php?ref=' . rawurlencode($code) . '&page=register';
}
