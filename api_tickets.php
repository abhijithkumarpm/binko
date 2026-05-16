<?php
/**
 * IT Ticketing System - API Endpoints
 * Handles: Ticket management, Status updates, Chat messages, Real-time notifications
 */

header('Content-Type: application/json');
session_start();

// Database connection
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

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'user';

// GET USER INFO
function getUserInfo($pdo, $userId) {
    $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, role FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// CREATE NEW TICKET
if ($action === 'create_ticket' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $severity = $_POST['severity'] ?? 'Medium';
    $priority = $_POST['priority'] ?? 'Medium';

    if (empty($title) || empty($description) || empty($category)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    try {
        $ticket_id = 'TICKET-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
        
        $stmt = $pdo->prepare('
            INSERT INTO tickets (user_id, title, description, category, severity, priority, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $title, $description, $category, $severity, $priority, 'Open']);
        
        $ticketDbId = $pdo->lastInsertId();
        
        // Log initial system message
        $systemMsg = "Ticket created by " . getUserInfo($pdo, $userId)['first_name'];
        $stmt = $pdo->prepare('
            INSERT INTO ticket_messages (ticket_id, sender_id, message, message_type)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$ticketDbId, $userId, $systemMsg, 'system']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Ticket created successfully',
            'ticket_id' => $ticketDbId,
            'ticket_number' => $ticket_id
        ]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error creating ticket: ' . $e->getMessage()]);
    }
    exit;
}

// GET TICKET DETAILS
if ($action === 'get_ticket' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $ticketId = $_GET['ticket_id'] ?? null;
    
    if (!$ticketId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID required']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('
            SELECT t.*, u.first_name, u.last_name, u.email,
                   COALESCE(admin.first_name, "Unassigned") as assigned_admin_name
            FROM tickets t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN users admin ON t.assigned_to = admin.id
            WHERE t.id = ?
        ');
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ticket not found']);
            exit;
        }

        // Check access: user can view own tickets, admins can view all
        if ($userRole !== 'admin' && $ticket['user_id'] != $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        echo json_encode(['success' => true, 'ticket' => $ticket]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching ticket']);
    }
    exit;
}

// GET ALL TICKETS (for admin dashboard)
if ($action === 'get_tickets' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($userRole !== 'admin' && $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }

    try {
        $status = $_GET['status'] ?? null;
        $severity = $_GET['severity'] ?? null;
        $searchTerm = $_GET['search'] ?? null;

        $query = '
            SELECT t.*, u.first_name, u.last_name, u.email,
                   COALESCE(admin.first_name, "Unassigned") as assigned_admin_name,
                   COUNT(m.id) as message_count
            FROM tickets t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN users admin ON t.assigned_to = admin.id
            LEFT JOIN ticket_messages m ON t.id = m.ticket_id
            WHERE 1=1
        ';

        $params = [];

        if ($status) {
            $query .= ' AND t.status = ?';
            $params[] = $status;
        }

        if ($severity) {
            $query .= ' AND t.severity = ?';
            $params[] = $severity;
        }

        if ($searchTerm) {
            $query .= ' AND (t.title LIKE ? OR t.description LIKE ? OR u.email LIKE ?)';
            $searchTerm = '%' . $searchTerm . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $query .= ' GROUP BY t.id ORDER BY t.created_at DESC';

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'tickets' => $tickets, 'count' => count($tickets)]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching tickets']);
    }
    exit;
}

// UPDATE TICKET STATUS (admin only)
if ($action === 'update_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($userRole !== 'admin' && $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admins can update status']);
        exit;
    }

    $ticketId = $_POST['ticket_id'] ?? null;
    $newStatus = $_POST['status'] ?? null;
    $notes = trim($_POST['notes'] ?? '');

    if (!$ticketId || !$newStatus) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID and status required']);
        exit;
    }

    try {
        // Get current status
        $stmt = $pdo->prepare('SELECT status FROM tickets WHERE id = ?');
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ticket not found']);
            exit;
        }

        $oldStatus = $ticket['status'];

        // Update ticket status
        $stmt = $pdo->prepare('UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$newStatus, $ticketId]);

        // Log status change in history
        $stmt = $pdo->prepare('
            INSERT INTO ticket_status_history (ticket_id, old_status, new_status, changed_by, notes)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$ticketId, $oldStatus, $newStatus, $userId, $notes]);

        // Log system message in chat
        $adminName = getUserInfo($pdo, $userId)['first_name'];
        $systemMsg = "Status updated from '{$oldStatus}' to '{$newStatus}' by {$adminName}";
        if ($notes) {
            $systemMsg .= ": " . $notes;
        }

        $stmt = $pdo->prepare('
            INSERT INTO ticket_messages (ticket_id, sender_id, message, message_type)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$ticketId, $userId, $systemMsg, 'status_update']);

        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully',
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error updating status: ' . $e->getMessage()]);
    }
    exit;
}

