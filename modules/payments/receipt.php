<?php
/**
 * Official Payment Receipt (Printable)
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$paymentId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, o.order_number, o.total_amount, o.amount_paid as current_order_paid, o.balance as current_order_balance,
           c.name as customer_name, c.company_name, c.contact_number, c.address as customer_address,
           u.fullname as receiver_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u ON p.received_by = u.id
    WHERE p.id = ?
");
$stmt->execute([$paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment record not found.");
}

// Compute cumulative payments prior to this specific payment
$stmtPrior = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) 
    FROM payments 
    WHERE order_id = ? AND id < ? AND (status IS NULL OR status = 'paid')
");
$stmtPrior->execute([$payment['order_id'], $paymentId]);
$priorPayments = (float)$stmtPrior->fetchColumn();

$contractTotal = (float)$payment['total_amount'];
$thisPayment = (float)$payment['amount'];
$balanceAfterThis = max(0, $contractTotal - ($priorPayments + $thisPayment));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OfficialReceipt_<?= e($payment['payment_number']) ?>_RusselFabrication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 13px;
        }
        .receipt-card {
            max-width: 680px;
            margin: 25px auto;
            background: #ffffff;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }
        .receipt-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        @media print {
            body {
                background: #ffffff;
                margin: 0;
            }
            .receipt-card {
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print text-center my-3">
    <button onclick="window.print()" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
        <i class="fa-solid fa-print me-1"></i> Print Official Receipt
    </button>
    <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $payment['order_id'] ?>" class="btn btn-outline-secondary px-3 py-2 ms-2">
        Back to Order
    </a>
</div>

<div class="receipt-card">
    <div class="receipt-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="fw-bold mb-0 text-primary"><?= APP_NAME ?></h4>
            <div class="small fw-semibold text-secondary">Glass, Wood, Metal & Fabrication Services</div>
            <div class="small text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?= SHOP_ADDRESS ?></div>
            <div class="small text-muted"><i class="fa-solid fa-phone me-1"></i> <?= SHOP_CONTACT ?></div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold text-uppercase mb-0 text-dark" style="letter-spacing: 1px;">OFFICIAL RECEIPT</h5>
            <div class="font-monospace fw-bold fs-5 text-success"><?= e($payment['payment_number']) ?></div>
            <div class="small text-muted mt-1">Date: <strong><?= formatDate($payment['payment_date']) ?></strong></div>
        </div>
    </div>

    <!-- Payer Meta -->
    <div class="p-3 bg-light rounded border mb-4">
        <div class="row g-2">
            <div class="col-8">
                <small class="text-muted d-block">Received From:</small>
                <strong class="fs-6 text-dark"><?= e($payment['customer_name']) ?></strong>
                <?php if (!empty($payment['company_name'])): ?>
                    <span class="text-muted small ms-1">(<?= e($payment['company_name']) ?>)</span>
                <?php endif; ?>
                <div class="small text-muted mt-1">Address: <?= e($payment['customer_address']) ?></div>
            </div>
            <div class="col-4 text-end">
                <small class="text-muted d-block">Applied to Order:</small>
                <strong class="font-monospace text-primary fs-6"><?= e($payment['order_number']) ?></strong>
                <div class="small text-muted mt-1">Payment: <strong><?= e($payment['payment_type']) ?></strong></div>
            </div>
        </div>
    </div>

    <!-- Payment Detail Table -->
    <table class="table table-bordered align-middle mb-4">
        <thead class="table-light small">
            <tr>
                <th>Description / Payment Item</th>
                <th>Method / Channel</th>
                <th>Reference #</th>
                <th class="text-end" style="width: 160px;">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="fw-bold"><?= e($payment['payment_type']) ?></div>
                    <small class="text-muted">Payment for Fabrication Order <?= e($payment['order_number']) ?></small>
                </td>
                <td>
                    <span class="badge bg-light text-dark border"><?= e($payment['payment_method']) ?></span>
                </td>
                <td><small class="text-muted font-monospace"><?= e($payment['reference_number'] ?: 'N/A') ?></small></td>
                <td class="text-end fw-bold fs-5 text-success">
                    <?= formatCurrency($payment['amount']) ?>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Balance Accounting Summary -->
    <div class="row mb-4">
        <div class="col-6">
            <?php if (!empty($payment['remarks'])): ?>
                <div class="p-2 bg-light rounded border small text-muted">
                    <strong>Remarks:</strong> <?= e($payment['remarks']) ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-6">
            <div class="p-3 bg-light rounded border small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Total Order Contract:</span>
                    <span><?= formatCurrency($contractTotal) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Prior Payments:</span>
                    <span class="text-muted"><?= formatCurrency($priorPayments) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="fw-bold text-dark">Amount This Receipt:</span>
                    <span class="fw-bold text-success"><?= formatCurrency($thisPayment) ?></span>
                </div>
                <hr class="my-1">
                <div class="d-flex justify-content-between">
                    <span class="fw-bold text-dark">Remaining Balance Due:</span>
                    <strong class="fs-6 <?= $balanceAfterThis > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= formatCurrency($balanceAfterThis) ?>
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Sign-off -->
    <div class="row pt-4 mt-4" style="border-top: 1px dashed #cbd5e1;">
        <div class="col-6">
            <small class="text-muted d-block">Official BIR / Capstone Project Receipt</small>
            <div class="small text-secondary">System-generated receipt for Russel's Glass, Wood & Metals</div>
        </div>
        <div class="col-6 text-end">
            <small class="text-muted d-block mb-3">Collected & Certified by:</small>
            <div class="fw-bold border-bottom border-dark pb-1 text-center d-inline-block" style="min-width: 180px;">
                <?= e($payment['receiver_name']) ?>
            </div>
            <div class="small text-muted">Authorized Cashier / Representative</div>
        </div>
    </div>
</div>

</body>
</html>
