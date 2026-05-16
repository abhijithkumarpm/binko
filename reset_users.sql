-- Reset Users Table - Delete all users and create new admin
USE `website_training`;

-- Delete all existing users
DELETE FROM users;

-- Reset auto-increment
ALTER TABLE users AUTO_INCREMENT = 1;

-- Insert new admin user
-- Username: admin
-- Password: Admin@2024
INSERT INTO users (user_id, username, password, first_name, last_name, email, role) VALUES
('ADM001', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User', 'admin@codingpartner.com', 'admin');

-- Verify the new user was created
SELECT id, user_id, username, first_name, last_name, email, role FROM users;