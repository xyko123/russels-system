# Russel's Glass, Wood and Metals — Order, Inventory and Job Management System
### Capstone System Documentation & XAMPP Setup Guide
**Location:** Roxas Extension, Digos City, Davao del Sur, Philippines  
**Tech Stack:** PHP 8+ (Plain PHP, No Framework), MySQL/MariaDB InnoDB, PDO, Bootstrap 5.3, FontAwesome 6, DataTables, Chart.js

---

## 1. System Overview
Russel's Glass, Wood and Metals is a made-to-order fabrication shop specializing in:
- **Glass & Aluminum:** Sliding and casement windows, doors, storefront partitions, custom bathroom mirrors
- **Wood:** Kitchen modular cabinets, hanging closets, customized furniture
- **Metal:** Security window grills, pedestrian gates, stainless steel railings

This system replaces manual paperwork by synchronizing:
1. Customer relationship management (Homeowners, Contractors, Commercial Businesses)
2. Inquiries and on-site measurement logging
3. Automated dimension pricing calculator & printable quotation generation
4. 1-click quotation-to-order conversion without retyping
5. Real-time Bill of Materials (BOM) inventory sufficiency verification
6. Job orders scheduling with staff assignment and double-booking conflict prevention
7. 6-stage fabrication & installation workflow (`Pending` → `Materials Ready` → `In Fabrication` → `Finishing` → `Ready for Install/Delivery` → `Completed`)
8. Shop floor actual material consumption logging with **automatic inventory stock deduction upon job completion**
9. Down payment and partial installment tracking with official receipt (OR) issuance
10. Business analytics and reports (Sales, Orders, Inventory, Materials Used, Job Orders, Receivables) exportable to CSV and printer-ready
11. Owner-only user account provisioning and immutable security audit logs

---

## 2. Default Login Accounts

| Role | Username | Password | Access Scope |
|---|---|---|---|
| **Owner / Manager** | `admin` | `admin123` | Full administrative access, financial reports, inventory adjustment, user management, audit logs |
| **Sales / Office Staff** | `sales` | `sales123` | Customers, inquiries, quotations, orders, materials check, job dispatch, payments & receipts |
| **Fabrication Staff** | `fabricator` | `staff123` | View assigned jobs, update fabrication status, log actual materials consumed, calendar schedule |
| **Installation Staff** | `installer` | `staff123` | View assigned site deliveries and installations, update progress, calendar schedule |

---

## 3. XAMPP Local Setup Instructions

### Step 1: Place Files in XAMPP `htdocs`
1. Copy or place this project folder inside your XAMPP web root directory:
   ```
   C:\xampp\htdocs\russels_system
   ```
   *(Or keep it inside your existing workspace folder and configure an Apache virtual host or alias).*

### Step 2: Start Apache and MySQL in XAMPP
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

### Step 3: Import the Database
1. Open your web browser and go to: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Click on the **Databases** tab, type `russels_db` in the "Create database" field, select `utf8mb4_unicode_ci`, and click **Create**.
3. Select the newly created `russels_db` database on the left navigation.
4. Click on the **Import** tab at the top.
5. Click **Choose File** and select:
   ```
   russels_system/database/russels_db.sql
   ```
6. Scroll down and click **Import** (or **Go**).
7. All 18 tables and seed data will be created with primary keys, foreign key constraints, and 3NF normalization.

