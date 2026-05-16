# IT Ticketing System - Quick Start Guide

## 🚀 Getting Started

### Step 1: Database Setup

1. **Open phpMyAdmin** (`http://localhost/phpmyadmin`)
2. **Import the schema:**
   - Select database: `website_training`
   - Go to "Import" tab
   - Choose file: `it_ticketing_schema.sql`
   - Click "Go"
   - Verify tables created:
     - `users` (updated with role field)
     - `tickets` (with category, severity fields)
     - `ticket_messages` (for chat)
     - `ticket_status_history` (audit trail)
     - `ticket_attachments` (file support)

### Step 2: Test User Accounts

Create test accounts via signup (`/signup.html`):
- **Admin User:**
  - Username: `admin`
  - Password: `password123`
  - Role: Select "Admin" during signup (or use existing)
  
- **Ticket User (Normal):**
  - Username: `john_user`
  - Password: `password123`
  - Role: **"Normal User"** (this is ticket_user)
  
- **Inventory User:**
  - Username: `inventory_mgr`
  - Password: `password123`
  - Role: **"Inventory User"**

### Step 3: Access the System

**For Normal Users:**
1. Login at `http://localhost/website-training/login.html`
2. Redirects to `http://localhost/website-training/it_ticketing.php`
3. Can create and manage tickets
4. Can chat in real-time

**For Admins:**
1. Login at `http://localhost/website-training/login.html`
2. Redirects to `http://localhost/website-training/admin_dashboard.php`
3. Navigate to "IT Tickets" section
4. Can view all tickets, update status, assign tickets
5. Can access detailed chat for any ticket

---

## 📋 Features Overview

### User Features (Normal Users)

| Feature | Location | Action |
|---------|----------|--------|
| Create Ticket | Left panel | Fill form → Submit |
| View My Tickets | Left panel | List of all created tickets |
| Check Status | Ticket detail | Visual 5-step status bar |
| Send Message | Right panel | Type message → Send |
| View Chat History | Right panel | Auto-loads with messages |

### Admin Features

| Feature | Location | Action |
|---------|----------|--------|
| View All Tickets | Table | Admin Dashboard → IT Tickets |
| Filter Tickets | Filter bar | By Status, Severity, or Search |
| Update Status | Modal | View Ticket → Change Status |
| Assign Ticket | Modal | View Ticket → Select Admin |
| Add Notes | Modal | Comments on status change |
| View Chat | Modal/Popup | View Ticket → View Chat button |

---

## 🔄 Typical Workflow

### User Perspective

```
1. User logs in → IT Ticketing Portal
2. User creates ticket:
   - Title: "Can't connect to VPN"
   - Category: "VPN"
   - Severity: "High"
   - Description: "Detailed issue..."
   - Click "Create Ticket"
3. System creates ticket #123
4. User sees ticket in list (Status: Open)
5. User clicks ticket to view details
6. Status bar shows: Open ✓ → In Progress → Pending Vendor → Resolved → Closed
7. User can add comments while waiting
8. Real-time: Admin changes status to "In Progress"
9. User's page auto-refreshes (polling every 3 sec)
10. User sees status bar update: [In Progress] ✓
11. User sees admin's message in chat
12. User responds with additional info
13. Admin marks as "Resolved"
14. User confirms → Admin closes ticket
```

### Admin Perspective

```
1. Admin logs in → Admin Dashboard
2. Clicks "IT Tickets" section
3. Sees all tickets in table:
   - Filter by Status: "Open" (shows 5 tickets)
   - Filter by Severity: "Critical" (shows 2 tickets)
   - Search: "VPN" (shows tickets matching)
4. Clicks "View" on ticket #123
5. Modal opens with ticket details
6. Can see:
   - Original issue description
   - Category & Severity
   - Assigned Admin (currently blank)
7. Admin actions:
   - Assigns to themselves (Select from dropdown)
   - Changes status to "In Progress"
   - Adds notes: "Contacted user for more details"
   - Clicks "Save Changes"
8. System updates:
   - Ticket status changed
   - Admin assignment updated
   - Status history logged
   - Chat message created
   - User gets real-time notification
9. Admin clicks "View Chat" button
10. Popup window opens (ticket_chat.php)
11. Can see all messages between user & admins
12. Admin types response and sends
13. Messages sync in real-time (polling)
14. When resolved, closes ticket
```

