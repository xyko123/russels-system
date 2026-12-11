<?php
/**
 * Printable Formal Quotation
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$quoteId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT q.*, c.name as customer_name, c.company_name, c.contact_number, c.email as customer_email, c.address as customer_address, c.customer_type,
           u.fullname as creator_name
    FROM quotations q
    JOIN customers c ON q.customer_id = c.id
    JOIN users u ON q.created_by = u.id
    WHERE q.id = ?
");
$stmt->execute([$quoteId]);
$quotation = $stmt->fetch();

if (!$quotation) {
    die("Quotation not found.");
}

$stmtItems = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY id ASC");
$stmtItems->execute([$quoteId]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation_<?= e($quotation['quotation_number']) ?>_RusselFabrication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 13px;
        }
        .print-sheet {
            max-width: 820px;
            margin: 25px auto;
            background: #ffffff;
            padding: 40px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            border-radius: 6px;
        }
        .shop-header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .table-quote th {
            background-color: #f8fafc;
            font-size: 12px;
            text-transform: uppercase;
        }
        @media print {
            body {
                background: #ffffff;
                margin: 0;
            }
            .print-sheet {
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
        <i class="fa-solid fa-print me-1"></i> Print / Save as PDF
    </button>
    <button onclick="window.close()" class="btn btn-outline-secondary px-3 py-2 ms-2">
        Close Window
    </button>
</div>

<div class="print-sheet">
    <!-- Header -->
    <div class="shop-header d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-0 text-primary" style="letter-spacing: -0.5px;"><?= APP_NAME ?></h3>
            <div class="text-secondary small fw-semibold">Custom Glass, Aluminum, Wood & Metal Fabrication</div>
            <div class="text-muted small mt-1">
                <i class="fa-solid fa-location-dot me-1"></i> <?= SHOP_ADDRESS ?><br>
                <i class="fa-solid fa-phone me-1"></i> <?= SHOP_CONTACT ?> &bull; <?= SHOP_EMAIL ?>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-dark text-uppercase mb-1" style="letter-spacing: 1px;">PRICE QUOTATION</h4>
            <div class="font-monospace fw-bold fs-6 text-primary"><?= e($quotation['quotation_number']) ?></div>
            <div class="badge bg-light text-dark border mt-1">Status: <?= e($quotation['status']) ?></div>
        </div>
    </div>

    <!-- Client & Quotation Meta -->
    <div class="row g-3 mb-4">
        <div class="col-7">
            <div class="p-3 bg-light rounded border h-100">
                <div class="text-uppercase small fw-bold text-muted mb-1">Quotation Prepared For:</div>
                <h6 class="fw-bold mb-1 text-dark"><?= e($quotation['customer_name']) ?></h6>
                <?php if (!empty($quotation['company_name'])): ?>
                    <div class="text-secondary small fw-semibold"><?= e($quotation['company_name']) ?></div>
                <?php endif; ?>
                <div class="small text-muted mt-1">Contact: <?= e($quotation['contact_number']) ?></div>
                <div class="small text-muted">Site Address: <?= e($quotation['customer_address']) ?></div>
            </div>
        </div>
        <div class="col-5">
            <div class="p-3 bg-light rounded border h-100">
                <div class="text-uppercase small fw-bold text-muted mb-1">Quotation Summary:</div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Date Issued:</span>
                    <span class="fw-bold"><?= formatDate($quotation['date_issued']) ?></span>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Valid Until:</span>
                    <span class="fw-bold text-danger"><?= formatDate($quotation['valid_until']) ?></span>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Prepared By:</span>
                    <span><?= e($quotation['creator_name']) ?></span>
                </div>
                <div class="d-flex justify-content-between small">
                    <span class="text-muted">Client Type:</span>
                    <span><?= e($quotation['customer_type']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <table class="table table-bordered table-quote align-middle mb-4">
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">#</th>
                <th>Item Description & Dimensions</th>
                <th>Materials / Specifications</th>
                <th class="text-center" style="width: 60px;">Qty</th>
                <th class="text-end" style="width: 120px;">Unit Rate</th>
                <th class="text-end" style="width: 130px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $it): ?>
                <tr>
                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                    <td>
                        <div class="fw-bold"><?= e($it['item_description']) ?></div>
                        <?php if ($it['width'] > 0 && $it['height'] > 0): ?>
                            <small class="text-muted">
                                Size: <?= $it['width'] ?>" &times; <?= $it['height'] ?>" (<?= e($it['dimension_unit']) ?>)
                            </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <small class="text-secondary"><?= e($it['material_specs'] ?: '-') ?></small>
                    </td>
                    <td class="text-center fw-bold"><?= (int)$it['quantity'] ?></td>
                    <td class="text-end"><?= formatCurrency($it['unit_price']) ?></td>
                    <td class="text-end fw-bold"><?= formatCurrency($it['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-end fw-semibold">Subtotal:</td>
                <td class="text-end fw-semibold"><?= formatCurrency($quotation['subtotal']) ?></td>
            </tr>
            <?php if ($quotation['discount_amount'] > 0): ?>
                <tr>
                    <td colspan="5" class="text-end text-danger fw-semibold">Special Discount:</td>
                    <td class="text-end text-danger fw-semibold">- <?= formatCurrency($quotation['discount_amount']) ?></td>
                </tr>
            <?php endif; ?>
            <tr style="border-top: 2px solid #0f172a;">
                <td colspan="5" class="text-end fw-bold fs-6">TOTAL ESTIMATE AMOUNT:</td>
                <td class="text-end fw-bold fs-5 text-primary"><?= formatCurrency($quotation['total_amount']) ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- Terms & Conditions -->
    <div class="p-3 bg-light rounded border mb-4">
        <h6 class="fw-bold small text-dark mb-1 text-uppercase">Terms & Warranty Conditions:</h6>
        <p class="small text-secondary mb-0" style="white-space: pre-line;"><?= e($quotation['terms_conditions']) ?></p>
    </div>

    <!-- Signatures Conforme -->
    <div class="row pt-4 mt-4" style="border-top: 1px dashed #cbd5e1;">
        <div class="col-6">
            <small class="text-muted d-block mb-4">Prepared & Certified Correct by:</small>
            <div class="fw-bold text-dark border-bottom border-dark pb-1 d-inline-block" style="min-width: 200px;">
                <?= e($quotation['creator_name']) ?>
            </div>
            <div class="small text-muted">Russel's Glass, Wood & Metals</div>
        </div>

        <div class="col-6 text-end">
            <small class="text-muted d-block mb-4">Conforme / Accepted & Approved by:</small>
            <div class="fw-bold text-dark border-bottom border-dark pb-1 d-inline-block text-center" style="min-width: 220px;">
                <?= e($quotation['customer_name']) ?>
            </div>
            <div class="small text-muted">Customer Signature over Printed Name / Date</div>
        </div>
    </div>
</div>

</body>
</html>
