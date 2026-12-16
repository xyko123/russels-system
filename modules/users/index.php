<?php
/**
 * User Accounts Management (Owner / Manager Exclusive)
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "User Management";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles(ROLE_OWNER); // Strictly Owner Only
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

// Handle status toggle (Activate / Deactivate)
if (isset($_GET['toggle_status_id'])) {
    validateCsrfOrDie();
    $toggleId = (int)$_GET['toggle_status_id'];

    if ($toggleId === (int)$_SESSION['user_id']) {
        setFlash('danger', 'You cannot deactivate your own logged-in account.');
    } else {
        $stmtUser = $pdo->prepare("SELECT id, username, status FROM users WHERE id = ?");
        $stmtUser->execute([$toggleId]);
        $u = $stmtUser->fetch();

        if ($u) {
            $newStatus = ($u['status'] === 'Active') ? 'Inactive' : 'Active';
            $stmtUp = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmtUp->execute([$newStatus, $toggleId]);

            logActivity($_SESSION['user_id'], 'TOGGLE_USER_STATUS', "Changed status of {$u['username']} to {$newStatus}");
            setFlash('success', "User '{$u['username']}' status changed to {$newStatus}.");
        }
    }
    header("Location: " . BASE_URL . "/modules/users/index.php");
    exit;
}

$stmt = $pdo->query("
    SELECT u.*, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.id
    ORDER BY r.id ASC, u.fullname ASC
");
$users = $stmt->fetchAll();

// Count active users per role for the Role Overview cards
$roleCounts = [ROLE_OWNER => 0, ROLE_SECRETARY => 0, ROLE_CASHIER => 0, ROLE_FABRICATOR => 0];
foreach ($users as $usr) {
    $rid = (int)$usr['role_id'];
    if (isset($roleCounts[$rid])) {
        $roleCounts[$rid]++;
    }
}

$roleCards = [
    [
        'id' => ROLE_OWNER,
        'name' => 'Owner / Manager',
        'icon' => 'fa-crown',
        'accent' => 'primary',
        'subtitle' => 'Full Administrative & Executive Control',
        'functions' => [
            'All Front Office, Billing, Workshop & Inventory',
            'Financial, Receivables & Operational Reports',
            'User Provisioning, Audit Logs & Data Reset',
        ],
    ],
    [
        'id' => ROLE_SECRETARY,
        'name' => 'Secretary',
        'icon' => 'fa-clipboard-user',
        'accent' => 'info',
        'subtitle' => 'Front Office, Orders & Inventory Operations',
        'functions' => [
            'Customers, Inquiries, Quotations & Orders/BOM',
            'Job Scheduling, Materials, Stock-In & Suppliers',
            'Operational Reports (No Cash / Payment Entry)',
        ],
    ],
    [
        'id' => ROLE_CASHIER,
        'name' => 'Cashier',
        'icon' => 'fa-cash-register',
        'accent' => 'success',
        'subtitle' => 'Billing, Collections & Official Receipts',
        'functions' => [
            'Payment Collections, Walk-In Cash & BIR OR#',
            'PayMongo QR Ph / GCash Split-Billing POS',
            'Order Balances & Financial / Receivables Reports',
        ],
    ],
    [
        'id' => ROLE_FABRICATOR,
        'name' => 'Fabricator / Staff',
        'icon' => 'fa-hammer',
        'accent' => 'warning',
        'subtitle' => 'Workshop Production & Material Usage',
        'functions' => [
            'Assigned Job Orders & Production Status Updates',
            'Installation / Delivery Schedule Calendar',
            'Materials Stock Lookup & Stock-Out Logging',
        ],
    ],
];

$permissionMatrix = [
    ['module' => 'Dashboard & Live KPIs',        'icon' => 'fa-gauge-high',          'owner' => 'full', 'secretary' => 'full', 'cashier' => 'full', 'fabricator' => 'view'],
    ['module' => 'Customers & Inquiries',        'icon' => 'fa-address-book',        'owner' => 'full', 'secretary' => 'full', 'cashier' => 'none', 'fabricator' => 'none'],
    ['module' => 'Quotations & Order Creation',  'icon' => 'fa-file-invoice-dollar', 'owner' => 'full', 'secretary' => 'full', 'cashier' => 'view', 'fabricator' => 'none'],
    ['module' => 'Payments, Split-Billing & OR#','icon' => 'fa-cash-register',       'owner' => 'full', 'secretary' => 'none', 'cashier' => 'full', 'fabricator' => 'none'],
    ['module' => 'Job Orders & Calendar',        'icon' => 'fa-hammer',              'owner' => 'full', 'secretary' => 'full', 'cashier' => 'none', 'fabricator' => 'full'],
    ['module' => 'Materials, Stock-In & Suppliers','icon' => 'fa-boxes-stacked',     'owner' => 'full', 'secretary' => 'full', 'cashier' => 'none', 'fabricator' => 'view'],
    ['module' => 'Sales & Receivables Reports',  'icon' => 'fa-chart-line',          'owner' => 'full', 'secretary' => 'none', 'cashier' => 'full', 'fabricator' => 'none'],
    ['module' => 'Inventory & Job Reports',      'icon' => 'fa-clipboard-list',      'owner' => 'full', 'secretary' => 'full', 'cashier' => 'none', 'fabricator' => 'none'],
    ['module' => 'User Management & Audit Logs', 'icon' => 'fa-users-gear',          'owner' => 'full', 'secretary' => 'none', 'cashier' => 'none', 'fabricator' => 'none'],
];

function renderPermPill(string $level): string {
    return match ($level) {
        'full' => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1"><i class="fa-solid fa-check me-1"></i>Full Access</span>',
        'view' => '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1"><i class="fa-solid fa-eye me-1"></i>View Only</span>',
        default => '<span class="badge bg-secondary bg-opacity-10 text-muted border border-secondary border-opacity-25 px-2 py-1"><i class="fa-solid fa-lock me-1"></i>Restricted</span>',
    };
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-users-gear text-primary me-2"></i> Role Privileges &amp; User Access Control
        </h4>
        <small class="text-muted">Separated RBAC permissions for Owner, Secretary, Cashier, and Fabricator accounts</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/users/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-user-plus me-1"></i> Add User
        </a>
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-ellipsis-vertical me-1"></i> More
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <a class="dropdown-item" href="<?= BASE_URL ?>/modules/users/activity_logs.php">
                        <i class="fa-solid fa-clock-rotate-left me-2 text-secondary"></i> Activity Logs
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#resetSystemDataModal">
                        <i class="fa-solid fa-trash-can me-2"></i> Reset System Data
                    </button>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Role Overview Cards -->
<div class="row g-3 mb-4">
    <?php foreach ($roleCards as $rc): ?>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card h-100 shadow-sm border-top border-4 border-<?= $rc['accent'] ?>">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="p-2 rounded bg-<?= $rc['accent'] ?> bg-opacity-10 text-<?= $rc['accent'] ?>">
                                <i class="fa-solid <?= $rc['icon'] ?> fa-lg"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><?= e($rc['name']) ?></h6>
                                <small class="text-muted" style="font-size: 0.72rem;"><?= e($rc['subtitle']) ?></small>
                            </div>
                        </div>
                        <span class="badge bg-<?= $rc['accent'] ?> <?= $rc['accent'] === 'warning' || $rc['accent'] === 'info' ? 'text-dark' : '' ?> rounded-pill">
                            <?= (int)($roleCounts[$rc['id']] ?? 0) ?>
                        </span>
                    </div>
                    <ul class="list-unstyled small mb-0 mt-2 flex-grow-1">
                        <?php foreach ($rc['functions'] as $fn): ?>
                            <li class="mb-1 text-muted d-flex align-items-start gap-2">
                                <i class="fa-solid fa-circle-check text-<?= $rc['accent'] ?> mt-1" style="font-size: 0.7rem;"></i>
                                <span><?= e($fn) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Role Privileges & Functions Matrix -->
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-shield-halved text-primary me-2"></i> Role Privileges &amp; Functions Matrix (RBAC)</span>
        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">Server-Side Enforced</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 220px;">System Module / Function</th>
                        <th class="text-center">Owner / Manager</th>
                        <th class="text-center">Secretary</th>
                        <th class="text-center">Cashier</th>
                        <th class="text-center">Fabricator</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permissionMatrix as $row): ?>
                        <tr>
                            <td class="fw-semibold text-dark">
                                <i class="fa-solid <?= $row['icon'] ?> text-primary me-2" style="width: 18px; text-align: center;"></i>
                                <?= e($row['module']) ?>
                            </td>
                            <td class="text-center"><?= renderPermPill($row['owner']) ?></td>
                            <td class="text-center"><?= renderPermPill($row['secretary']) ?></td>
                            <td class="text-center"><?= renderPermPill($row['cashier']) ?></td>
                            <td class="text-center"><?= renderPermPill($row['fabricator']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Staff Accounts Directory -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-id-badge text-primary me-2"></i> Staff Accounts Directory</span>
        <small class="text-muted"><?= count($users) ?> total accounts</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Assigned Role</th>
                        <th>Email & Phone</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <strong class="text-dark"><?= e($u['fullname']) ?></strong>
                                <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                    <span class="badge bg-primary ms-1">You</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="font-monospace text-primary">@<?= e($u['username']) ?></span></td>
                            <td>
                                <?php
                                $roleBadge = match((int)$u['role_id']) {
                                    ROLE_OWNER => 'bg-primary',
                                    ROLE_SECRETARY => 'bg-info text-dark',
                                    ROLE_CASHIER => 'bg-success',
                                    ROLE_FABRICATOR => 'bg-warning text-dark',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?= $roleBadge ?>"><?= e($u['role_name']) ?></span>
                            </td>
                            <td>
                                <small class="text-muted d-block"><?= e($u['email'] ?: '-') ?></small>
                                <small class="text-muted font-monospace"><?= e($u['phone'] ?: '-') ?></small>
                            </td>
                            <td><?= renderStatusBadge($u['status']) ?></td>
                            <td><small class="text-muted"><?= formatDate($u['created_at']) ?></small></td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/modules/users/edit.php?id=<?= $u['id'] ?>" class="btn btn-outline-primary" title="Edit User">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/users/change_password.php?id=<?= $u['id'] ?>" class="btn btn-outline-secondary" title="Reset Password">
                                        <i class="fa-solid fa-key"></i>
                                    </a>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="<?= BASE_URL ?>/modules/users/index.php?toggle_status_id=<?= $u['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" 
                                           class="btn <?= $u['status'] === 'Active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" 
                                           title="<?= $u['status'] === 'Active' ? 'Deactivate User' : 'Activate User' ?>"
                                           onclick="return confirmAction('<?= $u['status'] === 'Active' ? 'Deactivate this user account?' : 'Activate this user account?' ?>');">
                                            <i class="fa-solid <?= $u['status'] === 'Active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Reset System Data Confirmation Modal -->
<div class="modal fade" id="resetSystemDataModal" tabindex="-1" aria-labelledby="resetSystemDataModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="resetSystemDataModalLabel">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> Erase All Transaction Data
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= BASE_URL ?>/modules/users/reset_data.php" method="POST">
                <?= csrfField() ?>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-3">
                        <strong>Warning:</strong> This action cannot be undone.
                    </div>
                    <p class="small mb-2"><strong>This will permanently erase:</strong></p>
                    <ul class="small text-muted mb-3">
                        <li>Customers &amp; Inquiries</li>
                        <li>Quotations, Orders &amp; Job Orders</li>
                        <li>Payments, Official Receipts &amp; Stock Movements</li>
                        <li>Activity Logs</li>
                    </ul>
                    <p class="small mb-3"><strong>Kept intact:</strong> User Accounts, Roles, Material Categories, Suppliers, and Materials Catalog.</p>
                    <label for="confirm_reset_text" class="form-label fw-semibold small text-dark">
                        Type <span class="badge bg-danger font-monospace">RESET</span> to confirm:
                    </label>
                    <input type="text" class="form-control font-monospace" id="confirm_reset_text" name="confirm_text" required placeholder="Type RESET here" autocomplete="off">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold">
                        <i class="fa-solid fa-trash-can me-1"></i> Erase All Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
