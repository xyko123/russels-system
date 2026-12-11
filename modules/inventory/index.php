<?php
/**
 * Materials & Inventory Management
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Inventory Management";
require_once __DIR__ . '/../../includes/auth_check.php';
// All roles can view inventory, but actions may be restricted
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$categoryFilter = (int)($_GET['category'] ?? 0);
$filterLow = ($_GET['filter'] ?? '') === 'low';

// Fetch Categories for Filter
$categories = $pdo->query("SELECT * FROM material_categories ORDER BY id ASC")->fetchAll();

$sql = "
    SELECT m.*, c.category_name, s.supplier_name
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

if ($filterLow) {
    $where[] = "m.quantity_on_hand <= m.reorder_level";
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY c.id ASC, m.material_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$materials = $stmt->fetchAll();

// Quick Summary Stats
$totalMaterialsCount = (int)$pdo->query("SELECT COUNT(*) FROM materials")->fetchColumn();
$lowStockCount = getLowStockCount();
$totalValuation = (float)$pdo->query("SELECT COALESCE(SUM(quantity_on_hand * unit_cost), 0) FROM materials")->fetchColumn();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-boxes-stacked text-primary me-2"></i> Materials Inventory
        </h4>
        <small class="text-muted">Monitor stock levels, reorder thresholds, and material costs</small>
    </div>
    
    <div class="d-flex gap-2">
        <?php if (hasRole([ROLE_OWNER, ROLE_SALES])): ?>
            <a href="<?= BASE_URL ?>/modules/inventory/stock_in.php" class="btn btn-success btn-sm shadow-sm">
                <i class="fa-solid fa-truck-ramp-box me-1"></i> Stock-In Delivery
            </a>
            <a href="<?= BASE_URL ?>/modules/inventory/create.php" class="btn btn-primary btn-sm shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Material
            </a>
        <?php endif; ?>
        <?php if (hasRole(ROLE_OWNER)): ?>
            <a href="<?= BASE_URL ?>/modules/inventory/adjust.php" class="btn btn-outline-warning text-dark btn-sm shadow-sm">
                <i class="fa-solid fa-sliders me-1"></i> Adjust Stock
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/inventory/movements.php" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa-solid fa-clock-rotate-left me-1"></i> Movements Log
        </a>
    </div>
</div>

<!-- Inventory Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold text-uppercase">Total Catalog Items</div>
            <h3 class="fw-bold my-1 text-primary"><?= $totalMaterialsCount ?></h3>
            <small class="text-muted">Across 5 material categories</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 <?= $lowStockCount > 0 ? 'border-danger' : 'border-success' ?>">
            <div class="text-muted small fw-semibold text-uppercase">Low Stock Materials</div>
            <h3 class="fw-bold my-1 <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>"><?= $lowStockCount ?></h3>
            <small class="text-muted"><?= $lowStockCount > 0 ? 'Below reorder threshold' : 'All materials sufficient' ?></small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-info">
            <div class="text-muted small fw-semibold text-uppercase">Inventory Valuation (Cost)</div>
            <h3 class="fw-bold my-1 text-info"><?= formatCurrency($totalValuation) ?></h3>
            <small class="text-muted">Total current asset worth</small>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Categories:</span>
            <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-sm <?= ($categoryFilter === 0 && !$filterLow) ? 'btn-dark' : 'btn-outline-secondary' ?>">
                All Materials
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= BASE_URL ?>/modules/inventory/index.php?category=<?= $cat['id'] ?>" class="btn btn-sm <?= ($categoryFilter === (int)$cat['id']) ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <?= e($cat['category_name']) ?>
                </a>
            <?php endforeach; ?>
            <a href="<?= BASE_URL ?>/modules/inventory/index.php?filter=low" class="btn btn-sm <?= $filterLow ? 'btn-danger' : 'btn-outline-danger' ?>">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> Low Stock Only (<?= $lowStockCount ?>)
            </a>
        </div>
    </div>
</div>

<!-- Materials Table -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Material Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th class="text-end">Cost</th>
                        <th class="text-end">Selling Rate</th>
                        <th class="text-end">Qty On Hand</th>
                        <th class="text-end">Reorder Level</th>
                        <th>Status</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $mat): ?>
                        <?php 
                        $isLow = (float)$mat['quantity_on_hand'] <= (float)$mat['reorder_level'];
                        ?>
                        <tr class="<?= $isLow ? 'table-warning bg-opacity-25' : '' ?>">
                            <td><strong class="font-monospace text-primary"><?= e($mat['material_code']) ?></strong></td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($mat['material_name']) ?></div>
                                <?php if (!empty($mat['supplier_name'])): ?>
                                    <small class="text-muted">Supplier: <?= e($mat['supplier_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($mat['category_name']) ?></span>
                            </td>
                            <td><span class="badge bg-secondary"><?= e($mat['unit']) ?></span></td>
                            <td class="text-end text-muted"><?= formatCurrency($mat['unit_cost']) ?></td>
                            <td class="text-end fw-semibold text-primary"><?= formatCurrency($mat['unit_price']) ?></td>
                            <td class="text-end fw-bold fs-6 <?= $isLow ? 'text-danger' : 'text-success' ?>">
                                <?= number_format((float)$mat['quantity_on_hand'], 2) ?>
                            </td>
                            <td class="text-end text-muted">
                                <?= number_format((float)$mat['reorder_level'], 2) ?>
                            </td>
                            <td>
                                <?php if ($isLow): ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> LOW STOCK</span>
                                <?php else: ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <?php if (hasRole([ROLE_OWNER, ROLE_SALES])): ?>
                                        <a href="<?= BASE_URL ?>/modules/inventory/edit.php?id=<?= $mat['id'] ?>" class="btn btn-outline-primary" title="Edit Specs / Price">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (hasRole(ROLE_OWNER)): ?>
                                        <a href="<?= BASE_URL ?>/modules/inventory/adjust.php?material_id=<?= $mat['id'] ?>" class="btn btn-outline-warning text-dark" title="Adjust Physical Count">
                                            <i class="fa-solid fa-sliders"></i>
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
