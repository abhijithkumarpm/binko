<?php
session_start();

// Database connection credentials
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = ''; // Leave blank if using default XAMPP settings

try {
    // Connect without dbname first to create it if missing
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Auto-create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    $pdo->exec("USE `$db`");
    
    // Ensure users table exists so login won't crash
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` VARCHAR(50) NULL UNIQUE,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `first_name` VARCHAR(50) NOT NULL,
        `last_name` VARCHAR(50) NOT NULL,
        `email` VARCHAR(100) NOT NULL UNIQUE,
        `role` VARCHAR(50) DEFAULT 'ticket_user',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert default admin if missing
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('password', PASSWORD_BCRYPT);
        $pdo->exec("INSERT INTO users (username, password, first_name, last_name, email, role) VALUES ('admin', '$hashedPassword', 'Admin', 'User', 'admin@example.com', 'admin')");
    }
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "<br><br>Make sure MySQL is running in XAMPP Control Panel.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Prepare and execute query to fetch the user
    $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify user exists and password is correct
    if ($userRecord && password_verify($password, $userRecord['password'])) {
        $_SESSION['user_id'] = $userRecord['id'];
        $_SESSION['role'] = $userRecord['role'];
        
        session_write_close(); // Ensure session data is saved before redirecting

        // Redirect based on user role
        if ($userRecord['role'] === 'admin') {
            header('Location: admin_dashboard.php');
        } elseif ($userRecord['role'] === 'ticket_user') {
            header('Location: it_ticketing.php');
        } else {
            header('Location: user_dashboard.php');
        }
        exit;
    } else {
        header('Location: login.html?error=invalid&user=' . urlencode($username));
        exit;
    }
}
?>