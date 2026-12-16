-- =====================================================================
-- Migration: Panelist Revisions — Separate Owner, Secretary, Cashier Roles
-- =====================================================================

UPDATE `roles`
SET `role_name` = 'Secretary',
    `description` = 'Front-office operations: customers, inquiries, quotations, orders, job scheduling, inventory, and operational reports'
WHERE `id` = 2;

INSERT INTO `roles` (`id`, `role_name`, `description`)
VALUES (4, 'Cashier', 'Financial collections: payments, Official Receipt cross-referencing, PayMongo split-billing, and sales/receivables reports')
ON DUPLICATE KEY UPDATE
    `role_name` = VALUES(`role_name`),
    `description` = VALUES(`description`);

-- Add dedicated secretary & cashier accounts (keep existing admin/sales/fabricator/installer intact)
INSERT INTO `users` (`role_id`, `fullname`, `username`, `password`, `email`, `phone`, `status`)
SELECT 2, 'Analou Sanoria (Secretary)', 'secretary', '$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1.', 'secretary@russelsfabrication.com', '0918-333-4445', 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `username` = 'secretary');

INSERT INTO `users` (`role_id`, `fullname`, `username`, `password`, `email`, `phone`, `status`)
SELECT 4, 'Grace Bautista (Cashier)', 'cashier', '$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1.', 'cashier@russelsfabrication.com', '0919-555-7788', 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `username` = 'cashier');
