<?php
/**
 * User Logout
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../includes/functions.php';

if (isLoggedIn()) {
    $userId = (int)$_SESSION['user_id'];
    logActivity($userId, 'USER_LOGOUT', 'User logged out of the system');
}

// Unset all session variables
$_SESSION = [];

// Destroy the session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Restart clean session for the flash notification
session_start();
setFlash('info', 'You have been successfully logged out.');

header("Location: " . BASE_URL . "/modules/auth/login.php");
exit;
