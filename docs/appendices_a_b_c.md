# Capstone Documentation: Appendices A, B, and C
**System:** Russel's Glass, Wood & Metals — Order, Inventory & Job Management System  
**Location:** Roxas Extension, Digos City, Davao del Sur  

---

## Appendix A — Key Source Code Snippets (PHP 8 + PDO/MySQL)

> [!NOTE]
> Your prompt template mentioned *Drizzle/Next.js*, but this system is implemented in **PHP 8, PDO/MySQL, Bootstrap 5, and Vanilla JS**. Below are the core production code snippets from your actual codebase.

### A.1 Database Connection (`config/database.php`)
Uses PDO with exceptions enabled, associative fetch mode, native prepared statements (`ATTR_EMULATE_PREPARES => false`), and `utf8mb4` charset.

```php
function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}
```

### A.2 1-Click Quotation-to-Order Conversion (`modules/quotations/convert.php`)
Atomically converts an approved quotation and all its custom-dimension line items into a confirmed order inside a database transaction.

```php
$pdo->beginTransaction();
try {
    if ($quotation['status'] !== 'Approved') {
        $stmtApprove = $pdo->prepare("UPDATE quotations SET status = 'Approved', updated_at = NOW() WHERE id = ?");
        $stmtApprove->execute([$quoteId]);
    }

    $orderNumber = generateDocNumber('ORD', 'orders', 'order_number');
    $orderDate   = date('Y-m-d');
    $targetDate  = date('Y-m-d', strtotime('+14 days'));
    $totalAmount = (float)$quotation['total_amount'];

    $stmtOrder = $pdo->prepare("
        INSERT INTO orders (order_number, customer_id, quotation_id, order_date, target_completion_date,
                            total_amount, amount_paid, balance, order_status, payment_status, notes, created_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, 'Pending', 'Unpaid', ?, ?, NOW())
    ");
    $stmtOrder->execute([
        $orderNumber, $quotation['customer_id'], $quoteId,
        $orderDate, $targetDate, $totalAmount, $totalAmount,
        "Converted from Quotation {$quotation['quotation_number']}.", $_SESSION['user_id']
    ]);
    $newOrderId = $pdo->lastInsertId();

    $stmtOrderItem = $pdo->prepare("
        INSERT INTO order_items (order_id, product_type, item_description, width, height,
                                 dimension_unit, quantity, material_specs, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($quoteItems as $item) {
        $stmtOrderItem->execute([
            $newOrderId, $item['product_type'], $item['item_description'],
            $item['width'], $item['height'], $item['dimension_unit'],
            $item['quantity'], $item['material_specs'], $item['unit_price'], $item['subtotal']
        ]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
}
```

### A.3 Bill of Materials & Stock Sufficiency Check (`modules/orders/materials_check.php`)
Uses `SELECT ... FOR UPDATE` row locking to prevent race conditions when allocating raw materials to an order.

```php
if ($autoDeduct) {
    $stmtLock = $pdo->prepare("SELECT material_name, unit, quantity_on_hand FROM materials WHERE id = ? FOR UPDATE");
    $stmtLock->execute([$matId]);
    $matRow = $stmtLock->fetch();

    $available = (float)$matRow['quantity_on_hand'];
    if ($estQty > $available) {
        throw new Exception("Insufficient stock for {$matRow['material_name']}. Available: " . number_format($available, 2));
    }

    $newBalance = $available - $estQty;
    $pdo->prepare("UPDATE materials SET quantity_on_hand = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$newBalance, $matId]);

    $pdo->prepare("
        INSERT INTO stock_movements (material_id, movement_type, quantity, balance_after,
                                     reference_type, reference_id, remarks, created_by, created_at)
        VALUES (?, 'Stock Out', ?, ?, 'Job Order Consumption', ?, ?, ?, NOW())
    ")->execute([$matId, $estQty, $newBalance, $orderId, $movementRemark, $_SESSION['user_id']]);
}
```

### A.4 Job Completion & Automatic Inventory Deduction (`modules/jobs/update_status.php`)
When a job order transitions to `Completed`, all un-deducted `job_materials_used` entries are deducted from `materials`, logged in `stock_movements`, and the parent order is automatically marked `Completed` if no open jobs remain.

