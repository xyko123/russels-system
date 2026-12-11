<?php
/**
 * Create Direct Fabrication Order
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Create Direct Order";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$customers = $pdo->query("SELECT id, name, customer_type, contact_number FROM customers ORDER BY name ASC")->fetchAll();

$orderNumber = generateDocNumber('ORD', 'orders', 'order_number');
$orderDate = date('Y-m-d');
$targetDate = date('Y-m-d', strtotime('+14 days'));
$selectedCustomerId = (int)($_GET['customer_id'] ?? 0);
$notes = '';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $orderNumber = sanitize($_POST['order_number'] ?? '');
    $orderDate = sanitize($_POST['order_date'] ?? date('Y-m-d'));
    $targetDate = !empty($_POST['target_date']) ? sanitize($_POST['target_date']) : null;
    $notes = sanitize($_POST['notes'] ?? '');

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
    if (empty($orderNumber)) {
        $errors[] = "Order number is required.";
    }

    $validItems = [];
    $totalAmount = 0;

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
            $totalAmount += $lineTotal;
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

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $amountPaid = 0.00;
            $balance = $totalAmount;

            $stmtOrder = $pdo->prepare("
                INSERT INTO orders (order_number, customer_id, quotation_id, order_date, target_completion_date, total_amount, amount_paid, balance, order_status, payment_status, notes, created_by, created_at)
                VALUES (?, ?, NULL, ?, ?, ?, ?, ?, 'Pending', 'Unpaid', ?, ?, NOW())
            ");
            $stmtOrder->execute([$orderNumber, $customerId, $orderDate, $targetDate, $totalAmount, $amountPaid, $balance, $notes, $_SESSION['user_id']]);
            $orderId = $pdo->lastInsertId();

            $stmtItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_type, item_description, width, height, dimension_unit, quantity, material_specs, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($validItems as $it) {
                $stmtItem->execute([
                    $orderId, $it['product_type'], $it['item_description'],
                    $it['width'], $it['height'], $it['dimension_unit'],
                    $it['quantity'], $it['material_specs'], $it['unit_price'], $it['subtotal']
                ]);
            }

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'CREATE_DIRECT_ORDER', "Created direct order {$orderNumber} total " . formatCurrency($totalAmount));

            setFlash('success', "Order {$orderNumber} successfully registered!");
            header("Location: " . BASE_URL . "/modules/orders/view.php?id=" . $orderId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to create order: " . $e->getMessage();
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
                    <i class="fa-solid fa-cart-plus text-primary me-2"></i> Register Direct Customer Order
                </span>
                <a href="<?= BASE_URL ?>/modules/orders/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Orders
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

                <form action="<?= BASE_URL ?>/modules/orders/create.php" method="POST">
                    <?= csrfField() ?>

                    <div class="row g-3 mb-4 p-3 bg-light rounded border">
                        <div class="col-md-3">
                            <label for="order_number" class="form-label fw-semibold small text-muted">
                                Order # <span class="badge bg-secondary ms-1">Read-only</span>
                            </label>
                            <input type="text" class="form-control font-monospace bg-white text-secondary fw-semibold" id="order_number" name="order_number" value="<?= e($orderNumber) ?>" readonly tabindex="-1" required>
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
                                <button type="button" class="btn btn-outline-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#quickAddCustomerModal" title="Add New Customer">
                                    <i class="fa-solid fa-user-plus me-1"></i> Add
                                </button>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <label for="order_date" class="form-label fw-semibold small text-muted">Order Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="order_date" name="order_date" value="<?= e($orderDate) ?>" required>
                        </div>

                        <div class="col-md-2">
                            <label for="target_date" class="form-label fw-semibold small text-muted">Target Completion</label>
                            <input type="date" class="form-control" id="target_date" name="target_date" value="<?= e($targetDate) ?>">
                        </div>

                        <div class="col-12">
                            <label for="notes" class="form-label fw-semibold small text-muted">Order Notes / Delivery Instructions</label>
                            <input type="text" class="form-control" id="notes" name="notes" value="<?= e($notes) ?>" placeholder="e.g. Special glass edging requested, delivery to site on a Saturday morning">
                        </div>
                    </div>

                    <!-- Items Container -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-list-ol text-primary me-2"></i> Fabrication Order Items
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Item
                        </button>
                    </div>

                    <div id="itemsContainer" class="d-flex flex-column gap-3 mb-4"></div>

                    <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded border mb-4">
                        <span class="fw-bold text-dark fs-5">Total Order Amount:</span>
                        <span class="fw-bold text-primary fs-4" id="grandTotalDisplay">₱ 0.00</span>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/orders/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-cart-shopping me-1"></i> Confirm & Save Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let itemIndex = 0;

function addItemRow(defaultType = 'Sliding Glass Window', defaultDesc = 'Sliding Glass Window 48x60', defaultPrice = 5500) {
    itemIndex++;
    const container = document.getElementById('itemsContainer');
    const card = document.createElement('div');
    card.className = 'card border p-3 item-row bg-white shadow-sm';

    card.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-secondary">Item #${itemIndex}</span>
            <button type="button" class="btn btn-outline-danger btn-sm py-0 remove-item-btn" title="Remove item">
                <i class="fa-solid fa-trash me-1"></i> Remove
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted">Product Type</label>
                <select name="product_type[]" class="form-select form-select-sm">
                    <option value="Sliding Glass Window" ${defaultType === 'Sliding Glass Window' ? 'selected' : ''}>Sliding Glass Window</option>
                    <option value="Casement / Awning Window">Casement / Awning Window</option>
                    <option value="Sliding Glass Door">Sliding Glass Door</option>
                    <option value="Polished / Beveled Mirror">Polished / Beveled Mirror</option>
                    <option value="Wooden Hanging / Base Cabinet">Wooden Cabinet / Furniture</option>
                    <option value="Metal Window Grills">Metal Window Grills</option>
                    <option value="Security Gate / Fence Panel">Security Gate / Fence Panel</option>
                    <option value="Stair / Balcony Railing">Stair / Balcony Railing</option>
                </select>
            </div>

            <div class="col-md-8">
                <label class="form-label small fw-semibold text-muted">Item Description <span class="text-danger">*</span></label>
                <input type="text" name="item_description[]" class="form-control form-control-sm" value="${defaultDesc}" required>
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
                <input type="number" step="0.01" min="0" name="unit_price[]" class="form-control form-control-sm item-price" value="${defaultPrice}" required>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted text-end d-block">Subtotal</label>
                <div class="form-control form-control-sm bg-light text-end fw-bold item-subtotal">₱ 0.00</div>
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold text-muted">Material Specs & Details</label>
                <input type="text" name="material_specs[]" class="form-control form-control-sm" placeholder="e.g. 1/4 bronze glass, Analok aluminum frame 798">
            </div>
        </div>
    `;

    container.appendChild(card);
    bindCardEvents(card);
    recalcOrder();
}

function bindCardEvents(card) {
    const qty = card.querySelector('.item-qty');
    const price = card.querySelector('.item-price');
    const removeBtn = card.querySelector('.remove-item-btn');

    [qty, price].forEach(inp => inp.addEventListener('input', recalcOrder));

    removeBtn.addEventListener('click', function() {
        if (document.querySelectorAll('.item-row').length > 1) {
            card.remove();
            recalcOrder();
        } else {
            alert('At least one item is required in the order.');
        }
    });
}

function recalcOrder() {
    let grandTotal = 0;
    const cards = document.querySelectorAll('.item-row');

    cards.forEach(card => {
        const q = parseInt(card.querySelector('.item-qty').value) || 0;
        const p = parseFloat(card.querySelector('.item-price').value) || 0;
        const sub = q * p;
        grandTotal += sub;
        card.querySelector('.item-subtotal').textContent = '₱ ' + sub.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

    document.getElementById('grandTotalDisplay').textContent = '₱ ' + grandTotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addItemBtn').addEventListener('click', function() {
        addItemRow();
    });

    addItemRow();

    const quickForm = document.getElementById('quickAddCustomerForm');
    const quickError = document.getElementById('quickCustomerError');
    const quickBtn = document.getElementById('quickSaveCustomerBtn');
    const customerSelect = document.getElementById('customer_id');

    quickForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        quickError.classList.add('d-none');
        quickBtn.disabled = true;
        quickBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving...';

        try {
            const resp = await fetch('<?= BASE_URL ?>/modules/customers/quick_create.php', {
                method: 'POST',
                body: new FormData(quickForm)
            });
            const data = await resp.json();

            if (!resp.ok || !data.success) {
                quickError.textContent = data.message || 'Could not save customer.';
                quickError.classList.remove('d-none');
            } else {
                const c = data.customer;
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = `${c.name} (${c.customer_type} - ${c.contact_number})`;
                opt.selected = true;
                customerSelect.appendChild(opt);
                customerSelect.value = String(c.id);

                quickForm.reset();
                document.getElementById('qc_addr_city').value = 'Digos City';
                const modalEl = document.getElementById('quickAddCustomerModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
            }
        } catch (err) {
            quickError.textContent = 'Network error while saving customer.';
            quickError.classList.remove('d-none');
        } finally {
            quickBtn.disabled = false;
            quickBtn.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i> Save & Select Customer';
        }
    });
});
</script>

<!-- Quick Add Customer Modal -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-labelledby="quickAddCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="quickAddCustomerModalLabel">
                    <i class="fa-solid fa-user-plus text-primary me-2"></i> Quick Add Customer
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddCustomerForm">
                <div class="modal-body">
                    <div id="quickCustomerError" class="alert alert-danger py-2 small d-none"></div>
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="qc_customer_type" class="form-label fw-semibold small text-muted">Customer Classification <span class="text-danger">*</span></label>
                            <select class="form-select" id="qc_customer_type" name="customer_type" required>
                                <option value="Homeowner">Homeowner (Residential)</option>
                                <option value="Contractor">Contractor / Architect / Builder</option>
                                <option value="Business">Commercial / Business Establishment</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="qc_name" class="form-label fw-semibold small text-muted">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="qc_name" name="name" required placeholder="e.g. Juanita Dela Cruz">
                        </div>
                        <div class="col-md-6">
                            <label for="qc_company_name" class="form-label fw-semibold small text-muted">Company / Project Name</label>
                            <input type="text" class="form-control" id="qc_company_name" name="company_name" placeholder="Optional">
                        </div>
                        <div class="col-md-6">
                            <label for="qc_contact_number" class="form-label fw-semibold small text-muted">Contact Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="qc_contact_number" name="contact_number" required placeholder="e.g. 0917-123-4567">
                        </div>
                        <div class="col-md-12">
                            <label for="qc_email" class="form-label fw-semibold small text-muted">Email Address</label>
                            <input type="email" class="form-control" id="qc_email" name="email" placeholder="Optional (e.g. client@example.com)">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-muted mb-1">Installation / Site Address <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm" name="addr_purok" id="qc_addr_purok" placeholder="Purok (e.g. Purok 5)">
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm" name="addr_street" id="qc_addr_street" placeholder="Street (e.g. Roxas Ext.)">
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm" name="addr_barangay" id="qc_addr_barangay" required placeholder="Barangay (e.g. Zone 1)">
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm" name="addr_city" id="qc_addr_city" required placeholder="City / Municipality" value="Digos City">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold" id="quickSaveCustomerBtn">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save & Select Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