---

## 📡 Real-Time Communication Details

### How Status Updates Reach User

```
Timeline:
00:00 - User creates ticket #123 (Status: Open)
00:05 - Admin opens ticket in admin_tickets.php
00:10 - Admin changes status to "In Progress" and clicks Save
        ↓
        api_tickets.php: update_status endpoint called
        ↓
        Database updated: tickets.status = "In Progress"
        ↓
        Inserted in ticket_status_history table
        ↓
        System message created in ticket_messages
        ↓
        Admin sees success notification
        
00:13 - User's browser runs auto-refresh (timer tick)
        ↓
        JavaScript calls loadMessages()
        ↓
        api_tickets.php: get_messages endpoint
        ↓
        Returns all messages including new status_update
        ↓
        Browser renders new message: "Status updated to In Progress"
        ↓
        updateStatusBar() function called
        ↓
        Status bar animates: [In Progress] ✓
        ↓
        User SEES real-time update!

Delay: ~3-13 seconds (depends on polling interval)
```

### How Chat Messages Sync

```
User types: "I restarted my computer" → clicks Send
        ↓
api_tickets.php: send_message endpoint
        ↓
INSERT into ticket_messages table
        ↓
Returns success with timestamp
        ↓
User's chat area appends message with animation
        ↓
Both user & admin have auto-refresh timers
        ↓
Every 3 seconds: loadMessages() called
        ↓
Admin's popup sees new message!
        ↓
Admin types response → Send
        ↓
Same process repeats
        ↓
REAL-TIME TWO-WAY COMMUNICATION! ✓
```

---

## 🔐 Security Features Implemented

✓ **SQL Injection Prevention:**
- All database queries use prepared statements
- Example: `$stmt = $pdo->prepare(...)`

✓ **XSS Protection:**
- All output HTML-escaped
- Example: `htmlspecialchars($input, ENT_QUOTES)`

✓ **Authentication:**
- Session verification on every page
- Password hashing with PASSWORD_BCRYPT

✓ **Authorization:**
- Role-based access control (RBAC)
- Ticket ownership verification
- Admin-only operations protected

✓ **Data Validation:**
- Input length checks
- Enum validation for status/severity
- Email format validation

---

## 🎯 API Quick Reference

### Create Ticket (User)
```bash
POST /api_tickets.php
Body:
  action=create_ticket
  title=Issue Title
  description=Detailed description
  category=Hardware
  severity=High
```

### Get My Tickets (User)
```bash
GET /api_tickets.php?action=get_tickets
```

### Send Message (User/Admin)
```bash
POST /api_tickets.php
Body:
  action=send_message
  ticket_id=123
  message=My message here
```

### Update Status (Admin Only)
```bash
POST /api_tickets.php
Body:
  action=update_status
  ticket_id=123
  status=In Progress
  notes=Optional notes
```

### Get All Tickets (Admin Only)
```bash
GET /api_tickets.php?action=get_tickets&status=Open&severity=Critical&search=VPN
```

---

## 🐛 Common Issues & Solutions

### Issue: Messages not showing in chat
**Solution:**
- Check browser console (F12) for JavaScript errors
- Verify database connection in api_tickets.php
- Check that `ticket_messages` table exists
- Clear browser cache and reload

### Issue: Status bar not updating
**Solution:**
- Ensure polling interval is working (check Network tab in DevTools)
- Verify `api_tickets.php?action=get_messages` returns data
- Check that status actually changed in database
- Try manual page refresh

