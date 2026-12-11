<?php
/**
 * Log New Customer Inquiry
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Log New Inquiry";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$selectedCustomerId = (int)($_GET['customer_id'] ?? 0);

// Fetch customers list for dropdown
$customers = $pdo->query("SELECT id, name, customer_type, contact_number FROM customers ORDER BY name ASC")->fetchAll();

$errors = [];
$inquiryDate = date('Y-m-d');
$productType = 'Glass Window & Frame';
$designNotes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $inquiryDate = sanitize($_POST['inquiry_date'] ?? date('Y-m-d'));
    $productType = sanitize($_POST['product_type'] ?? '');
    $designNotes = sanitize($_POST['design_notes'] ?? '');

    if ($customerId <= 0) {
        $errors[] = "Please select a valid customer.";
    }
    if (empty($productType)) {
        $errors[] = "Product or service requested is required.";
    }
    if (empty($designNotes)) {
        $errors[] = "Please provide design notes, site specifications, or initial measurements.";
    }

    if (empty($errors)) {
        $inquiryNumber = generateDocNumber('INQ', 'inquiries', 'inquiry_number');
        $handledBy = (int)$_SESSION['user_id'];

        $stmt = $pdo->prepare("
            INSERT INTO inquiries (inquiry_number, customer_id, inquiry_date, product_type, design_notes, status, handled_by, created_at)
            VALUES (?, ?, ?, ?, ?, 'New', ?, NOW())
        ");
        $stmt->execute([$inquiryNumber, $customerId, $inquiryDate, $productType, $designNotes, $handledBy]);

        logActivity($_SESSION['user_id'], 'CREATE_INQUIRY', "Created inquiry {$inquiryNumber} for customer ID {$customerId}");

        setFlash('success', "Inquiry {$inquiryNumber} successfully logged!");
        header("Location: " . BASE_URL . "/modules/inquiries/index.php");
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
                    <i class="fa-solid fa-comment-dots text-primary me-2"></i> Log Customer Inquiry
                </span>
                <a href="<?= BASE_URL ?>/modules/inquiries/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Inquiries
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

                <form action="<?= BASE_URL ?>/modules/inquiries/create.php" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <!-- Customer Selection -->
                        <div class="col-md-8">
                            <label for="customer_id" class="form-label fw-semibold small text-muted">Customer <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select class="form-select" id="customer_id" name="customer_id" required>
                                    <option value="">-- Choose Customer --</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= ($selectedCustomerId === (int)$c['id']) ? 'selected' : '' ?>>
                                            <?= e($c['name']) ?> (<?= e($c['customer_type']) ?> - <?= e($c['contact_number']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <a href="<?= BASE_URL ?>/modules/customers/create.php" class="btn btn-outline-primary" title="Register New Customer">
                                    <i class="fa-solid fa-user-plus"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Inquiry Date -->
                        <div class="col-md-4">
                            <label for="inquiry_date" class="form-label fw-semibold small text-muted">Inquiry Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="inquiry_date" name="inquiry_date" value="<?= e($inquiryDate) ?>" required>
                        </div>

                        <!-- Product Type -->
                        <div class="col-md-12">
                            <label for="product_type" class="form-label fw-semibold small text-muted">Product / Fabrication Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="product_type" name="product_type" required>
                                <option value="Glass Windows & Doors (Sliding/Casement)" <?= $productType === 'Glass Windows & Doors (Sliding/Casement)' ? 'selected' : '' ?>>Glass Windows & Doors (Sliding / Casement / Awning)</option>
                                <option value="Custom Mirror (Vanity/Wall/Decorative)" <?= $productType === 'Custom Mirror (Vanity/Wall/Decorative)' ? 'selected' : '' ?>>Custom Mirror (Vanity / Polished / Decorative Wall)</option>
                                <option value="Wooden Cabinets & Furniture" <?= $productType === 'Wooden Cabinets & Furniture' ? 'selected' : '' ?>>Wooden Cabinets & Furniture (Kitchen Modulars / Closets)</option>
                                <option value="Metal Grills, Gates & Railings" <?= $productType === 'Metal Grills, Gates & Railings' ? 'selected' : '' ?>>Metal Grills, Security Gates & Stair Railings</option>
                                <option value="Commercial Glass & Aluminum Partitions" <?= $productType === 'Commercial Glass & Aluminum Partitions' ? 'selected' : '' ?>>Commercial Glass & Aluminum Partitions / Storefront</option>
                                <option value="Repair / Glass Replacement" <?= $productType === 'Repair / Glass Replacement' ? 'selected' : '' ?>>Repair / Glass Replacement / Re-glazing</option>
                            </select>
                        </div>

                        <!-- Design Notes / Site Specifications -->
                        <div class="col-12">
                            <label for="design_notes" class="form-label fw-semibold small text-muted">Design Notes & Specifications <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="design_notes" name="design_notes" rows="4" required placeholder="Describe dimensions, aluminum frame color (Analok, White, Matte Black), glass thickness (1/4, 3/16), wood specs, or client requests..."><?= e($designNotes) ?></textarea>
                            <div class="form-text small">Include rough measurements or site survey requirements for the quotation team.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/inquiries/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Inquiry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
