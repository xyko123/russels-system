<?php
/**
 * Customer Profile & Transaction History
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Customer Profile";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$customerId = (int)($_GET['id'] ?? 0);

// Fetch Customer
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

if (!$customer) {
    setFlash('danger', 'Customer record not found.');
    header("Location: " . BASE_URL . "/modules/customers/index.php");
    exit;
}

// Fetch Customer Inquiries
$stmtInq = $pdo->prepare("
    SELECT i.*, u.fullname as staff_name 
    FROM inquiries i
    JOIN users u ON i.handled_by = u.id
    WHERE i.customer_id = ?
    ORDER BY i.inquiry_date DESC
");
$stmtInq->execute([$customerId]);
$inquiries = $stmtInq->fetchAll();

// Fetch Customer Quotations
$stmtQuotes = $pdo->prepare("
    SELECT q.*, u.fullname as creator_name
    FROM quotations q
    JOIN users u ON q.created_by = u.id
    WHERE q.customer_id = ?
    ORDER BY q.date_issued DESC
");
$stmtQuotes->execute([$customerId]);
$quotations = $stmtQuotes->fetchAll();

// Fetch Customer Orders
$stmtOrders = $pdo->prepare("
    SELECT o.*, u.fullname as creator_name
    FROM orders o
    JOIN users u ON o.created_by = u.id
    WHERE o.customer_id = ?
    ORDER BY o.order_date DESC
");
$stmtOrders->execute([$customerId]);
$orders = $stmtOrders->fetchAll();

// Calculate Totals
$totalSpent = 0;
$totalBalance = 0;
foreach ($orders as $ord) {
    if ($ord['order_status'] !== 'Cancelled') {
        $totalSpent += (float)$ord['total_amount'];
        $totalBalance += (float)$ord['balance'];
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/customers/index.php">Customers</a></li>
                <li class="breadcrumb-item active"><?= e($customer['name']) ?></li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
            <span><?= e($customer['name']) ?></span>
            <span class="badge bg-primary fs-6"><?= e($customer['customer_type']) ?></span>
        </h4>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/inquiries/create.php?customer_id=<?= $customer['id'] ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-comment-dots me-1"></i> Log Inquiry
        </a>
        <a href="<?= BASE_URL ?>/modules/quotations/create.php?customer_id=<?= $customer['id'] ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-file-invoice-dollar me-1"></i> New Quotation
        </a>
        <a href="<?= BASE_URL ?>/modules/customers/edit.php?id=<?= $customer['id'] ?>" class="btn btn-light border btn-sm">
            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Info
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Profile & Contact Card -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-id-card text-primary me-2"></i> Client Information
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush mb-3">
                    <li class="list-group-item px-0 py-2">
                        <small class="text-muted d-block">Company / Organization</small>
                        <span class="fw-semibold"><?= e($customer['company_name'] ?: 'N/A') ?></span>
                    </li>
                    <li class="list-group-item px-0 py-2">
                        <small class="text-muted d-block">Phone / Mobile</small>
                        <span class="fw-semibold font-monospace"><?= e($customer['contact_number']) ?></span>
                    </li>
                    <li class="list-group-item px-0 py-2">
                        <small class="text-muted d-block">Email Address</small>
                        <span><?= e($customer['email'] ?: 'No email on record') ?></span>
                    </li>
                    <li class="list-group-item px-0 py-2">
                        <small class="text-muted d-block">Installation & Site Address</small>
                        <span><?= nl2br(e($customer['address'])) ?></span>
                    </li>
                    <li class="list-group-item px-0 py-2">
                        <small class="text-muted d-block">Customer Since</small>
                        <span><?= formatDate($customer['created_at']) ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Financial & Order Summary Stats -->
    <div class="col-12 col-lg-8">
        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="card border-0 bg-primary bg-opacity-10 shadow-sm text-center p-3">
                    <div class="text-muted small fw-semibold text-uppercase">Total Orders</div>
                    <h3 class="fw-bold text-primary my-1"><?= count($orders) ?></h3>
                    <small class="text-muted"><?= count($quotations) ?> quotations issued</small>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card border-0 bg-success bg-opacity-10 shadow-sm text-center p-3">
                    <div class="text-muted small fw-semibold text-uppercase">Total Value Ordered</div>
                    <h3 class="fw-bold text-success my-1"><?= formatCurrency($totalSpent) ?></h3>
                    <small class="text-muted">Lifetime transactions</small>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card border-0 bg-danger bg-opacity-10 shadow-sm text-center p-3">
                    <div class="text-muted small fw-semibold text-uppercase">Current Balance</div>
                    <h3 class="fw-bold text-danger my-1"><?= formatCurrency($totalBalance) ?></h3>
                    <small class="text-muted"><?= $totalBalance > 0 ? 'Pending collection' : 'Fully settled' ?></small>
                </div>
            </div>
        </div>

        <!-- Orders Table Card -->
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-cart-shopping text-primary me-2"></i> Orders History
                </span>
                <span class="badge bg-light text-dark border"><?= count($orders) ?> records</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($orders)): ?>
                    <div class="p-4 text-center text-muted">No orders placed by this customer yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Paid</th>
                                    <th class="text-end">Balance</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $ord): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $ord['id'] ?>" class="fw-bold text-decoration-none">
                                                <?= e($ord['order_number']) ?>
                                            </a>
                                        </td>
                                        <td><?= formatDate($ord['order_date']) ?></td>
                                        <td class="text-end fw-semibold"><?= formatCurrency($ord['total_amount']) ?></td>
                                        <td class="text-end text-success"><?= formatCurrency($ord['amount_paid']) ?></td>
                                        <td class="text-end text-danger fw-bold"><?= formatCurrency($ord['balance']) ?></td>
                                        <td><?= renderStatusBadge($ord['order_status']) ?></td>
                                        <td><?= renderStatusBadge($ord['payment_status']) ?></td>
                                        <td class="text-center">
                                            <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $ord['id'] ?>" class="btn btn-outline-secondary btn-sm py-0">
                                                View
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
    </div>
</div>

<!-- Tabs: Quotations & Inquiries -->
<div class="row g-4">
    <!-- Quotations History -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i> Quotations History
                </span>
                <span class="badge bg-light text-dark border"><?= count($quotations) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($quotations)): ?>
                    <div class="p-4 text-center text-muted">No quotations generated yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Quote #</th>
                                    <th>Date</th>
                                    <th class="text-end">Amount</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($quotations as $q): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $q['id'] ?>" class="fw-bold text-decoration-none">
                                                <?= e($q['quotation_number']) ?>
                                            </a>
                                        </td>
                                        <td><?= formatDate($q['date_issued']) ?></td>
                                        <td class="text-end fw-semibold"><?= formatCurrency($q['total_amount']) ?></td>
                                        <td><?= renderStatusBadge($q['status']) ?></td>
                                        <td class="text-center">
                                            <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $q['id'] ?>" class="btn btn-outline-secondary btn-sm py-0">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Customer Inquiries -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-comments text-primary me-2"></i> Logged Inquiries
                </span>
                <span class="badge bg-light text-dark border"><?= count($inquiries) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($inquiries)): ?>
                    <div class="p-4 text-center text-muted">No inquiries recorded for this customer.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Inquiry #</th>
                                    <th>Product Request</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inquiries as $inq): ?>
                                    <tr>
                                        <td><strong><?= e($inq['inquiry_number']) ?></strong></td>
                                        <td>
                                            <div class="fw-semibold"><?= e($inq['product_type']) ?></div>
                                            <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;">
                                                <?= e($inq['design_notes']) ?>
                                            </small>
                                        </td>
                                        <td><?= formatDate($inq['inquiry_date']) ?></td>
                                        <td><?= renderStatusBadge($inq['status']) ?></td>
                                        <td class="text-center">
                                            <a href="<?= BASE_URL ?>/modules/inquiries/edit.php?id=<?= $inq['id'] ?>" class="btn btn-outline-primary btn-sm py-0">Edit</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
