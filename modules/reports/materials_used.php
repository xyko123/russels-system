<?php
/**
 * Materials Consumed per Job Order Report
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Materials Used Report";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES, ROLE_FABRICATOR]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$startDate = sanitize($_GET['start_date'] ?? date('Y-01-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));
$categoryFilter = (int)($_GET['category_id'] ?? 0);
$export = ($_GET['export'] ?? '') === 'csv';

$categories = $pdo->query("SELECT * FROM material_categories ORDER BY id ASC")->fetchAll();

$sql = "
    SELECT jmu.*, m.material_code, m.material_name, m.unit, m.unit_cost, c.category_name,
           j.job_number, j.status as job_status,
           o.order_number, cust.name as customer_name,
           u.fullname as recorder_name,
           (jmu.quantity_used * m.unit_cost) as total_material_cost
    FROM job_materials_used jmu
    JOIN materials m ON jmu.material_id = m.id
    JOIN material_categories c ON m.category_id = c.id
    JOIN job_orders j ON jmu.job_order_id = j.id
    JOIN orders o ON j.order_id = o.id
    JOIN customers cust ON o.customer_id = cust.id
    JOIN users u ON jmu.recorded_by = u.id
    WHERE DATE(jmu.date_recorded) BETWEEN ? AND ?
";

$params = [$startDate, $endDate];

if ($categoryFilter > 0) {
    $sql .= " AND m.category_id = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY jmu.date_recorded DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// CSV Export
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Russel_Materials_Used_Report_' . $startDate . '_to_' . $endDate . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Job Number', 'Order Number', 'Customer', 'Material Code', 'Material Name', 'Category', 'Quantity Used', 'Unit', 'Unit Cost', 'Total Cost', 'Date Recorded', 'Recorded By', 'Inventory Deducted']);

    foreach ($rows as $r) {
        fputcsv($output, [
            $r['job_number'],
            $r['order_number'],
            $r['customer_name'],
            $r['material_code'],
            $r['material_name'],
            $r['category_name'],
            number_format((float)$r['quantity_used'], 2, '.', ''),
            $r['unit'],
            number_format((float)$r['unit_cost'], 2, '.', ''),
            number_format((float)$r['total_material_cost'], 2, '.', ''),
            $r['date_recorded'],
            $r['recorder_name'],
            $r['is_deducted'] ? 'Yes' : 'No'
        ]);
    }
    fclose($output);
    exit;
}

$totalMaterialCost = array_sum(array_column($rows, 'total_material_cost'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/reports/index.php">Reports</a></li>
                <li class="breadcrumb-item active">Materials Used Per Job</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-hammer text-warning me-2"></i> Materials Consumed Per Job Report
        </h4>
        <small class="text-muted">Audit actual consumption of glass, aluminum, lumber and steel from <strong><?= formatDate($startDate) ?></strong> to <strong><?= formatDate($endDate) ?></strong></small>
    </div>
    
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
        <a href="<?= BASE_URL ?>/modules/reports/materials_used.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&category_id=<?= $categoryFilter ?>&export=csv" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Export to CSV
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/reports/materials_used.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">From Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">To Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Material Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">-- All Categories --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($categoryFilter === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                <a href="<?= BASE_URL ?>/modules/reports/materials_used.php" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold text-uppercase">Total Logged Material Items</div>
            <h3 class="fw-bold my-1 text-warning"><?= count($rows) ?></h3>
            <small class="text-muted">Workshop consumption records</small>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-info">
            <div class="text-muted small fw-semibold text-uppercase">Total Material Cost Consumed</div>
            <h3 class="fw-bold my-1 text-info"><?= formatCurrency($totalMaterialCost) ?></h3>
            <small class="text-muted">Direct raw materials expense</small>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold text-dark">
        <i class="fa-solid fa-list-check me-2 text-primary"></i> Consumption Log
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Job #</th>
                        <th>Order # & Customer</th>
                        <th>Material Item</th>
                        <th>Category</th>
                        <th class="text-end">Qty Used</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Cost Total</th>
                        <th>Date Logged</th>
                        <th>Fabricator</th>
                        <th>Deducted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="10" class="text-center p-4 text-muted">No material usage records found for this period.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $r['job_order_id'] ?>" class="fw-bold font-monospace text-decoration-none">
                                        <?= e($r['job_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div><strong><?= e($r['order_number']) ?></strong></div>
                                    <small class="text-muted"><?= e($r['customer_name']) ?></small>
                                </td>
                                <td>
                                    <strong><?= e($r['material_name']) ?></strong>
                                    <div><small class="text-muted font-monospace"><?= e($r['material_code']) ?></small></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($r['category_name']) ?></span></td>
                                <td class="text-end fw-bold text-dark">
                                    <?= number_format((float)$r['quantity_used'], 2) ?> <?= e($r['unit']) ?>
                                </td>
                                <td class="text-end text-muted"><?= formatCurrency($r['unit_cost']) ?></td>
                                <td class="text-end fw-bold text-primary"><?= formatCurrency($r['total_material_cost']) ?></td>
                                <td><?= formatDateTime($r['date_recorded']) ?></td>
                                <td><small class="text-muted"><?= e($r['recorder_name']) ?></small></td>
                                <td>
                                    <?php if ($r['is_deducted'] == 1): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="6" class="text-end fw-bold">TOTAL RAW MATERIALS COST:</td>
                        <td class="text-end fw-bold fs-5 text-primary"><?= formatCurrency($totalMaterialCost) ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
