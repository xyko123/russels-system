# Capstone Final Defense — Code & Architecture Study Guide
**System:** Russel's Glass, Wood & Metals — Order, Inventory & Job Management System  
**Tech Stack:** PHP 8 + PDO (MySQL / MariaDB, InnoDB) + HTML5/CSS3 (Bootstrap 5) + JavaScript  

---

## 1. System Folder Structure (Where Everything Lives)
- **`config/`**
  - `config.php` — App constants, timezone (`Asia/Manila`), session setup, environment-variable / `.env` DB config loader, dynamic `BASE_URL` detection (works on XAMPP, Vercel, or any host).
  - `database.php` — Singleton `getDBConnection()` returning a `PDO` instance with `ATTR_ERRMODE => ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES => false` (prevents SQL injection), `utf8mb4`, and automatic TLS/SSL for remote cloud MySQL.
  - `security.php` — CSRF token generation/validation (`validateCsrfOrDie()`), XSS output escaping (`e()`), input sanitization (`sanitize()`), and login session helpers (`isLoggedIn()`, `hasRole()`).
  - `paymongo.php` — PayMongo Checkout Sessions v1 helper + `verifyPaymongoSignature()` (HMAC-SHA256).
- **`includes/`**
  - `auth_check.php` — Enforces login and `authorizeRoles([...])` on every protected page.
  - `functions.php` — Shared helpers: `formatCurrency()`, `generateDocNumber()`, `logActivity()`, `getLowStockCount()`, `renderStatusBadge()`.
  - `header.php`, `navbar.php`, `sidebar.php`, `footer.php` — Shared layout loading local offline assets from `assets/vendor/`.
- **`modules/`** — Feature modules:
  - `auth/` (`login.php`, `logout.php`)
  - `dashboard/` (`index.php`)
  - `customers/`, `inquiries/`, `suppliers/`
  - `quotations/` (`create.php`, `convert.php`, `print.php`)
  - `orders/` (`create.php`, `view.php`, `materials_check.php`)
  - `jobs/` (`create.php`, `calendar.php`, `record_materials.php`, `update_status.php`, `print.php`)
  - `inventory/` (`index.php`, `stock_in.php`, `adjust.php`, `movements.php`)
  - `payments/` (`index.php`, `create.php`, `receipt.php`, `split_billing.php`)
  - `reports/` (`sales.php`, `orders.php`, `receivables.php`, `inventory.php`, `job_orders.php`, `materials_used.php`)
  - `users/` (`index.php`, `activity_logs.php`)
- **`api/payments/`** — REST endpoints for PayMongo & split-billing (`checkout.php`, `webhook.php`, `manual.php`, `summary.php`).

---

## 2. Core Workflows to Explain to the Panel

### A. Login & Role-Based Access Control (RBAC)
1. `modules/auth/login.php` queries `users` joined with `roles` using a PDO prepared statement (`WHERE u.username = ? OR u.email = ?`).
2. Verifies password with `password_verify()` (bcrypt) and stores `user_id` and `role_id` in `$_SESSION`.
3. Every protected page calls `require_once 'includes/auth_check.php'` and `authorizeRoles([ROLE_OWNER, ROLE_SALES])` to block unauthorized roles on the server side.

### B. 1-Click Quotation to Order Conversion (`modules/quotations/convert.php`)
- Runs inside `$pdo->beginTransaction()` so either **both** the `orders` header and all `order_items` rows succeed, or everything rolls back (`$pdo->rollBack()`).
- Prevents duplicate conversion by checking `SELECT id FROM orders WHERE quotation_id = ?` first.

### C. Bill of Materials & Concurrency Protection (`modules/orders/materials_check.php`)
- Uses `SELECT ... FROM materials WHERE id = ? FOR UPDATE` inside an InnoDB transaction.
- **Why `FOR UPDATE`?** Row-level locking prevents two staff members from deducting the same remaining stock at the exact same time (race condition).
- Logs every deduction in `stock_movements` for a complete audit trail.

### D. Job Order Completion & Automatic Inventory Deduction (`modules/jobs/update_status.php`)
- When a job order is set to `Completed`, it locks all un-deducted `job_materials_used` rows (`is_deducted = 0`), deducts `quantity_used` from `materials.quantity_on_hand`, marks `is_deducted = 1`, inserts `Stock Out` rows in `stock_movements`, and automatically marks the parent `orders.order_status = 'Completed'` if no open jobs remain.

### E. Payments, Balances & Official Receipt Cross-Referencing (`modules/payments/create.php` & `api/payments/`)
- Validates `amount > 0` and `amount <= remaining_balance` inside a transaction.
- Updates `orders.amount_paid`, `orders.balance`, and `orders.payment_status` (`Unpaid` → `Partial` → `Paid`).
- **BIR Compliance:** System printouts are internal/customer references and cross-reference the shop's physical BIR Official Receipt (`or_number`) rather than replacing BIR-accredited receipts.

---

## 3. Common Panelist Questions & Quick Answers
1. **"How do you prevent SQL Injection?"**
   - All queries use **PDO prepared statements** with `PDO::ATTR_EMULATE_PREPARES => false` in `config/database.php`.
2. **"How do you prevent XSS and CSRF?"**
   - All output is escaped with `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`), and state-changing forms validate CSRF tokens via `validateCsrfOrDie()` in `config/security.php`.
3. **"What happens if two users deduct the same material at the same time?"**
   - InnoDB transactions with `SELECT ... FOR UPDATE` lock the material row until the first transaction commits, preventing negative or inconsistent stock.
4. **"Can the system work offline at the shop?"**
   - Yes. All CSS, JavaScript, DataTables, Chart.js, and FontAwesome icons/fonts are stored locally in `assets/vendor/`, served via local XAMPP Apache + MySQL.
5. **"Why does the system use `russels_db` locally and TiDB Cloud on Vercel?"**
   - `config/config.php` reads `DB_*` environment variables first (for cloud/Vercel) and falls back to local XAMPP `localhost` settings automatically.
