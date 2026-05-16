# IT Ticketing System - Complete Architecture Documentation

## 📋 Executive Summary

This document provides a comprehensive overview of the IT Support Ticketing System, detailing its architecture, database schema, API design, and real-time communication mechanisms.

---

## 1. System Architecture Overview

### 1.1 High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                        PRESENTATION LAYER                        │
├─────────────────┬──────────────────────────┬────────────────────┤
│  User Portal    │   Admin Dashboard        │   Chat Interface   │
│  (it_ticketing  │   (admin_tickets.php)    │   (ticket_chat.php)│
│   .php)         │                          │                    │
└────────┬────────┴──────────────┬───────────┴──────────┬──────────┘
         │                       │                      │
┌────────▼───────────────────────▼──────────────────────▼──────────┐
│                      API LAYER                                    │
│                   (api_tickets.php)                              │
│  RESTful Endpoints for all operations                            │
│  - Authentication & Authorization                               │
│  - CRUD Operations                                              │
│  - Real-time Message Handling                                   │
│  - Status Management                                            │
└────────┬────────────────────────────────────────────────────────┘
         │
┌────────▼────────────────────────────────────────────────────────┐
│                    BUSINESS LOGIC LAYER                          │
│  - Ticket Lifecycle Management                                  │
│  - Status Transitions & Validation                              │
│  - Message Processing                                           │
│  - Access Control & Permissions                                 │
└────────┬────────────────────────────────────────────────────────┘
         │
┌────────▼────────────────────────────────────────────────────────┐
│                    DATABASE LAYER (MySQL)                        │
│  - Users Table                                                  │
│  - Tickets Table                                                │
│  - Ticket Messages Table                                        │
│  - Ticket Status History Table                                  │
│  - Ticket Attachments Table                                     │
└─────────────────────────────────────────────────────────────────┘
```

### 1.2 Component Interaction Flow

```
                    USER/ADMIN
                        │
                        ▼
            ┌──────────────────────┐
            │  Frontend Interface  │
            │   (JavaScript/HTML)  │
            └──────────┬───────────┘
                       │
                       │ HTTP/AJAX
                       ▼
            ┌──────────────────────┐
            │   api_tickets.php    │
            │  (API Endpoints)     │
            └──────────┬───────────┘
                       │
         ┌─────────────┼─────────────┐
         │             │             │
         ▼             ▼             ▼
    ┌────────┐   ┌────────┐   ┌────────┐
    │ Create │   │ Update │   │ Query  │
    │Ticket  │   │Status  │   │Message │
    └───┬────┘   └───┬────┘   └───┬────┘
        │            │            │
        └────────────┼────────────┘
                     │
                     ▼
            ┌──────────────────────┐
            │    MySQL Database    │
            └──────────────────────┘
                     │
        ┌────────────┼────────────┐
        │            │            │
        ▼            ▼            ▼
    ┌────────┐  ┌────────┐  ┌────────┐
    │Tickets │  │Messages│  │History │
    │& Users │  │& Chat  │  │& Logs  │
    └────────┘  └────────┘  └────────┘
```

---

## 2. Database Schema

### 2.1 Users Table
```sql
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` VARCHAR(50) NOT NULL UNIQUE,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `role` ENUM('admin', 'ticket_user', 'inventory_user', 'report_user') DEFAULT 'ticket_user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 2.2 Tickets Table (Enhanced)
```sql
CREATE TABLE `tickets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,                          -- Ticket creator
    `title` VARCHAR(255) NOT NULL,                   -- Ticket subject
    `description` TEXT NOT NULL,                     -- Detailed issue description
    `category` VARCHAR(50) DEFAULT 'General',        -- Hardware, Software, Network, etc.
    `severity` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
    `priority` ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    `status` ENUM('Open', 'In Progress', 'Pending Vendor', 'Resolved', 'Closed') DEFAULT 'Open',
    `assigned_to` INT DEFAULT NULL,                  -- Admin assigned to ticket
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `resolution_time` DATETIME DEFAULT NULL,         -- When ticket was resolved
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX idx_ticket_user (user_id),
    INDEX idx_ticket_status (status),
    INDEX idx_ticket_created (created_at)
);
```

