# Data Dictionary & Schema Documentation
## Russel's Glass, Wood and Metals — Order, Inventory and Job Management System

### 1. Database Specifications
- **Database Engine:** MySQL 8.0+ / MariaDB 10.4+ (InnoDB engine)
- **Character Set:** `utf8mb4`
- **Collation:** `utf8mb4_unicode_ci`
- **Location:** Digos City, Davao del Sur

---

### 2. Entity Descriptions & Table Dictionary

#### 2.1 `roles`
Stores system permission roles.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Unique Role ID |
| `role_name` | VARCHAR(50) | NOT NULL, UNIQUE | Role Name: Owner/Manager, Sales/Office Staff, Fabrication/Installation Staff |
| `description` | VARCHAR(255) | NULL | Purpose and responsibilities of the role |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP | Record creation timestamp |

#### 2.2 `users`
System user accounts with secure password hashing.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Unique User ID |
| `role_id` | INT UNSIGNED | NOT NULL, FK -> roles(id) | Assigned permission role |
| `fullname` | VARCHAR(100) | NOT NULL | Complete employee or manager name |
| `username` | VARCHAR(50) | NOT NULL, UNIQUE | Login credential |
| `password` | VARCHAR(255) | NOT NULL | Bcrypt hashed password |
| `email` | VARCHAR(100) | NULL | Contact email address |
| `phone` | VARCHAR(25) | NULL | Contact mobile number |
| `status` | ENUM | 'Active','Inactive' | Active status for access control |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP | Account creation timestamp |
| `updated_at` | DATETIME | ON UPDATE CURRENT_TIMESTAMP | Account last modification timestamp |

#### 2.3 `customers`
Clients of the shop categorized into Homeowner, Contractor, and Business.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Customer primary ID |
| `customer_type` | ENUM | 'Homeowner','Contractor','Business' | Category of client |
| `name` | VARCHAR(150) | NOT NULL, INDEX | Primary contact or client name |
| `company_name` | VARCHAR(150) | NULL | Registered business or contractor entity |
| `contact_number` | VARCHAR(30) | NOT NULL | Mobile or landline number |
| `email` | VARCHAR(100) | NULL | Email address |
| `address` | TEXT | NOT NULL | Street, Barangay, Digos City address |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP | Registration date |
| `updated_at` | DATETIME | ON UPDATE CURRENT_TIMESTAMP | Profile last updated |

#### 2.4 `inquiries`
Customer inquiry records and initial design specifications.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Inquiry primary ID |
| `inquiry_number` | VARCHAR(50) | NOT NULL, UNIQUE | Unique sequence (e.g. INQ-2026-0001) |
| `customer_id` | INT UNSIGNED | NOT NULL, FK -> customers(id) | Associated customer |
| `inquiry_date` | DATE | NOT NULL | Date logged |
| `product_type` | VARCHAR(100) | NOT NULL | Glass, wood, or metal item requested |
| `design_notes` | TEXT | NOT NULL | Dimensions, preferences, site notes |
| `status` | ENUM | 'New','Quoted','Declined','Closed' | Inquiry handling stage |
| `handled_by` | INT UNSIGNED | NOT NULL, FK -> users(id) | Staff attending to inquiry |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP | Creation timestamp |

#### 2.5 `material_categories`
Classification of fabrication materials.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Category ID |
| `category_name` | VARCHAR(50) | NOT NULL, UNIQUE | Glass, Wood, Metal, Hardware, Finishing |
| `description` | VARCHAR(255) | NULL | Scope of raw materials |

#### 2.6 `suppliers`
Suppliers delivering raw materials and hardware to the shop.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Supplier ID |
| `supplier_name` | VARCHAR(150) | NOT NULL | Business name of supplier |
| `contact_person` | VARCHAR(100) | NULL | Sales agent or contact person |
| `contact_number` | VARCHAR(50) | NOT NULL | Contact telephone/mobile |
| `email` | VARCHAR(100) | NULL | Supplier email |
| `address` | TEXT | NOT NULL | Office or warehouse address |
| `categories_supplied` | VARCHAR(255) | NOT NULL | Categories delivered |
| `status` | ENUM | 'Active','Inactive' | Supplier active status |

