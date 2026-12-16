<?php
/**
 * GET /api/payments/summary.php
 * Unified Ledger & Daily/Monthly Roll-Up grouped by payment method.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/paymongo.php';

applyStrictCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed. Use GET.'], 405);
}

if (empty($_SESSION['user_id']) || !in_array((int)($_SESSION['role_id'] ?? 0), [ROLE_OWNER, ROLE_CASHIER], true)) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized. Owner or Cashier role required.'], 403);
}

$pdo = getDBConnection();
$orderId = (int)($_GET['order_id'] ?? 0);
$date    = sanitize((string)($_GET['date'] ?? date('Y-m-d')));
$month   = sanitize((string)($_GET['month'] ?? date('Y-m')));

$orderSummary = null;
$paymentHistory = [];

if ($orderId > 0) {
    $stmtOrd = $pdo->prepare("
        SELECT o.id, o.order_number, o.total_amount, o.order_status, o.payment_status,
               c.name AS customer_name
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        WHERE o.id = ?
    ");
    $stmtOrd->execute([$orderId]);
    $ord = $stmtOrd->fetch();

    if (!$ord) {
        jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
    }

    $stmtHist = $pdo->prepare("
        SELECT p.*, u.fullname AS receiver_name
        FROM payments p
        LEFT JOIN users u ON p.received_by = u.id
        WHERE p.order_id = ?
        ORDER BY p.created_at DESC, p.id DESC
    ");
    $stmtHist->execute([$orderId]);
    $paymentHistory = $stmtHist->fetchAll();

    $totalPaid = 0.0;
    foreach ($paymentHistory as $row) {
        if ($row['status'] === 'paid') {
            $totalPaid += (float)$row['amount'];
        }
    }

    $orderSummary = [
        'order_id'          => (int)$ord['id'],
        'order_number'      => $ord['order_number'],
        'customer_name'     => $ord['customer_name'],
        'total_amount'      => (float)$ord['total_amount'],
        'total_paid'        => round($totalPaid, 2),
        'remaining_balance' => max(0.0, round((float)$ord['total_amount'] - $totalPaid, 2)),
        'payment_status'    => $ord['payment_status'],
    ];
}

// Daily totals grouped by method
$stmtDaily = $pdo->prepare("
    SELECT payment_method AS method, COUNT(*) AS tx_count, COALESCE(SUM(amount), 0) AS total
    FROM payments
    WHERE status = 'paid' AND payment_date = ?
    GROUP BY payment_method
    ORDER BY total DESC
");
$stmtDaily->execute([$date]);
$dailyByMethod = $stmtDaily->fetchAll();

// Monthly totals grouped by method
$stmtMonthly = $pdo->prepare("
    SELECT payment_method AS method, COUNT(*) AS tx_count, COALESCE(SUM(amount), 0) AS total
    FROM payments
    WHERE status = 'paid' AND DATE_FORMAT(payment_date, '%Y-%m') = ?
    GROUP BY payment_method
    ORDER BY total DESC
");
$stmtMonthly->execute([$month]);
$monthlyByMethod = $stmtMonthly->fetchAll();

jsonResponse([
    'ok'                => true,
    'order'             => $orderSummary,
    'payments'          => $paymentHistory,
    'daily_date'        => $date,
    'daily_by_method'   => $dailyByMethod,
    'monthly_period'    => $month,
    'monthly_by_method' => $monthlyByMethod,
]);