### 2.3 Ticket Messages Table (Chat System)
```sql
CREATE TABLE `ticket_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,                        -- Reference to ticket
    `sender_id` INT NOT NULL,                        -- User who sent message
    `message` TEXT NOT NULL,                         -- Message content
    `message_type` ENUM('text', 'system', 'status_update') DEFAULT 'text',
    `is_read` BOOLEAN DEFAULT FALSE,                 -- Read status for notifications
    `read_at` DATETIME DEFAULT NULL,                 -- Timestamp when read
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX idx_ticket (ticket_id),
    INDEX idx_sender (sender_id),
    INDEX idx_created (created_at)
);
```

### 2.4 Ticket Status History Table
```sql
CREATE TABLE `ticket_status_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,                        -- Reference to ticket
    `old_status` VARCHAR(50) DEFAULT NULL,           -- Previous status
    `new_status` VARCHAR(50) NOT NULL,               -- New status
    `changed_by` INT NOT NULL,                       -- Admin who changed status
    `notes` TEXT,                                    -- Reason for change
    `changed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);
```

### 2.5 Ticket Attachments Table
```sql
CREATE TABLE `ticket_attachments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,
    `uploaded_by` INT NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_type` VARCHAR(50),
    `file_size` INT,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);
```

### 2.6 Entity Relationship Diagram

```
┌──────────────────────────────────────────────────────────┐
│                       users                              │
├──────────────────────────────────────────────────────────┤
│ id (PK)                                                  │
│ user_id                                                  │
│ username                                                 │
│ email                                                    │
│ role (admin | ticket_user | inventory_user | report_user)│
└────────────────┬──────────────────────────────────┬──────┘
                 │ (1:N)                           │ (1:N)
                 │                                 │
    ┌────────────▼──────────────┐     ┌───────────▼──────────────┐
    │      tickets              │     │   ticket_messages        │
    ├───────────────────────────┤     ├──────────────────────────┤
    │ id (PK)                   │     │ id (PK)                  │
    │ user_id (FK) ────────┐    │     │ ticket_id (FK) ──┐       │
    │ category              │    │     │ sender_id (FK) ──┤── ←──┤
    │ severity              │    │     │ message          │       │
    │ status                │    │     │ message_type     │       │
    │ assigned_to (FK) ──┐  │    │     │ created_at       │       │
    └─────────────────────┼──┼────┘     └──────────────────┘       │
                          │  │                    │                │
                    (1:N) │  │(0:1)              │(1:N)            │
                          │  │                    │                │
                  ┌────────┴──▼────────────────────▼─────────┐      │
                  │    ticket_status_history               │      │
                  ├───────────────────────────────────────┤      │
                  │ id (PK)                               │      │
                  │ ticket_id (FK) ─────────┐             │      │
                  │ changed_by (FK) ────────┼─────────────┼──────┘
                  │ old_status               │             │
                  │ new_status               │             │
                  │ changed_at               │             │
                  └───────────────────────────┘             │
                                                            │
                                                    (1:N)   │
                                                            │
                                      ┌───────────────────┘
```

---

## 3. API Endpoints Design

### 3.1 Base URL
```
http://your-domain.com/api_tickets.php
```

### 3.2 API Endpoints

#### **1. Create Ticket**
```
POST /api_tickets.php?action=create_ticket

Parameters:
- title (string, required) - Ticket subject
- description (string, required) - Detailed description
- category (string, required) - Category selection
- severity (string, required) - Severity level
- priority (string, optional) - Priority level

Response (JSON):
{
    "success": true,
    "message": "Ticket created successfully",
    "ticket_id": 123,
    "ticket_number": "TICKET-20260516-ABC123"
}

