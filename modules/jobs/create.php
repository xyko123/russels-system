<?php
/**
 * Dispatch Job Order to Fabrication & Installation
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Dispatch Job Order";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['order_id'] ?? 0);

// Fetch order
$stmtOrder = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.address as customer_address, c.contact_number
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.id = ?
");
$stmtOrder->execute([$orderId]);
$order = $stmtOrder->fetch();

if (!$order) {
    setFlash('danger', 'Please choose a valid order to dispatch.');
    header("Location: " . BASE_URL . "/modules/orders/index.php");
    exit;
}

// Check if job order already exists for this order
$stmtJobExists = $pdo->prepare("SELECT id, job_number FROM job_orders WHERE order_id = ? LIMIT 1");
$stmtJobExists->execute([$orderId]);
$existingJob = $stmtJobExists->fetch();

if ($existingJob) {
    setFlash('info', "Job Order {$existingJob['job_number']} is already assigned to this order.");
    header("Location: " . BASE_URL . "/modules/jobs/view.php?id=" . $existingJob['id']);
    exit;
}

// Fetch Staff for Assignment (Fabricators & Installers)
$staffList = $pdo->query("SELECT id, fullname, username FROM users WHERE role_id = " . ROLE_FABRICATOR . " AND status = 'Active' ORDER BY fullname ASC")->fetchAll();
if (empty($staffList)) {
    // Fallback to all active users if no specific fabricator role exists
    $staffList = $pdo->query("SELECT id, fullname, username FROM users WHERE status = 'Active' ORDER BY fullname ASC")->fetchAll();
}

$jobNumber = generateDocNumber('JOB', 'job_orders', 'job_number');
$serviceType = 'Installation';
$startDate = date('Y-m-d');
$targetDate = !empty($order['target_completion_date']) ? $order['target_completion_date'] : date('Y-m-d', strtotime('+7 days'));
$address = $order['customer_address'];
$addrParts = parseAddressParts($address);
$addrPurok = $addrParts['purok'];
$addrStreet = $addrParts['street'];
$addrBarangay = $addrParts['barangay'];
$addrCity = $addrParts['city'];
$instructions = '';
$assignedStaffId = $staffList[0]['id'] ?? 1;

$errors = [];
$doubleBookingWarning = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $assignedStaffId = (int)($_POST['assigned_staff_id'] ?? 0);
    $serviceType = sanitize($_POST['service_type'] ?? 'Installation');
    $startDate = sanitize($_POST['fabrication_start_date'] ?? date('Y-m-d'));
    $endDate = !empty($_POST['fabrication_end_date']) ? sanitize($_POST['fabrication_end_date']) : null;
    $deliveryDate = sanitize($_POST['installation_delivery_date'] ?? date('Y-m-d'));
    $addrPurok = sanitize($_POST['addr_purok'] ?? '');
    $addrStreet = sanitize($_POST['addr_street'] ?? '');
    $addrBarangay = sanitize($_POST['addr_barangay'] ?? '');
    $addrCity = sanitize($_POST['addr_city'] ?? '');
    $address = buildStructuredAddress($_POST, 'addr_', 'installation_address');
    $instructions = sanitize($_POST['instructions'] ?? '');

    if ($assignedStaffId <= 0) {
        $errors[] = "Please assign a lead fabrication/installation staff member.";
    }
    if (empty($deliveryDate)) {
        $errors[] = "Scheduled installation or delivery date is required.";
    }
    if (empty($address)) {
        $errors[] = "Installation or delivery site address is required.";
    }

    // Double-Booking Staff Schedule Check
    $stmtConflict = $pdo->prepare("
        SELECT j.job_number, c.name as client_name
        FROM job_orders j
        JOIN orders o ON j.order_id = o.id
        JOIN customers c ON o.customer_id = c.id
        WHERE j.assigned_staff_id = ?
          AND j.installation_delivery_date = ?
          AND j.status NOT IN ('Completed', 'Cancelled')
        LIMIT 1
    ");
    $stmtConflict->execute([$assignedStaffId, $deliveryDate]);
    $conflict = $stmtConflict->fetch();

    if ($conflict && empty($_POST['confirm_double_booking'])) {
        $errors[] = "DOUBLE-BOOKING DETECTED: This staff member is already assigned to Job {$conflict['job_number']} for client '{$conflict['client_name']}' on {$deliveryDate}. Please assign a different staff member or adjust the date.";
    }

    if (empty($errors)) {
        $stmtInsert = $pdo->prepare("
            INSERT INTO job_orders (job_number, order_id, assigned_staff_id, service_type, fabrication_start_date, fabrication_end_date, installation_delivery_date, status, installation_address, instructions, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, NOW())
        ");
        $stmtInsert->execute([$jobNumber, $orderId, $assignedStaffId, $serviceType, $startDate, $endDate, $deliveryDate, $address, $instructions, $_SESSION['user_id']]);
        $newJobId = $pdo->lastInsertId();

        // Update Order Status to 'In Progress'
        $stmtOrdUp = $pdo->prepare("UPDATE orders SET order_status = 'In Progress', updated_at = NOW() WHERE id = ? AND order_status = 'Pending'");
        $stmtOrdUp->execute([$orderId]);

        logActivity($_SESSION['user_id'], 'CREATE_JOB_ORDER', "Dispatched job {$jobNumber} for order {$order['order_number']}");

        setFlash('success', "Job Order {$jobNumber} successfully dispatched to the workshop!");
        header("Location: " . BASE_URL . "/modules/jobs/view.php?id=" . $newJobId);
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
                    <i class="fa-solid fa-hammer text-primary me-2"></i> Dispatch Job Order to Workshop
                </span>
                <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $orderId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Order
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

                <div class="alert alert-light border p-3 mb-4">
                    <div class="row g-2 small">
                        <div class="col-sm-6">
                            <span class="text-muted">Associated Order:</span>
                            <strong><?= e($order['order_number']) ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted">Customer:</span>
                            <strong><?= e($order['customer_name']) ?></strong> (<?= e($order['contact_number']) ?>)
                        </div>
                    </div>
                </div>

                <form action="<?= BASE_URL ?>/modules/jobs/create.php?order_id=<?= $orderId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="job_number" class="form-label fw-semibold small text-muted">Job Order # <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="job_number" name="job_number" value="<?= e($jobNumber) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="assigned_staff_id" class="form-label fw-semibold small text-muted">Assign Lead Fabrication / Install Staff <span class="text-danger">*</span></label>
                            <select class="form-select" id="assigned_staff_id" name="assigned_staff_id" required>
                                <?php foreach ($staffList as $st): ?>
                                    <option value="<?= $st['id'] ?>" <?= ($assignedStaffId === (int)$st['id']) ? 'selected' : '' ?>>
                                        <?= e($st['fullname']) ?> (@<?= e($st['username']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small">System checks this staff member's calendar for conflicts.</div>
                        </div>

                        <div class="col-md-4">
                            <label for="service_type" class="form-label fw-semibold small text-muted">Fulfillment Service <span class="text-danger">*</span></label>
                            <select class="form-select" id="service_type" name="service_type" required>
                                <option value="Installation" <?= $serviceType === 'Installation' ? 'selected' : '' ?>>On-Site Installation (Digos City)</option>
                                <option value="Delivery" <?= $serviceType === 'Delivery' ? 'selected' : '' ?>>Delivery Only (Client Installs)</option>
                                <option value="Shop Pickup" <?= $serviceType === 'Shop Pickup' ? 'selected' : '' ?>>Shop Floor Pickup by Client</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="fabrication_start_date" class="form-label fw-semibold small text-muted">Fabrication Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fabrication_start_date" name="fabrication_start_date" value="<?= e($startDate) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label for="installation_delivery_date" class="form-label fw-semibold small text-muted">Scheduled Install / Delivery Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="installation_delivery_date" name="installation_delivery_date" value="<?= e($targetDate) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small text-muted">Installation / Site Address <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label for="addr_purok" class="form-label small text-muted mb-1">Purok</label>
                                    <input type="text" class="form-control" id="addr_purok" name="addr_purok" value="<?= e($addrPurok) ?>" placeholder="e.g. Purok 5">
                                </div>
                                <div class="col-md-3">
                                    <label for="addr_street" class="form-label small text-muted mb-1">Street</label>
                                    <input type="text" class="form-control" id="addr_street" name="addr_street" value="<?= e($addrStreet) ?>" placeholder="e.g. Roxas Extension">
                                </div>
                                <div class="col-md-3">
                                    <label for="addr_barangay" class="form-label small text-muted mb-1">Barangay <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="addr_barangay" name="addr_barangay" value="<?= e($addrBarangay) ?>" required placeholder="e.g. Brgy. Zone 1">
                                </div>
                                <div class="col-md-3">
                                    <label for="addr_city" class="form-label small text-muted mb-1">City / Municipality <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="addr_city" name="addr_city" value="<?= e($addrCity) ?>" required placeholder="e.g. Digos City">
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="instructions" class="form-label fw-semibold small text-muted">Workshop & Site Instructions</label>
                            <textarea class="form-control" id="instructions" name="instructions" rows="3" placeholder="Special fabrication notes: e.g. bring rubber mallet, check sill levels, night work mall permit, silicone color black..."><?= e($instructions) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $orderId ?>" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Dispatch Job Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
