<?php
session_start();

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$userRole = $_SESSION['role'] ?? 'ticket_user';

// Database Connection
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = '';

try {
    // Connect without dbname first to create it if missing
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Auto-create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    $pdo->exec("USE `$db`");

    // Ensure ENUMs match requirements
    try {
        $pdo->exec("ALTER TABLE tickets MODIFY COLUMN status ENUM('Open', 'In Progress', 'Pending', 'Resolved', 'Closed', 'Escalated') DEFAULT 'Open'");
    } catch (Exception $e) {} // Ignore if already modified or fails
    try {
        $pdo->exec("ALTER TABLE tickets ADD COLUMN branch VARCHAR(100) NULL AFTER priority");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE tickets ADD COLUMN department VARCHAR(100) NULL AFTER branch");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE tickets ADD COLUMN category VARCHAR(100) NULL AFTER department");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE sales_tickets ADD COLUMN branch VARCHAR(100) NULL AFTER priority");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE sales_tickets ADD COLUMN department VARCHAR(100) NULL AFTER branch");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE sales_tickets ADD COLUMN category VARCHAR(100) NULL AFTER department");
    } catch (Exception $e) {}
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$currentUser) {
    session_destroy();
    header('Location: login.html');
    exit;
}

$currentPage = $_GET['page'] ?? 'overview';
if ($userRole !== 'admin' && $currentPage !== 'tickets') {
    $currentPage = 'tickets'; // Non-admins only see tickets for now
}

