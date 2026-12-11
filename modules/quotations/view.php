<?php
/**
 * View Quotation Details
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Quotation Details";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$quoteId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT q.*, c.name as customer_name, c.company_name, c.contact_number, c.email as customer_email, c.address as customer_address, c.customer_type,
           u.fullname as creator_name,
           (SELECT id FROM orders WHERE quotation_id = q.id LIMIT 1) as converted_order_id,
           (SELECT order_number FROM orders WHERE quotation_id = q.id LIMIT 1) as converted_order_number
    FROM quotations q
    JOIN customers c ON q.customer_id = c.id
    JOIN users u ON q.created_by = u.id
    WHERE q.id = ?
");
$stmt->execute([$quoteId]);
$quotation = $stmt->fetch();

if (!$quotation) {
    setFlash('danger', 'Quotation not found.');
    header("Location: " . BASE_URL . "/modules/quotations/index.php");
    exit;
}

// Fetch Items
$stmtItems = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY id ASC");
$stmtItems->execute([$quoteId]);
$items = $stmtItems->fetchAll();

// Handle Status Change form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    validateCsrfOrDie();
    $newStatus = sanitize($_POST['status'] ?? 'Sent');

    $stmtUp = $pdo->prepare("UPDATE quotations SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmtUp->execute([$newStatus, $quoteId]);

    logActivity($_SESSION['user_id'], 'UPDATE_QUOTE_STATUS', "Changed quotation {$quotation['quotation_number']} status to {$newStatus}");

    setFlash('success', "Quotation status updated to {$newStatus}!");
    header("Location: " . BASE_URL . "/modules/quotations/view.php?id=" . $quoteId);
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/quotations/index.php">Quotations</a></li>
                <li class="breadcrumb-item active"><?= e($quotation['quotation_number']) ?></li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
            <span>Quotation <?= e($quotation['quotation_number']) ?></span>
            <?= renderStatusBadge($quotation['status']) ?>
        </h4>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/quotations/print.php?id=<?= $quotation['id'] ?>" target="_blank" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Formal Quote
        </a>
        <?php if ($quotation['status'] === 'Approved' && empty($quotation['converted_order_id'])): ?>
            <a href="<?= BASE_URL ?>/modules/quotations/convert.php?id=<?= $quotation['id'] ?>" class="btn btn-success btn-sm shadow-sm" onclick="return confirmAction('Convert this quotation to confirmed order?');">
                <i class="fa-solid fa-cart-plus me-1"></i> Convert to Order
            </a>
        <?php elseif (!empty($quotation['converted_order_id'])): ?>
            <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $quotation['converted_order_id'] ?>" class="btn btn-outline-success btn-sm shadow-sm">
                <i class="fa-solid fa-cart-shopping me-1"></i> View Order <?= e($quotation['converted_order_number']) ?>
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/quotations/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Quotation Info Cards -->
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-file-invoice text-primary me-2"></i> Client & Quotation Information
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Client Name:</small>
                        <strong class="fs-6"><?= e($quotation['customer_name']) ?></strong>
                        <?php if (!empty($quotation['company_name'])): ?>
                            <div class="text-secondary small"><?= e($quotation['company_name']) ?></div>
                        <?php endif; ?>
                        <div class="small text-muted mt-1"><i class="fa-solid fa-phone me-1"></i> <?= e($quotation['contact_number']) ?></div>
                        <div class="small text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?= e($quotation['customer_address']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <ul class="list-unstyled mb-0 small">
                            <li class="mb-1"><span class="text-muted">Quotation #:</span> <strong class="font-monospace"><?= e($quotation['quotation_number']) ?></strong></li>
                            <li class="mb-1"><span class="text-muted">Date Issued:</span> <strong><?= formatDate($quotation['date_issued']) ?></strong></li>
                            <li class="mb-1"><span class="text-muted">Valid Until:</span> <strong><?= formatDate($quotation['valid_until']) ?></strong></li>
                            <li class="mb-1"><span class="text-muted">Prepared By:</span> <span><?= e($quotation['creator_name']) ?></span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Changer Card -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold text-dark">
                <i class="fa-solid fa-arrow-progress text-primary me-2"></i> Update Quotation Status
            </div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $quotation['id'] ?>" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="update_status" value="1">

                    <div class="mb-3">
                        <label for="status" class="form-label small fw-semibold text-muted">Current Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="Draft" <?= $quotation['status'] === 'Draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="Sent" <?= $quotation['status'] === 'Sent' ? 'selected' : '' ?>>Sent</option>
                            <option value="Approved" <?= $quotation['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="Rejected" <?= $quotation['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="Expired" <?= $quotation['status'] === 'Expired' ? 'selected' : '' ?>>Expired</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                        <i class="fa-solid fa-arrows-rotate me-1"></i> Save Status
                    </button>
                </form>

                <?php if ($quotation['status'] === 'Approved' && empty($quotation['converted_order_id'])): ?>
                    <div class="alert alert-success mt-3 py-2 small mb-0">
                        <i class="fa-solid fa-circle-check me-1"></i> Customer approved! You can now convert this to an official order without retyping.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Items Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header fw-bold text-dark">
        <i class="fa-solid fa-list-ol text-primary me-2"></i> Itemized Fabrication Specifications & Rates
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Item Description & Product Category</th>
                        <th>Dimensions</th>
                        <th>Material & Finish Specs</th>
                        <th class="text-center" style="width: 80px;">Qty</th>
                        <th class="text-end" style="width: 140px;">Unit Price</th>
                        <th class="text-end" style="width: 150px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $idx => $it): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($it['item_description']) ?></div>
                                <span class="badge bg-light text-dark border"><?= e($it['product_type']) ?></span>
                            </td>
                            <td>
                                <?php if ($it['width'] > 0 && $it['height'] > 0): ?>
                                    <strong><?= $it['width'] ?> &times; <?= $it['height'] ?></strong> <?= e($it['dimension_unit']) ?>
                                    <?php if ($it['dimension_unit'] === 'inches'): ?>
                                        <div class="text-muted small">(<?= number_format(($it['width'] * $it['height']) / 144, 2) ?> sq.ft)</div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-secondary"><?= e($it['material_specs'] ?: '-') ?></small>
                            </td>
                            <td class="text-center fw-bold"><?= (int)$it['quantity'] ?></td>
                            <td class="text-end text-muted"><?= formatCurrency($it['unit_price']) ?></td>
                            <td class="text-end fw-bold text-dark"><?= formatCurrency($it['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-end fw-semibold">Subtotal:</td>
                        <td class="text-end fw-semibold"><?= formatCurrency($quotation['subtotal']) ?></td>
                    </tr>
                    <?php if ($quotation['discount_amount'] > 0): ?>
                        <tr>
                            <td colspan="6" class="text-end text-danger fw-semibold">Discount:</td>
                            <td class="text-end text-danger fw-semibold">- <?= formatCurrency($quotation['discount_amount']) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-light">
                        <td colspan="6" class="text-end fw-bold fs-5 text-dark">Total Quotation:</td>
                        <td class="text-end fw-bold fs-5 text-primary"><?= formatCurrency($quotation['total_amount']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Terms & Conditions Card -->
<div class="card shadow-sm">
    <div class="card-header fw-bold text-dark">
        <i class="fa-solid fa-scroll text-primary me-2"></i> Terms, Delivery & Warranty Conditions
    </div>
    <div class="card-body">
        <p class="mb-0 text-secondary" style="white-space: pre-line;"><?= e($quotation['terms_conditions'] ?: 'Standard shop conditions apply.') ?></p>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
