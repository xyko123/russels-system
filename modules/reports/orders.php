<?php
/**
 * Orders Report by Status (Filterable, Printable, Exportable to CSV)
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Orders Report";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$startDate = sanitize($_GET['start_date'] ?? date('Y-01-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));
$status = sanitize($_GET['status'] ?? '');
$payment = sanitize($_GET['payment'] ?? '');
$export = ($_GET['export'] ?? '') === 'csv';

$sql = "
    SELECT o.*, c.name as customer_name, c.customer_type, c.contact_number,
           u.fullname as creator_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON o.created_by = u.id
    WHERE o.order_date BETWEEN ? AND ?
";

$params = [$startDate, $endDate];

if (!empty($status)) {
    $sql .= " AND o.order_status = ?";
    $params[] = $status;
}

if (!empty($payment)) {
    $sql .= " AND o.payment_status = ?";
    $params[] = $payment;
}

$sql .= " ORDER BY o.order_date DESC, o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Handle CSV Export
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Russel_Orders_Report_' . $startDate . '_to_' . $endDate . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order Number', 'Order Date', 'Customer Name', 'Customer Type', 'Target Date', 'Total Amount', 'Amount Paid', 'Balance', 'Order Status', 'Payment Status', 'Created By']);

    foreach ($rows as $r) {
        fputcsv($output, [
            $r['order_number'],
            $r['order_date'],
            $r['customer_name'],
            $r['customer_type'],
            $r['target_completion_date'] ?: 'N/A',
            number_format((float)$r['total_amount'], 2, '.', ''),
            number_format((float)$r['amount_paid'], 2, '.', ''),
            number_format((float)$r['balance'], 2, '.', ''),
            $r['order_status'],
            $r['payment_status'],
            $r['creator_name']
        ]);
    }
    fclose($output);
    exit;
}

$totalContract = array_sum(array_column($rows, 'total_amount'));
$totalCollected = array_sum(array_column($rows, 'amount_paid'));
$totalBalance = array_sum(array_column($rows, 'balance'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/reports/index.php">Reports</a></li>
                <li class="breadcrumb-item active">Orders Status Report</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-cart-shopping text-primary me-2"></i> Fabrication Orders Report
        </h4>
        <small class="text-muted">Period: <strong><?= formatDate($startDate) ?></strong> to <strong><?= formatDate($endDate) ?></strong></small>
    </div>
    
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
        <a href="<?= BASE_URL ?>/modules/reports/orders.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&status=<?= urlencode($status) ?>&payment=<?= urlencode($payment) ?>&export=csv" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Export to CSV
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/reports/orders.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">From Order Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">To Order Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>" required>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Order Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- All Statuses --</option>
                    <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In Progress" <?= $status === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Ready" <?= $status === 'Ready' ? 'selected' : '' ?>>Ready</option>
                    <option value="Completed" <?= $status === 'Completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="Cancelled" <?= $status === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Payment Status</label>
                <select name="payment" class="form-select form-select-sm">
                    <option value="">-- All Payment --</option>
                    <option value="Unpaid" <?= $payment === 'Unpaid' ? 'selected' : '' ?>>Unpaid</option>
                    <option value="Partial" <?= $payment === 'Partial' ? 'selected' : '' ?>>Partial</option>
                    <option value="Paid" <?= $payment === 'Paid' ? 'selected' : '' ?>>Paid</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                <a href="<?= BASE_URL ?>/modules/reports/orders.php" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-3">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold text-uppercase">Total Orders Count</div>
            <h3 class="fw-bold my-1 text-primary"><?= count($rows) ?></h3>
            <small class="text-muted">In selected date range</small>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-dark">
            <div class="text-muted small fw-semibold text-uppercase">Total Contract Value</div>
            <h3 class="fw-bold my-1 text-dark"><?= formatCurrency($totalContract) ?></h3>
            <small class="text-muted">Total sales contracted</small>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold text-uppercase">Total Payments Collected</div>
            <h3 class="fw-bold my-1 text-success"><?= formatCurrency($totalCollected) ?></h3>
            <small class="text-muted">Received from clients</small>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold text-uppercase">Remaining Receivables</div>
            <h3 class="fw-bold my-1 text-danger"><?= formatCurrency($totalBalance) ?></h3>
            <small class="text-muted">Outstanding balances</small>
        </div>
    </div>
</div>

<!-- Orders Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold text-dark">
        <i class="fa-solid fa-list-check me-2 text-primary"></i> Orders Breakdown
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Customer Name</th>
                        <th>Target Date</th>
                        <th class="text-end">Contract Amount</th>
                        <th class="text-end">Amount Paid</th>
                        <th class="text-end">Balance</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>Sales Staff</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="10" class="text-center p-4 text-muted">No orders match the selected filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><strong class="font-monospace text-primary"><?= e($r['order_number']) ?></strong></td>
                                <td><?= formatDate($r['order_date']) ?></td>
                                <td>
                                    <strong><?= e($r['customer_name']) ?></strong>
                                    <div class="small text-muted"><?= e($r['customer_type']) ?></div>
                                </td>
                                <td><?= formatDate($r['target_completion_date']) ?></td>
                                <td class="text-end fw-semibold"><?= formatCurrency($r['total_amount']) ?></td>
                                <td class="text-end text-success"><?= formatCurrency($r['amount_paid']) ?></td>
                                <td class="text-end fw-bold <?= $r['balance'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                    <?= formatCurrency($r['balance']) ?>
                                </td>
                                <td><?= renderStatusBadge($r['payment_status']) ?></td>
                                <td><?= renderStatusBadge($r['order_status']) ?></td>
                                <td><small class="text-muted"><?= e($r['creator_name']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="4" class="text-end fw-bold">TOTALS:</td>
                        <td class="text-end fw-bold text-dark"><?= formatCurrency($totalContract) ?></td>
                        <td class="text-end fw-bold text-success"><?= formatCurrency($totalCollected) ?></td>
                        <td class="text-end fw-bold text-danger"><?= formatCurrency($totalBalance) ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
