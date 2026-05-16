<?php
$firstName = isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name'], ENT_QUOTES, 'UTF-8') : '';
$lastName = isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name'], ENT_QUOTES, 'UTF-8') : '';
$email = isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : '';
$username = isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : '';
$userId = isset($_POST['user_id']) ? htmlspecialchars($_POST['user_id'], ENT_QUOTES, 'UTF-8') : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$role = isset($_POST['role']) ? htmlspecialchars($_POST['role'], ENT_QUOTES, 'UTF-8') : 'ticket_user';

// Database connection
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if username, email, or user_id already exists
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ? OR user_id = ?');
    $stmt->execute([$username, $email, $userId]);
    if ($stmt->fetchColumn() > 0) {
        die("Error: Username, Email, or User ID already exists.");
    }

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user with role
    $stmt = $pdo->prepare('INSERT INTO users (user_id, username, password, first_name, last_name, email, role) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $username, $hashedPassword, $firstName, $lastName, $email, $role]);

} catch (\PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Created | Coding Partner Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .message-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            z-index: 10;
        }
        .message-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 40px;
            max-width: 460px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        .message-card h2 {
            margin-bottom: 16px;
            font-size: 2rem;
            background: linear-gradient(to right, var(--text-main), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .message-card p {
            color: var(--text-muted);
            margin-bottom: 25px;
            line-height: 1.6;
        }
        .message-actions a {
            display: inline-block;
            margin: 8px 10px;
            color: white;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 12px 24px;
            border-radius: 999px;
            text-decoration: none;
            transition: transform 0.3s ease;
        }
        .message-actions a:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
    <div class="bg-shape bg-shape-1"></div>
    <div class="bg-shape bg-shape-2"></div>

    <div class="message-container">
        <div class="message-card fade-in-up">
            <h2>Account Created Successfully</h2>
            <p>Welcome, <strong><?php echo $firstName ? "$firstName $lastName" : ($username ?: 'new user'); ?></strong>!</p>
            <p>Your account identifier is <strong><?php echo $userId ?: 'N/A'; ?></strong> and we have sent confirmation to <strong><?php echo $email ?: 'your email'; ?></strong>.</p>
            <div class="message-actions">
                <a href="login.html">Go to Login</a>
                <a href="index.html">Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>
