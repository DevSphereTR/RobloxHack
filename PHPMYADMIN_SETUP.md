# phpMyAdmin Database Setup - Step-by-Step Screenshots Guide

## XAMPP Local Setup

### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Click "Start" button next to "Apache" module
3. Click "Start" button next to "MySQL" module
4. Both should show green indicators

**Expected Result:**
```
Apache [Running] ✓
MySQL  [Running] ✓
```

### Step 2: Access phpMyAdmin
1. Open your web browser
2. Go to: **http://localhost/phpmyadmin/**
3. You should see the phpMyAdmin dashboard login page
4. Default login: no username/password required for XAMPP (click "Go")

**Expected Page:**
- White background with "phpMyAdmin" logo
- Left sidebar with database list (may be empty)
- SQL tab in center

### Step 3: Create Database via SQL
1. In the left sidebar, click on "New"
2. OR in the top menu, click on "SQL" tab
3. In the SQL editor box, **paste the entire contents of `database.sql`**:

```sql
-- Game Admin System - MySQL Database Schema
CREATE DATABASE IF NOT EXISTS game_admin_system CHARACTER SET utf8mb4...
[PASTE ENTIRE database.sql CONTENT HERE]
...
```

4. Click the blue "Go" or "Execute" button
5. You should see:
   ```
   ✓ Query executed successfully
   ```

### Step 4: Verify Tables
1. In the left sidebar, you should now see: `game_admin_system`
2. Click on `game_admin_system` to expand it
3. You should see 4 tables:

```
✓ admins
✓ servers
✓ commands
✓ logs
```

### Step 5: Verify Admin Account
1. Click on the `admins` table
2. Click on "Browse" tab (or it may be already selected)
3. You should see 1 row:
   ```
   id: 1
   username: admin
   password_hash: $2y$10$N9qo8uLOickgx2ZMRZoMyu...
   email: admin@gameadmin.local
   is_active: 1
   created_at: (current timestamp)
   ```

**✓ SUCCESS: Database is ready!**

---

## Shared Hosting (cPanel/Bluehost/Hostinger) Setup

### Step 1: Login to cPanel
1. Go to: **cPanel Dashboard** (usually subdomain or IP:2083)
2. Enter your hosting credentials
3. You're now in cPanel control panel

### Step 2: Navigate to phpMyAdmin
1. Find the "Databases" section
2. Look for **"phpMyAdmin"** link (or click on icon that looks like database)
3. Click it
4. You should be logged in automatically

### Step 3: Create Database
1. Go to "MySQL Databases" (in cPanel, not phpMyAdmin)
2. Under "Create New Database", enter:
   ```
   your_username_game_admin_system
   ```
   (Your hosting provider will prefix `your_username_`)
3. Click "Create Database"
4. Note the full database name displayed

### Step 4: Create MySQL User
1. Under "MySQL Users" section
2. Enter:
   - Username: `your_username_admin`
   - Password: (strong password - save it!)
3. Click "Create User"
4. Note username and password

### Step 5: Add User to Database
1. Under "Add User to Database"
2. Select your newly created user and database
3. Click "Add"
4. Check ALL privileges checkboxes
5. Click "Make Changes"

### Step 6: Update config.php
Open `config.php` and change:

```php
define('DB_HOST', 'localhost');  // Usually localhost
define('DB_USER', 'your_username_admin');  // From Step 4
define('DB_PASS', 'your-strong-password');  // From Step 4
define('DB_NAME', 'your_username_game_admin_system');  // From Step 3
define('DB_PORT', 3306);
```

### Step 7: Import Database Schema
1. Back in phpMyAdmin
2. Select your new database
3. Click "Import" tab
4. Click "Choose File"
5. Select `database.sql`
6. Click "Import"
7. You should see "✓ Import successful"

### Step 8: Verify
1. Click on your database in left sidebar
2. Verify you see 4 tables: `admins`, `servers`, `commands`, `logs`