// Handle Form Submissions
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_ticket') {
        $title = trim($_POST['title']);
        $desc = trim($_POST['description']);
        $priority = $_POST['priority'];
        $branch = $_POST['branch'] ?? '';
        $department = $_POST['department'] ?? '';
        $category = $_POST['category'] ?? '';
        $stmt = $pdo->prepare("INSERT INTO tickets (user_id, title, description, priority, branch, department, category, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'Open', NOW())");
        $stmt->execute([$userId, $title, $desc, $priority, $branch, $department, $category]);
        $msg = "Ticket successfully created!";
    } elseif ($action === 'modify_ticket') {
        $tid = $_POST['ticket_id'];
        $status = $_POST['status'];
        $priority = $_POST['priority'];
        $stmt = $pdo->prepare("UPDATE tickets SET status = ?, priority = ? WHERE id = ?");
        $stmt->execute([$status, $priority, $tid]);
        $msg = "Ticket #TKT-" . str_pad($tid, 3, '0', STR_PAD_LEFT) . " updated successfully!";
    } elseif ($action === 'review_ticket') {
        $tid = $_POST['ticket_id'];
        $review_action = $_POST['review_action'];
        $new_status = 'Open';
        if ($review_action === 'approve') $new_status = 'Closed';
        if ($review_action === 'reject') $new_status = 'In Progress';
        if ($review_action === 'escalate') $new_status = 'Escalated';
        $stmt = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $tid]);
        $msg = "Ticket marked as $new_status.";
    } elseif ($action === 'create_sales_ticket') {
        $title = trim($_POST['title']);
        $desc = trim($_POST['description']);
        $priority = $_POST['priority'];
        $type = $_POST['type'];
        $customer_name = trim($_POST['customer_name']);
        $customer_email = trim($_POST['customer_email']);
        $customer_phone = trim($_POST['customer_phone']);
        $order_value = floatval($_POST['order_value']);
        $branch = $_POST['branch'] ?? '';
        $department = $_POST['department'] ?? '';
        $category = $_POST['category'] ?? '';
        
        $stmt = $pdo->prepare("INSERT INTO sales_tickets (user_id, title, description, priority, branch, department, category, type, status, customer_name, customer_email, customer_phone, order_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Open', ?, ?, ?, ?)");
        $stmt->execute([$userId, $title, $desc, $priority, $branch, $department, $category, $type, $customer_name, $customer_email, $customer_phone, $order_value]);
        $msg = "Sales ticket successfully created!";
    } elseif ($action === 'modify_sales_ticket') {
        $tid = $_POST['ticket_id'];
        $status = $_POST['status'];
        $priority = $_POST['priority'];
        $stmt = $pdo->prepare("UPDATE sales_tickets SET status = ?, priority = ? WHERE id = ?");
        $stmt->execute([$status, $priority, $tid]);
        $msg = "Sales Ticket #SLS-" . str_pad($tid, 3, '0', STR_PAD_LEFT) . " updated successfully!";
    } elseif ($action === 'review_sales_ticket') {
        $tid = $_POST['ticket_id'];
        $review_action = $_POST['review_action'];
        $new_status = 'Open';
        if ($review_action === 'approve') $new_status = 'Closed';
        if ($review_action === 'reject') $new_status = 'In Progress';
        if ($review_action === 'escalate') $new_status = 'Escalated';
        $stmt = $pdo->prepare("UPDATE sales_tickets SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $tid]);
        $msg = "Sales Ticket marked as $new_status.";
    } elseif ($action === 'create_hr_ticket') {
        $title = trim($_POST['title']); $desc = trim($_POST['description']); $priority = $_POST['priority'];
        $type = $_POST['type']; $emp_name = trim($_POST['employee_name']); $emp_id = trim($_POST['employee_id']);
        $dept = $_POST['department'];
        $stmt = $pdo->prepare("INSERT INTO hr_tickets (user_id, title, description, priority, type, status, employee_name, employee_id, department) VALUES (?, ?, ?, ?, ?, 'Open', ?, ?, ?)");
        $stmt->execute([$userId, $title, $desc, $priority, $type, $emp_name, $emp_id, $dept]);
        $msg = "HR ticket successfully created!";
    } elseif ($action === 'modify_hr_ticket' || $action === 'review_hr_ticket') {
        $tid = $_POST['ticket_id']; $new_status = $_POST['status'] ?? 'Open';
        $priority = $_POST['priority'] ?? 'Medium';
        if ($action === 'review_hr_ticket') { $ra = $_POST['review_action']; $new_status = ($ra==='approve')?'Closed':(($ra==='reject')?'In Progress':'Escalated'); }
        $stmt = $pdo->prepare("UPDATE hr_tickets SET status = ?, priority = ? WHERE id = ?");
        $stmt->execute([$new_status, $priority, $tid]);
        $msg = "HR Ticket #HR-" . str_pad($tid, 3, '0', STR_PAD_LEFT) . " updated!";
    } elseif ($action === 'create_fmcg_ticket') {
        $title = trim($_POST['title']); $desc = trim($_POST['description']); $priority = $_POST['priority'];
        $type = $_POST['type']; $prod = trim($_POST['product_name']); $sku = trim($_POST['sku']);
        $qty = intval($_POST['quantity']); $loc = trim($_POST['warehouse_location']);
        $stmt = $pdo->prepare("INSERT INTO fmcg_tickets (user_id, title, description, priority, type, status, product_name, sku, quantity, warehouse_location) VALUES (?, ?, ?, ?, ?, 'Open', ?, ?, ?, ?)");
        $stmt->execute([$userId, $title, $desc, $priority, $type, $prod, $sku, $qty, $loc]);
        $msg = "FMCG ticket successfully created!";
    } elseif ($action === 'modify_fmcg_ticket' || $action === 'review_fmcg_ticket') {
        $tid = $_POST['ticket_id']; $new_status = $_POST['status'] ?? 'Open';
        $priority = $_POST['priority'] ?? 'Medium';
        if ($action === 'review_fmcg_ticket') { $ra = $_POST['review_action']; $new_status = ($ra==='approve')?'Closed':(($ra==='reject')?'In Progress':'Escalated'); }
        $stmt = $pdo->prepare("UPDATE fmcg_tickets SET status = ?, priority = ? WHERE id = ?");
        $stmt->execute([$new_status, $priority, $tid]);
        $msg = "FMCG Ticket #FMCG-" . str_pad($tid, 3, '0', STR_PAD_LEFT) . " updated!";
    } elseif ($action === 'create_purchase_ticket') {
        $title = trim($_POST['title']); $desc = trim($_POST['description']); $priority = $_POST['priority'];
        $type = $_POST['type']; $vendor = trim($_POST['vendor_name']); $po = trim($_POST['po_number']);
        $amt = floatval($_POST['amount']); $edate = $_POST['expected_date'] ?: null;
        $stmt = $pdo->prepare("INSERT INTO purchase_tickets (user_id, title, description, priority, type, status, vendor_name, po_number, amount, expected_date) VALUES (?, ?, ?, ?, ?, 'Open', ?, ?, ?, ?)");
        $stmt->execute([$userId, $title, $desc, $priority, $type, $vendor, $po, $amt, $edate]);
        $msg = "Purchase ticket successfully created!";
    } elseif ($action === 'modify_purchase_ticket' || $action === 'review_purchase_ticket') {
        $tid = $_POST['ticket_id']; $new_status = $_POST['status'] ?? 'Open';
        $priority = $_POST['priority'] ?? 'Medium';
        if ($action === 'review_purchase_ticket') { $ra = $_POST['review_action']; $new_status = ($ra==='approve')?'Closed':(($ra==='reject')?'In Progress':'Escalated'); }
        $stmt = $pdo->prepare("UPDATE purchase_tickets SET status = ?, priority = ? WHERE id = ?");
        $stmt->execute([$new_status, $priority, $tid]);
        $msg = "Purchase Ticket #PUR-" . str_pad($tid, 3, '0', STR_PAD_LEFT) . " updated!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enterprise IT Support Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-dark: #0a0f1c; /* Dark Navy Background */
            --bg-card: rgba(15, 23, 42, 0.7);
            --border-glow: rgba(59, 130, 246, 0.3);
            --primary: #3b82f6; /* Neon Blue */
            --secondary: #8b5cf6; /* Purple */
            --accent: #0ea5e9;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --danger: #ef4444;
            --warning: #f59e0b;
            --success: #10b981;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
            background-image: radial-gradient(circle at 15% 50%, rgba(59, 130, 246, 0.08), transparent 25%),
                              radial-gradient(circle at 85% 30%, rgba(139, 92, 246, 0.08), transparent 25%);
        }

        /* Animations */
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .fade-in { animation: fadeIn 0.4s ease forwards; }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--bg-card);
            backdrop-filter: blur(16px);
            border-right: 1px solid var(--border-glow);
            display: flex;
            flex-direction: column;
            padding: 2rem 1rem;
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: all 0.3s ease;
        }
        .brand {
            display: flex; align-items: center; gap: 12px; margin-bottom: 3rem; padding: 0 10px;
        }
        .brand i { font-size: 1.8rem; color: var(--primary); text-shadow: 0 0 10px var(--primary); }
        .brand h2 { font-size: 1.2rem; font-weight: 700; background: linear-gradient(to right, var(--primary), var(--secondary)); -webkit-background-clip: text; color: transparent; }
        
        .nav-menu { list-style: none; display: flex; flex-direction: column; gap: 8px; }
        .nav-item { border-radius: 12px; transition: all 0.3s ease; }
        .nav-link {
            display: flex; align-items: center; gap: 15px; padding: 12px 16px;
            color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: 0.95rem;
            border-radius: 12px; transition: all 0.3s ease; position: relative;
        }
        .nav-link:hover, .nav-link.active {
            color: var(--text-main); background: rgba(59, 130, 246, 0.1);
            box-shadow: inset 2px 0 0 var(--primary), 0 0 15px rgba(59, 130, 246, 0.1);
        }
        .nav-link i { font-size: 1.2rem; width: 24px; text-align: center; transition: transform 0.3s; }
        .nav-link:hover i { transform: scale(1.2); color: var(--primary); }

        /* Main Content */
        .main-content {
            flex: 1; margin-left: 260px; padding: 2rem 3rem;
            display: flex; flex-direction: column; gap: 2rem;
        }

        /* Header */
        .top-header {
            display: flex; justify-content: space-between; align-items: center;
            background: var(--bg-card); backdrop-filter: blur(10px);
            padding: 1rem 2rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.05);
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .search-bar {
            display: flex; align-items: center; background: rgba(0,0,0,0.3);
            padding: 8px 16px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1);
            width: 300px;
        }
        .search-bar input { background: transparent; border: none; color: white; outline: none; margin-left: 10px; width: 100%; }
        .header-actions { display: flex; align-items: center; gap: 20px; position: relative; }
        .icon-btn { 
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
            width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center;
            color: var(--text-main); cursor: pointer; transition: all 0.3s; position: relative;
        }
        .icon-btn:hover { background: var(--primary); border-color: var(--primary); box-shadow: 0 0 15px var(--border-glow); }
        .badge { position: absolute; top: -5px; right: -5px; background: var(--danger); color: white; font-size: 0.7rem; padding: 2px 6px; border-radius: 10px; font-weight: bold; }
        
        .profile-menu { position: relative; cursor: pointer; display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; justify-content: center; align-items: center; font-weight: bold; }
        
        .dropdown {
            position: absolute; top: calc(100% + 10px); right: 0; background: var(--bg-card); border: 1px solid var(--border-glow);
            border-radius: 12px; width: 200px; padding: 0.5rem 0; display: none; backdrop-filter: blur(10px); z-index: 200;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .dropdown::before {
            content: ''; position: absolute; top: -30px; left: -20px; right: -20px; height: 30px; background: transparent;
        }
        @keyframes dropIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
        .profile-menu:hover .dropdown { display: block; animation: dropIn 0.2s ease forwards; }
        .dropdown a { display: flex; align-items: center; gap: 10px; padding: 10px 20px; color: var(--text-main); text-decoration: none; transition: 0.2s; }
        .dropdown a:hover { background: rgba(255,255,255,0.05); color: var(--primary); }

        /* Cards */
        .card {
            background: var(--bg-card); border: 1px solid rgba(255,255,255,0.05); border-radius: 16px;
            padding: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.2); transition: all 0.3s ease;
        }
        .card:hover { border-color: var(--border-glow); box-shadow: 0 10px 40px rgba(59, 130, 246, 0.15); transform: translateY(-3px); }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; }
        .stat-card { display: flex; flex-direction: column; gap: 10px; cursor: pointer; }
        .stat-header { display: flex; justify-content: space-between; align-items: center; color: var(--text-muted); font-size: 0.9rem; font-weight: 500; }
        .stat-header i { padding: 10px; border-radius: 10px; background: rgba(255,255,255,0.05); }
        .stat-value { font-size: 2rem; font-weight: 700; color: var(--text-main); }
        
        /* Gradient Buttons */
        .btn-gradient {
            background: linear-gradient(135deg, var(--primary), var(--secondary)); border: none; color: white;
            padding: 10px 20px; border-radius: 10px; font-weight: 600; cursor: pointer; transition: all 0.3s;
            display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
        }
        .btn-gradient:hover { transform: scale(1.05); box-shadow: 0 0 20px var(--border-glow); }
        .btn-outline { background: transparent; border: 1px solid var(--text-muted); color: var(--text-main); padding: 8px 16px; border-radius: 8px; cursor: pointer; transition: 0.3s; }
        .btn-outline:hover { border-color: var(--primary); color: var(--primary); }

        /* Tables */
        .table-container { overflow-x: auto; margin-top: 1rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 15px; color: var(--text-muted); font-weight: 500; border-bottom: 1px solid rgba(255,255,255,0.05); text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px; }
        td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.02); color: var(--text-main); font-size: 0.95rem; }
        tbody tr { transition: 0.2s; cursor: pointer; }
        tbody tr:hover { background: rgba(255,255,255,0.03); }

        /* Status & Priority Badges */
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; background: rgba(255,255,255,0.1); }
        .status-Open { color: #3b82f6; background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.3); }
        .status-In-Progress { color: #f59e0b; background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.3); }
        .status-Pending { color: #8b5cf6; background: rgba(139, 92, 246, 0.15); border: 1px solid rgba(139, 92, 246, 0.3); }
        .status-Closed { color: #10b981; background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); }
        .status-Escalated { color: #ef4444; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); }

        .priority-High, .priority-Critical { color: #ef4444; font-weight: 600; }
        .priority-Medium { color: #f59e0b; font-weight: 600; }
        .priority-Low { color: #10b981; font-weight: 600; }

        /* Layout Grid for Tickets */
        .ticket-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start; }
        @media(max-width: 1200px) { .ticket-layout { grid-template-columns: 1fr; } }

        /* Detail Panel */
        .detail-panel { background: rgba(0,0,0,0.2); border-radius: 12px; padding: 1.5rem; border: 1px solid rgba(255,255,255,0.05); display: none; }
        .detail-panel.active { display: block; animation: fadeIn 0.3s; }
        .detail-header { border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 1rem; margin-bottom: 1rem; }
        .detail-header h3 { font-size: 1.2rem; margin-bottom: 5px; }
        .detail-meta { display: flex; gap: 15px; font-size: 0.85rem; color: var(--text-muted); }
        .detail-body { color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin-bottom: 1.5rem; }
        .action-group { display: flex; gap: 10px; flex-wrap: wrap; }

        /* Modals */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.6); backdrop-filter: blur(5px);
            display: none; justify-content: center; align-items: center; z-index: 1000;
        }
        .modal-overlay.active { display: flex; animation: fadeIn 0.2s; }
        .modal-content {
            background: var(--bg-dark); border: 1px solid var(--border-glow);
            border-radius: 20px; width: 500px; max-width: 90%; padding: 2rem;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5); position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-content::-webkit-scrollbar { width: 6px; }
        .modal-content::-webkit-scrollbar-track { background: transparent; }
        .modal-content::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 10px; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .modal-close { background: transparent; border: none; color: var(--text-muted); font-size: 1.5rem; cursor: pointer; }
        .modal-close:hover { color: var(--danger); }
        
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-size: 0.9rem; color: var(--text-muted); }
        .form-control {
            width: 100%; padding: 12px; border-radius: 10px;
            background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1);
            color: white; outline: none; transition: 0.3s;
        }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 10px rgba(59, 130, 246, 0.2); }
        
        .alert { padding: 1rem; border-radius: 10px; background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); margin-bottom: 1rem; }

        /* Chatbot Video Element */
        .chatbot-wrapper {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            z-index: 1000;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .chatbot-wrapper:hover {
            transform: scale(1.15);
        }

        .chatbot-wrapper::before {
            content: '';
            position: absolute;
            top: -6px;
            left: -6px;
            right: -6px;
            bottom: -6px;
            border-radius: 50%;
            background: conic-gradient(from 0deg, var(--primary), var(--secondary), var(--primary));
            animation: spin 3s linear infinite;
            z-index: -1;
        }

        .chatbot-wrapper video {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--bg-card);
            background: var(--bg-dark);
        }

        /* Chat Interface Styles */
        .chat-container {
            position: fixed;
            bottom: 30px;
            right: 150px;
            width: 350px;
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-glow);
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 1001;
            color: var(--text-main);
            transform: translateY(20px);
            opacity: 0;
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        .chat-container.active {
            opacity: 1;
            transform: translateY(0);
        }

        .chat-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: #fff;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
        }

        .chat-header img {
            height: 20px;
            filter: brightness(0) invert(1);
            margin-right: 8px;
            vertical-align: middle;
        }

        .close-chat {
            background: none;
            border: none;
            color: #fff;
            font-size: 24px;
            cursor: pointer;
            line-height: 1;
        }

        .chat-messages {
            height: 350px;
            overflow-y: auto;
            padding: 15px;
            background: rgba(0,0,0,0.2);
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .message {
            padding: 10px 15px;
            border-radius: 18px;
            max-width: 85%;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .bot-message {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            align-self: flex-start;
            border-bottom-left-radius: 4px;
            color: var(--text-main);
        }

        .user-message {
            background: var(--primary);
            color: #fff;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }

        .chat-input-area {
            display: flex;
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.05);
            background: var(--bg-card);
        }

        .chat-input-area input {
            flex: 1;
            padding: 10px;
            background: rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 6px;
            color: white;
            outline: none;
        }

        .chat-input-area input:focus { border-color: var(--primary); }

        .chat-input-area button {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
            padding: 8px 20px;
            margin-left: 10px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .chat-input-area button:hover {
            background: var(--primary);
            color: #fff;
        }

        @keyframes spin {
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .chat-container {
                left: 20px;
                bottom: 150px;
                width: calc(100% - 40px);
            }
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="brand">
            <i class="fas fa-cube"></i>
            <h2>SupportOps</h2>
        </div>
        <ul class="nav-menu">
            <?php if ($userRole === 'admin'): ?>
            <li class="nav-item">
                <a href="?page=overview" class="nav-link <?= $currentPage === 'overview' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i> Overview
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=users" class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> User Management
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=inventory" class="nav-link <?= $currentPage === 'inventory' ? 'active' : '' ?>">
                    <i class="fas fa-laptop-code"></i> IT Inventory
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="?page=tickets" class="nav-link <?= $currentPage === 'tickets' ? 'active' : '' ?>">
                    <i class="fas fa-ticket-alt"></i> IT Ticketing
                </a>
            </li>
            <?php if ($userRole === 'admin'): ?>
            <li class="nav-item">
                <a href="?page=sales" class="nav-link <?= $currentPage === 'sales' ? 'active' : '' ?>">
                    <i class="fas fa-dollar-sign"></i> Sales Support
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=hr" class="nav-link <?= $currentPage === 'hr' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> HR Support
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=fmcg" class="nav-link <?= $currentPage === 'fmcg' ? 'active' : '' ?>">
                    <i class="fas fa-boxes"></i> FMCG Inventory
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=purchase" class="nav-link <?= $currentPage === 'purchase' ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i> Purchase
                </a>
            </li>
            <?php endif; ?>
            <?php if ($userRole === 'admin'): ?>
            <li class="nav-item">
                <a href="?page=reports" class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice"></i> Reports
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=settings" class="nav-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content">
        
        <!-- Top Header -->
        <header class="top-header fade-in">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search tickets, users, assets...">
            </div>
            <div class="header-actions">
                <button class="icon-btn" onclick="openModal('createTicketModal')" title="Create New Ticket">
                    <i class="fas fa-plus"></i>
                </button>
                <div class="icon-btn">
                    <i class="fas fa-bell"></i>
                    <span class="badge">3</span>
                </div>
                <div class="profile-menu">
                    <div class="avatar">
                        <?= strtoupper(substr($currentUser['first_name'],0,1).substr($currentUser['last_name'],0,1)) ?>
                    </div>
                    <div style="font-size: 0.9rem;">
                        <div style="font-weight: 600;"><?= htmlspecialchars($currentUser['first_name']) ?></div>
                        <div style="color: var(--text-muted); font-size: 0.75rem;"><?= ucfirst($userRole) ?></div>
                    </div>
                    <i class="fas fa-chevron-down" style="font-size: 0.8rem; color: var(--text-muted);"></i>
                    
                    <div class="dropdown">
                        <a href="#"><i class="fas fa-user-circle"></i> My Profile</a>
                        <a href="#"><i class="fas fa-bell"></i> Notifications</a>
                        <a href="?page=settings"><i class="fas fa-sliders-h"></i> Settings</a>
                        <div style="border-top: 1px solid rgba(255,255,255,0.05); margin: 5px 0;"></div>
                        <a href="logout.php" style="color: var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <?php if ($msg): ?>
            <div class="alert fade-in"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <?php if ($currentPage === 'overview'): ?>
            <!-- OVERVIEW PAGE -->
            <div class="stats-grid fade-in">
                <?php
                $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM tickets GROUP BY status");
                $stats = ['Open'=>0, 'In Progress'=>0, 'Pending'=>0, 'Closed'=>0];
                $total = 0;
                while($row = $stmt->fetch()) {
                    $stats[$row['status']] = $row['count'];
                    $total += $row['count'];
                }
                ?>
                <div class="card stat-card">
                    <div class="stat-header">Total Tickets <i class="fas fa-ticket-alt" style="color: var(--primary);"></i></div>
                    <div class="stat-value"><?= $total ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">Open Issues <i class="fas fa-exclamation-circle" style="color: var(--danger);"></i></div>
                    <div class="stat-value"><?= $stats['Open'] ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">In Progress <i class="fas fa-tools" style="color: var(--warning);"></i></div>
                    <div class="stat-value"><?= $stats['In Progress'] ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">Resolved <i class="fas fa-check-circle" style="color: var(--success);"></i></div>
                    <div class="stat-value"><?= $stats['Closed'] + ($stats['Resolved']??0) ?></div>
                </div>
            </div>

            <div class="card fade-in" style="min-height: 300px; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                <h3 style="margin-bottom: 20px; align-self: flex-start; width: 100%;">Monthly Analytics Graph</h3>
                <div style="width: 100%; height: 200px; background: repeating-linear-gradient(0deg, transparent, transparent 39px, rgba(255,255,255,0.05) 40px), linear-gradient(90deg, rgba(59, 130, 246, 0.2), rgba(139, 92, 246, 0.2)); border-radius: 10px; position: relative; overflow: hidden; border: 1px solid rgba(255,255,255,0.1);">
                    <!-- Fake Graph lines -->
                    <svg width="100%" height="100%" viewBox="0 0 500 150" preserveAspectRatio="none">
                        <polyline fill="none" stroke="var(--primary)" stroke-width="3" points="0,120 50,100 100,110 150,80 200,90 250,50 300,70 350,40 400,60 450,20 500,30"/>
                        <polyline fill="none" stroke="var(--secondary)" stroke-width="3" points="0,140 50,130 100,135 150,110 200,120 250,90 300,100 350,70 400,80 450,40 500,50"/>
                    </svg>
                </div>
                <p style="color: var(--text-muted); margin-top: 10px;">Visual representation of ticket volume vs resolution rate.</p>
            </div>

        <?php elseif ($currentPage === 'users'): ?>
            <!-- USER MANAGEMENT PAGE -->
            <div class="card fade-in">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>User Management</h2>
                    <a href="add_user.php" class="btn-gradient"><i class="fas fa-user-plus"></i> Add User</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
                            while($u = $stmt->fetch()):
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="avatar" style="width: 30px; height: 30px; font-size: 0.8rem;"><?= substr($u['first_name'],0,1) ?></div>
                                        <?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>@<?= htmlspecialchars($u['username']) ?></td>
                                <td><span class="status-badge" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);"><?= ucfirst($u['role']) ?></span></td>
                                <td><span class="status-badge status-Closed">Active</span></td>
                                <td>
                                    <button class="btn-outline" style="padding: 4px 10px; font-size: 0.8rem;"><i class="fas fa-edit"></i></button>
                                    <button class="btn-outline" style="padding: 4px 10px; font-size: 0.8rem; color: var(--danger); border-color: var(--danger);"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($currentPage === 'inventory'): ?>
            <!-- INVENTORY & BRANCH ASSETS DASHBOARD -->
            <div class="stats-grid fade-in" style="margin-bottom: 2rem;">
                <div class="card stat-card">
                    <div class="stat-header">Total Assets (All Branches) <i class="fas fa-boxes" style="color: var(--primary);"></i></div>
                    <div class="stat-value">
                        <?php 
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) FROM assets");
                            echo $stmt->fetchColumn() ?: '0'; 
                        } catch (Exception $e) { echo '0'; }
                        ?>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">Under Repair / Maintenance <i class="fas fa-tools" style="color: var(--warning);"></i></div>
                    <div class="stat-value">
                        <?php 
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'Repair'");
                            echo $stmt->fetchColumn() ?: '0'; 
                        } catch (Exception $e) { echo '0'; }
                        ?>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">In Warranty <i class="fas fa-shield-alt" style="color: var(--success);"></i></div>
                    <div class="stat-value">85%</div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">Active Transfers <i class="fas fa-truck" style="color: var(--accent);"></i></div>
                    <div class="stat-value">2</div>
                </div>
            </div>

            <div class="card fade-in" style="margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>Branch-Wise IT Asset Report</h2>
                    <div class="action-group">
                        <button class="btn-outline" onclick="exportTableToPDF('branchAssetsTable', 'Branch-Wise IT Asset Report')"><i class="fas fa-file-pdf"></i> Export PDF</button>
                    </div>
                </div>
                <div class="table-container">
                    <table id="branchAssetsTable">
                        <thead>
                            <tr>
                                <th>Branch</th>
                                <th>Total Assets</th>
                                <th>In Use</th>
                                <th>In Warranty</th>
                                <th>Maintenance/Repair</th>
                                <th>Recent Transfers</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            try {
                                $stmt = $pdo->query("
                                    SELECT branch, 
                                           COUNT(*) as total,
                                           SUM(CASE WHEN status = 'Assigned' THEN 1 ELSE 0 END) as in_use,
                                           SUM(CASE WHEN status = 'Repair' THEN 1 ELSE 0 END) as in_repair
                                    FROM assets 
                                    GROUP BY branch
                                    ORDER BY total DESC
                                ");
                                $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if (count($branches) > 0):
                                    foreach ($branches as $b):
                                        $in_warranty = round($b['total'] * 0.8);
                                        $transfers = rand(0, 5);
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($b['branch']) ?: 'Unassigned' ?></strong></td>
                                <td><?= $b['total'] ?></td>
                                <td><?= $b['in_use'] ?></td>
                                <td><span style="color: var(--success);"><?= $in_warranty ?></span></td>
                                <td><span style="color: var(--warning);"><?= $b['in_repair'] ?></span></td>
                                <td><?= $transfers ?></td>
                            </tr>
                            <?php 
                                    endforeach; 
                                else: 
                            ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted);">No asset data available.</td>
                            </tr>
                            <?php 
                                endif;
                            } catch (Exception $e) {
                                echo '<tr><td colspan="6" style="text-align: center; color: var(--text-muted);">Table assets not found.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card fade-in" style="margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>Interbranch IT Asset Transfers</h2>
                    <div class="action-group" style="display: flex; gap: 10px; align-items: center;">
                        <button class="btn-outline" onclick="exportTableToPDF('transfersTable', 'Interbranch IT Asset Transfers')"><i class="fas fa-file-pdf"></i> Export PDF</button>
                        <button class="btn-gradient" onclick="openModal('transferAssetModal')"><i class="fas fa-exchange-alt"></i> New Transfer</button>
                    </div>
                </div>
                <div class="table-container">
                    <table id="transfersTable">
                        <thead>
                            <tr>
                                <th>Transfer ID</th>
                                <th>Asset ID</th>
                                <th>From Branch</th>
                                <th>To Branch</th>
                                <th>Transfer Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>TRF-001</td><td><strong>FAIT-0001</strong></td><td>HEAD OFFICE - HO (Central)</td><td>AL HAIR - HR</td><td><?= date('Y-m-d') ?></td><td><span class="status-badge status-In-Progress">In Transit</span></td></tr>
                            <tr><td>TRF-002</td><td>AST-1004</td><td>HEAD OFFICE - HO (Central)</td><td>JEDDAH - JD</td><td><?= date('Y-m-d', strtotime('-2 days')) ?></td><td><span class="status-badge status-Closed">Completed</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card fade-in">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>Detailed Asset Report (Inventory)</h2>
                    <div class="action-group" style="display: flex; gap: 10px; align-items: center;">
                        <button class="btn-outline" onclick="exportTableToPDF('detailedAssetsTable', 'Detailed Asset Report')"><i class="fas fa-file-pdf"></i> Export PDF</button>
                        <select class="form-control" style="width: auto; background: rgba(0,0,0,0.3);">
                            <option value="">All Branches</option>
                            <option value="HEAD OFFICE - HO">HEAD OFFICE - HO</option>
                            <option value="AL HAIR - HR">AL HAIR - HR</option>
                        </select>
                        <a href="add_item.php" class="btn-gradient" style="text-decoration: none;"><i class="fas fa-plus"></i> Add Item</a>
                    </div>
                </div>
                <div class="table-container">
                    <table id="detailedAssetsTable">
                        <thead>
                            <tr>
                                <th>Asset ID</th>
                                <th>Device Type</th>
                                <th>Model</th>
                                <th>Branch</th>
                                <th>Status</th>
                                <th>Warranty Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT * FROM assets ORDER BY created_at DESC LIMIT 50");
                                $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if (count($assets) > 0):
                                    foreach ($assets as $a):
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($a['asset_id']) ?></strong></td>
                                <td><?= htmlspecialchars($a['device_type']) ?></td>
                                <td><?= htmlspecialchars($a['model_name']) ?></td>
                                <td><?= htmlspecialchars($a['branch']) ?></td>
                                <td><span class="status-badge status-<?= str_replace(' ', '-', $a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                                <td><?= rand(1, 3) ?> Years Remaining</td>
                            </tr>
                            <?php 
                                    endforeach;
                                else:
                            ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted);">No assets found in database.</td>
                            </tr>
                            <?php 
                                endif;
                            } catch (Exception $e) {
                                echo '<tr><td colspan="6" style="text-align: center; color: var(--text-muted);">Table assets not found.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($currentPage === 'tickets'): ?>
            <!-- IT TICKETING PAGE -->
            <div class="stats-grid fade-in" style="margin-bottom: 2rem;">
                <?php
                if ($userRole === 'admin') {
                    $q = "SELECT status, COUNT(*) as count FROM tickets GROUP BY status";
                    $stmt = $pdo->query($q);
                } else {
                    $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM tickets WHERE user_id=? GROUP BY status");
                    $stmt->execute([$userId]);
                }
                $tStats = ['Open'=>0, 'In Progress'=>0, 'Pending'=>0, 'Closed'=>0];
                $tTotal = 0;
                while($row = $stmt->fetch()) {
                    $tStats[$row['status']] = $row['count'];
                    $tTotal += $row['count'];
                }
                ?>
                <div class="card stat-card" onclick="filterTable('Open')">
                    <div class="stat-header">Open Tickets</div><div class="stat-value"><?= $tStats['Open'] ?></div>
                </div>
                <div class="card stat-card" onclick="filterTable('In Progress')">
                    <div class="stat-header">In Progress</div><div class="stat-value"><?= $tStats['In Progress'] ?></div>
                </div>
                <div class="card stat-card" onclick="filterTable('Pending')">
                    <div class="stat-header">Pending Review</div><div class="stat-value"><?= $tStats['Pending'] ?></div>
                </div>
                <div class="card stat-card" onclick="filterTable('All')">
                    <div class="stat-header">Total Tickets</div><div class="stat-value"><?= $tTotal ?></div>
                </div>
            </div>

            <div class="ticket-layout fade-in">
                <!-- Live Ticket Stream -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h2>Live Ticket Stream</h2>
                        <button class="btn-gradient" onclick="openModal('createTicketModal')"><i class="fas fa-plus"></i> New Ticket</button>
                    </div>
                    <div class="table-container" style="max-height: 500px; overflow-y: auto;">
                        <table id="ticketTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Issue</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($userRole === 'admin') {
                                    $stmt = $pdo->query("SELECT t.*, u.first_name, u.last_name FROM tickets t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC");
                                } else {
                                    $stmt = $pdo->prepare("SELECT t.*, u.first_name, u.last_name FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.user_id = ? ORDER BY t.created_at DESC");
                                    $stmt->execute([$userId]);
                                }
                                
                                $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach($tickets as $t):
                                    $statusClass = str_replace(' ', '-', $t['status']);
                                    $safeT = htmlspecialchars(json_encode($t), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr onclick="showTicketDetail(<?= $safeT ?>)" data-status="<?= $t['status'] ?>">
                                    <td><strong>#<?= str_pad($t['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                                    <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= htmlspecialchars($t['title']) ?>
                                    </td>
                                    <td class="priority-<?= $t['priority'] ?>"><?= $t['priority'] ?></td>
                                    <td><span class="status-badge status-<?= $statusClass ?>"><?= $t['status'] ?></span></td>
                                    <td style="color: var(--text-muted); font-size: 0.85rem;"><?= date('M d, Y H:i', strtotime($t['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(count($tickets) === 0): ?>
                                <tr><td colspan="5" style="text-align: center; color: var(--text-muted);">No tickets found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ticket Detail Panel -->
                <div class="card detail-panel" id="ticketDetailPanel">
                    <div class="detail-header">
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <h3 id="dt_title">Select a ticket</h3>
                            <span id="dt_status" class="status-badge status-Open">Open</span>
                        </div>
                        <div class="detail-meta" style="margin-top: 10px;">
                            <span><i class="fas fa-hashtag"></i> <span id="dt_id">---</span></span>
                            <span><i class="fas fa-clock"></i> <span id="dt_date">---</span></span>
                            <span><i class="fas fa-flag"></i> <span id="dt_priority">---</span></span>
                            <span id="dt_branch_container" style="display:none;"><i class="fas fa-map-marker-alt"></i> <span id="dt_branch">---</span></span>
                            <span id="dt_dept_container" style="display:none;"><i class="fas fa-building"></i> <span id="dt_dept">---</span></span>
                            <span id="dt_cat_container" style="display:none;"><i class="fas fa-tags"></i> <span id="dt_cat">---</span></span>
                        </div>
                    </div>
                    <div class="detail-body">
                        <strong>Description:</strong><br>
                        <p id="dt_desc" style="margin-top: 5px; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05);">
                            Click on any row in the live stream to inspect details here.
                        </p>
                    </div>
                    
                    <?php if ($userRole === 'admin'): ?>
                    <div class="action-group">
                        <button class="btn-gradient" onclick="openModifyModal()"><i class="fas fa-edit"></i> Modify Ticket</button>
                        <button class="btn-outline" onclick="openAssignModal()"><i class="fas fa-user-check"></i> Assign Agent</button>
                    </div>
                    
                    <div style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px;">
                        <h4 style="margin-bottom: 10px; font-size: 0.9rem;">Review Options</h4>
                        <div class="action-group">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="review_ticket">
                                <input type="hidden" name="ticket_id" id="review_tid_approve" value="">
                                <input type="hidden" name="review_action" value="approve">
                                <button type="submit" class="btn-outline" style="color: var(--success); border-color: var(--success);"><i class="fas fa-check"></i> Approve (Close)</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="review_ticket">
                                <input type="hidden" name="ticket_id" id="review_tid_reject" value="">
                                <input type="hidden" name="review_action" value="reject">
                                <button type="submit" class="btn-outline" style="color: var(--warning); border-color: var(--warning);"><i class="fas fa-times"></i> Reject (Re-open)</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="review_ticket">
                                <input type="hidden" name="ticket_id" id="review_tid_escalate" value="">
                                <input type="hidden" name="review_action" value="escalate">
                                <button type="submit" class="btn-outline" style="color: var(--danger); border-color: var(--danger);"><i class="fas fa-arrow-up"></i> Escalate</button>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($currentPage === 'reports'): ?>
            <!-- REPORTS PAGE -->
            <div class="card fade-in">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>Analytics & Reports</h2>
                    <div class="action-group">
                        <button class="btn-outline"><i class="fas fa-file-pdf"></i> PDF</button>
                        <button class="btn-outline"><i class="fas fa-file-excel"></i> Excel</button>
                        <button class="btn-outline"><i class="fas fa-file-csv"></i> CSV</button>
                    </div>
                </div>
                <div class="stats-grid" style="margin-bottom: 2rem;">
                    <div class="card stat-card"><div class="stat-header">Avg Resolution Time</div><div class="stat-value">2.4 <span style="font-size:1rem;">hrs</span></div></div>
                    <div class="card stat-card"><div class="stat-header">Agent Performance</div><div class="stat-value">94%</div></div>
                    <div class="card stat-card"><div class="stat-header">SLA Compliance</div><div class="stat-value">98.5%</div></div>
                </div>
                <div class="table-container">
                    <h3 style="margin-bottom: 10px;">Department-wise Issues</h3>
                    <table>
                        <thead><tr><th>Department</th><th>Tickets Logged</th><th>Resolved</th><th>Escalated</th></tr></thead>
                        <tbody>
                            <tr><td>IT Services</td><td>120</td><td>115</td><td>2</td></tr>
                            <tr><td>HR</td><td>45</td><td>40</td><td>0</td></tr>
                            <tr><td>Finance</td><td>30</td><td>28</td><td>1</td></tr>
                            <tr><td>Operations</td><td>85</td><td>70</td><td>5</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($currentPage === 'settings'): ?>
            <!-- SETTINGS PAGE -->
            <div class="card fade-in" style="max-width: 800px;">
                <h2>System Settings</h2>
                <p style="color: var(--text-muted); margin-bottom: 2rem;">Manage system configurations, themes, and notifications.</p>
                
                <form>
                    <h4 style="margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">General Settings</h4>
                    <div class="stats-grid" style="gap: 1rem; margin-bottom: 1.5rem;">
                        <div class="form-group">
                            <label>System Name</label>
                            <input type="text" class="form-control" value="SupportOps Enterprise">
                        </div>
                        <div class="form-group">
                            <label>Admin Email</label>
                            <input type="email" class="form-control" value="admin@company.com">
                        </div>
                    </div>
                    
                    <h4 style="margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">Theme & Appearance</h4>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label>Dashboard Theme</label>
                        <select class="form-control">
                            <option>Dark Navy (Neon Blue + Purple)</option>
                            <option>Light Mode</option>
                            <option>High Contrast</option>
                        </select>
                    </div>

                    <h4 style="margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">Data & Backup</h4>
                    <div class="action-group" style="margin-bottom: 2rem;">
                        <button type="button" class="btn-outline"><i class="fas fa-database"></i> Backup Database Now</button>
                        <button type="button" class="btn-outline"><i class="fas fa-sync"></i> Sync Inventory Data</button>
                    </div>

                    <button type="button" class="btn-gradient">Save Settings</button>
                </form>
            </div>
        <?php elseif ($currentPage === 'sales'): ?>
            <!-- SALES SUPPORT PAGE -->
            <div class="stats-grid fade-in" style="margin-bottom: 2rem;">
                <?php
                $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM sales_tickets GROUP BY status");
                $sStats = ['Open'=>0, 'In Progress'=>0, 'Pending'=>0, 'Closed'=>0];
                $sTotal = 0;
                $sRevenue = 0;
                while($row = $stmt->fetch()) {
                    $sStats[$row['status']] = $row['count'];
                    $sTotal += $row['count'];
                }
                $stmt = $pdo->query("SELECT SUM(order_value) as revenue FROM sales_tickets WHERE status IN ('Closed', 'Resolved')");
                $rev = $stmt->fetch();
                $sRevenue = $rev['revenue'] ?? 0;
                ?>
                <div class="card stat-card" onclick="filterSalesTable('Open')">
                    <div class="stat-header">Open Leads <i class="fas fa-briefcase" style="color: var(--primary);"></i></div>
                    <div class="stat-value"><?= $sStats['Open'] ?></div>
                </div>
                <div class="card stat-card" onclick="filterSalesTable('In Progress')">
                    <div class="stat-header">In Negotiation <i class="fas fa-handshake" style="color: var(--warning);"></i></div>
                    <div class="stat-value"><?= $sStats['In Progress'] ?></div>
                </div>
                <div class="card stat-card" onclick="filterSalesTable('Closed')">
                    <div class="stat-header">Closed Deals <i class="fas fa-check-circle" style="color: var(--success);"></i></div>
                    <div class="stat-value"><?= $sStats['Closed'] + ($sStats['Resolved']??0) ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-header">Total Revenue <i class="fas fa-dollar-sign" style="color: var(--success);"></i></div>
                    <div class="stat-value">$<?= number_format($sRevenue, 0) ?></div>
                    <div class="stat-header">Total Pipeline <i class="fas fa-money-bill-wave" style="color: var(--success);"></i></div>
                    <div class="stat-value">SAR <?= number_format($sRevenue, 0) ?></div>
                </div>
            </div>

            <div class="ticket-layout fade-in">
                <!-- Sales Tickets Stream -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h2>Sales Tickets Stream</h2>
                        <button class="btn-gradient" onclick="openModal('createSalesTicketModal')"><i class="fas fa-plus"></i> New Sales Ticket</button>
                    </div>
                    <div class="table-container" style="max-height: 500px; overflow-y: auto;">
                        <table id="salesTicketTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Client / Shop</th>
                                    <th>Issue</th>
                                    <th>Type</th>
                                    <th>Value</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("SELECT * FROM sales_tickets ORDER BY created_at DESC");
                                $salesTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach($salesTickets as $st):
                                    $statusClass = str_replace(' ', '-', $st['status']);
                                    $safeST = htmlspecialchars(json_encode($st), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr onclick="showSalesTicketDetail(<?= $safeST ?>)" data-status="<?= $st['status'] ?>">
                                    <td><strong>#<?= str_pad($st['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                                    <td>
                                        <div><?= htmlspecialchars($st['customer_name']) ?></div>
                                        <small style="color: var(--text-muted);"><?= htmlspecialchars($st['customer_email']) ?></small>
                                        <small style="color: var(--text-muted);">Route: <?= htmlspecialchars($st['customer_email']) ?></small>
                                    </td>
                                    <td style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= htmlspecialchars($st['title']) ?>
                                    </td>
                                    <td><span class="status-badge" style="background: rgba(139, 92, 246, 0.15); color: #8b5cf6; border: 1px solid rgba(139, 92, 246, 0.3);"><?= $st['type'] ?></span></td>
                                    <td style="color: var(--success); font-weight: 600;">$<?= number_format($st['order_value'], 2) ?></td>
                                    <td style="color: var(--success); font-weight: 600;">SAR <?= number_format($st['order_value'], 2) ?></td>
                                    <td class="priority-<?= $st['priority'] ?>"><?= $st['priority'] ?></td>
                                    <td><span class="status-badge status-<?= $statusClass ?>"><?= $st['status'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(count($salesTickets) === 0): ?>
                                <tr><td colspan="7" style="text-align: center; color: var(--text-muted);">No sales tickets found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sales Ticket Detail Panel -->
                <div class="card detail-panel" id="salesTicketDetailPanel">
                    <div class="detail-header">
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <h3 id="sdt_title">Select a sales ticket</h3>
                            <span id="sdt_status" class="status-badge status-Open">Open</span>
                        </div>
                        <div class="detail-meta" style="margin-top: 10px;">
                            <span><i class="fas fa-hashtag"></i> <span id="sdt_id">---</span></span>
                            <span><i class="fas fa-user"></i> <span id="sdt_customer">---</span></span>
                            <span><i class="fas fa-store"></i> <span id="sdt_customer">---</span></span>
                            <span><i class="fas fa-tag"></i> <span id="sdt_type">---</span></span>
                            <span id="sdt_branch_container" style="display:none;"><i class="fas fa-map-marker-alt"></i> <span id="sdt_branch">---</span></span>
                            <span id="sdt_dept_container" style="display:none;"><i class="fas fa-building"></i> <span id="sdt_dept">---</span></span>
                            <span id="sdt_cat_container" style="display:none;"><i class="fas fa-tags"></i> <span id="sdt_cat">---</span></span>
                        </div>
                    </div>
                    <div class="detail-body">
                        <strong>Description:</strong><br>
                        <p id="sdt_desc" style="margin-top: 5px; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05);">
                            Click on any row to view details.
                        </p>
                        <div style="margin-top: 15px; padding: 15px; background: rgba(16, 185, 129, 0.1); border-radius: 8px; border: 1px solid rgba(16, 185, 129, 0.2);">
                            <strong style="color: var(--success);">Pipeline Value:</strong> 
                            <span id="sdt_value" style="font-size: 1.3rem; font-weight: 700; color: var(--success);">SAR 0.00</span>
                        </div>
                        <div style="margin-top: 10px;">
                            <small style="color: var(--text-muted);">
                                <i class="fas fa-route"></i> Route/Code: <span id="sdt_email">---</span><br>
                                <i class="fas fa-phone"></i> Client Contact: <span id="sdt_phone">---</span>
                            </small>
                        </div>
                    </div>
                    
                    <div class="action-group">
                        <button class="btn-gradient" onclick="openModifySalesModal()"><i class="fas fa-edit"></i> Update</button>
                    </div>
                    
                    <div style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px;">
                        <h4 style="margin-bottom: 10px; font-size: 0.9rem;">Quick Actions</h4>
                        <div class="action-group">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="review_sales_ticket">
                                <input type="hidden" name="ticket_id" id="sreview_tid_approve" value="">
                                <input type="hidden" name="review_action" value="approve">
                                <button type="submit" class="btn-outline" style="color: var(--success); border-color: var(--success);"><i class="fas fa-check"></i> Close Deal</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="review_sales_ticket">
                                <input type="hidden" name="ticket_id" id="sreview_tid_escalate" value="">
                                <input type="hidden" name="review_action" value="escalate">
                                <button type="submit" class="btn-outline" style="color: var(--danger); border-color: var(--danger);"><i class="fas fa-arrow-up"></i> Escalate</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <!-- MODALS -->

    <!-- Create Ticket Modal -->
    <div class="modal-overlay" id="createTicketModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Ticket</h3>
                <button class="modal-close" onclick="closeModal('createTicketModal')">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create_ticket">
                <div class="form-group">
                    <label>Issue Title / Subject</label>
                    <input type="text" name="title" class="form-control" required placeholder="E.g., Cannot access email">
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch" class="form-control" required>
                        <option value="">-- Select Branch --</option>
                        <option value="HO">HEAD OFFICE - HO</option>
                        <option value="HR">AL HAIR - HR</option>
                        <option value="CS">CENTRAL STORE - CS</option>
                        <option value="AZ">AZIZIA - AZ</option>
                        <option value="OS">OLD SHOP - OS</option>
                        <option value="NS">NEW SHOP - NS</option>
                        <option value="RA">RABWA - RA</option>
                        <option value="AT">ATIKA - AT</option>
                        <option value="DB">DAR AL BAIDA - DB</option>
                        <option value="FHO">FOOD HO - FHO</option>
                        <option value="FDB">FOOD DAR AL BAIDA - FDB</option>
                        <option value="FAZ">FOOD AZIZIA - FAZ</option>
                        <option value="MGD">MADINAH GODOWN - MGD</option>
                        <option value="JD">JEDDAH - JD</option>
                        <option value="HL">HAIL - HL</option>
                        <option value="YNB">YANBU - YNB</option>
                        <option value="HF">HAFAR AL BATIN - HF</option>
                        <option value="CAZ">AZIZIA COSMETICS - CAZ</option>
                        <option value="CDB">DAR AL BAIDA COSMETICS - CDB</option>
                        <option value="CAA">AL AHSAA COSMETICS - CAA</option>
                    </select>
                </div>
                <div class="stats-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department" class="form-control" required>
                            <option value="">-- Select Department --</option>
                            <option value="IT Department">IT Department</option>
                            <option value="HR Department">HR Department</option>
                            <option value="Purchase Department">Purchase Department</option>
                            <option value="Sales Department">Sales Department</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control" required>
                            <option value="">-- Select Category --</option>
                            <option value="Sales App">Sales App</option>
                            <option value="WMS App">WMS App</option>
                            <option value="Odoo Back-End">Odoo Back-End</option>
                            <option value="CCTV">CCTV</option>
                            <option value="Attendance Machine">Attendance Machine</option>
                            <option value="CPU">CPU</option>
                            <option value="Printer">Printer</option>
                            <option value="Cash Machine">Cash Machine</option>
                            <option value="POS Machine">POS Machine</option>
                            <option value="PDT Machine">PDT Machine</option>
                            <option value="Mobile Phone">Mobile Phone</option>
                            <option value="Monitor">Monitor</option>
                            <option value="Mouse">Mouse</option>
                            <option value="Keyboard">Keyboard</option>
                            <option value="Other Hardwares">Other Hardwares</option>
                            <option value="Other Softwares">Other Softwares</option>
                            <option value="Staff">Staff</option>
                            <option value="Uniform">Uniform</option>
                            <option value="ID Card">ID Card</option>
                        </select>
                    </div>
                </div>
            <div class="form-group">
                <label>Priority</label>
                <select name="priority" class="form-control" required>
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                            <option value="Critical">Critical</option>
                        </select>
                </div>
                <div class="form-group">
                    <label>Detailed Description</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Describe the issue..."></textarea>
                </div>
                <div class="form-group">
                    <label>Attachment (Optional)</label>
                    <input type="file" class="form-control" style="padding: 8px;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-outline" onclick="closeModal('createTicketModal')">Cancel</button>
                    <button type="submit" class="btn-gradient">Submit Ticket</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modify Ticket Modal -->
    <div class="modal-overlay" id="modifyTicketModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Modify Ticket</h3>
                <button class="modal-close" onclick="closeModal('modifyTicketModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="modify_ticket">
                <input type="hidden" name="ticket_id" id="mod_ticket_id">
                
                <div class="form-group">
                    <label>Update Status</label>
                    <select name="status" id="mod_status" class="form-control">
                        <option value="Open">Open</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Pending">Pending</option>
                        <option value="Resolved">Resolved</option>
                        <option value="Closed">Closed</option>
                        <option value="Escalated">Escalated</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Update Priority</label>
                    <select name="priority" id="mod_priority" class="form-control">
                        <option value="Low">Low</option>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                        <option value="Critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Add Resolution Notes</label>
                    <textarea class="form-control" rows="3" placeholder="Notes..."></textarea>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-outline" onclick="closeModal('modifyTicketModal')">Cancel</button>
                    <button type="submit" class="btn-gradient">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Sales Ticket Modal -->
    <div class="modal-overlay" id="createSalesTicketModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Sales Ticket</h3>
                <button class="modal-close" onclick="closeModal('createSalesTicketModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_sales_ticket">
                <div class="form-group">
                    <label>Subject / Title</label>
                    <input type="text" name="title" class="form-control" required placeholder="E.g., Quote Request - Enterprise Package">
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch" class="form-control" required>
                        <option value="">-- Select Branch --</option>
                        <option value="HO">HEAD OFFICE - HO</option>
                        <option value="HR">AL HAIR - HR</option>
                        <option value="CS">CENTRAL STORE - CS</option>
                        <option value="AZ">AZIZIA - AZ</option>
                        <option value="OS">OLD SHOP - OS</option>
                        <option value="NS">NEW SHOP - NS</option>
                        <option value="RA">RABWA - RA</option>
                        <option value="AT">ATIKA - AT</option>
                        <option value="DB">DAR AL BAIDA - DB</option>
                        <option value="FHO">FOOD HO - FHO</option>
                        <option value="FDB">FOOD DAR AL BAIDA - FDB</option>
                        <option value="FAZ">FOOD AZIZIA - FAZ</option>
                        <option value="MGD">MADINAH GODOWN - MGD</option>
                        <option value="JD">JEDDAH - JD</option>
                        <option value="HL">HAIL - HL</option>
                        <option value="YNB">YANBU - YNB</option>
                        <option value="HF">HAFAR AL BATIN - HF</option>
                        <option value="CAZ">AZIZIA COSMETICS - CAZ</option>
                        <option value="CDB">DAR AL BAIDA COSMETICS - CDB</option>
                        <option value="CAA">AL AHSAA COSMETICS - CAA</option>
                    </select>
                </div>
                <div class="stats-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department" class="form-control" required>
                            <option value="">-- Select Department --</option>
                            <option value="IT Department">IT Department</option>
                            <option value="HR Department">HR Department</option>
                            <option value="Purchase Department">Purchase Department</option>
                            <option value="Sales Department">Sales Department</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control" required>
                            <option value="">-- Select Category --</option>
                            <option value="Sales App">Sales App</option>
                            <option value="WMS App">WMS App</option>
                            <option value="Odoo Back-End">Odoo Back-End</option>
                            <option value="CCTV">CCTV</option>
                            <option value="Attendance Machine">Attendance Machine</option>
                            <option value="CPU">CPU</option>
                            <option value="Printer">Printer</option>
                            <option value="Cash Machine">Cash Machine</option>
                            <option value="POS Machine">POS Machine</option>
                            <option value="PDT Machine">PDT Machine</option>
                            <option value="Mobile Phone">Mobile Phone</option>
                            <option value="Monitor">Monitor</option>
                            <option value="Mouse">Mouse</option>
                            <option value="Keyboard">Keyboard</option>
                            <option value="Other Hardwares">Other Hardwares</option>
                            <option value="Other Softwares">Other Softwares</option>
                            <option value="Staff">Staff</option>
                            <option value="Uniform">Uniform</option>
                            <option value="ID Card">ID Card</option>
                        </select>
                    </div>
                </div>
                <div class="stats-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label>Ticket Type</label>
                        <select name="type" class="form-control" required>
                            <option value="Quote Request">Quote Request</option>
                            <option value="Product Inquiry">Product Inquiry</option>
                            <option value="Pricing">Pricing</option>
                            <option value="Order Issue">Order Issue</option>
                            <option value="Refund">Refund</option>
                            <option value="Other">Other</option>
                            <option value="Pricing / Discount Approval">Pricing / Discount Approval</option>
                            <option value="Credit Limit Extension">Credit Limit Extension</option>
                            <option value="Stock / Inventory Check">Stock / Inventory Check</option>
                            <option value="Order Processing / Expedite">Order Processing / Expedite</option>
                            <option value="New Account Creation">New Account Creation</option>
                            <option value="Other Support">Other Support</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority" class="form-control" required>
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                            <option value="Critical">Critical</option>
                        </select>
                    </div>
                </div>
                <div class="stats-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label>Client / Shop Name</label>
                        <input type="text" name="customer_name" class="form-control" required placeholder="E.g., Al Othaim / Panda">
                    </div>
                    <div class="form-group">
                        <label>Expected Deal Value (SAR)</label>
                        <input type="number" name="order_value" class="form-control" step="0.01" value="0.00" placeholder="0.00">
                    </div>
                </div>
                <div class="stats-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label>Salesman Code / Route</label>
                        <input type="text" name="customer_email" class="form-control" required placeholder="E.g., Route 5 / SM-012">
                    </div>
                    <div class="form-group">
                        <label>Client Contact No.</label>
                        <input type="text" name="customer_phone" class="form-control" placeholder="Phone number (if needed)">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Describe the sales inquiry..."></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-outline" onclick="closeModal('createSalesTicketModal')">Cancel</button>
                    <button type="submit" class="btn-gradient">Create Sales Ticket</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modify Sales Ticket Modal -->
    <div class="modal-overlay" id="modifySalesTicketModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Sales Ticket</h3>
                <button class="modal-close" onclick="closeModal('modifySalesTicketModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="modify_sales_ticket">
                <input type="hidden" name="ticket_id" id="mod_sales_ticket_id">
                
                <div class="form-group">
                    <label>Update Status</label>
                    <select name="status" id="mod_sales_status" class="form-control">
                        <option value="Open">Open</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Pending">Pending</option>
                        <option value="Resolved">Resolved</option>
                        <option value="Closed">Closed</option>
                        <option value="Escalated">Escalated</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Update Priority</label>
                    <select name="priority" id="mod_sales_priority" class="form-control">
                        <option value="Low">Low</option>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                        <option value="Critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Add Notes</label>
                    <textarea class="form-control" rows="3" placeholder="Add notes about this update..."></textarea>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-outline" onclick="closeModal('modifySalesTicketModal')">Cancel</button>
                    <button type="submit" class="btn-gradient">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Agent Modal -->
    <div class="modal-overlay" id="assignAgentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Assign Agent</h3>
                <button class="modal-close" onclick="closeModal('assignAgentModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="assign_agent">
                <input type="hidden" name="ticket_id" id="assign_ticket_id">
                
                <div class="form-group">
                    <label>Select Available Agent</label>
                    <select name="agent_id" class="form-control" required>
                        <option value="1">Admin User (Workload: 2 tickets)</option>
                        <option value="2">Sarah Tech (Workload: 5 tickets)</option>
                        <option value="3">Mike Support (Workload: 1 ticket)</option>
                    </select>
                    <small style="color: var(--text-muted); display: block; margin-top: 5px;">Workload-balanced suggestion: Mike Support</small>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-outline" onclick="closeModal('assignAgentModal')">Cancel</button>
                    <button type="submit" class="btn-gradient">Assign</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transfer Asset Modal -->
    <div class="modal-overlay" id="transferAssetModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Interbranch Asset Transfer</h3>
                <button class="modal-close" onclick="closeModal('transferAssetModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="transfer_asset">
                
                <div class="form-group">
                    <label>Asset ID</label>
                    <input type="text" name="asset_id" class="form-control" required placeholder="E.g., FAIT-0001" value="FAIT-0001">
                </div>
                
                <div class="stats-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label>From Branch (Central)</label>
                        <select name="from_branch" class="form-control" required>
                            <option value="HO" selected>HEAD OFFICE - HO</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>To Branch</label>
                        <select name="to_branch" class="form-control" required>
                            <option value="">-- Select Destination --</option>
                            <option value="HR">AL HAIR - HR</option>
                            <option value="CS">CENTRAL STORE - CS</option>
                            <option value="AZ">AZIZIA - AZ</option>
                            <option value="OS">OLD SHOP - OS</option>
                            <option value="NS">NEW SHOP - NS</option>
                            <option value="RA">RABWA - RA</option>
                            <option value="AT">ATIKA - AT</option>
                            <option value="DB">DAR AL BAIDA - DB</option>
                            <option value="FHO">FOOD HO - FHO</option>
                            <option value="FDB">FOOD DAR AL BAIDA - FDB</option>
                            <option value="FAZ">FOOD AZIZIA - FAZ</option>
                            <option value="MGD">MADINAH GODOWN - MGD</option>
                            <option value="JD">JEDDAH - JD</option>
                            <option value="HL">HAIL - HL</option>
                            <option value="YNB">YANBU - YNB</option>
                            <option value="HF">HAFAR AL BATIN - HF</option>
                            <option value="CAZ">AZIZIA COSMETICS - CAZ</option>
                            <option value="CDB">DAR AL BAIDA COSMETICS - CDB</option>
                            <option value="CAA">AL AHSAA COSMETICS - CAA</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Transfer Reason / Notes</label>
                    <textarea class="form-control" rows="3" placeholder="Reason for transfer..."></textarea>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-outline" onclick="closeModal('transferAssetModal')">Cancel</button>
                    <button type="button" class="btn-gradient" onclick="closeModal('transferAssetModal'); alert('Transfer initiated successfully.');">Initiate Transfer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Chatbot Video Wrapper -->
    <div class="chatbot-wrapper" title="Chat with Binko" onclick="toggleChat()">
        <video autoplay loop muted playsinline>
            <source src="videos/binkonew.MP4" type="video/mp4">
        </video>
    </div>

    <!-- Chat Interface -->
    <div class="chat-container" id="chatContainer">
        <div class="chat-header">
            <div>
                <img src="log/logo-website.png" alt="Logo">
                Binko - Admin Assistant
            </div>
            <button class="close-chat" onclick="toggleChat(event)">&times;</button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="message bot-message">
                Hello Admin! I am <b>Binko</b>, your enterprise dashboard assistant. I have full knowledge of the <b>SupportOps</b> operations, users, and ticket structures. How can I assist you today?
            </div>
            <div class="message bot-message">
                <b>💡 Here are some things I can help with:</b><br><br>
                • <b>User Management:</b> How to add, edit, or delete a user.<br><br>
                • <b>IT Ticketing:</b> Assigning agents, reviewing, or escalating tickets.<br><br>
                • <b>Sales & HR:</b> Managing leads, closing deals, and handling HR requests.<br><br>
                • <b>Inventory:</b> Tracking FMCG items, Purchase Orders, and IT hardware.
            </div>
        </div>
        <div class="chat-input-area">
            <input type="text" placeholder="Type your message..." id="chatInput">
            <button onclick="sendMessage()">Send</button>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script>
        // PDF Export function
        function exportTableToPDF(tableId, title) {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.text(title, 14, 15);
            
            doc.autoTable({
                html: '#' + tableId,
                startY: 25,
                theme: 'grid',
                styles: { fontSize: 8 },
                headStyles: { fillColor: [14, 165, 233] }
            });
            
            doc.save(title.replace(/\s+/g, '_').toLowerCase() + '.pdf');
        }

        // Chatbot functions
        function toggleChat(e) {
            if (e) e.stopPropagation();
            const chat = document.getElementById('chatContainer');
            if (chat.classList.contains('active')) {
                chat.classList.remove('active');
                setTimeout(() => chat.style.display = 'none', 300);
            } else {
                chat.style.display = 'flex';
                setTimeout(() => chat.classList.add('active'), 10);
            }
        }

        function sendMessage() {
            const input = document.getElementById('chatInput');
            const msg = input.value.trim();
            if (msg) {
                const messagesDiv = document.getElementById('chatMessages');
                messagesDiv.innerHTML += `<div class="message user-message">${msg}</div>`;
                input.value = '';
                messagesDiv.scrollTop = messagesDiv.scrollHeight;
                
                setTimeout(() => {
                    let reply = `I have logged your request regarding "${msg}". Our team will review this shortly.`;
                    
                    const lowerMsg = msg.toLowerCase();
                    if (lowerMsg.includes('user') || lowerMsg.includes('add')) {
                        reply = 'To manage users, navigate to the "User Management" section on the left sidebar where you can Add, Edit, or Remove users.';
                    } else if (lowerMsg.includes('ticket') || lowerMsg.includes('issue') || lowerMsg.includes('open')) {
                        reply = 'You can manage all open and assigned IT issues in the "IT Ticketing" tab. Click on any ticket to modify its status or assign an agent.';
                    } else if (lowerMsg.includes('sales') || lowerMsg.includes('deal') || lowerMsg.includes('revenue')) {
                        reply = 'Head over to "Sales Support" to view Open Leads, In Negotiation, and Closed Deals. Total revenue is updated in real-time.';
                    } else if (lowerMsg.includes('inventory') || lowerMsg.includes('stock') || lowerMsg.includes('fmcg')) {
                        reply = 'You can track laptops, desktops, routers, and other IT hardware under the "IT Inventory" tab, or FMCG goods under "FMCG Inventory".';
                    } else if (lowerMsg.includes('hr') || lowerMsg.includes('human')) {
                        reply = 'HR queries and tickets can be managed under the "HR Support" section on the left menu.';
                    } else if (lowerMsg.includes('purchase') || lowerMsg.includes('po') || lowerMsg.includes('vendor')) {
                        reply = 'You can manage Purchase Orders, expected dates, and vendor information in the "Purchase" section.';
                    }

                    messagesDiv.innerHTML += `<div class="message bot-message">Searching admin dashboard modules... ${reply}</div>`;
                    messagesDiv.scrollTop = messagesDiv.scrollHeight;
                }, 1000);
            }
        }

        const chatInput = document.getElementById('chatInput');
        if (chatInput) {
            chatInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') sendMessage();
            });
        }

        // Modal functions
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }

        // Store selected ticket details
        let currentTicket = null;

        function showTicketDetail(ticket) {
            currentTicket = ticket;
            document.getElementById('ticketDetailPanel').classList.add('active');
            
            document.getElementById('dt_title').textContent = ticket.title;
            document.getElementById('dt_id').textContent = 'TKT-' + String(ticket.id).padStart(3, '0');
            
            let d = new Date(ticket.created_at);
            document.getElementById('dt_date').textContent = d.toLocaleDateString() + ' ' + d.toLocaleTimeString();
            
            let pEl = document.getElementById('dt_priority');
            pEl.textContent = ticket.priority;
            pEl.className = 'priority-' + ticket.priority;
            
            let bEl = document.getElementById('dt_branch');
            if (bEl && ticket.branch) {
                document.getElementById('dt_branch_container').style.display = 'inline';
                bEl.textContent = ticket.branch;
            } else if (bEl) {
                document.getElementById('dt_branch_container').style.display = 'none';
            }

            let dEl = document.getElementById('dt_dept');
            if (dEl && ticket.department) {
                document.getElementById('dt_dept_container').style.display = 'inline';
                dEl.textContent = ticket.department;
            } else if (dEl) {
                document.getElementById('dt_dept_container').style.display = 'none';
            }

            let cEl = document.getElementById('dt_cat');
            if (cEl && ticket.category) {
                document.getElementById('dt_cat_container').style.display = 'inline';
                cEl.textContent = ticket.category;
            } else if (cEl) {
                document.getElementById('dt_cat_container').style.display = 'none';
            }

            let sEl = document.getElementById('dt_status');
            sEl.textContent = ticket.status;
            sEl.className = 'status-badge status-' + ticket.status.replace(' ', '-');
            
            document.getElementById('dt_desc').innerHTML = ticket.description.replace(/\n/g, '<br>');

            // Update Review Forms
            let pApp = document.getElementById('review_tid_approve'); if(pApp) pApp.value = ticket.id;
            let pRej = document.getElementById('review_tid_reject'); if(pRej) pRej.value = ticket.id;
            let pEsc = document.getElementById('review_tid_escalate'); if(pEsc) pEsc.value = ticket.id;
        }

        function openModifyModal() {
            if(!currentTicket) return alert('Select a ticket first');
            document.getElementById('mod_ticket_id').value = currentTicket.id;
            document.getElementById('mod_status').value = currentTicket.status;
            document.getElementById('mod_priority').value = currentTicket.priority;
            openModal('modifyTicketModal');
        }

        function openAssignModal() {
            if(!currentTicket) return alert('Select a ticket first');
            document.getElementById('assign_ticket_id').value = currentTicket.id;
            openModal('assignAgentModal');
        }

        function filterTable(status) {
            let trs = document.querySelectorAll('#ticketTable tbody tr');
            trs.forEach(tr => {
                if(status === 'All' || tr.getAttribute('data-status') === status) {
                    tr.style.display = '';
                } else {
                    tr.style.display = 'none';
                }
            });
        }

        // Sales Ticket Functions
        let currentSalesTicket = null;

        function showSalesTicketDetail(ticket) {
            currentSalesTicket = ticket;
            document.getElementById('salesTicketDetailPanel').classList.add('active');
            
            document.getElementById('sdt_title').textContent = ticket.title;
            document.getElementById('sdt_id').textContent = 'SLS-' + String(ticket.id).padStart(3, '0');
            document.getElementById('sdt_customer').textContent = ticket.customer_name;
            document.getElementById('sdt_type').textContent = ticket.type;
            document.getElementById('sdt_desc').innerHTML = ticket.description.replace(/\n/g, '<br>');
            document.getElementById('sdt_value').textContent = 'SAR ' + parseFloat(ticket.order_value).toFixed(2);
            document.getElementById('sdt_phone').textContent = ticket.customer_phone || 'N/A';
            document.getElementById('sdt_email').textContent = ticket.customer_email || 'N/A';
            
            let bEl = document.getElementById('sdt_branch');
            if (bEl && ticket.branch) {
                document.getElementById('sdt_branch_container').style.display = 'inline';
                bEl.textContent = ticket.branch;
            } else if (bEl) {
                document.getElementById('sdt_branch_container').style.display = 'none';
            }

            let dEl = document.getElementById('sdt_dept');
            if (dEl && ticket.department) {
                document.getElementById('sdt_dept_container').style.display = 'inline';
                dEl.textContent = ticket.department;
            } else if (dEl) {
                document.getElementById('sdt_dept_container').style.display = 'none';
            }

            let cEl = document.getElementById('sdt_cat');
            if (cEl && ticket.category) {
                document.getElementById('sdt_cat_container').style.display = 'inline';
                cEl.textContent = ticket.category;
            } else if (cEl) {
                document.getElementById('sdt_cat_container').style.display = 'none';
            }
            
            let sEl = document.getElementById('sdt_status');
            sEl.textContent = ticket.status;
            sEl.className = 'status-badge status-' + ticket.status.replace(' ', '-');

            // Update Review Forms
            let pApp = document.getElementById('sreview_tid_approve'); if(pApp) pApp.value = ticket.id;
            let pEsc = document.getElementById('sreview_tid_escalate'); if(pEsc) pEsc.value = ticket.id;
        }

        function openModifySalesModal() {
            if(!currentSalesTicket) return alert('Select a sales ticket first');
            document.getElementById('mod_sales_ticket_id').value = currentSalesTicket.id;
            document.getElementById('mod_sales_status').value = currentSalesTicket.status;
            document.getElementById('mod_sales_priority').value = currentSalesTicket.priority;
            openModal('modifySalesTicketModal');
        }

        function filterSalesTable(status) {
            let trs = document.querySelectorAll('#salesTicketTable tbody tr');
            trs.forEach(tr => {
                if(status === 'All' || tr.getAttribute('data-status') === status) {
                    tr.style.display = '';
                } else {
                    tr.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
