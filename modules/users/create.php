<?php
/**
 * Provision New User Account
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Create User Account";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles(ROLE_OWNER);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();

$errors = [];
$fullname = '';
$username = '';
$roleId = ROLE_FABRICATOR;
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $fullname = sanitize($_POST['fullname'] ?? '');
    $username = strtolower(sanitize($_POST['username'] ?? ''));
    $roleId = (int)($_POST['role_id'] ?? ROLE_FABRICATOR);
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (empty($fullname)) {
        $errors[] = "Employee full name is required.";
    }
    if (empty($username)) {
        $errors[] = "Username is required.";
    } else {
        $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmtChk->execute([$username]);
        if ($stmtChk->fetchColumn() > 0) {
            $errors[] = "Username '@{$username}' is already taken.";
        }
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users (role_id, fullname, username, password, email, phone, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'Active', NOW())
        ");
        $stmt->execute([$roleId, $fullname, $username, $hashed, $email ?: null, $phone ?: null]);

        logActivity($_SESSION['user_id'], 'CREATE_USER', "Provisioned user account @{$username} with role ID {$roleId}");

        setFlash('success', "User account '@{$username}' created successfully!");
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
                    <i class="fa-solid fa-user-plus text-primary me-2"></i> Provision New User Account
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

                <form action="<?= BASE_URL ?>/modules/users/create.php" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="fullname" class="form-label fw-semibold small text-muted">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="fullname" name="fullname" value="<?= e($fullname) ?>" required placeholder="e.g. Juan Dela Cruz">
                        </div>

                        <div class="col-md-6">
                            <label for="username" class="form-label fw-semibold small text-muted">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="username" name="username" value="<?= e($username) ?>" required placeholder="e.g. jdelacruz">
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
                            <label for="phone" class="form-label fw-semibold small text-muted">Contact Mobile</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($phone) ?>" placeholder="e.g. 0917-123-4567">
                        </div>

                        <div class="col-12">
                            <label for="email" class="form-label fw-semibold small text-muted">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="staff@example.com">
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold small text-muted">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Minimum 6 characters">
                        </div>

                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label fw-semibold small text-muted">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="Re-type password">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Create Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
