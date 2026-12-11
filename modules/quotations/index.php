<?php
/**
 * Quotations Management
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Quotations";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$statusFilter = sanitize($_GET['status'] ?? '');

$sql = "
    SELECT q.*, c.name as customer_name, c.customer_type, c.contact_number, u.fullname as creator_name,
           (SELECT COUNT(*) FROM quotation_items WHERE quotation_id = q.id) as total_items,
           (SELECT id FROM orders WHERE quotation_id = q.id LIMIT 1) as converted_order_id
    FROM quotations q
    JOIN customers c ON q.customer_id = c.id
    JOIN users u ON q.created_by = u.id
";

$params = [];
if (!empty($statusFilter)) {
    $sql .= " WHERE q.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY q.date_issued DESC, q.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$quotations = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i> Price Quotations
        </h4>
        <small class="text-muted">Measurement recording, automated pricing, and quotation tracking</small>
    </div>
    
    <div>
        <a href="<?= BASE_URL ?>/modules/quotations/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Measurement Quotation
        </a>
    </div>
</div>

<!-- Status Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Status:</span>
            <a href="<?= BASE_URL ?>/modules/quotations/index.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">All Quotes</a>
            <a href="<?= BASE_URL ?>/modules/quotations/index.php?status=Draft" class="btn btn-sm <?= $statusFilter === 'Draft' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Draft</a>
            <a href="<?= BASE_URL ?>/modules/quotations/index.php?status=Sent" class="btn btn-sm <?= $statusFilter === 'Sent' ? 'btn-primary' : 'btn-outline-primary' ?>">Sent</a>
            <a href="<?= BASE_URL ?>/modules/quotations/index.php?status=Approved" class="btn btn-sm <?= $statusFilter === 'Approved' ? 'btn-success' : 'btn-outline-success' ?>">Approved</a>
            <a href="<?= BASE_URL ?>/modules/quotations/index.php?status=Rejected" class="btn btn-sm <?= $statusFilter === 'Rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejected</a>
            <a href="<?= BASE_URL ?>/modules/quotations/index.php?status=Expired" class="btn btn-sm <?= $statusFilter === 'Expired' ? 'btn-dark' : 'btn-outline-dark' ?>">Expired</a>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Quote #</th>
                        <th>Customer</th>
                        <th>Date Issued</th>
                        <th>Valid Until</th>
                        <th class="text-center">Items</th>
                        <th class="text-end">Total Amount</th>
                        <th>Status</th>
                        <th>Prepared By</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quotations as $q): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $q['id'] ?>" class="fw-bold text-decoration-none">
                                    <?= e($q['quotation_number']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($q['customer_name']) ?></div>
                                <small class="text-muted"><?= e($q['customer_type']) ?> &bull; <?= e($q['contact_number']) ?></small>
                            </td>
                            <td><?= formatDate($q['date_issued']) ?></td>
                            <td>
                                <?php
                                $isExpired = strtotime($q['valid_until']) < time() && $q['status'] !== 'Approved';
                                ?>
                                <span class="<?= $isExpired ? 'text-danger fw-bold' : '' ?>">
                                    <?= formatDate($q['valid_until']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border"><?= (int)$q['total_items'] ?></span>
                            </td>
                            <td class="text-end fw-bold fs-6 text-primary">
                                <?= formatCurrency($q['total_amount']) ?>
                            </td>
                            <td><?= renderStatusBadge($q['status']) ?></td>
                            <td><small class="text-muted"><?= e($q['creator_name']) ?></small></td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/modules/quotations/view.php?id=<?= $q['id'] ?>" class="btn btn-outline-secondary" title="View Quote">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/quotations/print.php?id=<?= $q['id'] ?>" target="_blank" class="btn btn-outline-dark" title="Print Formal Quotation">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                    <?php if ($q['status'] === 'Approved' && empty($q['converted_order_id'])): ?>
                                        <a href="<?= BASE_URL ?>/modules/quotations/convert.php?id=<?= $q['id'] ?>" class="btn btn-success" title="Convert to Confirmed Order" onclick="return confirmAction('Convert this approved quotation into a confirmed customer order?');">
                                            <i class="fa-solid fa-cart-plus me-1"></i> Order
                                        </a>
                                    <?php elseif (!empty($q['converted_order_id'])): ?>
                                        <a href="<?= BASE_URL ?>/modules/orders/view.php?id=<?= $q['converted_order_id'] ?>" class="btn btn-outline-success" title="View Converted Order">
                                            <i class="fa-solid fa-check-double"></i>
                                        </a>
                                    <?php endif; ?>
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
