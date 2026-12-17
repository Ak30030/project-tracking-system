<?php
declare(strict_types=1);

$page = (string) ($_GET['page'] ?? 'dashboard');
$validPages = ['home', 'dashboard', 'projects', 'project', 'new_project', 'packages', 'users', 'payments', 'referrals', 'reports', 'settings', 'notifications', 'preferences', 'profile', 'login', 'register', 'verify', 'setup-account', 'forgot'];
if (!in_array($page, $validPages, true)) {
    $page = 'dashboard';
}
$titles = [
    'home' => 'Welcome',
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
    'setup-account' => 'Set up account',
    'forgot' => 'Reset password',
];
function demo_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#12264a">
    <title><?= demo_h($titles[$page]) ?> · Student Project Tracking System</title>
    <link rel="icon" type="image/jpeg" href="assets/images/crownpeak-business-hub.jpeg?v=<?= filemtime(__DIR__ . '/assets/images/crownpeak-business-hub.jpeg') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <link href="assets/css/frontend-demo.css?v=<?= filemtime(__DIR__ . '/assets/css/frontend-demo.css') ?>" rel="stylesheet">
</head>
<body class="app-page demo-page" data-demo-page="<?= demo_h($page) ?>">
<div class="app-shell">
    <aside class="sidebar" id="appSidebar">
        <a class="sidebar-brand" href="index.php?page=dashboard"><img class="brand-logo" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"></a>
        <div class="sidebar-section-label">WORKSPACE</div>
        <nav class="sidebar-nav" aria-label="Main navigation" data-demo-nav></nav>
        <div class="sidebar-bottom">
            <a class="sidebar-help" href="index.php?page=projects" data-help-link><span class="help-icon"><i class="fa-regular fa-circle-question"></i></span><span class="sidebar-help-copy"><strong>Need help with a project?</strong><span>Open your project workspace.</span></span></a>
            <a class="nav-link" href="index.php?page=login"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Sign out</span></a>
        </div>
    </aside>
    <div class="app-main">
        <header class="topbar">
            <button class="mobile-menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" data-sidebar-toggle><i class="fa-solid fa-bars"></i></button>
            <div class="topbar-heading"><span class="topbar-kicker">STUDENT PROJECT TRACKING SYSTEM</span><strong><?= demo_h($titles[$page]) ?></strong></div>
            <div class="topbar-actions"><a class="notification-button" href="index.php?page=notifications" aria-label="Notifications"><i class="fa-regular fa-bell"></i><span data-demo-unread></span></a><label class="demo-role-switch"><span>Workspace</span><select class="form-select form-select-sm" data-demo-role aria-label="Choose workspace role"><option value="super_admin">Super administrator</option><option value="admin">Administrator</option><option value="student">Student</option><option value="developer">Developer</option><option value="referrer">Referrer</option></select></label><div class="topbar-user"><div class="avatar" data-demo-avatar>J</div><div class="topbar-user-copy"><strong data-demo-name>Jordan Admin</strong><span data-demo-role-name>Administrator</span></div></div></div>
        </header>
        <main class="content-area" data-demo-content>
            <noscript><div class="alert alert-warning">Enable JavaScript to use this workspace.</div></noscript>
            <section class="panel-card"><div class="empty-state"><div class="empty-icon"><i class="fa-solid fa-spinner fa-spin"></i></div><h3>Loading workspace</h3></div></section>
        </main>
        <footer class="app-footer"><span>© <?= date('Y') ?> Crownpeak</span><span>Student Project Tracking System · Ghana</span></footer>
    </div>
</div>
<div class="sidebar-backdrop" data-sidebar-backdrop></div>
<div class="demo-toast" role="status" aria-live="polite" data-demo-toast></div>
<script src="assets/js/app.js"></script>
<script src="assets/js/frontend-demo.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