### Issue: Can't create ticket
**Solution:**
- Verify you're logged in as ticket_user
- Check that all required fields filled
- Verify `tickets` table has category and severity columns
- Check file permissions on upload folder

### Issue: Admin can't update status
**Solution:**
- Ensure logged in as admin (role='admin' in database)
- Verify ticket exists (check ticket ID)
- Ensure status value is valid (Open, In Progress, Pending Vendor, Resolved, Closed)
- Check database for ticket_status_history table

### Issue: Session timing out too quickly
**Solution:**
- Edit php.ini: `session.gc_maxlifetime = 3600` (1 hour)
- Or in authenticate.php: `session_set_cookie_params(['lifetime' => 3600]);`

---

## 📊 Database Queries for Monitoring

### View All Tickets by Status
```sql
SELECT status, COUNT(*) as count 
FROM tickets 
GROUP BY status;
```

### View Chat Activity
```sql
SELECT t.id, t.title, COUNT(m.id) as messages 
FROM tickets t 
LEFT JOIN ticket_messages m ON t.id = m.ticket_id 
GROUP BY t.id 
ORDER BY messages DESC;
```

### View Status Change History
```sql
SELECT sh.ticket_id, sh.old_status, sh.new_status, 
       u.first_name, sh.changed_at 
FROM ticket_status_history sh 
JOIN users u ON sh.changed_by = u.id 
ORDER BY sh.changed_at DESC 
LIMIT 20;
```

### View Unread Messages
```sql
SELECT * FROM ticket_messages 
WHERE is_read = FALSE 
ORDER BY created_at DESC;
```

---

## 🔧 Configuration

### Polling Intervals (in JavaScript)

**File: it_ticketing.php**
```javascript
// Auto-refresh messages every 5 seconds
setInterval(() => loadMessages(ticketId), 5000);
```

**File: ticket_chat.php**
```javascript
// Auto-refresh messages every 3 seconds
setInterval(loadMessages, 3000);
```

To change interval (in milliseconds):
- Lower = More frequent (3000 = 3 seconds)
- Higher = Less frequent (10000 = 10 seconds)
- Trade-off: Response time vs. server load

### Database Connection

**All PHP files:**
```php
$host = 'localhost';
$db   = 'website_training';
$user = 'root';
$pass = '';
```

To change credentials, update in:
- `it_ticketing.php` (line 14)
- `admin_tickets.php` (line 14)
- `api_tickets.php` (line 11)
- `ticket_chat.php` (line 10)

---

## 📈 Performance Tips

1. **Increase Polling Interval:** From 3s to 5-10s for large deployments
2. **Add Database Backups:** Configure daily MySQL backups
3. **Monitor Log Files:** Check PHP error logs regularly
4. **Optimize Queries:** Run `ANALYZE TABLE tickets;` monthly
5. **Implement Caching:** Use Redis for session storage
6. **Scale Database:** Consider read replicas for high volume

---

## 🚀 Next Steps (Roadmap)

**Phase 2 Enhancements:**
- [ ] WebSocket integration for true real-time (replace polling)
- [ ] Email notifications on ticket status change
- [ ] File attachments support
- [ ] SLA tracking (response time, resolution time)
- [ ] Advanced search with saved filters

**Phase 3 Features:**
- [ ] AI-powered ticket categorization
- [ ] Knowledge base integration
- [ ] Analytics dashboard
- [ ] Mobile app
- [ ] Multi-language support

---

## 📞 Support

For detailed information, refer to:
- **Architecture:** `SYSTEM_ARCHITECTURE.md`
- **Database:** `it_ticketing_schema.sql`
- **API Reference:** See api_tickets.php documentation

---

**Last Updated:** May 16, 2026  
**System Version:** 1.0 - Production Ready  
**Status:** ✅ Fully Operational
