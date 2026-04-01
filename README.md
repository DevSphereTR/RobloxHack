# Game Administration System - Complete Multi-Server Solution

A production-ready, **3-part integrated game administration system** for managing multiple Roblox game servers remotely using a Python admin panel backed by a MySQL database and PHP API.

## 🎮 Features

✅ **Multi-Server Management** - Control multiple Roblox servers simultaneously  
✅ **Modern Python GUI** - Beautiful hacker-style admin dashboard using customtkinter  
✅ **Real-time Server Tracking** - Auto-refreshing list of active game servers  
✅ **Secure Command Execution** - Predefined commands without loadstring() vulnerabilities  
✅ **Admin Notifications** - In-game notification for admins when connected  
✅ **Comprehensive Logging** - Full audit trail of all admin actions  
✅ **Zero-Downtime** - Servers continue running independently during GUI disconnections  
✅ **Production Ready** - PDO prepared statements, bcrypt password hashing, HTML5/CSS3  

## 📦 System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                          Admin Workstation                      │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │         Python Desktop Admin GUI (customtkinter)        │  │
│  │  - Login screen with authentication                     │  │
│  │  - Real-time server list (auto-refresh every 5s)       │  │
│  │  - Command console with activity logging               │  │
│  │  - Action buttons (Kick, Ban, Announce, etc.)         │  │
│  │  - Arguments input field                               │  │
│  └──────────────────────────────────────────────────────────┘  │
│                            ↑ HTTP                               │
└─────────────────────────────────────────────────────────────────┘
                              ↑ / ↓
                          INTERNET / LAN
                              ↑ / ↓
┌─────────────────────────────────────────────────────────────────┐
│                   Web Server (XAMPP/Hosting)                    │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │              PHP API (api.php)                           │  │
│  │  - Login endpoint (PDO prepared statements)            │  │
│  │  - Heartbeat registration                             │  │
│  │  - Server listing with auto-cleanup                   │  │
│  │  - Command queueing                                    │  │
│  │  - Command fetching and status updates                │  │
│  └──────────────────────────────────────────────────────────┘  │
│                            ↑ SQL                                │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │        MySQL Database (game_admin_system)              │  │
│  │  - admins: User authentication                        │  │
│  │  - servers: Active game servers tracking             │  │
│  │  - commands: Queued/executed commands                │  │
│  │  - logs: Comprehensive audit trail                   │  │
│  └──────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
                              ↑ HTTP
                          INTERNET / LAN
                              ↑ / ↓
┌─────────────────────────────────────────────────────────────────┐
│              Roblox Game Servers (Multiple)                     │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │     ServerScript (Lua) - Game Server 1                 │  │
│  │  - Heartbeat loop (every 10 seconds)                  │  │
│  │  - Command polling loop (every 3 seconds)            │  │
│  │  - Command execution handlers                        │  │
│  │  - Admin player detection                            │  │
│  └──────────────────────────────────────────────────────────┘  │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │     ServerScript (Lua) - Game Server 2                 │  │
│  │  [Same functionality, independent operation]          │  │
│  └──────────────────────────────────────────────────────────┘  │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │     ServerScript (Lua) - Game Server N                 │  │
│  │  [Same functionality, independent operation]          │  │
│  └──────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

## 📂 Project Structure

```
game-admin-system/
├── README.md                          ← You are here
├── SETUP_GUIDE.md                     ← Comprehensive setup instructions
├── PHPMYADMIN_SETUP.md                ← Detailed phpMyAdmin guide
├── QUICK_REFERENCE.txt                ← Quick reference card
│
├── php_api/                           ← Backend API (Upload to web server)
│   ├── config.php                     ← [EDIT] Database credentials
│   ├── api.php                        ← PHP API with all endpoints
│   ├── index.php                      ← API info page & test tool
│   ├── database.sql                   ← MySQL schema (run once)
│   └── logs/                          ← Auto-created log directory
│
├── python_admin_gui/                  ← Admin GUI (Run on admin workstation)
│   ├── admin_gui.py                   ← [EDIT] Main Python application
│   └── requirements.txt               ← Dependencies (pip install)
│
└── roblox_server_script/              ← Game Server Script (Paste into Roblox)
    └── RobloxServerScript.lua         ← [EDIT] Roblox Lua server script
```

## 🚀 Quick Start

### Prerequisites
- **For Backend**: Apache/PHP 7.4+, MySQL 5.7+, phpMyAdmin
- **For Admin GUI**: Python 3.8+, pip
- **For Roblox**: Roblox Studio

### Option 1: Local Development (XAMPP)

