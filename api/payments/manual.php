<?php
/**
 * POST /api/payments/manual.php
 * Walk-In Cash / GCash / Bank Transfer POS Entry with BIR OR# cross-reference.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/paymongo.php';

applyStrictCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

if (empty($_SESSION['user_id']) || !in_array((int)($_SESSION['role_id'] ?? 0), [ROLE_OWNER, ROLE_CASHIER], true)) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized. Owner or Cashier role required.'], 403);
}

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$orderId     = (int)($input['order_id'] ?? 0);
$amount      = round((float)($input['amount'] ?? 0), 2);
$methodRaw   = (string)($input['method'] ?? 'cash');
$payTypeRaw  = (string)($input['payment_type'] ?? 'balance_payment');
$referenceNo = sanitize((string)($input['reference_no'] ?? ''));
$orNumber    = sanitize((string)($input['or_number'] ?? ''));
$remarks     = sanitize((string)($input['remarks'] ?? ''));
$paymentDate = sanitize((string)($input['payment_date'] ?? date('Y-m-d')));

if ($orderId <= 0 || $amount <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Valid order_id and positive amount are required.'], 422);
}

$methodLabel  = mapPaymentMethodLabel($methodRaw);
$payTypeLabel = mapPaymentTypeLabel($payTypeRaw);

if (in_array($methodLabel, ['GCash', 'Bank Transfer', 'Check'], true) && $referenceNo === '') {
    jsonResponse(['ok' => false, 'error' => "Reference number is required for {$methodLabel} payments."], 422);
}

$pdo = getDBConnection();

try {
    $pdo->beginTransaction();

    $stmtOrd = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
    $stmtOrd->execute([$orderId]);
    $order = $stmtOrd->fetch();

    if (!$order) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
    }

    $stmtPaid = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = ? AND status = 'paid'");
    $stmtPaid->execute([$orderId]);
    $alreadyPaid = (float)$stmtPaid->fetchColumn();
    $remaining   = round((float)$order['total_amount'] - $alreadyPaid, 2);

    if ($amount > ($remaining + 0.01)) {
        $pdo->rollBack();
        jsonResponse([
            'ok' => false,
            'error' => sprintf('Amount (₱%s) exceeds remaining balance (₱%s).', number_format($amount, 2), number_format($remaining, 2)),
        ], 422);
    }

    $paymentNumber = generateDocNumber('OR', 'payments', 'payment_number');

    $stmtIns = $pdo->prepare("
        INSERT INTO payments (
            payment_number, order_id, payment_date, amount, payment_method,
            reference_number, or_number, payment_type, payment_channel,
            status, paid_at, received_by, remarks, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'manual_pos', 'paid', NOW(), ?, ?, NOW())
    ");
    $stmtIns->execute([
        $paymentNumber,
        $orderId,
        $paymentDate,
        $amount,
        $methodLabel,
        $referenceNo !== '' ? $referenceNo : null,
        $orNumber !== '' ? $orNumber : null,
        $payTypeLabel,
        (int)$_SESSION['user_id'],
        $remarks !== '' ? $remarks : "Walk-in {$methodLabel} payment",
    ]);
    $paymentId = (int)$pdo->lastInsertId();

    $newPaid      = round($alreadyPaid + $amount, 2);
    $newBalance   = max(0.0, round((float)$order['total_amount'] - $newPaid, 2));
    $newPayStatus = ($newBalance <= 0.00) ? 'Paid' : 'Partial';

    $pdo->prepare("
        UPDATE orders
        SET amount_paid = ?, balance = ?, payment_status = ?, updated_at = NOW()
        WHERE id = ?
    ")->execute([$newPaid, $newBalance, $newPayStatus, $orderId]);

    $pdo->commit();
    logActivity((int)$_SESSION['user_id'], 'MANUAL_POS_PAYMENT', "Recorded {$methodLabel} payment {$paymentNumber} (₱{$amount}) for {$order['order_number']}");

    jsonResponse([
        'ok'                => true,
        'payment_id'        => $paymentId,
        'payment_number'    => $paymentNumber,
        'amount_paid'       => $newPaid,
        'remaining_balance' => $newBalance,
        'payment_status'    => $newPayStatus,
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