HTTP Status: 200 (Success), 400 (Invalid), 500 (Error)
```

#### **2. Get Ticket Details**
```
GET /api_tickets.php?action=get_ticket&ticket_id=123

Response (JSON):
{
    "success": true,
    "ticket": {
        "id": 123,
        "title": "Can't connect to VPN",
        "description": "...",
        "category": "VPN",
        "severity": "High",
        "status": "In Progress",
        "assigned_admin_name": "John Admin",
        "user_id": 5,
        "first_name": "John",
        "last_name": "Doe",
        "created_at": "2026-05-16 10:30:00",
        "updated_at": "2026-05-16 12:45:00"
    }
}

Authorization: Own ticket or Admin role
```

#### **3. Get All Tickets (Admin)**
```
GET /api_tickets.php?action=get_tickets&status=Open&severity=Critical&search=VPN

Query Parameters (optional):
- status: Open | In Progress | Pending Vendor | Resolved | Closed
- severity: Low | Medium | High | Critical
- search: Search term

Response (JSON):
{
    "success": true,
    "tickets": [...],
    "count": 15
}

Authorization: Admin role only
```

#### **4. Update Ticket Status**
```
POST /api_tickets.php?action=update_status

Parameters:
- ticket_id (integer, required)
- status (string, required) - New status
- notes (string, optional) - Reason for change

Response (JSON):
{
    "success": true,
    "message": "Status updated successfully",
    "old_status": "Open",
    "new_status": "In Progress"
}

Authorization: Admin role only
HTTP Status: 200 (Success), 403 (Forbidden), 500 (Error)
```

#### **5. Assign Ticket**
```
POST /api_tickets.php?action=assign_ticket

Parameters:
- ticket_id (integer, required)
- assign_to (integer, optional) - Admin ID (null for unassign)

Response (JSON):
{
    "success": true,
    "message": "Ticket assigned successfully"
}

Authorization: Admin role only
```

#### **6. Send Message**
```
POST /api_tickets.php?action=send_message

Parameters:
- ticket_id (integer, required)
- message (string, required) - Message content

Response (JSON):
{
    "success": true,
    "message": "Message sent",
    "message_id": 456,
    "sender": "John Doe",
    "timestamp": "2026-05-16 14:30:00"
}

Access: Ticket owner or Admin
```

#### **7. Get Messages**
```
GET /api_tickets.php?action=get_messages&ticket_id=123

Response (JSON):
{
    "success": true,
    "messages": [
        {
            "id": 456,
            "ticket_id": 123,
            "sender_id": 5,
            "message": "I'm experiencing VPN connectivity issues...",
            "message_type": "text",
            "first_name": "John",
            "last_name": "Doe",
            "role": "ticket_user",
            "created_at": "2026-05-16 14:30:00",
            "is_read": true
        },
        {
            "id": 457,
            "ticket_id": 123,
            "sender_id": 1,
            "message": "Status updated from 'Open' to 'In Progress' by Admin User",
            "message_type": "status_update",
            "first_name": "Admin",
            "last_name": "User",
            "role": "admin",
            "created_at": "2026-05-16 14:35:00",
            "is_read": true
        }
    ],
    "count": 2
}

Access: Ticket owner or Admin
```

#### **8. Get Status History**
```
GET /api_tickets.php?action=get_status_history&ticket_id=123

Response (JSON):
{
    "success": true,
    "history": [
        {
            "id": 1,
            "ticket_id": 123,
            "old_status": "Open",
            "new_status": "In Progress",
            "changed_by": 1,
            "first_name": "Admin",
            "last_name": "User",
            "notes": "Forwarded to IT team",
            "changed_at": "2026-05-16 14:35:00"
        }
    ],
    "count": 1
}
```

---

## 4. Real-Time Flow Mechanism

### 4.1 Status Bar Update Process

```
Admin Dashboard
     │
     ▼
