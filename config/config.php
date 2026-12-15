<?php
/**
 * Application Configuration
 * Russel's Glass, Wood and Metals - Order, Inventory and Job Management System
 * Roxas Extension, Digos City, Davao del Sur
 */

if (defined('RUSSELS_CONFIG_LOADED')) {
    return;
}
define('RUSSELS_CONFIG_LOADED', true);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    if (getenv('VERCEL') && is_dir('/tmp') && is_writable('/tmp')) {
        session_save_path('/tmp');
    }
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Manila');

// Business & System Information
defined('APP_NAME') || define('APP_NAME', "Russel's Glass, Wood & Metals");
defined('APP_SHORT_NAME') || define('APP_SHORT_NAME', "Russel's Fabrication");
defined('APP_TAGLINE') || define('APP_TAGLINE', "Order, Inventory & Job Management System");
defined('SHOP_ADDRESS') || define('SHOP_ADDRESS', "Roxas Extension, Digos City, Davao del Sur, Philippines");
defined('SHOP_CONTACT') || define('SHOP_CONTACT', "0917-111-2222 / (082) 553-1234");
defined('SHOP_EMAIL') || define('SHOP_EMAIL', "info@russelsfabrication.com");
defined('APP_CURRENCY_SYMBOL') || define('APP_CURRENCY_SYMBOL', '₱');

// Optional .env loader for hosting (InfinityFree / cloud) without breaking XAMPP defaults
$_envFile = __DIR__ . '/../.env';
$_envVars = [];
if (is_file($_envFile) && is_readable($_envFile)) {
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $_line) {
        $_t = trim($_line);
        if ($_t === '' || str_starts_with($_t, '#') || strpos($_t, '=') === false) continue;
        [$_k, $_v] = explode('=', $_t, 2);
        $_envVars[trim($_k)] = trim(trim($_v), "\"'");
    }
}

// Database Configuration (Uses OS/Vercel env vars, then .env, otherwise default XAMPP settings)
define('DB_HOST', getenv('DB_HOST') ?: ($_envVars['DB_HOST'] ?? 'localhost'));
define('DB_USER', getenv('DB_USER') ?: ($_envVars['DB_USER'] ?? 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($_envVars['DB_PASS'] ?? ''));
define('DB_NAME', getenv('DB_NAME') ?: ($_envVars['DB_NAME'] ?? 'russels_db'));
define('DB_PORT', (int)(getenv('DB_PORT') ?: ($_envVars['DB_PORT'] ?? 3306)));
define('DB_CHARSET', 'utf8mb4');

// Dynamic Base URL Detection (supports XAMPP, shared hosting, reverse proxies, and Vercel)
if (getenv('VERCEL')) {
    $baseUrl = '';
} else {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (strtolower($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on');
    $protocol = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $appDir = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..') ?: ''), '/');
    $urlPath = ($docRoot !== '' && str_starts_with($appDir, $docRoot))
        ? substr($appDir, strlen($docRoot))
        : '';
    $baseUrl = rtrim($protocol . $host . $urlPath, '/');
}

define('BASE_URL', $baseUrl);
define('ROOT_PATH', realpath(__DIR__ . '/..'));

// User Roles Constants
define('ROLE_OWNER', 1);       // Owner / Manager
define('ROLE_SALES', 2);       // Sales / Office Staff
define('ROLE_FABRICATOR', 3);  // Fabrication / Installation Staff