// ASSIGN TICKET TO ADMIN
if ($action === 'assign_ticket' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($userRole !== 'admin' && $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admins can assign tickets']);
        exit;
    }

    $ticketId = $_POST['ticket_id'] ?? null;
    $assignToId = $_POST['assign_to'] ?? null;

    if (!$ticketId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID required']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('UPDATE tickets SET assigned_to = ? WHERE id = ?');
        $stmt->execute([$assignToId, $ticketId]);

        $assignedAdmin = $assignToId ? getUserInfo($pdo, $assignToId)['first_name'] : 'Unassigned';
        $systemMsg = "Ticket assigned to: {$assignedAdmin}";
        
        $stmt = $pdo->prepare('
            INSERT INTO ticket_messages (ticket_id, sender_id, message, message_type)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$ticketId, $userId, $systemMsg, 'system']);

        echo json_encode(['success' => true, 'message' => 'Ticket assigned successfully']);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error assigning ticket']);
    }
    exit;
}

// SEND MESSAGE / COMMENT
if ($action === 'send_message' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticketId = $_POST['ticket_id'] ?? null;
    $message = trim($_POST['message'] ?? '');

    if (!$ticketId || empty($message)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID and message required']);
        exit;
    }

    try {
        // Verify ticket access
        $stmt = $pdo->prepare('SELECT user_id FROM tickets WHERE id = ?');
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ticket not found']);
            exit;
        }

        // Check access: user can comment on own tickets, admins on all
        if ($userRole !== 'admin' && $ticket['user_id'] != $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        $stmt = $pdo->prepare('
            INSERT INTO ticket_messages (ticket_id, sender_id, message, message_type)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$ticketId, $userId, $message, 'text']);

        $msgId = $pdo->lastInsertId();
        $userInfo = getUserInfo($pdo, $userId);

        echo json_encode([
            'success' => true,
            'message' => 'Message sent',
            'message_id' => $msgId,
            'sender' => $userInfo['first_name'] . ' ' . $userInfo['last_name'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error sending message']);
    }
    exit;
}

// GET MESSAGES FOR TICKET
if ($action === 'get_messages' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $ticketId = $_GET['ticket_id'] ?? null;

    if (!$ticketId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID required']);
        exit;
    }

    try {
        // Verify access
        $stmt = $pdo->prepare('SELECT user_id FROM tickets WHERE id = ?');
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ticket not found']);
            exit;
        }

        if ($userRole !== 'admin' && $ticket['user_id'] != $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        $stmt = $pdo->prepare('
            SELECT m.*, u.first_name, u.last_name, u.role
            FROM ticket_messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.ticket_id = ?
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([$ticketId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mark as read
        $stmt = $pdo->prepare('UPDATE ticket_messages SET is_read = TRUE, read_at = NOW() WHERE ticket_id = ? AND sender_id != ?');
        $stmt->execute([$ticketId, $userId]);

        echo json_encode(['success' => true, 'messages' => $messages, 'count' => count($messages)]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching messages']);
    }
    exit;
}

// GET STATUS HISTORY
if ($action === 'get_status_history' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $ticketId = $_GET['ticket_id'] ?? null;

    if (!$ticketId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID required']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('
            SELECT sh.*, u.first_name, u.last_name
            FROM ticket_status_history sh
            JOIN users u ON sh.changed_by = u.id
            WHERE sh.ticket_id = ?
            ORDER BY sh.changed_at DESC
        ');
        $stmt->execute([$ticketId]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'history' => $history, 'count' => count($history)]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching history']);
    }
    exit;
}

// Default response
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
