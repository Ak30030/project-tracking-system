<?php
declare(strict_types=1);

require_once __DIR__ . '/business.php';

function handle_post_action(): void
{
    $action = (string) ($_POST['action'] ?? '');
    verify_csrf();
    $pdo = db();

    if ($action === 'login') {
        $identity = strtolower(trim((string) ($_POST['identity'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $identityHash = hash('sha256', $identity);
        $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $limit = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE identity_hash = ? AND ip_hash = ? AND purpose='login' AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $limit->execute([$identityHash, $ipHash]);
        if ((int) $limit->fetchColumn() >= 5) {
            throw new RuntimeException('Too many sign-in attempts. Wait 15 minutes before trying again.');
        }
        $statement = $pdo->prepare("SELECT * FROM users WHERE (LOWER(email) = ? OR phone = ?) AND status = 'active' LIMIT 1");
        $statement->execute([$identity, $identity]);
        $user = $statement->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $pdo->prepare("INSERT INTO login_attempts (identity_hash, ip_hash, purpose) VALUES (?, ?, 'login')")->execute([$identityHash, $ipHash]);
            throw new RuntimeException('The email/phone or password is not correct.');
        }
        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)')->execute();
        if (in_array($user['role'], ['admin', 'super_admin'], true) && app_setting('admin_2fa_enabled', '0') === '1') {
            $code = (string) random_int(100000, 999999);
            $pdo->prepare("INSERT INTO otp_codes (user_id,phone,code_hash,purpose,expires_at) VALUES (?,?,?,'login',DATE_ADD(NOW(),INTERVAL 10 MINUTE))")
                ->execute([$user['id'], $user['phone'], password_hash($code, PASSWORD_DEFAULT)]);
            $pdo->prepare("INSERT INTO sms_log (user_id,phone,template,body,status) VALUES (?,?,'login_otp',?,'queued')")
                ->execute([$user['id'], $user['phone'], 'Your Crownpeak sign-in code is ' . $code . '. It expires in 10 minutes.']);
            session_regenerate_id(true);
            $_SESSION['pending_2fa_user_id'] = (int) $user['id'];
            if (APP_ENV !== 'production') {
                $_SESSION['development_login_otp'] = $code;
            }
            redirect('index.php?page=verify_login');
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        unset($_SESSION['user_role']);
        redirect('index.php?page=dashboard');
    }

    if ($action === 'verify_login_otp') {
        $pendingUserId = (int) ($_SESSION['pending_2fa_user_id'] ?? 0);
        $phone = phone_e164((string) ($_POST['phone'] ?? ''));
        $code = trim((string) ($_POST['code'] ?? ''));
        $statement = $pdo->prepare("SELECT * FROM otp_codes WHERE user_id=? AND phone=? AND purpose='login' AND expires_at>NOW() AND attempts<5 ORDER BY id DESC LIMIT 1");
        $statement->execute([$pendingUserId, $phone]);
        $otp = $statement->fetch();
        if (!$pendingUserId || !$otp || !password_verify($code, $otp['code_hash'])) {
            if ($otp) {
                $pdo->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$otp['id']]);
            }
            throw new RuntimeException('That sign-in code is invalid or expired.');
        }
        $pdo->prepare('DELETE FROM otp_codes WHERE id=?')->execute([$otp['id']]);
        $_SESSION['user_id'] = $pendingUserId;
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['development_login_otp']);
        redirect('index.php?page=dashboard');
    }

    if ($action === 'register') {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = phone_e164((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $department = trim((string) ($_POST['department'] ?? ''));
        $level = trim((string) ($_POST['level'] ?? ''));
        $matric = trim((string) ($_POST['matric_no'] ?? ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || $institution === '' || $department === '' || $level === '') {
            throw new InvalidArgumentException('Complete all required fields and use a password of at least 10 characters.');
        }
        if (empty($_POST['consent'])) {
            throw new InvalidArgumentException('Please confirm the privacy notice and consent to account processing.');
        }
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1');
        $existing->execute([$email, $phone]);
        if ($existing->fetch()) {
            throw new RuntimeException('An account already uses that email or phone number.');
        }
        $refCode = public_referral_code();
        if (!empty($_POST['referral_code'])) {
            $refCode = strtoupper(trim((string) $_POST['referral_code']));
        }
        $referrerId = null;
        if ($refCode) {
            $refQuery = $pdo->prepare("SELECT u.id, u.phone, u.email FROM referrer_profiles rp JOIN users u ON u.id = rp.user_id WHERE rp.referral_code = ? AND u.status = 'active'");
            $refQuery->execute([$refCode]);
            $referrer = $refQuery->fetch();
            if (!$referrer) {
                throw new InvalidArgumentException('That referral code is not valid.');
            }
            if ($referrer['phone'] === $phone || strtolower($referrer['email']) === $email) {
                throw new InvalidArgumentException('You cannot register with your own referral code.');
            }
            $referrerId = (int) $referrer['id'];
        }
        $code = (string) random_int(100000, 999999);
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO users (role, full_name, email, phone, password_hash, status) VALUES ('student', ?, ?, ?, ?, 'pending')")
                ->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO student_profiles (user_id, institution, department, level, matric_no, referrer_id, consent_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')
                ->execute([$userId, $institution, $department, $level, $matric !== '' ? $matric : null, $referrerId]);
            if (!empty($_POST['join_referrals'])) {
                $referralCode = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', explode(' ', strtoupper($name))[0]) ?: 'STUDENT', 0, 8)) . random_int(10, 99);
                $pdo->prepare('INSERT INTO referrer_profiles (user_id, referral_code) VALUES (?, ?)')->execute([$userId, $referralCode]);
            }
            $pdo->prepare("INSERT INTO otp_codes (user_id, phone, code_hash, purpose, expires_at) VALUES (?, ?, ?, 'registration', DATE_ADD(NOW(), INTERVAL 10 MINUTE))")
                ->execute([$userId, $phone, password_hash($code, PASSWORD_DEFAULT)]);
            $pdo->prepare("INSERT INTO sms_log (user_id, phone, template, body, status) VALUES (?, ?, 'registration_otp', ?, 'queued')")
                ->execute([$userId, $phone, 'Your Crownpeak verification code is ' . $code . '. It expires in 10 minutes.']);
            if ($referrerId) {
                notify_user($referrerId, 'New referral signup', $name . ' registered with your referral code.', 'referral_signup');
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        if (APP_ENV !== 'production') {
            $_SESSION['development_otp'] = $code;
        }
        flash('success', 'Your account is ready for phone verification. Enter the code sent to ' . $phone . '.');
        redirect('index.php?page=verify');
    }

    if ($action === 'verify_otp') {
        $phone = phone_e164((string) ($_POST['phone'] ?? ''));
        $code = trim((string) ($_POST['code'] ?? ''));
        $statement = $pdo->prepare("SELECT * FROM otp_codes WHERE phone = ? AND purpose IN ('registration','account_setup') AND expires_at > NOW() AND attempts < 5 ORDER BY id DESC LIMIT 1");
        $statement->execute([$phone]);
        $otp = $statement->fetch();
        if (!$otp || !password_verify($code, $otp['code_hash'])) {
            if ($otp) {
                $pdo->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$otp['id']]);
            }
            throw new RuntimeException('That verification code is invalid or expired.');
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET status = ? , phone_verified_at = NOW() WHERE id = ? AND status = ?')
            ->execute(['active', $otp['user_id'], 'pending']);
        $pdo->prepare('DELETE FROM otp_codes WHERE id = ?')->execute([$otp['id']]);
        $pdo->commit();
        unset($_SESSION['development_otp']);
        flash('success', 'Your phone is verified. Sign in to continue.');
        redirect('index.php?page=login');
    }

    if ($action === 'logout') {
        session_regenerate_id(true);
        $_SESSION = [];
        session_destroy();
        redirect('index.php?page=login');
    }

    if ($action === 'request_password_reset') {
        $identity = strtolower(trim((string) ($_POST['identity'] ?? '')));
        $normalizedIdentity = $identity;
        if (!filter_var($identity, FILTER_VALIDATE_EMAIL)) {
            try {
                $normalizedIdentity = phone_e164($identity);
            } catch (InvalidArgumentException) {
                $normalizedIdentity = $identity;
            }
        }
        $identityHash = hash('sha256', $normalizedIdentity);
        $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $limit = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE identity_hash=? AND ip_hash=? AND purpose='reset' AND attempted_at>DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $limit->execute([$identityHash, $ipHash]);
        if ((int) $limit->fetchColumn() >= 5) {
            throw new RuntimeException('Too many reset requests. Wait 15 minutes before trying again.');
        }
        $pdo->prepare("INSERT INTO login_attempts (identity_hash,ip_hash,purpose) VALUES (?,?,'reset')")->execute([$identityHash, $ipHash]);
        $statement = $pdo->prepare("SELECT * FROM users WHERE (LOWER(email) = ? OR phone = ?) AND status = 'active' LIMIT 1");
        $statement->execute([$identity, $normalizedIdentity]);
        $user = $statement->fetch();
        if (!$user) {
            flash('success', 'If an active account matches that detail, a reset link has been queued.');
            redirect('index.php?page=login');
        }
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO password_tokens (user_id, token_hash, purpose, expires_at) VALUES (?, ?, 'password_reset', DATE_ADD(NOW(), INTERVAL 30 MINUTE))")
            ->execute([$user['id'], hash('sha256', $token)]);
        $link = APP_URL . '/set-password.php?token=' . rawurlencode($token);
        notify_user((int) $user['id'], 'Password reset requested', 'Use this one-time link within 30 minutes: ' . $link, 'password_reset');
        if (APP_ENV !== 'production') {
            $_SESSION['development_reset_link'] = $link;
        }
        flash('success', 'A password reset link has been queued. Check your registered phone or email.');
        redirect('index.php?page=login');
    }

    if ($action === 'save_account') {
        $actor = require_role(['super_admin', 'admin']);
        $role = (string) ($_POST['role'] ?? '');
        $allowed = $actor['role'] === 'super_admin'
            ? ['admin', 'developer', 'referrer', 'student']
            : ['developer', 'referrer', 'student'];
        if (!in_array($role, $allowed, true)) {
            throw new InvalidArgumentException('You cannot create that account role.');
        }
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = phone_e164((string) ($_POST['phone'] ?? ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a full name and valid email address.');
        }
        $temporaryPassword = bin2hex(random_bytes(24));
        $pdo->beginTransaction();
        $accountStatus = $role === 'student' ? 'pending' : 'active';
        $pdo->prepare('INSERT INTO users (role, full_name, email, phone, password_hash, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$role, $name, $email, $phone, password_hash($temporaryPassword, PASSWORD_DEFAULT), $accountStatus, $actor['id']]);
        $newId = (int) $pdo->lastInsertId();
        if ($role === 'referrer') {
            $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', explode(' ', strtoupper($name))[0]) ?: 'REF', 0, 8)) . random_int(10, 99);
            $pdo->prepare('INSERT INTO referrer_profiles (user_id, referral_code) VALUES (?, ?)')->execute([$newId, $code]);
        }
        if ($role === 'student') {
            $pdo->prepare('INSERT INTO student_profiles (user_id, institution, department, level, consent_at) VALUES (?, ?, ?, ?, NOW())')
                ->execute([$newId, trim((string) ($_POST['institution'] ?? 'Not provided')), trim((string) ($_POST['department'] ?? 'Not provided')), trim((string) ($_POST['level'] ?? 'Not provided'))]);
        }
        $setupToken = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO password_tokens (user_id, token_hash, purpose, expires_at) VALUES (?, ?, 'account_setup', DATE_ADD(NOW(), INTERVAL 48 HOUR))")
            ->execute([$newId, hash('sha256', $setupToken)]);
        notify_user($newId, 'Your account is ready', 'Set your password using this one-time link: ' . APP_URL . '/set-password.php?token=' . rawurlencode($setupToken), 'account_created');
        if ($role === 'student') {
            $verificationCode = (string) random_int(100000, 999999);
            $pdo->prepare("INSERT INTO otp_codes (user_id,phone,code_hash,purpose,expires_at) VALUES (?,?,?,'account_setup',DATE_ADD(NOW(),INTERVAL 10 MINUTE))")
                ->execute([$newId, $phone, password_hash($verificationCode, PASSWORD_DEFAULT)]);
            $pdo->prepare("INSERT INTO sms_log (user_id,phone,template,body,status) VALUES (?,?,'registration_otp',?,'queued')")
                ->execute([$newId, $phone, 'Your Crownpeak verification code is ' . $verificationCode . '. It expires in 10 minutes.']);
        }
        $pdo->commit();
        audit('account_created', 'user', $newId, null, ['role' => $role, 'email' => $email]);
        flash('success', 'Account created. The one-time password setup link was added to the SMS queue.');
        redirect('index.php?page=users');
    }

    if ($action === 'toggle_user') {
        $actor = require_role(['super_admin', 'admin']);
        $userId = (int) ($_POST['user_id'] ?? 0);
        $query = $pdo->prepare('SELECT id, role, status, full_name FROM users WHERE id = ?');
        $query->execute([$userId]);
        $target = $query->fetch();
        if (!$target || $userId === (int) $actor['id'] || (in_array($target['role'], ['super_admin', 'admin'], true) && $actor['role'] !== 'super_admin')) {
            throw new RuntimeException('That account cannot be changed.');
        }
        $status = $target['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $userId]);
        audit('account_status_changed', 'user', $userId, ['status' => $target['status']], ['status' => $status]);
        flash('success', $target['full_name'] . ' is now ' . $status . '.');
        redirect('index.php?page=users');
    }

    if ($action === 'save_category') {
        require_role(['super_admin', 'admin']);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Enter a category name.');
        }
        $description = trim((string) ($_POST['description'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'active');
        if (!in_array($status, ['active', 'hidden'], true)) {
            throw new InvalidArgumentException('Select a valid category status.');
        }
        if ($categoryId) {
            $pdo->prepare('UPDATE categories SET name = ?, description = ?, status = ? WHERE id = ?')->execute([$name, $description, $status, $categoryId]);
        } else {
            $pdo->prepare('INSERT INTO categories (name, description, status) VALUES (?, ?, ?)')->execute([$name, $description, $status]);
            $categoryId = (int) $pdo->lastInsertId();
        }
        audit('category_saved', 'category', $categoryId, null, ['name' => $name, 'status' => $status]);
        flash('success', 'Category saved.');
        redirect('index.php?page=packages');
    }

    if ($action === 'save_package') {
        require_role(['super_admin', 'admin']);
        $packageId = (int) ($_POST['package_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $price = cedi_to_pesewas((string) ($_POST['price'] ?? ''));
        $deliveryDays = filter_var($_POST['delivery_days'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 730]]);
        $depositPercent = filter_var($_POST['deposit_percent'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        $plan = (string) ($_POST['payment_plan'] ?? 'deposit');
        $status = (string) ($_POST['status'] ?? 'active');
        if ($name === '' || !$categoryId || !$deliveryDays || !$depositPercent || !in_array($plan, ['full', 'deposit'], true) || !in_array($status, ['active', 'hidden'], true)) {
            throw new InvalidArgumentException('Complete the package details with valid values.');
        }
        $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
        $categoryCheck->execute([$categoryId]);
        if (!$categoryCheck->fetch()) {
            throw new InvalidArgumentException('Choose a valid category.');
        }
        $values = [
            $categoryId, $name, trim((string) ($_POST['description'] ?? '')),
            trim((string) ($_POST['inclusions'] ?? '')), $price, $plan,
            $depositPercent, $deliveryDays, max(0, min(20, (int) ($_POST['correction_rounds'] ?? 1))),
            $status,
        ];
        if ($packageId) {
            $pdo->prepare('UPDATE packages SET category_id=?, name=?, description=?, inclusions=?, price_kobo=?, payment_plan=?, deposit_percent=?, delivery_days=?, correction_rounds=?, status=? WHERE id=?')
                ->execute([...$values, $packageId]);
        } else {
            $pdo->prepare('INSERT INTO packages (category_id,name,description,inclusions,price_kobo,payment_plan,deposit_percent,delivery_days,correction_rounds,status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute($values);
            $packageId = (int) $pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM package_milestones WHERE package_id = ?')->execute([$packageId]);
        $milestones = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($_POST['milestones'] ?? '')) ?: []));
        foreach (array_values($milestones) as $index => $milestone) {
            $pdo->prepare('INSERT INTO package_milestones (package_id, title, sort_order) VALUES (?, ?, ?)')->execute([$packageId, $milestone, $index + 1]);
        }
        audit('package_saved', 'package', $packageId, null, ['name' => $name, 'price_kobo' => $price, 'status' => $status]);
        flash('success', 'Package and milestone template saved. Existing projects keep their price.');
        redirect('index.php?page=packages');
    }

    if ($action === 'save_addon') {
        $actor = require_role(['super_admin', 'admin']);
        $addonId = (int) ($_POST['addon_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $price = cedi_to_pesewas((string) ($_POST['price'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'active');
        if ($name === '' || $price < 1 || !in_array($status, ['active', 'hidden'], true)) {
            throw new InvalidArgumentException('Enter a name, a price greater than zero, and a valid add-on status.');
        }
        if ($addonId) {
            $pdo->prepare('UPDATE add_ons SET name=?,description=?,price_kobo=?,status=? WHERE id=?')->execute([$name, $description, $price, $status, $addonId]);
        } else {
            $pdo->prepare('INSERT INTO add_ons (name, description, price_kobo, status) VALUES (?, ?, ?, ?)')->execute([$name, $description, $price, $status]);
            $addonId = (int) $pdo->lastInsertId();
        }
        audit('addon_saved', 'add_on', $addonId, null, ['name' => $name, 'price_kobo' => $price, 'status' => $status, 'actor_id' => $actor['id']]);
        flash('success', 'Add-on saved.');
        redirect('index.php?page=packages');
    }

    if ($action === 'custom_price') {
        require_role(['super_admin', 'admin']);
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $price = cedi_to_pesewas((string) ($_POST['price'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($price < 1 || $reason === '') {
            throw new InvalidArgumentException('Enter a price greater than zero and a reason for the change.');
        }
        $pdo->beginTransaction();
        try {
            $projectQuery = $pdo->prepare('SELECT * FROM projects WHERE id=? FOR UPDATE');
            $projectQuery->execute([$projectId]);
            $project = $projectQuery->fetch();
            $paymentQuery = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE project_id=? AND status IN ('successful','pending')");
            $paymentQuery->execute([$projectId]);
            if (!$project || (int)$project['paid_kobo'] > 0 || (int)$paymentQuery->fetchColumn() > 0) {
                throw new RuntimeException('Custom pricing is only available before any payment is made or initiated.');
            }
            $before = ['total_kobo' => (int)$project['total_kobo'], 'custom_price_reason' => $project['custom_price_reason']];
            $pdo->prepare('UPDATE projects SET total_kobo=?, custom_price_reason=? WHERE id=?')->execute([$price, $reason, $projectId]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        audit('project_custom_price', 'project', $projectId, $before, ['total_kobo' => $price, 'custom_price_reason' => $reason]);
        flash('success', 'Custom project price saved and logged.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'save_project') {
        $user = require_role(['student', 'admin', 'super_admin']);
        $studentId = $user['role'] === 'student' ? (int) $user['id'] : (int) ($_POST['student_id'] ?? 0);
        $packageId = (int) ($_POST['package_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $deadline = trim((string) ($_POST['deadline'] ?? ''));
        if ($studentId < 1 || $title === '' || $description === '') {
            throw new InvalidArgumentException('Enter a project title and a clear project description.');
        }
        $packageQuery = $pdo->prepare("SELECT p.*, c.id AS category_id FROM packages p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.status = 'active' AND c.status = 'active'");
        $packageQuery->execute([$packageId]);
        $package = $packageQuery->fetch();
        if (!$package) {
            throw new InvalidArgumentException('Choose an active project package.');
        }
        $studentQuery = $pdo->prepare("SELECT sp.referrer_id FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE u.id = ? AND u.role = 'student'");
        $studentQuery->execute([$studentId]);
        $student = $studentQuery->fetch();
        if (!$student) {
            throw new InvalidArgumentException('Choose a valid student account.');
        }
        $total = (int) $package['price_kobo'];
        $addOnIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['add_ons'] ?? [])))));
        $addOnRows = [];
        if ($addOnIds) {
            $marks = implode(',', array_fill(0, count($addOnIds), '?'));
            $addonQuery = $pdo->prepare("SELECT id, name, price_kobo FROM add_ons WHERE id IN ($marks) AND status = 'active'");
            $addonQuery->execute($addOnIds);
            $addOnRows = $addonQuery->fetchAll();
            foreach ($addOnRows as $addOn) {
                $total += (int) $addOn['price_kobo'];
            }
        }
        $discountId = null;
        $discountCode = strtoupper(trim((string) ($_POST['discount_code'] ?? '')));
        if ($discountCode !== '') {
            $discountQuery = $pdo->prepare("SELECT * FROM discount_codes WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= NOW()) AND (usage_limit IS NULL OR times_used < usage_limit)");
            $discountQuery->execute([$discountCode]);
            $discount = $discountQuery->fetch();
            if (!$discount) {
                throw new InvalidArgumentException('That discount code is not active or has reached its limit.');
            }
            $discountAmount = $discount['type'] === 'percentage'
                ? (int) round($total * (float) $discount['value'] / 100)
                : (int) round((float) $discount['value'] * 100);
            $total = max(0, $total - $discountAmount);
            $discountId = (int) $discount['id'];
        }
        if ($deadline !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            throw new InvalidArgumentException('Choose a valid requested deadline.');
        }
        $brief = null;
        if (isset($_FILES['brief']) && ($_FILES['brief']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $brief = valid_upload($_FILES['brief'], ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'webp']);
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO projects (student_id, package_id, category_id, referrer_id, title, description, deadline, total_kobo, deposit_percent, discount_code_id, corrections_allowed, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_payment')")
                ->execute([
                    $studentId, $packageId, $package['category_id'], $student['referrer_id'], $title, $description,
                    $deadline !== '' ? $deadline : null, $total, $package['payment_plan'] === 'full' ? 100 : $package['deposit_percent'],
                    $discountId, $package['correction_rounds'],
                ]);
            $projectId = (int) $pdo->lastInsertId();
            foreach ($addOnRows as $addOn) {
                $pdo->prepare('INSERT INTO project_add_ons (project_id, add_on_id, name_snapshot, price_kobo) VALUES (?, ?, ?, ?)')
                    ->execute([$projectId, $addOn['id'], $addOn['name'], $addOn['price_kobo']]);
            }
            $template = $pdo->prepare('SELECT title, sort_order FROM package_milestones WHERE package_id = ? ORDER BY sort_order');
            $template->execute([$packageId]);
            foreach ($template->fetchAll() as $milestone) {
                $pdo->prepare('INSERT INTO milestones (project_id, title, sort_order) VALUES (?, ?, ?)')->execute([$projectId, $milestone['title'], $milestone['sort_order']]);
            }
            if ($brief) {
                $pdo->prepare("INSERT INTO project_files (project_id, uploaded_by, type, original_name, stored_name, mime_type, size_bytes) VALUES (?, ?, 'brief', ?, ?, ?, ?)")
                    ->execute([$projectId, $user['id'], ...$brief]);
            }
            if ($discountId) {
                $discountUse = $pdo->prepare('UPDATE discount_codes SET times_used=times_used+1 WHERE id=? AND is_active=1 AND (expires_at IS NULL OR expires_at>=NOW()) AND (usage_limit IS NULL OR times_used<usage_limit)');
                $discountUse->execute([$discountId]);
                if ($discountUse->rowCount() !== 1) {
                    throw new RuntimeException('That discount code was just used up or has expired. Review your request and try again.');
                }
            }
            $pdo->prepare("INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, 'project_created', 'Project request submitted')")
                ->execute([$projectId, $user['id']]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($brief) {
                @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . $brief[1]);
            }
            throw $exception;
        }
        audit('project_created', 'project', $projectId, null, ['title' => $title, 'total_kobo' => $total]);
        flash('success', 'Project request created. Review the price and make a payment when ready.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'cancel_project') {
        $user = require_login();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $project = project_for_user($projectId, $user);
        if (!$project || $user['role'] !== 'student' || (int) $project['student_id'] !== (int) $user['id'] || $project['status'] !== 'pending_payment' || (int) $project['paid_kobo'] > 0) {
            throw new RuntimeException('This project can no longer be cancelled online.');
        }
        $pdo->prepare("UPDATE projects SET status = 'cancelled' WHERE id = ?")->execute([$projectId]);
        $pdo->prepare("INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, 'cancelled', 'Cancelled before payment')")
            ->execute([$projectId, $user['id']]);
        audit('project_cancelled', 'project', $projectId, ['status' => 'pending_payment'], ['status' => 'cancelled']);
        flash('success', 'Project request cancelled.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'start_payment') {
        $user = require_login();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $project = project_for_user($projectId, $user);
        if (!$project || ($user['role'] !== 'student' && !is_admin($user)) || ($user['role'] === 'student' && (int) $project['student_id'] !== (int) $user['id'])) {
            throw new RuntimeException('You cannot pay for that project.');
        }
        if ($user['role'] === 'student' && empty($user['phone_verified_at'])) {
            throw new RuntimeException('Verify your phone number before making a payment.');
        }
        if (!in_array($project['status'], ['pending_payment', 'paid', 'awaiting_balance', 'in_progress', 'assigned'], true)) {
            throw new RuntimeException('This project is not accepting payments.');
        }
        $balance = max(0, (int) $project['total_kobo'] - (int) $project['paid_kobo']);
        if ($balance < 1) {
            throw new RuntimeException('This project has no outstanding balance.');
        }
        $type = 'balance';
        $amount = $balance;
        if ((int) $project['paid_kobo'] === 0 && (int) $project['deposit_percent'] < 100) {
            $type = 'deposit';
            $amount = min($balance, (int) ceil((int) $project['total_kobo'] * (int) $project['deposit_percent'] / 100));
        } elseif ((int) $project['paid_kobo'] === 0) {
            $type = 'full';
        }
        if (isset($_POST['amount']) && trim((string) $_POST['amount']) !== '') {
            $amount = min($balance, cedi_to_pesewas((string) $_POST['amount']));
            if ($amount < 1) {
                throw new InvalidArgumentException('Enter a payment amount greater than zero.');
            }
        }
        $url = start_paystack_payment($project, $user, $amount, $type);
        redirect($url);
    }

    if ($action === 'manual_payment') {
        $actor = require_role(['super_admin', 'admin']);
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $amount = cedi_to_pesewas((string) ($_POST['amount'] ?? ''));
        $method = (string) ($_POST['method'] ?? 'bank_transfer');
        if (!in_array($method, ['cash', 'bank_transfer'], true)) {
            throw new InvalidArgumentException('Choose cash or bank transfer.');
        }
        $reference = 'MAN-' . strtoupper(bin2hex(random_bytes(8)));
        $proof = null;
        if (isset($_FILES['manual_proof']) && ($_FILES['manual_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $proof = valid_upload($_FILES['manual_proof'], ['pdf', 'png', 'jpg', 'jpeg', 'webp']);
        }
        try {
            $pdo->beginTransaction();
            $projectQuery = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
            $projectQuery->execute([$projectId]);
            $project = $projectQuery->fetch();
            $pendingQuery = $pdo->prepare("SELECT COALESCE(SUM(amount_kobo),0) FROM payments WHERE project_id=? AND status='pending'");
            $pendingQuery->execute([$projectId]);
            $balance = $project ? max(0, (int) $project['total_kobo'] - (int) $project['paid_kobo'] - (int) $pendingQuery->fetchColumn()) : 0;
            if (!$project || $project['status'] === 'cancelled' || $amount < 1 || $amount > $balance) {
                throw new RuntimeException('Enter an amount within the project balance after pending payments.');
            }
            $proofId = null;
            if ($proof) {
                $pdo->prepare("INSERT INTO project_files (project_id,uploaded_by,type,original_name,stored_name,mime_type,size_bytes) VALUES (?,?,'manual_payment_proof',?,?,?,?)")
                    ->execute([$projectId, $actor['id'], ...$proof]);
                $proofId = (int) $pdo->lastInsertId();
            }
            $pdo->prepare("INSERT INTO payments (project_id, reference, amount_kobo, type, method, status, manual_proof_file_id, recorded_by) VALUES (?, ?, ?, 'manual', ?, 'pending', ?, ?)")
                ->execute([$projectId, $reference, $amount, $method, $proofId, $actor['id']]);
            $paymentId = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($proof) {
                @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . $proof[1]);
            }
            throw $exception;
        }
        apply_successful_payment($paymentId);
        audit('manual_payment_recorded', 'payment', $paymentId, null, ['amount_kobo' => $amount, 'method' => $method, 'reference' => $reference]);
        flash('success', 'Manual payment recorded and added to the project balance.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'issue_refund') {
        $actor = require_role(['super_admin', 'admin']);
        $paymentId = (int) ($_POST['payment_id'] ?? 0);
        $amount = cedi_to_pesewas((string) ($_POST['amount'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '') {
            throw new InvalidArgumentException('Enter a refund reason.');
        }
        $reference = 'REF-' . strtoupper(bin2hex(random_bytes(8)));
        $pdo->beginTransaction();
        try {
            $paymentQuery = $pdo->prepare("SELECT pay.*, p.title FROM payments pay JOIN projects p ON p.id=pay.project_id WHERE pay.id=? FOR UPDATE");
            $paymentQuery->execute([$paymentId]);
            $payment = $paymentQuery->fetch();
            if (!$payment || $payment['method'] !== 'paystack' || !in_array($payment['status'], ['successful', 'partially_refunded'], true)) {
                throw new RuntimeException('Only a successful Paystack payment can be refunded through this form.');
            }
            $refundedQuery = $pdo->prepare("SELECT COALESCE(SUM(amount_kobo),0) FROM refunds WHERE payment_id=? AND status IN ('successful','pending')");
            $refundedQuery->execute([$paymentId]);
            $remaining = (int) $payment['amount_kobo'] - (int) $refundedQuery->fetchColumn();
            if ($amount < 1 || $amount > $remaining) {
                throw new InvalidArgumentException('Enter a refund amount up to the remaining refundable amount of ' . money(max(0, $remaining)) . '.');
            }
            $pdo->prepare("INSERT INTO refunds (payment_id, amount_kobo, reference, status, reason, recorded_by) VALUES (?, ?, ?, 'pending', ?, ?)")
                ->execute([$paymentId, $amount, $reference, $reason, $actor['id']]);
            $refundId = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        try {
            $response = paystack_request('refund', [
                'transaction' => $payment['reference'],
                'amount' => $amount,
                'customer_note' => $reason,
                'merchant_note' => 'Project ' . $payment['title'] . ' · ' . $reason,
            ]);
        } catch (Throwable $exception) {
            error_log('Paystack refund request has an unknown outcome for ' . $reference . ': ' . $exception->getMessage());
            throw new RuntimeException('Paystack did not confirm the refund request. It is held as pending to prevent a duplicate refund. Check the Paystack dashboard before retrying.');
        }
        $providerId = (string) ($response['data']['id'] ?? '');
        if ($providerId === '') {
            throw new RuntimeException('Paystack accepted the refund request without returning an ID. The request remains pending; check the Paystack dashboard.');
        }
        $pdo->prepare('UPDATE refunds SET provider_id=? WHERE id=?')->execute([$providerId, $refundId]);
        if (in_array(strtolower((string) ($response['data']['status'] ?? '')), ['processed', 'success', 'successful'], true)) {
            process_successful_refund($refundId);
        }
        audit('refund_requested', 'refund', $refundId, null, ['payment_id' => $paymentId, 'amount_kobo' => $amount, 'provider_id' => $providerId]);
        flash('success', 'Refund request sent to Paystack. The project balance will update when the refund is confirmed.');
        redirect('index.php?page=payments');
    }

    if ($action === 'resolve_unconfirmed_refund') {
        require_role(['super_admin', 'admin']);
        $refundId = (int) ($_POST['refund_id'] ?? 0);
        $reason = trim((string) ($_POST['resolution_note'] ?? ''));
        if ($reason === '') {
            throw new InvalidArgumentException('Record why this unconfirmed refund was marked failed.');
        }
        $statement = $pdo->prepare("UPDATE refunds SET status='failed' WHERE id=? AND status='pending' AND provider_id IS NULL");
        $statement->execute([$refundId]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Only a pending refund without a Paystack reference can be manually reconciled.');
        }
        audit('refund_manually_reconciled', 'refund', $refundId, ['status' => 'pending'], ['status' => 'failed', 'note' => $reason]);
        flash('success', 'Refund marked failed after reconciliation. The amount is available for a new refund request.');
        redirect('index.php?page=payments');
    }

    if ($action === 'assign_project') {
        $actor = require_role(['super_admin', 'admin']);
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $developerId = (int) ($_POST['developer_id'] ?? 0);
        $assignmentRole = (string) ($_POST['assignment_role'] ?? 'lead');
        if (!in_array($assignmentRole, ['lead', 'support'], true)) {
            throw new InvalidArgumentException('Choose a valid assignment role.');
        }
        $projectQuery = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
        $projectQuery->execute([$projectId]);
        $project = $projectQuery->fetch();
        $devQuery = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'developer' AND status = 'active'");
        $devQuery->execute([$developerId]);
        $developer = $devQuery->fetch();
        if (!$project || !$developer || (int) $project['paid_kobo'] < 1 || $project['status'] === 'cancelled') {
            throw new RuntimeException('Choose a paid project and active developer.');
        }
        $active = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE project_id = ? AND status IN ('pending','accepted') AND role = ?");
        $active->execute([$projectId, $assignmentRole]);
        if ((int) $active->fetchColumn() > 0 && $assignmentRole === 'lead') {
            $pdo->prepare("UPDATE assignments SET status = 'ended', ended_at = NOW() WHERE project_id = ? AND role = 'lead' AND status IN ('pending','accepted')")
                ->execute([$projectId]);
        }
        $fee = trim((string) ($_POST['developer_fee'] ?? ''));
        $feeKobo = $fee === '' ? null : cedi_to_pesewas($fee);
        $pdo->prepare("INSERT INTO assignments (project_id, developer_id, role, status, assigned_by, developer_fee_kobo) VALUES (?, ?, ?, 'pending', ?, ?)")
            ->execute([$projectId, $developerId, $assignmentRole, $actor['id'], $feeKobo]);
        $pdo->prepare("UPDATE projects SET status = 'assigned' WHERE id = ? AND status IN ('paid','pending_payment')")
            ->execute([$projectId]);
        $pdo->prepare("INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, 'assigned', ?)")
            ->execute([$projectId, $actor['id'], $assignmentRole . ' developer assigned: ' . $developer['full_name']]);
        notify_user($developerId, 'Project assigned', 'New project assigned: ' . $project['title'] . '.', 'project_assigned');
        notify_user((int) $project['student_id'], 'Developer assigned', 'Your project is assigned to ' . $developer['full_name'] . '.', 'project_assigned_student');
        audit('developer_assigned', 'project', $projectId, null, ['developer_id' => $developerId, 'role' => $assignmentRole]);
        flash('success', 'Project assigned to ' . $developer['full_name'] . '.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'assignment_response') {
        $developer = require_role(['developer']);
        $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
        $decision = (string) ($_POST['decision'] ?? '');
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (!in_array($decision, ['accepted', 'declined'], true) || ($decision === 'declined' && $reason === '')) {
            throw new InvalidArgumentException('A reason is required when declining an assignment.');
        }
        $statement = $pdo->prepare("SELECT a.*, p.title, p.student_id FROM assignments a JOIN projects p ON p.id=a.project_id WHERE a.id=? AND a.developer_id=? AND a.status='pending'");
        $statement->execute([$assignmentId, $developer['id']]);
        $assignment = $statement->fetch();
        if (!$assignment) {
            throw new RuntimeException('That assignment is no longer awaiting your response.');
        }
        if ($decision === 'declined') {
            $pdo->prepare("UPDATE assignments SET status='declined', ended_at=NOW(), decline_reason=? WHERE id=?")
                ->execute([$reason, $assignmentId]);
            $pdo->prepare("UPDATE projects SET status='paid' WHERE id=? AND status='assigned'")->execute([$assignment['project_id']]);
        } else {
            $pdo->prepare("UPDATE assignments SET status='accepted' WHERE id=?")->execute([$assignmentId]);
            $pdo->prepare("UPDATE projects SET status='in_progress' WHERE id=? AND status='assigned'")->execute([$assignment['project_id']]);
        }
        $pdo->prepare('INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, ?, ?)')
            ->execute([$assignment['project_id'], $developer['id'], 'assignment_' . $decision, $decision === 'declined' ? $reason : 'Developer accepted assignment']);
        notify_user((int) $assignment['student_id'], 'Project assignment updated', 'The developer has ' . $decision . ' the assignment for ' . $assignment['title'] . '.', 'assignment_response');
        audit('assignment_' . $decision, 'assignment', $assignmentId, ['status' => 'pending'], ['status' => $decision, 'reason' => $reason]);
        flash('success', 'Assignment ' . $decision . '.');
        redirect('index.php?page=projects');
    }

    if ($action === 'set_project_status') {
        $actor = require_login();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $project = project_for_user($projectId, $actor);
        $newStatus = (string) ($_POST['status'] ?? '');
        $allowedStatuses = ['in_review', 'on_hold', 'in_progress', 'completed', 'delivered', 'awaiting_balance'];
        if (!$project || !in_array($actor['role'], ['admin', 'super_admin', 'developer', 'student'], true) || !in_array($newStatus, $allowedStatuses, true)) {
            throw new RuntimeException('You cannot update this project status.');
        }
        if (in_array($actor['role'], ['developer', 'student'], true)) {
            $assigneeCheck = $pdo->prepare("SELECT 1 FROM assignments WHERE project_id=? AND developer_id=? AND status='accepted'");
            if ($actor['role'] === 'developer') {
                $assigneeCheck->execute([$projectId, $actor['id']]);
                if (!$assigneeCheck->fetch()) {
                    throw new RuntimeException('Only an assigned developer can update this project.');
                }
            } elseif ((int)$project['student_id'] !== (int)$actor['id'] || !in_array($newStatus, ['completed', 'in_review'], true)) {
                throw new RuntimeException('Students can only confirm delivery or request a review on their own project.');
            }
        }
        if ($newStatus === 'delivered' && (int) $project['paid_kobo'] < (int) $project['total_kobo']) {
            throw new RuntimeException('The full project balance must be paid before delivery.');
        }
        $note = trim((string) ($_POST['note'] ?? ''));
        $pdo->prepare('UPDATE projects SET status=? WHERE id=?')->execute([$newStatus, $projectId]);
        $pdo->prepare('INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, ?, ?)')
            ->execute([$projectId, $actor['id'], 'status_changed', $note !== '' ? $note : $newStatus]);
        if ($newStatus === 'delivered') {
            $pdo->prepare('UPDATE projects SET delivery_confirm_by = DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE id = ?')->execute([$projectId]);
        }
        notify_user((int) $project['student_id'], 'Project status updated', $project['title'] . ' is now ' . status_label($newStatus) . '.', 'status_changed');
        audit('project_status_changed', 'project', $projectId, ['status' => $project['status']], ['status' => $newStatus, 'note' => $note]);
        flash('success', 'Project status updated.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'save_note') {
        $actor = require_login();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $project = project_for_user($projectId, $actor);
        $body = trim((string) ($_POST['body'] ?? ''));
        if (!$project || !in_array($actor['role'], ['student', 'developer', 'admin', 'super_admin'], true) || $body === '') {
            throw new RuntimeException('Enter a note on a project you can access.');
        }
        if ($actor['role'] === 'student' && (int)$project['student_id'] !== (int)$actor['id']) {
            throw new RuntimeException('You can only comment on your own project.');
        }
        if ($actor['role'] === 'developer') {
            $assigned = $pdo->prepare("SELECT 1 FROM assignments WHERE project_id=? AND developer_id=? AND status IN ('accepted','pending')");
            $assigned->execute([$projectId, $actor['id']]);
            if (!$assigned->fetch()) {
                throw new RuntimeException('Only an assigned developer can add a progress note.');
            }
        }
        $visible = !empty($_POST['visible_to_student']) ? 1 : 0;
        if ($actor['role'] === 'student') {
            $correctionQuery = $pdo->prepare('SELECT corrections_used, corrections_allowed FROM projects WHERE id=?');
            $correctionQuery->execute([$projectId]);
            $corrections = $correctionQuery->fetch();
            if (!$corrections || (int) $corrections['corrections_used'] >= (int) $corrections['corrections_allowed']) {
                throw new RuntimeException('The correction rounds included in this package have been used.');
            }
            $visible = 1;
            $body = 'Student comment / correction request: ' . $body;
            $pdo->prepare('UPDATE projects SET corrections_used = corrections_used + 1 WHERE id = ?')->execute([$projectId]);
        }
        $pdo->prepare('INSERT INTO progress_notes (project_id, author_id, body, visible_to_student) VALUES (?, ?, ?, ?)')
            ->execute([$projectId, $actor['id'], $body, $visible]);
        $pdo->prepare('INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, ?, ?)')
            ->execute([$projectId, $actor['id'], $actor['role'] === 'student' ? 'correction_requested' : 'progress_note', substr($body, 0, 500)]);
        if ($actor['role'] === 'student') {
            $developers = $pdo->prepare("SELECT DISTINCT developer_id FROM assignments WHERE project_id=? AND status IN ('accepted','pending')");
            $developers->execute([$projectId]);
            foreach ($developers->fetchAll(PDO::FETCH_COLUMN) as $developerId) {
                notify_user((int) $developerId, 'Student added a comment', $project['title'] . ': ' . substr($body, 0, 100), 'student_comment');
            }
        } else {
            notify_user((int) $project['student_id'], 'Project progress updated', substr($body, 0, 140), 'progress_note');
        }
        flash('success', 'Update added to the project.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'complete_milestone') {
        $actor = require_role(['developer', 'admin', 'super_admin']);
        $milestoneId = (int) ($_POST['milestone_id'] ?? 0);
        $query = $pdo->prepare('SELECT m.*, p.student_id, p.title AS project_title FROM milestones m JOIN projects p ON p.id=m.project_id WHERE m.id=?');
        $query->execute([$milestoneId]);
        $milestone = $query->fetch();
        if (!$milestone) {
            throw new RuntimeException('Milestone not found.');
        }
        if ($actor['role'] === 'developer') {
            $assigned = $pdo->prepare("SELECT 1 FROM assignments WHERE project_id=? AND developer_id=? AND status='accepted'");
            $assigned->execute([$milestone['project_id'], $actor['id']]);
            if (!$assigned->fetch()) {
                throw new RuntimeException('Only an assigned developer can update this milestone.');
            }
        }
        $pdo->prepare("UPDATE milestones SET status='completed', completed_at=NOW(), completed_by=? WHERE id=?")
            ->execute([$actor['id'], $milestoneId]);
        $pdo->prepare('INSERT INTO project_events (project_id, actor_id, event_type, note) VALUES (?, ?, ?, ?)')
            ->execute([$milestone['project_id'], $actor['id'], 'milestone_completed', $milestone['title']]);
        notify_user((int) $milestone['student_id'], 'Milestone completed', $milestone['title'] . ' is complete for ' . $milestone['project_title'] . '.', 'milestone_completed');
        flash('success', 'Milestone marked complete.');
        redirect('index.php?page=project&id=' . $milestone['project_id']);
    }

    if ($action === 'upload_project_file') {
        $actor = require_login();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $project = project_for_user($projectId, $actor);
        if (!$project || !in_array($actor['role'], ['developer', 'admin', 'super_admin'], true)) {
            throw new RuntimeException('You cannot upload files to this project.');
        }
        if ($actor['role'] === 'developer') {
            $assigned = $pdo->prepare("SELECT 1 FROM assignments WHERE project_id=? AND developer_id=? AND status IN ('accepted','pending')");
            $assigned->execute([$projectId, $actor['id']]);
            if (!$assigned->fetch()) {
                throw new RuntimeException('Only an assigned developer can upload project files.');
            }
        }
        $type = (string) ($_POST['file_type'] ?? 'work_in_progress');
        if (!in_array($type, ['work_in_progress', 'deliverable'], true)) {
            throw new InvalidArgumentException('Choose a valid project file type.');
        }
        if ($type === 'deliverable' && (int) $project['paid_kobo'] < (int) $project['total_kobo']) {
            throw new RuntimeException('Deliverables can only be uploaded after the project is fully paid.');
        }
        $file = valid_upload($_FILES['project_file'] ?? [], ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'xlsx', 'pptx']);
        $locked = $type === 'deliverable' ? 1 : 0;
        $pdo->prepare('INSERT INTO project_files (project_id, uploaded_by, type, original_name, stored_name, mime_type, size_bytes, locked) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$projectId, $actor['id'], $type, ...$file, $locked]);
        flash('success', 'Project file uploaded.');
        redirect('index.php?page=project&id=' . $projectId);
    }

    if ($action === 'mark_commission_paid') {
        require_role(['super_admin', 'admin']);
        $commissionId = (int) ($_POST['commission_id'] ?? 0);
        $method = trim((string) ($_POST['payout_method'] ?? ''));
        $reference = trim((string) ($_POST['payout_ref'] ?? ''));
        $payoutAmount = cedi_to_pesewas((string) ($_POST['payout_amount'] ?? ''));
        if ($method === '' || $reference === '' || $payoutAmount < 1) {
            throw new InvalidArgumentException('Enter the payout amount, method, and transfer reference.');
        }
        $commissionQuery = $pdo->prepare('SELECT c.amount_kobo,COALESCE(SUM(cr.amount_kobo),0) AS reversed_kobo FROM commissions c LEFT JOIN commission_reversals cr ON cr.commission_id=c.id WHERE c.id=? AND c.status=? GROUP BY c.id');
        $commissionQuery->execute([$commissionId, 'approved']);
        $commissionRow = $commissionQuery->fetch();
        if (!$commissionRow) {
            throw new RuntimeException('Only an approved commission can be paid.');
        }
        $netAmount = max(0, (int) $commissionRow['amount_kobo'] - (int) $commissionRow['reversed_kobo']);
        if ($payoutAmount !== $netAmount) {
            throw new InvalidArgumentException('Enter the current net commission amount of ' . money($netAmount) . '.');
        }
        $statement = $pdo->prepare("UPDATE commissions SET status='paid', paid_at=NOW(), paid_amount_kobo=?, payout_method=?, payout_ref=? WHERE id=? AND status='approved'");
        $statement->execute([$payoutAmount, $method, $reference, $commissionId]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('This commission changed while the payout was being recorded. Refresh and try again.');
        }
        $query = $pdo->prepare('SELECT referrer_id, amount_kobo FROM commissions WHERE id=?');
        $query->execute([$commissionId]);
        $commission = $query->fetch();
        notify_user((int) $commission['referrer_id'], 'Commission payout recorded', 'A commission of ' . money((int) $commission['amount_kobo']) . ' has been marked paid.', 'commission_paid');
        audit('commission_paid', 'commission', $commissionId, ['status' => 'approved'], ['status' => 'paid', 'method' => $method, 'reference' => $reference]);
        flash('success', 'Commission payout recorded.');
        redirect('index.php?page=referrals');
    }

    if ($action === 'approve_commission') {
        require_role(['super_admin', 'admin']);
        $commissionId = (int) ($_POST['commission_id'] ?? 0);
        $eligibleQuery = $pdo->prepare("SELECT c.status,c.eligible_at,p.status AS project_status FROM commissions c JOIN payments pay ON pay.id=c.payment_id JOIN projects p ON p.id=pay.project_id WHERE c.id=?");
        $eligibleQuery->execute([$commissionId]);
        $commission = $eligibleQuery->fetch();
        if (!$commission || $commission['status'] !== 'pending') {
            throw new RuntimeException('Only a pending commission can be approved.');
        }
        if (strtotime($commission['eligible_at']) > time() && $commission['project_status'] !== 'delivered') {
            throw new RuntimeException('This commission is still in its refund hold period. It can be approved after ' . date('j M Y', strtotime($commission['eligible_at'])) . ' or after project delivery.');
        }
        $pdo->prepare("UPDATE commissions SET status='approved', approved_at=NOW() WHERE id=? AND status='pending'")->execute([$commissionId]);
        audit('commission_approved', 'commission', $commissionId, ['status' => 'pending'], ['status' => 'approved']);
        flash('success', 'Commission approved for payout.');
        redirect('index.php?page=referrals');
    }

    if ($action === 'save_commission_rule') {
        require_role(['super_admin', 'admin']);
        $name = trim((string) ($_POST['name'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'percentage');
        $value = (float) ($_POST['value'] ?? 0);
        $scope = (string) ($_POST['scope'] ?? 'global');
        if ($name === '' || !in_array($type, ['percentage', 'fixed'], true) || !in_array($scope, ['global', 'package', 'referrer'], true) || $value <= 0 || ($type === 'percentage' && $value > 100)) {
            throw new InvalidArgumentException('Enter valid commission rule details.');
        }
        $packageId = $scope === 'package' ? (int) ($_POST['package_id'] ?? 0) : null;
        $referrerId = $scope === 'referrer' ? (int) ($_POST['referrer_id'] ?? 0) : null;
        if ($scope === 'package' && !$packageId || $scope === 'referrer' && !$referrerId) {
            throw new InvalidArgumentException('Select the package or referrer for this rule.');
        }
        $pdo->prepare('INSERT INTO commission_rules (name,type,value,scope,package_id,referrer_id) VALUES (?,?,?,?,?,?)')
            ->execute([$name, $type, $value, $scope, $packageId, $referrerId]);
        if ($scope === 'referrer') {
            $pdo->prepare('UPDATE referrer_profiles SET commission_rule_id=? WHERE user_id=?')->execute([(int) $pdo->lastInsertId(), $referrerId]);
        }
        audit('commission_rule_created', 'commission_rule', (int) $pdo->lastInsertId(), null, ['name' => $name, 'scope' => $scope, 'value' => $value]);
        flash('success', 'Commission rule saved.');
        redirect('index.php?page=referrals');
    }

    if ($action === 'save_referrer_bank') {
        $user = require_login();
        $accountId = (int) $user['id'];
        if (is_admin($user) && isset($_POST['user_id'])) {
            $accountId = (int) $_POST['user_id'];
        } elseif (!is_admin($user) && $accountId !== (int) $user['id']) {
            throw new RuntimeException('You can only edit your own payout details.');
        }
        $userCheck = $pdo->prepare("SELECT user_id FROM referrer_profiles WHERE user_id=?");
        $userCheck->execute([$accountId]);
        if (!$userCheck->fetch()) {
            throw new RuntimeException('Referrer profile not found.');
        }
        $pdo->prepare('UPDATE referrer_profiles SET bank_name=?, account_no=?, account_name=? WHERE user_id=?')
            ->execute([
                trim((string) ($_POST['bank_name'] ?? '')),
                preg_replace('/\D+/', '', (string) ($_POST['account_no'] ?? '')),
                trim((string) ($_POST['account_name'] ?? '')),
                $accountId,
            ]);
        audit('referrer_bank_updated', 'referrer_profile', $accountId);
        flash('success', 'Payout details saved.');
        redirect('index.php?page=referrals');
    }

    if ($action === 'save_notification_preferences') {
        $user = require_login();
        $allowSms = !empty($_POST['allow_nonessential_sms']) ? 1 : 0;
        $allowEmail = !empty($_POST['allow_email']) ? 1 : 0;
        $pdo->prepare('INSERT INTO notification_preferences (user_id,allow_nonessential_sms,allow_email) VALUES (?,?,?) ON DUPLICATE KEY UPDATE allow_nonessential_sms=VALUES(allow_nonessential_sms),allow_email=VALUES(allow_email)')
            ->execute([$user['id'], $allowSms, $allowEmail]);
        flash('success', 'Notification preferences saved. Essential OTP and payment messages will still be sent.');
        redirect('index.php?page=profile');
    }

    if ($action === 'save_workspace_settings') {
        $actor = require_role(['super_admin']);
        $holdDays = filter_var($_POST['commission_hold_days'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 90]]);
        if ($holdDays === false) {
            throw new InvalidArgumentException('Choose a commission hold period between 0 and 90 days.');
        }
        $pdo->prepare('INSERT INTO app_settings (setting_key,setting_value,updated_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)')
            ->execute(['commission_hold_days', (string) $holdDays, $actor['id']]);
        $twoFactorEnabled = !empty($_POST['admin_2fa_enabled']) ? '1' : '0';
        $pdo->prepare('INSERT INTO app_settings (setting_key,setting_value,updated_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)')
            ->execute(['admin_2fa_enabled', $twoFactorEnabled, $actor['id']]);
        audit('workspace_settings_saved', 'app_settings', null, null, ['commission_hold_days' => $holdDays, 'admin_2fa_enabled' => $twoFactorEnabled]);
        flash('success', 'Workspace settings saved.');
        redirect('index.php?page=settings');
    }

    if ($action === 'save_assignment_window') {
        $actor = require_role(['super_admin', 'admin']);
        $hours = filter_var($_POST['developer_accept_hours'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 168]]);
        if ($hours === false) {
            throw new InvalidArgumentException('Choose an assignment response window between 1 and 168 hours.');
        }
        $pdo->prepare('INSERT INTO app_settings (setting_key,setting_value,updated_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)')
            ->execute(['developer_accept_hours', (string) $hours, $actor['id']]);
        audit('assignment_window_changed', 'app_settings', null, null, ['developer_accept_hours' => $hours]);
        flash('success', 'Developer response window saved.');
        redirect('index.php?page=settings');
    }

    if ($action === 'save_discount') {
        $actor = require_role(['super_admin', 'admin']);
        $discountId = (int) ($_POST['discount_id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $type = (string) ($_POST['type'] ?? 'percentage');
        $value = (float) ($_POST['value'] ?? 0);
        $limit = trim((string) ($_POST['usage_limit'] ?? ''));
        $expiry = trim((string) ($_POST['expires_at'] ?? ''));
        $isActive = $discountId ? (!empty($_POST['is_active']) ? 1 : 0) : 1;
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code) || !in_array($type, ['fixed', 'percentage'], true) || $value <= 0 || ($type === 'percentage' && $value > 100) || ($limit !== '' && (!ctype_digit($limit) || (int) $limit < 1))) {
            throw new InvalidArgumentException('Enter a valid discount code and value.');
        }
        $expiry = $expiry !== '' ? str_replace('T', ' ', $expiry) . (strlen($expiry) === 16 ? ':00' : '') : null;
        $usageLimit = $limit !== '' ? (int) $limit : null;
        if ($discountId) {
            $usedQuery = $pdo->prepare('SELECT times_used FROM discount_codes WHERE id=?');
            $usedQuery->execute([$discountId]);
            $timesUsed = $usedQuery->fetchColumn();
            if ($timesUsed === false || ($usageLimit !== null && $usageLimit < (int) $timesUsed)) {
                throw new InvalidArgumentException('The usage limit cannot be lower than the number of times this code has already been used.');
            }
            $pdo->prepare('UPDATE discount_codes SET code=?,type=?,value=?,expires_at=?,usage_limit=?,is_active=? WHERE id=?')
                ->execute([$code, $type, $value, $expiry, $usageLimit, $isActive, $discountId]);
        } else {
            $pdo->prepare('INSERT INTO discount_codes (code,type,value,expires_at,usage_limit,is_active) VALUES (?,?,?,?,?,?)')
                ->execute([$code, $type, $value, $expiry, $usageLimit, $isActive]);
            $discountId = (int) $pdo->lastInsertId();
        }
        audit('discount_saved', 'discount_code', $discountId, null, ['code' => $code, 'type' => $type, 'value' => $value, 'is_active' => $isActive, 'actor_id' => $actor['id']]);
        flash('success', 'Discount code saved.');
        redirect('index.php?page=packages');
    }

    if ($action === 'save_template') {
        require_role(['super_admin', 'admin']);
        $id = (int) ($_POST['template_id'] ?? 0);
        $key = trim((string) ($_POST['template_key'] ?? ''));
        $channel = (string) ($_POST['channel'] ?? 'sms');
        $body = trim((string) ($_POST['body'] ?? ''));
        if (!preg_match('/^[a-z0-9_]{3,100}$/', $key) || !in_array($channel, ['sms', 'email', 'in_app'], true) || $body === '') {
            throw new InvalidArgumentException('Enter a valid template key, channel, and message.');
        }
        $pdo->prepare('INSERT INTO message_templates (template_key,channel,body) VALUES (?,?,?) ON DUPLICATE KEY UPDATE channel=VALUES(channel), body=VALUES(body)')
            ->execute([$key, $channel, $body]);
        audit('message_template_saved', 'message_template', $id ?: null, null, ['template_key' => $key, 'channel' => $channel]);
        flash('success', 'Message template saved.');
        redirect('index.php?page=settings');
    }

    if ($action === 'send_sms_broadcast') {
        $actor = require_role(['super_admin', 'admin']);
        $audience = (string) ($_POST['audience'] ?? '');
        $message = trim((string) ($_POST['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > 160) {
            throw new InvalidArgumentException('Enter an SMS message of 1 to 160 characters.');
        }
        if (env_value('PTS_SMS_API_URL') === '' || env_value('PTS_SMS_API_KEY') === '' || env_value('PTS_SMS_SENDER_ID') === '') {
            throw new RuntimeException('Configure the SMS provider before sending a group message.');
        }
        $recipients = sms_recipients_for_audience($audience);
        if (!$recipients) {
            throw new RuntimeException('There are no active, SMS-opted-in users in that audience.');
        }
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare("INSERT INTO sms_log (user_id,phone,template,body,status) VALUES (?,?, 'admin_broadcast', ?, 'queued')");
            foreach ($recipients as $recipient) {
                $insert->execute([$recipient['id'], $recipient['phone'], $message]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        audit('sms_broadcast_queued', 'sms_log', null, null, ['audience' => $audience, 'recipient_count' => count($recipients), 'actor_id' => $actor['id']]);
        flash('success', 'SMS queued for ' . count($recipients) . ' opted-in recipients.');
        redirect('index.php?page=settings');
    }

    if ($action === 'mark_notifications_read') {
        $user = require_login();
        $pdo->prepare("UPDATE notifications SET status='read', read_at=NOW() WHERE user_id=? AND status IN ('queued','sent')")
            ->execute([$user['id']]);
        flash('success', 'Notifications marked as read.');
        redirect('index.php?page=notifications');
    }

    throw new InvalidArgumentException('Unknown form action.');
}
