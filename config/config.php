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
defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: ($_envVars['DB_HOST'] ?? 'localhost'));
defined('DB_USER') || define('DB_USER', getenv('DB_USER') ?: ($_envVars['DB_USER'] ?? 'root'));
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($_envVars['DB_PASS'] ?? ''));
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') ?: ($_envVars['DB_NAME'] ?? 'russels_db'));
defined('DB_PORT') || define('DB_PORT', (int)(getenv('DB_PORT') ?: ($_envVars['DB_PORT'] ?? 3306)));
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');

// Runtime Environment Mode: 'demo' (capstone/defense) or 'production' (live store)
$_appEnvRaw = strtolower(trim((string)(getenv('APP_ENV') ?: ($_envVars['APP_ENV'] ?? 'demo'))));
defined('APP_ENV') || define('APP_ENV', $_appEnvRaw === 'production' ? 'production' : 'demo');
defined('IS_PRODUCTION') || define('IS_PRODUCTION', APP_ENV === 'production');
defined('IS_DEMO') || define('IS_DEMO', !IS_PRODUCTION);

// Auth Hardening Flags (Always strictly disabled in production mode)
$_allowFallbackRaw = getenv('ALLOW_DEMO_LOGIN_FALLBACK');
if ($_allowFallbackRaw === false) {
    $_allowFallbackRaw = $_envVars['ALLOW_DEMO_LOGIN_FALLBACK'] ?? (IS_PRODUCTION ? 'false' : 'true');
}
defined('ALLOW_DEMO_LOGIN_FALLBACK') || define(
    'ALLOW_DEMO_LOGIN_FALLBACK',
    !IS_PRODUCTION && filter_var($_allowFallbackRaw, FILTER_VALIDATE_BOOLEAN)
);

$_showDemoOtpRaw = getenv('SHOW_DEMO_OTP');
if ($_showDemoOtpRaw === false) {
    $_showDemoOtpRaw = $_envVars['SHOW_DEMO_OTP'] ?? (IS_PRODUCTION ? 'false' : 'true');
}
defined('SHOW_DEMO_OTP') || define(
    'SHOW_DEMO_OTP',
    !IS_PRODUCTION && filter_var($_showDemoOtpRaw, FILTER_VALIDATE_BOOLEAN)
);

defined('OTP_FROM_EMAIL') || define('OTP_FROM_EMAIL', getenv('OTP_FROM_EMAIL') ?: ($_envVars['OTP_FROM_EMAIL'] ?? 'no-reply@russelsfabrication.com'));

// HTTPS Detection, Forced HTTPS in Production, and Security Headers (HSTS + Anti-Clickjacking)
$isHttpsReq = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || (strtolower($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on');

$reqHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocalHost = (bool)preg_match('/^(localhost|127\.0\.0\.1|::1|10\.|192\.168\.|20\.)/i', $reqHost);

if (PHP_SAPI !== 'cli' && !$isLocalHost && !$isHttpsReq && !headers_sent()) {
    $httpsTarget = 'https://' . $reqHost . ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . $httpsTarget, true, 301);
    exit;
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    if ($isHttpsReq) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// Start session (use DB-backed sessions on Vercel serverless so CSRF & logins persist across instances)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_path', '/');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', '86400');
    ini_set('session.cookie_lifetime', '86400');
    if ($isHttpsReq || getenv('VERCEL')) {
        ini_set('session.cookie_secure', '1');
    }
    if (getenv('VERCEL')) {
        require_once __DIR__ . '/session_handler.php';
        session_set_save_handler(new DbSessionHandler(), true);
    }
    session_start();
}

// Dynamic Base URL Detection (supports XAMPP, shared hosting, reverse proxies, and Vercel)
if (getenv('VERCEL')) {
    $baseUrl = '';
} else {
    $protocol = $isHttpsReq ? 'https://' : 'http://';
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $appDir = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..') ?: ''), '/');
    $urlPath = ($docRoot !== '' && str_starts_with($appDir, $docRoot))
        ? substr($appDir, strlen($docRoot))
        : '';
    $baseUrl = rtrim($protocol . $reqHost . $urlPath, '/');
}

define('BASE_URL', $baseUrl);
define('ROOT_PATH', realpath(__DIR__ . '/..'));

// User Roles Constants (Separated Privileges: Owner, Secretary, Cashier, Fabricator)
define('ROLE_OWNER', 1);       // Owner / Manager (Full Administrative Authority)
define('ROLE_SECRETARY', 2);   // Secretary (Customers, Inquiries, Quotations, Orders, Jobs, Inventory)
define('ROLE_SALES', 2);       // Backward-compatible alias for ROLE_SECRETARY
define('ROLE_FABRICATOR', 3);  // Fabrication / Installation Staff (Shop Floor Jobs & Materials Used)
define('ROLE_CASHIER', 4);     // Cashier (Payments, Official Receipts, PayMongo POS, Financial Reports)
