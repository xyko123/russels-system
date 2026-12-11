<?php
/**
 * Add New Customer
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Add New Customer";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$errors = [];
$customerType = 'Homeowner';
$name = '';
$companyName = '';
$contactNumber = '';
$email = '';
$addrPurok = '';
$addrStreet = '';
$addrBarangay = '';
$addrCity = 'Digos City';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $customerType = sanitize($_POST['customer_type'] ?? 'Homeowner');
    $name = sanitize($_POST['name'] ?? '');
    $companyName = sanitize($_POST['company_name'] ?? '');
    $contactNumber = sanitize($_POST['contact_number'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $addrPurok = sanitize($_POST['addr_purok'] ?? '');
    $addrStreet = sanitize($_POST['addr_street'] ?? '');
    $addrBarangay = sanitize($_POST['addr_barangay'] ?? '');
    $addrCity = sanitize($_POST['addr_city'] ?? '');
    $address = buildStructuredAddress($_POST, 'addr_', 'address');

    // Validation
    if (empty($name)) {
        $errors[] = "Customer or Primary Contact name is required.";
    }
    if (empty($contactNumber)) {
        $errors[] = "Contact phone number is required.";
    }
    if (empty($address)) {
        $errors[] = "Digos City delivery/installation address is required.";
    }
    if ($customerType === 'Business' && empty($companyName)) {
        $companyName = $name; // Fallback
    }

    if (empty($errors)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            INSERT INTO customers (customer_type, name, company_name, contact_number, email, address, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$customerType, $name, $companyName ?: null, $contactNumber, $email ?: null, $address]);
        $newCustomerId = $pdo->lastInsertId();

        logActivity($_SESSION['user_id'], 'CREATE_CUSTOMER', "Registered new customer: {$name} ({$customerType})");

        setFlash('success', "Customer '{$name}' successfully added!");
        header("Location: " . BASE_URL . "/modules/customers/view.php?id=" . $newCustomerId);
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
                    <i class="fa-solid fa-user-plus text-primary me-2"></i> Register New Customer
                </span>
                <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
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

                <form action="<?= BASE_URL ?>/modules/customers/create.php" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <!-- Customer Type -->
                        <div class="col-md-6">
                            <label for="customer_type" class="form-label fw-semibold small text-muted">Customer Classification <span class="text-danger">*</span></label>
                            <select class="form-select" id="customer_type" name="customer_type" required>
                                <option value="Homeowner" <?= $customerType === 'Homeowner' ? 'selected' : '' ?>>Homeowner (Residential)</option>
                                <option value="Contractor" <?= $customerType === 'Contractor' ? 'selected' : '' ?>>Contractor / Architect / Builder</option>
                                <option value="Business" <?= $customerType === 'Business' ? 'selected' : '' ?>>Commercial / Business Establishment</option>
                            </select>
                        </div>

                        <!-- Customer Full Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold small text-muted">Customer Name / Contact Person <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= e($name) ?>" required placeholder="e.g. Juanita Dela Cruz">
                        </div>

                        <!-- Company / Business Name -->
                        <div class="col-md-6">
                            <label for="company_name" class="form-label fw-semibold small text-muted">Company / Project Name <span class="text-muted">(Optional for Homeowner)</span></label>
                            <input type="text" class="form-control" id="company_name" name="company_name" value="<?= e($companyName) ?>" placeholder="e.g. Apex Construction or Tea Time Cafe">
                        </div>

                        <!-- Contact Number -->
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label fw-semibold small text-muted">Contact Mobile / Phone Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?= e($contactNumber) ?>" required placeholder="e.g. 0917-123-4567">
                        </div>

                        <!-- Email -->
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold small text-muted">Email Address <span class="text-muted">(Optional)</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="client@example.com">
                        </div>

                        <!-- Complete Address (Structured) -->
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-muted">Installation / Site Address <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label for="addr_purok" class="form-label small text-muted mb-1">Purok</label>
                                    <input type="text" class="form-control" id="addr_purok" name="addr_purok" value="<?= e($addrPurok) ?>" placeholder="e.g. Purok 5">
                                </div>
                                <div class="col-md-3">
                                    <label for="addr_street" class="form-label small text-muted mb-1">Street</label>
                                    <input type="text" class="form-control" id="addr_street" name="addr_street" value="<?= e($addrStreet) ?>" placeholder="e.g. Roxas Extension">
                                </div>
                                <div class="col-md-3">
                                    <label for="addr_barangay" class="form-label small text-muted mb-1">Barangay <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="addr_barangay" name="addr_barangay" value="<?= e($addrBarangay) ?>" required placeholder="e.g. Brgy. Zone 1">
                                </div>
                                <div class="col-md-3">
                                    <label for="addr_city" class="form-label small text-muted mb-1">City / Municipality <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="addr_city" name="addr_city" value="<?= e($addrCity) ?>" required placeholder="e.g. Digos City">
                                </div>
                            </div>
                            <div class="form-text small">Detailed address ensures accurate delivery and installation team dispatch.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