**✓ SUCCESS: Production database ready!**

---

## Troubleshooting phpMyAdmin Access

### "Connection Denied" Error
**Local XAMPP:**
1. Ensure MySQL is started in XAMPP Control Panel
2. Try: `http://127.0.0.1/phpmyadmin/` instead of localhost

**Shared Hosting:**
1. Verify MySQL service is running (contact hosting support)
2. Try phpMyAdmin URL from your cPanel email
3. Ensure you're logged into cPanel first

### "No Databases Shown"
1. MySQL may not have started
2. For XAMPP: Restart MySQL
3. For Hosting: Contact support - MySQL may be down

### "Access Denied for user 'root'@'localhost'"
**XAMPP:**
1. This is normal - XAMPP typically has no password
2. Delete any username/password fields and leave blank
3. Just click "Go"

**Hosting:**
1. Verify username and password are correct
2. Username with prefix? (e.g., `cpanel_username_admin`)
3. Check email for correct credentials

---

## Database Validation Queries

After import, you can run these queries to verify everything:

### Check tables exist:
```sql
SHOW TABLES;
```

### Check admin account:
```sql
SELECT * FROM admins;
```

### Expected result:
```
id  username  password_hash                               email                  is_active  last_login  created_at
1   admin     $2y$10$N9qo8uLOickgx2ZMRZoMyu55v2yG3...  admin@gameadmin.local  1          NULL        2024-01-01 00:00:00
```

### Test connection from PHP:
Create a file `test_db.php` in your web root with:
```php
<?php
$dsn = 'mysql:host=localhost;dbname=game_admin_system;charset=utf8mb4';
$user = 'root';  // Change for production
$pass = '';      // Change for production

try {
    $pdo = new PDO($dsn, $user, $pass);
    echo "✓ Database connection successful!";
} catch (PDOException $e) {
    echo "✗ Connection failed: " . $e->getMessage();
}
?>
```

Then visit: `http://localhost/test_db.php`

---

## Common phpMyAdmin Operations

### Reset Admin Password
```sql
UPDATE admins SET password_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyu55v2yG3vfKWJKHIa01fIYsJEFmr1NcW' WHERE username = 'admin';
```

### View All Active Servers
```sql
SELECT * FROM servers WHERE status = 'active' ORDER BY last_ping DESC;
```

### View Pending Commands
```sql
SELECT * FROM commands WHERE status = 'pending' ORDER BY created_at ASC;
```

### Delete Old Servers
```sql
DELETE FROM servers WHERE TIMESTAMPDIFF(HOUR, last_ping, NOW()) > 24;
```

### View Admin Activity Logs
```sql
SELECT * FROM logs ORDER BY timestamp DESC LIMIT 50;
```

---

## Performance Tips

### Add Indexes (for large deployments)
Run these after initial setup to speed up queries:

```sql
CREATE INDEX idx_servers_status ON servers(status);
CREATE INDEX idx_commands_status ON commands(status);
CREATE INDEX idx_logs_timestamp ON logs(timestamp);
```

### Enable Slow Query Log
In MySQL my.cnf:
```
slow_query_log = 1
long_query_time = 2
```

---

## Backup Your Database

### In phpMyAdmin:
1. Select your database
2. Click "Export" tab
3. Select all tables
4. Click "Go"
5. Save the SQL file

### Via Command Line (local):
```bash
mysqldump -u root -p game_admin_system > backup.sql
```

### Restore from Backup:
1. In phpMyAdmin, click "Import"
2. Select your backup SQL file
3. Click "Import"

---

## Next Steps After Database Setup

1. ✓ Database created and verified
2. → Update `config.php` with your credentials
3. → Upload PHP files to your web server
4. → Test API endpoint: `http://yoursite/api.php?action=get_servers`
5. → Setup Python Admin GUI
6. → Add Roblox server script

See `SETUP_GUIDE.md` for complete instructions.
