<?php
/**
 * Register New Supplier
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Add New Supplier";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$errors = [];
$supplierName = '';
$contactPerson = '';
$contactNumber = '';
$email = '';
$address = '';
$categoriesSupplied = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $supplierName = sanitize($_POST['supplier_name'] ?? '');
    $contactPerson = sanitize($_POST['contact_person'] ?? '');
    $contactNumber = sanitize($_POST['contact_number'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $categoriesSupplied = $_POST['categories'] ?? [];

    if (empty($supplierName)) {
        $errors[] = "Supplier company name is required.";
    }
    if (empty($contactNumber)) {
        $errors[] = "Supplier contact number is required.";
    }
    if (empty($address)) {
        $errors[] = "Supplier address is required.";
    }
    if (empty($categoriesSupplied)) {
        $errors[] = "Please select at least one category supplied.";
    }

    if (empty($errors)) {
        $pdo = getDBConnection();
        $catString = implode(', ', array_map('sanitize', $categoriesSupplied));

        $stmt = $pdo->prepare("
            INSERT INTO suppliers (supplier_name, contact_person, contact_number, email, address, categories_supplied, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'Active', NOW())
        ");
        $stmt->execute([$supplierName, $contactPerson ?: null, $contactNumber, $email ?: null, $address, $catString]);

        logActivity($_SESSION['user_id'], 'CREATE_SUPPLIER', "Added supplier: {$supplierName}");

        setFlash('success', "Supplier '{$supplierName}' added successfully!");
        header("Location: " . BASE_URL . "/modules/suppliers/index.php");
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-truck-field text-primary me-2"></i> Register New Material Supplier
                </span>
                <a href="<?= BASE_URL ?>/modules/suppliers/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Suppliers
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

                <form action="<?= BASE_URL ?>/modules/suppliers/create.php" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="supplier_name" class="form-label fw-semibold small text-muted">Supplier / Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="supplier_name" name="supplier_name" value="<?= e($supplierName) ?>" required placeholder="e.g. Davao Central Glass Supply">
                        </div>

                        <div class="col-md-6">
                            <label for="contact_person" class="form-label fw-semibold small text-muted">Contact Person / Account Executive</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person" value="<?= e($contactPerson) ?>" placeholder="e.g. Dennis Tan">
                        </div>

                        <div class="col-md-6">
                            <label for="contact_number" class="form-label fw-semibold small text-muted">Contact Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?= e($contactNumber) ?>" required placeholder="e.g. 0917-234-5678">
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold small text-muted">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="orders@supplier.com">
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label fw-semibold small text-muted">Warehouse / Depot Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="address" name="address" rows="2" required placeholder="Street, Barangay, City / Region"><?= e($address) ?></textarea>
                        </div>

                        <!-- Categories Supplied Checkboxes -->
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-muted d-block">Materials & Goods Supplied <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach (['Glass', 'Wood', 'Metal', 'Hardware', 'Finishing'] as $cat): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="categories[]" value="<?= $cat ?>" id="cat_<?= $cat ?>" <?= in_array($cat, $categoriesSupplied) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="cat_<?= $cat ?>"><?= $cat ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/suppliers/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Supplier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
