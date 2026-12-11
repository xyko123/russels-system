<?php
/**
 * 1-Click Convert Approved Quotation to Confirmed Order
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$quoteId = (int)($_GET['id'] ?? 0);

// Fetch quotation
$stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
$stmt->execute([$quoteId]);
$quotation = $stmt->fetch();

if (!$quotation) {
    setFlash('danger', 'Quotation record not found.');
    header("Location: " . BASE_URL . "/modules/quotations/index.php");
    exit;
}

// Check if already converted
$stmtChk = $pdo->prepare("SELECT id, order_number FROM orders WHERE quotation_id = ? LIMIT 1");
$stmtChk->execute([$quoteId]);
$existingOrder = $stmtChk->fetch();

if ($existingOrder) {
    setFlash('info', "This quotation was already converted to Order {$existingOrder['order_number']}.");
    header("Location: " . BASE_URL . "/modules/orders/view.php?id=" . $existingOrder['id']);
    exit;
}

// Fetch quotation line items
$stmtItems = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ?");
$stmtItems->execute([$quoteId]);
$quoteItems = $stmtItems->fetchAll();

if (empty($quoteItems)) {
    setFlash('danger', 'Cannot convert an empty quotation with no line items.');
    header("Location: " . BASE_URL . "/modules/quotations/view.php?id=" . $quoteId);
    exit;
}

// Process conversion transaction
$pdo->beginTransaction();
try {
    // Ensure quotation status is Approved
    if ($quotation['status'] !== 'Approved') {
        $stmtApprove = $pdo->prepare("UPDATE quotations SET status = 'Approved', updated_at = NOW() WHERE id = ?");
        $stmtApprove->execute([$quoteId]);
    }

    $orderNumber = generateDocNumber('ORD', 'orders', 'order_number');
    $orderDate = date('Y-m-d');
    $targetDate = date('Y-m-d', strtotime('+14 days'));
    $totalAmount = (float)$quotation['total_amount'];
    $amountPaid = 0.00;
    $balance = $totalAmount;

    // 1. Insert Order
    $stmtOrder = $pdo->prepare("
        INSERT INTO orders (order_number, customer_id, quotation_id, order_date, target_completion_date, total_amount, amount_paid, balance, order_status, payment_status, notes, created_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Unpaid', ?, ?, NOW())
    ");
    $notes = "Converted from Quotation {$quotation['quotation_number']}.";
    $stmtOrder->execute([$orderNumber, $quotation['customer_id'], $quoteId, $orderDate, $targetDate, $totalAmount, $amountPaid, $balance, $notes, $_SESSION['user_id']]);
    $newOrderId = $pdo->lastInsertId();

    // 2. Insert Order Items (Direct copy from quotation items with zero manual retyping)
    $stmtOrderItem = $pdo->prepare("
        INSERT INTO order_items (order_id, product_type, item_description, width, height, dimension_unit, quantity, material_specs, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($quoteItems as $item) {
        $stmtOrderItem->execute([
            $newOrderId, $item['product_type'], $item['item_description'],
            $item['width'], $item['height'], $item['dimension_unit'],
            $item['quantity'], $item['material_specs'], $item['unit_price'], $item['subtotal']
        ]);
    }

    $pdo->commit();
    logActivity($_SESSION['user_id'], 'CONVERT_QUOTATION', "Converted quotation {$quotation['quotation_number']} to order {$orderNumber}");

    setFlash('success', "Quotation {$quotation['quotation_number']} successfully converted to Order {$orderNumber}!");
    header("Location: " . BASE_URL . "/modules/orders/view.php?id=" . $newOrderId);
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('danger', "Failed to convert quotation: " . $e->getMessage());
    header("Location: " . BASE_URL . "/modules/quotations/view.php?id=" . $quoteId);
    exit;
}
