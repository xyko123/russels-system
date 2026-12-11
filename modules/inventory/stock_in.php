<?php
/**
 * Receive Supplier Delivery (Stock-In)
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Supplier Stock-In Delivery";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE status = 'Active' ORDER BY supplier_name ASC")->fetchAll();
$materials = $pdo->query("SELECT id, material_code, material_name, unit, unit_cost, quantity_on_hand FROM materials ORDER BY material_name ASC")->fetchAll();

$errors = [];
$referenceNo = generateDocNumber('STK', 'stock_ins', 'reference_no');
$supplierId = '';
$deliveryDate = date('Y-m-d');
$remarks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    $supplierId = (int)($_POST['supplier_id'] ?? 0);
    $referenceNo = sanitize($_POST['reference_no'] ?? '');
    $deliveryDate = sanitize($_POST['delivery_date'] ?? date('Y-m-d'));
    $remarks = sanitize($_POST['remarks'] ?? '');

    $itemMaterialIds = $_POST['material_id'] ?? [];
    $itemQuantities = $_POST['quantity'] ?? [];
    $itemCosts = $_POST['unit_cost'] ?? [];

    if ($supplierId <= 0) {
        $errors[] = "Please select a valid supplier.";
    }
    if (empty($referenceNo)) {
        $errors[] = "Delivery reference number is required.";
    }
    if (empty($itemMaterialIds) || !is_array($itemMaterialIds)) {
        $errors[] = "Please add at least one material to receive.";
    }

    // Validate rows
    $validItems = [];
    $totalCost = 0;

    for ($i = 0; $i < count($itemMaterialIds); $i++) {
        $matId = (int)($itemMaterialIds[$i] ?? 0);
        $qty = (float)($itemQuantities[$i] ?? 0);
        $cost = (float)($itemCosts[$i] ?? 0);

        if ($matId > 0 && $qty > 0) {
            $subtotal = $qty * $cost;
            $totalCost += $subtotal;
            $validItems[] = [
                'material_id' => $matId,
                'quantity'    => $qty,
                'unit_cost'   => $cost,
                'subtotal'    => $subtotal
            ];
        }
    }

    if (empty($validItems)) {
        $errors[] = "You must enter valid quantities (> 0) for the materials delivered.";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // 1. Insert Header
            $stmtHeader = $pdo->prepare("
                INSERT INTO stock_ins (reference_no, supplier_id, delivery_date, total_cost, remarks, received_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmtHeader->execute([$referenceNo, $supplierId, $deliveryDate, $totalCost, $remarks, $_SESSION['user_id']]);
            $stockInId = $pdo->lastInsertId();

            // 2. Insert Items & Update Inventory
            $stmtItem = $pdo->prepare("
                INSERT INTO stock_in_items (stock_in_id, material_id, quantity, unit_cost, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmtMatUpdate = $pdo->prepare("
                UPDATE materials 
                SET quantity_on_hand = quantity_on_hand + ?, unit_cost = ?, updated_at = NOW()
                WHERE id = ?
            ");

            $stmtMatGet = $pdo->prepare("SELECT quantity_on_hand FROM materials WHERE id = ?");

            $stmtMovement = $pdo->prepare("
                INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after, reference_type, reference_id, remarks, created_by, created_at)
                VALUES (?, 'Stock In', ?, ?, 'Supplier Delivery', ?, ?, ?, NOW())
            ");

            foreach ($validItems as $item) {
                // Insert item record
                $stmtItem->execute([$stockInId, $item['material_id'], $item['quantity'], $item['unit_cost'], $item['subtotal']]);

                // Update material stock and latest unit cost
                $stmtMatUpdate->execute([$item['quantity'], $item['unit_cost'], $item['material_id']]);

                // Query snapshot balance
                $stmtMatGet->execute([$item['material_id']]);
                $newBalance = (float)$stmtMatGet->fetchColumn();

                // Log movement
                $movementRemarks = "Supplier Delivery Ref: {$referenceNo}";
                $stmtMovement->execute([$item['material_id'], $item['quantity'], $newBalance, $stockInId, $movementRemarks, $_SESSION['user_id']]);
            }

            $pdo->commit();
            logActivity($_SESSION['user_id'], 'STOCK_IN', "Received delivery {$referenceNo} total " . formatCurrency($totalCost));

            setFlash('success', "Delivery {$referenceNo} successfully received and inventory updated!");
            header("Location: " . BASE_URL . "/modules/inventory/index.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to process stock delivery: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="fa-solid fa-truck-ramp-box text-success me-2"></i> Receive Supplier Delivery (Stock-In)
                </span>
                <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Inventory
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

                <form action="<?= BASE_URL ?>/modules/inventory/stock_in.php" method="POST" id="stockInForm">
                    <?= csrfField() ?>

                    <!-- Delivery Header Info -->
                    <div class="row g-3 mb-4 p-3 bg-light rounded border">
                        <div class="col-md-4">
                            <label for="reference_no" class="form-label fw-semibold small text-muted">Delivery Reference # / DR <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="reference_no" name="reference_no" value="<?= e($referenceNo) ?>" required>
                        </div>

                        <div class="col-md-5">
                            <label for="supplier_id" class="form-label fw-semibold small text-muted">Supplier <span class="text-danger">*</span></label>
                            <select class="form-select" id="supplier_id" name="supplier_id" required>
                                <option value="">-- Choose Supplier --</option>
                                <?php foreach ($suppliers as $sup): ?>
                                    <option value="<?= $sup['id'] ?>" <?= ($supplierId === (int)$sup['id']) ? 'selected' : '' ?>>
                                        <?= e($sup['supplier_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="delivery_date" class="form-label fw-semibold small text-muted">Delivery Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="delivery_date" name="delivery_date" value="<?= e($deliveryDate) ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="remarks" class="form-label fw-semibold small text-muted">Remarks / PO Notes</label>
                            <input type="text" class="form-control" id="remarks" name="remarks" value="<?= e($remarks) ?>" placeholder="e.g. Delivered via delivery van, batch inspected by workshop lead">
                        </div>
                    </div>

                    <!-- Line Items Table -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-list-check text-primary me-2"></i> Delivered Materials List
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addRowBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Material Row
                        </button>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered align-middle" id="itemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 45%;">Material Item <span class="text-danger">*</span></th>
                                    <th style="width: 20%;">Quantity Delivered <span class="text-danger">*</span></th>
                                    <th style="width: 20%;">Unit Cost (₱) <span class="text-danger">*</span></th>
                                    <th style="width: 15%;" class="text-end">Subtotal (₱)</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <!-- Dynamic Rows -->
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">Total Delivery Value:</td>
                                    <td class="text-end fw-bold text-success fs-6" id="grandTotal">₱ 0.00</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-success px-4 fw-semibold">
                            <i class="fa-solid fa-check-double me-1"></i> Confirm & Update Stock
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const materialsList = <?= json_encode($materials) ?>;

function createRow(selectedId = '', defaultQty = 1, defaultCost = 0) {
    const tr = document.createElement('tr');

    let selectOptions = '<option value="">-- Choose Material --</option>';
    materialsList.forEach(m => {
        const isSel = (m.id == selectedId) ? 'selected' : '';
        selectOptions += `<option value="${m.id}" data-cost="${m.unit_cost}" data-unit="${m.unit}" ${isSel}>${m.material_code} - ${m.material_name} (${m.unit})</option>`;
    });

    tr.innerHTML = `
        <td>
            <select name="material_id[]" class="form-select material-select" required>
                ${selectOptions}
            </select>
        </td>
        <td>
            <div class="input-group">
                <input type="number" step="0.01" min="0.01" name="quantity[]" class="form-control qty-input" value="${defaultQty}" required>
                <span class="input-group-text unit-label text-muted small">-</span>
            </div>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="unit_cost[]" class="form-control cost-input" value="${defaultCost}" required>
        </td>
        <td class="text-end fw-semibold subtotal-label">₱ 0.00</td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-danger btn-sm remove-row-btn" title="Remove row">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    `;

    document.getElementById('itemsBody').appendChild(tr);
    bindRowEvents(tr);
    calculateTotals();
}

function bindRowEvents(row) {
    const matSelect = row.querySelector('.material-select');
    const qtyInput = row.querySelector('.qty-input');
    const costInput = row.querySelector('.cost-input');
    const unitLabel = row.querySelector('.unit-label');
    const removeBtn = row.querySelector('.remove-row-btn');

    matSelect.addEventListener('change', function() {
        const selectedOpt = this.options[this.selectedIndex];
        if (selectedOpt && selectedOpt.value) {
            costInput.value = selectedOpt.getAttribute('data-cost') || 0;
            unitLabel.textContent = selectedOpt.getAttribute('data-unit') || '-';
        } else {
            unitLabel.textContent = '-';
        }
        calculateTotals();
    });

    // Trigger initial unit label if selected
    if (matSelect.selectedIndex > 0) {
        unitLabel.textContent = matSelect.options[matSelect.selectedIndex].getAttribute('data-unit') || '-';
    }

    qtyInput.addEventListener('input', calculateTotals);
    costInput.addEventListener('input', calculateTotals);

    removeBtn.addEventListener('click', function() {
        if (document.querySelectorAll('#itemsBody tr').length > 1) {
            row.remove();
            calculateTotals();
        } else {
            alert('At least one item row is required.');
        }
    });
}

function calculateTotals() {
    let grandTotal = 0;
    const rows = document.querySelectorAll('#itemsBody tr');

    rows.forEach(row => {
        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
        const cost = parseFloat(row.querySelector('.cost-input').value) || 0;
        const subtotal = qty * cost;
        grandTotal += subtotal;
        row.querySelector('.subtotal-label').textContent = '₱ ' + subtotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

    document.getElementById('grandTotal').textContent = '₱ ' + grandTotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addRowBtn').addEventListener('click', function() {
        createRow();
    });

    // Add initial row
    createRow();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
