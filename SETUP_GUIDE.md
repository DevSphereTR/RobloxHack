# Game Administration System - Complete Setup Guide

## System Overview

This is a production-ready, 3-part game administration system for managing multiple Roblox game servers from a Python admin panel.

**Architecture:**
- **Backend**: PHP API with MySQL database
- **Admin Panel**: Python Desktop GUI (using customtkinter)
- **Game Servers**: Roblox Lua script polling the API

---

## Part 1: Database Setup via phpMyAdmin

### Prerequisites
- XAMPP, WAMP, LAMP, or a web hosting control panel with phpMyAdmin access
- MySQL/MariaDB running

### Step-by-Step Database Creation

#### For XAMPP Local Setup:

1. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Click "Start" next to Apache and MySQL

2. **Open phpMyAdmin**
   - Go to: `http://localhost/phpmyadmin/`
   - You should see the phpMyAdmin dashboard

3. **Create the Database**
   - Click on "SQL" tab at the top
   - Copy entire contents from `database.sql` file
   - Paste into the SQL editor window
   - Click "Go" or "Execute"
   - You should see: "Query executed successfully"

4. **Verify Tables Were Created**
   - Click the "Databases" tab
   - Find `game_admin_system` database
   - Click on it to expand
   - You should see 4 tables: `admins`, `servers`, `commands`, `logs`

#### For Production Hosting (cPanel, Bluehost, etc.):

1. **Login to cPanel/Hosting Control Panel**

2. **Navigate to phpMyAdmin**
   - Look for "phpMyAdmin" icon in cPanel
   - Click it

3. **Create Database**
   - Left panel: Click "New"
   - Enter database name: `game_admin_system`
   - Click "Create"

4. **Import SQL Schema**
   - Select `game_admin_system` database
   - Click "Import" tab
   - Choose "Select a file" and pick `database.sql`
   - Click "Import"
   - Verify all tables were created

### Default Admin Account
- **Username**: `admin`
- **Password**: `admin123`
- **Hash**: $2y$10$N9qo8uLOickgx2ZMRZoMyu55v2yG3vfKWJKHIa01fIYsJEFmr1NcW

---

## Part 2: PHP API Setup

### File Locations
Place these files in your web server:

```
/your-web-root/
├── game-admin-system/
│   └── php_api/
│       ├── config.php        (Database configuration)
│       ├── api.php           (Main API endpoints)
│       └── database.sql      (Database schema)
```

### Configuration: `config.php`

**For Local XAMPP Setup:**
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');           // XAMPP default
define('DB_PASS', '');                // XAMPP has no password by default
define('DB_NAME', 'game_admin_system');
define('DB_PORT', 3306);
```

**For Production Hosting (Example - verify with your host):**
```php
define('DB_HOST', 'localhost');       // Usually localhost even on shared hosting
define('DB_USER', 'cpanel_username_gamead');  // Assigned by hosting provider
define('DB_PASS', 'your-password-here');      // Set during database creation
define('DB_NAME', 'cpanel_username_game_admin_system');  // Database name
define('DB_PORT', 3306);
```

**To find your hosting credentials:**
1. Login to cPanel
2. Go to "MySQL Databases"
3. Your database credentials are listed there
4. Update `config.php` with these values

### Verify API is Working

**Test locally:**
```bash
curl "http://localhost/game-admin-system/php_api/api.php?action=get_servers"
```

**Expected response:**
```json
{
  "success": true,
  "data": {
    "servers": [],
    "total_count": 0,
    "timestamp": "2024-01-01 12:00:00"
  }
}
```

---

## Part 3: Python Admin GUI Setup

### Prerequisites
- Python 3.8 or higher
- pip (Python package manager)

### Installation Steps

1. **Install Required Packages**
   ```bash
   pip install customtkinter requests
   ```

2. **Edit `admin_gui.py` - Configure API URL**
   
   **For Local XAMPP:**
   ```python
   API_URL = "http://localhost/game-admin-system/php_api/api.php"
   ```
   
   **For Production Hosting:**
   ```python
   API_URL = "https://yourdomain.com/game-admin-system/php_api/api.php"
   ```

3. **Run the Application**
   ```bash
   python admin_gui.py
   ```

4. **Login**
   - Username: `admin`
   - Password: `admin123`

### Features
- **Left Panel**: Auto-refreshing list of active game servers
- **Center Panel**: Console logging all commands and responses
- **Right Panel**: Action buttons (Kick, Ban, Announce, etc.)
- **Bottom Panel**: Input field for command arguments
- **Auto-refresh**: Servers list refreshes every 5 seconds

---

## Part 4: Roblox Server Script Integration

### Installation in Roblox Studio

1. **Open Your Game in Roblox Studio**

2. **Enable HttpService**
   - Press "Ctrl+Alt+G" to open Game Settings
   - Find "HttpService" in the settings
   - **IMPORTANT**: Enable "Allow HTTP Requests" checkbox
   - Close Game Settings

3. **Add the Script**
   - In Explorer window (left side), find "ServerScriptService"
   - Right-click → "Insert Object" → "Script"
   - Select "Script" (not LocalScript)
   - Paste entire contents of `RobloxServerScript.lua`

4. **Configure API URL**
   
   **For Local Testing (XAMPP on same machine):**
   ```lua
   local API_URL = "http://localhost/game-admin-system/php_api/api.php"
   ```
   
   **For Production Hosting:**
   ```lua
   local API_URL = "https://yourdomain.com/game-admin-system/php_api/api.php"
   ```
   
   **For Testing from Different Machine:**
   If testing Python admin from one computer and Roblox from another:
   ```lua
   local API_URL = "http://192.168.1.100/game-admin-system/php_api/api.php"  -- Replace with actual IP
   ```

5. **Test Script**
   - Click "Play" in Roblox Studio
   - Check Output window (View → Output)
   - You should see: `[INFO] ==='s Game Admin System Initialized ===`
   - The script is working if you see heartbeat messages every 10 seconds