### Step 4: Verify Database Configuration
Open `config/config.php` and verify database credentials (default XAMPP settings):
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'russels_db');
define('DB_PORT', 3306);
```

### Step 5: Launch the Application
Open your browser and navigate to:
```
http://localhost/russels_system
```
You will be greeted by the secure login screen. Log in using `admin` / `admin123`.

---

## 4. End-to-End Testing Checklist

To demonstrate the full workflow from customer inquiry to completed fabrication and financial settlement:

- [ ] **1. Authentication & Role-Based Navigation:**
  - Log in with `admin` / `admin123`. Verify all sidebar modules are accessible.
  - Log out and log in with `fabricator` / `staff123`. Notice the sidebar adapts dynamically, hiding financial reports and user management.

- [ ] **2. Customer & Inquiry Registration:**
  - Log in as `sales` / `sales123`.
  - Go to **Customers** → Click **Add New Customer**. Register a new client in Digos City (e.g. *Engr. Noel Santos*, Contractor, *Brgy. Zone 1, Digos City*).
  - Go to **Inquiries** → Click **Log New Inquiry**. Select *Engr. Noel Santos*, select *Glass Windows & Doors*, enter notes: *"4 sets sliding window 48x60 in analok frame"*.

- [ ] **3. Measurement & Automated Quotation:**
  - From the inquiry row, click **Quote**.
  - Review customer details pre-filled. Enter Width `48`, Height `60`, Unit `inches`, Qty `4`, Unit Rate `4,500.00`.
  - Enter a Special Discount of `₱ 500.00`. Notice the real-time subtotal and grand total update automatically.
  - Save Quotation. Click **Print Formal Quote** to see the clean, printable formal quotation sheet with Digos City shop letterhead and customer conforme lines.
  - On the view page, switch status to **Approved**.

- [ ] **4. 1-Click Order Confirmation (No Retyping):**
  - Click **Convert to Order**.
  - Notice the system creates `ORD-YYYY-XXXX` automatically, copying all 4 items and total prices without any manual retyping!

- [ ] **5. Real-Time Materials Sufficiency Check:**
  - On the order command center, click **Check Materials Stock**.
  - Add required material: `1/4 Bronze Glass` with estimated quantity `80 sq.ft`.
  - Add required material: `Aluminum Sliding Frame 798` with estimated quantity `8 pcs`.
  - Observe the green *"Sufficient Stock"* badge or red *"Insufficient Stock"* alert warning against current warehouse inventory.

- [ ] **6. Down Payment Collection & Official Receipt:**
  - On the order, click **Record Payment**.
  - Enter Down Payment amount of `₱ 10,000.00` via `GCash` with reference number `GC-98234190`.
  - Click **Process Payment**. Notice the printable **Official Receipt (OR)** appears with the breakdown of Total Contract Price, Paid Today, and Remaining Balance.
  - View the Order page and observe payment status has updated from *Unpaid* to **Partial**.

- [ ] **7. Job Order Dispatch & Schedule Calendar:**
  - From the order page, click **Dispatch to Fabrication**.
  - Assign lead staff to `Pedro Penduko` (`fabricator`), select service type `Installation`, and set the target installation date.
  - Observe how the system checks Pedro's calendar for double-booking conflicts.
  - Open **Schedule / Calendar** to see the job plotted on the monthly calendar.

- [ ] **8. Shop Floor Material Logging & Automatic Stock Deduction:**
  - Log out and log in as `fabricator` / `staff123`.
  - Open **Job Orders** → Open the newly dispatched job order.
  - Click **Log Materials Used**. Log `75 sq.ft` of `1/4 Bronze Glass` and `8 pcs` of `Aluminum Sliding Frame 798`.
  - Advance the status: `Materials Ready` → `In Fabrication` → `Finishing` → `Ready for Install/Delivery` → **Completed**.
  - When you mark **Completed**, verify that the system automatically deducts the 75 sq.ft of glass and 8 aluminum pcs from `materials.quantity_on_hand` and generates corresponding audit records in `stock_movements`!

- [ ] **9. Final Balance Clearance & Audit Reports:**
  - Log in as `sales`. Open the order and click **Record Payment**. Pay the remaining balance in `Cash`.
  - The order status and payment status now show **Paid** and **Completed**.
  - Go to **Reports**:
    - Open **Sales Report**: Verify the payments appear with accurate date and total amounts. Export to CSV.
    - Open **Materials Used Report**: Verify the 75 sq.ft of glass consumed is documented under the job order.
    - Open **Receivables Report**: Verify the customer balance is now zero.

- [ ] **10. Owner Administration & Audit Logs:**
  - Log in as `admin`. Open **User Management** → Click **System Activity Logs**.
  - Review the complete immutable chronological timeline of every login, order conversion, payment collection, and stock deduction recorded with IP addresses.

---

## 5. Security & Quality Standards Implemented
- **100% Prepared Statements:** All SQL queries use PDO prepared statements with parameterized inputs to eliminate SQL injection vulnerabilities.
- **CSRF Defense:** Cryptographic anti-CSRF tokens embedded in all POST forms and validated strictly on submission.
- **Password Protection:** Encrypted with bcrypt via `password_hash()` and verified with `password_verify()` with automatic rehashing on login.
- **XSS Sanitization:** All user inputs stripped of tags and output escaped using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Database Integrity:** Foreign key cascades, transactional rollbacks (`beginTransaction()` / `commit()` / `rollBack()`), and non-negative stock guards.
#   r u s s e l s - s y s t e m  
 