<?php
/**
 * Payment Collections Directory
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Payment Collections";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$methodFilter = sanitize($_GET['method'] ?? '');
$startDate = sanitize($_GET['start_date'] ?? '');
$endDate = sanitize($_GET['end_date'] ?? '');

$sql = "
    SELECT p.*, o.order_number, o.total_amount, o.balance as order_balance,
           c.name as customer_name, c.contact_number,
           COALESCE(u.fullname, 'System') as receiver_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u ON p.received_by = u.id
";

$where = ["(p.status IS NULL OR p.status = 'paid')"];
$params = [];

if (!empty($methodFilter)) {
    $where[] = "p.payment_method = ?";
    $params[] = $methodFilter;
}

if (!empty($startDate)) {
    $where[] = "p.payment_date >= ?";
    $params[] = $startDate;
}

if (!empty($endDate)) {
    $where[] = "p.payment_date <= ?";
    $params[] = $endDate;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY p.payment_date DESC, p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Summary stats
$totalCollected = array_sum(array_column($payments, 'amount'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-cash-register text-success me-2"></i> Payment Collections & Receipts
        </h4>
        <small class="text-muted">Track down payments, partial installments, and official receipt issuances</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/payments/split_billing.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-qrcode me-1"></i> PayMongo / Split-Billing POS
        </a>
        <a href="<?= BASE_URL ?>/modules/orders/index.php?payment=Unpaid" class="btn btn-outline-danger btn-sm shadow-sm">
            <i class="fa-solid fa-hand-holding-dollar me-1"></i> View Unpaid Orders
        </a>
    </div>
</div>

<!-- Total Collected Banner & Filters -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card bg-success bg-opacity-10 border-success border-opacity-25 shadow-sm p-3">
            <div class="text-muted small fw-semibold text-uppercase">Total Payments Displayed</div>
            <h3 class="fw-bold text-success my-1"><?= formatCurrency($totalCollected) ?></h3>
            <small class="text-muted"><?= count($payments) ?> receipts found</small>
        </div>
    </div>

    <div class="col-12 col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <form action="<?= BASE_URL ?>/modules/payments/index.php" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">Payment Method</label>
                        <select name="method" class="form-select form-select-sm">
                            <option value="">-- All Methods --</option>
                            <option value="Cash" <?= $methodFilter === 'Cash' ? 'selected' : '' ?>>Cash</option>
                            <option value="GCash" <?= $methodFilter === 'GCash' ? 'selected' : '' ?>>GCash</option>
                            <option value="Bank Transfer" <?= $methodFilter === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer</option>
                            <option value="Check" <?= $methodFilter === 'Check' ? 'selected' : '' ?>>Check</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">From Date</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">To Date</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>">
                    </div>

                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="fa-solid fa-filter me-1"></i> Filter
                        </button>
                        <a href="<?= BASE_URL ?>/modules/payments/index.php" class="btn btn-light border btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>OR #</th>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Payment Date</th>
                        <th>Payment Type</th>
                        <th>Method</th>
                        <th>Reference #</th>
                        <th class="text-end">Amount Paid</th>
                        <th>Received By</th>
                        <th class="text-center no-print">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td>
                                <strong class="font-monospace text-primary"><?= e($p['payment_number']) ?></strong>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $p['order_id'] ?>" class="text-decoration-none fw-semibold">
                                    <?= e($p['order_number']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($p['customer_name']) ?></div>
                                <small class="text-muted"><?= e($p['contact_number']) ?></small>
                            </td>
                            <td><?= formatDate($p['payment_date']) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($p['payment_type']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $p['payment_method'] === 'GCash' ? 'bg-primary' : ($p['payment_method'] === 'Cash' ? 'bg-success' : 'bg-secondary') ?>">
                                    <?= e($p['payment_method']) ?>
                                </span>
                            </td>
                            <td><small class="text-muted font-monospace"><?= e($p['reference_number'] ?: '-') ?></small></td>
                            <td class="text-end fw-bold text-success fs-6">
                                <?= formatCurrency($p['amount']) ?>
                            </td>
                            <td><small class="text-muted"><?= e($p['receiver_name']) ?></small></td>
                            <td class="text-center no-print">
                                <a href="<?= BASE_URL ?>/modules/payments/receipt.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline-dark btn-sm py-0" title="Print Official Receipt">
                                    <i class="fa-solid fa-print me-1"></i> Print OR
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
