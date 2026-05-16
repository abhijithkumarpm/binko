<?php
session_start();

if (!isset($_SESSION['user_id'])) {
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

    $ticketId = $_POST['ticket_id'] ?? null;
    $message = trim($_POST['message'] ?? '');
    $userId = $_SESSION['user_id'];

    if (!$ticketId || empty($message)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID and message are required']);
        exit;
    }

    // Verify user can access this ticket
    $stmt = $pdo->prepare('SELECT user_id FROM tickets WHERE id = ?');
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket || ($_SESSION['role'] !== 'admin' && $ticket['user_id'] != $userId)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    try {
        $stmtInsert = $pdo->prepare('INSERT INTO ticket_messages (ticket_id, sender_id, message) VALUES (?, ?, ?)');
        $stmtInsert->execute([$ticketId, $userId, $message]);
        
        echo json_encode(['success' => true]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>