┌──────────────────────────────────────────┐
│  Admin clicks "Update Status"            │
│  - Selects new status from dropdown      │
│  - Adds optional notes                   │
│  - Clicks "Save Changes"                 │
└──────────────┬───────────────────────────┘
               │
               ▼ updateTicket() JavaScript
┌──────────────────────────────────────────┐
│  POST /api_tickets.php                   │
│  - ticket_id: 123                        │
│  - status: "In Progress"                 │
│  - notes: "Assigned to IT"               │
└──────────────┬───────────────────────────┘
               │
               ▼ Database Update
┌──────────────────────────────────────────┐
│  UPDATE tickets SET status='In Progress' │
│  WHERE id=123                            │
│                                          │
│  INSERT INTO ticket_status_history       │
│  (ticket_id, old_status, new_status...) │
│                                          │
│  INSERT INTO ticket_messages             │
│  (ticket_id, message_type='status_...')  │
└──────────────┬───────────────────────────┘
               │
               ▼ Instant Notifications
┌──────────────────────────────────────────┐
│  SUCCESS RESPONSE to Admin                │
│  ✓ Update UI with new status              │
│  ✓ Show success notification              │
│  ✓ Reload ticket details                  │
└──────────────────────────────────────────┘

PARALLEL: Real-Time Update to User
               │
               ▼ Auto-Refresh (JavaScript Timer)
┌──────────────────────────────────────────┐
│  User Browser: loadMessages()             │
│  - Fetches new messages every 3-5 sec    │
│  - Detects status_update message         │
│  - Updates Status Bar dynamically        │
│  - Animates step transitions              │
└──────────────────────────────────────────┘
               │
               ▼ User Sees in Real-Time:
┌──────────────────────────────────────────┐
│  Status Bar Animation:                   │
│  Open ✓ → [In Progress] → Pending...     │
│  Message: "Status updated by Admin..."   │
└──────────────────────────────────────────┘
```

### 4.2 Real-Time Chat Message Flow

```
┌─────────────────────────────────────────────────────┐
│              PULL-BASED POLLING MECHANISM           │
│        (JavaScript Timer - Every 3-5 seconds)       │
└──────────────────────┬──────────────────────────────┘
                       │
                       ▼
           ┌───────────────────────────┐
           │ Browser Timer Triggers    │
           │ loadMessages() function   │
           └───────────────┬───────────┘
                           │
                           ▼
        ┌──────────────────────────────────────┐
        │ GET /api_tickets.php                 │
        │ ?action=get_messages&ticket_id=123   │
        └──────────────────┬───────────────────┘
                           │
                           ▼
        ┌──────────────────────────────────────┐
        │ Database Query: SELECT * FROM         │
        │ ticket_messages WHERE ticket_id=123   │
        │ ORDER BY created_at ASC               │
        └──────────────────┬───────────────────┘
                           │
                ┌──────────┴──────────┐
                │                     │
                ▼                     ▼
        ┌──────────────┐      ┌──────────────┐
        │ Old Messages │      │ New Messages │
        │ (cached)     │      │ (fetched)    │
        └──────────────┘      └──────┬───────┘
                                     │
                                     ▼
                        ┌────────────────────────┐
                        │ Render New Messages    │
                        │ - Animate Slide-In    │
                        │ - Show Sender Info    │
                        │ - Display Timestamp   │
                        │ - Auto-Scroll to      │
                        │   Bottom              │
                        └────────┬───────────────┘
                                 │
                                 ▼
                        ┌────────────────────────┐
                        │ Update DOM in Browser  │
                        │ User Sees New Messages │
                        │ in Real-Time           │
                        └────────────────────────┘
```

### 4.3 Polling vs. WebSocket Considerations

**Current Implementation: HTTP Polling**
```
Advantages:
✓ Works with basic Apache/PHP setup
✓ No additional server infrastructure
✓ Cross-browser compatible
✓ Simple to implement and debug
✓ Suitable for small-medium deployments

