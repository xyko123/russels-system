<?php
/**
 * Inventory Stock Movements Audit Ledger
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Stock Movements Ledger";
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$matFilter = (int)($_GET['material_id'] ?? 0);
$typeFilter = sanitize($_GET['type'] ?? '');
$startDate = sanitize($_GET['start_date'] ?? '');
$endDate = sanitize($_GET['end_date'] ?? '');

$materials = $pdo->query("SELECT id, material_code, material_name FROM materials ORDER BY material_name ASC")->fetchAll();

$sql = "
    SELECT sm.*, m.material_code, m.material_name, m.unit, u.fullname as staff_name
    FROM stock_movements sm
    JOIN materials m ON sm.material_id = m.id
    JOIN users u ON sm.created_by = u.id
";

$where = [];
$params = [];

if ($matFilter > 0) {
    $where[] = "sm.material_id = ?";
    $params[] = $matFilter;
}

if (!empty($typeFilter)) {
    $where[] = "sm.movement_type = ?";
    $params[] = $typeFilter;
}

if (!empty($startDate)) {
    $where[] = "DATE(sm.created_at) >= ?";
    $params[] = $startDate;
}

if (!empty($endDate)) {
    $where[] = "DATE(sm.created_at) <= ?";
    $params[] = $endDate;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY sm.created_at DESC, sm.id DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movements = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-list-check text-primary me-2"></i> Stock Movements Audit Trail
        </h4>
        <small class="text-muted">Immutable ledger of all inventory transactions, deliveries, and job consumption</small>
    </div>
    
    <div>
        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-boxes-stacked me-1"></i> Back to Inventory
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/inventory/movements.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Filter by Material</label>
                <select name="material_id" class="form-select form-select-sm">
                    <option value="">-- All Materials --</option>
                    <?php foreach ($materials as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= ($matFilter === (int)$m['id']) ? 'selected' : '' ?>>
                            <?= e($m['material_code']) ?> - <?= e($m['material_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Movement Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">-- All Types --</option>
                    <option value="Stock In" <?= $typeFilter === 'Stock In' ? 'selected' : '' ?>>Stock In (+)</option>
                    <option value="Stock Out" <?= $typeFilter === 'Stock Out' ? 'selected' : '' ?>>Stock Out (-)</option>
                    <option value="Adjustment (+)" <?= $typeFilter === 'Adjustment (+)' ? 'selected' : '' ?>>Adjustment (+)</option>
                    <option value="Adjustment (-)" <?= $typeFilter === 'Adjustment (-)' ? 'selected' : '' ?>>Adjustment (-)</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">End Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="<?= BASE_URL ?>/modules/inventory/movements.php" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Material Item</th>
                        <th>Movement</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Balance After</th>
                        <th>Reference Type</th>
                        <th>Remarks / Reason</th>
                        <th>Authorized By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movements as $m): ?>
                        <tr>
                            <td>
                                <div class="small fw-semibold"><?= formatDateTime($m['created_at']) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($m['material_name']) ?></div>
                                <span class="font-monospace small text-muted"><?= e($m['material_code']) ?></span>
                            </td>
                            <td>
                                <?php
                                $badge = match($m['movement_type']) {
                                    'Stock In', 'Adjustment (+)' => 'bg-success',
                                    'Stock Out', 'Adjustment (-)' => 'bg-danger',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= e($m['movement_type']) ?></span>
                            </td>
                            <td class="text-end fw-bold">
                                <?= ($m['movement_type'] === 'Stock Out' || $m['movement_type'] === 'Adjustment (-)') ? '-' : '+' ?>
                                <?= number_format((float)$m['quantity'], 2) ?> <?= e($m['unit']) ?>
                            </td>
                            <td class="text-end font-monospace fw-semibold text-dark">
                                <?= number_format((float)$m['balance_after'], 2) ?> <?= e($m['unit']) ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($m['reference_type']) ?></span>
                            </td>
                            <td>
                                <small class="text-muted d-inline-block text-truncate" style="max-width: 200px;" title="<?= e($m['remarks']) ?>">
                                    <?= e($m['remarks'] ?: '-') ?>
                                </small>
                            </td>
                            <td><?= e($m['staff_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
