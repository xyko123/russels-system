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
            die('
            <div style="font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; padding: 20px; border: 1px solid #f87171; background: #fef2f2; border-radius: 6px;">
                <h3 style="color: #b91c1c; margin-top: 0;">403 Forbidden - Security Token Mismatch</h3>
                <p>The form submission token was expired or invalid. Please reload the page and try again.</p>
                <a href="javascript:history.back()" style="display: inline-block; padding: 8px 16px; background: #dc2626; color: white; text-decoration: none; border-radius: 4px;">Go Back</a>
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