Disadvantages:
✗ Higher server load (repeated connections)
✗ Slight delay in message delivery (3-5 second poll)
✗ More bandwidth usage
✗ Not true real-time

Polling Intervals:
- Status updates: 5 seconds (less critical)
- Chat messages: 3 seconds (interactive)
- Page refresh on status change: Automatic after API response
```

**Future Enhancement: WebSocket/Socket.io**
```javascript
// Example implementation for production:
const socket = io('http://localhost:3000');

socket.on('connect', () => {
    socket.emit('join-ticket', { ticket_id: 123 });
});

socket.on('message-received', (data) => {
    // Instant message update (no polling needed)
    displayMessage(data);
});

socket.on('status-changed', (data) => {
    // Instant status bar update
    updateStatusBar(data);
});
```

---

## 5. Ticket Lifecycle Workflow

### 5.1 Standard Ticket Lifecycle

```
┌────────────────────────────────────────────────────────────────┐
│                    TICKET LIFECYCLE STATES                      │
└────────────────────────────────────────────────────────────────┘

    ┌─────────┐
    │  OPEN   │ ◄─── User Creates Ticket
    └────┬────┘      (Initial State)
         │
         │ Admin Assigns & Reviews
         ▼
    ┌──────────────┐
    │ IN PROGRESS  │ ◄─── Admin Starts Working
    └────┬─────────┘
         │
         │ Waiting for Vendor/Resource
         ▼
    ┌────────────────┐
    │ PENDING VENDOR │ ◄─── On-Hold State
    └────┬───────────┘      (Hardware ordering, etc.)
         │
         │ Issue Resolved
         ▼
    ┌───────────┐
    │ RESOLVED  │ ◄─── Solution Implemented
    └────┬──────┘
         │
         │ User Confirms/Admin Closes
         ▼
    ┌──────────┐
    │ CLOSED   │ ◄─── Final State (Archived)
    └──────────┘
```

### 5.2 State Transition Rules

```
┌────────────────────────────────────────────────────────────┐
│         VALID STATE TRANSITIONS (Admin Only)               │
├────────────────────────────────────────────────────────────┤
│ OPEN           → IN PROGRESS                              │
│ OPEN           → CLOSED (only if user approves)           │
│ IN PROGRESS    → PENDING VENDOR                           │
│ IN PROGRESS    → RESOLVED                                 │
│ PENDING VENDOR → IN PROGRESS                              │
│ PENDING VENDOR → RESOLVED                                 │
│ RESOLVED       → CLOSED                                   │
│ RESOLVED       → IN PROGRESS (if issue recurs)            │
│                                                            │
│ CLOSED → ? (No transitions - Final State)                │
│                                                            │
│ Any Status → Any Status if User Requests (Admin can)     │
└────────────────────────────────────────────────────────────┘
```

### 5.3 Concurrent Actions & Locks

```
┌─────────────────────────────────────────────────────────────┐
│  CONCURRENT ACCESS HANDLING                                │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│ Scenario: Two admins try to update same ticket            │
│                                                             │
│ Admin 1: Changes status to "In Progress"                  │
│    ▼                                                        │
│    UPDATE tickets SET status='In Progress'                │
│    WHERE id=123                                            │
│    ✓ Success - Logged in ticket_status_history            │
│                                                             │
│ Admin 2: Changes status to "Pending Vendor" (same time)   │
│    ▼                                                        │
│    UPDATE tickets SET status='Pending Vendor'             │
│    WHERE id=123                                            │
│    ✓ Success - Overwrites previous (Last-write wins)      │
│    ✗ Both changes logged - Audit trail preserved          │
│                                                             │
│ Solution: Real-time sync via polling                       │
│    - Admin 2's browser polls every 3 seconds              │
│    - Detects Admin 1's change                              │
│    - Shows warning: "Ticket updated by Admin 1"           │
│    - Reloads ticket state before allowing change          │
│                                                             │
│ Better Solution (Future): WebSocket broadcast             │
│    - Admin 1: changes status                              │
│    - Server broadcasts to ALL connected clients           │
│    - Admin 2's interface updates instantly               │
│    - Prevents conflicting changes                         │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 6. File Structure & Components

