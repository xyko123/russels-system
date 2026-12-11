<?php
/**
 * Role-Based Sidebar Navigation
 * Russel's Glass, Wood and Metals
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';

$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$userRole = (int)($_SESSION['role_id'] ?? 0);

function isActive(string $segment, string $uri): string {
    return str_contains($uri, $segment) ? 'active' : '';
}
?>
<nav id="sidebar">
    <!-- Brand Banner -->
    <div class="sidebar-brand d-flex align-items-center gap-2">
        <i class="fa-solid fa-shapes fa-xl text-warning"></i>
        <div>
            <h6 class="text-white mb-0 fw-bold tracking-tight"><?= APP_SHORT_NAME ?></h6>
            <small class="text-secondary" style="font-size: 0.68rem;">Digos City Workshop</small>
        </div>
    </div>

    <div class="flex-grow-1 overflow-y-auto py-2">
        <!-- Main Section -->
        <div class="sidebar-heading">Main Navigation</div>
        <ul class="nav flex-column mb-1">
            <li class="nav-item">
                <a class="nav-link <?= isActive('/dashboard/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/dashboard/index.php">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
            </li>
        </ul>

        <!-- Sales & Customer Management -->
        <?php if ($userRole === ROLE_OWNER || $userRole === ROLE_SALES): ?>
            <div class="sidebar-heading">Sales & Orders</div>
            <ul class="nav flex-column mb-1">
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/customers/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/customers/index.php">
                        <i class="fa-solid fa-address-book"></i> Customers
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/inquiries/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/inquiries/index.php">
                        <i class="fa-solid fa-comments"></i> Inquiries
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/quotations/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/quotations/index.php">
                        <i class="fa-solid fa-file-invoice-dollar"></i> Quotations
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/orders/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/orders/index.php">
                        <i class="fa-solid fa-cart-shopping"></i> Orders & Check
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/payments/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/payments/index.php">
                        <i class="fa-solid fa-cash-register"></i> Payments & OR
                    </a>
                </li>
            </ul>
        <?php endif; ?>

        <!-- Workshop & Fabrication -->
        <div class="sidebar-heading">Workshop & Jobs</div>
        <ul class="nav flex-column mb-1">
            <li class="nav-item">
                <a class="nav-link <?= isActive('/jobs/', $currentUri) && !isActive('/calendar', $currentUri) ?>" href="<?= BASE_URL ?>/modules/jobs/index.php">
                    <i class="fa-solid fa-hammer"></i> Job Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= isActive('/jobs/calendar.php', $currentUri) ?>" href="<?= BASE_URL ?>/modules/jobs/calendar.php">
                    <i class="fa-solid fa-calendar-days"></i> Schedule / Calendar
                </a>
            </li>
        </ul>

        <!-- Materials & Inventory -->
        <div class="sidebar-heading">Inventory & Supplies</div>
        <ul class="nav flex-column mb-1">
            <li class="nav-item">
                <a class="nav-link <?= isActive('/inventory/', $currentUri) && !isActive('/movements', $currentUri) && !isActive('/stock_in', $currentUri) ?>" href="<?= BASE_URL ?>/modules/inventory/index.php">
                    <i class="fa-solid fa-boxes-stacked"></i> Materials Inventory
                </a>
            </li>
            <?php if ($userRole === ROLE_OWNER || $userRole === ROLE_SALES): ?>
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/inventory/stock_in.php', $currentUri) ?>" href="<?= BASE_URL ?>/modules/inventory/stock_in.php">
                        <i class="fa-solid fa-truck-ramp-box"></i> Stock-In Delivery
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/suppliers/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/suppliers/index.php">
                        <i class="fa-solid fa-truck-field"></i> Suppliers
                    </a>
                </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?= isActive('/inventory/movements.php', $currentUri) ?>" href="<?= BASE_URL ?>/modules/inventory/movements.php">
                    <i class="fa-solid fa-list-check"></i> Stock Movements
                </a>
            </li>
        </ul>

        <!-- Reports (Owner and Sales Staff) -->
        <?php if ($userRole === ROLE_OWNER || $userRole === ROLE_SALES): ?>
            <div class="sidebar-heading">Reports & Analytics</div>
            <ul class="nav flex-column mb-1">
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/reports/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/reports/index.php">
                        <i class="fa-solid fa-chart-line"></i> Reports Center
                    </a>
                </li>
            </ul>
        <?php endif; ?>

        <!-- Administration (Owner Only) -->
        <?php if ($userRole === ROLE_OWNER): ?>
            <div class="sidebar-heading">Administration</div>
            <ul class="nav flex-column mb-1">
                <li class="nav-item">
                    <a class="nav-link <?= isActive('/users/', $currentUri) ?>" href="<?= BASE_URL ?>/modules/users/index.php">
                        <i class="fa-solid fa-users-gear"></i> User Management
                    </a>
                </li>
            </ul>
        <?php endif; ?>
    </div>

    <!-- Quick Footer Status inside Sidebar -->
    <div class="p-3 border-top border-secondary border-opacity-25 small text-secondary">
        <div><i class="fa-solid fa-clock me-1"></i> <?= date('h:i A') ?></div>
        <div style="font-size: 0.7rem;">PHP 8 + MariaDB Capstone</div>
    </div>
</nav>
