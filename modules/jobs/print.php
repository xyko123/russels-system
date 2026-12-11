<?php
/**
 * Printable Workshop Floor Traveler Ticket
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$jobId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT j.*, o.order_number, c.name as customer_name, c.contact_number, c.company_name,
           u.fullname as staff_name, creator.fullname as creator_name
    FROM job_orders j
    JOIN orders o ON j.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON j.assigned_staff_id = u.id
    JOIN users creator ON j.created_by = creator.id
    WHERE j.id = ?
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    die("Job Order not found.");
}

$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
$stmtItems->execute([$job['order_id']]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobTraveler_<?= e($job['job_number']) ?>_RusselFabrication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 13px;
        }
        .traveler-sheet {
            max-width: 820px;
            margin: 25px auto;
            background: #ffffff;
            padding: 35px;
            border-radius: 6px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        .traveler-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .check-box {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1px solid #334155;
            margin-right: 6px;
            vertical-align: middle;
        }
        @media print {
            body {
                background: #ffffff;
                margin: 0;
            }
            .traveler-sheet {
                box-shadow: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print text-center my-3">
    <button onclick="window.print()" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
        <i class="fa-solid fa-print me-1"></i> Print Job Ticket
    </button>
    <button onclick="window.close()" class="btn btn-outline-secondary px-3 py-2 ms-2">
        Close Window
    </button>
</div>

<div class="traveler-sheet">
    <div class="traveler-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="fw-bold mb-0 text-primary"><?= APP_NAME ?></h4>
            <div class="small fw-semibold text-secondary">Shop Floor Fabrication & Installation Ticket</div>
            <div class="small text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?= SHOP_ADDRESS ?></div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-uppercase mb-0 font-monospace text-dark"><?= e($job['job_number']) ?></h4>
            <div class="small text-muted">Order: <strong><?= e($job['order_number']) ?></strong></div>
            <div class="badge bg-dark mt-1">Status: <?= e($job['status']) ?></div>
        </div>
    </div>

    <!-- Job Meta Table -->
    <div class="row g-3 mb-4">
        <div class="col-7">
            <div class="p-3 bg-light rounded border h-100">
                <div class="small text-uppercase fw-bold text-muted mb-1">Customer & Destination:</div>
                <h6 class="fw-bold mb-1"><?= e($job['customer_name']) ?></h6>
                <?php if (!empty($job['company_name'])): ?>
                    <div class="small text-secondary fw-semibold"><?= e($job['company_name']) ?></div>
                <?php endif; ?>
                <div class="small text-muted"><i class="fa-solid fa-phone me-1"></i> <?= e($job['contact_number']) ?></div>
                <div class="small text-dark mt-1">
                    <strong>Site:</strong> <?= nl2br(e($job['installation_address'])) ?>
                </div>
            </div>
        </div>

        <div class="col-5">
            <div class="p-3 bg-light rounded border h-100 small">
                <div class="text-uppercase fw-bold text-muted mb-1">Dispatch Schedule:</div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Lead Staff:</span>
                    <strong><?= e($job['staff_name']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Service Type:</span>
                    <strong><?= e($job['service_type']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Fabrication Start:</span>
                    <span><?= formatDate($job['fabrication_start_date']) ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Target Install/Delivery:</span>
                    <strong class="text-danger"><?= formatDate($job['installation_delivery_date']) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Products To Fabricate -->
    <h6 class="fw-bold text-uppercase small text-dark mb-2">Items to Fabricate, Assemble & Install:</h6>
    <table class="table table-bordered align-middle mb-4">
        <thead class="table-light small">
            <tr>
                <th style="width: 40px;" class="text-center">#</th>
                <th>Product Description & Dimensions</th>
                <th>Material & Finishing Specifications</th>
                <th class="text-center" style="width: 80px;">Qty</th>
                <th class="text-center" style="width: 100px;">Check</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $it): ?>
                <tr>
                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                    <td>
                        <strong class="text-dark"><?= e($it['item_description']) ?></strong>
                        <div>
                            <span class="badge bg-light text-dark border"><?= e($it['product_type']) ?></span>
                            <?php if ($it['width'] > 0 && $it['height'] > 0): ?>
                                <span class="ms-1 fw-bold"><?= $it['width'] ?>" &times; <?= $it['height'] ?>" (<?= e($it['dimension_unit']) ?>)</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><small><?= e($it['material_specs'] ?: '-') ?></small></td>
                    <td class="text-center fw-bold fs-6"><?= (int)$it['quantity'] ?></td>
                    <td class="text-center"><span class="check-box"></span> Done</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (!empty($job['instructions'])): ?>
        <div class="p-3 bg-light rounded border mb-4">
            <h6 class="fw-bold small text-uppercase mb-1">Special Workshop & Site Instructions:</h6>
            <div class="small text-dark"><?= nl2br(e($job['instructions'])) ?></div>
        </div>
    <?php endif; ?>

    <!-- Quality Control & Signatures -->
    <div class="row pt-4 mt-4" style="border-top: 1px dashed #cbd5e1;">
        <div class="col-4">
            <div class="check-box"></div> Dimensions Cut Accurate<br>
            <div class="check-box"></div> Glass Polished / Clean<br>
            <div class="check-box"></div> Hardware Tested
        </div>
        <div class="col-4 text-center">
            <div class="fw-bold border-bottom border-dark pb-1"><?= e($job['staff_name']) ?></div>
            <small class="text-muted">Lead Fabricator / Installer</small>
        </div>
        <div class="col-4 text-end">
            <div class="fw-bold border-bottom border-dark pb-1 text-center d-inline-block" style="min-width: 160px;">&nbsp;</div>
            <div class="small text-muted">Client Acceptance Signature</div>
        </div>
    </div>
</div>

</body>
</html>
