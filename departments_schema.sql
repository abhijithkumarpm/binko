-- Department Support Ticketing System Database Schema
USE `website_training`;

-- HR (Human Resources) Tickets Table
CREATE TABLE IF NOT EXISTS `hr_tickets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `priority` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
  `type` ENUM('Recruitment', 'Onboarding', 'Leave Request', 'Payroll', 'Training', 'Complaint', 'Policy', 'Other') DEFAULT 'Other',
  `status` ENUM('Open', 'In Progress', 'Pending', 'Resolved', 'Closed', 'Escalated') DEFAULT 'Open',
  `employee_name` VARCHAR(255),
  `employee_id` VARCHAR(50),
  `department` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FMCG Inventory Tickets Table
CREATE TABLE IF NOT EXISTS `fmcg_tickets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `priority` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
  `type` ENUM('Stock Alert', 'Expiry', 'Damaged', 'Transfer', 'Audit', 'Reorder', 'Other') DEFAULT 'Other',
  `status` ENUM('Open', 'In Progress', 'Pending', 'Resolved', 'Closed', 'Escalated') DEFAULT 'Open',
  `product_name` VARCHAR(255),
  `sku` VARCHAR(100),
  `quantity` INT(11) DEFAULT 0,
  `warehouse_location` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase Tickets Table
CREATE TABLE IF NOT EXISTS `purchase_tickets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `priority` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
  `type` ENUM('New PO', 'Vendor Issue', 'Invoice Dispute', 'Delivery Delay', 'Quality Issue', 'Contract', 'Other') DEFAULT 'Other',
  `status` ENUM('Open', 'In Progress', 'Pending', 'Resolved', 'Closed', 'Escalated') DEFAULT 'Open',
  `vendor_name` VARCHAR(255),
  `po_number` VARCHAR(50),
  `amount` DECIMAL(10,2) DEFAULT 0.00,
  `expected_date` DATE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample HR tickets
INSERT INTO `hr_tickets` (`user_id`, `title`, `description`, `priority`, `type`, `status`, `employee_name`, `employee_id`, `department`) VALUES
(1, 'New Hire Onboarding - John Smith', 'Complete onboarding process for new Marketing Manager starting Monday.', 'High', 'Onboarding', 'In Progress', 'John Smith', 'EMP-001', 'Marketing'),
(1, 'Annual Leave Request', 'Request for 5 days annual leave from Dec 20-24.', 'Medium', 'Leave Request', 'Pending', 'Sarah Johnson', 'EMP-002', 'Sales'),
(1, 'Payroll Discrepancy', 'Salary amount received does not match expected amount for November.', 'High', 'Payroll', 'Open', 'Mike Wilson', 'EMP-003', 'IT'),
(1, 'Training Request - Leadership', 'Request to attend leadership training workshop next quarter.', 'Low', 'Training', 'Open', 'Emily Davis', 'EMP-004', 'HR');

-- Insert sample FMCG tickets
INSERT INTO `fmcg_tickets` (`user_id`, `title`, `description`, `priority`, `type`, `status`, `product_name`, `sku`, `quantity`, `warehouse_location`) VALUES
(1, 'Low Stock Alert - Hand Soap', 'Stock level below reorder point. Current: 150 units.', 'High', 'Stock Alert', 'Open', 'Hand Soap 500ml', 'HS-500', 150, 'Warehouse A'),
(1, 'Expiry Alert - Face Cream', 'Batch #FC2024 expires in 30 days. 200 units affected.', 'Medium', 'Expiry', 'Open', 'Face Cream 50g', 'FC-050', 200, 'Warehouse B'),
(1, 'Damaged Goods Report', '15 units of Shampoo damaged during transit. Need replacement.', 'High', 'Damaged', 'In Progress', 'Shampoo 750ml', 'SH-750', 15, 'Warehouse A'),
(1, 'Stock Transfer Request', 'Transfer 500 units from Warehouse A to Warehouse C.', 'Medium', 'Transfer', 'Pending', 'Body Lotion 250ml', 'BL-250', 500, 'Warehouse A');

-- Insert sample Purchase tickets
INSERT INTO `purchase_tickets` (`user_id`, `title`, `description`, `priority`, `type`, `status`, `vendor_name`, `po_number`, `amount`, `expected_date`) VALUES
(1, 'New PO - Office Supplies', 'Quarterly office supplies order from preferred vendor.', 'Medium', 'New PO', 'Open', 'OfficeMax Solutions', 'PO-2024-001', 5000.00, '2024-12-15'),
(1, 'Delivery Delay - IT Equipment', 'Server equipment delivery delayed by 2 weeks. Need update.', 'High', 'Delivery Delay', 'In Progress', 'TechWorld Inc', 'PO-2024-002', 25000.00, '2024-12-01'),
(1, 'Invoice Dispute - Cleaning Supplies', 'Invoice #INV-789 shows incorrect quantity. Billed 100, received 80.', 'Medium', 'Invoice Dispute', 'Open', 'CleanPro Supplies', 'PO-2024-003', 1200.00, '2024-11-30'),
(1, 'Vendor Quality Issue', 'Last shipment of packaging materials had 20% defect rate.', 'Critical', 'Quality Issue', 'Escalated', 'PackagePlus Co', 'PO-2024-004', 3500.00, '2024-11-25');

-- Verify tables created
SELECT 'Department tables created successfully!' AS message;
SELECT 'hr_tickets' AS table_name, COUNT(*) AS record_count FROM hr_tickets
UNION ALL
SELECT 'fmcg_tickets', COUNT(*) FROM fmcg_tickets
UNION ALL
SELECT 'purchase_tickets', COUNT(*) FROM purchase_tickets;