```
website-training/
├── it_ticketing.php              # User ticket portal
├── admin_tickets.php             # Admin dashboard
├── ticket_chat.php               # Dedicated chat window
├── api_tickets.php               # REST API endpoints
├── authenticate.php              # Login/Session management
├── it_ticketing_schema.sql       # Database schema
├── style.css                     # Styling
└── /log/                         # Audit logs
```

### 6.1 File Responsibilities

| File | Purpose | Access |
|------|---------|--------|
| `it_ticketing.php` | User-facing ticket creation & management | ticket_user role |
| `admin_tickets.php` | Admin dashboard for ticket lifecycle mgmt | admin role |
| `ticket_chat.php` | Dedicated chat interface (popup window) | All authorized |
| `api_tickets.php` | Backend API - All CRUD & real-time ops | All authenticated |
| `authenticate.php` | User login & session management | Public |

---

## 7. Security Implementation

### 7.1 Authentication & Authorization

```php
// Session verification on every endpoint
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Role-based access control
if ($userRole !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Ticket ownership verification
if ($userRole !== 'admin' && $ticket['user_id'] != $userId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}
```

### 7.2 Data Protection

```php
// Prepared statements (SQL Injection Prevention)
$stmt = $pdo->prepare('SELECT * FROM tickets WHERE id = ? AND user_id = ?');
$stmt->execute([$ticketId, $userId]);

// HTML Escape Output (XSS Prevention)
echo htmlspecialchars($ticket['title'], ENT_QUOTES, 'UTF-8');

// Input Validation
$title = trim($_POST['title'] ?? '');
if (empty($title) || strlen($title) > 255) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// HTTPS Enforcement (Recommended)
// Add to .htaccess or server config:
// RewriteEngine On
// RewriteCond %{HTTPS} off
// RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

---

## 8. Performance Optimization

### 8.1 Database Indexing

```sql
-- Already implemented in schema:
CREATE INDEX idx_ticket_user ON tickets(user_id);
CREATE INDEX idx_ticket_assigned ON tickets(assigned_to);
CREATE INDEX idx_ticket_status ON tickets(status);
CREATE INDEX idx_ticket_created ON tickets(created_at);
CREATE INDEX idx_message_ticket ON ticket_messages(ticket_id);
CREATE INDEX idx_message_sender ON ticket_messages(sender_id);
```

### 8.2 Query Optimization

```php
// Use JOIN to minimize queries
SELECT t.*, u.first_name, u.last_name,
       admin.first_name as assigned_admin_name
FROM tickets t
JOIN users u ON t.user_id = u.id
LEFT JOIN users admin ON t.assigned_to = admin.id
WHERE t.status = 'Open'
ORDER BY t.created_at DESC;

// Pagination for large result sets
LIMIT 50 OFFSET 0;  // Returns 50 results, starts from 0
```

### 8.3 Caching Strategy

```javascript
// Browser-side caching
const ticketCache = {};

