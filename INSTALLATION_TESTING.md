# IT Ticketing System - Installation & Testing Checklist

## ✅ Installation Steps

### Step 1: Backup Existing Database
- [ ] Export current `website_training` database
- [ ] Save backup file safely
- [ ] Verify backup contains all current data

### Step 2: Import Database Schema
- [ ] Open phpMyAdmin: http://localhost/phpmyadmin
- [ ] Select database: `website_training`
- [ ] Go to "Import" tab
- [ ] Upload `it_ticketing_schema.sql`
- [ ] Click "Go"
- [ ] Wait for completion
- [ ] Check "Database altered successfully" message

### Step 3: Verify Table Creation
- [ ] Check `users` table - should have `role` column
- [ ] Verify `tickets` table - should have:
  - `category` column
  - `severity` column
  - `assigned_to` column
  - `status` ENUM with 5 values
- [ ] Confirm `ticket_messages` table exists
- [ ] Confirm `ticket_status_history` table exists
- [ ] Confirm `ticket_attachments` table exists

### Step 4: File Uploads
Upload these new files to `/website-training/`:
- [ ] `it_ticketing.php` - User portal
- [ ] `admin_tickets.php` - Admin management
- [ ] `ticket_chat.php` - Chat window
- [ ] `api_tickets.php` - REST API
- [ ] `it_ticketing_schema.sql` - Schema file
- [ ] `SYSTEM_ARCHITECTURE.md` - Documentation
- [ ] `QUICK_START.md` - Quick reference

### Step 5: Update Existing Files
- [ ] `authenticate.php` - Update redirection logic
- [ ] `user_dashboard.php` - Add it_ticketing.php redirect
- [ ] `signup.html` - Add role dropdown
- [ ] `signup_success.php` - Handle role field

### Step 6: Verify File Permissions
- [ ] All PHP files readable (644 or 755)
- [ ] Log directory writable (755)
- [ ] No sensitive files in web root

---

## 🧪 Testing Checklist

### Phase 1: User Registration & Login

#### Test Case 1.1: User Signup
- [ ] Navigate to `/signup.html`
- [ ] Fill all fields including new "User Type" dropdown
- [ ] Select "Normal User" role
- [ ] Click "Create Account"
- [ ] Verify success message
- [ ] Check database: new user with `role='ticket_user'` created

