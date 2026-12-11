<?php
/**
 * Log Actual Materials Consumed on Shop Floor
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Log Materials Used";
require_once __DIR__ . '/../../includes/auth_check.php';
// Accessible to all roles including Fabrication Staff
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$jobId = (int)($_GET['id'] ?? 0);

$stmtJob = $pdo->prepare("
    SELECT j.*, o.order_number, c.name as customer_name
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    WHERE j.id = ?
");
$stmtJob->execute([$jobId]);
$job = $stmtJob->fetch();

if (!$job) {
    setFlash('danger', 'Job order not found.');
    header("Location: " . BASE_URL . "/modules/jobs/index.php");
    exit;
}

// Fetch all available materials
$materials = $pdo->query("
    SELECT m.*, c.category_name 
    FROM materials m 
    JOIN material_categories c ON m.category_id = c.id 
    ORDER BY c.id ASC, m.material_name ASC
")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $materialId = (int)($_POST['material_id'] ?? 0);
    $quantityUsed = (float)($_POST['quantity_used'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');

    if ($materialId <= 0) {
        $errors[] = "Please select a material.";
    }
    if ($quantityUsed <= 0) {
        $errors[] = "Quantity used must be greater than zero.";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmtLock = $pdo->prepare("SELECT material_name, unit, quantity_on_hand FROM materials WHERE id = ? FOR UPDATE");
            $stmtLock->execute([$materialId]);
            $matRow = $stmtLock->fetch();

            if (!$matRow) {
                throw new Exception("Selected material not found.");
            }

            $available = (float)$matRow['quantity_on_hand'];
            if ($quantityUsed > $available) {
                throw new Exception("Insufficient stock for {$matRow['material_name']}. Available: " . number_format($available, 2) . " {$matRow['unit']}.");
            }

            $newBalance = $available - $quantityUsed;

            $stmtDeduct = $pdo->prepare("UPDATE materials SET quantity_on_hand = ?, updated_at = NOW() WHERE id = ?");
            $stmtDeduct->execute([$newBalance, $materialId]);

            $stmtInsert = $pdo->prepare("
                INSERT INTO job_materials_used (job_order_id, material_id, quantity_used, date_recorded, recorded_by, is_deducted, notes)
                VALUES (?, ?, ?, NOW(), ?, 1, ?)
            ");
            $stmtInsert->execute([$jobId, $materialId, $quantityUsed, $_SESSION['user_id'], $notes]);

            $movementRemark = "Used in Job {$job['job_number']}" . (!empty($notes) ? ": {$notes}" : "");
            $stmtLogMovement = $pdo->prepare("
                INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after, reference_type, reference_id, remarks, created_by, created_at)
                VALUES (?, 'Stock Out', ?, ?, 'Job Order Consumption', ?, ?, ?, NOW())
            ");
            $stmtLogMovement->execute([$materialId, $quantityUsed, $newBalance, $jobId, $movementRemark, $_SESSION['user_id']]);

            $pdo->commit();

            logActivity($_SESSION['user_id'], 'LOG_JOB_MATERIAL', "Recorded and deducted {$quantityUsed} {$matRow['unit']} of {$matRow['material_name']} for job {$job['job_number']}");

            setFlash('success', "Material usage saved and {$quantityUsed} {$matRow['unit']} automatically deducted from inventory!");
            header("Location: " . BASE_URL . "/modules/jobs/view.php?id=" . $jobId);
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
                    <i class="fa-solid fa-boxes-packing text-primary me-2"></i> Log Materials Used on Shop Floor
                </span>
                <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $jobId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Job Traveler
                </a>
            </div>
            
            <div class="card-body p-4">
                <div class="alert alert-light border p-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small">Job Order:</span>
                            <strong class="font-monospace fs-6"><?= e($job['job_number']) ?></strong>
                            <div class="text-secondary small">Order: <?= e($job['order_number']) ?> &bull; Client: <?= e($job['customer_name']) ?></div>
                        </div>
                        <div><?= renderStatusBadge($job['status']) ?></div>
                    </div>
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

                <form action="<?= BASE_URL ?>/modules/jobs/record_materials.php?id=<?= $jobId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="material_id" class="form-label fw-semibold small text-muted">Select Material Consumed <span class="text-danger">*</span></label>
                        <select name="material_id" id="material_id" class="form-select" required>
                            <option value="">-- Choose Raw Material Item --</option>
                            <?php foreach ($materials as $m): ?>
                                <option value="<?= $m['id'] ?>" data-unit="<?= e($m['unit']) ?>" data-stock="<?= $m['quantity_on_hand'] ?>">
                                    [<?= e($m['category_name']) ?>] <?= e($m['material_code']) ?> - <?= e($m['material_name']) ?> (Available: <?= number_format((float)$m['quantity_on_hand'], 2) ?> <?= e($m['unit']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="quantity_used" class="form-label fw-semibold small text-muted">Quantity Used / Cut <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0.01" name="quantity_used" id="quantity_used" class="form-control" required placeholder="0.00">
                            <span class="input-group-text unit-indicator">-</span>
                        </div>
                        <div class="form-text small">e.g. sq.ft for glass/mirrors, pcs for metal tubulars, sheets for plywood.</div>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold small text-muted">Fabrication Notes / Location Used</label>
                        <input type="text" name="notes" id="notes" class="form-control" placeholder="e.g. Cut for living room window panel A, includes 5% cut-off waste">
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $jobId ?>" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Material Usage
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const matSelect = document.getElementById('material_id');
    const unitIndicator = document.querySelector('.unit-indicator');

    matSelect.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        unitIndicator.textContent = opt.getAttribute('data-unit') || '-';
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
