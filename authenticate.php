<?php
session_start();

// Database connection credentials
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = ''; // Leave blank if using default XAMPP settings

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Prepare and execute query to fetch the user
    $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify user exists and password is correct
    if ($userRecord && password_verify($password, $userRecord['password'])) {
        $_SESSION['user_id'] = $userRecord['id'];
        $_SESSION['role'] = $userRecord['role'];

        // Redirect based on user role
        if ($userRecord['role'] === 'admin') {
            header('Location: admin_dashboard.php');
        } else {
            header('Location: user_dashboard.php');
        }
        exit;
    } else {
        header('Location: login.html?error=invalid');
        exit;
    }
}
?>