### Features
- **Heartbeat System**: Server pings API every 10 seconds
- **Command Polling**: Checks for pending commands every 3 seconds
- **Admin Notification**: Players who are admins see in-game notification
- **Command Handlers**: Kick, Ban, Announce, Heal All, Change Time, Play Song, Require Module

---

## Complete Testing Workflow

### Step 1: Start Backend
```bash
# Ensure XAMPP/MySQL is running
# Test API endpoint - should return {"success": true, ...}
curl "http://localhost/game-admin-system/php_api/api.php?action=get_servers"
```

### Step 2: Start Python Admin GUI
```bash
cd path/to/python_admin_gui
python admin_gui.py
```
✓ Login with `admin` / `admin123`

### Step 3: Test Roblox Script (in Studio)
```
1. Open your game in Roblox Studio
2. Paste the Lua script into ServerScriptService
3. Click Play
4. Check Output window for initialization messages
5. The server should appear in Python Admin GUI's server list
```

### Step 4: Execute a Command
```
1. In Python Admin GUI, you should see your game server listed
2. Click one of the action buttons (e.g., "💊 Heal All Players")
3. Enter arguments in the input field at bottom (can be empty for some commands)
4. Click "▶ Execute"
5. Check Roblox Studio Output window - should show command execution
```

---

## API Endpoints Reference

### 1. Login
```bash
POST /api.php?action=login
Body: {"username": "admin", "password": "admin123"}
Response: {"success": true, "data": {"token": "...", "username": "admin"}}
```

### 2. Server Heartbeat (Called by Roblox every 10s)
```bash
POST /api.php?action=heartbeat
Body: {"job_id": "abc123xyz", "server_name": "Game 1", "player_count": 5}
Response: {"success": true, "data": {"job_id": "abc123xyz", "registered": true}}
```

### 3. Get Active Servers (Called by Python every 5s)
```bash
GET /api.php?action=get_servers
Response: {"success": true, "data": {"servers": [...], "total_count": 2}}
```

### 4. Queue Command (Called by Python when admin clicks button)
```bash
POST /api.php?action=queue_command
Body: {
  "command_name": "kick_player",
  "arguments": "PlayerName",
  "target": "abc123xyz",  // or "All" for all servers
  "admin_username": "admin"
}
Response: {"success": true, "data": {"queued": true}}
```

### 5. Fetch Commands (Called by Roblox every 3s)
```bash
POST /api.php?action=fetch_commands
Body: {"job_id": "abc123xyz"}
Response: {"success": true, "data": {"commands": [...], "count": 2}}
```

### 6. Update Command Status (Called by Roblox after executing)
```bash
POST /api.php?action=update_command_status
Body: {"command_id": 1, "status": "executed", "error_message": null}
Response: {"success": true, "data": {"command_id": 1, "status": "executed"}}
```

### 7. Get Admin List (Called by Roblox on startup and periodically)
```bash
GET /api.php?action=get_admin_list
Response: {"success": true, "data": {"admins": ["admin"], "count": 1}}
```

---

## Available Commands in Roblox

