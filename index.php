<?php
/**
 * Application Entry Point & Root Gateway
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/modules/dashboard/index.php");
} else {
    header("Location: " . BASE_URL . "/modules/auth/login.php");
}
exit;
