<?php
/**
 * System Activity & Audit Trail Logs
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Activity Logs";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles(ROLE_OWNER);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();

$actionFilter = sanitize($_GET['action'] ?? '');

$sql = "
    SELECT a.*, u.fullname, u.username, r.role_name
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN roles r ON u.role_id = r.id
";

$params = [];
if (!empty($actionFilter)) {
    $sql .= " WHERE a.action = ?";
    $params[] = $actionFilter;
}

$sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT 500";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Fetch distinct actions for filter
$actionsList = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/modules/users/index.php">Users</a></li>
                <li class="breadcrumb-item active">Activity Logs</li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Security & Transaction Audit Trail
        </h4>
        <small class="text-muted">Immutable log of user logins, orders, job dispatches, and inventory movements</small>
    </div>
    
    <div>
        <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-users me-1"></i> User Accounts
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-bold text-muted me-2"><i class="fa-solid fa-filter me-1"></i> Filter Action:</span>
            <a href="<?= BASE_URL ?>/modules/users/activity_logs.php" class="btn btn-sm <?= empty($actionFilter) ? 'btn-dark' : 'btn-outline-secondary' ?>">All Activities</a>
            <?php foreach ($actionsList as $act): ?>
                <a href="<?= BASE_URL ?>/modules/users/activity_logs.php?action=<?= urlencode($act) ?>" class="btn btn-sm <?= $actionFilter === $act ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <?= e($act) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle">
                <thead>
                    <tr>
                        <th style="width: 170px;">Timestamp</th>
                        <th>User Account</th>
                        <th>Role</th>
                        <th>Action Code</th>
                        <th>Activity Details & Remarks</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td>
                                <span class="small fw-semibold"><?= formatDateTime($l['created_at']) ?></span>
                            </td>
                            <td>
                                <?php if (!empty($l['fullname'])): ?>
                                    <strong><?= e($l['fullname']) ?></strong>
                                    <div><small class="text-muted font-monospace">@<?= e($l['username']) ?></small></div>
                                <?php else: ?>
                                    <span class="text-muted font-italic">System Automated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?= e($l['role_name'] ?: '-') ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace"><?= e($l['action']) ?></span>
                            </td>
                            <td>
                                <span class="small text-dark"><?= e($l['details']) ?></span>
                            </td>
                            <td>
                                <span class="font-monospace small text-muted"><?= e($l['ip_address'] ?: '127.0.0.1') ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
