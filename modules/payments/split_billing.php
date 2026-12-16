<?php
/**
 * Philippine Payment & Split-Billing POS (PayMongo QR Ph + Walk-In OR#)
 * Russel's Glass, Wood and Metals
 */

$pageTitle = "Split-Billing & PayMongo POS";
require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_CASHIER]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$selectedOrderId = (int)($_GET['order_id'] ?? 0);
$demoConfirmedMsg = '';

// Handle Sandbox Demo Checkout confirmation when user opens generated demo link
$demoRef = trim((string)($_GET['demo_ref'] ?? ''));
if (isset($_GET['paymongo']) && $_GET['paymongo'] === 'success' && str_starts_with($demoRef, 'cs_demo_')) {
    try {
        $pdo->beginTransaction();
        $stmtDemo = $pdo->prepare("SELECT * FROM payments WHERE paymongo_checkout_id = ? AND status = 'pending' FOR UPDATE");
        $stmtDemo->execute([$demoRef]);
        $demoPay = $stmtDemo->fetch();
        if ($demoPay) {
            $demoOrderId = (int)$demoPay['order_id'];
            $pdo->prepare("UPDATE payments SET status = 'paid', paid_at = NOW(), remarks = CONCAT(COALESCE(remarks, ''), ' [Sandbox Paid]') WHERE id = ?")
                ->execute([(int)$demoPay['id']]);
            $stmtPaidSum = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = ? AND status = 'paid'");
            $stmtPaidSum->execute([$demoOrderId]);
            $newPaid = round((float)$stmtPaidSum->fetchColumn(), 2);
            $stmtOrdTot = $pdo->prepare("SELECT total_amount FROM orders WHERE id = ?");
            $stmtOrdTot->execute([$demoOrderId]);
            $ordTotal = (float)$stmtOrdTot->fetchColumn();
            $newBal = max(0.0, round($ordTotal - $newPaid, 2));
            $newStatus = ($newBal <= 0.0) ? 'Paid' : 'Partial';
            $pdo->prepare("UPDATE orders SET amount_paid = ?, balance = ?, payment_status = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$newPaid, $newBal, $newStatus, $demoOrderId]);
            $pdo->commit();
            $demoConfirmedMsg = "Sandbox payment {$demoPay['payment_number']} (₱" . number_format((float)$demoPay['amount'], 2) . ") confirmed and applied to order balance!";
            $selectedOrderId = $demoOrderId;
        } else {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

// Load orders with remaining balance (or selected order)
$openOrders = $pdo->query("
    SELECT o.id, o.order_number, o.total_amount, o.amount_paid, o.balance, o.payment_status,
           c.name AS customer_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.balance > 0 OR o.id = {$selectedOrderId}
    ORDER BY o.id DESC
    LIMIT 100
")->fetchAll();

if ($selectedOrderId <= 0 && !empty($openOrders)) {
    $selectedOrderId = (int)$openOrders[0]['id'];
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-qrcode text-primary me-2"></i> Philippine Split-Billing & PayMongo POS
        </h4>
        <small class="text-muted">Accept 50% QR Ph / GCash / Maya / Card online down payments + walk-in Cash / OR# balances</small>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#paymongoModal">
            <i class="fa-solid fa-link me-1"></i> Generate Online Payment / QR Ph Link
        </button>
        <a href="<?= BASE_URL ?>/modules/payments/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Collections
        </a>
    </div>
</div>

<?php if ($demoConfirmedMsg !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fa-solid fa-circle-check me-1"></i> <?= e($demoConfirmedMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php elseif (isset($_GET['paymongo']) && $_GET['paymongo'] === 'success'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fa-solid fa-circle-check me-1"></i> Customer completed PayMongo Checkout! Balance updates automatically once the webhook arrives.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php elseif (isset($_GET['paymongo']) && $_GET['paymongo'] === 'cancelled'): ?>
    <div class="alert alert-warning alert-dismissible fade show">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> PayMongo Checkout was cancelled by the customer.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left: Order Selector & Walk-In Payment Form -->
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-bold">
                <i class="fa-solid fa-file-invoice-dollar text-primary me-1"></i> Select Order
            </div>
            <div class="card-body">
                <select id="orderSelector" class="form-select">
                    <?php foreach ($openOrders as $ord): ?>
                        <option value="<?= (int)$ord['id'] ?>" <?= (int)$ord['id'] === $selectedOrderId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ord['order_number']) ?> — <?= htmlspecialchars($ord['customer_name']) ?> (Bal: ₱<?= number_format((float)$ord['balance'], 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="orderStatsBox" class="row g-2 text-center mt-3">
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="small text-muted">Total</div>
                            <div id="statTotal" class="fw-bold">₱ 0.00</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-success bg-opacity-10 rounded">
                            <div class="small text-muted">Paid</div>
                            <div id="statPaid" class="fw-bold text-success">₱ 0.00</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-danger bg-opacity-10 rounded">
                            <div class="small text-muted">Remaining</div>
                            <div id="statRemaining" class="fw-bold text-danger">₱ 0.00</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Walk-In Payment & OR# Form -->
        <div class="card shadow-sm">
            <div class="card-header fw-bold">
                <i class="fa-solid fa-cash-register text-success me-1"></i> Record Walk-In Payment &amp; OR#
            </div>
            <div class="card-body">
                <form id="manualPaymentForm">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Payment Type</label>
                            <select name="payment_type" class="form-select form-select-sm">
                                <option value="down_payment">Down Payment</option>
                                <option value="balance_payment" selected>Balance Clearance</option>
                                <option value="partial_payment">Partial Payment</option>
                                <option value="full_payment">Full Payment</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Method</label>
                            <select name="method" id="manualMethod" class="form-select form-select-sm">
                                <option value="cash">Cash</option>
                                <option value="gcash">GCash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="check">Check</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Amount (PHP)</label>
                            <input type="number" step="0.01" min="1" name="amount" id="manualAmount" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">BIR OR# (Cross-Ref)</label>
                            <input type="text" name="or_number" class="form-control form-control-sm" placeholder="e.g. BIR-OR-1042">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Reference No. (Required for GCash / Bank)</label>
                        <input type="text" name="reference_no" id="manualRef" class="form-control form-control-sm" placeholder="GCash / Bank Ref #">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Optional note">
                    </div>
                    <div id="manualFeedback" class="small mb-2"></div>
                    <button type="submit" class="btn btn-success btn-sm w-100">
                        <i class="fa-solid fa-check me-1"></i> Save Walk-In Payment
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right: Split Payment History & Daily/Monthly Method Roll-Up -->
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-clock-rotate-left text-info me-1"></i> Order Split-Payment History</span>
                <button type="button" id="refreshSummaryBtn" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-rotate"></i> Refresh
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Doc #</th>
                                <th>Channel / Method</th>
                                <th>Status</th>
                                <th>OR# / Ref</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="historyTbody">
                            <tr><td colspan="5" class="text-center text-muted py-3">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-bold">
                <i class="fa-solid fa-chart-pie text-warning me-1"></i> Today's &amp; Monthly Roll-Up by Method
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="small fw-bold text-uppercase text-muted">Today (<?= date('M d, Y') ?>)</h6>
                        <ul id="dailyList" class="list-group list-group-flush small"></ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="small fw-bold text-uppercase text-muted">This Month (<?= date('M Y') ?>)</h6>
                        <ul id="monthlyList" class="list-group list-group-flush small"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Generate Online Payment / QR Ph Link -->
<div class="modal fade" id="paymongoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-qrcode text-primary me-1"></i> Generate Online Payment / QR Ph Link
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="paymongoForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Type</label>
                        <select name="payment_type" id="pmType" class="form-select">
                            <option value="down_payment">Down Payment (50%)</option>
                            <option value="balance_payment">Balance Clearance (Full Remaining)</option>
                            <option value="full_payment">Full Payment</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-flex justify-content-between">
                            <span>Amount (PHP)</span>
                            <span>
                                <button type="button" id="btnHalf" class="btn btn-link btn-sm p-0 me-2">50% Balance</button>
                                <button type="button" id="btnFull" class="btn btn-link btn-sm p-0">Full Balance</button>
                            </span>
                        </label>
                        <input type="number" step="0.01" min="1" name="amount" id="pmAmount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Allowed Philippine Methods</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (['qrph' => 'QR Ph', 'gcash' => 'GCash', 'paymaya' => 'Maya', 'card' => 'Card', 'dob' => 'Online Banking'] as $slug => $lbl): ?>
                                <div class="form-check">
                                    <input class="form-check-input pm-method" type="checkbox" value="<?= $slug ?>" id="m_<?= $slug ?>" checked>
                                    <label class="form-check-label small" for="m_<?= $slug ?>"><?= $lbl ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div id="pmResultBox" class="d-none alert alert-success">
                        <div class="small fw-bold mb-1">PayMongo Checkout Link Ready:</div>
                        <div class="input-group input-group-sm">
                            <input type="text" id="pmCheckoutUrl" class="form-control" readonly>
                            <button type="button" id="copyPmUrlBtn" class="btn btn-outline-success">Copy</button>
                            <a id="openPmUrlBtn" href="#" target="_blank" class="btn btn-success">Open</a>
                        </div>
                    </div>
                    <div id="pmErrorBox" class="d-none alert alert-danger small"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" id="pmSubmitBtn" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-bolt me-1"></i> Create Checkout Link
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    const baseUrl = <?= json_encode(BASE_URL) ?>;
    const orderSelector = document.getElementById('orderSelector');
    let currentRemaining = 0;

    function fmtPeso(n) {
        return '₱ ' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    async function loadSummary() {
        const orderId = orderSelector.value;
        const res = await fetch(`${baseUrl}/api/payments/summary.php?order_id=${encodeURIComponent(orderId)}`);
        const data = await res.json();
        if (!data.ok) return;

        if (data.order) {
            currentRemaining = Number(data.order.remaining_balance || 0);
            document.getElementById('statTotal').textContent = fmtPeso(data.order.total_amount);
            document.getElementById('statPaid').textContent = fmtPeso(data.order.total_paid);
            document.getElementById('statRemaining').textContent = fmtPeso(currentRemaining);
            document.getElementById('manualAmount').value = currentRemaining > 0 ? currentRemaining.toFixed(2) : '';
            document.getElementById('pmAmount').value = currentRemaining > 0 ? (currentRemaining * 0.5).toFixed(2) : '';
        }

        const tbody = document.getElementById('historyTbody');
        if (!data.payments.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No payments recorded yet.</td></tr>';
        } else {
            tbody.innerHTML = data.payments.map(p => {
                const badge = p.status === 'paid' ? 'bg-success' : (p.status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary');
                const refText = [p.or_number, p.reference_number].filter(Boolean).join(' / ') || '-';
                return `<tr>
                    <td class="fw-semibold">${p.payment_number}</td>
                    <td>${p.payment_method} <small class="text-muted">(${p.payment_channel || 'manual_pos'})</small></td>
                    <td><span class="badge ${badge}">${p.status || 'paid'}</span></td>
                    <td><small>${refText}</small></td>
                    <td class="text-end fw-bold">${fmtPeso(p.amount)}</td>
                </tr>`;
            }).join('');
        }

        const renderRollup = (elId, items) => {
            const el = document.getElementById(elId);
            if (!items.length) {
                el.innerHTML = '<li class="list-group-item text-muted px-0">No collections yet.</li>';
                return;
            }
            el.innerHTML = items.map(i => `<li class="list-group-item d-flex justify-content-between px-0">
                <span>${i.method} (${i.tx_count})</span>
                <span class="fw-bold">${fmtPeso(i.total)}</span>
            </li>`).join('');
        };
        renderRollup('dailyList', data.daily_by_method || []);
        renderRollup('monthlyList', data.monthly_by_method || []);
    }

    orderSelector.addEventListener('change', loadSummary);
    document.getElementById('refreshSummaryBtn').addEventListener('click', loadSummary);
    document.getElementById('btnHalf').addEventListener('click', () => {
        document.getElementById('pmAmount').value = (currentRemaining * 0.5).toFixed(2);
    });
    document.getElementById('btnFull').addEventListener('click', () => {
        document.getElementById('pmAmount').value = currentRemaining.toFixed(2);
    });

    document.getElementById('manualPaymentForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const payload = Object.fromEntries(fd.entries());
        payload.order_id = Number(orderSelector.value);
        const fb = document.getElementById('manualFeedback');
        fb.textContent = 'Saving...';

        const res = await fetch(`${baseUrl}/api/payments/manual.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.ok) {
            fb.className = 'small mb-2 text-success fw-semibold';
            fb.textContent = `Saved ${data.payment_number}! Remaining: ${fmtPeso(data.remaining_balance)}`;
            loadSummary();
        } else {
            fb.className = 'small mb-2 text-danger fw-semibold';
            fb.textContent = data.error || 'Failed to save payment.';
        }
    });

    document.getElementById('paymongoForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const methods = Array.from(document.querySelectorAll('.pm-method:checked')).map(c => c.value);
        const resBox = document.getElementById('pmResultBox');
        const errBox = document.getElementById('pmErrorBox');
        resBox.classList.add('d-none');
        errBox.classList.add('d-none');

        const res = await fetch(`${baseUrl}/api/payments/checkout.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                order_id: Number(orderSelector.value),
                amount: Number(document.getElementById('pmAmount').value),
                payment_type: document.getElementById('pmType').value,
                allowed_methods: methods,
            }),
        });
        const data = await res.json();
        if (data.ok) {
            document.getElementById('pmCheckoutUrl').value = data.checkout_url;
            document.getElementById('openPmUrlBtn').href = data.checkout_url;
            resBox.classList.remove('d-none');
            loadSummary();
        } else {
            errBox.textContent = data.error || 'Failed to create PayMongo Checkout.';
            errBox.classList.remove('d-none');
        }
    });

    document.getElementById('copyPmUrlBtn').addEventListener('click', () => {
        const inp = document.getElementById('pmCheckoutUrl');
        inp.select();
        navigator.clipboard?.writeText(inp.value);
    });

    loadSummary();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