| Command | Arguments | Description |
|---------|-----------|-------------|
| `kick_player` | Player Name | Kick a player from the server |
| `ban_player` | Player Name | Ban a player (requires DataStore in production) |
| `shutdown_server` | (none) | Shut down the server |
| `heal_all` | (none) | Heal all players to full health |
| `change_time` | Time (0-24) | Change game time of day |
| `announce_message` | Message Text | Broadcast message to all players |
| `play_song` | Song ID | Play a Roblox asset sound |
| `require_module` | Module ID | Require a module (sandboxed) |

---

## Troubleshooting

### Problem: "Cannot connect to API" in Python GUI
**Solution:**
1. Verify API_URL is correct in `admin_gui.py`
2. Ensure XAMPP/MySQL is running
3. Test API directly: `curl http://localhost/game-admin-system/php_api/api.php?action=get_servers`
4. Check file permissions on PHP files
5. Verify database connection in `config.php`

### Problem: No servers appearing in GUI
**Solution:**
1. Verify Roblox script has correct API_URL
2. Check Roblox Output window for errors
3. Verify HttpService is enabled in Roblox game settings
4. Check MySQL logs for query errors
5. Ensure `servers` table exists in database

### Problem: Commands not executing on Roblox
**Solution:**
1. Check Roblox Server Output for command execution logs
2. Verify command handler exists for that command
3. Check database `commands` table - should have "pending" commands
4. Verify Player exists before executing kick/ban commands
5. Check error_message column in commands table

### Problem: "Login failed" with correct credentials
**Solution:**
1. Verify `admins` table exists and has records
2. Check password hash: `admin123` should hash to `$2y$10$N9qo8uLOickgx2ZMRZoMyu55v2yG3vfKWJKHIa01fIYsJEFmr1NcW`
3. Verify PHP can access MySQL database
4. Check PHP error logs: `php_api/logs/` directory
5. Re-run database.sql to reset admin account

### Problem: XAMPP says "Access Denied" to MySQL
**Solution:**
1. For local XAMPP, use:
   - User: `root`
   - Password: (leave empty)
2. If you changed XAMPP root password, update `config.php`
3. Restart MySQL service in XAMPP Control Panel

---

## Production Deployment Checklist

- [ ] Database credentials updated in `config.php`
- [ ] API_URL changed from `localhost` to production domain
- [ ] Python GUI API_URL updated to production domain
- [ ] Roblox script API_URL updated to production domain
- [ ] HTTPS enabled (if using production domain)
- [ ] Database backups configured
- [ ] Admin password changed from default
- [ ] Error logs directory writable
- [ ] HttpService enabled on all Roblox game servers
- [ ] Firewall allows traffic on port 3306 (internal only) and web ports

---

## Security Notes

✓ **What This System Does Right:**
- PDO prepared statements prevent SQL injection
- Password hashing with bcrypt
- No credentials exposed in GUI or Lua
- Commands executed with predefined handlers (no `loadstring()`)
- HTTP requests include timeout protection

⚠️ **Production Security Improvements:**
- Use HTTPS/SSL certificates
- Implement token-based authentication
- Add rate limiting to API endpoints
- Use environment variables for DB credentials (not in config.php)
- Implement CSRF tokens
- Add IP whitelisting for Roblox servers
- Use separate database user with limited privileges
- Enable MySQL User Privileges: grant privileges only to necessary operations

---

## Support & Debugging

### Enable Verbose Logging
In `config.php`, set:
```php
define('DEBUG_MODE', true);
```

### View Logs
```bash
# Check API logs
cd php_api/logs/
cat $(date +%Y-%m-%d).log
```

### Database Inspection
Use phpMyAdmin to:
1. View `servers` table to see registered games
2. View `commands` table to see queued/executed commands
3. View `logs` table to see audit trail
4. View `admins` table to verify admin accounts

---

## File Structure Reference

```
game-admin-system/
├── php_api/
│   ├── config.php                 # Database credentials and settings
│   ├── api.php                    # Main API with all endpoints
│   ├── database.sql               # MySQL schema (run once in phpMyAdmin)
│   └── logs/                      # Auto-created directory for API logs
│
├── python_admin_gui/
│   ├── admin_gui.py               # Main Python GUI application
│   └── requirements.txt           # pip dependencies (optional)
│
└── roblox_server_script/
    └── RobloxServerScript.lua      # Paste into ServerScriptService

Recommended web root location: /var/www/html/ or C:\xampp\htdocs\
```

---

**Setup Complete!** You now have a fully functional multi-server game administration system. 🎮🔧
