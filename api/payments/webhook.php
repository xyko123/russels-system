<?php
/**
 * POST /api/payments/webhook.php
 * PayMongo Webhook Listener with HMAC-SHA256 verification & idempotency.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/paymongo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$rawBody = file_get_contents('php://input') ?: '';
$sigHeader = $_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? '';
$cfg = paymongoConfig();

if (!verifyPaymongoSignature($rawBody, $sigHeader, $cfg['webhook_secret'])) {
    jsonResponse(['ok' => false, 'error' => 'Invalid Paymongo-Signature header.'], 401);
}

$event = json_decode($rawBody, true);
if (!is_array($event)) {
    jsonResponse(['ok' => false, 'error' => 'Malformed JSON payload.'], 400);
}

$eventType = $event['data']['attributes']['type'] ?? '';
$resource  = $event['data']['attributes']['data'] ?? [];
$checkoutId = $resource['id'] ?? '';
$attrs      = $resource['attributes'] ?? [];

if ($checkoutId === '') {
    jsonResponse(['ok' => true, 'ignored' => 'Missing resource id.']);
}

$pdo = getDBConnection();

try {
    $pdo->beginTransaction();

    $stmtPay = $pdo->prepare("SELECT * FROM payments WHERE paymongo_checkout_id = ? FOR UPDATE");
    $stmtPay->execute([$checkoutId]);
    $payment = $stmtPay->fetch();

    if (!$payment) {
        $pdo->rollBack();
        jsonResponse(['ok' => true, 'ignored' => 'Checkout session not found locally.']);
    }

    if ($eventType === 'checkout_session.payment.paid') {
        // Idempotency guard
        if ($payment['status'] === 'paid') {
            $pdo->commit();
            jsonResponse(['ok' => true, 'idempotent' => true]);
        }

        $paymongoPayments = $attrs['payments'] ?? [];
        $firstPayment     = $paymongoPayments[0] ?? [];
        $paymongoPayId    = $firstPayment['id'] ?? ($attrs['payment_intent']['id'] ?? null);
        $rawMethod        = $firstPayment['attributes']['source']['type']
            ?? ($attrs['payment_method_used'] ?? 'qrph');
        $methodLabel      = mapPaymentMethodLabel((string)$rawMethod);

        $stmtUpdPay = $pdo->prepare("
            UPDATE payments
            SET status = 'paid',
                paymongo_payment_id = ?,
                payment_method = ?,
                paid_at = NOW(),
                payment_date = CURDATE()
            WHERE id = ?
        ");
        $stmtUpdPay->execute([$paymongoPayId, $methodLabel, (int)$payment['id']]);

        // Lock and recalculate parent order totals
        $orderId = (int)$payment['order_id'];
        $stmtOrd = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
        $stmtOrd->execute([$orderId]);
        $order = $stmtOrd->fetch();

        if ($order) {
            $stmtSum = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = ? AND status = 'paid'");
            $stmtSum->execute([$orderId]);
            $newPaid = (float)$stmtSum->fetchColumn();
            $newBalance = max(0.0, round((float)$order['total_amount'] - $newPaid, 2));
            $newPayStatus = ($newBalance <= 0.00) ? 'Paid' : 'Partial';

            $newOrderStatus = $order['order_status'];
            $hasSigned = !empty($order['signed_at']);
            if ($order['order_status'] === 'Pending' && ($hasSigned || $payment['payment_type'] === 'Down Payment' || $payment['payment_type'] === 'Full Payment')) {
                $newOrderStatus = 'In Progress';
            }

            $pdo->prepare("
                UPDATE orders
                SET amount_paid = ?, balance = ?, payment_status = ?, order_status = ?, updated_at = NOW()
                WHERE id = ?
            ")->execute([$newPaid, $newBalance, $newPayStatus, $newOrderStatus, $orderId]);

            // Log status transition in job_status_logs if a linked job_order exists
            if ($newOrderStatus !== $order['order_status']) {
                $stmtJobs = $pdo->prepare("SELECT id FROM job_orders WHERE order_id = ? AND status = 'Pending'");
                $stmtJobs->execute([$orderId]);
                $stmtLog = $pdo->prepare("
                    INSERT INTO job_status_logs (job_order_id, status, changed_by, remarks, changed_at)
                    VALUES (?, 'confirmed', ?, ?, NOW())
                ");
                foreach ($stmtJobs->fetchAll(PDO::FETCH_COLUMN) as $jobId) {
                    $stmtLog->execute([(int)$jobId, (int)$payment['received_by'], "Confirmed via PayMongo {$methodLabel} ({$payment['payment_number']})"]);
                }
            }

            logActivity((int)$payment['received_by'], 'PAYMONGO_WEBHOOK_PAID', "Confirmed PayMongo payment {$payment['payment_number']} ({$methodLabel}) for {$order['order_number']}");
        }

        $pdo->commit();
        jsonResponse(['ok' => true, 'status' => 'paid']);
    }

    if ($eventType === 'checkout_session.payment.expired' || $eventType === 'payment.failed') {
        $targetStatus = ($eventType === 'checkout_session.payment.expired') ? 'expired' : 'failed';
        if ($payment['status'] === 'pending') {
            $pdo->prepare("UPDATE payments SET status = ? WHERE id = ?")->execute([$targetStatus, (int)$payment['id']]);
        }
        $pdo->commit();
        jsonResponse(['ok' => true, 'status' => $targetStatus]);
    }

    $pdo->commit();
    jsonResponse(['ok' => true, 'ignored' => $eventType]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
