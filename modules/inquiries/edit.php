<?php
/**
 * Edit Customer Inquiry
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Edit Inquiry";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$inquiryId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT i.*, c.name as customer_name, c.contact_number 
    FROM inquiries i
    JOIN customers c ON i.customer_id = c.id
    WHERE i.id = ?
");
$stmt->execute([$inquiryId]);
$inquiry = $stmt->fetch();

if (!$inquiry) {
    setFlash('danger', 'Inquiry record not found.');
    header("Location: " . BASE_URL . "/modules/inquiries/index.php");
    exit;
}

$errors = [];
$productType = $inquiry['product_type'];
$designNotes = $inquiry['design_notes'];
$status = $inquiry['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $productType = sanitize($_POST['product_type'] ?? '');
    $designNotes = sanitize($_POST['design_notes'] ?? '');
    $status = sanitize($_POST['status'] ?? 'New');

    if (empty($productType)) {
        $errors[] = "Product or service requested is required.";
    }
    if (empty($designNotes)) {
        $errors[] = "Please provide design notes.";
    }

    if (empty($errors)) {
        $stmtUpdate = $pdo->prepare("
            UPDATE inquiries 
            SET product_type = ?, design_notes = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmtUpdate->execute([$productType, $designNotes, $status, $inquiryId]);

        logActivity($_SESSION['user_id'], 'UPDATE_INQUIRY', "Updated inquiry {$inquiry['inquiry_number']}");

        setFlash('success', "Inquiry {$inquiry['inquiry_number']} updated successfully!");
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
                    <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Update Inquiry <?= e($inquiry['inquiry_number']) ?>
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

                <div class="alert alert-light border mb-4 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Customer Name:</div>
                        <strong><?= e($inquiry['customer_name']) ?></strong> (<?= e($inquiry['contact_number']) ?>)
                    </div>
                    <a href="<?= BASE_URL ?>/modules/quotations/create.php?inquiry_id=<?= $inquiry['id'] ?>" class="btn btn-sm btn-success">
                        <i class="fa-solid fa-file-invoice-dollar me-1"></i> Convert to Quotation
                    </a>
                </div>

                <form action="<?= BASE_URL ?>/modules/inquiries/edit.php?id=<?= $inquiryId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="product_type" class="form-label fw-semibold small text-muted">Product / Fabrication Category <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="product_type" name="product_type" value="<?= e($productType) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold small text-muted">Inquiry Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="New" <?= $status === 'New' ? 'selected' : '' ?>>New</option>
                                <option value="Quoted" <?= $status === 'Quoted' ? 'selected' : '' ?>>Quoted</option>
                                <option value="Closed" <?= $status === 'Closed' ? 'selected' : '' ?>>Closed</option>
                                <option value="Declined" <?= $status === 'Declined' ? 'selected' : '' ?>>Declined</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="design_notes" class="form-label fw-semibold small text-muted">Design & Measurement Notes <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="design_notes" name="design_notes" rows="4" required><?= e($designNotes) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/inquiries/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Inquiry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
