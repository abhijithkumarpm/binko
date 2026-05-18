<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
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

$message = '';
$messageType = '';

// Generate next Asset ID starting with FAIT-0001
$nextId = 'FAIT-0001';
try {
    $stmt = $pdo->query("SELECT asset_id FROM assets WHERE asset_id LIKE 'FAIT-%' ORDER BY id DESC LIMIT 1");
    if ($row = $stmt->fetch()) {
        $lastId = $row['asset_id'];
        if (preg_match('/FAIT-(\d+)/', $lastId, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextId = 'FAIT-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
    }
} catch (Exception $e) {}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset_id = trim($_POST['asset_id'] ?? $nextId);
    $device_type = trim($_POST['device_type'] ?? '');
    $model_name = trim($_POST['model_name'] ?? '');
    $serial_number = trim($_POST['serial_number'] ?? '');
    $assigned_to = trim($_POST['assigned_to'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    $status = trim($_POST['status'] ?? 'In Stock');

    // Validation
    if (empty($asset_id) || empty($device_type) || empty($model_name) || empty($branch)) {
        $message = 'Asset ID, Device Type, Model Name, and Branch are required.';
        $messageType = 'error';
    } else {
        try {
            // Check if asset ID already exists
            $stmt = $pdo->prepare('SELECT id FROM assets WHERE asset_id = ?');
            $stmt->execute([$asset_id]);
            if ($stmt->rowCount() > 0) {
                $message = 'Asset ID already exists.';
                $messageType = 'error';
            } else {
                // Insert asset
                $stmt = $pdo->prepare('
                    INSERT INTO assets (asset_id, device_type, model_name, serial_number, assigned_to, branch, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ');
                $stmt->execute([$asset_id, $device_type, $model_name, $serial_number, $assigned_to, $branch, $status]);
                
                header('Location: admin_dashboard.php?page=inventory');
                exit;
            }
        } catch (\PDOException $e) {
            $message = 'Error adding item: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get current user info
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New IT Asset | Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .add-user-container {
            min-height: 100vh;
            display: flex;
        }

        .sidebar {
            width: 280px;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--glass-border);
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }

        .sidebar-header {
            padding: 0 2rem 2rem;
            border-bottom: 1px solid var(--glass-border);
            margin-bottom: 2rem;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(to right, var(--text-main), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .sidebar-header p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .sidebar-nav {
            padding: 0 1rem;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(14, 165, 233, 0.1);
            color: var(--primary);
        }

        .nav-link i {
            margin-right: 12px;
            font-size: 1.2rem;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .page-header h1 {
            font-size: 2rem;
            margin: 0;
        }

        .back-link {
            background: rgba(14, 165, 233, 0.1);
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: var(--primary);
            color: white;
        }

        .form-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 2rem;
            max-width: 800px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            color: var(--text-main);
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            width: 100%;
            padding: 12px 15px;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: var(--text-main);
            font-family: 'Outfit', sans-serif;
            outline: none;
            transition: border-color 0.3s;
            font-size: 1rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
        }

        .form-select {
            cursor: pointer;
        }

        .form-select option {
            background: var(--bg-dark);
            color: var(--text-main);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .message.success {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #22c55e;
        }

        .message.error {
            background: rgba(244, 63, 94, 0.15);
            border: 1px solid rgba(244, 63, 94, 0.3);
            color: #f43f5e;
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-main);
            padding: 12px 24px;
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-card {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="bg-shape bg-shape-1"></div>
    <div class="bg-shape bg-shape-2"></div>

    <div class="add-user-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
                <p>Welcome, <?php echo htmlspecialchars($currentUser['first_name']); ?>!</p>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="admin_dashboard.php?page=overview" class="nav-link">
                        <i>📊</i> Overview
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_dashboard.php?page=users" class="nav-link">
                        <i>👥</i> User Management
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_dashboard.php?page=inventory" class="nav-link active">
                        <i>📦</i> IT Inventory
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_dashboard.php?page=tickets" class="nav-link">
                        <i>🎫</i> IT Ticketing
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_dashboard.php?page=reports" class="nav-link">
                        <i>📈</i> Reports
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_dashboard.php?page=settings" class="nav-link">
                        <i>⚙️</i> Settings
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="page-header">
                <h1>Add New IT Asset</h1>
                <a href="admin_dashboard.php?page=inventory" class="back-link">← Back to Inventory</a>
            </header>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="message <?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="asset_id">Asset ID</label>
                            <input type="text" id="asset_id" name="asset_id" class="form-control" value="<?php echo htmlspecialchars($asset_id ?? $nextId); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="device_type">Device Type</label>
                            <select id="device_type" name="device_type" class="form-select" required>
                                <option value="">-- Select Type --</option>
                                <option value="Laptop" <?php echo (($device_type ?? '') === 'Laptop') ? 'selected' : ''; ?>>Laptop</option>
                                <option value="Desktop" <?php echo (($device_type ?? '') === 'Desktop') ? 'selected' : ''; ?>>Desktop</option>
                                <option value="Printer" <?php echo (($device_type ?? '') === 'Printer') ? 'selected' : ''; ?>>Printer</option>
                                <option value="Router" <?php echo (($device_type ?? '') === 'Router') ? 'selected' : ''; ?>>Router</option>
                                <option value="Monitor" <?php echo (($device_type ?? '') === 'Monitor') ? 'selected' : ''; ?>>Monitor</option>
                                <option value="Other" <?php echo (($device_type ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="model_name">Model / Name</label>
                        <input type="text" id="model_name" name="model_name" class="form-control" value="<?php echo htmlspecialchars($model_name ?? ''); ?>" placeholder="E.g., Dell OptiPlex 7090" required>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="serial_number">Serial Number</label>
                            <input type="text" id="serial_number" name="serial_number" class="form-control" value="<?php echo htmlspecialchars($serial_number ?? ''); ?>" placeholder="Device Serial Number">
                        </div>
                        <div class="form-group">
                            <label for="assigned_to">Assigned To</label>
                            <input type="text" id="assigned_to" name="assigned_to" class="form-control" value="<?php echo htmlspecialchars($assigned_to ?? ''); ?>" placeholder="E.g., John Doe or Unassigned">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="branch">Branch / Location</label>
                            <select id="branch" name="branch" class="form-select" required>
                                <option value="">-- Select Branch --</option>
                                <option value="HEAD OFFICE - HO" <?php echo (($branch ?? '') === 'HEAD OFFICE - HO') ? 'selected' : ''; ?>>HEAD OFFICE - HO</option>
                                <option value="AL HAIR - HR" <?php echo (($branch ?? '') === 'AL HAIR - HR') ? 'selected' : ''; ?>>AL HAIR - HR</option>
                                <option value="CENTRAL STORE - CS" <?php echo (($branch ?? '') === 'CENTRAL STORE - CS') ? 'selected' : ''; ?>>CENTRAL STORE - CS</option>
                                <option value="AZIZIA - AZ" <?php echo (($branch ?? '') === 'AZIZIA - AZ') ? 'selected' : ''; ?>>AZIZIA - AZ</option>
                                <option value="OLD SHOP - OS" <?php echo (($branch ?? '') === 'OLD SHOP - OS') ? 'selected' : ''; ?>>OLD SHOP - OS</option>
                                <option value="NEW SHOP - NS" <?php echo (($branch ?? '') === 'NEW SHOP - NS') ? 'selected' : ''; ?>>NEW SHOP - NS</option>
                                <option value="RABWA - RA" <?php echo (($branch ?? '') === 'RABWA - RA') ? 'selected' : ''; ?>>RABWA - RA</option>
                                <option value="ATIKA - AT" <?php echo (($branch ?? '') === 'ATIKA - AT') ? 'selected' : ''; ?>>ATIKA - AT</option>
                                <option value="DAR AL BAIDA - DB" <?php echo (($branch ?? '') === 'DAR AL BAIDA - DB') ? 'selected' : ''; ?>>DAR AL BAIDA - DB</option>
                                <option value="FOOD HO - FHO" <?php echo (($branch ?? '') === 'FOOD HO - FHO') ? 'selected' : ''; ?>>FOOD HO - FHO</option>
                                <option value="FOOD DAR AL BAIDA - FDB" <?php echo (($branch ?? '') === 'FOOD DAR AL BAIDA - FDB') ? 'selected' : ''; ?>>FOOD DAR AL BAIDA - FDB</option>
                                <option value="FOOD AZIZIA - FAZ" <?php echo (($branch ?? '') === 'FOOD AZIZIA - FAZ') ? 'selected' : ''; ?>>FOOD AZIZIA - FAZ</option>
                                <option value="MADINAH GODOWN - MGD" <?php echo (($branch ?? '') === 'MADINAH GODOWN - MGD') ? 'selected' : ''; ?>>MADINAH GODOWN - MGD</option>
                                <option value="JEDDAH - JD" <?php echo (($branch ?? '') === 'JEDDAH - JD') ? 'selected' : ''; ?>>JEDDAH - JD</option>
                                <option value="HAIL - HL" <?php echo (($branch ?? '') === 'HAIL - HL') ? 'selected' : ''; ?>>HAIL - HL</option>
                                <option value="YANBU - YNB" <?php echo (($branch ?? '') === 'YANBU - YNB') ? 'selected' : ''; ?>>YANBU - YNB</option>
                                <option value="HAFAR AL BATIN - HF" <?php echo (($branch ?? '') === 'HAFAR AL BATIN - HF') ? 'selected' : ''; ?>>HAFAR AL BATIN - HF</option>
                                <option value="AZIZIA COSMETICS - CAZ" <?php echo (($branch ?? '') === 'AZIZIA COSMETICS - CAZ') ? 'selected' : ''; ?>>AZIZIA COSMETICS - CAZ</option>
                                <option value="DAR AL BAIDA COSMETICS - CDB" <?php echo (($branch ?? '') === 'DAR AL BAIDA COSMETICS - CDB') ? 'selected' : ''; ?>>DAR AL BAIDA COSMETICS - CDB</option>
                                <option value="AL AHSAA COSMETICS - CAA" <?php echo (($branch ?? '') === 'AL AHSAA COSMETICS - CAA') ? 'selected' : ''; ?>>AL AHSAA COSMETICS - CAA</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-select">
                                <option value="In Stock" <?php echo (($status ?? '') === 'In Stock') ? 'selected' : ''; ?>>In Stock</option>
                                <option value="Assigned" <?php echo (($status ?? '') === 'Assigned') ? 'selected' : ''; ?>>Assigned</option>
                                <option value="Repair" <?php echo (($status ?? '') === 'Repair') ? 'selected' : ''; ?>>Repair</option>
                                <option value="Decommissioned" <?php echo (($status ?? '') === 'Decommissioned') ? 'selected' : ''; ?>>Decommissioned</option>
                            </select>
                        </div>
                    </div>

                    <div class="btn-group">
                        <a href="admin_dashboard.php?page=inventory" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-primary">Add Asset</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>