#### Test Case 1.2: Admin Signup
- [ ] Navigate to `/signup.html`
- [ ] Create another account (don't select Normal User)
- [ ] Note: Admin role must be set manually in database for now
- [ ] Update: `UPDATE users SET role='admin' WHERE username='your_admin'`

#### Test Case 1.3: Login Redirect
- [ ] Login as Normal User (role='ticket_user')
- [ ] Should redirect to `/it_ticketing.php` ✓
- [ ] Login as Admin (role='admin')
- [ ] Should redirect to `/admin_dashboard.php` ✓
- [ ] Login as other role
- [ ] Should redirect to `/user_dashboard.php` ✓

---

### Phase 2: Ticket Creation (User)

#### Test Case 2.1: Create Valid Ticket
- [ ] Login as Normal User
- [ ] Fill form:
  - Title: "Cannot connect to VPN"
  - Category: "VPN"
  - Severity: "High"
  - Description: "Experiencing issues with VPN connection"
- [ ] Click "Create Ticket"
- [ ] Verify success notification
- [ ] Ticket appears in list
- [ ] Check database: ticket created with correct fields

#### Test Case 2.2: Create Ticket with Different Category
- [ ] Create ticket with Category: "Hardware"
- [ ] Create ticket with Category: "Software"
- [ ] Create ticket with Category: "Network"
- [ ] Verify all appear in list with correct icons/badges

#### Test Case 2.3: Validation
- [ ] Try to create without title → Error shown
- [ ] Try to create without category → Error shown
- [ ] Try to create without severity → Error shown
- [ ] Try to create without description → Error shown

---

### Phase 3: Ticket Management (Admin)

#### Test Case 3.1: View All Tickets
- [ ] Login as Admin
- [ ] Navigate to "IT Tickets" section
- [ ] All tickets from all users visible in table
- [ ] Statistics show correct counts (total, open, in-progress, critical)

#### Test Case 3.2: Filter by Status
- [ ] Click "All Status" dropdown
- [ ] Select "Open"
- [ ] Table filters to show only Open tickets
- [ ] Select "In Progress"
- [ ] Table filters correctly
- [ ] Select "All Status" - shows all again

#### Test Case 3.3: Filter by Severity
- [ ] Click "All Severity" dropdown
- [ ] Select "Critical"
- [ ] Table shows only Critical severity tickets
- [ ] Select "High"
- [ ] Table shows only High severity
- [ ] Combine with Status filter - both filters work together

#### Test Case 3.4: Search Function
- [ ] Type search term: "VPN"
- [ ] Table filters to tickets with VPN in title or user email
- [ ] Clear search - all tickets shown again
- [ ] Search with partial terms - works correctly

#### Test Case 3.5: View Ticket Details
- [ ] Click "View" button on any ticket
- [ ] Modal opens with ticket details
- [ ] Shows: ID, Title, Description, Category, Severity, Assignee
- [ ] Can see Status dropdown (currently shows "Open")
- [ ] Can see Assign dropdown (shows list of admins)

---

### Phase 4: Status Management (Admin)

#### Test Case 4.1: Update Status
- [ ] Open any ticket with status "Open"
- [ ] Change status dropdown to "In Progress"
- [ ] Add notes: "Investigating issue"
- [ ] Click "Save Changes"
- [ ] Modal closes
- [ ] Ticket list shows ticket now has "In Progress" badge

#### Test Case 4.2: Status Lifecycle
- [ ] Update status: Open → In Progress
  - [ ] Verify change in database
  - [ ] Check ticket_status_history table has entry
- [ ] Update status: In Progress → Pending Vendor
  - [ ] Verify change
  - [ ] Check history logged
- [ ] Update status: Pending Vendor → Resolved
  - [ ] Verify change
- [ ] Update status: Resolved → Closed
  - [ ] Verify change
  - [ ] Note: Closed tickets should be final state

#### Test Case 4.3: Invalid Transitions (Future Enhancement)
- [ ] Attempt: Closed → Open
  - [ ] Should prevent or warn user

---

### Phase 5: Assignment (Admin)

#### Test Case 5.1: Assign to Admin
- [ ] Open ticket details modal
- [ ] Click "Assign To Admin" dropdown
- [ ] Select an admin from list
- [ ] Click "Save Changes"
- [ ] Modal closes
- [ ] Verify ticket now shows assigned admin name

#### Test Case 5.2: Unassign Ticket
- [ ] Open assigned ticket
- [ ] Select "Unassigned" from dropdown
- [ ] Click "Save Changes"
- [ ] Verify ticket shows "Unassigned"

---

### Phase 6: Chat System (Real-Time)

#### Test Case 6.1: User Sends Message
- [ ] Login as Normal User
- [ ] Click on a ticket to view details
- [ ] Type message: "Please check this issue"
- [ ] Click "Send Message"
- [ ] Message appears in chat area
- [ ] Check database: message inserted in ticket_messages

#### Test Case 6.2: Admin Responds
- [ ] Login as Admin
- [ ] Open IT Tickets → View same ticket
- [ ] Click "View Chat" button
- [ ] New window opens (ticket_chat.php)
- [ ] Previous user message visible
- [ ] Type response: "We're investigating"
- [ ] Click "Send"
- [ ] Message appears in chat

#### Test Case 6.3: Real-Time Sync
- [ ] Keep both user and admin browsers open with same ticket
- [ ] User sends message
- [ ] Admin's chat auto-refreshes (within 3-5 seconds)
- [ ] Admin's new message visible to user (within 3-5 seconds)
- [ ] Messages show correct sender names
- [ ] Admin messages show "[ADMIN]" badge

#### Test Case 6.4: Message Types
- [ ] User message type: "text" ✓
- [ ] Admin message type: "text" ✓
- [ ] Status update message type: "status_update" ✓
- [ ] System message type: "system" ✓

---

### Phase 7: Status Bar Updates

#### Test Case 7.1: User Sees Status Progress
- [ ] Create new ticket as user (starts as "Open")
- [ ] View ticket details
- [ ] Status bar shows: [Open ✓] → In Progress → Pending Vendor → Resolved → Closed
- [ ] Login as Admin and update status to "In Progress"
- [ ] Wait for user's browser to poll (3-5 seconds)
- [ ] User's status bar auto-updates: Open ✓ → [In Progress] → ...
- [ ] Verify animation/styling changes

#### Test Case 7.2: Complete Lifecycle
- [ ] Update: Open ✓ → [In Progress ✓] (notification message appears)
- [ ] Update: In Progress ✓ → [Pending Vendor] (notification message appears)
- [ ] Update: Pending Vendor ✓ → [Resolved] (notification message appears)
- [ ] Update: Resolved ✓ → [Closed] (notification message appears)
- [ ] User sees all steps progress in real-time

---

### Phase 8: Database Integrity

#### Test Case 8.1: Audit Trail
- [ ] Create ticket
- [ ] Update status 3 times with different notes
- [ ] Query ticket_status_history:
  - [ ] Should have 3 entries
  - [ ] Each entry shows old → new status
  - [ ] Each entry shows who changed it
  - [ ] Each entry shows timestamp

#### Test Case 8.2: Message History
- [ ] Exchange 5 messages between user and admin
- [ ] Query ticket_messages:
  - [ ] Should have at least 5 entries (plus system messages)
  - [ ] Each shows sender_id, message, created_at
  - [ ] Status updates logged as separate entries

#### Test Case 8.3: Data Consistency
- [ ] Ticket user_id matches actual ticket creator
- [ ] All foreign keys point to valid user IDs
- [ ] All ticket_id references exist in tickets table
- [ ] Status values match ENUM values only

---

### Phase 9: Security Testing

#### Test Case 9.1: SQL Injection
- [ ] Try to search: `" OR "1"="1`
- [ ] Should NOT bypass security
- [ ] Try in ticket title: `'); DROP TABLE tickets;--`
- [ ] Should NOT execute - properly escaped

#### Test Case 9.2: XSS Prevention
- [ ] Create ticket with title: `<script>alert('XSS')</script>`
- [ ] Submit ticket
- [ ] View ticket - script should NOT execute
- [ ] Should display as text safely

#### Test Case 9.3: Access Control
- [ ] Login as Normal User A
- [ ] Try to view User B's ticket (change URL ticket_id)
- [ ] Should get "Access denied" error
- [ ] Login as Admin
- [ ] Can view any ticket ✓

#### Test Case 9.4: Role Authorization
- [ ] Try to access /admin_tickets.php as Normal User
- [ ] Should redirect to login or forbidden message
- [ ] Try to access /it_ticketing.php as Inventory User
- [ ] Should redirect appropriately

---

### Phase 10: Performance Testing

#### Test Case 10.1: Page Load Time
- [ ] Admin dashboard loads in < 2 seconds
- [ ] User portal loads in < 2 seconds
- [ ] Chat window loads in < 1 second

#### Test Case 10.2: Message Polling
- [ ] Auto-refresh happens every 3 seconds
- [ ] No excessive network requests
- [ ] Network tab shows predictable 3-second intervals

#### Test Case 10.3: Database Queries
- [ ] Run with 100 messages in ticket
- [ ] Chat still loads smoothly
- [ ] No timeout errors

#### Test Case 10.4: Concurrent Users
- [ ] Open same ticket in 3 browser windows
- [ ] Each shows updates from others
- [ ] No data corruption

---

### Phase 11: Edge Cases

#### Test Case 11.1: Empty States
- [ ] New user with no tickets - shows "No tickets yet"
- [ ] New ticket with no messages - shows "No messages"
- [ ] Unassigned tickets - shows "Unassigned"

#### Test Case 11.2: Large Data
- [ ] Create ticket with 2000+ character description
- [ ] Should store and display correctly
- [ ] Very long message - should wrap properly

#### Test Case 11.3: Special Characters
- [ ] Emoji in ticket: "🎉 Need help"
- [ ] Accented chars: "Café network"
- [ ] All should display correctly

#### Test Case 11.4: Session Timeout
- [ ] Leave browser idle for 30+ minutes
- [ ] Try action
- [ ] Should redirect to login (not crash)

---

## 🐛 Bug Tracking Template

When issues found, document:

```
BUG ID: IT-001
Title: Messages not updating in real-time
Severity: High
Steps to Reproduce:
1. Login as user
2. Have admin send message
3. Wait 5 seconds
4. User doesn't see message
Expected: Message appears within 5 seconds
Actual: Message never appears
Environment: Chrome 90, Windows 10
Database: MySQL 5.7
Date: 2026-05-16
Status: [OPEN/IN PROGRESS/RESOLVED]
```

---

## 📋 Sign-Off Checklist

- [ ] All 11 testing phases completed
- [ ] No critical bugs found
- [ ] Performance acceptable
- [ ] Security verified
- [ ] Documentation complete
- [ ] Backups verified
- [ ] Team trained
- [ ] Deployment approved

**Date Completed:** ___________  
**Tested By:** ___________  
**Approved By:** ___________

---

**System Ready for Production:** ✅
