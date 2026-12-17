<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$done = false;
$query = db()->prepare('SELECT pt.*, u.status FROM password_tokens pt JOIN users u ON u.id=pt.user_id WHERE pt.token_hash=? AND pt.used_at IS NULL AND pt.expires_at>NOW() LIMIT 1');
$query->execute([hash('sha256', $token)]);
$record = $query->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $record) {
    try {
        verify_csrf();
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if (strlen($password) < 10 || $password !== $confirm) {
            throw new InvalidArgumentException('Use at least 10 characters and make sure both passwords match.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $record['user_id']]);
        $pdo->prepare('UPDATE password_tokens SET used_at=NOW() WHERE id=?')->execute([$record['id']]);
        $pdo->commit();
        $done = true;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Set password · <?= h(APP_NAME) ?></title><link rel="icon" type="image/jpeg" href="assets/images/crownpeak-business-hub.jpeg?v=<?= filemtime(__DIR__ . '/assets/images/crownpeak-business-hub.jpeg') ?>"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/app.css" rel="stylesheet"></head>
<body class="auth-page"><main class="auth-shell"><section class="auth-brand-panel"><img class="brand-logo brand-logo-large" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow">STUDENT PROJECT TRACKING SYSTEM</p><h1>A fresh start, made simple.</h1><p>Choose a strong password to protect your student project account.</p></section><section class="auth-form-panel"><div class="auth-form-wrap"><h2><?= $done ? 'Password updated' : 'Set a new password' ?></h2><?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?><?php if ($done): ?><div class="alert alert-success">Your password is ready. Sign in to continue.</div><a class="btn btn-primary w-100" href="index.php?page=login">Go to sign in</a><?php elseif (!$record): ?><div class="alert alert-warning">This password link is invalid, already used, or expired.</div><a href="index.php?page=forgot">Request another link</a><?php else: ?><form method="post" class="vstack gap-3"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="token" value="<?= h($token) ?>"><label class="form-label">New password<input class="form-control" type="password" name="password" minlength="10" required autocomplete="new-password"></label><label class="form-label">Confirm password<input class="form-control" type="password" name="confirm_password" minlength="10" required autocomplete="new-password"></label><button class="btn btn-primary" type="submit">Save password</button></form><?php endif; ?></div></section></main></body></html>
