<?php
/**
 * Edit Material Specs & Pricing
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Edit Material";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$materialId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ?");
$stmt->execute([$materialId]);
$material = $stmt->fetch();

if (!$material) {
    setFlash('danger', 'Material record not found.');
    header("Location: " . BASE_URL . "/modules/inventory/index.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM material_categories ORDER BY id ASC")->fetchAll();
$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE status = 'Active' ORDER BY supplier_name ASC")->fetchAll();

$errors = [];
$materialName = $material['material_name'];
$categoryId = (int)$material['category_id'];
$supplierId = $material['supplier_id'];
$unit = $material['unit'];
$unitCost = $material['unit_cost'];
$unitPrice = $material['unit_price'];
$reorderLevel = $material['reorder_level'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $materialName = sanitize($_POST['material_name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 1);
    $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $unit = sanitize($_POST['unit'] ?? 'pcs');
    $unitCost = (float)($_POST['unit_cost'] ?? 0);
    $unitPrice = (float)($_POST['unit_price'] ?? 0);
    $reorderLevel = (float)($_POST['reorder_level'] ?? 10);

    if (empty($materialName)) {
        $errors[] = "Material name is required.";
    }
    if ($unitCost < 0 || $unitPrice < 0) {
        $errors[] = "Costs and selling prices cannot be negative.";
    }

    if (empty($errors)) {
        $stmtUpdate = $pdo->prepare("
            UPDATE materials 
            SET category_id = ?, supplier_id = ?, material_name = ?, unit = ?, unit_cost = ?, unit_price = ?, reorder_level = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmtUpdate->execute([$categoryId, $supplierId, $materialName, $unit, $unitCost, $unitPrice, $reorderLevel, $materialId]);

        logActivity($_SESSION['user_id'], 'UPDATE_MATERIAL', "Updated specs for {$material['material_code']}: {$materialName}");

        setFlash('success', "Material {$material['material_code']} updated successfully!");
        header("Location: " . BASE_URL . "/modules/inventory/index.php");
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Material: <?= e($material['material_code']) ?>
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

                <div class="alert alert-light border mb-4 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Current Stock on Hand:</span>
                        <div class="fw-bold fs-5 text-dark"><?= number_format((float)$material['quantity_on_hand'], 2) ?> <?= e($material['unit']) ?></div>
                    </div>
                    <?php if (hasRole(ROLE_OWNER)): ?>
                        <a href="<?= BASE_URL ?>/modules/inventory/adjust.php?material_id=<?= $material['id'] ?>" class="btn btn-sm btn-outline-warning text-dark">
                            <i class="fa-solid fa-sliders me-1"></i> Adjust Stock Level
                        </a>
                    <?php endif; ?>
                </div>

                <form action="<?= BASE_URL ?>/modules/inventory/edit.php?id=<?= $materialId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Material SKU / Code</label>
                            <input type="text" class="form-control font-monospace bg-light" value="<?= e($material['material_code']) ?>" disabled>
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
                            <input type="text" class="form-control" id="material_name" name="material_name" value="<?= e($materialName) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="supplier_id" class="form-label fw-semibold small text-muted">Primary Supplier</label>
                            <select class="form-select" id="supplier_id" name="supplier_id">
                                <option value="">-- Choose Supplier (Optional) --</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($supplierId == $s['id']) ? 'selected' : '' ?>>
                                        <?= e($s['supplier_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="unit" class="form-label fw-semibold small text-muted">Unit of Measure <span class="text-danger">*</span></label>
                            <select class="form-select" id="unit" name="unit" required>
                                <option value="sq.ft" <?= $unit === 'sq.ft' ? 'selected' : '' ?>>sq.ft</option>
                                <option value="pcs" <?= $unit === 'pcs' ? 'selected' : '' ?>>pcs</option>
                                <option value="sheets" <?= $unit === 'sheets' ? 'selected' : '' ?>>sheets</option>
                                <option value="linear ft" <?= $unit === 'linear ft' ? 'selected' : '' ?>>linear ft</option>
                                <option value="set" <?= $unit === 'set' ? 'selected' : '' ?>>set</option>
                                <option value="tube" <?= $unit === 'tube' ? 'selected' : '' ?>>tube</option>
                                <option value="gallon" <?= $unit === 'gallon' ? 'selected' : '' ?>>gallon</option>
                                <option value="kg" <?= $unit === 'kg' ? 'selected' : '' ?>>kg</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="unit_cost" class="form-label fw-semibold small text-muted">Purchase Cost (₱) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="unit_cost" name="unit_cost" value="<?= e($unitCost) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="unit_price" class="form-label fw-semibold small text-muted">Selling / Quotation Rate (₱) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="unit_price" name="unit_price" value="<?= e($unitPrice) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="reorder_level" class="form-label fw-semibold small text-muted">Reorder Threshold Alert <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="reorder_level" name="reorder_level" value="<?= e($reorderLevel) ?>" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Material
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
