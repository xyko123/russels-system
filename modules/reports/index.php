<?php
/**
 * Reports Navigation Center
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Reports & Analytics Center";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SECRETARY, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

// Summary quick counts
$currentMonth = date('Y-m');
$monthlySales = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '{$currentMonth}'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$lowStockCount = getLowStockCount();
$totalReceivables = (float)$pdo->query("SELECT COALESCE(SUM(balance), 0) FROM orders WHERE payment_status != 'Paid' AND order_status != 'Cancelled'")->fetchColumn();

include __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-0 text-dark">
        <i class="fa-solid fa-chart-line text-primary me-2"></i> Reports & Business Analytics
    </h4>
    <small class="text-muted">Exportable and printable financial, operational, and inventory reports for Russel's Glass, Wood & Metals</small>
</div>

<!-- 6 Core Reports Grid -->
<div class="row g-4">
    <!-- 1. Sales Report -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-top border-4 border-success">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="p-3 bg-success bg-opacity-10 rounded text-success">
                            <i class="fa-solid fa-cash-register fa-2x"></i>
                        </div>
                        <span class="badge bg-success bg-opacity-25 text-success">Revenue</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">Sales & Revenue Report</h5>
                    <p class="text-secondary small mb-3">Itemized payment collections by date range, payment methods (Cash, GCash, Bank), and revenue trends.</p>
                </div>
                <div>
                    <div class="small text-muted mb-2">This Month: <strong><?= formatCurrency($monthlySales) ?></strong></div>
                    <a href="<?= BASE_URL ?>/modules/reports/sales.php" class="btn btn-outline-success btn-sm w-100">
                        <i class="fa-solid fa-arrow-right me-1"></i> Generate Sales Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Orders Report -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-top border-4 border-primary">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="p-3 bg-primary bg-opacity-10 rounded text-primary">
                            <i class="fa-solid fa-cart-shopping fa-2x"></i>
                        </div>
                        <span class="badge bg-primary bg-opacity-25 text-primary">Orders</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">Orders Report by Status</h5>
                    <p class="text-secondary small mb-3">Order volume breakdown by status (Pending, In Progress, Ready, Completed, Cancelled) and client contracts.</p>
                </div>
                <div>
                    <div class="small text-muted mb-2">Total Lifetime: <strong><?= $totalOrders ?> Orders</strong></div>
                    <a href="<?= BASE_URL ?>/modules/reports/orders.php" class="btn btn-outline-primary btn-sm w-100">
                        <i class="fa-solid fa-arrow-right me-1"></i> Generate Orders Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Inventory & Low Stock Report -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-top border-4 border-danger">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="p-3 bg-danger bg-opacity-10 rounded text-danger">
                            <i class="fa-solid fa-boxes-stacked fa-2x"></i>
                        </div>
                        <span class="badge bg-danger bg-opacity-25 text-danger">Stock Alert</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">Inventory & Low-Stock Report</h5>
                    <p class="text-secondary small mb-3">Stock valuation, unit cost vs selling rates, reorder thresholds, and critical shortage alerts.</p>
                </div>
                <div>
                    <div class="small text-danger fw-bold mb-2"><?= $lowStockCount ?> items currently at or below reorder level</div>
                    <a href="<?= BASE_URL ?>/modules/reports/inventory.php" class="btn btn-outline-danger btn-sm w-100">
                        <i class="fa-solid fa-arrow-right me-1"></i> Generate Inventory Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Materials Consumed Per Job -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-top border-4 border-warning">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="p-3 bg-warning bg-opacity-10 rounded text-warning">
                            <i class="fa-solid fa-hammer fa-2x"></i>
                        </div>
                        <span class="badge bg-warning bg-opacity-25 text-dark">Shop Floor</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">Materials Used Per Job</h5>
                    <p class="text-secondary small mb-3">Audit report of actual raw materials (glass sheets, lumber, metal tubes) consumed per fabrication order.</p>
                </div>
                <div>
                    <div class="small text-muted mb-2">Essential for job order cost reconciliation</div>
                    <a href="<?= BASE_URL ?>/modules/reports/materials_used.php" class="btn btn-outline-warning text-dark btn-sm w-100">
                        <i class="fa-solid fa-arrow-right me-1"></i> Generate Materials Used Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. Job Orders Report -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-top border-4 border-info">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="p-3 bg-info bg-opacity-10 rounded text-info">
                            <i class="fa-solid fa-user-gear fa-2x"></i>
                        </div>
                        <span class="badge bg-info bg-opacity-25 text-info">Productivity</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">Job Orders by Staff & Status</h5>
                    <p class="text-secondary small mb-3">Fabrication throughput, on-time delivery metrics, and staff workload distribution.</p>
                </div>
                <div>
                    <div class="small text-muted mb-2">Track fabricator & installer turnaround</div>
                    <a href="<?= BASE_URL ?>/modules/reports/job_orders.php" class="btn btn-outline-info text-dark btn-sm w-100">
                        <i class="fa-solid fa-arrow-right me-1"></i> Generate Job Orders Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. Receivables Report -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-top border-4 border-secondary">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="p-3 bg-secondary bg-opacity-10 rounded text-secondary">
                            <i class="fa-solid fa-hand-holding-dollar fa-2x"></i>
                        </div>
                        <span class="badge bg-secondary bg-opacity-25 text-dark">Receivables</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">Unpaid Balances / Receivables</h5>
                    <p class="text-secondary small mb-3">Outstanding customer receivables aging report, uncollected balances, and client contact details.</p>
                </div>
                <div>
                    <div class="small text-danger fw-bold mb-2">Total Unpaid: <?= formatCurrency($totalReceivables) ?></div>
                    <a href="<?= BASE_URL ?>/modules/reports/receivables.php" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fa-solid fa-arrow-right me-1"></i> Generate Receivables Report
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
