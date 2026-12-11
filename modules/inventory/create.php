<?php
/**
 * Add New Material to Catalog
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Add New Material";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$categories = $pdo->query("SELECT * FROM material_categories ORDER BY id ASC")->fetchAll();
$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE status = 'Active' ORDER BY supplier_name ASC")->fetchAll();

$errors = [];
$materialCode = '';
$materialName = '';
$categoryId = 1;
$supplierId = '';
$unit = 'sq.ft';
$unitCost = '';
$unitPrice = '';
$initialQty = '0';
$reorderLevel = '10';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $materialCode = strtoupper(sanitize($_POST['material_code'] ?? ''));
    $materialName = sanitize($_POST['material_name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 1);
    $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $unit = sanitize($_POST['unit'] ?? 'pcs');
    $unitCost = (float)($_POST['unit_cost'] ?? 0);
    $unitPrice = (float)($_POST['unit_price'] ?? 0);
    $initialQty = (float)($_POST['initial_qty'] ?? 0);
    $reorderLevel = (float)($_POST['reorder_level'] ?? 10);

    if (empty($materialCode)) {
        $errors[] = "Material SKU / Code is required.";
    } else {
        // Check uniqueness
        $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE material_code = ?");
        $stmtChk->execute([$materialCode]);
        if ($stmtChk->fetchColumn() > 0) {
            $errors[] = "Material code '{$materialCode}' is already taken.";
        }
    }

    if (empty($materialName)) {
        $errors[] = "Material descriptive name is required.";
    }
    if ($unitCost < 0 || $unitPrice < 0) {
        $errors[] = "Cost and selling price cannot be negative.";
    }
    if ($initialQty < 0) {
        $errors[] = "Initial quantity cannot be negative.";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO materials (category_id, supplier_id, material_code, material_name, unit, unit_cost, unit_price, quantity_on_hand, reorder_level, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$categoryId, $supplierId, $materialCode, $materialName, $unit, $unitCost, $unitPrice, $initialQty, $reorderLevel]);
            $newMatId = $pdo->lastInsertId();

            // If initial quantity > 0, log in stock_movements
            if ($initialQty > 0) {
                $stmtMove = $pdo->prepare("
                    INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after, reference_type, reference_id, remarks, created_by, created_at)
                    VALUES (?, 'Stock In', ?, ?, 'Manual Inventory Count', NULL, 'Initial Inventory Setup', ?, NOW())
                ");
                $stmtMove->execute([$newMatId, $initialQty, $initialQty, $_SESSION['user_id']]);
            }

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'CREATE_MATERIAL', "Added material {$materialCode}: {$materialName}");

            setFlash('success', "Material '{$materialName}' successfully cataloged!");
            header("Location: " . BASE_URL . "/modules/inventory/index.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to add material: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-plus text-primary me-2"></i> Register New Raw Material
                </span>
                <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Inventory
                </a>
            </div>
            
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/modules/inventory/create.php" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="material_code" class="form-label fw-semibold small text-muted">Material Code / SKU <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="material_code" name="material_code" value="<?= e($materialCode) ?>" required placeholder="e.g. MAT-GLS-007">
                        </div>

                        <div class="col-md-6">
                            <label for="category_id" class="form-label fw-semibold small text-muted">Material Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($categoryId === (int)$cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="material_name" class="form-label fw-semibold small text-muted">Material Full Description <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="material_name" name="material_name" value="<?= e($materialName) ?>" required placeholder="e.g. 1/4 Tinted Blue Glass Sheet or Aluminum Section 798">
                        </div>

                        <div class="col-md-6">
                            <label for="supplier_id" class="form-label fw-semibold small text-muted">Primary Supplier</label>
                            <select class="form-select" id="supplier_id" name="supplier_id">
                                <option value="">-- Choose Supplier (Optional) --</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($supplierId === (int)$s['id']) ? 'selected' : '' ?>>
                                        <?= e($s['supplier_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="unit" class="form-label fw-semibold small text-muted">Unit of Measure <span class="text-danger">*</span></label>
                            <select class="form-select" id="unit" name="unit" required>
                                <option value="sq.ft" <?= $unit === 'sq.ft' ? 'selected' : '' ?>>sq.ft (Square Feet - Glass/Mirror)</option>
                                <option value="pcs" <?= $unit === 'pcs' ? 'selected' : '' ?>>pcs (Pieces / Lengths - Lumber/Tubular)</option>
                                <option value="sheets" <?= $unit === 'sheets' ? 'selected' : '' ?>>sheets (Plywood / Metal Plates)</option>
                                <option value="linear ft" <?= $unit === 'linear ft' ? 'selected' : '' ?>>linear ft (Wood Moldings / Rails)</option>
                                <option value="set" <?= $unit === 'set' ? 'selected' : '' ?>>set (Rollers, Locks, Accessories)</option>
                                <option value="tube" <?= $unit === 'tube' ? 'selected' : '' ?>>tube (Silicone Sealants)</option>
                                <option value="gallon" <?= $unit === 'gallon' ? 'selected' : '' ?>>gallon (Paints, Primers, Lacquers)</option>
                                <option value="kg" <?= $unit === 'kg' ? 'selected' : '' ?>>kg (Welding rods, nails)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="unit_cost" class="form-label fw-semibold small text-muted">Purchase Cost (₱) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="unit_cost" name="unit_cost" value="<?= e($unitCost) ?>" required placeholder="0.00">
                            <div class="form-text small">Price paid to supplier per unit.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="unit_price" class="form-label fw-semibold small text-muted">Selling / Quotation Rate (₱) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="unit_price" name="unit_price" value="<?= e($unitPrice) ?>" required placeholder="0.00">
                            <div class="form-text small">Rate applied in customer quotations.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="initial_qty" class="form-label fw-semibold small text-muted">Initial Quantity On Hand</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="initial_qty" name="initial_qty" value="<?= e($initialQty) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="reorder_level" class="form-label fw-semibold small text-muted">Reorder Threshold Alert <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="reorder_level" name="reorder_level" value="<?= e($reorderLevel) ?>" required>
                            <div class="form-text small">Alert triggers when stock drops to or below this amount.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Material
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
