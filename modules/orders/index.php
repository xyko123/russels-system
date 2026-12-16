<?php
/**
 * Orders Management Directory
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Orders Management";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SECRETARY, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$statusFilter = sanitize($_GET['status'] ?? '');
$paymentFilter = sanitize($_GET['payment'] ?? '');

$sql = "
    SELECT o.*, c.name as customer_name, c.customer_type, c.contact_number,
           u.fullname as creator_name,
           j.id as job_id, j.job_number, j.status as job_status
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON o.created_by = u.id
    LEFT JOIN job_orders j ON o.id = j.order_id
";

$where = [];
$params = [];

if (!empty($statusFilter)) {
    $where[] = "o.order_status = ?";
    $params[] = $statusFilter;
}

if (!empty($paymentFilter)) {
    $where[] = "o.payment_status = ?";
    $params[] = $paymentFilter;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY o.order_date DESC, o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-cart-shopping text-primary me-2"></i> Orders & Job Production
        </h4>
        <small class="text-muted">Track confirmed customer fabrication orders, payments, and shop floor status</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/orders/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Direct Order
        </a>
        <a href="<?= BASE_URL ?>/modules/quotations/index.php" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa-solid fa-file-invoice-dollar me-1"></i> Convert from Quotations
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Order Status:</span>
            <a href="<?= BASE_URL ?>/modules/orders/index.php" class="btn btn-sm <?= empty($statusFilter) && empty($paymentFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">All Orders</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?status=Pending" class="btn btn-sm <?= $statusFilter === 'Pending' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">Pending</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?status=In+Progress" class="btn btn-sm <?= $statusFilter === 'In Progress' ? 'btn-primary' : 'btn-outline-primary' ?>">In Progress</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?status=Ready" class="btn btn-sm <?= $statusFilter === 'Ready' ? 'btn-info text-dark' : 'btn-outline-info text-dark' ?>">Ready</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?status=Completed" class="btn btn-sm <?= $statusFilter === 'Completed' ? 'btn-success' : 'btn-outline-success' ?>">Completed</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?status=Cancelled" class="btn btn-sm <?= $statusFilter === 'Cancelled' ? 'btn-danger' : 'btn-outline-danger' ?>">Cancelled</a>
            
            <span class="small fw-bold text-muted ms-3 me-2"><i class="fa-solid fa-coins me-1"></i> Payment:</span>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?payment=Unpaid" class="btn btn-sm <?= $paymentFilter === 'Unpaid' ? 'btn-danger' : 'btn-outline-danger' ?>">Unpaid</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?payment=Partial" class="btn btn-sm <?= $paymentFilter === 'Partial' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">Partial</a>
            <a href="<?= BASE_URL ?>/modules/orders/index.php?payment=Paid" class="btn btn-sm <?= $paymentFilter === 'Paid' ? 'btn-success' : 'btn-outline-success' ?>">Paid</a>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Target Date</th>
                        <th class="text-end">Total Amount</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance</th>
                        <th>Payment Status</th>
                        <th>Order Status</th>
                        <th>Job Order</th>
                        <th class="text-center no-print">Actions</th>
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
                            <td>
                                <div class="fw-semibold"><?= e($ord['customer_name']) ?></div>
                                <small class="text-muted"><?= e($ord['contact_number']) ?></small>
                            </td>
                            <td><?= formatDate($ord['order_date']) ?></td>
                            <td>
                                <?php if (!empty($ord['target_completion_date'])): ?>
                                    <span><?= formatDate($ord['target_completion_date']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold text-dark"><?= formatCurrency($ord['total_amount']) ?></td>
                            <td class="text-end text-success"><?= formatCurrency($ord['amount_paid']) ?></td>
                            <td class="text-end fw-bold <?= $ord['balance'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                <?= formatCurrency($ord['balance']) ?>
                            </td>
                            <td><?= renderStatusBadge($ord['payment_status']) ?></td>
                            <td><?= renderStatusBadge($ord['order_status']) ?></td>
                            <td>
                                <?php if (!empty($ord['job_id'])): ?>
                                    <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $ord['job_id'] ?>" class="badge bg-light text-primary border text-decoration-none" title="View Job Traveler">
                                        <i class="fa-solid fa-hammer me-1"></i> <?= e($ord['job_number']) ?>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/modules/jobs/create.php?order_id=<?= $ord['id'] ?>" class="badge bg-warning text-dark text-decoration-none" title="Create Job Order">
                                        + Dispatch Job
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $ord['id'] ?>" class="btn btn-outline-secondary" title="View Order Command Center">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/orders/materials_check.php?id=<?= $ord['id'] ?>" class="btn btn-outline-info text-dark" title="Check Materials Availability">
                                        <i class="fa-solid fa-boxes-stacked"></i>
                                    </a>
                                    <?php if ($ord['balance'] > 0): ?>
                                        <a href="<?= BASE_URL ?>/modules/payments/create.php?order_id=<?= $ord['id'] ?>" class="btn btn-outline-success" title="Record Payment">
                                            <i class="fa-solid fa-cash-register"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
