<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}

$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    $pdo->exec("USE `$db`");
    
    // Ensure assets table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS assets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        asset_id VARCHAR(50) NOT NULL UNIQUE,
        device_type VARCHAR(100),
        model_name VARCHAR(255),
        serial_number VARCHAR(100),
        assigned_to VARCHAR(255),
        branch VARCHAR(100),
        status VARCHAR(50) DEFAULT 'In Stock',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get admin info
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$adminUser = $stmt->fetch(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->query('SELECT COUNT(*) as total FROM tickets');
$totalTickets = $stmt->fetch()['total'];
$stmt = $pdo->query('SELECT COUNT(*) as total FROM assets');
$totalAssets = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query('SELECT COUNT(*) as total FROM tickets WHERE status = "Open"');
$openTickets = $stmt->fetch()['total'];
$stmt = $pdo->query('SELECT COUNT(*) as total FROM assets WHERE status = "Assigned"');
$assignedAssets = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query('SELECT COUNT(*) as total FROM tickets WHERE status = "In Progress"');
$inProgressTickets = $stmt->fetch()['total'];
$stmt = $pdo->query('SELECT COUNT(*) as total FROM assets WHERE status = "In Stock"');
$inStockAssets = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query('SELECT COUNT(*) as total FROM tickets WHERE severity = "Critical"');
$criticalTickets = $stmt->fetch()['total'];
$stmt = $pdo->query('SELECT COUNT(*) as total FROM assets WHERE status IN ("Repair", "Decommissioned")');
$repairAssets = $stmt->fetch()['total'] ?? 0;

// Get all tickets
$stmt = $pdo->query('
    SELECT t.*, u.first_name, u.last_name, u.email,
           COALESCE(admin.first_name, "Unassigned") as assigned_admin_name
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN users admin ON t.assigned_to = admin.id
    ORDER BY t.created_at DESC
');
$allTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
$view = $_GET['view'] ?? 'total';

// Get admin list for assignment
$stmt = $pdo->query('SELECT id, first_name, last_name FROM users WHERE role = "admin" ORDER BY first_name');
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch table data based on view
$tableData = [];
$tableTitle = "";
$headers = [];

if ($view === 'total') {
    $tableTitle = "Branch-wise Total Assets";
    $headers = ['Branch', 'Total Assets', 'Assigned', 'In Stock', 'Repair/Decommissioned'];
    $tableTitle = "All Assets (Recently Added First)";
    $headers = ['Asset ID', 'Device Type', 'Model', 'Branch', 'Status', 'Date Added'];
    $stmt = $pdo->query("
        SELECT 
            asset_id, device_type, model_name, 
            COALESCE(branch, 'Unassigned') as branch, 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Assigned' THEN 1 ELSE 0 END) as assigned_count,
            SUM(CASE WHEN status = 'In Stock' THEN 1 ELSE 0 END) as in_stock_count,
            SUM(CASE WHEN status IN ('Repair', 'Decommissioned') THEN 1 ELSE 0 END) as repair_count
            status, created_at
        FROM assets 
        GROUP BY branch 
        ORDER BY total DESC
        ORDER BY created_at DESC
    ");
    $tableData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($view === 'assigned') {
    $tableTitle = "Branch-wise Assigned Person Details";
    $headers = ['Branch', 'Asset ID', 'Device Type', 'Model', 'Assigned To'];
    $stmt = $pdo->query("SELECT COALESCE(branch, 'Unassigned') as branch, asset_id, device_type, model_name, assigned_to FROM assets WHERE status = 'Assigned' ORDER BY branch ASC");
    $tableData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($view === 'instock') {
    $tableTitle = "Branch-wise In-Stock Details";
    $headers = ['Branch', 'Asset ID', 'Device Type', 'Model', 'Serial Number'];
    $stmt = $pdo->query("SELECT COALESCE(branch, 'Unassigned') as branch, asset_id, device_type, model_name, serial_number FROM assets WHERE status = 'In Stock' ORDER BY branch ASC");
    $tableData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($view === 'repair') {
    $tableTitle = "Repair & Decommissioned Details (Warranty Status)";
    $headers = ['Branch', 'Asset ID', 'Device Type', 'Status', 'Warranty Status'];
    $stmt = $pdo->query("SELECT COALESCE(branch, 'Unassigned') as branch, asset_id, device_type, status, created_at FROM assets WHERE status IN ('Repair', 'Decommissioned') ORDER BY branch ASC");
    $rawData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rawData as $row) {
        $created_at = new DateTime($row['created_at']);
        $now = new DateTime();
        $interval = $now->diff($created_at);
        $warranty = ($interval->y < 1) ? 'In Warranty' : 'Out of Warranty';
        $tableData[] = [
            'branch' => $row['branch'],
            'asset_id' => $row['asset_id'],
            'device_type' => $row['device_type'],
            'status' => $row['status'],
            'warranty' => $warranty
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Tickets Management | Admin Dashboard</title>
    <title>Asset Inventory Management | Admin Dashboard</title>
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
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 2rem;
            background: rgba(10, 10, 30, 0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .admin-header h1 {
            color: #00f0ff;
            font-size: 2rem;
        }

        .breadcrumb {
            color: #a0a0b0;
            font-size: 0.9rem;
        }

        .breadcrumb a {
            color: #00f0ff;
            text-decoration: none;
        }

        .container {
            padding: 2rem;
            max-width: 1600px;
            margin: 0 auto;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(10, 10, 30, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 240, 255, 0.1);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            background: linear-gradient(135deg, #00f0ff, #bf00ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #a0a0b0;
            font-size: 0.9rem;
        }

        .controls {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 10px 15px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            cursor: pointer;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            padding: 10px 15px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
        }

        .tickets-table {
            background: rgba(10, 10, 30, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: rgba(0, 240, 255, 0.05);
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        th {
            padding: 1rem;
            text-align: left;
            color: #00f0ff;
            font-weight: 600;
            font-size: 0.9rem;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        tbody tr:hover {
            background: rgba(0, 240, 255, 0.05);
        }

        .ticket-id {
            color: #00f0ff;
            font-weight: 600;
        }

        .user-name {
            color: #c0c0d0;
        }

        .severity-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .severity-critical {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .severity-high {
            background: rgba(249, 115, 22, 0.2);
            color: #fed7aa;
        }

        .severity-medium {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
        }

        .severity-low {
            background: rgba(34, 197, 94, 0.2);
            color: #86efac;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-open {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .status-in-progress {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
        }

        .status-pending-vendor {
            background: rgba(249, 115, 22, 0.2);
            color: #fed7aa;
        }

        .status-resolved {
            background: rgba(168, 85, 247, 0.2);
            color: #e9d5ff;
        }

        .status-closed {
            background: rgba(107, 114, 128, 0.2);
            color: #d1d5db;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-view {
            background: rgba(0, 240, 255, 0.2);
            color: #00f0ff;
            border: 1px solid #00f0ff;
        }

        .btn-view:hover {
            background: rgba(0, 240, 255, 0.3);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: rgba(10, 10, 30, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-header h2 {
            color: #00f0ff;
        }

        .close-btn {
            background: none;
            border: none;
            color: #a0a0b0;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #a0a0b0;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: #00f0ff;
        }

        .btn-primary {
            background: linear-gradient(135deg, #00f0ff, #00a8cc);
            color: white;
            padding: 10px 20px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 240, 255, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #a0a0b0;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            th, td {
                padding: 0.75rem;
                font-size: 0.85rem;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div>
            <h1>IT Tickets Management</h1>
            <h1>Asset Inventory Management</h1>
            <div class="breadcrumb">
                <a href="admin_dashboard.php">Admin Dashboard</a> / Tickets
                <a href="admin_dashboard.php">Admin Dashboard</a> / Asset Inventory
            </div>
        </div>
        <div style="text-align: right;">
            <div style="color: #a0a0b0; font-size: 0.9rem;">Welcome, <?php echo htmlspecialchars($adminUser['first_name']); ?></div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalTickets; ?></div>
                <div class="stat-label">Total Tickets</div>
            <div class="stat-card" onclick="window.location.href='?view=total'" style="<?php echo $view=='total' ? 'border-color: #00f0ff; box-shadow: 0 0 15px rgba(0, 240, 255, 0.3);' : ''; ?>">
                <div class="stat-value"><?php echo $totalAssets; ?></div>
                <div class="stat-label">Total Assets</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #fca5a5;"><?php echo $openTickets; ?></div>
                <div class="stat-label">Open Tickets</div>
            <div class="stat-card" onclick="window.location.href='?view=assigned'" style="<?php echo $view=='assigned' ? 'border-color: #fca5a5; box-shadow: 0 0 15px rgba(239, 68, 68, 0.3);' : ''; ?>">
                <div class="stat-value" style="color: #fca5a5;"><?php echo $assignedAssets; ?></div>
                <div class="stat-label">Assigned Assets</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #93c5fd;"><?php echo $inProgressTickets; ?></div>
                <div class="stat-label">In Progress</div>
            <div class="stat-card" onclick="window.location.href='?view=instock'" style="<?php echo $view=='instock' ? 'border-color: #93c5fd; box-shadow: 0 0 15px rgba(59, 130, 246, 0.3);' : ''; ?>">
                <div class="stat-value" style="color: #93c5fd;"><?php echo $inStockAssets; ?></div>
                <div class="stat-label">In Stock</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #ff6b6b;"><?php echo $criticalTickets; ?></div>
                <div class="stat-label">Critical</div>
            <div class="stat-card" onclick="window.location.href='?view=repair'" style="<?php echo $view=='repair' ? 'border-color: #ff6b6b; box-shadow: 0 0 15px rgba(255, 107, 107, 0.3);' : ''; ?>">
                <div class="stat-value" style="color: #ff6b6b;"><?php echo $repairAssets; ?></div>
                <div class="stat-label">Under Repair / Dismantled</div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="controls">
            <div class="filter-group">
                <select class="filter-select" id="statusFilter" onchange="filterTickets()">
                    <option value="">All Status</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Pending Vendor">Pending Vendor</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Closed">Closed</option>
                </select>

                <select class="filter-select" id="severityFilter" onchange="filterTickets()">
                    <option value="">All Severity</option>
                    <option value="Low">Low</option>
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                    <option value="Critical">Critical</option>
                </select>

                <input type="text" class="search-box" id="searchInput" placeholder="Search tickets..." onkeyup="filterTickets()">
                <input type="text" class="search-box" id="searchInput" placeholder="Search inventory..." onkeyup="filterTable()">
            </div>
        </div>

        <!-- Tickets Table -->
        <!-- Data Table -->
        <div class="tickets-table">
            <?php if (empty($allTickets)): ?>
            <div style="padding: 1rem 1.5rem; background: rgba(0, 240, 255, 0.05); border-bottom: 2px solid rgba(255, 255, 255, 0.1);">
                <h3 style="color: #00f0ff;"><?php echo htmlspecialchars($tableTitle); ?></h3>
            </div>
            <?php if (empty($tableData)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; color: #808090;"></i>
                <p>No tickets found</p>
                <i class="fas fa-box-open" style="font-size: 3rem; margin-bottom: 1rem; color: #808090;"></i>
                <p>No data found for this view</p>
            </div>
            <?php else: ?>
            <table id="ticketsTable">
            <table id="dataTable">
                <thead>
                    <tr>
                        <th style="width: 80px;">Ticket ID</th>
                        <th style="width: 150px;">Title</th>
                        <th style="width: 120px;">User</th>
                        <th style="width: 100px;">Category</th>
                        <th style="width: 80px;">Severity</th>
                        <th style="width: 100px;">Status</th>
                        <th style="width: 120px;">Assigned To</th>
                        <th style="width: 80px;">Created</th>
                        <th style="width: 100px;">Actions</th>
                        <?php foreach ($headers as $header): ?>
                        <th><?php echo htmlspecialchars($header); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allTickets as $ticket): ?>
                    <tr data-status="<?php echo htmlspecialchars($ticket['status']); ?>" 
                        data-severity="<?php echo htmlspecialchars($ticket['severity']); ?>"
                        data-searchtext="<?php echo htmlspecialchars(strtolower($ticket['title'] . ' ' . $ticket['email'])); ?>">
                        <td><span class="ticket-id">#<?php echo $ticket['id']; ?></span></td>
                        <td style="color: #c0c0d0;"><?php echo htmlspecialchars(substr($ticket['title'], 0, 30)); ?></td>
                        <td><span class="user-name"><?php echo htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']); ?></span></td>
                        <td style="color: #a0a0b0;"><?php echo htmlspecialchars($ticket['category']); ?></td>
                    <?php foreach ($tableData as $row): ?>
                    <tr>
                        <?php foreach ($row as $key => $val): ?>
                        <td>
                            <span class="severity-badge severity-<?php echo strtolower($ticket['severity']); ?>">
                                <?php echo $ticket['severity']; ?>
                            </span>
                            <?php if ($key === 'status' || $key === 'warranty'): ?>
                                <?php 
                                $badgeClass = '';
                                if ($val === 'In Warranty' || $val === 'In Stock') $badgeClass = 'status-resolved';
                                elseif ($val === 'Out of Warranty' || $val === 'Decommissioned') $badgeClass = 'status-closed';
                                elseif ($val === 'Repair') $badgeClass = 'status-open';
                                elseif ($val === 'Assigned') $badgeClass = 'status-in-progress';
                                ?>
                                <span class="status-badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($val); ?></span>
                            <?php else: ?>
                                <?php echo htmlspecialchars($val); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $ticket['status'])); ?>">
                                <?php echo $ticket['status']; ?>
                            </span>
                        </td>
                        <td style="color: #a0a0b0;"><?php echo htmlspecialchars($ticket['assigned_admin_name']); ?></td>
                        <td style="color: #a0a0b0; font-size: 0.9rem;"><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-view" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            </div>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ticket Detail Modal -->
    <div id="ticketModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ticket Details</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div id="modalBody">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        const API_BASE = 'api_tickets.php';
        const admins = <?php echo json_encode($admins); ?>;

        async function viewTicket(ticketId) {
            try {
                const response = await fetch(`${API_BASE}?action=get_ticket&ticket_id=${ticketId}`);
                const data = await response.json();

                if (data.success) {
                    const ticket = data.ticket;
                    const statusOptions = ['Open', 'In Progress', 'Pending Vendor', 'Resolved', 'Closed'];
                    
                    let adminOptions = '<option value="">Unassigned</option>';
                    admins.forEach(admin => {
                        const selected = ticket.assigned_to === admin.id ? 'selected' : '';
                        adminOptions += `<option value="${admin.id}" ${selected}>${admin.first_name} ${admin.last_name}</option>`;
                    });

                    const statusOptions_html = statusOptions.map(s => 
                        `<option value="${s}" ${s === ticket.status ? 'selected' : ''}>${s}</option>`
                    ).join('');

                    const html = `
                        <div style="margin-bottom: 1.5rem;">
                            <h3 style="color: #00f0ff; margin-bottom: 0.5rem;">${htmlEscape(ticket.title)}</h3>
                            <p style="color: #c0c0d0; line-height: 1.6; margin-bottom: 1rem;">${htmlEscape(ticket.description)}</p>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                            <div>
                                <label class="form-label">Category</label>
                                <div style="color: #a0a0b0;">${htmlEscape(ticket.category)}</div>
                            </div>
                            <div>
                                <label class="form-label">Severity</label>
                                <div style="color: #ff6b6b; font-weight: 600;">${htmlEscape(ticket.severity)}</div>
                            </div>
                            <div>
                                <label class="form-label">Created By</label>
                                <div style="color: #a0a0b0;">${htmlEscape(ticket.first_name + ' ' + ticket.last_name)}</div>
                            </div>
                            <div>
                                <label class="form-label">Created Date</label>
                                <div style="color: #a0a0b0;">${new Date(ticket.created_at).toLocaleString()}</div>
                            </div>
                        </div>

                        <div style="border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Update Status</label>
                                <select id="statusSelect" class="form-control">
                                    ${statusOptions_html}
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Assign To Admin</label>
                                <select id="assignSelect" class="form-control">
                                    ${adminOptions}
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Notes</label>
                                <textarea id="notesText" class="form-control" placeholder="Add notes about status change..."></textarea>
                            </div>

                            <button class="btn btn-primary" style="width: 100%;" onclick="updateTicket(${ticket.id})">
                                Save Changes
                            </button>

                            <button class="btn" style="width: 100%; margin-top: 0.5rem; background: rgba(255, 255, 255, 0.1); color: #00f0ff; border: 1px solid #00f0ff;" onclick="openChat(${ticket.id})">
                                <i class="fas fa-comments"></i> View Chat
                            </button>
                        </div>
                    `;

                    document.getElementById('modalBody').innerHTML = html;
                    document.getElementById('modalTitle').textContent = `Ticket #${ticket.id}`;
                    document.getElementById('ticketModal').classList.add('active');
                }
            } catch (error) {
                alert('Error loading ticket');
            }
        }

        async function updateTicket(ticketId) {
            const newStatus = document.getElementById('statusSelect').value;
            const assignTo = document.getElementById('assignSelect').value;
            const notes = document.getElementById('notesText').value;

            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('ticket_id', ticketId);
            formData.append('status', newStatus);
            formData.append('notes', notes);

            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Also assign if changed
                    if (assignTo) {
                        const assignData = new FormData();
                        assignData.append('action', 'assign_ticket');
                        assignData.append('ticket_id', ticketId);
                        assignData.append('assign_to', assignTo);
                        await fetch(API_BASE, { method: 'POST', body: assignData });
                    }

                    alert('Ticket updated successfully');
                    closeModal();
                    location.reload();
                } else {
                    alert(data.message || 'Error updating ticket');
                }
            } catch (error) {
                alert('Network error');
            }
        }

        function openChat(ticketId) {
            window.open(`ticket_chat.php?ticket_id=${ticketId}`, '_blank', 'width=900,height=700');
        }

        function filterTickets() {
            const statusFilter = document.getElementById('statusFilter').value;
            const severityFilter = document.getElementById('severityFilter').value;
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();

            const rows = document.querySelectorAll('#ticketsTable tbody tr');
            const rows = document.querySelectorAll('#dataTable tbody tr');
            rows.forEach(row => {
                let show = true;

                if (statusFilter && row.dataset.status !== statusFilter) {
                    show = false;
                }

                if (severityFilter && row.dataset.severity !== severityFilter) {
                    show = false;
                }

                if (searchTerm && !row.dataset.searchtext.includes(searchTerm)) {
                    show = false;
                }

                row.style.display = show ? '' : 'none';
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }

        function closeModal() {
            document.getElementById('ticketModal').classList.remove('active');
        }

        function htmlEscape(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
