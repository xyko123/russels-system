<?php
/**
 * Job Floor Traveler & Fabrication View
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Job Order Traveler";
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$jobId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT j.*, o.order_number, o.customer_id, c.name as customer_name, c.contact_number, c.company_name,
           u.fullname as staff_name, u.phone as staff_phone,
           creator.fullname as creator_name
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON j.assigned_staff_id = u.id
    JOIN users creator ON j.created_by = creator.id
    WHERE j.id = ?
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    setFlash('danger', 'Job order record not found.');
    header("Location: " . BASE_URL . "/modules/jobs/index.php");
    exit;
}

// Fetch Ordered Products
$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
$stmtItems->execute([$job['order_id']]);
$orderItems = $stmtItems->fetchAll();

// Fetch Materials Used in this Job
$stmtMatUsed = $pdo->prepare("
    SELECT jmu.*, m.material_code, m.material_name, m.unit, u.fullname as recorder_name
    FROM job_materials_used jmu
    JOIN materials m ON jmu.material_id = m.id
    JOIN users u ON jmu.recorded_by = u.id
    WHERE jmu.job_order_id = ?
    ORDER BY jmu.date_recorded DESC
");
$stmtMatUsed->execute([$jobId]);
$materialsUsed = $stmtMatUsed->fetchAll();

// Visual 6-Stage Progress Steps
$pipelineSteps = [
    'Pending'                     => 'Pending Queue',
    'Materials Ready'             => 'Materials Ready',
    'In Fabrication'              => 'In Fabrication',
    'Finishing'                   => 'Finishing Stage',
    'Ready for Install/Delivery'  => 'Ready for Dispatch',
    'Completed'                   => 'Completed'
];

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/jobs/index.php">Job Orders</a></li>
                <li class="breadcrumb-item active"><?= e($job['job_number']) ?></li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
            <span>Job Traveler <?= e($job['job_number']) ?></span>
            <?= renderStatusBadge($job['status']) ?>
        </h4>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/jobs/print.php?id=<?= $job['id'] ?>" target="_blank" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Job Ticket
        </a>
        <a href="<?= BASE_URL ?>/modules/jobs/record_materials.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-boxes-packing me-1"></i> Log Materials Used
        </a>
        <a href="<?= BASE_URL ?>/modules/jobs/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

<!-- Visual Progress Stepper Card -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-light fw-bold text-dark d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-stairs text-primary me-2"></i> Fabrication & Installation Pipeline</span>
        <span class="small text-muted">Current Stage: <strong><?= e($job['status']) ?></strong></span>
    </div>
    <div class="card-body py-3">
        <?php if ($job['status'] === 'Cancelled'): ?>
            <div class="alert alert-danger mb-0 py-2">
                <i class="fa-solid fa-ban me-1"></i> This job order has been cancelled.
            </div>
        <?php else: ?>
            <div class="row g-2 text-center">
                <?php 
                $keys = array_keys($pipelineSteps);
                $currentIndex = array_search($job['status'], $keys);
                if ($currentIndex === false) $currentIndex = 0;

                foreach ($keys as $idx => $stKey): 
                    $isPassed = $idx < $currentIndex;
                    $isCurrent = $idx === $currentIndex;
                    $stepColor = $isCurrent ? 'bg-primary text-white shadow-sm' : ($isPassed ? 'bg-success text-white' : 'bg-light text-muted border');
                ?>
                    <div class="col-6 col-md-2">
                        <div class="p-2 rounded <?= $stepColor ?>">
                            <div class="small fw-bold mb-0">Step <?= $idx + 1 ?></div>
                            <small style="font-size: 0.75rem;"><?= $pipelineSteps[$stKey] ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Traveler Details -->
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-clipboard-check text-primary me-2"></i> Job Order Specifications
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Client Name & Project:</small>
                        <strong class="fs-6"><?= e($job['customer_name']) ?></strong>
                        <?php if (!empty($job['company_name'])): ?>
                            <div class="text-secondary small fw-semibold"><?= e($job['company_name']) ?></div>
                        <?php endif; ?>
                        <div class="small text-muted mt-1"><i class="fa-solid fa-phone me-1"></i> <?= e($job['contact_number']) ?></div>
                    </div>

                    <div class="col-sm-6">
                        <small class="text-muted d-block">Lead Staff Assigned:</small>
                        <strong class="fs-6 text-primary"><i class="fa-solid fa-user-gear me-1"></i> <?= e($job['staff_name']) ?></strong>
                        <div class="small text-muted mt-1">Service Type: <strong><?= e($job['service_type']) ?></strong></div>
                    </div>

                    <div class="col-12">
                        <hr class="my-1">
                    </div>

                    <div class="col-sm-4">
                        <small class="text-muted d-block">Fabrication Start:</small>
                        <strong><?= formatDate($job['fabrication_start_date']) ?></strong>
                    </div>

                    <div class="col-sm-4">
                        <small class="text-muted d-block">Target Install / Delivery:</small>
                        <strong class="text-danger"><?= formatDate($job['installation_delivery_date']) ?></strong>
                    </div>

                    <div class="col-sm-4">
                        <small class="text-muted d-block">Completed Date:</small>
                        <span><?= formatDateTime($job['completion_date']) ?></span>
                    </div>

                    <div class="col-12">
                        <small class="text-muted d-block">Installation / Delivery Site Location:</small>
                        <div class="p-2 bg-light rounded border small">
                            <i class="fa-solid fa-location-dot text-danger me-1"></i> <?= nl2br(e($job['installation_address'])) ?>
                        </div>
                    </div>

                    <?php if (!empty($job['instructions'])): ?>
                        <div class="col-12">
                            <small class="text-muted d-block">Workshop Floor Instructions:</small>
                            <div class="p-2 bg-light rounded border small text-dark">
                                <?= nl2br(e($job['instructions'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Progression Handler -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-sliders text-primary me-2"></i> Update Progress Stage
            </div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/modules/jobs/update_status.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="job_id" value="<?= $job['id'] ?>">

                    <div class="mb-3">
                        <label for="status" class="form-label small fw-semibold text-muted">Change Workflow Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="Pending" <?= $job['status'] === 'Pending' ? 'selected' : '' ?>>Pending Queue</option>
                            <option value="Materials Ready" <?= $job['status'] === 'Materials Ready' ? 'selected' : '' ?>>Materials Ready in Shop</option>
                            <option value="In Fabrication" <?= $job['status'] === 'In Fabrication' ? 'selected' : '' ?>>In Fabrication (Cutting/Welding)</option>
                            <option value="Finishing" <?= $job['status'] === 'Finishing' ? 'selected' : '' ?>>Finishing (Polishing/Primer)</option>
                            <option value="Ready for Install/Delivery" <?= $job['status'] === 'Ready for Install/Delivery' ? 'selected' : '' ?>>Ready for Install / Delivery</option>
                            <option value="Completed" <?= $job['status'] === 'Completed' ? 'selected' : '' ?>>Completed (Triggers Stock Deduction)</option>
                            <option value="Cancelled" <?= $job['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status_remarks" class="form-label small fw-semibold text-muted">Status Transition Remarks</label>
                        <textarea name="status_remarks" id="status_remarks" class="form-control form-control-sm" rows="2" placeholder="e.g. Frame cutting completed; glass installed into tracks"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="fa-solid fa-check-double me-1"></i> Update Stage
                    </button>
                </form>

                <div class="alert alert-info py-2 small mt-3 mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i> <strong>Note:</strong> Marking status as <strong>Completed</strong> will automatically deduct all recorded materials from active warehouse inventory!
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ordered Items Being Built -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-light fw-bold text-dark">
        <i class="fa-solid fa-ruler-combined text-primary me-2"></i> Products to Fabricate & Install
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;" class="text-center">#</th>
                        <th>Product & Description</th>
                        <th>Dimensions</th>
                        <th>Required Material & Finish Specs</th>
                        <th class="text-center" style="width: 80px;">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $idx => $it): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <strong class="text-dark"><?= e($it['item_description']) ?></strong>
                                <div><span class="badge bg-light text-dark border"><?= e($it['product_type']) ?></span></div>
                            </td>
                            <td>
                                <?php if ($it['width'] > 0 && $it['height'] > 0): ?>
                                    <strong><?= $it['width'] ?>" &times; <?= $it['height'] ?>"</strong> (<?= e($it['dimension_unit']) ?>)
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><small class="text-secondary"><?= e($it['material_specs'] ?: '-') ?></small></td>
                            <td class="text-center fw-bold fs-6"><?= (int)$it['quantity'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Actual Materials Consumed Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="fa-solid fa-boxes-packing text-primary me-2"></i> Actual Materials Consumed in this Job
        </span>
        <a href="<?= BASE_URL ?>/modules/jobs/record_materials.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm py-0">
            <i class="fa-solid fa-plus me-1"></i> Log Materials
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($materialsUsed)): ?>
            <div class="p-4 text-center text-muted">
                <i class="fa-solid fa-boxes-stacked fa-2x text-secondary opacity-50 mb-2"></i>
                <p class="mb-2">No actual materials have been logged by the workshop team yet.</p>
                <a href="<?= BASE_URL ?>/modules/jobs/record_materials.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-primary">
                    Log Actual Materials Used
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Material Code & Item</th>
                            <th class="text-end" style="width: 140px;">Quantity Used</th>
                            <th>Date Recorded</th>
                            <th>Recorded By</th>
                            <th>Inventory Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materialsUsed as $mu): ?>
                            <tr>
                                <td>
                                    <strong class="text-dark"><?= e($mu['material_name']) ?></strong>
                                    <div><span class="font-monospace small text-muted"><?= e($mu['material_code']) ?></span></div>
                                </td>
                                <td class="text-end fw-bold text-dark fs-6">
                                    <?= number_format((float)$mu['quantity_used'], 2) ?> <?= e($mu['unit']) ?>
                                </td>
                                <td><?= formatDateTime($mu['date_recorded']) ?></td>
                                <td><?= e($mu['recorder_name']) ?></td>
                                <td>
                                    <?php if ($mu['is_deducted'] == 1): ?>
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Deducted from Inventory</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Pending Job Completion</span>
                                    <?php endif; ?>
                                </td>
                                <td><small class="text-muted"><?= e($mu['notes'] ?: '-') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
