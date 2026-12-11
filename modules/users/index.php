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

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-users-gear text-primary me-2"></i> User Accounts & Access Control
        </h4>
        <small class="text-muted">Manage staff logins, permission roles, and account security</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/users/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-user-plus me-1"></i> Provision New User
        </a>
        <a href="<?= BASE_URL ?>/modules/users/activity_logs.php" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa-solid fa-clock-rotate-left me-1"></i> System Activity Logs
        </a>
        <button type="button" class="btn btn-outline-danger btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#resetSystemDataModal">
            <i class="fa-solid fa-trash-can me-1"></i> Reset System Data
        </button>
    </div>
</div>

<div class="card shadow-sm">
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
                                    ROLE_OWNER => 'bg-danger',
                                    ROLE_SALES => 'bg-primary',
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
