<?php
/**
 * Suppliers Directory
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Suppliers Directory";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$stmt = $pdo->query("
    SELECT s.*, 
           COUNT(DISTINCT m.id) as materials_count,
           COUNT(DISTINCT st.id) as deliveries_count
    FROM suppliers s
    LEFT JOIN materials m ON s.id = m.supplier_id
    LEFT JOIN stock_ins st ON s.id = st.supplier_id
    GROUP BY s.id
    ORDER BY s.supplier_name ASC
");
$suppliers = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-truck-field text-primary me-2"></i> Material Suppliers
        </h4>
        <small class="text-muted">Manage glass distributors, lumber yards, metal depots, and hardware vendors</small>
    </div>
    
    <div>
        <a href="<?= BASE_URL ?>/modules/suppliers/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add New Supplier
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Contact Number & Email</th>
                        <th>Office / Warehouse Address</th>
                        <th>Categories Supplied</th>
                        <th class="text-center">Catalog Items</th>
                        <th>Status</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $sup): ?>
                        <tr>
                            <td>
                                <strong class="text-dark"><?= e($sup['supplier_name']) ?></strong>
                            </td>
                            <td><?= e($sup['contact_person'] ?: '-') ?></td>
                            <td>
                                <div class="font-monospace small"><?= e($sup['contact_number']) ?></div>
                                <?php if (!empty($sup['email'])): ?>
                                    <small class="text-muted"><?= e($sup['email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;" title="<?= e($sup['address']) ?>">
                                    <?= e($sup['address']) ?>
                                </small>
                            </td>
                            <td>
                                <?php foreach (explode(',', $sup['categories_supplied']) as $cat): ?>
                                    <span class="badge bg-light text-dark border me-1"><?= e(trim($cat)) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary"><?= (int)$sup['materials_count'] ?></span>
                            </td>
                            <td><?= renderStatusBadge($sup['status']) ?></td>
                            <td class="text-center no-print">
                                <a href="<?= BASE_URL ?>/modules/suppliers/edit.php?id=<?= $sup['id'] ?>" class="btn btn-outline-primary btn-sm" title="Edit Supplier">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