```php
if ($newStatus === 'Completed') {
    $stmtMat = $pdo->prepare("
        SELECT jmu.*, m.material_code, m.material_name, m.quantity_on_hand, m.unit
        FROM job_materials_used jmu
        JOIN materials m ON jmu.material_id = m.id
        WHERE jmu.job_order_id = ? AND jmu.is_deducted = 0
        FOR UPDATE
    ");
    $stmtMat->execute([$jobId]);

    foreach ($stmtMat->fetchAll() as $mat) {
        $qtyUsed = (float)$mat['quantity_used'];
        $matId   = (int)$mat['material_id'];

        $stmtDeduct->execute([$qtyUsed, $matId]);
        $stmtGetStock->execute([$matId]);
        $newBalance = (float)$stmtGetStock->fetchColumn();

        $stmtLogMovement->execute([$matId, $qtyUsed, $newBalance, $jobId, $movementRemark, $_SESSION['user_id']]);
        $stmtMarkDeducted->execute([$mat['id']]);
    }
}
```

### A.5 Payment Recording & Balance Synchronization (`modules/payments/create.php`)
Validates payment amount against remaining balance, issues an Official Receipt (`OR-YYYY-XXXXX`), and updates `orders.amount_paid`, `orders.balance`, and `orders.payment_status`.

```php
$pdo->beginTransaction();
try {
    $stmtPay = $pdo->prepare("
        INSERT INTO payments (payment_number, order_id, payment_date, amount, payment_method,
                              reference_number, payment_type, received_by, remarks, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmtPay->execute([
        $paymentNumber, $orderId, $paymentDate, $amount, $paymentMethod,
        $referenceNumber ?: null, $paymentType, $_SESSION['user_id'], $remarks
    ]);

    $newPaid      = (float)$order['amount_paid'] + $amount;
    $newBalance   = max(0, (float)$order['total_amount'] - $newPaid);
    $newPayStatus = ($newBalance <= 0) ? 'Paid' : 'Partial';

    $pdo->prepare("UPDATE orders SET amount_paid = ?, balance = ?, payment_status = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$newPaid, $newBalance, $newPayStatus, $orderId]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
}
```

---

## Appendix B — Generated Forms, Screenshots & Reports

### Captured Report & Form Screenshots (from `russels_db_test`)
- **Sales & Collections Report (`modules/reports/sales.php`):**
  ![Sales & Collections Report](C:/Users/ASUS/.gemini/antigravity/brain/b7c6dac2-4d93-4d24-98ba-6d9bc6d22d2e/appendix_b/sales_report.png)
- **Unpaid Balances / Receivables Report (`modules/reports/receivables.php`):**
  ![Receivables Report](C:/Users/ASUS/.gemini/antigravity/brain/b7c6dac2-4d93-4d24-98ba-6d9bc6d22d2e/appendix_b/receivables_report.png)
- **Inventory Valuation & Low Stock Report (`modules/reports/inventory.php`):**
  ![Inventory Report](C:/Users/ASUS/.gemini/antigravity/brain/b7c6dac2-4d93-4d24-98ba-6d9bc6d22d2e/appendix_b/inventory_report.png)
- **Payment Collections & Receipts (`modules/payments/index.php`):**
  ![Payment Collections](C:/Users/ASUS/.gemini/antigravity/brain/b7c6dac2-4d93-4d24-98ba-6d9bc6d22d2e/appendix_b/payments_list.png)
- **Price Quotations (`modules/quotations/index.php`):**
  ![Price Quotations](C:/Users/ASUS/.gemini/antigravity/brain/b7c6dac2-4d93-4d24-98ba-6d9bc6d22d2e/appendix_b/quotations_list.png)

### Existing System Screenshots (`screenshots/`)
- `screenshots/01_login.png` — System Login Screen
- `screenshots/02_dashboard.png` — Owner/Manager Dashboard
- `screenshots/03_create_order.png` — Order Creation Form
- `screenshots/04_materials_inventory.png` — Raw Materials Inventory
- `screenshots/05_job_orders.png` — Shop Floor Job Orders

### Printable Forms & Reports (Open in Test Copy `http://127.0.0.1:8086/` → **Print / Save as PDF**)
- **Quotation Form / Printout:** `modules/quotations/index.php` & `modules/quotations/print.php`
- **Official Receipt (OR):** `modules/payments/index.php` & `modules/payments/receipt.php`
- **Job Order Dispatch Ticket:** `modules/jobs/print.php`
- **Sales & Revenue Report:** `modules/reports/sales.php`
- **Orders Summary Report:** `modules/reports/orders.php`
- **Receivables & Balances Report:** `modules/reports/receivables.php`
- **Inventory & Low-Stock Report:** `modules/reports/inventory.php`
- **Job Orders & Installation Report:** `modules/reports/job_orders.php`
- **Materials Consumption Report:** `modules/reports/materials_used.php`

