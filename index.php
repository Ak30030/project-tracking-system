<?php
declare(strict_types=1);

$backendCookie = [
    'expires' => time() + 60 * 60 * 24 * 30,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
];
if (isset($_GET['preview'])) {
    setcookie('pts_backend_mode', '', array_replace($backendCookie, ['expires' => time() - 3600]));
    unset($_COOKIE['pts_backend_mode']);
}
if (isset($_GET['backend'])) {
    setcookie('pts_backend_mode', '1', $backendCookie);
    $_COOKIE['pts_backend_mode'] = '1';
}
if (($_COOKIE['pts_backend_mode'] ?? '') !== '1') {
    require __DIR__ . '/frontend-demo.php';
    exit;
}

require_once __DIR__ . '/includes/actions.php';

if (($code = public_referral_code()) !== null && isset($_GET['ref'])) {
    setcookie('referral_code', $code, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$page = (string) ($_GET['page'] ?? '');
$page = preg_match('/^[a-z_]+$/', $page) ? $page : '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        handle_post_action();
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        if ($error === '') {
            $error = 'The request could not be completed. Try again.';
        }
    }
}

try {
    $installed = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
} catch (Throwable) {
    $installed = false;
}
if (!$installed && $page !== 'setup') {
    redirect('setup.php');
}

$publicPages = ['login', 'register', 'verify', 'verify_login', 'forgot'];
$user = in_array($page, $publicPages, true) ? null : require_login();
if ($user && in_array($page, $publicPages, true)) {
    redirect('index.php?page=dashboard');
}
if ($page === '') {
    $page = $user ? 'dashboard' : 'login';
}

$pageTitles = [
    'dashboard' => 'Overview',
    'projects' => 'Projects',
    'project' => 'Project workspace',
    'new_project' => 'New project request',
    'packages' => 'Packages & pricing',
    'users' => 'People & access',
    'payments' => 'Payments',
    'referrals' => 'Referral program',
    'reports' => 'Reports & activity',
    'settings' => 'Workspace settings',
    'notifications' => 'Notifications',
    'preferences' => 'Message preferences',
    'profile' => 'My profile',
    'login' => 'Sign in',
    'register' => 'Create account',
    'verify' => 'Verify phone',
    'verify_login' => 'Confirm sign-in',
    'forgot' => 'Reset password',
];
$title = $pageTitles[$page] ?? 'Overview';
$userHasReferralProfile = false;
if ($user) {
    $refCheck = db()->prepare('SELECT 1 FROM referrer_profiles WHERE user_id = ?');
    $refCheck->execute([$user['id']]);
    $userHasReferralProfile = (bool) $refCheck->fetchColumn();
}

if ($user && in_array($page, ['users', 'packages', 'reports', 'settings'], true) && !is_admin($user)) {
    http_response_code(403);
    $page = 'dashboard';
    $title = 'Overview';
    $error = 'You do not have permission to access that page.';
}
if ($user && $page === 'referrals' && !is_admin($user) && !$userHasReferralProfile && $user['role'] !== 'referrer') {
    http_response_code(403);
    $page = 'dashboard';
    $title = 'Overview';
    $error = 'The referral workspace is not available for this account.';
}

