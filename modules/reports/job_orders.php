<?php
/**
 * Job Orders Report by Staff & Status
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Job Orders Report";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$startDate = sanitize($_GET['start_date'] ?? date('Y-01-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));
$status = sanitize($_GET['status'] ?? '');
$staffId = (int)($_GET['staff_id'] ?? 0);
$export = ($_GET['export'] ?? '') === 'csv';

$staffList = $pdo->query("SELECT id, fullname FROM users WHERE role_id = " . ROLE_FABRICATOR . " OR role_id = " . ROLE_OWNER . " ORDER BY fullname ASC")->fetchAll();

$sql = "
    SELECT j.*, o.order_number, c.name as customer_name, c.contact_number,
           u.fullname as staff_name, creator.fullname as creator_name
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON j.assigned_staff_id = u.id
    JOIN users creator ON j.created_by = creator.id
    WHERE j.installation_delivery_date BETWEEN ? AND ?
";

$params = [$startDate, $endDate];

if (!empty($status)) {
    $sql .= " AND j.status = ?";
    $params[] = $status;
}

if ($staffId > 0) {
    $sql .= " AND j.assigned_staff_id = ?";
    $params[] = $staffId;
}

$sql .= " ORDER BY j.installation_delivery_date ASC, j.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// CSV Export
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Russel_Job_Orders_Report_' . $startDate . '_to_' . $endDate . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Job Number', 'Order Number', 'Customer', 'Service Type', 'Lead Staff', 'Start Date', 'Target Date', 'Completion Date', 'Status', 'Site Address']);

    foreach ($rows as $r) {
        fputcsv($output, [
            $r['job_number'],
            $r['order_number'],
            $r['customer_name'],
            $r['service_type'],
            $r['staff_name'],
            $r['fabrication_start_date'],
            $r['installation_delivery_date'],
            $r['completion_date'] ?: 'N/A',
            $r['status'],
            $r['installation_address']
        ]);
    }
    fclose($output);
    exit;
}

$totalJobs = count($rows);
$completedCount = 0;
$inProgressCount = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'Completed') $completedCount++;
    if ($r['status'] === 'In Fabrication' || $r['status'] === 'Finishing') $inProgressCount++;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/reports/index.php">Reports</a></li>
                <li class="breadcrumb-item active">Job Orders Report</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-user-gear text-info me-2"></i> Job Orders by Staff & Status Report
        </h4>
        <small class="text-muted">Target dates: <strong><?= formatDate($startDate) ?></strong> to <strong><?= formatDate($endDate) ?></strong></small>
    </div>
    
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
        <a href="<?= BASE_URL ?>/modules/reports/job_orders.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&status=<?= urlencode($status) ?>&staff_id=<?= $staffId ?>&export=csv" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Export to CSV
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form action="<?= BASE_URL ?>/modules/reports/job_orders.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">From Target Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">To Target Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>" required>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Job Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- All Statuses --</option>
                    <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Materials Ready" <?= $status === 'Materials Ready' ? 'selected' : '' ?>>Materials Ready</option>
                    <option value="In Fabrication" <?= $status === 'In Fabrication' ? 'selected' : '' ?>>In Fabrication</option>
                    <option value="Finishing" <?= $status === 'Finishing' ? 'selected' : '' ?>>Finishing</option>
                    <option value="Ready for Install/Delivery" <?= $status === 'Ready for Install/Delivery' ? 'selected' : '' ?>>Ready for Install</option>
                    <option value="Completed" <?= $status === 'Completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="Cancelled" <?= $status === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Lead Staff</label>
                <select name="staff_id" class="form-select form-select-sm">
                    <option value="">-- All Staff --</option>
                    <?php foreach ($staffList as $st): ?>
                        <option value="<?= $st['id'] ?>" <?= ($staffId === (int)$st['id']) ? 'selected' : '' ?>>
                            <?= e($st['fullname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                <a href="<?= BASE_URL ?>/modules/reports/job_orders.php" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold text-uppercase">Total Dispatched Jobs</div>
            <h3 class="fw-bold my-1 text-primary"><?= $totalJobs ?></h3>
            <small class="text-muted">In selected period</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold text-uppercase">Completed & Turnover</div>
            <h3 class="fw-bold my-1 text-success"><?= $completedCount ?></h3>
            <small class="text-muted">Successfully finished & delivered</small>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 bg-white shadow-sm p-3 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold text-uppercase">Currently In Fabrication</div>
            <h3 class="fw-bold my-1 text-warning"><?= $inProgressCount ?></h3>
            <small class="text-muted">Active shop floor production</small>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold text-dark">
        <i class="fa-solid fa-list-check me-2 text-primary"></i> Production Log
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Job #</th>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Lead Staff</th>
                        <th>Start Date</th>
                        <th>Target Date</th>
                        <th>Completed</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="9" class="text-center p-4 text-muted">No job orders match criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <strong class="font-monospace text-primary"><?= e($r['job_number']) ?></strong>
                                </td>
                                <td><?= e($r['order_number']) ?></td>
                                <td>
                                    <strong><?= e($r['customer_name']) ?></strong>
                                    <div class="small text-muted text-truncate" style="max-width: 180px;"><?= e($r['installation_address']) ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($r['service_type']) ?></span></td>
                                <td><strong><?= e($r['staff_name']) ?></strong></td>
                                <td><?= formatDate($r['fabrication_start_date']) ?></td>
                                <td><strong><?= formatDate($r['installation_delivery_date']) ?></strong></td>
                                <td><?= $r['completion_date'] ? formatDate($r['completion_date']) : '-' ?></td>
                                <td><?= renderStatusBadge($r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