```bash
# 1. Start XAMPP: Click Start next to Apache and MySQL

# 2. Create database via phpMyAdmin
#    - Go to: http://localhost/phpmyadmin/
#    - Paste contents of database.sql into SQL tab
#    - Click "Go"

# 3. Upload PHP files to XAMPP
#    - Copy php_api/ to C:\xampp\htdocs\game-admin-system\php_api\

# 4. Install Python dependencies
pip install customtkinter requests

# 5. Edit and run Python GUI
python python_admin_gui/admin_gui.py  # Change API_URL to http://localhost/...

# 6. Add Roblox script to ServerScriptService
#    - Paste RobloxServerScript.lua
#    - Update API_URL

# 7. Play and test!
```

### Option 2: Production Hosting

```bash
# 1. Create database via cPanel phpMyAdmin
#    - Paste database.sql contents
#    - Note: credentials will be assigned by host

# 2. Upload PHP files via FTP/cPanel File Manager
#    - Upload php_api/ to /public_html/game-admin-system/php_api/

# 3. Edit config.php with hosting credentials
#    - Update DB_HOST, DB_USER, DB_PASS, DB_NAME

# 4. Install Python dependencies (on your machine)
pip install customtkinter requests

# 5. Update admin_gui.py
#    - Change API_URL to https://yourdomain.com/game-admin-system/php_api/api.php

# 6. Update RobloxServerScript.lua
#    - Change API_URL to https://yourdomain.com/game-admin-system/php_api/api.php

# Done! System is live
```

## 💻 Component Detail

### Part 1: PHP API Backend

**Location**: `/php_api/`

Responsible for:
- ✓ Admin authentication (login endpoint)
- ✓ Server registration and heartbeat tracking
- ✓ Command queueing and fetching
- ✓ Admin list management
- ✓ Comprehensive logging

**Endpoints** (7 total):
1. `POST ?action=login` - Authenticate admin
2. `POST ?action=heartbeat` - Server registration
3. `GET ?action=get_servers` - List active servers
4. `POST ?action=queue_command` - Queue command
5. `POST ?action=fetch_commands` - Fetch pending commands
6. `POST ?action=update_command_status` - Mark command executed
7. `GET ?action=get_admin_list` - Get admin usernames

**Security Features**:
- PDO prepared statements (SQL injection prevention)
- bcrypt password hashing
- Input sanitization
- CORS headers
- Request timeout protection
- Automatic server cleanup (30+ seconds timeout)

### Part 2: Python Admin GUI

**Location**: `/python_admin_gui/admin_gui.py`

Features:
- 🎨 Modern UI with customtkinter
- 🔐 Login screen with authentication
- 📊 **Left Panel**: Real-time server list (5-second refresh)
- 📝 **Center Panel**: Console log with activity tracking
- 🎮 **Right Panel**: 8 action buttons for commands
- ⌨️ **Bottom Panel**: Arguments input field
- 🌐 Multi-threading for non-blocking API calls

**Actions Available**:
- 🛑 Shutdown Server
- 🚫 Ban Player
- 👢 Kick Player
- 📦 Require Module (for Lua)
- 🎵 Play Song (by asset ID)
- 📢 Announce System Message
- ❤️ Heal All Players
- ⏰ Change Time of Day

### Part 3: Roblox Lua Server Script

**Location**: `/roblox_server_script/RobloxServerScript.lua`

Functionality:
- 📡 **Heartbeat Loop**: Registers server every 10 seconds
- 🔄 **Command Polling**: Checks for commands every 3 seconds
- ⚡ **Secure Execution**: Predefined handlers (NO loadstring())
- 👥 **Admin Detection**: Notifies admins with in-game GUI
- 🛡️ **Error Handling**: Comprehensive try-catch with logging

**Secure Command Handlers**:
```lua
handlers = {
  kick_player(name),
  ban_player(name),
  shutdown_server(),
  heal_all(),
  change_time(0-24),
  announce_message(text),
  play_song(assetid),
  require_module(id)
}
```

## 🔧 Configuration

### MySQL Database
```php
// config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');              // XAMPP: root
define('DB_PASS', '');                  // XAMPP: blank
define('DB_NAME', 'game_admin_system');
define('DB_PORT', 3306);
```

### Python GUI
```python
# admin_gui.py (line 14)
API_URL = "http://localhost/game-admin-system/php_api/api.php"
# For production: API_URL = "https://yourdomain.com/api.php"
```

### Roblox Script
```lua
-- RobloxServerScript.lua (line 14)
local API_URL = "http://localhost/game-admin-system/php_api/api.php"
-- For production: local API_URL = "https://yourdomain.com/api.php"
```

## 📊 Database Schema

### admins
```
id, username, password_hash, email, is_active, last_login, created_at
```

