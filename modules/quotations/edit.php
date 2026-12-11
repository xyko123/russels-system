<?php
/**
 * Edit Quotation Details & Items
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Edit Quotation";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$quoteId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
$stmt->execute([$quoteId]);
$quotation = $stmt->fetch();

if (!$quotation) {
    setFlash('danger', 'Quotation not found.');
    header("Location: " . BASE_URL . "/modules/quotations/index.php");
    exit;
}

$stmtItems = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY id ASC");
$stmtItems->execute([$quoteId]);
$items = $stmtItems->fetchAll();

$customers = $pdo->query("SELECT id, name, customer_type, contact_number FROM customers ORDER BY name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $dateIssued = sanitize($_POST['date_issued'] ?? date('Y-m-d'));
    $validUntil = sanitize($_POST['valid_until'] ?? date('Y-m-d'));
    $discountAmount = (float)($_POST['discount_amount'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'Sent');
    $termsConditions = sanitize($_POST['terms_conditions'] ?? '');

    $itemProductTypes = $_POST['product_type'] ?? [];
    $itemDescriptions = $_POST['item_description'] ?? [];
    $itemWidths = $_POST['width'] ?? [];
    $itemHeights = $_POST['height'] ?? [];
    $itemUnits = $_POST['dimension_unit'] ?? [];
    $itemQuantities = $_POST['quantity'] ?? [];
    $itemSpecs = $_POST['material_specs'] ?? [];
    $itemUnitPrices = $_POST['unit_price'] ?? [];

    $validItems = [];
    $subtotal = 0;

    for ($i = 0; $i < count($itemDescriptions); $i++) {
        $desc = sanitize($itemDescriptions[$i] ?? '');
        $ptype = sanitize($itemProductTypes[$i] ?? 'Fabrication Item');
        $w = (float)($itemWidths[$i] ?? 0);
        $h = (float)($itemHeights[$i] ?? 0);
        $dunit = sanitize($itemUnits[$i] ?? 'inches');
        $qty = (int)($itemQuantities[$i] ?? 1);
        $specs = sanitize($itemSpecs[$i] ?? '');
        $uprice = (float)($itemUnitPrices[$i] ?? 0);

        if (!empty($desc) && $qty > 0 && $uprice >= 0) {
            $lineTotal = $qty * $uprice;
            $subtotal += $lineTotal;
            $validItems[] = [
                'product_type'     => $ptype,
                'item_description' => $desc,
                'width'            => $w,
                'height'           => $h,
                'dimension_unit'   => $dunit,
                'quantity'         => $qty,
                'material_specs'   => $specs,
                'unit_price'       => $uprice,
                'subtotal'         => $lineTotal
            ];
        }
    }

    if (empty($validItems)) {
        $errors[] = "Please include at least one valid line item.";
    }

    if (empty($errors)) {
        $totalAmount = max(0, $subtotal - $discountAmount);

        $pdo->beginTransaction();
        try {
            // Update Header
            $stmtUp = $pdo->prepare("
                UPDATE quotations 
                SET customer_id = ?, date_issued = ?, valid_until = ?, subtotal = ?, discount_amount = ?, total_amount = ?, status = ?, terms_conditions = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUp->execute([$customerId, $dateIssued, $validUntil, $subtotal, $discountAmount, $totalAmount, $status, $termsConditions, $quoteId]);

            // Replace line items
            $stmtDel = $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ?");
            $stmtDel->execute([$quoteId]);

            $stmtIns = $pdo->prepare("
                INSERT INTO quotation_items (quotation_id, product_type, item_description, width, height, dimension_unit, quantity, material_specs, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($validItems as $it) {
                $stmtIns->execute([
                    $quoteId, $it['product_type'], $it['item_description'],
                    $it['width'], $it['height'], $it['dimension_unit'],
                    $it['quantity'], $it['material_specs'], $it['unit_price'], $it['subtotal']
                ]);
            }

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'UPDATE_QUOTATION', "Updated quotation {$quotation['quotation_number']}");

            setFlash('success', "Quotation {$quotation['quotation_number']} updated successfully!");
            header("Location: " . BASE_URL . "/modules/quotations/view.php?id=" . $quoteId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to update quotation: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-xl-11">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Quotation <?= e($quotation['quotation_number']) ?>
                </span>
                <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $quoteId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Quote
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

                <form action="<?= BASE_URL ?>/modules/quotations/edit.php?id=<?= $quoteId ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3 mb-4 p-3 bg-light rounded border">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small text-muted">Quotation #</label>
                            <input type="text" class="form-control font-monospace bg-light" value="<?= e($quotation['quotation_number']) ?>" disabled>
                        </div>

                        <div class="col-md-5">
                            <label for="customer_id" class="form-label fw-semibold small text-muted">Customer <span class="text-danger">*</span></label>
                            <select class="form-select" id="customer_id" name="customer_id" required>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ($quotation['customer_id'] == $c['id']) ? 'selected' : '' ?>>
                                        <?= e($c['name']) ?> (<?= e($c['customer_type']) ?> - <?= e($c['contact_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label for="date_issued" class="form-label fw-semibold small text-muted">Date Issued <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date_issued" name="date_issued" value="<?= e($quotation['date_issued']) ?>" required>
                        </div>

                        <div class="col-md-2">
                            <label for="valid_until" class="form-label fw-semibold small text-muted">Valid Until <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="valid_until" name="valid_until" value="<?= e($quotation['valid_until']) ?>" required>
                        </div>
                    </div>

                    <!-- Items Container -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-ruler-combined text-primary me-2"></i> Fabrication Line Items
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Item
                        </button>
                    </div>

                    <div id="itemsContainer" class="d-flex flex-column gap-3 mb-4">
                        <?php foreach ($items as $idx => $it): ?>
                            <div class="card border p-3 item-row bg-white shadow-sm">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-secondary">Item #<?= $idx + 1 ?></span>
                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 remove-item-btn">
                                        <i class="fa-solid fa-trash me-1"></i> Remove
                                    </button>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold text-muted">Product Type</label>
                                        <select name="product_type[]" class="form-select form-select-sm">
                                            <option value="Sliding Glass Window" <?= $it['product_type'] === 'Sliding Glass Window' ? 'selected' : '' ?>>Sliding Glass Window</option>
                                            <option value="Casement / Awning Window" <?= $it['product_type'] === 'Casement / Awning Window' ? 'selected' : '' ?>>Casement / Awning Window</option>
                                            <option value="Sliding Glass Door" <?= $it['product_type'] === 'Sliding Glass Door' ? 'selected' : '' ?>>Sliding Glass Door</option>
                                            <option value="Swing Glass Door" <?= $it['product_type'] === 'Swing Glass Door' ? 'selected' : '' ?>>Swing Glass Door</option>
                                            <option value="Polished / Beveled Mirror" <?= $it['product_type'] === 'Polished / Beveled Mirror' ? 'selected' : '' ?>>Polished / Beveled Mirror</option>
                                            <option value="Wooden Hanging / Base Cabinet" <?= $it['product_type'] === 'Wooden Hanging / Base Cabinet' ? 'selected' : '' ?>>Wooden Cabinet / Furniture</option>
                                            <option value="Metal Window Grills" <?= $it['product_type'] === 'Metal Window Grills' ? 'selected' : '' ?>>Metal Window Grills</option>
                                            <option value="Security Gate / Fence Panel" <?= $it['product_type'] === 'Security Gate / Fence Panel' ? 'selected' : '' ?>>Security Gate / Fence Panel</option>
                                            <option value="Stair / Balcony Railing" <?= $it['product_type'] === 'Stair / Balcony Railing' ? 'selected' : '' ?>>Stair / Balcony Railing</option>
                                            <option value="Glass Partition / Storefront" <?= $it['product_type'] === 'Glass Partition / Storefront' ? 'selected' : '' ?>>Glass Partition / Storefront</option>
                                        </select>
                                    </div>

                                    <div class="col-md-8">
                                        <label class="form-label small fw-semibold text-muted">Description</label>
                                        <input type="text" name="item_description[]" class="form-control form-control-sm" value="<?= e($it['item_description']) ?>" required>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-muted">Width</label>
                                        <input type="number" step="0.01" min="0" name="width[]" class="form-control form-control-sm item-width" value="<?= $it['width'] ?>">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-muted">Height</label>
                                        <input type="number" step="0.01" min="0" name="height[]" class="form-control form-control-sm item-height" value="<?= $it['height'] ?>">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-muted">Unit</label>
                                        <select name="dimension_unit[]" class="form-select form-select-sm">
                                            <option value="inches" <?= $it['dimension_unit'] === 'inches' ? 'selected' : '' ?>>inches</option>
                                            <option value="cm" <?= $it['dimension_unit'] === 'cm' ? 'selected' : '' ?>>cm</option>
                                            <option value="feet" <?= $it['dimension_unit'] === 'feet' ? 'selected' : '' ?>>feet</option>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-muted">Quantity</label>
                                        <input type="number" min="1" name="quantity[]" class="form-control form-control-sm item-qty" value="<?= $it['quantity'] ?>" required>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-muted">Unit Price (₱)</label>
                                        <input type="number" step="0.01" min="0" name="unit_price[]" class="form-control form-control-sm item-price" value="<?= $it['unit_price'] ?>" required>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-muted text-end d-block">Subtotal</label>
                                        <div class="form-control form-control-sm bg-light text-end fw-bold item-subtotal"><?= formatCurrency($it['subtotal']) ?></div>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-muted">Specs / Finishes</label>
                                        <input type="text" name="material_specs[]" class="form-control form-control-sm" value="<?= e($it['material_specs']) ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="row g-4 pt-3 border-top">
                        <div class="col-md-7">
                            <label for="terms_conditions" class="form-label fw-semibold small text-muted">Terms & Conditions</label>
                            <textarea class="form-control small" id="terms_conditions" name="terms_conditions" rows="4"><?= e($quotation['terms_conditions']) ?></textarea>
                        </div>

                        <div class="col-md-5">
                            <div class="card bg-light border p-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal:</span>
                                    <span class="fw-bold fs-6" id="summarySubtotal"><?= formatCurrency($quotation['subtotal']) ?></span>
                                </div>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label for="discount_amount" class="text-muted mb-0 small">Discount (₱):</label>
                                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end" id="discount_amount" name="discount_amount" value="<?= (float)$quotation['discount_amount'] ?>" style="width: 140px;">
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-dark fs-5">Total Quotation:</span>
                                    <span class="fw-bold text-primary fs-4" id="summaryGrandTotal"><?= formatCurrency($quotation['total_amount']) ?></span>
                                </div>
                                <div class="mt-3">
                                    <label for="status" class="form-label fw-semibold small text-muted">Status</label>
                                    <select class="form-select form-select-sm" id="status" name="status">
                                        <option value="Draft" <?= $quotation['status'] === 'Draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="Sent" <?= $quotation['status'] === 'Sent' ? 'selected' : '' ?>>Sent</option>
                                        <option value="Approved" <?= $quotation['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                                        <option value="Rejected" <?= $quotation['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                        <option value="Expired" <?= $quotation['status'] === 'Expired' ? 'selected' : '' ?>>Expired</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $quoteId ?>" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Quotation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function bindCardEvents(card) {
    const qty = card.querySelector('.item-qty');
    const price = card.querySelector('.item-price');
    const removeBtn = card.querySelector('.remove-item-btn');

    [qty, price].forEach(inp => inp.addEventListener('input', recalcQuote));

    removeBtn.addEventListener('click', function() {
        if (document.querySelectorAll('.item-row').length > 1) {
            card.remove();
            recalcQuote();
        } else {
            alert('A quotation must contain at least one line item.');
        }
    });
}

function recalcQuote() {
    let subtotal = 0;
    const cards = document.querySelectorAll('.item-row');

    cards.forEach(card => {
        const q = parseInt(card.querySelector('.item-qty').value) || 0;
        const p = parseFloat(card.querySelector('.item-price').value) || 0;
        const sub = q * p;
        subtotal += sub;
        card.querySelector('.item-subtotal').textContent = '₱ ' + sub.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

    const disc = parseFloat(document.getElementById('discount_amount').value) || 0;
    const grand = Math.max(0, subtotal - disc);

    document.getElementById('summarySubtotal').textContent = '₱ ' + subtotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('summaryGrandTotal').textContent = '₱ ' + grand.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.item-row').forEach(bindCardEvents);
    document.getElementById('discount_amount').addEventListener('input', recalcQuote);

    document.getElementById('addItemBtn').addEventListener('click', function() {
        const container = document.getElementById('itemsContainer');
        const count = document.querySelectorAll('.item-row').length + 1;
        const div = document.createElement('div');
        div.className = 'card border p-3 item-row bg-white shadow-sm';
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-secondary">Item #${count}</span>
                <button type="button" class="btn btn-outline-danger btn-sm py-0 remove-item-btn">
                    <i class="fa-solid fa-trash me-1"></i> Remove
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Product Type</label>
                    <select name="product_type[]" class="form-select form-select-sm">
                        <option value="Sliding Glass Window">Sliding Glass Window</option>
                        <option value="Casement / Awning Window">Casement / Awning Window</option>
                        <option value="Sliding Glass Door">Sliding Glass Door</option>
                        <option value="Polished / Beveled Mirror">Polished / Beveled Mirror</option>
                        <option value="Wooden Hanging / Base Cabinet">Wooden Cabinet / Furniture</option>
                        <option value="Metal Window Grills">Metal Window Grills</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold text-muted">Description</label>
                    <input type="text" name="item_description[]" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Width</label>
                    <input type="number" step="0.01" min="0" name="width[]" class="form-control form-control-sm item-width" value="48">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Height</label>
                    <input type="number" step="0.01" min="0" name="height[]" class="form-control form-control-sm item-height" value="60">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Unit</label>
                    <select name="dimension_unit[]" class="form-select form-select-sm">
                        <option value="inches" selected>inches</option>
                        <option value="cm">cm</option>
                        <option value="feet">feet</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Quantity</label>
                    <input type="number" min="1" name="quantity[]" class="form-control form-control-sm item-qty" value="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Unit Price (₱)</label>
                    <input type="number" step="0.01" min="0" name="unit_price[]" class="form-control form-control-sm item-price" value="0" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted text-end d-block">Subtotal</label>
                    <div class="form-control form-control-sm bg-light text-end fw-bold item-subtotal">₱ 0.00</div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold text-muted">Specs / Finishes</label>
                    <input type="text" name="material_specs[]" class="form-control form-control-sm">
                </div>
            </div>
        `;
        container.appendChild(div);
        bindCardEvents(div);
        recalcQuote();
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
