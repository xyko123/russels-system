<?php
/**
 * Record Customer Payment & Issue Receipt
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Record Payment";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['order_id'] ?? 0);

// Fetch order
$stmtOrder = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.contact_number, c.company_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.id = ?
");
$stmtOrder->execute([$orderId]);
$order = $stmtOrder->fetch();

if (!$order) {
    setFlash('danger', 'Please choose an active order to record payment.');
    header("Location: " . BASE_URL . "/modules/orders/index.php");
    exit;
}

if ((float)$order['balance'] <= 0) {
    setFlash('info', "Order {$order['order_number']} is already fully paid.");
    header("Location: " . BASE_URL . "/modules/orders/view.php?id=" . $orderId);
    exit;
}

$paymentNumber = generateDocNumber('OR', 'payments', 'payment_number');
$paymentDate = date('Y-m-d');
$suggestedAmount = (float)$order['balance'];
$paymentMethod = 'Cash';
$referenceNumber = '';
$remarks = '';

// Auto-determine suggested payment type
if ((float)$order['amount_paid'] == 0) {
    $suggestedType = 'Down Payment';
} elseif ((float)$order['balance'] > 0) {
    $suggestedType = 'Balance Clearance';
} else {
    $suggestedType = 'Partial Payment';
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $paymentNumber = sanitize($_POST['payment_number'] ?? '');
    $paymentDate = sanitize($_POST['payment_date'] ?? date('Y-m-d'));
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentMethod = sanitize($_POST['payment_method'] ?? 'Cash');
    $referenceNumber = sanitize($_POST['reference_number'] ?? '');
    $paymentType = sanitize($_POST['payment_type'] ?? 'Partial Payment');
    $remarks = sanitize($_POST['remarks'] ?? '');

    $currentBalance = (float)$order['balance'];

    if ($amount <= 0) {
        $errors[] = "Payment amount must be greater than zero.";
    }
    if ($amount > ($currentBalance + 0.05)) { // Small threshold for floating point
        $errors[] = "Payment amount cannot exceed the remaining balance of " . formatCurrency($currentBalance) . ".";
    }
    if (($paymentMethod === 'GCash' || $paymentMethod === 'Bank Transfer' || $paymentMethod === 'Check') && empty($referenceNumber)) {
        $errors[] = "Reference or Check number is required for non-cash payments.";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // 1. Insert Payment Record
            $stmtPay = $pdo->prepare("
                INSERT INTO payments (payment_number, order_id, payment_date, amount, payment_method, reference_number, payment_type, received_by, remarks, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmtPay->execute([$paymentNumber, $orderId, $paymentDate, $amount, $paymentMethod, $referenceNumber ?: null, $paymentType, $_SESSION['user_id'], $remarks]);
            $paymentId = $pdo->lastInsertId();

            // 2. Update Order Balances & Payment Status
            $newPaid = (float)$order['amount_paid'] + $amount;
            $newBalance = max(0, (float)$order['total_amount'] - $newPaid);
            $newPayStatus = ($newBalance <= 0) ? 'Paid' : 'Partial';

            $stmtOrdUp = $pdo->prepare("
                UPDATE orders 
                SET amount_paid = ?, balance = ?, payment_status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmtOrdUp->execute([$newPaid, $newBalance, $newPayStatus, $orderId]);

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'RECORD_PAYMENT', "Recorded payment {$paymentNumber} of " . formatCurrency($amount) . " for order {$order['order_number']}");

            setFlash('success', "Payment {$paymentNumber} recorded! New balance: " . formatCurrency($newBalance));
            header("Location: " . BASE_URL . "/modules/payments/receipt.php?id=" . $paymentId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to record payment: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-cash-register text-success me-2"></i> Record Customer Payment & Issue Receipt
                </span>
                <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $orderId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Order
                </a>
            </div>
            
            <div class="card-body p-4">
                <!-- Financial Overview of Order -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded border text-center">
                            <small class="text-muted text-uppercase fw-semibold">Contract Price</small>
                            <h5 class="fw-bold text-dark my-1"><?= formatCurrency($order['total_amount']) ?></h5>
                            <small class="text-muted">Order <?= e($order['order_number']) ?></small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 bg-success bg-opacity-10 rounded border border-success border-opacity-25 text-center">
                            <small class="text-muted text-uppercase fw-semibold">Already Paid</small>
                            <h5 class="fw-bold text-success my-1"><?= formatCurrency($order['amount_paid']) ?></h5>
                            <small class="text-muted">Settled to date</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 bg-danger bg-opacity-10 rounded border border-danger border-opacity-25 text-center">
                            <small class="text-muted text-uppercase fw-semibold">Outstanding Balance</small>
                            <h5 class="fw-bold text-danger my-1"><?= formatCurrency($order['balance']) ?></h5>
                            <small class="text-muted">Max collectible</small>
                        </div>
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/modules/payments/create.php?order_id=<?= $orderId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="payment_number" class="form-label fw-semibold small text-muted">Official Receipt (OR) # <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="payment_number" name="payment_number" value="<?= e($paymentNumber) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="payment_date" class="form-label fw-semibold small text-muted">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?= e($paymentDate) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="amount" class="form-label fw-semibold small text-muted">Amount Received (₱) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" max="<?= (float)$order['balance'] ?>" class="form-control fs-5 fw-bold text-success" id="amount" name="amount" value="<?= (float)$order['balance'] ?>" required>
                            <div class="form-text small">Enter amount tendered. Max allowed: <?= formatCurrency($order['balance']) ?></div>
                        </div>

                        <div class="col-md-6">
                            <label for="payment_type" class="form-label fw-semibold small text-muted">Payment Classification <span class="text-danger">*</span></label>
                            <select class="form-select" id="payment_type" name="payment_type" required>
                                <option value="Down Payment" <?= $suggestedType === 'Down Payment' ? 'selected' : '' ?>>Down Payment (Mobilization)</option>
                                <option value="Partial Payment" <?= $suggestedType === 'Partial Payment' ? 'selected' : '' ?>>Partial Progress Payment</option>
                                <option value="Balance Clearance" <?= $suggestedType === 'Balance Clearance' ? 'selected' : '' ?>>Balance Clearance (Final Settlement)</option>
                                <option value="Full Payment">Full 100% Payment</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="payment_method" class="form-label fw-semibold small text-muted">Payment Channel / Method <span class="text-danger">*</span></label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="Cash" <?= $paymentMethod === 'Cash' ? 'selected' : '' ?>>Cash on Hand (Over the Counter)</option>
                                <option value="GCash" <?= $paymentMethod === 'GCash' ? 'selected' : '' ?>>GCash E-Wallet</option>
                                <option value="Bank Transfer" <?= $paymentMethod === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer (BDO / BPI / Landbank)</option>
                                <option value="Check" <?= $paymentMethod === 'Check' ? 'selected' : '' ?>>Post-Dated / Manager's Check</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="reference_number" class="form-label fw-semibold small text-muted">Reference # / Check #</label>
                            <input type="text" class="form-control" id="reference_number" name="reference_number" value="<?= e($referenceNumber) ?>" placeholder="e.g. GCash Ref # or Bank Check #">
                        </div>

                        <div class="col-12">
                            <label for="remarks" class="form-label fw-semibold small text-muted">Remarks / Official Receipt Notes</label>
                            <input type="text" class="form-control" id="remarks" name="remarks" value="<?= e($remarks) ?>" placeholder="e.g. Received at Digos City shop, cash verified">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $orderId ?>" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-success px-4 fw-semibold">
                            <i class="fa-solid fa-receipt me-1"></i> Process Payment & Print OR
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
