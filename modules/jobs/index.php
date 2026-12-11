<?php
/**
 * Job Orders Directory & Shop Floor Pipeline
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Job Orders";
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$user = currentUser();
$userRole = (int)$_SESSION['role_id'];

$statusFilter = sanitize($_GET['status'] ?? '');
$staffFilter = (int)($_GET['staff_id'] ?? 0);

// Fabrication staff by default see their own assigned jobs if staffFilter is not explicitly set
if ($userRole === ROLE_FABRICATOR && empty($_GET['staff_id']) && !isset($_GET['all'])) {
    $staffFilter = (int)$_SESSION['user_id'];
}

// Fetch Staff members for filter
$staffList = $pdo->query("SELECT id, fullname FROM users WHERE role_id = " . ROLE_FABRICATOR . " OR role_id = " . ROLE_OWNER . " ORDER BY fullname ASC")->fetchAll();

$sql = "
    SELECT j.*, o.order_number, c.name as customer_name, c.contact_number, u.fullname as staff_name,
           (SELECT COUNT(*) FROM job_materials_used WHERE job_order_id = j.id) as materials_logged_count
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON j.assigned_staff_id = u.id
";

$where = [];
$params = [];

if (!empty($statusFilter)) {
    $where[] = "j.status = ?";
    $params[] = $statusFilter;
}

if ($staffFilter > 0) {
    $where[] = "j.assigned_staff_id = ?";
    $params[] = $staffFilter;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY j.installation_delivery_date ASC, j.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-hammer text-primary me-2"></i> Fabrication & Installation Job Orders
        </h4>
        <small class="text-muted">Shop floor traveler tracking, materials consumption, and delivery scheduling</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/jobs/calendar.php" class="btn btn-outline-primary btn-sm shadow-sm">
            <i class="fa-solid fa-calendar-days me-1"></i> Schedule Calendar
        </a>
        <?php if ($userRole === ROLE_OWNER || $userRole === ROLE_SALES): ?>
            <a href="<?= BASE_URL ?>/modules/orders/index.php" class="btn btn-primary btn-sm shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Dispatch from Orders
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Status:</span>
            <a href="<?= BASE_URL ?>/modules/jobs/index.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">All Jobs</a>
            <a href="<?= BASE_URL ?>/modules/jobs/index.php?status=Pending" class="btn btn-sm <?= $statusFilter === 'Pending' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">Pending</a>
            <a href="<?= BASE_URL ?>/modules/jobs/index.php?status=In+Fabrication" class="btn btn-sm <?= $statusFilter === 'In Fabrication' ? 'btn-primary' : 'btn-outline-primary' ?>">In Fabrication</a>
            <a href="<?= BASE_URL ?>/modules/jobs/index.php?status=Ready+for+Install%2FDelivery" class="btn btn-sm <?= $statusFilter === 'Ready for Install/Delivery' ? 'btn-info text-dark' : 'btn-outline-info text-dark' ?>">Ready for Install</a>
            <a href="<?= BASE_URL ?>/modules/jobs/index.php?status=Completed" class="btn btn-sm <?= $statusFilter === 'Completed' ? 'btn-success' : 'btn-outline-success' ?>">Completed</a>
            
            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="small fw-bold text-muted">Staff:</span>
                <select onchange="location = this.value;" class="form-select form-select-sm" style="width: auto;">
                    <option value="<?= BASE_URL ?>/modules/jobs/index.php?all=1">All Staff Members</option>
                    <?php foreach ($staffList as $st): ?>
                        <option value="<?= BASE_URL ?>/modules/jobs/index.php?staff_id=<?= $st['id'] ?>" <?= ($staffFilter === (int)$st['id']) ? 'selected' : '' ?>>
                            <?= e($st['fullname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Job #</th>
                        <th>Order #</th>
                        <th>Customer & Site</th>
                        <th>Service Type</th>
                        <th>Target Date</th>
                        <th>Lead Staff</th>
                        <th class="text-center">Materials Logged</th>
                        <th>Status</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $j['id'] ?>" class="fw-bold text-decoration-none">
                                    <?= e($j['job_number']) ?>
                                </a>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $j['order_id'] ?>" class="text-decoration-none text-secondary small">
                                    <?= e($j['order_number']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($j['customer_name']) ?></div>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;" title="<?= e($j['installation_address']) ?>">
                                    <?= e($j['installation_address']) ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($j['service_type']) ?></span>
                            </td>
                            <td>
                                <strong class="<?= $j['installation_delivery_date'] === date('Y-m-d') ? 'text-danger' : 'text-dark' ?>">
                                    <?= formatDate($j['installation_delivery_date']) ?>
                                </strong>
                            </td>
                            <td><?= e($j['staff_name']) ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border"><?= (int)$j['materials_logged_count'] ?> items</span>
                            </td>
                            <td><?= renderStatusBadge($j['status']) ?></td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $j['id'] ?>" class="btn btn-outline-secondary" title="View Job Floor Traveler">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/jobs/record_materials.php?id=<?= $j['id'] ?>" class="btn btn-outline-primary" title="Record Actual Materials Used">
                                        <i class="fa-solid fa-boxes-packing"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/jobs/print.php?id=<?= $j['id'] ?>" target="_blank" class="btn btn-outline-dark" title="Print Workshop Traveler">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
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
