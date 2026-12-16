<?php
/**
 * Sales & Revenue Report (Filterable, Printable, Exportable to CSV)
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Sales Report";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01')); // Default to 1st of current month
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));
$method = sanitize($_GET['method'] ?? '');
$export = ($_GET['export'] ?? '') === 'csv';

$sql = "
    SELECT p.*, o.order_number, o.total_amount as order_total,
           c.name as customer_name, c.customer_type,
           u.fullname as receiver_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON p.received_by = u.id
    WHERE p.payment_date BETWEEN ? AND ?
";

$params = [$startDate, $endDate];

if (!empty($method)) {
    $sql .= " AND p.payment_method = ?";
    $params[] = $method;
}

$sql .= " ORDER BY p.payment_date ASC, p.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Handle CSV Export
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Russel_Sales_Report_' . $startDate . '_to_' . $endDate . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['OR Number', 'Payment Date', 'Order Number', 'Customer Name', 'Customer Type', 'Payment Method', 'Reference Number', 'Payment Type', 'Amount Paid', 'Collected By']);

    foreach ($rows as $r) {
        fputcsv($output, [
            $r['payment_number'],
            $r['payment_date'],
            $r['order_number'],
            $r['customer_name'],
            $r['customer_type'],
            $r['payment_method'],
            $r['reference_number'] ?: 'N/A',
            $r['payment_type'],
            number_format((float)$r['amount'], 2, '.', ''),
            $r['receiver_name']
        ]);
    }
    fclose($output);
    exit;
}

$totalSales = array_sum(array_column($rows, 'amount'));
$totalTransactions = count($rows);
$averageTicket = $totalTransactions > 0 ? ($totalSales / $totalTransactions) : 0;

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/reports/index.php">Reports</a></li>
                <li class="breadcrumb-item active">Sales & Revenue</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-cash-register text-success me-2"></i> Sales & Collections Report
        </h4>
        <small class="text-muted">Period: <strong><?= formatDate($startDate) ?></strong> to <strong><?= formatDate($endDate) ?></strong></small>
    </div>
    
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
        <a href="<?= BASE_URL ?>/modules/reports/sales.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&method=<?= urlencode($method) ?>&export=csv" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Export to CSV
        </a>
    </div>
</div>

<!-- Filter Card -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/reports/sales.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">From Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">To Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Payment Channel</label>
                <select name="method" class="form-select form-select-sm">
                    <option value="">-- All Payment Methods --</option>
                    <option value="Cash" <?= $method === 'Cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="GCash" <?= $method === 'GCash' ? 'selected' : '' ?>>GCash</option>
                    <option value="Bank Transfer" <?= $method === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer</option>
                    <option value="Check" <?= $method === 'Check' ? 'selected' : '' ?>>Check</option>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> Generate
                </button>
                <a href="<?= BASE_URL ?>/modules/reports/sales.php" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold text-uppercase">Total Sales Revenue</div>
            <h3 class="fw-bold my-1 text-success"><?= formatCurrency($totalSales) ?></h3>
            <small class="text-muted">Cleared cash & electronic payments</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold text-uppercase">Payment Receipts Issued</div>
            <h3 class="fw-bold my-1 text-primary"><?= $totalTransactions ?></h3>
            <small class="text-muted">Official receipts recorded</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-info">
            <div class="text-muted small fw-semibold text-uppercase">Average Payment Size</div>
            <h3 class="fw-bold my-1 text-info"><?= formatCurrency($averageTicket) ?></h3>
            <small class="text-muted">Average per official receipt</small>
        </div>
    </div>
</div>

<!-- Report Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="fa-solid fa-list-check me-2 text-primary"></i> Itemized Sales Collections
        </span>
        <span class="badge bg-light text-dark border"><?= $totalTransactions ?> Records</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>OR #</th>
                        <th>Date</th>
                        <th>Order #</th>
                        <th>Customer Name</th>
                        <th>Classification</th>
                        <th>Channel</th>
                        <th>Reference #</th>
                        <th>Type</th>
                        <th class="text-end" style="width: 140px;">Amount Paid</th>
                        <th>Received By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted p-4">No payment collections found for the specified period.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><strong class="font-monospace text-primary"><?= e($r['payment_number']) ?></strong></td>
                                <td><?= formatDate($r['payment_date']) ?></td>
                                <td><?= e($r['order_number']) ?></td>
                                <td><strong><?= e($r['customer_name']) ?></strong></td>
                                <td><span class="badge bg-light text-dark border"><?= e($r['customer_type']) ?></span></td>
                                <td>
                                    <span class="badge <?= $r['payment_method'] === 'GCash' ? 'bg-primary' : ($r['payment_method'] === 'Cash' ? 'bg-success' : 'bg-secondary') ?>">
                                        <?= e($r['payment_method']) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted font-monospace"><?= e($r['reference_number'] ?: '-') ?></small></td>
                                <td><small><?= e($r['payment_type']) ?></small></td>
                                <td class="text-end fw-bold text-success"><?= formatCurrency($r['amount']) ?></td>
                                <td><small class="text-muted"><?= e($r['receiver_name']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="8" class="text-end fw-bold fs-6">TOTAL REVENUE COLLECTED:</td>
                        <td class="text-end fw-bold fs-5 text-success"><?= formatCurrency($totalSales) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
