<?php
/**
 * Reset System Transaction & Sample Data (Owner / Manager Exclusive)
 * Keeps User Accounts, Roles, Material Categories, Suppliers, and Materials Inventory
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles(ROLE_OWNER);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/modules/users/index.php");
    exit;
}

validateCsrfOrDie();

$confirmText = strtoupper(trim((string)($_POST['confirm_text'] ?? '')));
if ($confirmText !== 'RESET') {
    setFlash('danger', 'System reset cancelled: please type RESET in all caps to confirm.');
    header("Location: " . BASE_URL . "/modules/users/index.php");
    exit;
}

$pdo = getDBConnection();

$tablesToClear = [
    'payments',
    'job_materials_used',
    'job_orders',
    'order_required_materials',
    'order_items',
    'orders',
    'quotation_items',
    'quotations',
    'stock_movements',
    'stock_in_items',
    'stock_ins',
    'inquiries',
    'customers',
    'activity_logs'
];

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($tablesToClear as $table) {
        $pdo->exec("TRUNCATE TABLE `{$table}`");
    }
} catch (Exception $e) {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    setFlash('danger', 'Failed to reset system data: ' . $e->getMessage());
    header("Location: " . BASE_URL . "/modules/users/index.php");
    exit;
} finally {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
}

logActivity($_SESSION['user_id'], 'SYSTEM_RESET', 'Owner reset all transaction, customer, order, job, payment, and stock movement records');
setFlash('success', 'All system transactions and customer records have been erased. User accounts, roles, and materials catalog were kept intact.');
header("Location: " . BASE_URL . "/modules/users/index.php");
exit;
