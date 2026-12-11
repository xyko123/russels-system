<?php
/**
 * Materials Availability & Stock Sufficiency Check
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Materials Check";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES, ROLE_FABRICATOR]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.contact_number
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('danger', 'Order not found.');
    header("Location: " . BASE_URL . "/modules/orders/index.php");
    exit;
}

// Fetch all materials catalog
$allMaterials = $pdo->query("
    SELECT m.*, c.category_name 
    FROM materials m 
    JOIN material_categories c ON m.category_id = c.id 
    ORDER BY c.id ASC, m.material_name ASC
")->fetchAll();

// Handle adding estimated required material to this order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_required_material'])) {
    validateCsrfOrDie();

    $matId = (int)($_POST['material_id'] ?? 0);
    $estQty = (float)($_POST['estimated_qty'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');
    $autoDeduct = !empty($_POST['auto_deduct']);

    if ($matId > 0 && $estQty > 0) {
        $pdo->beginTransaction();
        try {
            if ($autoDeduct) {
                $stmtLock = $pdo->prepare("SELECT material_name, unit, quantity_on_hand FROM materials WHERE id = ? FOR UPDATE");
                $stmtLock->execute([$matId]);
                $matRow = $stmtLock->fetch();

                if (!$matRow) {
                    throw new Exception("Selected material not found.");
                }
                $available = (float)$matRow['quantity_on_hand'];
                if ($estQty > $available) {
                    throw new Exception("Insufficient stock for {$matRow['material_name']}. Available: " . number_format($available, 2) . " {$matRow['unit']}.");
                }

                $newBalance = $available - $estQty;
                $stmtDeduct = $pdo->prepare("UPDATE materials SET quantity_on_hand = ?, updated_at = NOW() WHERE id = ?");
                $stmtDeduct->execute([$newBalance, $matId]);

                $movementRemark = "Allocated to Order {$order['order_number']}" . (!empty($notes) ? ": {$notes}" : "");
                $stmtLog = $pdo->prepare("
                    INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after, reference_type, reference_id, remarks, created_by, created_at)
                    VALUES (?, 'Stock Out', ?, ?, 'Job Order Consumption', ?, ?, ?, NOW())
                ");
                $stmtLog->execute([$matId, $estQty, $newBalance, $orderId, $movementRemark, $_SESSION['user_id']]);
            }

            $stmtAdd = $pdo->prepare("
                INSERT INTO order_required_materials (order_id, material_id, estimated_qty, notes)
                VALUES (?, ?, ?, ?)
            ");
            $stmtAdd->execute([$orderId, $matId, $estQty, $notes]);

            $pdo->commit();
            $msg = $autoDeduct
                ? "Material added to Order {$order['order_number']} and automatically deducted from inventory stock!"
                : "Material requirement added to Order {$order['order_number']}!";
            setFlash('success', $msg);
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('danger', $e->getMessage());
        }
        header("Location: " . BASE_URL . "/modules/orders/materials_check.php?id=" . $orderId);
        exit;
    }
}

// Handle deleting required material entry
if (isset($_GET['delete_req_id'])) {
    $deleteReqId = (int)$_GET['delete_req_id'];
    $stmtDel = $pdo->prepare("DELETE FROM order_required_materials WHERE id = ? AND order_id = ?");
    $stmtDel->execute([$deleteReqId, $orderId]);

    setFlash('info', "Material requirement removed.");
    header("Location: " . BASE_URL . "/modules/orders/materials_check.php?id=" . $orderId);
    exit;
}

// Fetch required materials compared against real-time current stock
$stmtReq = $pdo->prepare("
    SELECT orm.*, m.material_code, m.material_name, m.unit, m.quantity_on_hand, m.reorder_level, c.category_name
    FROM order_required_materials orm
    JOIN materials m ON orm.material_id = m.id
    JOIN material_categories c ON m.category_id = c.id
    WHERE orm.order_id = ?
    ORDER BY c.id ASC, m.material_name ASC
");
$stmtReq->execute([$orderId]);
$requiredMaterials = $stmtReq->fetchAll();

// Check if any material is insufficient
$hasShortage = false;
$shortageCount = 0;
foreach ($requiredMaterials as $rm) {
    if ((float)$rm['quantity_on_hand'] < (float)$rm['estimated_qty']) {
        $hasShortage = true;
        $shortageCount++;
    }
}

// Fetch order items summary
$stmtItems = $pdo->prepare("SELECT product_type, item_description, quantity, material_specs FROM order_items WHERE order_id = ?");
$stmtItems->execute([$orderId]);
$orderItems = $stmtItems->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/orders/index.php">Orders</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $order['id'] ?>"><?= e($order['order_number']) ?></a></li>
                <li class="breadcrumb-item active">Materials Check</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-boxes-stacked text-primary me-2"></i> Materials Sufficiency & Stock Check
        </h4>
        <small class="text-muted">Compare required materials for <strong>Order <?= e($order['order_number']) ?></strong> against warehouse stock</small>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/inventory/stock_in.php" class="btn btn-success btn-sm shadow-sm">
            <i class="fa-solid fa-truck-ramp-box me-1"></i> Receive Stock-In
        </a>
        <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Order
        </a>
    </div>
</div>

<!-- Stock Alert Banner -->
<?php if ($hasShortage): ?>
    <div class="alert alert-danger shadow-sm d-flex align-items-center mb-4" role="alert">
        <i class="fa-solid fa-triangle-exclamation fa-2x me-3"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">Warning: Insufficient Raw Materials Detected!</h5>
            <p class="mb-0 small">
                There are <strong><?= $shortageCount ?></strong> required material(s) with stock levels below the quantity needed to complete this order. 
                Please initiate a supplier stock-in before fabrication commences to prevent shop floor delays.
            </p>
        </div>
    </div>
<?php elseif (!empty($requiredMaterials)): ?>
    <div class="alert alert-success shadow-sm d-flex align-items-center mb-4" role="alert">
        <i class="fa-solid fa-circle-check fa-2x me-3"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">All Materials Ready & Sufficient!</h5>
            <p class="mb-0 small">All required glass, metal, lumber, and hardware items have adequate quantities on hand in the workshop.</p>
        </div>
    </div>
<?php endif; ?>

<!-- Order Summary Brief -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-light fw-bold text-dark">
        <i class="fa-solid fa-clipboard-list text-primary me-2"></i> Ordered Products & Specifications
    </div>
    <div class="card-body">
        <div class="row g-2">
            <?php foreach ($orderItems as $it): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="p-2 border rounded bg-light small">
                        <strong><?= e($it['item_description']) ?></strong> &bull; Qty: <?= (int)$it['quantity'] ?>
                        <div class="text-secondary"><?= e($it['material_specs']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Real-time Materials Availability Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="fa-solid fa-calculator text-primary me-2"></i> Required Bill of Materials (BOM) vs Current Inventory
        </span>
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#addMaterialCollapse">
            <i class="fa-solid fa-plus me-1"></i> Add Material Requirement
        </button>
    </div>

    <!-- Collapse form to add requirement -->
    <div class="collapse border-bottom bg-light p-3" id="addMaterialCollapse">
        <form action="<?= BASE_URL ?>/modules/orders/materials_check.php?id=<?= $order['id'] ?>" method="POST" class="row g-2 align-items-end">
            <?= csrfField() ?>
            <input type="hidden" name="add_required_material" value="1">

            <div class="col-md-5">
                <label class="form-label small fw-semibold text-muted">Select Material</label>
                <select name="material_id" class="form-select form-select-sm" required>
                    <option value="">-- Choose Raw Material --</option>
                    <?php foreach ($allMaterials as $m): ?>
                        <option value="<?= $m['id'] ?>">
                            <?= e($m['category_name']) ?>: <?= e($m['material_code']) ?> - <?= e($m['material_name']) ?> (<?= e($m['unit']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Estimated Qty Needed</label>
                <input type="number" step="0.01" min="0.01" name="estimated_qty" class="form-control form-control-sm" required placeholder="0.00">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Notes / Allocation</label>
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. 2 sheets for frame, 1 set rollers">
            </div>

            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Add</button>
            </div>

            <div class="col-12 mt-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="auto_deduct" id="auto_deduct" value="1" checked>
                    <label class="form-check-label small fw-semibold text-muted" for="auto_deduct">
                        Automatically minus from Materials Inventory (Quantity On Hand)
                    </label>
                </div>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <?php if (empty($requiredMaterials)): ?>
            <div class="p-4 text-center text-muted">
                <i class="fa-solid fa-boxes-stacked fa-2x text-secondary opacity-50 mb-2"></i>
                <p class="mb-2">No material requirements logged for this order yet.</p>
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addMaterialCollapse">
                    + Add Estimated Materials Needed
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Material Code & Description</th>
                            <th>Category</th>
                            <th class="text-end" style="width: 140px;">Estimated Needed</th>
                            <th class="text-end" style="width: 140px;">Current Stock</th>
                            <th class="text-center" style="width: 180px;">Sufficiency Status</th>
                            <th>Allocation Notes</th>
                            <th class="text-center" style="width: 60px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requiredMaterials as $rm): ?>
                            <?php
                            $needed = (float)$rm['estimated_qty'];
                            $available = (float)$rm['quantity_on_hand'];
                            $isSufficient = $available >= $needed;
                            $diff = $available - $needed;
                            ?>
                            <tr class="<?= !$isSufficient ? 'table-danger bg-opacity-25' : '' ?>">
                                <td>
                                    <div class="fw-bold text-dark"><?= e($rm['material_name']) ?></div>
                                    <span class="font-monospace small text-muted"><?= e($rm['material_code']) ?></span>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($rm['category_name']) ?></span></td>
                                <td class="text-end fw-bold">
                                    <?= number_format($needed, 2) ?> <?= e($rm['unit']) ?>
                                </td>
                                <td class="text-end fw-bold <?= $isSufficient ? 'text-success' : 'text-danger' ?>">
                                    <?= number_format($available, 2) ?> <?= e($rm['unit']) ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($isSufficient): ?>
                                        <span class="badge bg-success px-2 py-1">
                                            <i class="fa-solid fa-check me-1"></i> Sufficient Stock
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger px-2 py-1">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Shortage: <?= abs(number_format($diff, 2)) ?> <?= e($rm['unit']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><small class="text-muted"><?= e($rm['notes'] ?: '-') ?></small></td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/modules/orders/materials_check.php?id=<?= $order['id'] ?>&delete_req_id=<?= $rm['id'] ?>" class="btn btn-outline-danger btn-sm py-0" title="Remove" onclick="return confirmAction('Remove this requirement?');">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