---

## Appendix C — 40-Question Interview Guide & Transcript Template

### Part 1: 40-Question Interview Guide (Russel's Glass, Wood & Metals)

#### Section 1: Business Profile & Current Workflow (Q1–Q5)
1. Can you describe the main products and fabrication services offered by Russel's Glass, Wood & Metals?
2. How many staff members are involved in sales, fabrication, and on-site installation?
3. What is your typical daily workflow from the moment a customer walks in or calls until installation is completed?
4. How do you currently record customer inquiries, measurements, and project requests?
5. What are the biggest bottlenecks or delays in your current manual or spreadsheet-based process?

#### Section 2: Customer Management & Inquiries (Q6–Q10)
6. What types of clients do you serve most frequently (homeowners, contractors, or commercial businesses)?
7. What customer details are mandatory before you can schedule a site measurement or prepare a quote?
8. How do you track repeat contractors or business clients who have multiple ongoing projects?
9. How often do customer inquiries get lost, forgotten, or delayed without follow-up?
10. What information do you record during an initial site inspection or design consultation?

#### Section 3: Quotations & Custom Dimension Pricing (Q11–Q15)
11. How do you currently compute price estimates for custom-sized glass, wood, and metal items?
12. What units of measurement do your estimators and fabricators use most often (inches, feet, sq.ft, meters)?
13. How long does it usually take to prepare and send a formal quotation to a client?
14. How do you handle discounts, price validity periods, and payment terms on quotations?
15. When a customer approves a quotation, how do you transfer those details into a production order?

#### Section 4: Order Management & Bill of Materials (Q16–Q20)
16. What triggers an order to be marked as "confirmed" and ready for fabrication?
17. How do you estimate the raw materials (Bill of Materials) required before starting a job?
18. Have you experienced starting a fabrication job only to discover a key material is out of stock?
19. How do you track target completion dates and communicate delays to customers?
20. How do you handle order cancellations or design changes after an order is confirmed?

#### Section 5: Raw Material Inventory & Suppliers (Q21–Q25)
21. How do you categorize your raw materials (e.g., glass sheets, lumber/plywood, tubular steel, hardware, finishing)?
22. How do you currently track remaining stock quantities in the warehouse?
23. When do you decide it is time to reorder materials from suppliers in Digos City or Davao?
24. How do you record incoming supplier deliveries and verify delivery receipts?
25. How do you handle discrepancies between expected stock and actual physical inventory counts?

#### Section 6: Shop Floor Job Orders & Installation Scheduling (Q26–Q30)
26. How are fabrication tasks assigned to specific fabricators and installers?
27. What stages does a typical fabrication job go through from cutting/welding to finishing and installation?
28. How do you distinguish between jobs for on-site installation, delivery, and shop pickup?
29. How do you track the actual materials consumed by fabricators on the shop floor?
30. What happens to leftover or scrap materials after a job is completed?

#### Section 7: Payments, Official Receipts & Receivables (Q31–Q35)
31. What are your standard payment terms (e.g., 50% down payment, progress billing, balance upon completion)?
32. Which payment methods do your customers use (Cash, GCash, Bank Transfer, Check)?
33. How do you issue official receipts and track partial payments against an order?
34. How do you monitor unpaid balances and overdue customer receivables?
35. Have there been cases where a job was released or installed before the required payment was verified?

#### Section 8: Reporting, Access Control & System Expectations (Q36–Q40)
36. What daily, weekly, or monthly reports do you need most as the owner/manager?
37. Which staff roles should have access to pricing, financial reports, and inventory adjustments?
38. How important is an audit trail (activity logs) to track who modified an order, payment, or stock count?
39. What devices (desktop, laptop, tablet) will be used to access the system in the office and shop floor?
40. What single feature would make the biggest positive impact on your daily operations once deployed?

---

### Part 2: Interview Transcript Template
> [!IMPORTANT]
> Replace the placeholders below with your actual recorded interview with the client/stakeholder.

- **Interviewee Name & Role:** `[Name, e.g., Owner / Manager]`
- **Date & Time:** `[YYYY-MM-DD, HH:MM]`
- **Location:** `Roxas Extension, Digos City, Davao del Sur`
- **Interviewer(s):** `[Your Name(s)]`

```text
Q1: [Paste question]
A1: [Paste interviewee's actual response]

Q2: [Paste question]
A2: [Paste interviewee's actual response]
...
```
