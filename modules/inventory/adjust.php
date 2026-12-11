<?php
/**
 * Manual Inventory Stock Adjustment
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Manual Stock Adjustment";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER]); // Exclusive to Owner/Manager
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$selectedMatId = (int)($_GET['material_id'] ?? 0);

$materials = $pdo->query("
    SELECT m.*, c.category_name 
    FROM materials m 
    JOIN material_categories c ON m.category_id = c.id 
    ORDER BY m.material_name ASC
")->fetchAll();

$errors = [];
$adjustType = 'Adjustment (+)';
$adjustQty = '';
$remarks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $materialId = (int)($_POST['material_id'] ?? 0);
    $adjustType = sanitize($_POST['adjust_type'] ?? 'Adjustment (+)');
    $adjustQty = (float)($_POST['adjust_qty'] ?? 0);
    $remarks = sanitize($_POST['remarks'] ?? '');

    if ($materialId <= 0) {
        $errors[] = "Please select a material to adjust.";
    }
    if ($adjustQty <= 0) {
        $errors[] = "Adjustment quantity must be greater than zero.";
    }
    if (empty($remarks)) {
        $errors[] = "An official reason/explanation is required for manual stock adjustments.";
    }

    if (empty($errors)) {
        $stmtMat = $pdo->prepare("SELECT * FROM materials WHERE id = ? FOR UPDATE");
        $pdo->beginTransaction();
        try {
            $stmtMat->execute([$materialId]);
            $mat = $stmtMat->fetch();

            if (!$mat) {
                throw new Exception("Material not found.");
            }

            $currentStock = (float)$mat['quantity_on_hand'];
            if ($adjustType === 'Adjustment (-)') {
                if ($adjustQty > $currentStock) {
                    throw new Exception("Cannot deduct {$adjustQty} {$mat['unit']}. Current stock on hand is only {$currentStock} {$mat['unit']}. Negative stock is prevented.");
                }
                $newBalance = $currentStock - $adjustQty;
                $sqlOp = "quantity_on_hand = quantity_on_hand - ?";
            } else {
                $newBalance = $currentStock + $adjustQty;
                $sqlOp = "quantity_on_hand = quantity_on_hand + ?";
            }

            // Update Material
            $stmtUpdate = $pdo->prepare("UPDATE materials SET {$sqlOp}, updated_at = NOW() WHERE id = ?");
            $stmtUpdate->execute([$adjustQty, $materialId]);

            // Log Stock Movement
            $stmtMove = $pdo->prepare("
                INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after, reference_type, reference_id, remarks, created_by, created_at)
                VALUES (?, ?, ?, ?, 'Manual Inventory Count', NULL, ?, ?, NOW())
            ");
            $stmtMove->execute([$materialId, $adjustType, $adjustQty, $newBalance, $remarks, $_SESSION['user_id']]);

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'ADJUST_STOCK', "Adjusted stock for {$mat['material_code']} ({$adjustType} {$adjustQty} {$mat['unit']}). Reason: {$remarks}");

            setFlash('success', "Stock for '{$mat['material_name']}' successfully updated to {$newBalance} {$mat['unit']}!");
            header("Location: " . BASE_URL . "/modules/inventory/index.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-sliders text-warning me-2"></i> Manual Stock Adjustment
                </span>
                <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Inventory
                </a>
            </div>
            
            <div class="card-body p-4">
                <div class="alert alert-info py-2 small mb-4">
                    <i class="fa-solid fa-circle-info me-1"></i> Use this form to reconcile physical warehouse counts, account for workshop breakage/scraps, or adjust inventory balances.
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/modules/inventory/adjust.php" method="POST">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="material_id" class="form-label fw-semibold small text-muted">Select Material <span class="text-danger">*</span></label>
                        <select class="form-select" id="material_id" name="material_id" required>
                            <option value="">-- Choose Material Item --</option>
                            <?php foreach ($materials as $m): ?>
                                <option value="<?= $m['id'] ?>" 
                                        data-stock="<?= $m['quantity_on_hand'] ?>" 
                                        data-unit="<?= e($m['unit']) ?>"
                                        <?= ($selectedMatId === (int)$m['id']) ? 'selected' : '' ?>>
                                    <?= e($m['material_code']) ?> - <?= e($m['material_name']) ?> (On Hand: <?= number_format((float)$m['quantity_on_hand'], 2) ?> <?= e($m['unit']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Live stock preview card -->
                    <div class="card bg-light border p-3 mb-3 d-none" id="stockPreviewCard">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block">Current Stock on Hand:</small>
                                <span class="fw-bold fs-5 text-dark" id="currentStockDisplay">0</span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Projected New Balance:</small>
                                <span class="fw-bold fs-5 text-primary" id="projectedStockDisplay">0</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="adjust_type" class="form-label fw-semibold small text-muted">Adjustment Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="adjust_type" name="adjust_type" required>
                                <option value="Adjustment (+)" <?= $adjustType === 'Adjustment (+)' ? 'selected' : '' ?>>Add Stock (+ Count Increase / Return)</option>
                                <option value="Adjustment (-)" <?= $adjustType === 'Adjustment (-)' ? 'selected' : '' ?>>Deduct Stock (- Damage / Waste / Breakage)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="adjust_qty" class="form-label fw-semibold small text-muted">Adjustment Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="adjust_qty" name="adjust_qty" value="<?= e($adjustQty) ?>" required placeholder="0.00">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="remarks" class="form-label fw-semibold small text-muted">Reason / Audit Justification <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3" required placeholder="Explain why this adjustment is necessary (e.g. Month-end physical count discrepancy, glass cracked during loading, excess materials returned)..."><?= e($remarks) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-warning px-4 fw-semibold text-dark">
                            <i class="fa-solid fa-check me-1"></i> Apply Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const matSelect = document.getElementById('material_id');
    const adjustType = document.getElementById('adjust_type');
    const adjustQty = document.getElementById('adjust_qty');
    const previewCard = document.getElementById('stockPreviewCard');
    const currentDisplay = document.getElementById('currentStockDisplay');
    const projectedDisplay = document.getElementById('projectedStockDisplay');

    function updatePreview() {
        const selectedOpt = matSelect.options[matSelect.selectedIndex];
        if (!selectedOpt || !selectedOpt.value) {
            previewCard.classList.add('d-none');
            return;
        }

        const current = parseFloat(selectedOpt.getAttribute('data-stock')) || 0;
        const unit = selectedOpt.getAttribute('data-unit') || '';
        const qty = parseFloat(adjustQty.value) || 0;
        const isAdd = adjustType.value === 'Adjustment (+)';

        const projected = isAdd ? (current + qty) : (current - qty);

        currentDisplay.textContent = current.toFixed(2) + ' ' + unit;
        projectedDisplay.textContent = projected.toFixed(2) + ' ' + unit;

        if (projected < 0) {
            projectedDisplay.className = 'fw-bold fs-5 text-danger';
        } else {
            projectedDisplay.className = 'fw-bold fs-5 text-primary';
        }

        previewCard.classList.remove('d-none');
    }

    matSelect.addEventListener('change', updatePreview);
    adjustType.addEventListener('change', updatePreview);
    adjustQty.addEventListener('input', updatePreview);

    if (matSelect.value) {
        updatePreview();
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
