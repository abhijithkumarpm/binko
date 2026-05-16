<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ticket_user') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = 'localhost';
    $db   = 'website_training';
    $user = 'root';
    $pass = '';

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $description = trim($_POST['description'] ?? '');
    $userId = $_SESSION['user_id'];

    if (empty($title) || empty($description)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Title and description are required']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO tickets (user_id, title, description, priority) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $title, $description, $priority]);
        echo json_encode(['success' => true, 'message' => 'Ticket created successfully!']);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create ticket']);
    }
}
?>