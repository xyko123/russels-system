<?php
/**
 * Authentication and Role Gatekeeper
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';

// If user is not logged in, redirect to login page immediately
if (!isLoggedIn()) {
    setFlash('warning', 'Please sign in to access the system.');
    header("Location: " . BASE_URL . "/modules/auth/login.php");
    exit;
}

/**
 * Gatekeeper for restricting pages to specific roles
 * @param array|int $allowedRoles Array of allowed role IDs or a single role ID
 */
function authorizeRoles(array|int $allowedRoles): void {
    if (!hasRole($allowedRoles)) {
        setFlash('danger', 'Access Denied: Your account does not have permission to view that page.');
        header("Location: " . BASE_URL . "/modules/dashboard/index.php");
        exit;
    }
}
