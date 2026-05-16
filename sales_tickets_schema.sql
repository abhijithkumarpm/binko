-- Sales Support Ticketing System Database Schema
USE `website_training`;

-- Create sales_tickets table
CREATE TABLE IF NOT EXISTS `sales_tickets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `priority` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
  `type` ENUM('Quote Request', 'Product Inquiry', 'Pricing', 'Order Issue', 'Refund', 'Other') DEFAULT 'Other',
  `status` ENUM('Open', 'In Progress', 'Pending', 'Resolved', 'Closed', 'Escalated') DEFAULT 'Open',
  `customer_name` VARCHAR(255),
  `customer_email` VARCHAR(255),
  `customer_phone` VARCHAR(50),
  `order_value` DECIMAL(10,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_priority` (`priority`),
  KEY `idx_type` (`type`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample sales tickets
INSERT INTO `sales_tickets` (`user_id`, `title`, `description`, `priority`, `type`, `status`, `customer_name`, `customer_email`, `customer_phone`, `order_value`) VALUES
(1, 'Quote Request - Enterprise Package', 'Customer requesting quote for 50-user enterprise package with premium support.', 'High', 'Quote Request', 'Open', 'John Smith', 'john.smith@company.com', '+1-555-0123', 25000.00),
(1, 'Product Inquiry - API Integration', 'Questions about API integration capabilities for custom CRM system.', 'Medium', 'Product Inquiry', 'In Progress', 'Sarah Johnson', 'sarah.j@techcorp.com', '+1-555-0124', 0.00),
(1, 'Pricing Discount Request', 'Bulk order discount inquiry for 100+ licenses.', 'High', 'Pricing', 'Pending', 'Mike Wilson', 'mike.w@bigcorp.com', '+1-555-0125', 50000.00),
(1, 'Order #12345 - Missing Items', 'Customer reports missing items from recent order.', 'Critical', 'Order Issue', 'Open', 'Emily Davis', 'emily.d@startup.io', '+1-555-0126', 2500.00),
(1, 'Refund Request - Duplicate Payment', 'Customer was charged twice for the same order.', 'High', 'Refund', 'Resolved', 'David Brown', 'david.b@enterprise.com', '+1-555-0127', 1200.00);

-- Verify the table was created
SELECT 'Sales Tickets table created successfully!' AS message;
SELECT COUNT(*) AS total_sales_tickets FROM sales_tickets;