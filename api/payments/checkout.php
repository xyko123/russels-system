<?php
/**
 * POST /api/payments/checkout.php
 * Create a PayMongo Checkout Session (QR Ph, GCash, Maya, Card, DOB)
 * and record a `pending` split-payment row.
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

$orderId = (int)($input['order_id'] ?? 0);
$jobOrderId = (int)($input['job_order_id'] ?? 0);
$amount = round((float)($input['amount'] ?? 0), 2);
$paymentTypeRaw = (string)($input['payment_type'] ?? 'down_payment');
$allowedMethods = $input['allowed_methods'] ?? ['qrph', 'gcash', 'paymaya', 'card', 'dob'];

$validMethods = ['qrph', 'gcash', 'paymaya', 'card', 'dob'];
if (!is_array($allowedMethods) || empty($allowedMethods)) {
    $allowedMethods = $validMethods;
} else {
    $allowedMethods = array_values(array_intersect($validMethods, array_map('strtolower', $allowedMethods)));
    if (empty($allowedMethods)) {
        $allowedMethods = $validMethods;
    }
}

if ($amount <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Amount must be greater than zero.'], 422);
}

$pdo = getDBConnection();

try {
    $pdo->beginTransaction();

    // Resolve order_id if job_order_id was supplied
    if ($orderId <= 0 && $jobOrderId > 0) {
        $stmtJob = $pdo->prepare("SELECT order_id FROM job_orders WHERE id = ? LIMIT 1");
        $stmtJob->execute([$jobOrderId]);
        $orderId = (int)$stmtJob->fetchColumn();
    }

    if ($orderId <= 0) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => 'Valid order_id or job_order_id is required.'], 422);
    }

    // Lock order row to prevent concurrent overpayment
    $stmtOrder = $pdo->prepare("
        SELECT o.*, c.name AS customer_name, c.email AS customer_email, c.contact_number
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        WHERE o.id = ?
        FOR UPDATE
    ");
    $stmtOrder->execute([$orderId]);
    $order = $stmtOrder->fetch();

    if (!$order) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
    }

    $stmtPaid = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0)
        FROM payments
        WHERE order_id = ? AND status = 'paid'
    ");
    $stmtPaid->execute([$orderId]);
    $totalPaid = (float)$stmtPaid->fetchColumn();
    $remaining = round((float)$order['total_amount'] - $totalPaid, 2);

    if ($remaining <= 0) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => "Order {$order['order_number']} is already fully paid."], 422);
    }

    if ($amount > ($remaining + 0.01)) {
        $pdo->rollBack();
        jsonResponse([
            'ok' => false,
            'error' => sprintf('Amount (₱%s) exceeds remaining balance (₱%s).', number_format($amount, 2), number_format($remaining, 2)),
        ], 422);
    }

    $cfg = paymongoConfig();
    $centavos = (int) round($amount * 100);
    $paymentTypeLabel = mapPaymentTypeLabel($paymentTypeRaw);
    $paymentNumber = generateDocNumber('OR', 'payments', 'payment_number');
    $primaryMethodLabel = mapPaymentMethodLabel($allowedMethods[0]);

    $successUrl = $cfg['app_public_url'] . "/modules/payments/split_billing.php?order_id={$orderId}&paymongo=success";
    $cancelUrl  = $cfg['app_public_url'] . "/modules/payments/split_billing.php?order_id={$orderId}&paymongo=cancelled";

    $payload = [
        'data' => [
            'attributes' => [
                'billing' => [
                    'name'  => $order['customer_name'],
                    'email' => !empty($order['customer_email']) ? $order['customer_email'] : 'billing@russelsfabrication.com',
                    'phone' => $order['contact_number'] ?? '',
                ],
                'send_email_receipt' => false,
                'show_description'   => true,
                'show_line_items'    => true,
                'description'        => "{$paymentTypeLabel} for Order {$order['order_number']}",
                'line_items'         => [[
                    'currency'    => 'PHP',
                    'amount'      => $centavos,
                    'name'        => "{$order['order_number']} — {$paymentTypeLabel}",
                    'quantity'    => 1,
                    'description' => "Russel's Glass, Wood & Metals",
                ]],
                'payment_method_types' => $allowedMethods,
                'reference_number'     => $paymentNumber,
                'success_url'          => $successUrl,
                'cancel_url'           => $cancelUrl,
                'metadata'             => [
                    'order_id'       => (string)$orderId,
                    'order_number'   => $order['order_number'],
                    'payment_number' => $paymentNumber,
                    'payment_type'   => $paymentTypeLabel,
                ],
            ],
        ],
    ];

    $isLivePaymongo = !empty($cfg['secret_key']) && !str_contains($cfg['secret_key'], 'your_secret_key');
    $mode = 'paymongo_api';

    if ($isLivePaymongo) {
        $response = paymongoApiRequest('POST', 'checkout_sessions', $payload);
        $checkoutId  = $response['data']['id'] ?? '';
        $checkoutUrl = $response['data']['attributes']['checkout_url'] ?? '';

        if ($checkoutId === '' || $checkoutUrl === '') {
            throw new RuntimeException('PayMongo did not return a checkout_url.');
        }
    } else {
        // Sandbox Demo Checkout Link when PAYMONGO_SECRET_KEY is not yet configured in host env vars
        $mode = 'sandbox_demo';
        $checkoutId  = 'cs_demo_' . bin2hex(random_bytes(8));
        $checkoutUrl = $cfg['app_public_url'] . "/modules/payments/split_billing.php?order_id={$orderId}&paymongo=success&demo_ref={$checkoutId}";
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO payments (
            payment_number, order_id, payment_date, amount, payment_method,
            reference_number, payment_type, payment_channel, paymongo_checkout_id,
            status, received_by, remarks, created_at
        ) VALUES (?, ?, CURDATE(), ?, ?, ?, ?, 'paymongo_online', ?, 'pending', ?, ?, NOW())
    ");
    $stmtInsert->execute([
        $paymentNumber,
        $orderId,
        $amount,
        $primaryMethodLabel,
        $checkoutId,
        $paymentTypeLabel,
        $checkoutId,
        (int)$_SESSION['user_id'],
        "PayMongo Checkout Link generated ({$paymentTypeLabel})",
    ]);

    $pdo->commit();
    logActivity((int)$_SESSION['user_id'], 'PAYMONGO_CHECKOUT', "Generated PayMongo link {$checkoutId} (₱{$amount}) for {$order['order_number']}");

    jsonResponse([
        'ok'             => true,
        'checkout_id'    => $checkoutId,
        'checkout_url'   => $checkoutUrl,
        'payment_number' => $paymentNumber,
        'amount'         => $amount,
        'remaining_before' => $remaining,
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
