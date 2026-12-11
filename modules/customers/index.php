<?php
/**
 * Customers Directory
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Customers Directory";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$typeFilter = sanitize($_GET['type'] ?? '');

$sql = "
    SELECT c.*, 
           COUNT(DISTINCT o.id) as total_orders,
           COALESCE(SUM(o.total_amount), 0) as total_spent,
           COALESCE(SUM(o.balance), 0) as total_balance
    FROM customers c
    LEFT JOIN orders o ON c.id = o.customer_id AND o.order_status != 'Cancelled'
";

$params = [];
if (!empty($typeFilter)) {
    $sql .= " WHERE c.customer_type = ?";
    $params[] = $typeFilter;
}

$sql .= " GROUP BY c.id ORDER BY c.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-address-book text-primary me-2"></i> Customer Directory
        </h4>
        <small class="text-muted">Manage homeowners, contractors, and commercial clients in Digos City</small>
    </div>
    
    <div>
        <a href="<?= BASE_URL ?>/modules/customers/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-user-plus me-1"></i> Add New Customer
        </a>
    </div>
</div>

<!-- Type Filter Tabs -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Filter By Type:</span>
            <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-sm <?= empty($typeFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">
                All Clients
            </a>
            <a href="<?= BASE_URL ?>/modules/customers/index.php?type=Homeowner" class="btn btn-sm <?= $typeFilter === 'Homeowner' ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="fa-solid fa-house-chimney me-1"></i> Homeowners
            </a>
            <a href="<?= BASE_URL ?>/modules/customers/index.php?type=Contractor" class="btn btn-sm <?= $typeFilter === 'Contractor' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
                <i class="fa-solid fa-hard-hat me-1"></i> Contractors
            </a>
            <a href="<?= BASE_URL ?>/modules/customers/index.php?type=Business" class="btn btn-sm <?= $typeFilter === 'Business' ? 'btn-info text-dark' : 'btn-outline-info text-dark' ?>">
                <i class="fa-solid fa-building me-1"></i> Businesses
            </a>
        </div>
    </div>
</div>

<!-- Customers Table -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Customer Name</th>
                        <th>Type</th>
                        <th>Company / Entity</th>
                        <th>Contact Number</th>
                        <th>Digos City Address</th>
                        <th class="text-center">Orders</th>
                        <th class="text-end">Total Spent</th>
                        <th class="text-end">Balance</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $cust): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $cust['id'] ?>" class="fw-bold text-decoration-none">
                                    <?= e($cust['name']) ?>
                                </a>
                                <?php if (!empty($cust['email'])): ?>
                                    <div class="text-muted small"><?= e($cust['email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $badgeClass = match($cust['customer_type']) {
                                    'Homeowner'  => 'bg-primary',
                                    'Contractor' => 'bg-warning text-dark',
                                    'Business'   => 'bg-info text-dark',
                                    default      => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= e($cust['customer_type']) ?></span>
                            </td>
                            <td><?= e($cust['company_name'] ?: '-') ?></td>
                            <td>
                                <span class="font-monospace small"><?= e($cust['contact_number']) ?></span>
                            </td>
                            <td>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 220px;" title="<?= e($cust['address']) ?>">
                                    <?= e($cust['address']) ?>
                                </small>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border"><?= (int)$cust['total_orders'] ?></span>
                            </td>
                            <td class="text-end fw-semibold">
                                <?= formatCurrency($cust['total_spent']) ?>
                            </td>
                            <td class="text-end">
                                <?php if ($cust['total_balance'] > 0): ?>
                                    <span class="text-danger fw-bold"><?= formatCurrency($cust['total_balance']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $cust['id'] ?>" class="btn btn-outline-secondary" title="View Profile & Orders">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/customers/edit.php?id=<?= $cust['id'] ?>" class="btn btn-outline-primary" title="Edit Customer">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
