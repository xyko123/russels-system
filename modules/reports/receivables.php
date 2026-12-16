<?php
/**
 * Unpaid Balances / Receivables Aging Report
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Receivables Report";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$typeFilter = sanitize($_GET['type'] ?? '');
$export = ($_GET['export'] ?? '') === 'csv';

$sql = "
    SELECT o.*, c.name as customer_name, c.customer_type, c.company_name, c.contact_number, c.address as customer_address
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.balance > 0 AND o.order_status != 'Cancelled'
";

$params = [];

if (!empty($typeFilter)) {
    $sql .= " AND c.customer_type = ?";
    $params[] = $typeFilter;
}

$sql .= " ORDER BY o.balance DESC, o.order_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// CSV Export
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Russel_Receivables_Report_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Customer Name', 'Classification', 'Company', 'Contact Number', 'Order Number', 'Order Date', 'Total Contract', 'Amount Paid', 'Outstanding Balance', 'Payment Status']);

    foreach ($rows as $r) {
        fputcsv($output, [
            $r['customer_name'],
            $r['customer_type'],
            $r['company_name'] ?: 'N/A',
            $r['contact_number'],
            $r['order_number'],
            $r['order_date'],
            number_format((float)$r['total_amount'], 2, '.', ''),
            number_format((float)$r['amount_paid'], 2, '.', ''),
            number_format((float)$r['balance'], 2, '.', ''),
            $r['payment_status']
        ]);
    }
    fclose($output);
    exit;
}

$totalReceivables = array_sum(array_column($rows, 'balance'));
$totalContractValue = array_sum(array_column($rows, 'total_amount'));
$totalCollectedSoFar = array_sum(array_column($rows, 'amount_paid'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/reports/index.php">Reports</a></li>
                <li class="breadcrumb-item active">Receivables & Aging</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-hand-holding-dollar text-danger me-2"></i> Unpaid Balances / Receivables Report
        </h4>
        <small class="text-muted">Outstanding customer balances pending collection as of <strong><?= date('F d, Y') ?></strong></small>
    </div>
    
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
        <a href="<?= BASE_URL ?>/modules/reports/receivables.php?type=<?= urlencode($typeFilter) ?>&export=csv" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Export to CSV
        </a>
    </div>
</div>

<!-- Filter Tabs -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Client Type:</span>
            <a href="<?= BASE_URL ?>/modules/reports/receivables.php" class="btn btn-sm <?= empty($typeFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">All Unpaid</a>
            <a href="<?= BASE_URL ?>/modules/reports/receivables.php?type=Homeowner" class="btn btn-sm <?= $typeFilter === 'Homeowner' ? 'btn-primary' : 'btn-outline-primary' ?>">Homeowners</a>
            <a href="<?= BASE_URL ?>/modules/reports/receivables.php?type=Contractor" class="btn btn-sm <?= $typeFilter === 'Contractor' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">Contractors</a>
            <a href="<?= BASE_URL ?>/modules/reports/receivables.php?type=Business" class="btn btn-sm <?= $typeFilter === 'Business' ? 'btn-info text-dark' : 'btn-outline-info text-dark' ?>">Businesses</a>
        </div>
    </div>
</div>

<!-- Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold text-uppercase">Total Outstanding Receivables</div>
            <h3 class="fw-bold my-1 text-danger"><?= formatCurrency($totalReceivables) ?></h3>
            <small class="text-muted">Direct collectible cash assets</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-dark">
            <div class="text-muted small fw-semibold text-uppercase">Total Associated Contract Value</div>
            <h3 class="fw-bold my-1 text-dark"><?= formatCurrency($totalContractValue) ?></h3>
            <small class="text-muted"><?= count($rows) ?> active unpaid orders</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold text-uppercase">Down Payments Already Collected</div>
            <h3 class="fw-bold my-1 text-success"><?= formatCurrency($totalCollectedSoFar) ?></h3>
            <small class="text-muted">Already received on these orders</small>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold text-dark">
        <i class="fa-solid fa-list-check me-2 text-primary"></i> Receivables Aging & Customer Contacts
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Customer Name & Contact</th>
                        <th>Classification</th>
                        <th>Order #</th>
                        <th>Order Date</th>
                        <th class="text-end">Contract Price</th>
                        <th class="text-end">Paid So Far</th>
                        <th class="text-end" style="width: 160px;">Unpaid Balance</th>
                        <th>Status</th>
                        <th class="text-center no-print">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="9" class="text-center p-4 text-muted">Congratulations! No outstanding customer balances found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= e($r['customer_name']) ?></strong>
                                    <?php if (!empty($r['company_name'])): ?>
                                        <div class="small text-secondary fw-semibold"><?= e($r['company_name']) ?></div>
                                    <?php endif; ?>
                                    <div class="small text-muted font-monospace"><i class="fa-solid fa-phone me-1"></i> <?= e($r['contact_number']) ?></div>
                                    <div class="small text-muted text-truncate" style="max-width: 220px;" title="<?= e($r['customer_address']) ?>"><?= e($r['customer_address']) ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($r['customer_type']) ?></span></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $r['id'] ?>" class="font-monospace text-decoration-none fw-bold">
                                        <?= e($r['order_number']) ?>
                                    </a>
                                </td>
                                <td><?= formatDate($r['order_date']) ?></td>
                                <td class="text-end fw-semibold"><?= formatCurrency($r['total_amount']) ?></td>
                                <td class="text-end text-success"><?= formatCurrency($r['amount_paid']) ?></td>
                                <td class="text-end fw-bold text-danger fs-6"><?= formatCurrency($r['balance']) ?></td>
                                <td><?= renderStatusBadge($r['payment_status']) ?></td>
                                <td class="text-center no-print">
                                    <a href="<?= BASE_URL ?>/modules/payments/create.php?order_id=<?= $r['id'] ?>" class="btn btn-sm btn-success py-0" title="Collect Payment">
                                        <i class="fa-solid fa-cash-register me-1"></i> Collect
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="6" class="text-end fw-bold fs-6">TOTAL UNCOLLECTED RECEIVABLES:</td>
                        <td class="text-end fw-bold fs-5 text-danger"><?= formatCurrency($totalReceivables) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
