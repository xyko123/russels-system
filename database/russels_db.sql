    s-- =====================================================================
    -- DATABASE: russels_db
    -- System: Order, Inventory and Job Management System
    -- Business: Russel's Glass, Wood and Metals (Roxas Ext., Digos City)
    -- Target: MariaDB / MySQL 8.0+ (InnoDB, UTF-8 Multilingual)
    -- =====================================================================

    CREATE DATABASE IF NOT EXISTS `russels_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    USE `russels_db`;

    -- Disable foreign key checks during schema creation
    SET FOREIGN_KEY_CHECKS = 0;

    -- ---------------------------------------------------------------------
    -- Table: roles 
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `roles`;
    CREATE TABLE `roles` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `role_name` VARCHAR(50) NOT NULL UNIQUE,
        `description` VARCHAR(255) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: users
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `users`;
    CREATE TABLE `users` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `role_id` INT UNSIGNED NOT NULL,
        `fullname` VARCHAR(100) NOT NULL,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `email` VARCHAR(100) NULL,
        `phone` VARCHAR(25) NULL,
        `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: customers
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `customers`;
    CREATE TABLE `customers` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `customer_type` ENUM('Homeowner', 'Contractor', 'Business') NOT NULL DEFAULT 'Homeowner',
        `name` VARCHAR(150) NOT NULL,
        `company_name` VARCHAR(150) NULL,
        `contact_number` VARCHAR(30) NOT NULL,
        `email` VARCHAR(100) NULL,
        `address` TEXT NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_customer_name` (`name`),
        INDEX `idx_customer_type` (`customer_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: inquiries
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `inquiries`;
    CREATE TABLE `inquiries` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `inquiry_number` VARCHAR(50) NOT NULL UNIQUE,
        `customer_id` INT UNSIGNED NOT NULL,
        `inquiry_date` DATE NOT NULL,
        `product_type` VARCHAR(100) NOT NULL,
        `design_notes` TEXT NOT NULL,
        `status` ENUM('New', 'Quoted', 'Declined', 'Closed') NOT NULL DEFAULT 'New',
        `handled_by` INT UNSIGNED NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT `fk_inquiries_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_inquiries_user` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: material_categories
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `material_categories`;
    CREATE TABLE `material_categories` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `category_name` VARCHAR(50) NOT NULL UNIQUE,
        `description` VARCHAR(255) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: suppliers
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `suppliers`;
    CREATE TABLE `suppliers` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `supplier_name` VARCHAR(150) NOT NULL,
        `contact_person` VARCHAR(100) NULL,
        `contact_number` VARCHAR(50) NOT NULL,
        `email` VARCHAR(100) NULL,
        `address` TEXT NOT NULL,
        `categories_supplied` VARCHAR(255) NOT NULL,
        `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: materials
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `materials`;
    CREATE TABLE `materials` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `category_id` INT UNSIGNED NOT NULL,
        `supplier_id` INT UNSIGNED NULL,
        `material_code` VARCHAR(50) NOT NULL UNIQUE,
        `material_name` VARCHAR(150) NOT NULL,
        `unit` VARCHAR(30) NOT NULL,
        `unit_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `quantity_on_hand` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `reorder_level` DECIMAL(12,2) NOT NULL DEFAULT 10.00,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT `fk_materials_category` FOREIGN KEY (`category_id`) REFERENCES `material_categories` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_materials_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        INDEX `idx_mat_code` (`material_code`),
        INDEX `idx_mat_stock` (`quantity_on_hand`, `reorder_level`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: stock_ins (Deliveries from suppliers)
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `stock_ins`;
    CREATE TABLE `stock_ins` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `reference_no` VARCHAR(50) NOT NULL UNIQUE,
        `supplier_id` INT UNSIGNED NOT NULL,
        `delivery_date` DATE NOT NULL,
        `total_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `remarks` TEXT NULL,
        `received_by` INT UNSIGNED NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_stockin_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_stockin_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: stock_in_items
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `stock_in_items`;
    CREATE TABLE `stock_in_items` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `stock_in_id` INT UNSIGNED NOT NULL,
        `material_id` INT UNSIGNED NOT NULL,
        `quantity` DECIMAL(12,2) NOT NULL,
        `unit_cost` DECIMAL(12,2) NOT NULL,
        `subtotal` DECIMAL(12,2) NOT NULL,
        CONSTRAINT `fk_stockin_items_master` FOREIGN KEY (`stock_in_id`) REFERENCES `stock_ins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_stockin_items_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: stock_movements (Audit ledger of inventory)
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `stock_movements`;
    CREATE TABLE `stock_movements` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `material_id` INT UNSIGNED NOT NULL,
        `movement_type` ENUM('Stock In', 'Stock Out', 'Adjustment (+)', 'Adjustment (-)') NOT NULL,
        `quantity` DECIMAL(12,2) NOT NULL,
        `balance_after` DECIMAL(12,2) NOT NULL,
        `reference_type` ENUM('Supplier Delivery', 'Job Order Consumption', 'Manual Inventory Count') NOT NULL,
        `reference_id` INT UNSIGNED NULL,
        `remarks` TEXT NULL,
        `created_by` INT UNSIGNED NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_stock_movement_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_stock_movement_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: quotations
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `quotations`;
    CREATE TABLE `quotations` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `quotation_number` VARCHAR(50) NOT NULL UNIQUE,
        `customer_id` INT UNSIGNED NOT NULL,
        `inquiry_id` INT UNSIGNED NULL,
        `date_issued` DATE NOT NULL,
        `valid_until` DATE NOT NULL,
        `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `status` ENUM('Draft', 'Sent', 'Approved', 'Rejected', 'Expired') NOT NULL DEFAULT 'Draft',
        `terms_conditions` TEXT NULL,
        `created_by` INT UNSIGNED NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT `fk_quotation_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_quotation_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_quotation_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: quotation_items
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `quotation_items`;
    CREATE TABLE `quotation_items` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `quotation_id` INT UNSIGNED NOT NULL,
        `product_type` VARCHAR(100) NOT NULL,
        `item_description` VARCHAR(255) NOT NULL,
        `width` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        `height` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        `dimension_unit` VARCHAR(20) NOT NULL DEFAULT 'inches',
        `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
        `material_specs` TEXT NOT NULL,
        `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        CONSTRAINT `fk_qitems_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: orders
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `orders`;
    CREATE TABLE `orders` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `order_number` VARCHAR(50) NOT NULL UNIQUE,
        `customer_id` INT UNSIGNED NOT NULL,
        `quotation_id` INT UNSIGNED NULL,
        `order_date` DATE NOT NULL,
        `target_completion_date` DATE NULL,
        `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `order_status` ENUM('Pending', 'In Progress', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
        `payment_status` ENUM('Unpaid', 'Partial', 'Paid') NOT NULL DEFAULT 'Unpaid',
        `notes` TEXT NULL,
        `created_by` INT UNSIGNED NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_orders_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_orders_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
        INDEX `idx_order_status` (`order_status`),
        INDEX `idx_payment_status` (`payment_status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: order_items
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `order_items`;
    CREATE TABLE `order_items` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `order_id` INT UNSIGNED NOT NULL,
        `product_type` VARCHAR(100) NOT NULL,
        `item_description` VARCHAR(255) NOT NULL,
        `width` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        `height` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        `dimension_unit` VARCHAR(20) NOT NULL DEFAULT 'inches',
        `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
        `material_specs` TEXT NOT NULL,
        `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        CONSTRAINT `fk_oitems_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: order_required_materials (Bill of Materials estimated requirement)
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `order_required_materials`;
    CREATE TABLE `order_required_materials` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `order_id` INT UNSIGNED NOT NULL,
        `material_id` INT UNSIGNED NOT NULL,
        `estimated_qty` DECIMAL(12,2) NOT NULL,
        `notes` VARCHAR(255) NULL,
        CONSTRAINT `fk_orm_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_orm_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: job_orders
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `job_orders`;
    CREATE TABLE `job_orders` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `job_number` VARCHAR(50) NOT NULL UNIQUE,
        `order_id` INT UNSIGNED NOT NULL,
        `assigned_staff_id` INT UNSIGNED NOT NULL,
        `service_type` ENUM('Installation', 'Delivery', 'Shop Pickup') NOT NULL DEFAULT 'Installation',
        `fabrication_start_date` DATE NOT NULL,
        `fabrication_end_date` DATE NULL,
        `installation_delivery_date` DATE NOT NULL,
        `status` ENUM('Pending', 'Materials Ready', 'In Fabrication', 'Finishing', 'Ready for Install/Delivery', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
        `installation_address` TEXT NOT NULL,
        `completion_date` DATETIME NULL,
        `instructions` TEXT NULL,
        `created_by` INT UNSIGNED NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT `fk_jobs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_jobs_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_jobs_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
        INDEX `idx_job_status` (`status`),
        INDEX `idx_job_dates` (`installation_delivery_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: job_materials_used
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `job_materials_used`;
    CREATE TABLE `job_materials_used` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `job_order_id` INT UNSIGNED NOT NULL,
        `material_id` INT UNSIGNED NOT NULL,
        `quantity_used` DECIMAL(12,2) NOT NULL,
        `date_recorded` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `recorded_by` INT UNSIGNED NOT NULL,
        `is_deducted` TINYINT(1) NOT NULL DEFAULT 0,
        `notes` VARCHAR(255) NULL,
        CONSTRAINT `fk_jmu_job` FOREIGN KEY (`job_order_id`) REFERENCES `job_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_jmu_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_jmu_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: payments
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `payments`;
    CREATE TABLE `payments` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `payment_number` VARCHAR(50) NOT NULL UNIQUE,
        `order_id` INT UNSIGNED NOT NULL,
        `payment_date` DATE NOT NULL,
        `amount` DECIMAL(12,2) NOT NULL,
        `payment_method` ENUM('Cash', 'GCash', 'Bank Transfer', 'Check') NOT NULL DEFAULT 'Cash',
        `reference_number` VARCHAR(100) NULL,
        `payment_type` ENUM('Down Payment', 'Partial Payment', 'Full Payment', 'Balance Clearance') NOT NULL,
        `received_by` INT UNSIGNED NOT NULL,
        `remarks` TEXT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_payments_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ---------------------------------------------------------------------
    -- Table: activity_logs
    -- ---------------------------------------------------------------------
    DROP TABLE IF EXISTS `activity_logs`;
    CREATE TABLE `activity_logs` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT UNSIGNED NULL,
        `action` VARCHAR(100) NOT NULL,
        `details` TEXT NOT NULL,
        `ip_address` VARCHAR(45) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- Re-enable foreign key checks
    SET FOREIGN_KEY_CHECKS = 1;

    -- =====================================================================
    -- SEED DATA
    -- =====================================================================

    -- Roles
    INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
    (1, 'Owner/Manager', 'Full administrative authority, reports, settings and user management'),
    (2, 'Sales/Office Staff', 'Customer management, inquiries, quotations, orders, payments and scheduling'),
    (3, 'Fabrication/Installation Staff', 'View assigned jobs, update fabrication status, record materials consumed');

    -- Default Users
    -- Passwords:
    -- admin / admin123
    -- sales / sales123
    -- fabricator / staff123
    -- installer / staff123
    -- (Bcrypt hashes with automated hash-verifier compatibility in login)
    INSERT INTO `users` (`id`, `role_id`, `fullname`, `username`, `password`, `email`, `phone`, `status`) VALUES
    (1, 1, 'Russel V. Alcantara', 'admin', '$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1.', 'owner@russelsfabrication.com', '0917-111-2222', 'Active'),
    (2, 2, 'Maria Clara Santos', 'sales', '$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1.', 'sales@russelsfabrication.com', '0918-333-4444', 'Active'),
    (3, 3, 'Pedro Penduko', 'fabricator', '$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1.', 'pedro@russelsfabrication.com', '0920-555-6666', 'Active'),
    (4, 3, 'Juan Dela Cruz', 'installer', '$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1.', 'juan@russelsfabrication.com', '0922-777-8888', 'Active');

    -- Material Categories
    INSERT INTO `material_categories` (`id`, `category_name`, `description`) VALUES
    (1, 'Glass', 'Flat sheet glass, bronze, reflective, tempered and decorative mirror glass'),
    (2, 'Wood', 'Lumber, marine plywood, solid hardwood, molding and composite wood boards'),
    (3, 'Metal', 'Aluminum extrusions, tubular steel, angle bars, stainless steel tubes and flats'),
    (4, 'Hardware', 'Hinges, rollers, door locks, handles, expansion bolts, screws and rivets'),
    (5, 'Finishing', 'Wood stains, polyurethane, lacquers, automotive metal paints, glass sealant silicone');

    -- Suppliers (Digos City and Davao Region)
    INSERT INTO `suppliers` (`id`, `supplier_name`, `contact_person`, `contact_number`, `email`, `address`, `categories_supplied`, `status`) VALUES
    (1, 'Davao Central Glass Supply Inc.', 'Dennis Tan', '0917-234-5678', 'sales@davaoglass.com', 'Km. 7, Bangkal, Davao City', 'Glass, Hardware', 'Active'),
    (2, 'Digos Southern Lumber & Hardware', 'Alfonso Yu', '082-553-2411', 'southernlumber@digos.ph', 'Rizal Avenue, Digos City, Davao del Sur', 'Wood, Hardware', 'Active'),
    (3, 'Mindanao Steel & Metal Depot', 'Rowena Gomez', '0919-456-7890', 'orders@mindanaosteel.ph', 'McArthur Highway, Digos City', 'Metal, Hardware', 'Active'),
    (4, 'AluTech Systems & Extrusions', 'Kenji Uy', '0922-876-5432', 'kenji@alutech.com.ph', 'Lanang, Davao City', 'Metal, Hardware', 'Active'),
    (5, 'Pacific Pioneer Paints & Sealants', 'Liza Morales', '0915-321-6549', 'pacificpioneer@gmail.com', 'Estrada St., Digos City', 'Finishing, Hardware', 'Active');

    -- Materials (25 rich items across 5 categories)
    INSERT INTO `materials` (`id`, `category_id`, `supplier_id`, `material_code`, `material_name`, `unit`, `unit_cost`, `unit_price`, `quantity_on_hand`, `reorder_level`) VALUES
    -- Glass
    (1, 1, 1, 'MAT-GLS-001', '1/4" Clear Float Glass', 'sq.ft', 85.00, 130.00, 350.00, 50.00),
    (2, 1, 1, 'MAT-GLS-002', '1/4" Bronze Glass', 'sq.ft', 110.00, 165.00, 180.00, 40.00),
    (3, 1, 1, 'MAT-GLS-003', '1/4" Dark Bronze Reflective Glass', 'sq.ft', 145.00, 210.00, 120.00, 30.00),
    (4, 1, 1, 'MAT-GLS-004', '3/16" Clear Glass', 'sq.ft', 65.00, 95.00, 240.00, 50.00),
    (5, 1, 1, 'MAT-GLS-005', '1/4" Polished Edge Mirror Sheet', 'sq.ft', 125.00, 185.00, 95.00, 25.00),
    (6, 1, 1, 'MAT-GLS-006', '1/2" Tempered Safety Glass', 'sq.ft', 260.00, 380.00, 15.00, 20.00), -- Low stock alert!

    -- Wood
    (7, 2, 2, 'MAT-WOD-001', '3/4" Marine Plywood (4x8 ft)', 'sheets', 1250.00, 1650.00, 45.00, 15.00),
    (8, 2, 2, 'MAT-WOD-002', '1/2" Marine Plywood (4x8 ft)', 'sheets', 880.00, 1180.00, 38.00, 15.00),
    (9, 2, 2, 'MAT-WOD-003', '2" x 2" x 12 ft Good Lumber', 'pcs', 185.00, 260.00, 75.00, 25.00),
    (10, 2, 2, 'MAT-WOD-004', '2" x 4" x 12 ft Good Lumber', 'pcs', 360.00, 490.00, 52.00, 20.00),
    (11, 2, 2, 'MAT-WOD-005', 'Solid Narra/Mahogany Door Plank 2x8', 'linear ft', 140.00, 220.00, 8.00, 15.00), -- Low stock alert!

    -- Metal
    (12, 3, 3, 'MAT-MTL-001', '1" x 1" x 1.5mm Square Tubular Steel', 'pcs', 320.00, 450.00, 85.00, 20.00),
    (13, 3, 3, 'MAT-MTL-002', '1" x 2" x 1.5mm Rectangular Tubular Steel', 'pcs', 460.00, 640.00, 60.00, 20.00),
    (14, 3, 3, 'MAT-MTL-003', '12mm Solid Square Plain Bar', 'pcs', 280.00, 390.00, 90.00, 25.00),
    (15, 3, 3, 'MAT-MTL-004', '1.5" Stainless Steel Tube (304 grade)', 'pcs', 1150.00, 1550.00, 12.00, 15.00), -- Low stock alert!
    (16, 3, 4, 'MAT-MTL-005', 'Aluminum Sliding Frame Section 798 (Analok)', 'pcs', 680.00, 920.00, 42.00, 15.00),
    (17, 3, 4, 'MAT-MTL-006', 'Aluminum Tubular 1x4 (Powder Coated White)', 'pcs', 890.00, 1200.00, 28.00, 10.00),

    -- Hardware
    (18, 4, 1, 'MAT-HDW-001', 'Heavy Duty Sliding Glass Door Roller Set', 'set', 145.00, 220.00, 65.00, 15.00),
    (19, 4, 1, 'MAT-HDW-002', 'Crescent Window Lock (Analok)', 'pcs', 85.00, 130.00, 80.00, 20.00),
    (20, 4, 2, 'MAT-HDW-003', 'Soft-Close Concealed Cabinet Hinges', 'pair', 75.00, 120.00, 110.00, 30.00),
    (21, 4, 2, 'MAT-HDW-004', 'Stainless Cabinet Pull Handle 128mm', 'pcs', 55.00, 90.00, 95.00, 25.00),
    (22, 4, 3, 'MAT-HDW-005', 'Dynabolt Expansion Anchors 3/8 x 3"', 'pcs', 14.00, 25.00, 300.00, 50.00),

    -- Finishing
    (23, 5, 5, 'MAT-FIN-001', 'Clear Neutral Silicone Sealant (Cartridge)', 'tube', 135.00, 195.00, 85.00, 20.00),
    (24, 5, 5, 'MAT-FIN-002', 'Black Weatherproof Silicone Sealant', 'tube', 145.00, 210.00, 60.00, 15.00),
    (25, 5, 5, 'MAT-FIN-003', 'Epoxy Primer Gray with Catalyst', 'gallon', 780.00, 1050.00, 6.00, 10.00); -- Low stock alert!

    -- Customers (10 Digos City Clients across Homeowners, Contractors, Businesses)
    INSERT INTO `customers` (`id`, `customer_type`, `name`, `company_name`, `contact_number`, `email`, `address`) VALUES
    (1, 'Homeowner', 'Atty. Roberto Tan', NULL, '0917-888-1234', 'rtan.law@gmail.com', 'Purok 5, Brgy. Zone 1, Digos City'),
    (2, 'Contractor', 'Engr. Arnel Duterte', 'Duterte Builders & Dev Corp', '0919-456-1122', 'arnelduterte.build@yahoo.com', 'Estrada 1st, Brgy. Zone 2, Digos City'),
    (3, 'Business', 'Gaisano Grand Mall Tenant - Tea Time', 'Tea Time Digos Branch', '0922-333-8899', 'teatime.digos@gmail.com', 'Ground Floor Gaisano Grand Mall, Digos City'),
    (4, 'Homeowner', 'Dra. Carmela Sunga', NULL, '0918-999-4455', 'carmelasunga.md@gmail.com', 'San Agustin Village, Brgy. San Jose, Digos City'),
    (5, 'Contractor', 'Arch. Michael Angelo Yap', 'Apex Architecture & Interior Studio', '0917-555-7766', 'myap@apexstudio.ph', 'Cor. Rizal & Quezon Ave, Digos City'),
    (6, 'Business', 'Digos Doctors Clinic & Lab', 'Digos Medical Care Group', '082-553-9090', 'admin@digosdoctors.com', 'Roxas Extension, Brgy. Zone 3, Digos City'),
    (7, 'Homeowner', 'Capt. Ferdinand Cruz', NULL, '0920-111-9988', 'fcruz.pnp@gmail.com', 'Sunrise Homes Subd., Brgy. Tres de Mayo, Digos City'),
    (8, 'Business', 'Golden Harvest Bakery', 'Harvest Bake Corporation', '082-553-1288', 'goldenharvest@gmail.com', 'Magsaysay Street, Digos City'),
    (9, 'Homeowner', 'Elena Morales-Santos', NULL, '0927-444-2211', 'elena.morales@gmail.com', 'Purok Mangga, Brgy. Aplaya, Digos City'),
    (10, 'Contractor', 'Engr. Victoriano Ramos', 'VR Infrastructure & Metal Works', '0917-777-6655', 'vr_infra@gmail.com', 'National Highway, Brgy. Colorado, Digos City');

    -- Sample Inquiries
    INSERT INTO `inquiries` (`id`, `inquiry_number`, `customer_id`, `inquiry_date`, `product_type`, `design_notes`, `status`, `handled_by`) VALUES
    (1, 'INQ-2026-0001', 1, '2026-11-01', 'Sliding Glass Door', 'Front balcony sliding door 4 panels, bronze reflective glass with heavy-duty aluminum track.', 'Quoted', 2),
    (2, 'INQ-2026-0002', 2, '2026-11-03', 'Window Grills & Railings', 'Modern horizontal tubular metal security grills for 8 bedroom windows in residential project.', 'Quoted', 2),
    (3, 'INQ-2026-0003', 3, '2026-11-05', 'Commercial Glass Partition & Counter', 'Frameless tempered glass sneeze guard and transaction counter partition for cafe.', 'Quoted', 2),
    (4, 'INQ-2026-0004', 4, '2026-11-10', 'Kitchen Modular Cabinets', 'L-shaped hanging cabinets and base counter with soft-close hinges and marine ply body.', 'New', 2),
    (5, 'INQ-2026-0005', 8, '2026-11-12', 'Bakery Display Showcase Counter', 'Glass display showcase with mirror backing and tubular frame 6ft length.', 'New', 2);

    -- Sample Stock-In (Deliveries)
    INSERT INTO `stock_ins` (`id`, `reference_no`, `supplier_id`, `delivery_date`, `total_cost`, `remarks`, `received_by`) VALUES
    (1, 'STK-2026-0001', 1, '2026-10-25', 45000.00, 'Batch restock of 1/4 bronze glass & clear float sheets', 1),
    (2, 'STK-2026-0002', 4, '2026-10-28', 35000.00, 'Aluminum sliding profiles section 798 & accessories', 1);

    INSERT INTO `stock_in_items` (`id`, `stock_in_id`, `material_id`, `quantity`, `unit_cost`, `subtotal`) VALUES
    (1, 1, 1, 200.00, 85.00, 17000.00),
    (2, 1, 2, 150.00, 110.00, 16500.00),
    (3, 1, 23, 50.00, 135.00, 6750.00),
    (4, 2, 16, 30.00, 680.00, 20400.00),
    (5, 2, 18, 50.00, 145.00, 7250.00);

    -- Stock Movements initial log
    INSERT INTO `stock_movements` (`id`, `material_id`, `movement_type`, `quantity`, `balance_after`, `reference_type`, `reference_id`, `remarks`, `created_by`, `created_at`) VALUES
    (1, 1, 'Stock In', 200.00, 350.00, 'Supplier Delivery', 1, 'Supplier Delivery PO-8841', 1, '2026-10-25 10:30:00'),
    (2, 2, 'Stock In', 150.00, 180.00, 'Supplier Delivery', 1, 'Supplier Delivery PO-8841', 1, '2026-10-25 10:35:00'),
    (3, 16, 'Stock In', 30.00, 42.00, 'Supplier Delivery', 2, 'Supplier Delivery PO-9012', 1, '2026-10-28 14:15:00');

    -- Quotations
    INSERT INTO `quotations` (`id`, `quotation_number`, `customer_id`, `inquiry_id`, `date_issued`, `valid_until`, `subtotal`, `discount_amount`, `total_amount`, `status`, `terms_conditions`, `created_by`) VALUES
    (1, 'QT-2026-0001', 1, 1, '2026-11-02', '2026-12-02', 28500.00, 1000.00, 27500.00, 'Approved', '50% down payment required before fabrication. Balance upon installation. Free delivery within Digos City.', 2),
    (2, 'QT-2026-0002', 2, 2, '2026-11-04', '2026-12-04', 45000.00, 2000.00, 43000.00, 'Approved', 'Contractor payment term: 40% advance, 60% upon delivery to site. 1 year fabrication warranty.', 2),
    (3, 'QT-2026-0003', 3, 3, '2026-11-06', '2026-12-06', 18500.00, 500.00, 18000.00, 'Approved', '30 days price validity. Fabrication period: 5 working days.', 2),
    (4, 'QT-2026-0004', 5, NULL, '2026-11-08', '2026-12-08', 34000.00, 0.00, 34000.00, 'Sent', 'Stairway stainless railings grade 304 with glass balustrade.', 2),
    (5, 'QT-2026-0005', 7, NULL, '2026-11-10', '2026-12-10', 12500.00, 0.00, 12500.00, 'Draft', 'Vanity beveled mirrors 2 sets for master bathroom.', 2);

    -- Quotation Items
    INSERT INTO `quotation_items` (`id`, `quotation_id`, `product_type`, `item_description`, `width`, `height`, `dimension_unit`, `quantity`, `material_specs`, `unit_price`, `subtotal`) VALUES
    (1, 1, 'Sliding Glass Door', '4-Panel Sliding Patio Door', 120.00, 84.00, 'inches', 1, '1/4" Bronze Glass, Analok Aluminum Frame 798, Heavy Rollers', 28500.00, 28500.00),
    (2, 2, 'Metal Window Grills', 'Modern Horizontal Security Grills', 48.00, 60.00, 'inches', 6, '1"x1" tubular frame, 12mm solid square bars, epoxy primer finish', 5500.00, 33000.00),
    (3, 2, 'Metal Gate Panel', 'Side Pedestrian Gate with Deadbolt Lock', 36.00, 84.00, 'inches', 1, 'Tubular frame with flat bar wood-finish accents', 12000.00, 12000.00),
    (4, 3, 'Glass Counter Partition', 'Commercial Glass Barrier & Counter Screen', 96.00, 36.00, 'inches', 1, '1/2" Tempered clear glass with stainless steel standoff clamps', 18500.00, 18500.00),
    (5, 4, 'Stair Railing', 'Stainless 304 Railing with Glass Clamps', 144.00, 36.00, 'inches', 1, '1.5" Stainless tube top rail, 1/4" tempered glass insert', 34000.00, 34000.00),
    (6, 5, 'Vanity Mirrors', 'Beveled Polished Vanity Mirror', 36.00, 48.00, 'inches', 2, '1/4" Polished beveled edge mirror with marine ply backing', 6250.00, 12500.00);

    -- Orders (5 Realistic Orders converted from quotations or direct)
    INSERT INTO `orders` (`id`, `order_number`, `customer_id`, `quotation_id`, `order_date`, `target_completion_date`, `total_amount`, `amount_paid`, `balance`, `order_status`, `payment_status`, `notes`, `created_by`) VALUES
    (1, 'ORD-2026-0001', 1, 1, '2026-11-03', '2026-11-15', 27500.00, 27500.00, 0.00, 'Completed', 'Paid', 'Balcony sliding door installed and fully accepted by owner.', 2),
    (2, 'ORD-2026-0002', 2, 2, '2026-11-05', '2026-11-20', 43000.00, 20000.00, 23000.00, 'In Progress', 'Partial', 'Grills in welding stage; target installation next week.', 2),
    (3, 'ORD-2026-0003', 3, 3, '2026-11-07', '2026-11-17', 18000.00, 10000.00, 8000.00, 'Ready', 'Partial', 'Tempered glass ready for delivery to Gaisano Grand Mall.', 2),
    (4, 'ORD-2026-0004', 4, NULL, '2026-11-11', '2026-11-25', 38000.00, 15000.00, 23000.00, 'Pending', 'Partial', 'Kitchen modular cabinets with quartz top preparation.', 2),
    (5, 'ORD-2026-0005', 6, NULL, '2026-11-13', '2026-11-28', 16500.00, 0.00, 16500.00, 'Pending', 'Unpaid', 'Clinic aluminum fixed glass partitions and sliding pass-through.', 2);

    -- Order Items
    INSERT INTO `order_items` (`id`, `order_id`, `product_type`, `item_description`, `width`, `height`, `dimension_unit`, `quantity`, `material_specs`, `unit_price`, `subtotal`) VALUES
    (1, 1, 'Sliding Glass Door', '4-Panel Sliding Patio Door', 120.00, 84.00, 'inches', 1, '1/4" Bronze Glass, Analok Aluminum Frame 798, Heavy Rollers', 27500.00, 27500.00),
    (2, 2, 'Metal Window Grills', 'Modern Horizontal Security Grills', 48.00, 60.00, 'inches', 6, '1"x1" tubular frame, 12mm solid square bars, epoxy primer finish', 5500.00, 31000.00),
    (3, 2, 'Metal Gate Panel', 'Side Pedestrian Gate with Deadbolt Lock', 36.00, 84.00, 'inches', 1, 'Tubular frame with flat bar wood-finish accents', 12000.00, 12000.00),
    (4, 3, 'Glass Counter Partition', 'Commercial Glass Barrier & Counter Screen', 96.00, 36.00, 'inches', 1, '1/2" Tempered clear glass with stainless steel standoff clamps', 18000.00, 18000.00),
    (5, 4, 'Kitchen Modular Cabinet', 'L-Shaped Hanging & Base Cabinets', 120.00, 32.00, 'inches', 1, '3/4" Marine plywood body, soft-close hinges, stainless pull handles', 38000.00, 38000.00),
    (6, 5, 'Clinic Glass Partition', 'Fixed Glass Partition with Pass-Through Slider', 72.00, 84.00, 'inches', 1, '1/4" Clear glass, white powder-coated aluminum frame', 16500.00, 16500.00);

    -- Bill of Materials estimated requirements
    INSERT INTO `order_required_materials` (`id`, `order_id`, `material_id`, `estimated_qty`, `notes`) VALUES
    (1, 1, 2, 70.00, '70 sq.ft 1/4 bronze glass'),
    (2, 1, 16, 4.00, '4 lengths aluminum 798 frame'),
    (3, 1, 18, 2.00, '2 roller sets'),
    (4, 2, 12, 12.00, '12 pcs tubular steel 1x1'),
    (5, 2, 14, 16.00, '16 pcs solid 12mm square bar');

    -- Job Orders (5 Job Orders with varying statuses)
    INSERT INTO `job_orders` (`id`, `job_number`, `order_id`, `assigned_staff_id`, `service_type`, `fabrication_start_date`, `fabrication_end_date`, `installation_delivery_date`, `status`, `installation_address`, `completion_date`, `instructions`, `created_by`) VALUES
    (1, 'JOB-2026-0001', 1, 3, 'Installation', '2026-11-04', '2026-11-08', '2026-11-10', 'Completed', 'Purok 5, Brgy. Zone 1, Digos City (Atty. Tan Residence)', '2026-11-10 16:30:00', 'Check level of balcony floor before installing base guide track.', 2),
    (2, 'JOB-2026-0002', 2, 3, 'Delivery', '2026-11-06', '2026-11-18', '2026-11-20', 'In Fabrication', 'Estrada 1st, Brgy. Zone 2, Digos City (Duterte Site)', NULL, 'Apply 2 coats epoxy gray primer before transport.', 2),
    (3, 'JOB-2026-0003', 3, 4, 'Installation', '2026-11-08', '2026-11-14', '2026-11-16', 'Ready for Install/Delivery', 'Tea Time, Ground Floor Gaisano Grand Mall Digos', NULL, 'Mall admin night work permit required. Bring rubber mallet and safety clamps.', 2),
    (4, 'JOB-2026-0004', 4, 3, 'Installation', '2026-11-12', '2026-11-22', '2026-11-25', 'Materials Ready', 'San Agustin Village, Brgy. San Jose, Digos City', NULL, 'Verify kitchen plumbing and gas line provisions with client.', 2),
    (5, 'JOB-2026-0005', 5, 4, 'Installation', '2026-11-14', '2026-11-26', '2026-11-28', 'Pending', 'Roxas Extension, Brgy. Zone 3, Digos City (Clinic)', NULL, 'Fabrication awaiting initial customer down payment verification.', 2);

    -- Job Materials Used (Actual shop floor usage)
    INSERT INTO `job_materials_used` (`id`, `job_order_id`, `material_id`, `quantity_used`, `date_recorded`, `recorded_by`, `is_deducted`, `notes`) VALUES
    (1, 1, 2, 70.00, '2026-11-07 15:00:00', 3, 1, 'Glass panels cut and fitted into frames'),
    (2, 1, 16, 4.00, '2026-11-07 15:10:00', 3, 1, 'Aluminum profile sections cut to size 120x84'),
    (3, 1, 18, 2.00, '2026-11-07 15:15:00', 3, 1, 'Roller sets assembled'),
    (4, 1, 23, 2.00, '2026-11-07 15:20:00', 3, 1, 'Silicone perimeter glazing'),
    (5, 2, 12, 12.00, '2026-11-12 11:00:00', 3, 0, 'Frame cutting and tack welding in progress'),
    (6, 2, 14, 16.00, '2026-11-12 11:30:00', 3, 0, 'Grill bars cut');

    -- Payments & Official Receipts
    INSERT INTO `payments` (`id`, `payment_number`, `order_id`, `payment_date`, `amount`, `payment_method`, `reference_number`, `payment_type`, `received_by`, `remarks`) VALUES
    (1, 'OR-2026-0001', 1, '2026-11-03', 15000.00, 'GCash', 'GC-8912340192', 'Down Payment', 2, 'Initial 50%+ advance for sliding glass door fabrication'),
    (2, 'OR-2026-0002', 1, '2026-11-10', 12500.00, 'Cash', NULL, 'Balance Clearance', 2, 'Final balance settled upon complete installation and turnover'),
    (3, 'OR-2026-0003', 2, '2026-11-05', 20000.00, 'Bank Transfer', 'BDO-TRX-771239', 'Down Payment', 2, 'Mobilization down payment for metal grills project'),
    (4, 'OR-2026-0004', 3, '2026-11-07', 10000.00, 'GCash', 'GC-4458921100', 'Down Payment', 2, 'Deposit for Gaisano Grand Mall glass divider'),
    (5, 'OR-2026-0005', 4, '2026-11-11', 15000.00, 'Cash', NULL, 'Down Payment', 2, 'Down payment for kitchen modular cabinets');

    -- Activity Logs
    INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
    (1, 1, 'SYSTEM_INIT', 'Database schema initialized with Digos City seed dataset', '127.0.0.1', '2026-11-01 08:00:00'),
    (2, 2, 'CREATE_ORDER', 'Created confirmed order ORD-2026-0001 from quotation QT-2026-0001', '127.0.0.1', '2026-11-03 10:15:00'),
    (3, 2, 'RECORD_PAYMENT', 'Recorded down payment OR-2026-0001 of PHP 15,000 for ORD-2026-0001', '127.0.0.1', '2026-11-03 10:20:00'),
    (4, 3, 'JOB_STATUS_CHANGE', 'Job order JOB-2026-0001 changed to Completed; inventory stock deducted', '127.0.0.1', '2026-11-10 16:35:00');
