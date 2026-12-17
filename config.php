<?php
declare(strict_types=1);

function env_value(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

define('APP_NAME', 'Crownpeak Student Project Tracking System');
define('APP_URL', rtrim(env_value('PTS_APP_URL', 'http://localhost/PROJECT_TRACKING_SYSTEM'), '/'));
define('APP_ENV', env_value('PTS_ENV', 'development'));
define('DB_HOST', env_value('PTS_DB_HOST', '127.0.0.1'));
define('DB_NAME', env_value('PTS_DB_NAME', 'project_tracking_system'));
define('DB_USER', env_value('PTS_DB_USER', 'root'));
define('DB_PASS', env_value('PTS_DB_PASS', ''));
define('PAYSTACK_PUBLIC_KEY', env_value('PTS_PAYSTACK_PUBLIC_KEY'));
define('PAYSTACK_SECRET_KEY', env_value('PTS_PAYSTACK_SECRET_KEY'));
define('PAYSTACK_MODE', env_value('PTS_PAYSTACK_MODE', 'test'));
define('UPLOAD_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 20 * 1024 * 1024);

date_default_timezone_set('Africa/Accra');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(bool $withoutDatabase = false): PDO
{
    static $connections = [];
    $key = $withoutDatabase ? 'server' : 'database';
    if (isset($connections[$key])) {
        return $connections[$key];
    }

    $database = $withoutDatabase ? '' : ';dbname=' . DB_NAME;
    $dsn = 'mysql:host=' . DB_HOST . $database . ';charset=utf8mb4';
    $connections[$key] = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $connections[$key];
}
