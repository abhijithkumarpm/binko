-- Enhanced IT Ticketing System Database Schema
-- Run this to update your database

USE `website_training`;

-- Update existing tickets table with new fields
ALTER TABLE `tickets` MODIFY COLUMN `status` ENUM('Open', 'In Progress', 'Pending Vendor', 'Resolved', 'Closed') DEFAULT 'Open';

-- Add new columns if they don't exist
ALTER TABLE `tickets` ADD COLUMN `category` VARCHAR(50) DEFAULT 'General' AFTER `user_id`;
ALTER TABLE `tickets` ADD COLUMN `severity` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium' AFTER `priority`;
ALTER TABLE `tickets` ADD COLUMN `assigned_to` INT DEFAULT NULL AFTER `severity`;
ALTER TABLE `tickets` ADD COLUMN `resolution_time` DATETIME DEFAULT NULL AFTER `updated_at`;

-- Create Status History table
CREATE TABLE IF NOT EXISTS `ticket_status_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,
    `old_status` VARCHAR(50) DEFAULT NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `changed_by` INT NOT NULL,
    `changed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `notes` TEXT,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Create Enhanced Chat Messages table (if not exists)
DROP TABLE IF EXISTS `ticket_messages`;
CREATE TABLE IF NOT EXISTS `ticket_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,
    `sender_id` INT NOT NULL,
    `message` TEXT NOT NULL,
    `message_type` ENUM('text', 'system', 'status_update') DEFAULT 'text',
    `is_read` BOOLEAN DEFAULT FALSE,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX idx_ticket (ticket_id),
    INDEX idx_sender (sender_id),
    INDEX idx_created (created_at)
);

-- Create Ticket Attachments table
CREATE TABLE IF NOT EXISTS `ticket_attachments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,
    `uploaded_by` INT NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_type` VARCHAR(50),
    `file_size` INT,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Add indexes for better performance
CREATE INDEX idx_ticket_user ON `tickets`(`user_id`);
CREATE INDEX idx_ticket_assigned ON `tickets`(`assigned_to`);
CREATE INDEX idx_ticket_status ON `tickets`(`status`);
CREATE INDEX idx_ticket_created ON `tickets`(`created_at`);
