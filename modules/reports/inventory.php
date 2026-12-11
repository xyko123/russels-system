<?php
/**
 * Inventory Valuation & Low Stock Report
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Inventory Report";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$categoryFilter = (int)($_GET['category_id'] ?? 0);
$lowOnly = !empty($_GET['low_only']);
$export = ($_GET['export'] ?? '') === 'csv';

$categories = $pdo->query("SELECT * FROM material_categories ORDER BY id ASC")->fetchAll();

$sql = "
    SELECT m.*, c.category_name, s.supplier_name,
           (m.quantity_on_hand * m.unit_cost) as total_cost_value,
           (m.quantity_on_hand * m.unit_price) as total_retail_value
    FROM materials m
    JOIN material_categories c ON m.category_id = c.id
    LEFT JOIN suppliers s ON m.supplier_id = s.id
";

$where = [];
$params = [];

if ($categoryFilter > 0) {
    $where[] = "m.category_id = ?";
    $params[] = $categoryFilter;
}

if ($lowOnly) {
    $where[] = "m.quantity_on_hand <= m.reorder_level";
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY c.id ASC, m.material_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Handle CSV Export
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Russel_Inventory_Report_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Material Code', 'Material Name', 'Category', 'Unit', 'Unit Cost', 'Selling Rate', 'Qty On Hand', 'Reorder Level', 'Total Cost Valuation', 'Total Retail Valuation', 'Supplier', 'Stock Status']);

    foreach ($rows as $r) {
        $status = ($r['quantity_on_hand'] <= $r['reorder_level']) ? 'LOW STOCK' : 'In Stock';
        fputcsv($output, [
            $r['material_code'],
            $r['material_name'],
            $r['category_name'],
            $r['unit'],
            number_format((float)$r['unit_cost'], 2, '.', ''),
            number_format((float)$r['unit_price'], 2, '.', ''),
            number_format((float)$r['quantity_on_hand'], 2, '.', ''),
            number_format((float)$r['reorder_level'], 2, '.', ''),
            number_format((float)$r['total_cost_value'], 2, '.', ''),
            number_format((float)$r['total_retail_value'], 2, '.', ''),
            $r['supplier_name'] ?: 'N/A',
            $status
        ]);
    }
    fclose($output);
    exit;
}

$totalCostVal = array_sum(array_column($rows, 'total_cost_value'));
$totalRetailVal = array_sum(array_column($rows, 'total_retail_value'));
$lowCount = 0;
foreach ($rows as $r) {
    if ($r['quantity_on_hand'] <= $r['reorder_level']) $lowCount++;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/reports/index.php">Reports</a></li>
                <li class="breadcrumb-item active">Inventory Valuation & Low Stock</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-boxes-stacked text-danger me-2"></i> Inventory Valuation & Low Stock Report
        </h4>
        <small class="text-muted">Current warehouse stock valuation as of <strong><?= date('F d, Y') ?></strong></small>
    </div>
    
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
        <a href="<?= BASE_URL ?>/modules/reports/inventory.php?category_id=<?= $categoryFilter ?>&low_only=<?= $lowOnly ? '1' : '' ?>&export=csv" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Export to CSV
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/reports/inventory.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted">Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">-- All Categories --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($categoryFilter === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="low_only" value="1" id="low_only" <?= $lowOnly ? 'checked' : '' ?>>
                    <label class="form-check-label fw-bold text-danger small" for="low_only">
                        Show Low-Stock Materials Only (At or below reorder level)
                    </label>
                </div>
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filter</button>
                <a href="<?= BASE_URL ?>/modules/reports/inventory.php" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-info">
            <div class="text-muted small fw-semibold text-uppercase">Total Cost Valuation</div>
            <h3 class="fw-bold my-1 text-info"><?= formatCurrency($totalCostVal) ?></h3>
            <small class="text-muted">Total acquisition cost of stock</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold text-uppercase">Projected Selling Value</div>
            <h3 class="fw-bold my-1 text-primary"><?= formatCurrency($totalRetailVal) ?></h3>
            <small class="text-muted">Total quotation value</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 <?= $lowCount > 0 ? 'border-danger' : 'border-success' ?>">
            <div class="text-muted small fw-semibold text-uppercase">Critical Low Stock Items</div>
            <h3 class="fw-bold my-1 <?= $lowCount > 0 ? 'text-danger' : 'text-success' ?>"><?= $lowCount ?></h3>
            <small class="text-muted">Items requiring immediate purchase</small>
        </div>
    </div>
</div>

<!-- Inventory Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold text-dark">
        <i class="fa-solid fa-list-check me-2 text-primary"></i> Inventory Valuation Breakdown
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Code</th>
                        <th>Material Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Unit Rate</th>
                        <th class="text-end">Qty On Hand</th>
                        <th class="text-end">Reorder Lvl</th>
                        <th class="text-end">Cost Valuation</th>
                        <th>Stock Alert</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="10" class="text-center p-4 text-muted">No materials match criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php $isLow = $r['quantity_on_hand'] <= $r['reorder_level']; ?>
                            <tr class="<?= $isLow ? 'table-warning bg-opacity-25' : '' ?>">
                                <td><strong class="font-monospace text-primary"><?= e($r['material_code']) ?></strong></td>
                                <td>
                                    <strong><?= e($r['material_name']) ?></strong>
                                    <?php if (!empty($r['supplier_name'])): ?>
                                        <div class="small text-muted">Supplier: <?= e($r['supplier_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($r['category_name']) ?></span></td>
                                <td><?= e($r['unit']) ?></td>
                                <td class="text-end text-muted"><?= formatCurrency($r['unit_cost']) ?></td>
                                <td class="text-end"><?= formatCurrency($r['unit_price']) ?></td>
                                <td class="text-end fw-bold <?= $isLow ? 'text-danger' : 'text-success' ?>">
                                    <?= number_format((float)$r['quantity_on_hand'], 2) ?>
                                </td>
                                <td class="text-end text-muted"><?= number_format((float)$r['reorder_level'], 2) ?></td>
                                <td class="text-end fw-bold text-dark"><?= formatCurrency($r['total_cost_value']) ?></td>
                                <td>
                                    <?php if ($isLow): ?>
                                        <span class="badge bg-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> LOW STOCK</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Optimal</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="8" class="text-end fw-bold">TOTAL WAREHOUSE VALUATION (AT COST):</td>
                        <td class="text-end fw-bold fs-5 text-dark"><?= formatCurrency($totalCostVal) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
