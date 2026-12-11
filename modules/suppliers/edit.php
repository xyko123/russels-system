<?php
/**
 * Edit Supplier Details
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Edit Supplier";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$supplierId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
$stmt->execute([$supplierId]);
$supplier = $stmt->fetch();

if (!$supplier) {
    setFlash('danger', 'Supplier not found.');
    header("Location: " . BASE_URL . "/modules/suppliers/index.php");
    exit;
}

$errors = [];
$supplierName = $supplier['supplier_name'];
$contactPerson = $supplier['contact_person'] ?? '';
$contactNumber = $supplier['contact_number'];
$email = $supplier['email'] ?? '';
$address = $supplier['address'];
$status = $supplier['status'];
$categoriesSupplied = array_map('trim', explode(',', $supplier['categories_supplied']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $supplierName = sanitize($_POST['supplier_name'] ?? '');
    $contactPerson = sanitize($_POST['contact_person'] ?? '');
    $contactNumber = sanitize($_POST['contact_number'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');
    $categoriesPost = $_POST['categories'] ?? [];

    if (empty($supplierName)) {
        $errors[] = "Supplier company name is required.";
    }
    if (empty($contactNumber)) {
        $errors[] = "Contact number is required.";
    }
    if (empty($address)) {
        $errors[] = "Address is required.";
    }
    if (empty($categoriesPost)) {
        $errors[] = "Please select at least one category supplied.";
    }

    if (empty($errors)) {
        $catString = implode(', ', array_map('sanitize', $categoriesPost));

        $updateStmt = $pdo->prepare("
            UPDATE suppliers 
            SET supplier_name = ?, contact_person = ?, contact_number = ?, email = ?, address = ?, categories_supplied = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $updateStmt->execute([$supplierName, $contactPerson ?: null, $contactNumber, $email ?: null, $address, $catString, $status, $supplierId]);

        logActivity($_SESSION['user_id'], 'UPDATE_SUPPLIER', "Updated supplier info: {$supplierName}");

        setFlash('success', "Supplier '{$supplierName}' updated successfully!");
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
                    <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Supplier: <?= e($supplier['supplier_name']) ?>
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

                <form action="<?= BASE_URL ?>/modules/suppliers/edit.php?id=<?= $supplierId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="supplier_name" class="form-label fw-semibold small text-muted">Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="supplier_name" name="supplier_name" value="<?= e($supplierName) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="contact_person" class="form-label fw-semibold small text-muted">Contact Person</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person" value="<?= e($contactPerson) ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="contact_number" class="form-label fw-semibold small text-muted">Contact Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?= e($contactNumber) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold small text-muted">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>">
                        </div>

                        <div class="col-md-8">
                            <label for="address" class="form-label fw-semibold small text-muted">Warehouse / Depot Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="address" name="address" rows="2" required><?= e($address) ?></textarea>
                        </div>

                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold small text-muted">Supplier Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                                <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>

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
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Supplier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
