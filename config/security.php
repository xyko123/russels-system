<?php
/**
 * Security, CSRF, and Authentication Session Guards
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/config.php';

/**
 * Generate or retrieve the existing CSRF token
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden input field with the CSRF token
 */
function csrfField(): string {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify submitted CSRF token
 */
function verifyCsrfToken(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validate CSRF from POST request, die gracefully if invalid
 */
function validateCsrfOrDie(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            http_response_code(403);
            $retryUrl = htmlspecialchars($_SERVER['REQUEST_URI'] ?? (BASE_URL . '/'), ENT_QUOTES, 'UTF-8');
            die('
            <div style="font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Arial, sans-serif; max-width: 480px; margin: 60px auto; padding: 28px; border: 1px solid #cbd5e1; background: #ffffff; border-radius: 12px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08); text-align: center;">
                <h3 style="color: #1e3a8a; margin: 0 0 10px 0; font-size: 1.25rem;">Session Expired — Please Refresh</h3>
                <p style="color: #475569; line-height: 1.55; margin: 0 0 22px 0; font-size: 0.95rem;">
                    For your security, this form timed out or your session was refreshed in another tab. Please reload the page and try again.
                </p>
                <a href="' . $retryUrl . '" style="display: inline-block; padding: 10px 20px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 0.92rem;">Refresh &amp; Try Again</a>
            </div>
            ');
        }
    }
}

/**
 * Clean & Sanitize String Input
 */
function sanitize(mixed $data): string {
    if (is_null($data)) return '';
    return trim(strip_tags((string)$data));
}

/**
 * Escape output for safe HTML rendering (XSS Prevention)
 */
function e(?string $string): string {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Check if a user is logged in
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role_id']);
}

/**
 * Get current authenticated user array from session
 */
function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'],
        'role_id'   => (int)$_SESSION['role_id'],
        'role_name' => $_SESSION['role_name'] ?? 'Staff',
        'username'  => $_SESSION['username'] ?? '',
        'fullname'  => $_SESSION['fullname'] ?? ''
    ];
}

/**
 * Check if the current user has one of the allowed role IDs
 * @param array|int $allowedRoles Single role ID or array of allowed role IDs
 */
function hasRole(array|int $allowedRoles): bool {
    if (!isLoggedIn()) return false;
    $userRoleId = (int)$_SESSION['role_id'];
    if (is_array($allowedRoles)) {
        return in_array($userRoleId, $allowedRoles, true);
    }
    return $userRoleId === $allowedRoles;
}

/**
 * Flash Notification Messages
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_messages'][] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash notification messages
 */
function getFlashes(): array {
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

/**
 * Bind authenticated session to client User-Agent & timestamp (Session Hijacking Protection)
 */
function initSessionFingerprint(): void {
    $_SESSION['ua_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    $_SESSION['last_activity'] = time();
    $_SESSION['last_regenerated'] = time();
}

/**
 * Validate session fingerprint & idle timeout on every protected request
 */
function validateSessionIntegrity(): bool {
    if (!isLoggedIn()) {
        return false;
    }

    $currentUaHash = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    if (!empty($_SESSION['ua_hash']) && !hash_equals($_SESSION['ua_hash'], $currentUaHash)) {
        // Possible session hijacking attempt (User-Agent mismatch)
        $hijackedUserId = (int)($_SESSION['user_id'] ?? 0);
        session_unset();
        session_destroy();
        session_start();
        if (function_exists('logActivity') && $hijackedUserId > 0) {
            logActivity($hijackedUserId, 'SESSION_HIJACK_BLOCKED', 'Blocked session due to User-Agent fingerprint mismatch');
        }
        setFlash('danger', 'Security Alert: Session terminated due to suspicious device/browser change. Please sign in again.');
        return false;
    }

    // 30-minute inactivity timeout
    $idleTimeout = 1800;
    if (!empty($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > $idleTimeout) {
        session_unset();
        session_destroy();
        session_start();
        setFlash('warning', 'Your session expired after 30 minutes of inactivity. Please sign in again.');
        return false;
    }

    $_SESSION['last_activity'] = time();

    // Rotate session ID every 15 minutes to prevent session fixation/hijacking
    if (empty($_SESSION['last_regenerated']) || (time() - (int)$_SESSION['last_regenerated']) > 900) {
        session_regenerate_id(true);
        $_SESSION['last_regenerated'] = time();
    }

    return true;
}

/**
 * Enforce Strict Same-Origin CORS Policy for API Endpoints
 */
function applyStrictCorsHeaders(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowedOrigins = array_filter([
        'https://' . $host,
        'http://' . $host,
        defined('BASE_URL') && BASE_URL !== '' ? BASE_URL : null,
        getenv('APP_PUBLIC_URL') ?: null,
    ]);

    if ($origin !== '' && in_array(rtrim($origin, '/'), array_map(fn($o) => rtrim($o, '/'), $allowedOrigins), true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}
