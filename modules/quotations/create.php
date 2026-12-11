<?php
/**
 * Create New Measurement & Price Quotation
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Create Quotation";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$customers = $pdo->query("SELECT id, name, customer_type, contact_number FROM customers ORDER BY name ASC")->fetchAll();

$selectedCustomerId = (int)($_GET['customer_id'] ?? 0);
$linkedInquiryId = (int)($_GET['inquiry_id'] ?? 0);

$initialProductType = 'Sliding Glass Window';
$initialSpecs = '';

if ($linkedInquiryId > 0) {
    $stmtInq = $pdo->prepare("SELECT * FROM inquiries WHERE id = ?");
    $stmtInq->execute([$linkedInquiryId]);
    $inq = $stmtInq->fetch();
    if ($inq) {
        $selectedCustomerId = (int)$inq['customer_id'];
        $initialProductType = $inq['product_type'];
        $initialSpecs = $inq['design_notes'];
    }
}

$quotationNumber = generateDocNumber('QT', 'quotations', 'quotation_number');
$dateIssued = date('Y-m-d');
$validUntil = date('Y-m-d', strtotime('+30 days'));
$defaultTerms = "1. Quotation validity: 30 calendar days from issue date.\n2. Payment terms: 50% mobilization down payment upon order confirmation, 50% balance upon completed fabrication and delivery/installation.\n3. Free delivery and installation within Digos City proper.\n4. Standard 1-year craftsmanship and hardware alignment warranty.";

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $inquiryId = !empty($_POST['inquiry_id']) ? (int)$_POST['inquiry_id'] : null;
    $quotationNumber = sanitize($_POST['quotation_number'] ?? '');
    $dateIssued = sanitize($_POST['date_issued'] ?? date('Y-m-d'));
    $validUntil = sanitize($_POST['valid_until'] ?? date('Y-m-d', strtotime('+30 days')));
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

    if ($customerId <= 0) {
        $errors[] = "Please select a valid customer.";
    }
    if (empty($quotationNumber)) {
        $errors[] = "Quotation number is required.";
    }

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
        $errors[] = "Please add at least one line item with description and price.";
    }

    if ($discountAmount < 0) {
        $discountAmount = 0;
    }
    $totalAmount = max(0, $subtotal - $discountAmount);

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmtQuote = $pdo->prepare("
                INSERT INTO quotations (quotation_number, customer_id, inquiry_id, date_issued, valid_until, subtotal, discount_amount, total_amount, status, terms_conditions, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmtQuote->execute([
                $quotationNumber, $customerId, $inquiryId, $dateIssued, $validUntil,
                $subtotal, $discountAmount, $totalAmount, $status, $termsConditions, $_SESSION['user_id']
            ]);
            $quoteId = $pdo->lastInsertId();

            // Insert line items
            $stmtItem = $pdo->prepare("
                INSERT INTO quotation_items (quotation_id, product_type, item_description, width, height, dimension_unit, quantity, material_specs, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($validItems as $item) {
                $stmtItem->execute([
                    $quoteId, $item['product_type'], $item['item_description'],
                    $item['width'], $item['height'], $item['dimension_unit'],
                    $item['quantity'], $item['material_specs'], $item['unit_price'], $item['subtotal']
                ]);
            }

            // Update inquiry status if linked
            if ($inquiryId) {
                $stmtInqUp = $pdo->prepare("UPDATE inquiries SET status = 'Quoted', updated_at = NOW() WHERE id = ?");
                $stmtInqUp->execute([$inquiryId]);
            }

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'CREATE_QUOTATION', "Generated quotation {$quotationNumber} total " . formatCurrency($totalAmount));

            setFlash('success', "Quotation {$quotationNumber} created successfully!");
            header("Location: " . BASE_URL . "/modules/quotations/view.php?id=" . $quoteId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to save quotation: " . $e->getMessage();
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
                    <i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i> Measurement & Price Quotation Builder
                </span>
                <a href="<?= BASE_URL ?>/modules/quotations/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Quotations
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

                <form action="<?= BASE_URL ?>/modules/quotations/create.php" method="POST" id="quotationForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="inquiry_id" value="<?= $linkedInquiryId ?>">

                    <!-- Header Details -->
                    <div class="row g-3 mb-4 p-3 bg-light rounded border">
                        <div class="col-md-3">
                            <label for="quotation_number" class="form-label fw-semibold small text-muted">Quotation # <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="quotation_number" name="quotation_number" value="<?= e($quotationNumber) ?>" required>
                        </div>

                        <div class="col-md-5">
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
                                <a href="<?= BASE_URL ?>/modules/customers/create.php" target="_blank" class="btn btn-outline-primary" title="Add Customer">
                                    <i class="fa-solid fa-user-plus"></i>
                                </a>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <label for="date_issued" class="form-label fw-semibold small text-muted">Date Issued <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date_issued" name="date_issued" value="<?= e($dateIssued) ?>" required>
                        </div>

                        <div class="col-md-2">
                            <label for="valid_until" class="form-label fw-semibold small text-muted">Valid Until <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="valid_until" name="valid_until" value="<?= e($validUntil) ?>" required>
                        </div>
                    </div>

                    <!-- Line Items Section -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-ruler-combined text-primary me-2"></i> Fabrication Line Items & Dimension Calculator
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Line Item
                        </button>
                    </div>

                    <div id="itemsContainer" class="d-flex flex-column gap-3 mb-4">
                        <!-- Dynamic Item Cards -->
                    </div>

                    <!-- Summary & Terms Section -->
                    <div class="row g-4 pt-3 border-top">
                        <div class="col-md-7">
                            <label for="terms_conditions" class="form-label fw-semibold small text-muted">Terms, Conditions & Warranties</label>
                            <textarea class="form-control small" id="terms_conditions" name="terms_conditions" rows="4"><?= e($defaultTerms) ?></textarea>
                            <div class="form-text small">Printed directly at the bottom of the formal quotation document.</div>
                        </div>

                        <div class="col-md-5">
                            <div class="card bg-light border p-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal:</span>
                                    <span class="fw-bold fs-6" id="summarySubtotal">₱ 0.00</span>
                                </div>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label for="discount_amount" class="text-muted mb-0 small">Special Discount (₱):</label>
                                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end" id="discount_amount" name="discount_amount" value="0.00" style="width: 140px;">
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-dark fs-5">Total Quotation:</span>
                                    <span class="fw-bold text-primary fs-4" id="summaryGrandTotal">₱ 0.00</span>
                                </div>
                                <div class="mt-3">
                                    <label for="status" class="form-label fw-semibold small text-muted">Initial Quotation Status</label>
                                    <select class="form-select form-select-sm" id="status" name="status">
                                        <option value="Sent" selected>Sent (Ready for Client Approval)</option>
                                        <option value="Draft">Draft (Internal Review)</option>
                                        <option value="Approved">Approved (Customer Accepted)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/quotations/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Quotation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let itemIndex = 0;

function addItemRow(defaultType = 'Sliding Glass Window', defaultDesc = '', defaultW = 48, defaultH = 60, defaultPrice = 4500, defaultSpecs = '') {
    itemIndex++;
    const container = document.getElementById('itemsContainer');
    const card = document.createElement('div');
    card.className = 'card border p-3 item-row bg-white shadow-sm';
    card.id = `item_card_${itemIndex}`;

    card.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-secondary">Item #${itemIndex}</span>
            <button type="button" class="btn btn-outline-danger btn-sm py-0 remove-item-btn" title="Remove this item">
                <i class="fa-solid fa-trash me-1"></i> Remove
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted">Product Type</label>
                <select name="product_type[]" class="form-select form-select-sm product-type-select">
                    <option value="Sliding Glass Window" ${defaultType === 'Sliding Glass Window' ? 'selected' : ''}>Sliding Glass Window</option>
                    <option value="Casement / Awning Window" ${defaultType === 'Casement / Awning Window' ? 'selected' : ''}>Casement / Awning Window</option>
                    <option value="Sliding Glass Door" ${defaultType === 'Sliding Glass Door' ? 'selected' : ''}>Sliding Glass Door</option>
                    <option value="Swing Glass Door" ${defaultType === 'Swing Glass Door' ? 'selected' : ''}>Swing Glass Door</option>
                    <option value="Polished / Beveled Mirror" ${defaultType === 'Polished / Beveled Mirror' ? 'selected' : ''}>Polished / Beveled Mirror</option>
                    <option value="Wooden Hanging / Base Cabinet" ${defaultType === 'Wooden Hanging / Base Cabinet' ? 'selected' : ''}>Wooden Cabinet / Furniture</option>
                    <option value="Metal Window Grills" ${defaultType === 'Metal Window Grills' ? 'selected' : ''}>Metal Window Grills</option>
                    <option value="Security Gate / Fence Panel" ${defaultType === 'Security Gate / Fence Panel' ? 'selected' : ''}>Security Gate / Fence Panel</option>
                    <option value="Stair / Balcony Railing" ${defaultType === 'Stair / Balcony Railing' ? 'selected' : ''}>Stair / Balcony Railing</option>
                    <option value="Glass Partition / Storefront" ${defaultType === 'Glass Partition / Storefront' ? 'selected' : ''}>Glass Partition / Storefront</option>
                </select>
            </div>

            <div class="col-md-8">
                <label class="form-label small fw-semibold text-muted">Item Description <span class="text-danger">*</span></label>
                <input type="text" name="item_description[]" class="form-control form-control-sm item-desc" value="${defaultDesc || defaultType}" required placeholder="e.g. 2-Panel Aluminum Sliding Window (Analok)">
            </div>

            <!-- Dimensions -->
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Width</label>
                <input type="number" step="0.01" min="0" name="width[]" class="form-control form-control-sm item-width" value="${defaultW}">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">Height</label>
                <input type="number" step="0.01" min="0" name="height[]" class="form-control form-control-sm item-height" value="${defaultH}">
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
                <input type="number" step="0.01" min="0" name="unit_price[]" class="form-control form-control-sm item-price" value="${defaultPrice}" required>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted text-end d-block">Subtotal (₱)</label>
                <div class="form-control form-control-sm bg-light text-end fw-bold item-subtotal">₱ 0.00</div>
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold text-muted">Materials, Glass Thickness, Finishes & Specs</label>
                <input type="text" name="material_specs[]" class="form-control form-control-sm" value="${defaultSpecs}" placeholder="e.g. 1/4 Bronze Glass, Analok Aluminum Section 798, Heavy Rollers">
            </div>
        </div>
    `;

    container.appendChild(card);
    bindCardEvents(card);
    recalcQuote();
}

function bindCardEvents(card) {
    const wInput = card.querySelector('.item-width');
    const hInput = card.querySelector('.item-height');
    const qtyInput = card.querySelector('.item-qty');
    const priceInput = card.querySelector('.item-price');
    const descInput = card.querySelector('.item-desc');
    const typeSelect = card.querySelector('.product-type-select');
    const removeBtn = card.querySelector('.remove-item-btn');

    typeSelect.addEventListener('change', function() {
        if (!descInput.value || descInput.value.includes('Window') || descInput.value.includes('Door') || descInput.value.includes('Grill')) {
            descInput.value = this.value;
        }
    });

    [wInput, hInput, qtyInput, priceInput].forEach(inp => {
        inp.addEventListener('input', recalcQuote);
    });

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
        const qty = parseInt(card.querySelector('.item-qty').value) || 0;
        const price = parseFloat(card.querySelector('.item-price').value) || 0;
        const line = qty * price;
        subtotal += line;
        card.querySelector('.item-subtotal').textContent = '₱ ' + line.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

    const discount = parseFloat(document.getElementById('discount_amount').value) || 0;
    const grandTotal = Math.max(0, subtotal - discount);

    document.getElementById('summarySubtotal').textContent = '₱ ' + subtotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('summaryGrandTotal').textContent = '₱ ' + grandTotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addItemBtn').addEventListener('click', function() {
        addItemRow();
    });

    document.getElementById('discount_amount').addEventListener('input', recalcQuote);

    // Initial Row with pre-filled inquiry values if any
    const initType = <?= json_encode($initialProductType) ?>;
    const initSpecs = <?= json_encode($initialSpecs) ?>;
    addItemRow(initType, initType, 48, 60, 4500, initSpecs);
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