async function loadMessages(ticketId) {
    // Check cache first
    if (ticketCache[ticketId] && 
        Date.now() - ticketCache[ticketId].timestamp < 3000) {
        return ticketCache[ticketId].messages;
    }
    
    // Fetch if cache expired
    const response = await fetch(`api_tickets.php?action=get_messages&ticket_id=${ticketId}`);
    const data = await response.json();
    
    // Store in cache
    ticketCache[ticketId] = {
        messages: data.messages,
        timestamp: Date.now()
    };
    
    return data.messages;
}
```

---

## 9. Error Handling & Logging

### 9.1 API Error Responses

```json
{
    "success": false,
    "message": "Error description",
    "error_code": "VALIDATION_ERROR",
    "details": {
        "field": "category",
        "issue": "Invalid category selected"
    }
}
```

### 9.2 HTTP Status Codes

| Code | Meaning | Example |
|------|---------|---------|
| 200 | Success | Ticket created |
| 400 | Bad Request | Missing required field |
| 401 | Unauthorized | Not logged in |
| 403 | Forbidden | No permission |
| 404 | Not Found | Ticket doesn't exist |
| 500 | Server Error | Database error |

### 9.3 Application Logging

```php
// Error logging
error_log("Ticket creation failed for user " . $_SESSION['user_id'] . ": " . $e->getMessage());

// Audit trail
INSERT INTO ticket_status_history (ticket_id, changed_by, old_status, new_status)
VALUES (123, 1, 'Open', 'In Progress');
// Automatically tracked for all status changes
```

---

## 10. Scaling & Future Enhancements

### 10.1 Immediate Improvements (v1.1)

```
✓ WebSocket integration for true real-time updates
✓ File attachments in tickets & messages
✓ Email notifications on status changes
✓ Ticket templates for common issues
✓ SLA tracking (response time, resolution time)
✓ Knowledge base/FAQ integration
✓ Advanced search & filtering
✓ Bulk ticket operations
✓ Custom fields per category
✓ Ticket merging capability
```

### 10.2 Advanced Features (v2.0)

```
✓ AI-powered auto-categorization
✓ Chatbot first-line support
✓ Multi-channel intake (Email, Chat, Phone)
✓ Resource management & scheduling
✓ Analytics & reporting dashboard
✓ Customer portal with self-service
✓ Integration with ITSM tools (ServiceNow, Jira)
✓ Mobile app (iOS/Android)
✓ Multilingual support
✓ Advanced permission matrix
```

### 10.3 Infrastructure Scaling

```
Current: Single Server (Apache + MySQL)
       ↓
v1.1: Load Balancer + Multiple Servers
       ↓
v2.0: Microservices + Message Queue (RabbitMQ)
       ↓
v3.0: Kubernetes + Cloud CDN + Elastic Search
       ↓
Enterprise: Multi-region deployment + 24/7 disaster recovery
```

---

## 11. Deployment Checklist

### Pre-Deployment

- [ ] Database schema imported successfully
- [ ] All tables created with indices
- [ ] API endpoints tested locally
- [ ] Frontend forms validated
- [ ] Session handling configured
- [ ] Error logging enabled
- [ ] Database backups scheduled

### Deployment

- [ ] HTTPS certificate installed
- [ ] Database credentials updated
- [ ] File permissions set (chmod 755)
- [ ] Temporary files directory writable
- [ ] Cron jobs configured (if using)
- [ ] Email SMTP configured
- [ ] Admin account created

### Post-Deployment

- [ ] Smoke tests run (create ticket, send message, update status)
- [ ] Performance baseline established
- [ ] Monitoring alerts configured
- [ ] Backup verification completed
- [ ] Documentation updated
- [ ] User training completed

---

## 12. Support & Maintenance

### Regular Tasks

- **Daily**: Monitor error logs, check critical tickets
- **Weekly**: Database optimization, performance review
- **Monthly**: Security audit, backup verification
- **Quarterly**: Feature review, infrastructure upgrade assessment

### Troubleshooting Common Issues

| Issue | Solution |
|-------|----------|
| Messages not appearing | Check polling interval, verify database connection |
| Status bar not updating | Clear browser cache, verify API endpoint working |
| Slow performance | Run OPTIMIZE on tables, check database load |
| Session timeout | Verify session.ini settings, check server time |
| Email not sending | Test SMTP credentials, check firewall rules |

---

## 13. Contact & Support

For system documentation updates or clarifications, contact the development team.

**Last Updated:** May 16, 2026  
**Version:** 1.0  
**Status:** Production Ready
