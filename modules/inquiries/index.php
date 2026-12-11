<?php
/**
 * Customer Inquiries Log
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Customer Inquiries";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$statusFilter = sanitize($_GET['status'] ?? '');

$sql = "
    SELECT i.*, c.name as customer_name, c.customer_type, c.contact_number, c.address, u.fullname as staff_name
    FROM inquiries i
    JOIN customers c ON i.customer_id = c.id
    JOIN users u ON i.handled_by = u.id
";

$params = [];
if (!empty($statusFilter)) {
    $sql .= " WHERE i.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY i.inquiry_date DESC, i.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-comments text-primary me-2"></i> Customer Inquiries Log
        </h4>
        <small class="text-muted">Track initial design specifications, measurements, and customer inquiries</small>
    </div>
    
    <div>
        <a href="<?= BASE_URL ?>/modules/inquiries/create.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Log New Inquiry
        </a>
    </div>
</div>

<!-- Status Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Filter By Status:</span>
            <a href="<?= BASE_URL ?>/modules/inquiries/index.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">All Inquiries</a>
            <a href="<?= BASE_URL ?>/modules/inquiries/index.php?status=New" class="btn btn-sm <?= $statusFilter === 'New' ? 'btn-info text-dark' : 'btn-outline-info text-dark' ?>">New</a>
            <a href="<?= BASE_URL ?>/modules/inquiries/index.php?status=Quoted" class="btn btn-sm <?= $statusFilter === 'Quoted' ? 'btn-primary' : 'btn-outline-primary' ?>">Quoted</a>
            <a href="<?= BASE_URL ?>/modules/inquiries/index.php?status=Closed" class="btn btn-sm <?= $statusFilter === 'Closed' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Closed</a>
            <a href="<?= BASE_URL ?>/modules/inquiries/index.php?status=Declined" class="btn btn-sm <?= $statusFilter === 'Declined' ? 'btn-danger' : 'btn-outline-danger' ?>">Declined</a>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th>Inquiry #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Product / Fabrication Request</th>
                        <th>Design & Measurement Notes</th>
                        <th>Handled By</th>
                        <th>Status</th>
                        <th class="text-center no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $inq): ?>
                        <tr>
                            <td><strong class="text-primary"><?= e($inq['inquiry_number']) ?></strong></td>
                            <td>
                                <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $inq['customer_id'] ?>" class="fw-semibold text-decoration-none">
                                    <?= e($inq['customer_name']) ?>
                                </a>
                                <div class="text-muted small"><?= e($inq['contact_number']) ?></div>
                            </td>
                            <td><?= formatDate($inq['inquiry_date']) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($inq['product_type']) ?></span>
                            </td>
                            <td>
                                <span class="d-inline-block text-truncate" style="max-width: 250px;" title="<?= e($inq['design_notes']) ?>">
                                    <?= e($inq['design_notes']) ?>
                                </span>
                            </td>
                            <td><?= e($inq['staff_name']) ?></td>
                            <td><?= renderStatusBadge($inq['status']) ?></td>
                            <td class="text-center no-print">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/modules/quotations/create.php?inquiry_id=<?= $inq['id'] ?>" class="btn btn-outline-success" title="Generate Quotation">
                                        <i class="fa-solid fa-file-invoice-dollar"></i> Quote
                                    </a>
                                    <a href="<?= BASE_URL ?>/modules/inquiries/edit.php?id=<?= $inq['id'] ?>" class="btn btn-outline-primary" title="Edit Inquiry">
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
