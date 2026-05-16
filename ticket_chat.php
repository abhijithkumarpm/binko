<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_GET['ticket_id'])) {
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
    die("Database connection failed");
}

$ticketId = $_GET['ticket_id'];
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];

// Verify access
$stmt = $pdo->prepare('SELECT user_id FROM tickets WHERE id = ?');
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found");
}

// Check access: user can view own tickets, admins can view all
if ($userRole !== 'admin' && $ticket['user_id'] != $userId) {
    die("Access denied");
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Chat | Support</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
            font-family: 'Outfit', sans-serif;
            background: #0a0a1a;
            color: #ffffff;
        }

        .chat-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
            background: linear-gradient(135deg, #0a0a1a 0%, #1a1a3f 100%);
        }

        .chat-header {
            background: rgba(10, 10, 30, 0.9);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-header h2 {
            color: #00f0ff;
            font-size: 1.2rem;
        }

        .close-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #a0a0b0;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .message {
            display: flex;
            gap: 1rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.own {
            justify-content: flex-end;
        }

        .message-content {
            max-width: 60%;
            background: rgba(0, 240, 255, 0.15);
            border: 1px solid rgba(0, 240, 255, 0.3);
            border-radius: 12px;
            padding: 0.75rem 1rem;
        }

        .message.own .message-content {
            background: rgba(191, 0, 255, 0.15);
            border-color: rgba(191, 0, 255, 0.3);
        }

        .message.system .message-content {
            background: rgba(100, 100, 100, 0.2);
            border-color: rgba(100, 100, 100, 0.3);
            max-width: 80%;
            text-align: center;
            margin: 0 auto;
        }

        .message-sender {
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
            color: #00f0ff;
        }

        .message.own .message-sender {
            color: #bf00ff;
            text-align: right;
        }

        .message-text {
            color: #c0c0d0;
            line-height: 1.5;
            word-wrap: break-word;
        }

        .message-time {
            font-size: 0.75rem;
            color: #808090;
            margin-top: 0.5rem;
        }

        .message.own .message-time {
            text-align: right;
        }

        .input-area {
            background: rgba(10, 10, 30, 0.9);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem;
            display: flex;
            gap: 0.75rem;
        }

        textarea {
            flex: 1;
            padding: 10px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            font-size: 0.95rem;
            resize: none;
            max-height: 100px;
        }

        textarea:focus {
            outline: none;
            border-color: #00f0ff;
            box-shadow: 0 0 15px rgba(0, 240, 255, 0.2);
        }

        .send-btn {
            background: linear-gradient(135deg, #00f0ff, #00a8cc);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .send-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 240, 255, 0.4);
        }

        .send-btn:active {
            transform: translateY(0);
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 240, 255, 0.3);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 240, 255, 0.6);
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h2><i class="fas fa-comments"></i> Ticket #<?php echo $_GET['ticket_id']; ?> - Support Chat</h2>
            <button class="close-btn" onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

        <div class="messages-container" id="messagesContainer">
            <!-- Messages will load here -->
        </div>

        <div class="input-area">
            <textarea id="messageInput" placeholder="Type your message..." rows="1"></textarea>
            <button class="send-btn" onclick="sendMessage()">
                <i class="fas fa-paper-plane"></i> Send
            </button>
        </div>
    </div>

    <script>
        const API_BASE = 'api_tickets.php';
        const TICKET_ID = <?php echo $_GET['ticket_id']; ?>;
        const CURRENT_USER_ID = <?php echo $_SESSION['user_id']; ?>;
        const CURRENT_ROLE = "<?php echo $_SESSION['role']; ?>";

        async function loadMessages() {
            try {
                const response = await fetch(`${API_BASE}?action=get_messages&ticket_id=${TICKET_ID}`);
                const data = await response.json();

                if (data.success) {
                    const container = document.getElementById('messagesContainer');
                    
                    if (data.messages.length === 0) {
                        container.innerHTML = '<div style="text-align: center; color: #a0a0b0; margin-top: 2rem;">No messages yet. Start the conversation!</div>';
                        return;
                    }

                    const messagesHtml = data.messages.map(msg => {
                        const isOwn = msg.sender_id == CURRENT_USER_ID;
                        const isSystem = msg.message_type === 'system' || msg.message_type === 'status_update';
                        const timestamp = new Date(msg.created_at);
                        const timeStr = timestamp.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

                        if (isSystem) {
                            return `
                                <div class="message system">
                                    <div class="message-content">
                                        <div class="message-text">${htmlEscape(msg.message)}</div>
                                        <div class="message-time">${timeStr}</div>
                                    </div>
                                </div>
                            `;
                        }

                        return `
                            <div class="message ${isOwn ? 'own' : ''}">
                                <div class="message-content">
                                    <div class="message-sender">
                                        ${htmlEscape(msg.first_name + ' ' + msg.last_name)}
                                        ${msg.role === 'admin' ? ' <span style="background: rgba(191, 0, 255, 0.3); padding: 2px 4px; border-radius: 3px; font-size: 0.75rem;">[ADMIN]</span>' : ''}
                                    </div>
                                    <div class="message-text">${htmlEscape(msg.message)}</div>
                                    <div class="message-time">${timeStr}</div>
                                </div>
                            </div>
                        `;
                    }).join('');

                    container.innerHTML = messagesHtml;
                    container.scrollTop = container.scrollHeight;
                }
            } catch (error) {
                console.error('Error loading messages', error);
            }
        }

        async function sendMessage() {
            const message = document.getElementById('messageInput').value.trim();
            
            if (!message) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('ticket_id', TICKET_ID);
            formData.append('message', message);

            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    document.getElementById('messageInput').value = '';
                    loadMessages();
                }
            } catch (error) {
                alert('Error sending message');
            }
        }

        // Auto-resize textarea
        document.getElementById('messageInput').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });

        // Send message on Enter key (Ctrl/Cmd + Enter)
        document.getElementById('messageInput').addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                sendMessage();
            }
        });

        function htmlEscape(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Load messages on page load and refresh every 3 seconds
        loadMessages();
        setInterval(loadMessages, 3000);
    </script>
</body>
</html>
