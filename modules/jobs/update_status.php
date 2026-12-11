<?php
/**
 * Job Status Progression & Automatic Stock Deduction
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

validateCsrfOrDie();

$pdo = getDBConnection();
$jobId = (int)($_POST['job_id'] ?? 0);
$newStatus = sanitize($_POST['status'] ?? '');
$remarks = sanitize($_POST['status_remarks'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM job_orders WHERE id = ?");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    setFlash('danger', 'Job order not found.');
    header("Location: " . BASE_URL . "/modules/jobs/index.php");
    exit;
}

$validStatuses = [
    'Pending', 'Materials Ready', 'In Fabrication', 'Finishing',
    'Ready for Install/Delivery', 'Completed', 'Cancelled'
];

if (!in_array($newStatus, $validStatuses, true)) {
    setFlash('danger', 'Invalid status selected.');
    header("Location: " . BASE_URL . "/modules/jobs/view.php?id=" . $jobId);
    exit;
}

$pdo->beginTransaction();
try {
    // If transitioning to Completed, automatically deduct materials from inventory
    if ($newStatus === 'Completed') {
        // Fetch all un-deducted materials recorded for this job
        $stmtMat = $pdo->prepare("
            SELECT jmu.*, m.material_code, m.material_name, m.quantity_on_hand, m.unit
            FROM job_materials_used jmu
            JOIN materials m ON jmu.material_id = m.id
            WHERE jmu.job_order_id = ? AND jmu.is_deducted = 0
            FOR UPDATE
        ");
        $stmtMat->execute([$jobId]);
        $materialsToDeduct = $stmtMat->fetchAll();

        $stmtDeduct = $pdo->prepare("
            UPDATE materials 
            SET quantity_on_hand = GREATEST(0, quantity_on_hand - ?), updated_at = NOW() 
            WHERE id = ?
        ");

        $stmtGetStock = $pdo->prepare("SELECT quantity_on_hand FROM materials WHERE id = ?");

        $stmtLogMovement = $pdo->prepare("
            INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after, reference_type, reference_id, remarks, created_by, created_at)
            VALUES (?, 'Stock Out', ?, ?, 'Job Order Consumption', ?, ?, ?, NOW())
        ");

        $stmtMarkDeducted = $pdo->prepare("UPDATE job_materials_used SET is_deducted = 1 WHERE id = ?");

        $deductedCount = 0;
        foreach ($materialsToDeduct as $mat) {
            $qtyUsed = (float)$mat['quantity_used'];
            $matId = (int)$mat['material_id'];

            // 1. Deduct from active materials stock
            $stmtDeduct->execute([$qtyUsed, $matId]);

            // 2. Fetch new balance after deduction
            $stmtGetStock->execute([$matId]);
            $newBalance = (float)$stmtGetStock->fetchColumn();

            // 3. Insert audit log in stock_movements
            $movementRemark = "Consumed in Job {$job['job_number']}" . (!empty($remarks) ? ": {$remarks}" : "");
            $stmtLogMovement->execute([$matId, $qtyUsed, $newBalance, $jobId, $movementRemark, $_SESSION['user_id']]);

            // 4. Mark item as deducted
            $stmtMarkDeducted->execute([$mat['id']]);
            $deductedCount++;
        }

        // Update Job Order Header
        $stmtJobUpdate = $pdo->prepare("
            UPDATE job_orders 
            SET status = 'Completed', completion_date = NOW(), updated_at = NOW() 
            WHERE id = ?
        ");
        $stmtJobUpdate->execute([$jobId]);

        // Check if all job orders for this order are completed
        $stmtCheckAll = $pdo->prepare("
            SELECT COUNT(*) FROM job_orders 
            WHERE order_id = ? AND status != 'Completed' AND status != 'Cancelled'
        ");
        $stmtCheckAll->execute([$job['order_id']]);
        $remainingOpenJobs = (int)$stmtCheckAll->fetchColumn();

        if ($remainingOpenJobs === 0) {
            $stmtOrdUp = $pdo->prepare("UPDATE orders SET order_status = 'Completed', updated_at = NOW() WHERE id = ?");
            $stmtOrdUp->execute([$job['order_id']]);
        }

        $flashMessage = "Job {$job['job_number']} marked as COMPLETED! {$deductedCount} materials automatically deducted from warehouse inventory.";
    } else {
        // Normal status progression
        $stmtJobUpdate = $pdo->prepare("
            UPDATE job_orders 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmtJobUpdate->execute([$newStatus, $jobId]);

        // Synchronize order status if appropriate
        if ($newStatus === 'Ready for Install/Delivery') {
            $stmtOrdUp = $pdo->prepare("UPDATE orders SET order_status = 'Ready', updated_at = NOW() WHERE id = ?");
            $stmtOrdUp->execute([$job['order_id']]);
        } elseif ($newStatus === 'In Fabrication' || $newStatus === 'Finishing') {
            $stmtOrdUp = $pdo->prepare("UPDATE orders SET order_status = 'In Progress', updated_at = NOW() WHERE id = ?");
            $stmtOrdUp->execute([$job['order_id']]);
        }

        $flashMessage = "Job {$job['job_number']} status changed to '{$newStatus}'!";
    }

    $pdo->commit();
    logActivity($_SESSION['user_id'], 'UPDATE_JOB_STATUS', "Changed job {$job['job_number']} status to {$newStatus}. Remarks: {$remarks}");

    setFlash('success', $flashMessage);
    header("Location: " . BASE_URL . "/modules/jobs/view.php?id=" . $jobId);
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('danger', "Failed to update job status: " . $e->getMessage());
    header("Location: " . BASE_URL . "/modules/jobs/view.php?id=" . $jobId);
    exit;
}
