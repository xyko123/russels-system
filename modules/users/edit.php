<?php
/**
 * Edit User Account Profile & Role
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Edit User";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles(ROLE_OWNER);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$userId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'User account not found.');
    header("Location: " . BASE_URL . "/modules/users/index.php");
    exit;
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();

$errors = [];
$fullname = $user['fullname'];
$roleId = (int)$user['role_id'];
$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';
$status = $user['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $fullname = sanitize($_POST['fullname'] ?? '');
    $roleId = (int)($_POST['role_id'] ?? ROLE_FABRICATOR);
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');

    if (empty($fullname)) {
        $errors[] = "Employee full name is required.";
    }

    // Prevent removing own Owner status
    if ($userId === (int)$_SESSION['user_id'] && $roleId !== ROLE_OWNER) {
        $errors[] = "You cannot demote your own account from Owner/Manager.";
    }

    if (empty($errors)) {
        $updateStmt = $pdo->prepare("
            UPDATE users 
            SET role_id = ?, fullname = ?, email = ?, phone = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $updateStmt->execute([$roleId, $fullname, $email ?: null, $phone ?: null, $status, $userId]);

        logActivity($_SESSION['user_id'], 'UPDATE_USER', "Updated user account @{$user['username']}");

        setFlash('success', "User account '@{$user['username']}' updated successfully!");
        header("Location: " . BASE_URL . "/modules/users/index.php");
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit User Account @<?= e($user['username']) ?>
                </span>
                <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Users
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

                <form action="<?= BASE_URL ?>/modules/users/edit.php?id=<?= $userId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Username</label>
                            <input type="text" class="form-control font-monospace bg-light" value="@<?= e($user['username']) ?>" disabled>
                        </div>

                        <div class="col-md-6">
                            <label for="role_id" class="form-label fw-semibold small text-muted">Permission Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role_id" name="role_id" required>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= ($roleId === (int)$r['id']) ? 'selected' : '' ?>>
                                        <?= e($r['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="fullname" class="form-label fw-semibold small text-muted">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="fullname" name="fullname" value="<?= e($fullname) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold small text-muted">Contact Mobile</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($phone) ?>">
                        </div>

                        <div class="col-md-8">
                            <label for="email" class="form-label fw-semibold small text-muted">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>">
                        </div>

                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold small text-muted">Account Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                                <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/users/change_password.php?id=<?= $userId ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fa-solid fa-key me-1"></i> Reset Password
                        </a>
                        <div class="d-flex gap-2">
                            <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