#### 2.7 `materials`
Raw material inventory catalogue with costs, stock, and reorder alerts.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Material ID |
| `category_id` | INT UNSIGNED | NOT NULL, FK -> material_categories(id) | Category reference |
| `supplier_id` | INT UNSIGNED | NULL, FK -> suppliers(id) | Preferred supplier |
| `material_code` | VARCHAR(50) | NOT NULL, UNIQUE | Stock SKU (e.g. MAT-GLS-001) |
| `material_name` | VARCHAR(150) | NOT NULL | Full descriptive item name |
| `unit` | VARCHAR(30) | NOT NULL | Unit of measure (sq.ft, pcs, sheets, etc.) |
| `unit_cost` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 | Purchase cost from supplier |
| `unit_price` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 | Standard charge rate for quotations |
| `quantity_on_hand` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 | Current balance in shop warehouse |
| `reorder_level` | DECIMAL(12,2) | NOT NULL, DEFAULT 10.00 | Minimum threshold triggering low stock alert |

#### 2.8 `stock_ins` & `stock_in_items`
Tracks inventory replenishment from supplier deliveries.
- `stock_ins`: Header containing delivery date, reference number, supplier, total cost, and receiving staff.
- `stock_in_items`: Line items recording material, quantity delivered, unit cost, and line subtotal.

#### 2.9 `stock_movements`
Strict audit ledger capturing all movements (Stock In, Stock Out, Adjustments).
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AI | Movement log ID |
| `material_id` | INT UNSIGNED | NOT NULL, FK -> materials(id) | Item moved |
| `movement_type` | ENUM | 'Stock In','Stock Out','Adjustment (+)','Adjustment (-)' | Movement direction |
| `quantity` | DECIMAL(12,2) | NOT NULL | Amount added or deducted |
| `balance_after` | DECIMAL(12,2) | NOT NULL | Snapshot of stock level after transaction |
| `reference_type` | ENUM | 'Supplier Delivery','Job Order Consumption','Manual Inventory Count' | Reason trigger |
| `reference_id` | INT UNSIGNED | NULL | ID of linked source document |
| `remarks` | TEXT | NULL | Additional explanation |
| `created_by` | INT UNSIGNED | NOT NULL, FK -> users(id) | Person responsible |

#### 2.10 `quotations` & `quotation_items`
Formal measurement quotations and automatic dimension pricing.
- Header records customer, dates, validity, subtotal, discount, final amount, status (`Draft`, `Sent`, `Approved`, `Rejected`, `Expired`), and payment terms.
- Line items record product type, dimensions (width, height, unit), quantity, material specs, and price subtotal.

#### 2.11 `orders` & `order_items`
Confirmed production contracts converted from approved quotations or entered directly.
- Header tracks customer, order number, total amount, amount paid, remaining balance, `order_status` (`Pending`, `In Progress`, `Ready`, `Completed`, `Cancelled`), and `payment_status` (`Unpaid`, `Partial`, `Paid`).

#### 2.12 `order_required_materials`
Bill of Materials (BOM) estimation to verify inventory stock sufficiency prior to fabrication.

#### 2.13 `job_orders`
Shop floor dispatch tickets and delivery/installation scheduling.
- Records order, lead staff, service type (`Installation`, `Delivery`, `Shop Pickup`), scheduled dates, installation address, and 7-stage status workflow:
  `Pending` -> `Materials Ready` -> `In Fabrication` -> `Finishing` -> `Ready for Install/Delivery` -> `Completed` -> `Cancelled`.

#### 2.14 `job_materials_used`
Actual raw materials consumed by fabrication staff on the shop floor.
- Setting job order status to `Completed` automatically deducts these recorded materials from `materials.quantity_on_hand` and logs corresponding entries in `stock_movements`.

#### 2.15 `payments`
Collections, down payments, partial payments, and full clearance.
- Includes official receipt number (`OR-xxxx-xxxx`), payment method (`Cash`, `GCash`, `Bank Transfer`, `Check`), and automatically synchronizes order balances.

#### 2.16 `activity_logs`
Immutable audit log recording user actions, IP addresses, and timestamps.
