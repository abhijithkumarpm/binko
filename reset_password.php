<?php
$username = isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : '';
$email = isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : '';

// Database connection
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = '';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Check if username and email match
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetchColumn() > 0) {
            $message = "A reset link has been sent to your email.";
            $success = true;
            // In a real app, send email here
        } else {
            $message = "No account found with that username and email.";
        }
    } catch (\PDOException $e) {
        $message = "Database error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Requested | Coding Partner Studio</title>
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
            max-width: 420px;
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
            <h2><?php echo $success ? 'Reset Request Sent' : 'Reset Request Failed'; ?></h2>
            <p><?php echo htmlspecialchars($message); ?></p>
            <div class="message-actions">
                <a href="login.html">Back to Login</a>
                <a href="index.html">Home</a>
            </div>
        </div>
    </div>
</body>
</html>
