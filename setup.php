<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$error = '';
$complete = false;
$installed = false;
try {
    $installed = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
} catch (PDOException) {
    $installed = false;
}

if ($installed) {
    $complete = true;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    try {
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
            throw new InvalidArgumentException('Enter your name, a valid email address, and a password of at least 12 characters.');
        }
        $phone = phone_e164($phone);
        $server = db(true);
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = db();
        $schema = file_get_contents(__DIR__ . '/database/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('The database schema could not be read.');
        }
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [] as $statement) {
            if (trim($statement) !== '') {
                $pdo->exec($statement);
            }
        }
        $insert = $pdo->prepare("INSERT INTO users (role, full_name, email, phone, password_hash, phone_verified_at) VALUES ('super_admin', ?, ?, ?, ?, NOW())");
        $insert->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $adminId = (int) $pdo->lastInsertId();
        audit('system_installed', 'user', $adminId, null, ['role' => 'super_admin']);
        @mkdir(UPLOAD_DIR, 0750, true);
        file_put_contents(UPLOAD_DIR . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\n");
        flash('success', 'Setup is complete. Sign in with your super admin account.');
        redirect('index.php?page=login');
    } catch (Throwable $exception) {
        $error = $exception instanceof PDOException
            ? 'Database setup failed. Confirm MySQL is running and the database account can create a database. Details: ' . $exception->getMessage()
            : $exception->getMessage();
    }
}

$flashes = take_flashes();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install · <?= h(APP_NAME) ?></title>
    <link rel="icon" type="image/jpeg" href="assets/images/crownpeak-business-hub.jpeg?v=<?= filemtime(__DIR__ . '/assets/images/crownpeak-business-hub.jpeg') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-brand-panel">
        <img class="brand-logo brand-logo-large" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System">
        <p class="eyebrow">STUDENT PROJECT TRACKING SYSTEM</p>
        <h1>Set up your student project workspace.</h1>
        <p>Manage student accounts, project requests, milestones, payments and delivery in one place.</p>
        <div class="brand-stat"><i class="fa-solid fa-shield-halved"></i><span>Secure setup. Your admin account is created first.</span></div>
    </section>
    <section class="auth-form-panel">
        <div class="auth-form-wrap">
            <div class="eyebrow text-gold">CROWNPEAK · STUDENT PROJECT TRACKING</div>
            <h2><?= $complete ? 'Tracking system already set up' : 'Set up the tracking system' ?></h2>
            <p class="text-muted">Create the first super admin account to get started.</p>
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
            <?php endforeach; ?>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
            <?php if ($complete): ?>
                <a class="btn btn-primary w-100" href="index.php?page=login">Go to sign in</a>
            <?php else: ?>
                <form method="post" class="vstack gap-3">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <label class="form-label">Full name<input class="form-control" name="full_name" required autocomplete="name" value="<?= h($_POST['full_name'] ?? '') ?>"></label>
                    <label class="form-label">Work email<input class="form-control" type="email" name="email" required autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>"></label>
                    <label class="form-label">Phone number<input class="form-control" name="phone" required placeholder="+233 24 123 4567" autocomplete="tel" value="<?= h($_POST['phone'] ?? '') ?>"></label>
                    <label class="form-label">Password<input class="form-control" type="password" name="password" minlength="12" required autocomplete="new-password"><span class="form-hint">Use at least 12 characters.</span></label>
                    <button class="btn btn-primary btn-lg" type="submit">Create super admin <i class="fa-solid fa-arrow-right ms-2"></i></button>
                </form>
            <?php endif; ?>
            <p class="small text-muted mt-4 mb-0"><i class="fa-solid fa-lock me-1"></i>Setup can only create the initial administrator once.</p>
        </div>
    </section>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
