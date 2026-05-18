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
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    $pdo->exec("USE `$db`");
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "<br><br>Make sure MySQL is running in XAMPP Control Panel.");
}

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user's tickets
$stmt = $pdo->prepare('SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Ticketing System | Support Portal</title>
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
            max-width: 1600px;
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
            text-decoration: none;
            display: inline-block;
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
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        .btn-secondary:hover {
            background: rgba(0, 240, 255, 0.1);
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

        select.form-control {
            cursor: pointer;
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

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .badge-status {
            background: rgba(34, 197, 94, 0.2);
            color: #86efac;
        }

        .badge-status.in-progress {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
        }

        .badge-status.pending {
            background: rgba(249, 115, 22, 0.2);
            color: #fed7aa;
        }

        .badge-status.resolved {
            background: rgba(168, 85, 247, 0.2);
            color: #e9d5ff;
        }

        .badge-severity {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .badge-severity.medium {
            background: rgba(249, 115, 22, 0.2);
            color: #fed7aa;
        }

        .badge-severity.low {
            background: rgba(34, 197, 94, 0.2);
            color: #86efac;
        }

        .ticket-meta {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #a0a0b0;
        }

        .meta-item {
            padding: 0.5rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
        }

        .meta-label {
            color: #808090;
            font-size: 0.8rem;
            display: block;
            margin-bottom: 0.25rem;
        }

        .chat-container {
            display: none;
            flex-direction: column;
            height: 100%;
        }

        .chat-container.active {
            display: flex;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #00f0ff;
            cursor: pointer;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            gap: 0.75rem;
        }

        .messages-area {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 1.5rem;
            padding-right: 0.5rem;
        }

        .message-item {
            background: rgba(20, 20, 50, 0.6);
            border-left: 3px solid #00f0ff;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .message-item.system {
            border-left-color: #bf00ff;
            background: rgba(191, 0, 255, 0.1);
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

        .status-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: rgba(0, 240, 255, 0.1);
            border: 1px solid rgba(0, 240, 255, 0.3);
            border-radius: 12px;
        }

        .status-step {
            flex: 1;
            text-align: center;
            position: relative;
        }

        .status-step.active .step-circle {
            background: linear-gradient(135deg, #00f0ff, #00a8cc);
            box-shadow: 0 0 20px rgba(0, 240, 255, 0.5);
        }

        .status-step.completed .step-circle {
            background: rgba(34, 197, 94, 0.3);
            color: #86efac;
        }

        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            font-weight: 600;
        }

        .step-label {
            font-size: 0.85rem;
            color: #a0a0b0;
        }

        .step-arrow {
            position: absolute;
            top: 20px;
            right: -30px;
            color: rgba(255, 255, 255, 0.2);
            font-size: 1.2rem;
        }

        .status-step:last-child .step-arrow {
            display: none;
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

        .notification {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .notification.success {
            background: rgba(34, 197, 94, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.5);
            color: #86efac;
        }

        .notification.error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
        }

        @media (max-width: 1200px) {
            .container {
                grid-template-columns: 1fr;
            }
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
    <div class="container">
        <!-- Left Column: Ticket List & Create -->
        <div class="glass">
            <div class="header">
                <div>
                    <h2>IT Support Tickets</h2>
                </div>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($currentUser['first_name'], 0, 1)); ?></div>
                    <div style="font-size: 0.9rem;">
                        <?php echo htmlspecialchars($currentUser['first_name']); ?>
                    </div>
                </div>
            </div>

            <div id="notification"></div>

            <!-- Create Ticket Section -->
            <div id="create-section">
                <h3 style="color: #00f0ff; margin-bottom: 1.5rem;">Create New Ticket</h3>
                
                <form id="ticketForm">
                    <div class="form-group">
                        <label for="title">Ticket Title *</label>
                        <input type="text" id="title" name="title" class="form-control" placeholder="Brief description of the issue" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="">-- Select Category --</option>
                                <option value="Hardware">Hardware</option>
                                <option value="Software">Software</option>
                                <option value="Network">Network</option>
                                <option value="Email">Email</option>
                                <option value="Printer">Printer</option>
                                <option value="VPN">VPN</option>
                                <option value="Access">Access/Permissions</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="severity">Severity *</label>
                            <select id="severity" name="severity" class="form-control" required>
                                <option value="">-- Select Severity --</option>
                                <option value="Low">Low</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="High">High</option>
                                <option value="Critical">Critical</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" class="form-control" placeholder="Provide detailed information about the issue..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-plus"></i> Create Ticket
                    </button>
                </form>

                <hr style="border: none; border-top: 1px solid rgba(255, 255, 255, 0.1); margin: 2rem 0;">

                <!-- Ticket List -->
                <h3 style="color: #00f0ff; margin-bottom: 1.5rem;">Your Tickets</h3>
                <div class="tickets-list" id="ticketsList">
                    <?php if (empty($tickets)): ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <p>No tickets yet</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-item" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                        <div class="ticket-header">
                            <div>
                                <div class="ticket-title"><?php echo htmlspecialchars(substr($ticket['title'], 0, 40)); ?></div>
                                <small style="color: #a0a0b0;">#<?php echo $ticket['id']; ?></small>
                            </div>
                            <div>
                                <span class="badge badge-status <?php echo str_replace(' ', '-', strtolower($ticket['status'])); ?>">
                                    <?php echo $ticket['status']; ?>
                                </span>
                                <span class="badge badge-severity <?php echo strtolower($ticket['severity']); ?>">
                                    <?php echo $ticket['severity']; ?>
                                </span>
                            </div>
                        </div>
                        <div style="color: #c0c0d0; font-size: 0.9rem; margin: 0.75rem 0;">
                            <?php echo htmlspecialchars(substr($ticket['description'], 0, 80)); ?>...
                        </div>
                        <div class="ticket-meta">
                            <div class="meta-item">
                                <span class="meta-label">Category</span>
                                <?php echo htmlspecialchars($ticket['category'] ?? 'N/A'); ?>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Created</span>
                                <?php echo date('M d', strtotime($ticket['created_at'])); ?>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Updated</span>
                                <?php echo date('M d', strtotime($ticket['updated_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Ticket Details & Chat -->
        <div class="glass" id="chatSection" style="display: none;">
            <a class="back-link" onclick="backToList()">
                <i class="fas fa-arrow-left"></i> Back to Tickets
            </a>

            <!-- Status Bar -->
            <div class="status-bar" id="statusBar">
                <div class="status-step completed">
                    <div class="step-circle"><i class="fas fa-check"></i></div>
                    <div class="step-label">Open</div>
                    <div class="step-arrow">→</div>
                </div>
                <div class="status-step">
                    <div class="step-circle">2</div>
                    <div class="step-label">In Progress</div>
                    <div class="step-arrow">→</div>
                </div>
                <div class="status-step">
                    <div class="step-circle">3</div>
                    <div class="step-label">Pending Vendor</div>
                    <div class="step-arrow">→</div>
                </div>
                <div class="status-step">
                    <div class="step-circle">4</div>
                    <div class="step-label">Resolved</div>
                    <div class="step-arrow">→</div>
                </div>
                <div class="status-step">
                    <div class="step-circle">5</div>
                    <div class="step-label">Closed</div>
                </div>
            </div>

            <!-- Ticket Details -->
            <div id="ticketDetails" style="margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                <!-- Will be populated by JavaScript -->
            </div>

            <!-- Messages -->
            <h3 style="color: #00f0ff; margin-bottom: 1rem;">
                <i class="fas fa-comments"></i> Support Chat
            </h3>
            <div class="messages-area" id="messagesArea">
                <!-- Messages will load here -->
            </div>

            <!-- Send Message -->
            <form id="messageForm">
                <input type="hidden" id="ticketIdInput" value="">
                <div class="form-group" style="margin-bottom: 0;">
                    <textarea id="messageInput" class="form-control" placeholder="Type your message..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>
    </div>

    <script>
        const API_BASE = 'api_tickets.php';

        // Create Ticket
        document.getElementById('ticketForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(document.getElementById('ticketForm'));
            formData.append('action', 'create_ticket');

            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    showNotification('Ticket created successfully!', 'success');
                    document.getElementById('ticketForm').reset();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification(data.message || 'Error creating ticket', 'error');
                }
            } catch (error) {
                showNotification('Network error', 'error');
            }
        });

        // View Ticket
        async function viewTicket(ticketId) {
            try {
                const response = await fetch(`${API_BASE}?action=get_ticket&ticket_id=${ticketId}`);
                const data = await response.json();

                if (data.success) {
                    const ticket = data.ticket;
                    document.getElementById('ticketIdInput').value = ticketId;

                    // Display ticket details
                    const detailsHtml = `
                        <div>
                            <h3 style="color: #00f0ff; margin-bottom: 0.5rem;">${htmlEscape(ticket.title)}</h3>
                            <small style="color: #a0a0b0;">Ticket #${ticket.id}</small>
                            <div style="margin-top: 1rem;">
                                <p style="color: #c0c0d0; line-height: 1.6; margin-bottom: 1rem;">${htmlEscape(ticket.description).replace(/\n/g, '<br>')}</p>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.9rem;">
                                    <div>
                                        <span style="color: #a0a0b0;">Category:</span>
                                        <div style="color: #00f0ff; font-weight: 600;">${htmlEscape(ticket.category)}</div>
                                    </div>
                                    <div>
                                        <span style="color: #a0a0b0;">Severity:</span>
                                        <div style="color: #ff6b6b; font-weight: 600;">${htmlEscape(ticket.severity)}</div>
                                    </div>
                                    <div>
                                        <span style="color: #a0a0b0;">Created:</span>
                                        <div style="color: #86efac;">${new Date(ticket.created_at).toLocaleDateString()}</div>
                                    </div>
                                    <div>
                                        <span style="color: #a0a0b0;">Assigned To:</span>
                                        <div style="color: #86efac;">${htmlEscape(ticket.assigned_admin_name)}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;

                    document.getElementById('ticketDetails').innerHTML = detailsHtml;
                    updateStatusBar(ticket.status);
                    loadMessages(ticketId);

                    // Show chat section
                    document.getElementById('create-section').style.display = 'none';
                    document.getElementById('chatSection').style.display = 'block';
                }
            } catch (error) {
                showNotification('Error loading ticket', 'error');
            }
        }

        // Load Messages
        async function loadMessages(ticketId) {
            try {
                const response = await fetch(`${API_BASE}?action=get_messages&ticket_id=${ticketId}`);
                const data = await response.json();

                if (data.success) {
                    const messagesHtml = data.messages.map(msg => {
                        const isSystem = msg.message_type === 'system' || msg.message_type === 'status_update';
                        return `
                            <div class="message-item ${isSystem ? 'system' : ''}">
                                <div class="message-sender">
                                    ${htmlEscape(msg.first_name + ' ' + msg.last_name)}
                                    ${msg.role === 'admin' ? '<span style="background: rgba(191, 0, 255, 0.2); color: #e9d5ff; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; margin-left: 0.5rem;">ADMIN</span>' : ''}
                                </div>
                                <div class="message-text">${htmlEscape(msg.message)}</div>
                                <div class="message-time">${new Date(msg.created_at).toLocaleString()}</div>
                            </div>
                        `;
                    }).join('');

                    document.getElementById('messagesArea').innerHTML = messagesHtml || '<div class="empty-state"><p>No messages yet</p></div>';
                    
                    // Scroll to bottom
                    const messagesArea = document.getElementById('messagesArea');
                    messagesArea.scrollTop = messagesArea.scrollHeight;
                }
            } catch (error) {
                console.error('Error loading messages', error);
            }
        }

        // Send Message
        document.getElementById('messageForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const ticketId = document.getElementById('ticketIdInput').value;
            const message = document.getElementById('messageInput').value;

            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('ticket_id', ticketId);
            formData.append('message', message);

            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    document.getElementById('messageInput').value = '';
                    loadMessages(ticketId);
                    
                    // Poll for new messages every 3 seconds
                    setTimeout(() => loadMessages(ticketId), 500);
                } else {
                    showNotification(data.message || 'Error sending message', 'error');
                }
            } catch (error) {
                showNotification('Network error', 'error');
            }
        });

        // Update Status Bar
        function updateStatusBar(currentStatus) {
            const statuses = ['Open', 'In Progress', 'Pending Vendor', 'Resolved', 'Closed'];
            const steps = document.querySelectorAll('.status-step');
            
            steps.forEach((step, index) => {
                const status = statuses[index];
                step.classList.remove('active', 'completed');
                
                if (status === currentStatus) {
                    step.classList.add('active');
                } else if (statuses.indexOf(currentStatus) > index) {
                    step.classList.add('completed');
                }
            });
        }

        // Back to List
        function backToList() {
            document.getElementById('create-section').style.display = 'block';
            document.getElementById('chatSection').style.display = 'none';
        }

        // Show Notification
        function showNotification(message, type) {
            const notif = document.getElementById('notification');
            notif.innerHTML = `
                <div class="notification ${type}">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                    ${htmlEscape(message)}
                </div>
            `;
            setTimeout(() => {
                notif.innerHTML = '';
            }, 5000);
        }

        // HTML Escape
        function htmlEscape(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Auto-refresh messages every 5 seconds when chat is open
        setInterval(() => {
            const ticketId = document.getElementById('ticketIdInput').value;
            if (ticketId && document.getElementById('chatSection').style.display !== 'none') {
                loadMessages(ticketId);
            }
        }, 5000);
    </script>
</body>
</html>