### servers
```
id, job_id, server_name, player_count, status, last_ping, created_at
```

### commands
```
id, job_id, command_name, arguments, status, created_at, executed_at, error_message
```

### logs
```
id, admin_username, action, target_job_id, command_name, arguments, status, timestamp
```

## 🔐 Security

- **✓ SQL Injection Prevention**: PDO prepared statements
- **✓ Password Security**: bcrypt hashing
- **✓ Input Validation**: Sanitization on all inputs
- **✓ No Hardcoding**: Credentials in config.php (not in code)
- **✓ Secure Execution**: No loadstring() in Lua
- **✓ CORS Protected**: Origin validation
- **✓ Timeout Protection**: Request timeouts configured
- **✓ Auto-Cleanup**: Dead servers removed after 30 seconds
- **⚠️ TODO Production**: Use HTTPS/SSL, environment variables, rate limiting

## 📈 Performance

- ✅ Servers list refreshes every 5 seconds (configurable)
- ✅ Commands polled every 3 seconds (configurable)
- ✅ Server heartbeat every 10 seconds (configurable)
- ✅ Database indexes on frequently queried columns
- ✅ Multi-threading prevents GUI blocking
- ✅ Automatic server cleanup (no manual intervention)

## 🧪 Testing

### Test API
```bash
# Get active servers
curl "http://localhost/api.php?action=get_servers"

# Test login
curl -X POST "http://localhost/api.php?action=login" \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'
```

### Test via phpMyAdmin
```sql
-- View active servers
SELECT * FROM servers WHERE status = 'active';

-- View pending commands
SELECT * FROM commands WHERE status = 'pending';

-- View latest logs
SELECT * FROM logs ORDER BY timestamp DESC LIMIT 20;
```

### Test in Roblox Studio
1. Open your game in Roblox Studio
2. Paste ServerScript into ServerScriptService
3. Click "Play"
4. Check Output window for: `[INFO] === Game Admin System Initialized ===`
5. Server should appear in Python GUI after 10 seconds

## 🐛 Troubleshooting

| Issue | Solution |
|-------|----------|
| "Cannot connect to API" | Verify API_URL, check XAMPP/server running |
| No servers in GUI | Check Roblox script API_URL, verify HttpService enabled |
| Commands not executing | Check Roblox Output window, verify player exists |
| Database connection error | Verify credentials in config.php, check MySQL running |
| Python GUI won't start | `pip install customtkinter requests`, Python 3.8+ required |

See `SETUP_GUIDE.md` for detailed troubleshooting.

## 📚 Documentation

- **SETUP_GUIDE.md** - Complete step-by-step setup instructions
- **PHPMYADMIN_SETUP.md** - Detailed database setup with screenshots
- **QUICK_REFERENCE.txt** - Quick reference card for developers
- **api.php** - Inline code documentation

## 🎯 Default Credentials

| Field | Value |
|-------|-------|
| Username | `admin` |
| Password | `admin123` |
| Database | `game_admin_system` |

⚠️ **Change these immediately in production!**

## 📋 Deployment Checklist

- [ ] Database created and verified
- [ ] config.php updated with correct credentials
- [ ] PHP files uploaded to web server
- [ ] API endpoint tested (curl command)
- [ ] Python dependencies installed (pip)
- [ ] admin_gui.py API_URL updated
- [ ] RobloxServerScript.lua API_URL updated
- [ ] HttpService enabled in Roblox game settings
- [ ] Server script added to ServerScriptService
- [ ] Admin account password changed from default
- [ ] HTTPS configured (production only)
- [ ] Database backups configured

## 🔄 Version History

**v1.0** (Current)
- Complete 3-part system
- 7 API endpoints
- 8 secure command handlers
- Full production ready

## 📞 Support

For issues:
1. Check `SETUP_GUIDE.md` troubleshooting section
2. View API logs: `/php_api/logs/YYYY-MM-DD.log`
3. Test API endpoints manually with curl
4. Check Roblox Output window for script errors
5. Verify all configuration files match your setup

## 📄 License & Usage

This is a complete, ready-to-use system for educational and proprietarygame administration. Modify as needed for your specific use case.

## 🎓 Learning Resources

This system demonstrates:
- ✅ PHP REST API design with PDO
- ✅ MySQL database schema design
- ✅ Python GUI development with customtkinter
- ✅ Roblox Lua game server scripting
- ✅ HTTP client implementation
- ✅ JSON data serialization
- ✅ Multi-threading patterns
- ✅ Web security best practices

---

**Ready to deploy?** Start with [SETUP_GUIDE.md](SETUP_GUIDE.md) 🚀
