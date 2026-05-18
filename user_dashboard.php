<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// Redirect admins to admin dashboard
if ($_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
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
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit;
}

$userRole = $user['role'];

// Default to ticket_user if role is invalid or empty
if (!in_array($userRole, ['ticket_user', 'inventory_user', 'report_user', 'admin'])) {
    $userRole = 'ticket_user';
}

// Set default page based on user role
if (!isset($_GET['page'])) {
    if ($userRole === 'ticket_user') {
        $currentPage = 'ticketing';
    } elseif ($userRole === 'inventory_user') {
        $currentPage = 'inventory';
    } elseif ($userRole === 'report_user') {
        $currentPage = 'reports';
    } else {
        $currentPage = 'ticketing';
    }
} else {
    $currentPage = $_GET['page'];
}

// Restrict page access based on user role - ONLY ticketing and ticket-status for ticket_user
$allowedPages = [];
if ($userRole === 'ticket_user') {
    $allowedPages = ['ticketing', 'ticket-status'];
} elseif ($userRole === 'inventory_user') {
    $allowedPages = ['inventory'];
} elseif ($userRole === 'report_user') {
    $allowedPages = ['reports'];
}

if (!in_array($currentPage, $allowedPages)) {
    $currentPage = $allowedPages[0] ?? 'ticketing';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Coding Partner Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Roboto+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        /* Enhanced Dashboard Styles */
        :root {
            --neon-blue: #00f0ff;
            --neon-purple: #bf00ff;
            --neon-pink: #ff00aa;
            --glass-dark: rgba(10, 10, 30, 0.85);
            --glass-light: rgba(20, 20, 50, 0.6);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', sans-serif;
            font-family: 'Inter', sans-serif;
            background: #0a0a1a;
            color: #ffffff;
            overflow-x: hidden;
        }

        /* Animated Background */
        .bg-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: 
                radial-gradient(ellipse at 20% 50%, rgba(0, 240, 255, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 20%, rgba(191, 0, 255, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 50% 80%, rgba(255, 0, 170, 0.1) 0%, transparent 50%);
        }

        /* Glassmorphism Enhanced */
        .glass {
            background: var(--glass-dark);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            box-shadow: 
                0 8px 32px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        .glass-light {
            background: var(--glass-light);
            backdrop-filter: blur(15px) saturate(150%);
            -webkit-backdrop-filter: blur(15px) saturate(150%);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 20px;
        }

        /* Sidebar Enhanced */
        .sidebar {
            width: 300px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding: 2rem 0;
            z-index: 100;
            background: linear-gradient(180deg, var(--glass-dark) 0%, rgba(10, 10, 30, 0.95) 100%);
            backdrop-filter: blur(30px);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar:hover {
            box-shadow: 0 0 40px rgba(0, 240, 255, 0.1);
        }

        .sidebar-header {
            padding: 0 2rem 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 2rem;
        }

        .sidebar-header h2 {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            animation: gradientShift 3s ease infinite;
            background-size: 200% 200%;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.1), rgba(191, 0, 255, 0.1));
            border: 1px solid rgba(0, 240, 255, 0.2);
            border-radius: 20px;
            font-size: 0.85rem;
            margin-top: 1rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(0, 240, 255, 0.2); }
            50% { box-shadow: 0 0 20px 5px rgba(0, 240, 255, 0.1); }
        }

        .sidebar-nav {
            padding: 0 1rem;
        }

        .nav-item {
            margin-bottom: 0.5rem;
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px 20px;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            border-radius: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            font-weight: 500;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: linear-gradient(180deg, var(--neon-blue), var(--neon-purple));
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(0, 240, 255, 0.05);
            color: #ffffff;
            transform: translateX(5px);
        }

        .nav-link:hover::before {
            transform: scaleY(1);
        }

        .nav-link.active {
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.1), rgba(191, 0, 255, 0.1));
            color: #ffffff;
            border: 1px solid rgba(0, 240, 255, 0.2);
        }

        .nav-link.active::before {
            transform: scaleY(1);
        }

        .nav-icon {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }

        .nav-link:hover .nav-icon {
            transform: scale(1.2) rotate(5deg);
        }

        /* Main Content */
        .main-content {
            margin-left: 300px;
            padding: 2rem;
            min-height: 100vh;
        }

        /* Header Enhanced */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            position: relative;
        }

        .dashboard-header::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100px;
            height: 2px;
            background: linear-gradient(90deg, var(--neon-blue), transparent);
        }

        .dashboard-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ffffff, var(--neon-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: 0 5px 20px rgba(0, 240, 255, 0.3);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        /* Buttons Enhanced */
        .btn {
            padding: 12px 28px;
            border-radius: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-family: 'Inter', sans-serif;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            color: white;
            box-shadow: 0 5px 20px rgba(0, 240, 255, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 240, 255, 0.5);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--neon-blue);
            color: var(--neon-blue);
        }

        .btn-admin {
            background: linear-gradient(135deg, rgba(255, 0, 170, 0.2), rgba(191, 0, 255, 0.2));
            border: 1px solid rgba(255, 0, 170, 0.3);
            color: var(--neon-pink);
        }

        .btn-admin:hover {
            background: linear-gradient(135deg, rgba(255, 0, 170, 0.3), rgba(191, 0, 255, 0.3));
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 0, 170, 0.3);
        }

        /* Content Cards Enhanced */
        .content-card {
            padding: 2.5rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--neon-blue), var(--neon-purple), var(--neon-pink));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(0, 240, 255, 0.15);
        }

        .content-card:hover::before {
            opacity: 1;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .content-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: #ffffff;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            padding: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(0, 240, 255, 0.05) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 240, 255, 0.2);
        }

        .stat-card:hover::after {
            opacity: 1;
        }

        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.6);
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Table Enhanced */
        .table-container {
            overflow-x: auto;
            border-radius: 16px;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        .table th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 1px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .table td {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: all 0.2s ease;
        }

        .table tbody tr {
            background: rgba(255, 255, 255, 0.02);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .table tbody tr:hover {
            background: rgba(0, 240, 255, 0.05);
            transform: translateX(5px);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Status Badges Enhanced */
        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }

        .status-open {
            background: rgba(34, 197, 94, 0.15);
            color: #22c55e;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .status-pending {
            background: rgba(251, 191, 36, 0.15);
            color: #f59e0b;
            border: 1px solid rgba(251, 191, 36, 0.3);
        }

        .status-closed {
            background: rgba(244, 63, 94, 0.15);
            color: #f43f5e;
            border: 1px solid rgba(244, 63, 94, 0.3);
        }

        .status-badge::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            animation: blink 2s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Form Enhanced */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.8rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--neon-blue);
            background: rgba(0, 240, 255, 0.05);
            box-shadow: 0 0 30px rgba(0, 240, 255, 0.1);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 150px;
        }

        /* Live Chat Widget */
        .chat-widget {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .chat-toggle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 5px 30px rgba(0, 240, 255, 0.4);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-toggle:hover {
            transform: scale(1.1) rotate(10deg);
            box-shadow: 0 10px 40px rgba(0, 240, 255, 0.6);
        }

        .chat-toggle .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 20px;
            height: 20px;
            background: var(--neon-pink);
            border-radius: 50%;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-window {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 380px;
            height: 500px;
            max-height: calc(100vh - 120px);
            background: var(--glass-dark);
            backdrop-filter: blur(30px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            display: none;
            flex-direction: column;
            overflow: hidden;
            animation: slideUp 0.3s ease;
        }

        .chat-window.active {
            display: flex;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .chat-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.1), rgba(191, 0, 255, 0.1));
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .chat-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .chat-info h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        .chat-status {
            font-size: 0.8rem;
            color: #22c55e;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chat-status::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            animation: blink 2s infinite;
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
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 16px;
            font-size: 0.95rem;
            line-height: 1.5;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.received {
            background: rgba(255, 255, 255, 0.05);
            align-self: flex-start;
            border-bottom-left-radius: 4px;
        }

        .message.sent {
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.2), rgba(191, 0, 255, 0.2));
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }

        .chat-input-area {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            gap: 0.8rem;
        }

        .chat-input {
            flex: 1;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: all 0.3s ease;
        }

        .chat-input:focus {
            border-color: var(--neon-blue);
            background: rgba(0, 240, 255, 0.05);
        }

        .chat-send {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple));
            border: none;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-send:hover {
            transform: scale(1.1);
            box-shadow: 0 5px 20px rgba(0, 240, 255, 0.4);
        }

        /* Hover Effects & Animations */
        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 240, 255, 0.2);
        }

        .glow-effect {
            position: relative;
        }

        .glow-effect::after {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: inherit;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-purple), var(--neon-pink));
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
            filter: blur(10px);
        }

        .glow-effect:hover::after {
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1.5rem;
            }
            .dashboard-title {
                font-size: 2rem;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .chat-window {
                width: calc(100vw - 40px);
                right: -10px;
            }
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.02);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, var(--neon-blue), var(--neon-purple));
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, var(--neon-purple), var(--neon-blue));
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-left-color: var(--neon-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="bg-particles"></div>
    <div class="bg-shape bg-shape-1"></div>
    <div class="bg-shape bg-shape-2"></div>

    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header" data-aos="fade-right">
                <h2>Coding Partner</h2>
                <p style="color: rgba(255,255,255,0.6); font-size: 0.9rem;">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</p>
                <div class="user-badge">
                    <?php
                    $roleLabel = [
                        'ticket_user' => '🎫 Ticket User',
                        'inventory_user' => '📦 Inventory User',
                        'report_user' => '📈 Report User'
                    ];
                    echo $roleLabel[$userRole] ?? 'User';
                    ?>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <?php if ($userRole === 'inventory_user'): ?>
                    <div class="nav-item" data-aos="fade-right" data-aos-delay="100">
                        <a href="?page=inventory" class="nav-link <?php echo $currentPage === 'inventory' ? 'active' : ''; ?>">
                            <span class="nav-icon">📦</span>
                            IT Inventory
                        </a>
                    </div>
                <?php elseif ($userRole === 'report_user'): ?>
                    <div class="nav-item" data-aos="fade-right" data-aos-delay="100">
                        <a href="?page=reports" class="nav-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                            <span class="nav-icon">📈</span>
                            Reports & Analytics
                        </a>
                    </div>
                <?php endif; ?>
                
                <!-- Admin Dashboard Link -->
                <div class="nav-item" data-aos="fade-right" data-aos-delay="200">
                    <a href="admin_dashboard.php" class="nav-link glow-effect">
                        <span class="nav-icon">🔗</span>
                        Ticketing Dashboard
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header" data-aos="fade-up">
                <div>
                    <h1 class="dashboard-title">
                        <?php
                        switch($currentPage) {
                            case 'inventory': echo 'IT Inventory Management'; break;
                            case 'ticketing': echo 'Create Support Ticket'; break;
                            case 'ticket-status': echo 'My Tickets & Status'; break;
                            case 'reports': echo 'Reports & Analytics'; break;
                            default: echo 'Dashboard';
                        }
                        ?>
                    </h1>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                    </div>
                    <a href="logout.php" class="btn btn-outline">Logout</a>
                </div>
            </header>

            <?php if ($currentPage === 'inventory' && $userRole === 'inventory_user'): ?>
                <div class="content-card glass" data-aos="fade-up">
                    <div class="content-header">
                        <h2 class="content-title">Inventory Overview</h2>
                        <a href="#" class="btn btn-primary">Add New Item</a>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">1,247</div>
                            <div class="stat-label">Total Assets</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">892</div>
                            <div class="stat-label">Active Devices</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">156</div>
                            <div class="stat-label">Maintenance Due</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">45</div>
                            <div class="stat-label">Out of Warranty</div>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Asset ID</th>
                                    <th>Type</th>
                                    <th>Model</th>
                                    <th>Status</th>
                                    <th>Location</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>AST-001</td>
                                    <td>Laptop</td>
                                    <td>Dell XPS 13</td>
                                    <td><span class="status-badge status-open">Active</span></td>
                                    <td>Office A</td>
                                    <td><a href="#" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.9rem;">Edit</a></td>
                                </tr>
                                <tr>
                                    <td>AST-002</td>
                                    <td>Desktop</td>
                                    <td>HP Elite</td>
                                    <td><span class="status-badge status-pending">Maintenance</span></td>
                                    <td>Office B</td>
                                    <td><a href="#" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.9rem;">Edit</a></td>
                                </tr>
                                <tr>
                                    <td>AST-003</td>
                                    <td>Monitor</td>
                                    <td>ASUS 27"</td>
                                    <td><span class="status-badge status-open">Active</span></td>
                                    <td>Office A</td>
                                    <td><a href="#" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.9rem;">Edit</a></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($currentPage === 'ticketing' && $userRole === 'ticket_user'): ?>
                <div class="content-card glass" data-aos="fade-up">
                    <div class="content-header">
                        <h2 class="content-title">Create New Support Ticket</h2>
                    </div>
                    <form id="ticketForm">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Subject</label>
                                <input type="text" name="title" class="form-control" placeholder="Brief description of the issue" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-control" required>
                                    <option value="">Select Priority</option>
                                    <option value="Low">Low</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="High">High</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="5" placeholder="Detailed description of the issue" required></textarea>
                        </div>
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-paper-plane" style="margin-right: 8px;"></i>
                                Submit Ticket
                            </button>
                            <button type="reset" class="btn btn-outline">Clear Form</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($currentPage === 'ticket-status' && $userRole === 'ticket_user'): ?>
                <div class="content-card glass" data-aos="fade-up">
                    <div class="content-header">
                        <h2 class="content-title">My Tickets & Status</h2>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">23</div>
                            <div class="stat-label">Open Tickets</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">15</div>
                            <div class="stat-label">In Progress</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">8</div>
                            <div class="stat-label">Resolved Today</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">2</div>
                            <div class="stat-label">Overdue</div>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Ticket ID</th>
                                    <th>Subject</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Assigned To</th>
                                    <th>Created</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC");
                                $stmt->execute([$userId]);
                                $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($tickets) > 0) {
                                    foreach ($tickets as $ticket) {
                                        $priorityColor = '';
                                        switch($ticket['priority']) {
                                            case 'Critical':
                                            case 'High': $priorityColor = '#f43f5e'; break;
                                            case 'Medium': $priorityColor = '#f59e0b'; break;
                                            case 'Low': $priorityColor = '#22c55e'; break;
                                        }

                                        $statusClass = '';
                                        switch($ticket['status']) {
                                            case 'Open': $statusClass = 'status-open'; break;
                                            case 'In Progress': $statusClass = 'status-pending'; break;
                                            case 'Resolved':
                                            case 'Closed': $statusClass = 'status-closed'; break;
                                        }

                                        echo '<tr>';
                                        echo '<td><strong style="color: var(--neon-blue);">TKT-'.str_pad($ticket['id'], 3, '0', STR_PAD_LEFT).'</strong></td>';
                                        echo '<td>'.htmlspecialchars($ticket['title']).'</td>';
                                        echo '<td><span style="color: '.$priorityColor.'; font-weight: 600;">'.htmlspecialchars($ticket['priority']).'</span></td>';
                                        echo '<td><span class="status-badge '.$statusClass.'">'.htmlspecialchars($ticket['status']).'</span></td>';
                                        echo '<td>Admin</td>';
                                        echo '<td>'.date('Y-m-d', strtotime($ticket['created_at'])).'</td>';
                                        echo '<td><a href="view_ticket.php?id='.$ticket['id'].'" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.9rem;">View</a></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="7" style="text-align: center;">No tickets found.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($currentPage === 'reports' && $userRole === 'report_user'): ?>
                <div class="content-card glass" data-aos="fade-up">
                    <div class="content-header">
                        <h2 class="content-title">Reports & Analytics</h2>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">94.2%</div>
                            <div class="stat-label">System Uptime</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">2.3hrs</div>
                            <div class="stat-label">Avg Resolution Time</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">156</div>
                            <div class="stat-label">Tickets This Month</div>
                        </div>
                        <div class="stat-card glass-light hover-lift">
                            <div class="stat-value">98%</div>
                            <div class="stat-label">User Satisfaction</div>
                        </div>
                    </div>
                    <div class="chart-container" style="height: 400px; position: relative;">
                        <canvas id="reportsChart"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Live Chat Widget -->
    <div class="chat-widget">
        <button class="chat-toggle" id="chatToggle" onclick="toggleChat()">
            <i class="fas fa-comments"></i>
            <span class="badge">1</span>
        </button>
        <div class="chat-window" id="chatWindow">
            <div class="chat-header">
                <div class="chat-avatar">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="chat-info">
                    <h4>Admin Support</h4>
                    <div class="chat-status">Online - Ready to help</div>
                </div>
                <button onclick="toggleChat()" style="background: none; border: none; color: rgba(255,255,255,0.6); cursor: pointer; margin-left: auto;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="message received">
                    Hello! How can I assist you today? 👋
                </div>
            </div>
            <div class="chat-input-area">
                <input type="text" class="chat-input" id="chatInput" placeholder="Type your message..." onkeypress="handleKeyPress(event)">
                <button class="chat-send" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Initialize AOS animations
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 50
        });

        // Chat functionality
        function toggleChat() {
            const chatWindow = document.getElementById('chatWindow');
            chatWindow.classList.toggle('active');
            if (chatWindow.classList.contains('active')) {
                document.getElementById('chatInput').focus();
            }
        }

        function sendMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            if (message) {
                addMessage(message, 'sent');
                input.value = '';
                
                // Simulate admin response
                setTimeout(() => {
                    const responses = [
                        "Thank you for your message! I'll look into it right away.",
                        "I understand your concern. Let me check that for you.",
                        "Could you provide more details about the issue?",
                        "I'm checking our system now. One moment please.",
                        "That's a great question! Here's what I found..."
                    ];
                    const randomResponse = responses[Math.floor(Math.random() * responses.length)];
                    addMessage(randomResponse, 'received');
                }, 1000);
            }
        }

        function addMessage(text, type) {
            const messagesContainer = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.textContent = text;
            messagesContainer.appendChild(messageDiv);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }

        // Form submission
        document.getElementById('ticketForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i> Submitting...';
            submitBtn.disabled = true;

            const formData = new FormData(this);
            fetch('submit_ticket.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    this.reset();
                    // Optionally, reload the page or fetch new tickets
                    window.location.href = '?page=ticket-status';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while submitting the ticket.');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Initialize Chart.js for reports page
        <?php if ($currentPage === 'reports'): ?>
        const ctx = document.getElementById('reportsChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(0, 240, 255, 0.5)');
        gradient.addColorStop(1, 'rgba(191, 0, 255, 0.1)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Tickets Resolved',
                    data: [45, 52, 38, 61, 49, 53],
                    backgroundColor: gradient,
                    borderColor: 'rgba(0, 240, 255, 1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgba(0, 240, 255, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        }
                    }
                }
            }
        });
        <?php endif; ?>

        // Add smooth scrolling and other interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to all cards
            const cards = document.querySelectorAll('.stat-card, .content-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add typing effect to dashboard title
            const title = document.querySelector('.dashboard-title');
            if (title) {
                const text = title.textContent;
                title.textContent = '';
                let i = 0;
                function typeWriter() {
                    if (i < text.length) {
                        title.textContent += text.charAt(i);
                        i++;
                        setTimeout(typeWriter, 50);
                    }
                }
                setTimeout(typeWriter, 500);
            }
        });

        // Particle effect on mouse move
        document.addEventListener('mousemove', function(e) {
            const particles = document.querySelector('.bg-particles');
            const x = e.clientX / window.innerWidth;
            const y = e.clientY / window.innerHeight;
            
            particles.style.transform = `translate(${x * 20 - 10}px, ${y * 20 - 10}px)`;
        });
    </script>
</body>
</html>