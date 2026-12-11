-- =====================================================================
-- Migration: Philippine PayMongo & Split-Billing Support
-- Safe, additive migration for `orders` and `payments`
-- =====================================================================

ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `signed_at` DATETIME NULL AFTER `target_completion_date`;

ALTER TABLE `payments`
    MODIFY COLUMN `payment_method` ENUM(
        'Cash', 'GCash', 'Bank Transfer', 'Check',
        'QR Ph', 'PayMaya', 'Card', 'DOB'
    ) NOT NULL DEFAULT 'Cash',
    ADD COLUMN IF NOT EXISTS `payment_channel` ENUM('paymongo_online', 'manual_pos') NOT NULL DEFAULT 'manual_pos' AFTER `payment_type`,
    ADD COLUMN IF NOT EXISTS `paymongo_checkout_id` VARCHAR(100) NULL AFTER `payment_channel`,
    ADD COLUMN IF NOT EXISTS `paymongo_payment_id` VARCHAR(100) NULL AFTER `paymongo_checkout_id`,
    ADD COLUMN IF NOT EXISTS `or_number` VARCHAR(100) NULL AFTER `reference_number`,
    ADD COLUMN IF NOT EXISTS `status` ENUM('pending', 'paid', 'failed', 'expired') NOT NULL DEFAULT 'paid' AFTER `or_number`,
    ADD COLUMN IF NOT EXISTS `paid_at` DATETIME NULL AFTER `status`,
    ADD UNIQUE KEY `uq_paymongo_checkout_id` (`paymongo_checkout_id`);

CREATE TABLE IF NOT EXISTS `job_status_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `job_order_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(50) NOT NULL,
    `changed_by` INT UNSIGNED NULL,
    `remarks` TEXT NULL,
    `changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_jsl_job` FOREIGN KEY (`job_order_id`) REFERENCES `job_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_jsl_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
