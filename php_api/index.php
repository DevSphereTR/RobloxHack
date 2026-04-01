<?php
/**
 * Game Admin System - API Information Page
 * This page provides information about the API and can be used to verify setup
 */

// Check if requested action
$action = $_GET['action'] ?? null;

if ($action === 'test') {
    header('Content-Type: application/json');
    
    // Try to connect to database
    require_once 'config.php';
    
    $test_results = [
        'api_version' => '1.0.0',
        'timestamp' => date('Y-m-d H:i:s'),
        'endpoints' => [],
        'database' => []
    ];
    
    // Test database connection
    try {
        $pdo = get_db_connection();
        $test_results['database']['status'] = 'connected';
        $test_results['database']['host'] = DB_HOST;
        $test_results['database']['name'] = DB_NAME;
        
        // Check tables
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $test_results['database']['tables'] = $tables;
        
    } catch (Exception $e) {
        $test_results['database']['status'] = 'error';
        $test_results['database']['error'] = $e->getMessage();
    }
    
    // List available endpoints
    $test_results['endpoints'] = [
        'login' => ['method' => 'POST', 'body' => ['username', 'password']],
        'heartbeat' => ['method' => 'POST', 'body' => ['job_id', 'server_name', 'player_count']],
        'get_servers' => ['method' => 'GET'],
        'queue_command' => ['method' => 'POST', 'body' => ['command_name', 'arguments', 'target', 'admin_username']],
        'fetch_commands' => ['method' => 'POST', 'body' => ['job_id']],
        'update_command_status' => ['method' => 'POST', 'body' => ['command_id', 'status', 'error_message']],
        'get_admin_list' => ['method' => 'GET']
    ];
    
    echo json_encode($test_results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Display HTML information page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Admin System - API</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            background-color: #0B0E11;
            color: #ECF0F1;
            line-height: 1.6;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: #12171D;
            border: 2px solid #FF6B35;
            border-radius: 8px;
            padding: 30px;
        }
        header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid #FF6B35;
            padding-bottom: 20px;
        }
        h1 {
            color: #FF6B35;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        h2 {
            color: #FF6B35;
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 1.5em;
        }
        h3 {
            color: #2ECC71;
            margin-top: 20px;
            margin-bottom: 10px;
        }
        .endpoint {
            background-color: #0B0E11;
            border-left: 4px solid #FF6B35;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .endpoint code {
            background-color: #1A1F25;
            padding: 8px 12px;
            border-radius: 4px;
            display: block;
            margin: 10px 0;
            overflow-x: auto;
        }
        .method {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            margin-right: 10px;
            font-weight: bold;
        }
        .method.post { background-color: #E74C3C; }
        .method.get { background-color: #3498DB; }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #FF6B35;
            color: #0B0E11;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            margin: 10px 5px 10px 0;
            cursor: pointer;
            border: none;
            font-family: 'Courier New', monospace;
            font-size: 1em;
        }
        .button:hover {
            background-color: #FF8A57;
        }
        .success {
            color: #2ECC71;
        }
        .error {
            color: #E74C3C;
        }
        .info {
            background-color: #1A1F25;
            border-left: 4px solid #3498DB;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        table {
            width: 100%;
            margin: 15px 0;
            border-collapse: collapse;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #FF6B35;
        }
        th {
            background-color: #1A1F25;
            color: #FF6B35;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>⚙️ GAME ADMIN SYSTEM</h1>
            <p>Multi-Server Administration & Command Routing API</p>
            <p style="color: #95A5A6; font-size: 0.9em; margin-top: 10px;">Version 1.0</p>
        </header>

        <div class="info">
            <strong>Status:</strong> <span class="success">✓ API Online</span><br>
            <strong>Timestamp:</strong> <?php echo date('Y-m-d H:i:s'); ?><br>
            <strong>Base URL:</strong> <?php echo $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>
        </div>

        <h2>📋 Available Endpoints</h2>

        <div class="endpoint">
            <h3>1. Login <span class="method post">POST</span></h3>
            <p>Authenticate admin user and receive auth token</p>
            <code>POST /api.php?action=login</code>
            <strong>Body:</strong>
            <code>{"username": "admin", "password": "admin123"}</code>
            <strong>Response:</strong>
            <code>{"success": true, "data": {"token": "...", "username": "admin"}}</code>
        </div>

        <div class="endpoint">
            <h3>2. Server Heartbeat <span class="method post">POST</span></h3>
            <p>Register/update server status (called every 10 seconds by Roblox)</p>
            <code>POST /api.php?action=heartbeat</code>
            <strong>Body:</strong>
            <code>{"job_id": "abc123", "server_name": "Game 1", "player_count": 5}</code>
        </div>

        <div class="endpoint">
            <h3>3. Get Active Servers <span class="method get">GET</span></h3>
            <p>Retrieve list of currently online game servers</p>
            <code>GET /api.php?action=get_servers</code>
            <strong>Response:</strong>
            <code>{"success": true, "data": {"servers": [...], "total_count": 2}}</code>
        </div>

        <div class="endpoint">
            <h3>4. Queue Command <span class="method post">POST</span></h3>
            <p>Queue a command to be executed on a specific server or all servers</p>
            <code>POST /api.php?action=queue_command</code>
            <strong>Body:</strong>
            <code>{"command_name": "kick_player", "arguments": "PlayerName", "target": "abc123", "admin_username": "admin"}</code>
        </div>

        <div class="endpoint">
            <h3>5. Fetch Commands <span class="method post">POST</span></h3>
            <p>Fetch pending commands for a specific server (called every 3 seconds)</p>
            <code>POST /api.php?action=fetch_commands</code>
            <strong>Body:</strong>
            <code>{"job_id": "abc123"}</code>
        </div>

        <div class="endpoint">
            <h3>6. Update Command Status <span class="method post">POST</span></h3>
            <p>Mark a command as executed or failed</p>
            <code>POST /api.php?action=update_command_status</code>
            <strong>Body:</strong>
            <code>{"command_id": 1, "status": "executed", "error_message": null}</code>
        </div>

        <div class="endpoint">
            <h3>7. Get Admin List <span class="method get">GET</span></h3>
            <p>Get list of active admin usernames</p>
            <code>GET /api.php?action=get_admin_list</code>
            <strong>Response:</strong>
            <code>{"success": true, "data": {"admins": ["admin"], "count": 1}}</code>
        </div>

        <h2>🧪 Quick Test</h2>
        <p>Click the button below to test API connectivity and database connection:</p>
        <button class="button" onclick="testAPI()">🔍 Test API Connection</button>
        <div id="test-result" style="margin-top: 20px;"></div>

        <h2>📚 Documentation</h2>
        <ul style="margin: 15px 0 15px 30px;">
            <li><a href="../../SETUP_GUIDE.md" style="color: #FF6B35;">SETUP_GUIDE.md</a> - Complete setup instructions</li>
            <li><a href="../../PHPMYADMIN_SETUP.md" style="color: #FF6B35;">PHPMYADMIN_SETUP.md</a> - Database setup guide</li>
            <li><a href="../../QUICK_REFERENCE.txt" style="color: #FF6B35;">QUICK_REFERENCE.txt</a> - Quick reference card</li>
            <li><a href="../../README.md" style="color: #FF6B35;">README.md</a> - General information</li>
        </ul>

        <h2>⚙️ Configuration</h2>
        <p>Edit <code>config.php</code> to configure database connection:</p>
        <table>
            <tr>
                <th>Setting</th>
                <th>Default (XAMPP)</th>
                <th>Production</th>
            </tr>
            <tr>
                <td>DB_HOST</td>
                <td>localhost</td>
                <td>localhost (usually)</td>
            </tr>
            <tr>
                <td>DB_USER</td>
                <td>root</td>
                <td>your_username_admin</td>
            </tr>
            <tr>
                <td>DB_PASS</td>
                <td>(empty)</td>
                <td>(your password)</td>
            </tr>
            <tr>
                <td>DB_NAME</td>
                <td>game_admin_system</td>
                <td>your_username_game_admin_system</td>
            </tr>
        </table>

        <h2>🔐 Default Credentials</h2>
        <p><strong>Username:</strong> admin</p>
        <p><strong>Password:</strong> admin123</p>
        <p style="color: #E74C3C; margin-top: 10px;">⚠️ Change these credentials immediately in production!</p>

        <h2>📞 Support</h2>
        <p>For issues or questions, refer to the documentation files or check the logs in:</p>
        <code>/php_api/logs/YYYY-MM-DD.log</code>

    </div>

    <script>
        function testAPI() {
            const resultDiv = document.getElementById('test-result');
            resultDiv.innerHTML = '<p style="color: #F39C12;">Testing...</p>';

            fetch('?action=test')
                .then(response => response.json())
                .then(data => {
                    let html = '<h3 style="color: #2ECC71;">✓ Test Results</h3>';
                    
                    if (data.database.status === 'connected') {
                        html += '<p class="success">✓ Database: Connected</p>';
                        html += '<p>Database: ' + data.database.name + '</p>';
                        html += '<p>Tables: ' + data.database.tables.join(', ') + '</p>';
                    } else {
                        html += '<p class="error">✗ Database: ' + data.database.error + '</p>';
                    }
                    
                    html += '<h3 style="color: #2ECC71; margin-top: 20px;">Available Endpoints:</h3>';
                    html += '<ul style="margin: 10px 0 10px 20px;">';
                    for (const [endpoint, info] of Object.entries(data.endpoints)) {
                        html += '<li>' + endpoint + ' (' + info.method + ')</li>';
                    }
                    html += '</ul>';
                    
                    resultDiv.innerHTML = html;
                })
                .catch(error => {
                    resultDiv.innerHTML = '<p class="error">✗ Error: ' + error.message + '</p>';
                });
        }
    </script>
</body>
</html>