$flashes = take_flashes();
$navItems = [];
if ($user) {
    $navItems = [
        ['dashboard', 'Overview', 'fa-chart-pie', true],
        ['projects', 'Projects', 'fa-folder-open', in_array($user['role'], ['student', 'admin', 'super_admin', 'developer'], true)],
        ['new_project', 'New project', 'fa-circle-plus', $user['role'] === 'student'],
        ['packages', 'Packages & pricing', 'fa-boxes-stacked', is_admin($user)],
        ['users', 'People & access', 'fa-users', is_admin($user)],
        ['payments', 'Payments', 'fa-credit-card', true],
        ['referrals', 'Referrals', 'fa-share-nodes', is_admin($user) || $userHasReferralProfile || $user['role'] === 'referrer'],
        ['reports', 'Reports & activity', 'fa-chart-line', is_admin($user)],
        ['settings', 'Settings', 'fa-sliders', is_admin($user)],
        ['preferences', 'Message preferences', 'fa-bell', true],
    ];
}
$unreadCount = 0;
if ($user) {
    $unread = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND status IN ('queued','sent')");
    $unread->execute([$user['id']]);
    $unreadCount = (int) $unread->fetchColumn();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#12264a">
    <title><?= h($title) ?> · <?= h(APP_NAME) ?></title>
    <link rel="icon" type="image/jpeg" href="assets/images/crownpeak-business-hub.jpeg?v=<?= filemtime(__DIR__ . '/assets/images/crownpeak-business-hub.jpeg') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="<?= $user ? 'app-page' : 'auth-page' ?><?= !$user && $page === 'register' ? ' auth-register-page' : '' ?>">
<?php if (!$user): ?>
    <main class="auth-shell<?= $page === 'register' ? ' auth-register-shell' : '' ?>">
        <section class="auth-brand-panel">
            <img class="brand-logo brand-logo-large" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System">
            <p class="eyebrow">STUDENT PROJECT TRACKING SYSTEM</p>
            <h1>Your student project, clearly on track.</h1>
            <p>One clear workspace to submit a project, follow milestones, receive updates and review delivery.</p>
            <div class="brand-stat"><i class="fa-solid fa-shield-halved"></i><span>Secure access for students and project teams</span></div>
            <div class="brand-stat"><i class="fa-solid fa-route"></i><span>Every project milestone, clearly in view</span></div>
        </section>
        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <div class="eyebrow text-gold"><?= $page === 'register' ? 'GET STARTED' : 'WELCOME BACK' ?></div>
                <h2>
                    <?php
                    echo match ($page) {
                        'register' => 'Create your account',
                        'verify' => 'Verify your phone',
                        'verify_login' => 'Confirm your sign-in',
                        'forgot' => 'Reset your password',
                        default => 'Sign in to your workspace',
                    };
                    ?>
                </h2>
                <p class="text-muted">
                    <?= $page === 'register' ? 'Create your account to submit and track a student project from request through delivery.' : 'Sign in to follow your student project, milestones and updates.' ?>
                </p>
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
                <?php endforeach; ?>
                <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
                <?php if ($page === 'login' && APP_ENV !== 'production' && !empty($_SESSION['development_reset_link'])): ?><div class="alert alert-warning">Local password reset link: <a href="<?= h($_SESSION['development_reset_link']) ?>">Open reset page</a></div><?php endif; ?>
                <?php if ($page === 'verify_login' && APP_ENV !== 'production' && !empty($_SESSION['development_login_otp'])): ?><div class="alert alert-warning"><strong>Local 2-step code:</strong> <?= h($_SESSION['development_login_otp']) ?><span class="d-block small mt-1">This test code is shown only in development mode.</span></div><?php endif; ?>
                <?php if ($page === 'register'): ?>
                    <form method="post" class="vstack gap-3">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="register">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label">Full name<input class="form-control" name="full_name" required autocomplete="name" value="<?= h($_POST['full_name'] ?? '') ?>"></label></div>
                            <div class="col-md-6"><label class="form-label">Email address<input class="form-control" type="email" name="email" required autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>"></label></div>
                            <div class="col-md-6"><label class="form-label">Phone number<input class="form-control" name="phone" required placeholder="+233 24 123 4567" autocomplete="tel" value="<?= h($_POST['phone'] ?? '') ?>"></label></div>
                            <div class="col-md-6"><label class="form-label">Institution<input class="form-control" name="institution" required value="<?= h($_POST['institution'] ?? '') ?>"></label></div>
                            <div class="col-md-6"><label class="form-label">Department<input class="form-control" name="department" required value="<?= h($_POST['department'] ?? '') ?>"></label></div>
                            <div class="col-md-6"><label class="form-label">Level<input class="form-control" name="level" required placeholder="e.g. 400 level" value="<?= h($_POST['level'] ?? '') ?>"></label></div>
                            <div class="col-md-6"><label class="form-label">Matric number <span class="text-muted">(optional)</span><input class="form-control" name="matric_no" value="<?= h($_POST['matric_no'] ?? '') ?>"></label></div>
                            <div class="col-12"><label class="form-label">Referral code <span class="text-muted">(optional)</span><input class="form-control" name="referral_code" value="<?= h($_POST['referral_code'] ?? $_COOKIE['referral_code'] ?? '') ?>"></label></div>
                            <div class="col-12"><label class="form-label">Password<input class="form-control" type="password" name="password" minlength="10" required autocomplete="new-password"><span class="form-hint">At least 10 characters.</span></label></div>
                        </div>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="join_referrals" value="1">
                            <span class="form-check-label">I’d also like to refer students and earn eligible commission.</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="consent" value="1" required>
                            <span class="form-check-label">I agree to the privacy notice and consent to processing of my account and project information.</span>
                        </label>
                        <button class="btn btn-primary btn-lg" type="submit">Create account <i class="fa-solid fa-arrow-right ms-2"></i></button>
                    </form>
                    <p class="text-muted mt-4 mb-0">Already registered? <a href="index.php?page=login">Sign in</a></p>
                <?php elseif ($page === 'verify'): ?>
                    <?php if (APP_ENV !== 'production' && !empty($_SESSION['development_otp'])): ?>
                        <div class="alert alert-warning"><strong>Local development OTP:</strong> <?= h($_SESSION['development_otp']) ?><span class="d-block small mt-1">This test code is shown only outside production. Configure an SMS provider before launch.</span></div>
                    <?php endif; ?>
                    <form method="post" class="vstack gap-3">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="verify_otp">
                        <label class="form-label">Phone number<input class="form-control" name="phone" required placeholder="+233 24 123 4567"></label>
                        <label class="form-label">6-digit verification code<input class="form-control form-control-lg letter-spacing" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                        <button class="btn btn-primary btn-lg" type="submit">Verify phone</button>
                    </form>
                    <p class="text-muted mt-4 mb-0"><a href="index.php?page=login">Return to sign in</a></p>
                <?php elseif ($page === 'verify_login'): ?>
                    <p class="small text-muted">Enter the code sent to your administrator phone to finish signing in.</p>
                    <form method="post" class="vstack gap-3">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="verify_login_otp">
                        <label class="form-label">Phone number<input class="form-control" name="phone" required placeholder="+233 24 123 4567"></label>
                        <label class="form-label">6-digit sign-in code<input class="form-control form-control-lg letter-spacing" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                        <button class="btn btn-primary btn-lg" type="submit">Confirm sign-in</button>
                    </form>
                    <p class="text-muted mt-4 mb-0"><a href="index.php?page=login">Cancel and return to sign in</a></p>
                <?php elseif ($page === 'forgot'): ?>
                    <form method="post" class="vstack gap-3">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="request_password_reset">
                        <label class="form-label">Email or phone<input class="form-control" name="identity" required autocomplete="username"></label>
                        <button class="btn btn-primary btn-lg" type="submit">Send reset link</button>
                    </form>
                    <?php if (APP_ENV !== 'production' && !empty($_SESSION['development_reset_link'])): ?>
                        <div class="alert alert-warning mt-3">Local reset link: <a href="<?= h($_SESSION['development_reset_link']) ?>">Open password reset</a></div>
                    <?php endif; ?>
                    <p class="text-muted mt-4 mb-0"><a href="index.php?page=login">Return to sign in</a></p>
                <?php else: ?>
                    <form method="post" class="vstack gap-3">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="login">
                        <label class="form-label">Email or phone<input class="form-control" name="identity" required autocomplete="username" value="<?= h($_POST['identity'] ?? '') ?>"></label>
                        <label class="form-label">Password<input class="form-control" type="password" name="password" required autocomplete="current-password"></label>
                        <div class="text-end"><a class="small" href="index.php?page=forgot">Forgot password?</a></div>
                        <button class="btn btn-primary btn-lg" type="submit">Sign in <i class="fa-solid fa-arrow-right ms-2"></i></button>
                    </form>
                    <p class="text-muted mt-4 mb-0">New here? <a href="index.php?page=register">Create a student account</a></p>
                <?php endif; ?>
            </div>
        </section>
    </main>
<?php else: ?>
    <?php include __DIR__ . '/views/app.php'; ?>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
