<?php
/**
 * Top Navigation Bar
 * Russel's Glass, Wood and Metals
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/functions.php';

$lowStockCount = getLowStockCount();
$user = currentUser();
?>
<nav class="navbar top-navbar navbar-expand px-3 d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
        <!-- Sidebar Toggle -->
        <button id="sidebarToggle" class="btn btn-outline-secondary btn-sm" type="button" title="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
        </button>
        
        <div class="d-none d-md-flex align-items-center gap-2">
            <span class="fw-semibold text-secondary small">
                <i class="fa-solid fa-location-dot text-danger me-1"></i> Roxas Ext., Digos City
            </span>
            <?php
                $roleIdNav = (int)($user['role_id'] ?? 0);
                $roleBadgeClass = match ($roleIdNav) {
                    ROLE_OWNER     => 'bg-primary',
                    ROLE_SECRETARY => 'bg-info text-dark',
                    ROLE_CASHIER   => 'bg-success',
                    default        => 'bg-warning text-dark',
                };
            ?>
            <span class="badge <?= $roleBadgeClass ?> rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                <i class="fa-solid fa-user-shield me-1"></i><?= e($user['role_name'] ?? 'Staff') ?>
            </span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Low Stock Warning Icon if >= 1 (Hidden for Cashier) -->
        <?php if ($lowStockCount > 0 && $roleIdNav !== ROLE_CASHIER): ?>
            <a href="<?= BASE_URL ?>/modules/inventory/index.php?filter=low" class="btn btn-sm btn-outline-danger position-relative" title="Low Stock Materials Alert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span class="d-none d-sm-inline ms-1">Low Stock</span>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?= $lowStockCount ?>
                </span>
            </a>
        <?php endif; ?>

        <!-- Dark / Light Theme Toggle -->
        <button id="themeToggleBtn" class="btn btn-sm btn-light border d-flex align-items-center gap-1" type="button" title="Toggle Light / Dark Mode">
            <i id="themeToggleIcon" class="fa-solid fa-moon text-secondary"></i>
            <span class="d-none d-md-inline small ms-1" id="themeToggleText">Dark</span>
        </button>

        <!-- User Dropdown / Profile -->
        <div class="dropdown">
            <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2 border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-circle-user fa-lg text-primary"></i>
                <div class="text-start d-none d-sm-block">
                    <div class="fw-semibold small lh-1"><?= e($user['fullname'] ?? 'User') ?></div>
                    <small class="text-muted" style="font-size: 0.72rem;"><?= e($user['role_name'] ?? 'Staff') ?></small>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="dropdown-header">
                    <span class="fw-bold"><?= e($user['fullname'] ?? '') ?></span>
                    <br><small class="text-muted"><?= e($user['username'] ?? '') ?> (<?= e($user['role_name'] ?? '') ?>)</small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <?php if (hasRole(ROLE_OWNER)): ?>
                    <li>
                        <a class="dropdown-item" href="<?= BASE_URL ?>/modules/users/index.php">
                            <i class="fa-solid fa-users-gear me-2 text-secondary"></i> User Accounts
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= BASE_URL ?>/modules/users/activity_logs.php">
                            <i class="fa-solid fa-clock-rotate-left me-2 text-secondary"></i> System Logs
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                <?php endif; ?>
                <li>
                    <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/modules/auth/logout.php">
                        <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Log Out
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
