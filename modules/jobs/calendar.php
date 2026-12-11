<?php
/**
 * Job Orders Schedule & Calendar View
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Installation & Delivery Schedule";
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$selectedMonth = sanitize($_GET['month'] ?? date('Y-m'));
$staffFilter = (int)($_GET['staff_id'] ?? 0);
$serviceFilter = sanitize($_GET['service'] ?? '');

$staffList = $pdo->query("SELECT id, fullname FROM users WHERE role_id = " . ROLE_FABRICATOR . " OR role_id = " . ROLE_OWNER . " ORDER BY fullname ASC")->fetchAll();

$sql = "
    SELECT j.*, o.order_number, c.name as customer_name, c.contact_number, u.fullname as staff_name
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON j.assigned_staff_id = u.id
    WHERE DATE_FORMAT(j.installation_delivery_date, '%Y-%m') = ?
      AND j.status != 'Cancelled'
";

$params = [$selectedMonth];

if ($staffFilter > 0) {
    $sql .= " AND j.assigned_staff_id = ?";
    $params[] = $staffFilter;
}

if (!empty($serviceFilter)) {
    $sql .= " AND j.service_type = ?";
    $params[] = $serviceFilter;
}

$sql .= " ORDER BY j.installation_delivery_date ASC, j.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$scheduledJobs = $stmt->fetchAll();

// Group jobs by date for calendar day cards
$jobsByDate = [];
foreach ($scheduledJobs as $job) {
    $dateKey = $job['installation_delivery_date'];
    $jobsByDate[$dateKey][] = $job;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-calendar-days text-primary me-2"></i> Installation & Delivery Schedule
        </h4>
        <small class="text-muted">Digos City dispatch calendar, workload leveling, and double-booking prevention</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/jobs/index.php" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa-solid fa-list me-1"></i> List View
        </a>
    </div>
</div>

<!-- Calendar Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/jobs/calendar.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Select Month</label>
                <input type="month" name="month" class="form-control form-control-sm" value="<?= e($selectedMonth) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Assigned Lead Staff</label>
                <select name="staff_id" class="form-select form-select-sm">
                    <option value="">-- All Staff Members --</option>
                    <?php foreach ($staffList as $st): ?>
                        <option value="<?= $st['id'] ?>" <?= ($staffFilter === (int)$st['id']) ? 'selected' : '' ?>>
                            <?= e($st['fullname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Service Type</label>
                <select name="service" class="form-select form-select-sm">
                    <option value="">-- All Services --</option>
                    <option value="Installation" <?= $serviceFilter === 'Installation' ? 'selected' : '' ?>>On-Site Installation</option>
                    <option value="Delivery" <?= $serviceFilter === 'Delivery' ? 'selected' : '' ?>>Delivery</option>
                    <option value="Shop Pickup" <?= $serviceFilter === 'Shop Pickup' ? 'selected' : '' ?>>Shop Pickup</option>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> View Schedule
                </button>
                <a href="<?= BASE_URL ?>/modules/jobs/calendar.php" class="btn btn-light border btn-sm">Current</a>
            </div>
        </form>
    </div>
</div>

<!-- Schedule Days Display -->
<?php if (empty($jobsByDate)): ?>
    <div class="card shadow-sm p-5 text-center">
        <i class="fa-solid fa-calendar-xmark fa-3x text-muted opacity-50 mb-3"></i>
        <h5 class="fw-bold text-muted">No Scheduled Jobs Found</h5>
        <p class="text-secondary small mb-0">No active installations or deliveries scheduled for <?= date('F Y', strtotime($selectedMonth . '-01')) ?>.</p>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($jobsByDate as $date => $dayJobs): ?>
            <?php 
            $isToday = ($date === date('Y-m-d'));
            $isPast = ($date < date('Y-m-d'));
            $dayOfWeek = date('l', strtotime($date));
            $formattedDate = date('F d, Y', strtotime($date));

            // Check if multiple jobs assigned to same staff on this day
            $staffCount = [];
            foreach ($dayJobs as $dj) {
                $staffCount[$dj['assigned_staff_id']] = ($staffCount[$dj['assigned_staff_id']] ?? 0) + 1;
            }
            $dayHasConflict = max($staffCount) > 1;
            ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card shadow-sm h-100 <?= $isToday ? 'border-primary border-2' : '' ?>">
                    <div class="card-header d-flex justify-content-between align-items-center <?= $isToday ? 'bg-primary text-white' : 'bg-light text-dark' ?>">
                        <div>
                            <span class="fw-bold fs-6"><?= $formattedDate ?></span>
                            <div class="small <?= $isToday ? 'text-white-50' : 'text-muted' ?>"><?= $dayOfWeek ?></div>
                        </div>
                        <div>
                            <?php if ($isToday): ?>
                                <span class="badge bg-danger shadow-sm">TODAY</span>
                            <?php endif; ?>
                            <span class="badge <?= $isToday ? 'bg-light text-dark' : 'bg-secondary' ?>">
                                <?= count($dayJobs) ?> <?= count($dayJobs) === 1 ? 'Job' : 'Jobs' ?>
                            </span>
                        </div>
                    </div>

                    <div class="card-body p-2 d-flex flex-column gap-2">
                        <?php if ($dayHasConflict): ?>
                            <div class="alert alert-warning py-1 px-2 small mb-1">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Multi-job day for same lead staff. Check workload capacity!
                            </div>
                        <?php endif; ?>

                        <?php foreach ($dayJobs as $j): ?>
                            <div class="p-2 border rounded bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $j['id'] ?>" class="fw-bold text-decoration-none">
                                        <?= e($j['job_number']) ?>
                                    </a>
                                    <?= renderStatusBadge($j['status']) ?>
                                </div>
                                <div class="fw-semibold small text-dark"><?= e($j['customer_name']) ?></div>
                                <div class="small text-muted text-truncate" title="<?= e($j['installation_address']) ?>">
                                    <i class="fa-solid fa-location-dot me-1 text-danger"></i> <?= e($j['installation_address']) ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top small">
                                    <span class="text-secondary"><i class="fa-solid fa-user me-1"></i> <?= e($j['staff_name']) ?></span>
                                    <span class="badge bg-light text-dark border"><?= e($j['service_type']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
