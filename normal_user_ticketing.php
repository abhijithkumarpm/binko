<?php
session_start();

// Check if user is logged in and is a normal user (ticket_user)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ticket_user') {
    header('Location: login.html');
    exit;
}

// Database connection
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get user info
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle new ticket submission
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';

    if (empty($title) || empty($description)) {
        $message = 'Title and description are required.';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO tickets (user_id, title, description, priority) VALUES (?, ?, ?, ?)');
            $stmt->execute([$userId, $title, $description, $priority]);
            $message = 'Ticket created successfully!';
            $messageType = 'success';
        } catch (\PDOException $e) {
            $message = 'Error creating ticket: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get user's tickets
$stmt = $pdo->prepare('SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get ticket messages if viewing a ticket
$currentTicket = null;
$ticketMessages = [];
if (isset($_GET['ticket_id'])) {
    $ticketId = $_GET['ticket_id'];
    $stmt = $pdo->prepare('SELECT * FROM tickets WHERE id = ? AND user_id = ?');
    $stmt->execute([$ticketId, $userId]);
    $currentTicket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($currentTicket) {
        $stmt = $pdo->prepare('SELECT m.*, u.first_name, u.last_name, u.role FROM ticket_messages m JOIN users u ON m.sender_id = u.id WHERE m.ticket_id = ? ORDER BY m.created_at ASC');
        $stmt->execute([$ticketId]);
        $ticketMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message') {
    $ticketId = $_POST['ticket_id'] ?? null;
    $messageText = trim($_POST['message'] ?? '');

    if ($ticketId && $messageText) {
        // Verify ticket belongs to user
        $stmt = $pdo->prepare('SELECT id FROM tickets WHERE id = ? AND user_id = ?');
        $stmt->execute([$ticketId, $userId]);
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare('INSERT INTO ticket_messages (ticket_id, sender_id, message) VALUES (?, ?, ?)');
            $stmt->execute([$ticketId, $userId, $messageText]);
            
            // Refresh messages
            $stmt = $pdo->prepare('SELECT m.*, u.first_name, u.last_name, u.role FROM ticket_messages m JOIN users u ON m.sender_id = u.id WHERE m.ticket_id = ? ORDER BY m.created_at ASC');
            $stmt->execute([$ticketId]);
            $ticketMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $message = 'Message sent successfully!';
            $messageType = 'success';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticketing System | Coding Partner Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: #0a0a1a;
            color: #ffffff;
            overflow-x: hidden;
        }

        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
            min-height: 100vh;
        }

        .glass {
            background: rgba(10, 10, 30, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .header h2 {
            color: #00f0ff;
            font-size: 1.8rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #a0a0b0;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00f0ff, #bf00ff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: inline-block;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #00f0ff, #00a8cc);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 240, 255, 0.3);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: #00f0ff;
            border: 1px solid #00f0ff;
        }

        .btn-secondary:hover {
            background: rgba(0, 240, 255, 0.1);
        }

        .message {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .message.success {
            background: rgba(34, 197, 94, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.5);
            color: #86efac;
        }

        .message.error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
        }

        .tickets-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .ticket-item {
            background: rgba(20, 20, 50, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .ticket-item:hover {
            transform: translateX(5px);
            border-color: #00f0ff;
            box-shadow: 0 5px 20px rgba(0, 240, 255, 0.2);
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 0.75rem;
        }

        .ticket-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #00f0ff;
        }

        .ticket-id {
            color: #a0a0b0;
            font-size: 0.9rem;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-open {
            background: rgba(34, 197, 94, 0.2);
            color: #86efac;
        }

        .status-progress {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
        }

        .status-resolved {
            background: rgba(249, 115, 22, 0.2);
            color: #fed7aa;
        }

        .status-closed {
            background: rgba(107, 114, 128, 0.2);
            color: #d1d5db;
        }

        .priority-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }

        .priority-low {
            background: rgba(34, 197, 94, 0.2);
            color: #86efac;
        }

        .priority-medium {
            background: rgba(249, 115, 22, 0.2);
            color: #fed7aa;
        }

        .priority-high {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .priority-critical {
            background: rgba(168, 85, 247, 0.2);
            color: #e9d5ff;
        }

        .ticket-description {
            color: #c0c0d0;
            font-size: 0.95rem;
            margin-bottom: 0.75rem;
            line-height: 1.5;
        }

        .ticket-meta {
            display: flex;
            gap: 1.5rem;
            font-size: 0.85rem;
            color: #808090;
        }

        .ticket-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #a0a0b0;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: #00f0ff;
            box-shadow: 0 0 20px rgba(0, 240, 255, 0.2);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        .messages-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 1.5rem;
        }

        .message-item {
            background: rgba(20, 20, 50, 0.6);
            border-left: 3px solid #00f0ff;
            padding: 1rem;
            border-radius: 8px;
        }

        .message-sender {
            font-weight: 600;
            color: #00f0ff;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .message-text {
            color: #c0c0d0;
            line-height: 1.5;
            margin-bottom: 0.5rem;
        }

        .message-time {
            font-size: 0.8rem;
            color: #808090;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #00f0ff;
            text-decoration: none;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            gap: 0.75rem;
        }

        .ticket-detail {
            display: none;
        }

        .ticket-detail.active {
            display: block;
        }

        .tickets-view.active {
            display: none;
        }

        @media (max-width: 1200px) {
            .container {
                grid-template-columns: 1fr;
            }
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #a0a0b0;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #808090;
        }

        .empty-state p {
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="bg-particles"></div>

    <div class="container">
        <!-- Left Column: Ticket List -->
        <div class="glass">
            <div class="header">
                <div>
                    <h2>My Tickets</h2>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($currentUser['first_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <div><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></div>
                        <small style="color: #808090;"><?php echo htmlspecialchars($currentUser['email']); ?></small>
                    </div>
                    <a href="logout.php" class="btn btn-secondary" style="margin-left: 1rem; padding: 8px 16px; font-size: 0.9rem;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="tickets-view active" id="tickets-view">
                <?php if (empty($tickets)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <p>No tickets yet</p>
                    <p style="font-size: 0.95rem;">Create your first ticket to get started</p>
                </div>
                <?php else: ?>
                <div class="tickets-list">
                    <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-item" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                        <div class="ticket-header">
                            <div>
                                <div class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></div>
                                <div class="ticket-id">#<?php echo $ticket['id']; ?></div>
                            </div>
                            <div>
                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $ticket['status'])); ?>">
                                    <?php echo $ticket['status']; ?>
                                </span>
                                <span class="priority-badge priority-<?php echo strtolower($ticket['priority']); ?>">
                                    <?php echo $ticket['priority']; ?>
                                </span>
                            </div>
                        </div>
                        <div class="ticket-description">
                            <?php echo htmlspecialchars(substr($ticket['description'], 0, 150)); ?>...
                        </div>
                        <div class="ticket-meta">
                            <div class="ticket-meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?>
                            </div>
                            <div class="ticket-meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo date('H:i', strtotime($ticket['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Create Ticket / View Ticket -->
        <div class="glass">
            <!-- Create Ticket Form -->
            <div id="create-ticket-view" class="active">
                <div class="header">
                    <h2>Create New Ticket</h2>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="create_ticket">
                    
                    <div class="form-group">
                        <label for="title">Ticket Title</label>
                        <input type="text" id="title" name="title" class="form-control" placeholder="Enter ticket title" required>
                    </div>

                    <div class="form-group">
                        <label for="priority">Priority Level</label>
                        <select id="priority" name="priority" class="form-control" required>
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                            <option value="Critical">Critical</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" placeholder="Describe your issue in detail..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-paper-plane"></i> Submit Ticket
                    </button>
                </form>
            </div>

            <!-- View Ticket Details -->
            <div id="ticket-detail-view" class="ticket-detail">
                <a class="back-link" onclick="backToList()">
                    <i class="fas fa-arrow-left"></i> Back to Tickets
                </a>

                <?php if ($currentTicket): ?>
                <div style="margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div>
                            <h3 style="color: #00f0ff; margin-bottom: 0.5rem;">
                                <?php echo htmlspecialchars($currentTicket['title']); ?>
                            </h3>
                            <small style="color: #a0a0b0;">Ticket #<?php echo $currentTicket['id']; ?></small>
                        </div>
                        <div style="text-align: right;">
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $currentTicket['status'])); ?>">
                                <?php echo $currentTicket['status']; ?>
                            </span>
                            <span class="priority-badge priority-<?php echo strtolower($currentTicket['priority']); ?>">
                                <?php echo $currentTicket['priority']; ?>
                            </span>
                        </div>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <p style="color: #c0c0d0; line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($currentTicket['description'])); ?>
                        </p>
                    </div>

                    <div class="ticket-meta">
                        <div class="ticket-meta-item">
                            <i class="fas fa-calendar-alt"></i>
                            Created: <?php echo date('M d, Y H:i', strtotime($currentTicket['created_at'])); ?>
                        </div>
                        <div class="ticket-meta-item">
                            <i class="fas fa-sync-alt"></i>
                            Updated: <?php echo date('M d, Y H:i', strtotime($currentTicket['updated_at'])); ?>
                        </div>
                    </div>
                </div>

                <!-- Messages -->
                <div style="margin-bottom: 1.5rem;">
                    <h4 style="color: #00f0ff; margin-bottom: 1rem;">
                        <i class="fas fa-comments"></i> Messages (<?php echo count($ticketMessages); ?>)
                    </h4>
                    <div class="messages-container">
                        <?php foreach ($ticketMessages as $msg): ?>
                        <div class="message-item">
                            <div class="message-sender">
                                <?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?>
                                <?php if ($msg['role'] === 'admin'): ?>
                                <span style="background: rgba(191, 0, 255, 0.2); color: #e9d5ff; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; margin-left: 0.5rem;">Admin</span>
                                <?php endif; ?>
                            </div>
                            <div class="message-text"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                            <div class="message-time"><?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Send Message Form -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="ticket_id" value="<?php echo $currentTicket['id']; ?>">
                    
                    <div class="form-group">
                        <label for="message">Add Comment</label>
                        <textarea id="message" name="message" class="form-control" placeholder="Type your message..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function viewTicket(ticketId) {
            // Get ticket details via AJAX or update URL
            window.location.href = '?ticket_id=' + ticketId;
        }

        function backToList() {
            window.location.href = 'normal_user_ticketing.php';
        }

        // Show/hide views based on current state
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('ticket_id')) {
                document.getElementById('tickets-view').classList.remove('active');
                document.getElementById('create-ticket-view').classList.add('ticket-detail');
                document.getElementById('ticket-detail-view').classList.add('active');
            }
        });
    </script>
</body>
</html>
