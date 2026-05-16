<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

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

$ticketId = $_GET['id'] ?? null;

if (!$ticketId) {
    die("Ticket ID not provided.");
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];

// Fetch ticket
$stmt = $pdo->prepare('SELECT t.*, u.first_name, u.last_name FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?');
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    die("Ticket not found.");
}

// Access control: only admin or the ticket owner can view it
if ($userRole !== 'admin' && $ticket['user_id'] != $userId) {
    die("Unauthorized access.");
}

// Handle ticket status update (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userRole === 'admin' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = $_POST['status'];
    $stmtUpdate = $pdo->prepare('UPDATE tickets SET status = ? WHERE id = ?');
    $stmtUpdate->execute([$newStatus, $ticketId]);
    $ticket['status'] = $newStatus; // update local variable
}

// Fetch messages
$stmtMsg = $pdo->prepare('SELECT m.*, u.first_name, u.role FROM ticket_messages m JOIN users u ON m.sender_id = u.id WHERE m.ticket_id = ? ORDER BY m.created_at ASC');
$stmtMsg->execute([$ticketId]);
$messages = $stmtMsg->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Ticket | Coding Partner Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: #0a0a1a;
            color: #ffffff;
            margin: 0;
            padding: 2rem;
            min-height: 100vh;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: rgba(10, 10, 30, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 2rem;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }
        .header h1 {
            margin: 0;
            color: #00f0ff;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            color: white;
            background: linear-gradient(135deg, #00f0ff, #bf00ff);
            border: none;
            cursor: pointer;
        }
        .ticket-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .info-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 16px;
        }
        .info-card h3 { margin-top: 0; }
        .chat-section {
            background: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            height: 400px;
            display: flex;
            flex-direction: column;
        }
        .chat-messages {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .message {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 16px;
        }
        .message.admin {
            background: rgba(191, 0, 255, 0.2);
            align-self: flex-start;
            border-bottom-left-radius: 4px;
        }
        .message.user {
            background: rgba(0, 240, 255, 0.2);
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }
        .message.me {
            align-self: flex-end;
            background: rgba(0, 240, 255, 0.2);
        }
        .message.other {
            align-self: flex-start;
            background: rgba(255, 255, 255, 0.1);
        }
        .chat-input {
            display: flex;
            padding: 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            gap: 1rem;
        }
        .chat-input input {
            flex: 1;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.05);
            color: white;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Ticket TKT-<?php echo str_pad($ticket['id'], 3, '0', STR_PAD_LEFT); ?></h1>
        <a href="<?php echo $userRole === 'admin' ? 'admin_dashboard.php?page=tickets' : 'user_dashboard.php?page=ticket-status'; ?>" class="btn">Back to Dashboard</a>
    </div>

    <div class="ticket-info">
        <div class="info-card">
            <h3>Ticket Details</h3>
            <p><strong>Subject:</strong> <?php echo htmlspecialchars($ticket['title']); ?></p>
            <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($ticket['description'])); ?></p>
            <p><strong>Priority:</strong> <?php echo htmlspecialchars($ticket['priority']); ?></p>
            <p><strong>Created by:</strong> <?php echo htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']); ?> on <?php echo $ticket['created_at']; ?></p>
        </div>
        <div class="info-card">
            <h3>Status</h3>
            <p><strong>Current Status:</strong> <?php echo htmlspecialchars($ticket['status']); ?></p>
            
            <?php if ($userRole === 'admin'): ?>
            <form method="POST" style="margin-top: 1rem;">
                <input type="hidden" name="action" value="update_status">
                <select name="status" style="padding: 8px; border-radius: 8px;">
                    <option value="Open" <?php echo $ticket['status'] === 'Open' ? 'selected' : ''; ?>>Open</option>
                    <option value="In Progress" <?php echo $ticket['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="Resolved" <?php echo $ticket['status'] === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="Closed" <?php echo $ticket['status'] === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
                <button type="submit" class="btn" style="padding: 8px 16px;">Update</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <h3>Live Chat</h3>
    <div class="chat-section">
        <div class="chat-messages" id="chatBox">
            <?php foreach ($messages as $msg): 
                $isMe = $msg['sender_id'] == $userId;
                $cssClass = $isMe ? 'me' : 'other';
            ?>
                <div class="message <?php echo $cssClass; ?>">
                    <small style="opacity: 0.7; display: block; margin-bottom: 4px;">
                        <?php echo htmlspecialchars($msg['first_name']) . ' (' . ucfirst($msg['role']) . ')'; ?>
                    </small>
                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="chat-input">
            <input type="text" id="chatMsg" placeholder="Type a message...">
            <button class="btn" onclick="sendMessage()">Send</button>
        </div>
    </div>
</div>

<script>
    function scrollToBottom() {
        const chatBox = document.getElementById('chatBox');
        chatBox.scrollTop = chatBox.scrollHeight;
    }
    
    scrollToBottom();

    function sendMessage() {
        const input = document.getElementById('chatMsg');
        const msg = input.value.trim();
        if(!msg) return;

        fetch('api_chat.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `ticket_id=<?php echo $ticketId; ?>&message=${encodeURIComponent(msg)}`
        })
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                input.value = '';
                // Append message to UI
                const chatBox = document.getElementById('chatBox');
                chatBox.innerHTML += `
                    <div class="message me">
                        <small style="opacity: 0.7; display: block; margin-bottom: 4px;">You</small>
                        ${msg}
                    </div>
                `;
                scrollToBottom();
            } else {
                alert('Error sending message');
            }
        });
    }

    // Optional: Add simple polling to refresh chat
    setInterval(() => {
        // You could fetch api_chat.php?ticket_id=... to get new messages
        // For simplicity in this demo, you could just reload the page or fetch new HTML.
    }, 5000);

    document.getElementById('chatMsg').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });
</script>

</body>
</html>