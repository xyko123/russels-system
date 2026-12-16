<?php
/**
 * Executive Dashboard & Operations Hub
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Dashboard";
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentMonth = date('Y-m');
$today = date('Y-m-d');
$userRole = (int)$_SESSION['role_id'];

// 1. KPI Queries
// Monthly Orders count & Total Value
$stmtOrders = $pdo->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_val FROM orders WHERE DATE_FORMAT(order_date, '%Y-%m') = ? AND order_status != 'Cancelled'");
$stmtOrders->execute([$currentMonth]);
$orderStats = $stmtOrders->fetch();

// Total Pending / Active Jobs
$stmtJobs = $pdo->query("SELECT COUNT(*) FROM job_orders WHERE status NOT IN ('Completed', 'Cancelled')");
$activeJobsCount = (int)$stmtJobs->fetchColumn();

// Low Stock Items Count
$lowStockCount = getLowStockCount();

// Total Receivables (Unpaid Customer Balances)
$stmtBal = $pdo->query("SELECT COALESCE(SUM(balance), 0) FROM orders WHERE payment_status != 'Paid' AND order_status != 'Cancelled'");
$totalReceivables = (float)$stmtBal->fetchColumn();

// 2. Today's and Upcoming Installations / Deliveries (Next 7 days)
$stmtUpcoming = $pdo->prepare("
    SELECT j.*, o.order_number, c.name as customer_name, c.contact_number, u.fullname as staff_name
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON j.assigned_staff_id = u.id
    WHERE j.status NOT IN ('Completed', 'Cancelled')
      AND j.installation_delivery_date >= ?
    ORDER BY j.installation_delivery_date ASC
    LIMIT 6
");
$stmtUpcoming->execute([$today]);
$upcomingDeliveries = $stmtUpcoming->fetchAll();

// 3. Materials currently at or below reorder level
$stmtLowStock = $pdo->query("
    SELECT m.*, c.category_name, s.supplier_name
    FROM materials m
    JOIN material_categories c ON m.category_id = c.id
    LEFT JOIN suppliers s ON m.supplier_id = s.id
    WHERE m.quantity_on_hand <= m.reorder_level
    ORDER BY (m.quantity_on_hand - m.reorder_level) ASC
    LIMIT 6
");
$lowStockItems = $stmtLowStock->fetchAll();

// 4. Monthly Sales Data for Chart.js (Last 6 Months)
$salesChartLabels = [];
$salesChartData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $salesChartLabels[] = $label;

    $stmtMonth = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?");
    $stmtMonth->execute([$m]);
    $salesChartData[] = (float)$stmtMonth->fetchColumn();
}

// 5. Jobs by Status distribution for Donut Chart
$stmtJobStatus = $pdo->query("SELECT status, COUNT(*) as count FROM job_orders GROUP BY status");
$jobStatusCounts = $stmtJobStatus->fetchAll(PDO::FETCH_KEY_PAIR);

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-gauge-high text-primary me-2"></i> Operation Dashboard
        </h4>
        <small class="text-muted">Welcome back, <strong><?= e($_SESSION['fullname']) ?></strong> (<?= e($_SESSION['role_name']) ?>)</small>
    </div>
    
    <div class="d-flex flex-wrap gap-2">
        <?php if ($userRole === ROLE_OWNER || $userRole === ROLE_SECRETARY): ?>
            <a href="<?= BASE_URL ?>/modules/quotations/create.php" class="btn btn-primary btn-sm shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> New Quotation
            </a>
            <a href="<?= BASE_URL ?>/modules/orders/create.php" class="btn btn-outline-primary btn-sm shadow-sm">
                <i class="fa-solid fa-cart-plus me-1"></i> New Order
            </a>
        <?php endif; ?>
        <?php if ($userRole === ROLE_OWNER || $userRole === ROLE_CASHIER): ?>
            <a href="<?= BASE_URL ?>/modules/payments/split_billing.php" class="btn btn-success btn-sm shadow-sm">
                <i class="fa-solid fa-qrcode me-1"></i> Split-Billing POS
            </a>
            <a href="<?= BASE_URL ?>/modules/payments/index.php" class="btn btn-outline-success btn-sm shadow-sm">
                <i class="fa-solid fa-cash-register me-1"></i> Payments &amp; OR
            </a>
        <?php endif; ?>
        <?php if ($userRole !== ROLE_CASHIER): ?>
            <a href="<?= BASE_URL ?>/modules/jobs/calendar.php" class="btn btn-light btn-sm border shadow-sm">
                <i class="fa-solid fa-calendar-days me-1"></i> Schedule
            </a>
        <?php endif; ?>
        <?php if ($userRole === ROLE_OWNER): ?>
            <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="fa-solid fa-shield-halved me-1"></i> Role Privileges
            </a>
        <?php endif; ?>
    </div>
</div>

<?php
$roleScopeMap = [
    ROLE_OWNER => [
        'accent' => 'primary',
        'icon'   => 'fa-crown',
        'label'  => 'Owner / Manager Workspace',
        'desc'   => 'Full executive access across Front Office, Billing/POS, Workshop Jobs, Inventory, Reports, and RBAC User Management.',
        'chips'  => ['Orders & BOM', 'PayMongo & OR#', 'Job Schedule', 'Inventory & Suppliers', 'All Reports', 'User & Role Control'],
    ],
    ROLE_SECRETARY => [
        'accent' => 'info',
        'icon'   => 'fa-clipboard-user',
        'label'  => 'Secretary Workspace',
        'desc'   => 'Front Office & Operations scope: Customers, Inquiries, Quotations, Orders/BOM, Job Scheduling, Inventory, and Operational Reports.',
        'chips'  => ['Customers & Inquiries', 'Quotations & Orders', 'Job Schedule', 'Stock-In & Suppliers', 'Operational Reports'],
    ],
    ROLE_CASHIER => [
        'accent' => 'success',
        'icon'   => 'fa-cash-register',
        'label'  => 'Cashier Workspace',
        'desc'   => 'Billing & Collections scope: Order Balances, Walk-In Cash & BIR OR#, PayMongo QR Ph Split-Billing, and Financial Reports.',
        'chips'  => ['Order Balances', 'Payments & BIR OR#', 'Split-Billing POS', 'Sales & Receivables Reports'],
    ],
    ROLE_FABRICATOR => [
        'accent' => 'warning',
        'icon'   => 'fa-hammer',
        'label'  => 'Fabricator Workspace',
        'desc'   => 'Workshop scope: Assigned Job Orders, Installation Calendar, and Materials Stock Usage.',
        'chips'  => ['Job Orders', 'Delivery Calendar', 'Materials Stock'],
    ],
];
$activeRoleScope = $roleScopeMap[$userRole] ?? $roleScopeMap[ROLE_FABRICATOR];
?>
<div class="card shadow-sm mb-4 border-start border-4 border-<?= $activeRoleScope['accent'] ?>">
    <div class="card-body py-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
        <div class="d-flex align-items-start align-items-sm-center gap-3">
            <span class="p-2 rounded bg-<?= $activeRoleScope['accent'] ?> bg-opacity-10 text-<?= $activeRoleScope['accent'] ?>">
                <i class="fa-solid <?= $activeRoleScope['icon'] ?> fa-lg"></i>
            </span>
            <div>
                <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                    <?= e($activeRoleScope['label']) ?>
                </div>
                <div class="small text-muted"><?= e($activeRoleScope['desc']) ?></div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <?php foreach ($activeRoleScope['chips'] as $chip): ?>
                <span class="badge bg-<?= $activeRoleScope['accent'] ?> bg-opacity-10 text-<?= $activeRoleScope['accent'] ?> border border-<?= $activeRoleScope['accent'] ?> border-opacity-25">
                    <i class="fa-solid fa-check me-1"></i><?= e($chip) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <!-- Monthly Orders -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Orders (This Month)</div>
                        <h3 class="fw-bold my-1 text-primary"><?= (int)$orderStats['count'] ?></h3>
                        <small class="text-muted"><?= formatCurrency($orderStats['total_val']) ?> total</small>
                    </div>
                    <div class="p-3 bg-primary bg-opacity-10 rounded text-primary">
                        <i class="fa-solid fa-cart-shopping fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Jobs in Shop -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Active Job Orders</div>
                        <h3 class="fw-bold my-1 text-warning"><?= $activeJobsCount ?></h3>
                        <small class="text-muted">In fabrication / install</small>
                    </div>
                    <div class="p-3 bg-warning bg-opacity-10 rounded text-warning">
                        <i class="fa-solid fa-hammer fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm border-start border-4 <?= $lowStockCount > 0 ? 'border-danger' : 'border-success' ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Low Stock Materials</div>
                        <h3 class="fw-bold my-1 <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>"><?= $lowStockCount ?></h3>
                        <small class="text-muted"><?= $lowStockCount > 0 ? 'Requires restocking' : 'Stock levels optimal' ?></small>
                    </div>
                    <div class="p-3 <?= $lowStockCount > 0 ? 'bg-danger' : 'bg-success' ?> bg-opacity-10 rounded <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>">
                        <i class="fa-solid fa-boxes-stacked fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Receivables -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Receivables Balance</div>
                        <h3 class="fw-bold my-1 text-info"><?= formatCurrency($totalReceivables) ?></h3>
                        <small class="text-muted">Uncollected customer balances</small>
                    </div>
                    <div class="p-3 bg-info bg-opacity-10 rounded text-info">
                        <i class="fa-solid fa-hand-holding-dollar fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts & Highlights Row -->
<div class="row g-4 mb-4">
    <!-- Monthly Revenue Trend (Chart.js) -->
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="text-dark fw-bold">
                    <i class="fa-solid fa-chart-column text-primary me-2"></i> Monthly Revenue Trend (Payments Received)
                </span>
                <span class="badge bg-light text-dark border">Last 6 Months</span>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="110"></canvas>
            </div>
        </div>
    </div>

    <!-- Quick Status Breakdown -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-pie-chart text-warning me-2"></i> Job Status Distribution
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <canvas id="jobStatusChart" height="180"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Schedules & Low Stock Materials Row -->
<div class="row g-4">
    <!-- Upcoming Installations / Deliveries -->
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-truck-fast text-primary me-2"></i> Upcoming Deliveries & Installations
                </span>
                <a href="<?= BASE_URL ?>/modules/jobs/calendar.php" class="btn btn-outline-secondary btn-sm py-0">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcomingDeliveries)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-solid fa-calendar-check fa-2x mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No pending installations or deliveries scheduled for the upcoming week.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Job #</th>
                                    <th>Customer & Address</th>
                                    <th>Service</th>
                                    <th>Date</th>
                                    <th>Lead Staff</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingDeliveries as $job): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>/modules/jobs/view.php?id=<?= $job['id'] ?>" class="fw-bold text-decoration-none">
                                                <?= e($job['job_number']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= e($job['customer_name']) ?></div>
                                            <small class="text-muted text-truncate d-inline-block" style="max-width: 180px;">
                                                <?= e($job['installation_address']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?= e($job['service_type']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="<?= $job['installation_delivery_date'] === $today ? 'text-danger' : 'text-dark' ?>">
                                                <?= formatDate($job['installation_delivery_date']) ?>
                                            </strong>
                                            <?php if ($job['installation_delivery_date'] === $today): ?>
                                                <span class="badge bg-danger ms-1">Today</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($job['staff_name']) ?></td>
                                        <td><?= renderStatusBadge($job['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Critical Low Stock Alerts -->
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> Low Stock Materials Alert
                </span>
                <a href="<?= BASE_URL ?>/modules/inventory/index.php?filter=low" class="btn btn-outline-danger btn-sm py-0">Inventory</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($lowStockItems)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-solid fa-circle-check fa-2x mb-2 text-success opacity-50"></i>
                        <p class="mb-0">All raw materials have sufficient stock on hand.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Material</th>
                                    <th>Category</th>
                                    <th class="text-end">On Hand</th>
                                    <th class="text-end">Reorder</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockItems as $mat): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= e($mat['material_name']) ?></div>
                                            <small class="text-muted"><?= e($mat['material_code']) ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e($mat['category_name']) ?></span></td>
                                        <td class="text-end text-danger fw-bold">
                                            <?= number_format((float)$mat['quantity_on_hand'], 1) ?> <?= e($mat['unit']) ?>
                                        </td>
                                        <td class="text-end text-muted">
                                            <?= number_format((float)$mat['reorder_level'], 1) ?> <?= e($mat['unit']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Sales Trend Bar/Line Chart
    const salesCtx = document.getElementById('salesChart');
    if (salesCtx) {
        new Chart(salesCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($salesChartLabels) ?>,
                datasets: [{
                    label: 'Revenue Received (PHP)',
                    data: <?= json_encode($salesChartData) ?>,
                    backgroundColor: 'rgba(37, 99, 235, 0.7)',
                    borderColor: 'rgb(37, 99, 235)',
                    borderWidth: 1.5,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱ ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // 2. Job Status Donut Chart
    const jobCtx = document.getElementById('jobStatusChart');
    if (jobCtx) {
        const statusMap = <?= json_encode($jobStatusCounts) ?>;
        new Chart(jobCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusMap),
                datasets: [{
                    data: Object.values(statusMap),
                    backgroundColor: [
                        '#f59e0b', // Pending (amber)
                        '#06b6d4', // Materials Ready (cyan)
                        '#3b82f6', // In Fabrication (blue)
                        '#64748b', // Finishing (slate)
                        '#0ea5e9', // Ready (sky)
                        '#10b981', // Completed (emerald)
                        '#ef4444'  // Cancelled (red)
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
