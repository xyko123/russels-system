<?php
/**
 * Order Command Center & Details
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Order Details";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SECRETARY, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.company_name, c.contact_number, c.email as customer_email, c.address as customer_address, c.customer_type,
           u.fullname as creator_name,
           q.quotation_number
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON o.created_by = u.id
    LEFT JOIN quotations q ON o.quotation_id = q.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('danger', 'Order record not found.');
    header("Location: " . BASE_URL . "/modules/orders/index.php");
    exit;
}

// Fetch Order Items
$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

// Fetch Linked Job Order
$stmtJob = $pdo->prepare("
    SELECT j.*, u.fullname as staff_name 
    FROM job_orders j
    JOIN users u ON j.assigned_staff_id = u.id
    WHERE j.order_id = ?
    ORDER BY j.id DESC
    LIMIT 1
");
$stmtJob->execute([$orderId]);
$jobOrder = $stmtJob->fetch();

// Fetch Payments Made for this Order
$stmtPay = $pdo->prepare("
    SELECT p.*, u.fullname as receiver_name 
    FROM payments p
    JOIN users u ON p.received_by = u.id
    WHERE p.order_id = ?
    ORDER BY p.payment_date ASC, p.id ASC
");
$stmtPay->execute([$orderId]);
$payments = $stmtPay->fetchAll();

// Handle Order Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    validateCsrfOrDie();
    $newStatus = sanitize($_POST['order_status'] ?? 'Pending');

    $stmtUp = $pdo->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?");
    $stmtUp->execute([$newStatus, $orderId]);

    logActivity($_SESSION['user_id'], 'UPDATE_ORDER_STATUS', "Changed order {$order['order_number']} status to {$newStatus}");

    setFlash('success', "Order status successfully changed to {$newStatus}!");
    header("Location: " . BASE_URL . "/modules/orders/view.php?id=" . $orderId);
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/orders/index.php">Orders</a></li>
                <li class="breadcrumb-item active"><?= e($order['order_number']) ?></li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
            <span>Order <?= e($order['order_number']) ?></span>
            <?= renderStatusBadge($order['order_status']) ?>
            <?= renderStatusBadge($order['payment_status']) ?>
        </h4>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/orders/materials_check.php?id=<?= $order['id'] ?>" class="btn btn-outline-info text-dark btn-sm shadow-sm">
            <i class="fa-solid fa-boxes-stacked me-1"></i> Check Materials Stock
        </a>
        <?php if (empty($jobOrder)): ?>
            <a href="<?= BASE_URL ?>/modules/jobs/create.php?order_id=<?= $order['id'] ?>" class="btn btn-warning text-dark btn-sm shadow-sm">
                <i class="fa-solid fa-hammer me-1"></i> Dispatch Job Order
            </a>
        <?php endif; ?>
        <?php if ($order['balance'] > 0): ?>
            <a href="<?= BASE_URL ?>/modules/payments/create.php?order_id=<?= $order['id'] ?>" class="btn btn-success btn-sm shadow-sm">
                <i class="fa-solid fa-cash-register me-1"></i> Record Payment
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/orders/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Client & Order Info -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-user text-primary me-2"></i> Client Information
            </div>
            <div class="card-body">
                <h6 class="fw-bold mb-1"><?= e($order['customer_name']) ?></h6>
                <?php if (!empty($order['company_name'])): ?>
                    <div class="text-secondary small fw-semibold"><?= e($order['company_name']) ?></div>
                <?php endif; ?>
                <div class="small text-muted mt-2">
                    <i class="fa-solid fa-phone me-1"></i> <?= e($order['contact_number']) ?><br>
                    <i class="fa-solid fa-location-dot me-1"></i> <?= e($order['customer_address']) ?>
                </div>

                <hr class="my-3">

                <ul class="list-unstyled mb-0 small">
                    <li class="mb-1"><span class="text-muted">Order Date:</span> <strong><?= formatDate($order['order_date']) ?></strong></li>
                    <li class="mb-1"><span class="text-muted">Target Completion:</span> <strong><?= formatDate($order['target_completion_date']) ?></strong></li>
                    <?php if (!empty($order['quotation_number'])): ?>
                        <li class="mb-1">
                            <span class="text-muted">Quotation:</span> 
                            <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $order['quotation_id'] ?>" class="text-decoration-none fw-semibold">
                                <?= e($order['quotation_number']) ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="mb-1"><span class="text-muted">Created By:</span> <span><?= e($order['creator_name']) ?></span></li>
                </ul>

                <?php if (!empty($order['notes'])): ?>
                    <div class="alert alert-light border mt-3 py-2 small mb-0">
                        <strong>Notes:</strong> <?= e($order['notes']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Financial Billing Overview -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-wallet text-success me-2"></i> Billing & Balance Summary
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Contract Price:</span>
                        <strong class="fs-6"><?= formatCurrency($order['total_amount']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Amount Settled:</span>
                        <strong class="fs-6 text-success"><?= formatCurrency($order['amount_paid']) ?></strong>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold text-dark fs-6">Remaining Balance:</span>
                        <strong class="fs-4 <?= $order['balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= formatCurrency($order['balance']) ?>
                        </strong>
                    </div>
                </div>

                <div class="bg-light p-3 rounded border">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold text-muted">Payment Status:</span>
                        <?= renderStatusBadge($order['payment_status']) ?>
                    </div>
                    <?php if ($order['balance'] > 0): ?>
                        <a href="<?= BASE_URL ?>/modules/payments/create.php?order_id=<?= $order['id'] ?>" class="btn btn-sm btn-success w-100 mt-2">
                            <i class="fa-solid fa-plus me-1"></i> Collect Payment
                        </a>
                    <?php else: ?>
                        <div class="text-success small fw-semibold text-center mt-2">
                            <i class="fa-solid fa-circle-check me-1"></i> Account fully paid & settled.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Job Order & Status Management -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-hammer text-warning me-2"></i> Fabrication Job Order
            </div>
            <div class="card-body">
                <?php if ($jobOrder): ?>
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $jobOrder['id'] ?>" class="fw-bold text-decoration-none fs-6">
                                <?= e($jobOrder['job_number']) ?>
                            </a>
                            <?= renderStatusBadge($jobOrder['status']) ?>
                        </div>
                        <div class="small text-muted mb-1">
                            <strong>Service:</strong> <?= e($jobOrder['service_type']) ?> &bull; Lead: <?= e($jobOrder['staff_name']) ?>
                        </div>
                        <div class="small text-muted mb-2">
                            <strong>Scheduled Date:</strong> <?= formatDate($jobOrder['installation_delivery_date']) ?>
                        </div>
                        <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $jobOrder['id'] ?>" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fa-solid fa-eye me-1"></i> View Job Floor Traveler
                        </a>
                    </div>
                <?php else: ?>
                    <div class="p-3 bg-light rounded border text-center mb-3">
                        <i class="fa-solid fa-clipboard-question fa-2x text-muted mb-2"></i>
                        <p class="small text-muted mb-2">No job order has been dispatched to the workshop yet.</p>
                        <a href="<?= BASE_URL ?>/modules/jobs/create.php?order_id=<?= $order['id'] ?>" class="btn btn-warning btn-sm text-dark fw-semibold">
                            <i class="fa-solid fa-hammer me-1"></i> Dispatch to Fabrication
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Order Status Form -->
                <form action="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $order['id'] ?>" method="POST" class="pt-2 border-top">
                    <?= csrfField() ?>
                    <input type="hidden" name="update_order_status" value="1">
                    
                    <label for="order_status" class="form-label small fw-semibold text-muted">Update Order Status</label>
                    <div class="input-group">
                        <select name="order_status" id="order_status" class="form-select form-select-sm">
                            <option value="Pending" <?= $order['order_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="In Progress" <?= $order['order_status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="Ready" <?= $order['order_status'] === 'Ready' ? 'selected' : '' ?>>Ready</option>
                            <option value="Completed" <?= $order['order_status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="Cancelled" <?= $order['order_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Ordered Items Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header fw-bold text-dark">
        <i class="fa-solid fa-list-check text-primary me-2"></i> Ordered Fabrication Items
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Item Description & Category</th>
                        <th>Dimensions</th>
                        <th>Specifications & Finishes</th>
                        <th class="text-center" style="width: 80px;">Qty</th>
                        <th class="text-end" style="width: 140px;">Unit Price</th>
                        <th class="text-end" style="width: 150px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $idx => $it): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($it['item_description']) ?></div>
                                <span class="badge bg-light text-dark border"><?= e($it['product_type']) ?></span>
                            </td>
                            <td>
                                <?php if ($it['width'] > 0 && $it['height'] > 0): ?>
                                    <strong><?= $it['width'] ?>" &times; <?= $it['height'] ?>"</strong> (<?= e($it['dimension_unit']) ?>)
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-secondary"><?= e($it['material_specs'] ?: '-') ?></small>
                            </td>
                            <td class="text-center fw-bold"><?= (int)$it['quantity'] ?></td>
                            <td class="text-end text-muted"><?= formatCurrency($it['unit_price']) ?></td>
                            <td class="text-end fw-bold text-dark"><?= formatCurrency($it['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Payment History Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="fa-solid fa-receipt text-success me-2"></i> Payments & Official Receipts History
        </span>
        <?php if ($order['balance'] > 0): ?>
            <a href="<?= BASE_URL ?>/modules/payments/create.php?order_id=<?= $order['id'] ?>" class="btn btn-success btn-sm py-0">
                <i class="fa-solid fa-plus me-1"></i> Add Payment
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($payments)): ?>
            <div class="p-4 text-center text-muted">No payments recorded for this order yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>OR #</th>
                            <th>Date</th>
                            <th>Payment Type</th>
                            <th>Method</th>
                            <th>Reference #</th>
                            <th class="text-end">Amount</th>
                            <th>Received By</th>
                            <th class="text-center">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><strong class="font-monospace text-primary"><?= e($p['payment_number']) ?></strong></td>
                                <td><?= formatDate($p['payment_date']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($p['payment_type']) ?></span></td>
                                <td><?= e($p['payment_method']) ?></td>
                                <td><small class="text-muted"><?= e($p['reference_number'] ?: '-') ?></small></td>
                                <td class="text-end fw-bold text-success"><?= formatCurrency($p['amount']) ?></td>
                                <td><small class="text-muted"><?= e($p['receiver_name']) ?></small></td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/modules/payments/receipt.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline-dark btn-sm py-0" title="Print Official Receipt">
                                        <i class="fa-solid fa-print"></i> OR
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
