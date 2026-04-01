<?php
/**
 * Game Admin System - PHP API
 * Production-Ready Multi-Server Management and Command Routing
 * Uses MySQL database with PDO for secure connections
 * 
 * Endpoints:
 * - POST /api.php?action=login - Validate admin credentials
 * - POST /api.php?action=heartbeat - Server heartbeat registration
 * - GET /api.php?action=get_servers - List active servers
 * - POST /api.php?action=queue_command - Queue command for execution
 * - POST /api.php?action=fetch_commands - Roblox servers fetch pending commands
 * - POST /api.php?action=update_command_status - Mark command as executed/failed
 * - GET /api.php?action=get_admin_list - Get list of admin usernames (for Roblox)
 */

// Clean output buffer - no output before JSON
ob_start();
ob_clean();

require_once 'config.php';

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

class GameAdminAPI {
    private $pdo;
    private $heartbeat_timeout = 30; // seconds
    
    public function __construct() {
        try {
            $this->pdo = get_db_connection();
            log_action('INFO', 'API initialized successfully');
        } catch (Exception $e) {
            log_action('ERROR', 'Database connection failed', ['error' => $e->getMessage()]);
            $this->error('Database connection failed', 500);
        }
    }
    
    /**
     * LOGIN ENDPOINT
     * POST /api.php?action=login
     * Body: {"username": "admin", "password": "admin123"}
     * Returns: {"success": true, "data": {"token": "...", "username": "admin", "message": "Login successful"}}
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required', 405);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['username']) || !isset($data['password'])) {
            log_action('WARNING', 'Login attempt with missing credentials');
            return $this->error('Missing username or password', 400);
        }
        
        $username = sanitize_input($data['username'], 'string');
        $password = trim($data['password'] ?? '');  // Strip whitespace from password!
        
        if (empty($username) || empty($password) || strlen($username) > 50) {
            return $this->error('Invalid username or password format', 400);
        }
        
        try {
            // Cleanup dead servers before login
            $this->cleanup_dead_servers();
            
            // Query admin user
            $stmt = $this->pdo->prepare("SELECT id, username, password_hash, is_active FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$admin || !$admin['is_active']) {
                log_action('WARNING', 'Failed login attempt (user not found)', ['username' => $username]);
                return $this->error('Invalid credentials', 401);
            }
            
            // Verify password hash
            if (!password_verify($password, $admin['password_hash'])) {
                log_action('WARNING', 'Failed login attempt (wrong password)', ['username' => $username]);
                return $this->error('Invalid credentials', 401);
            }
            
            // Update last login
            $stmt = $this->pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$admin['id']]);
            
            // Generate token (SHA256 hash of username + timestamp + random)
            $token = hash('sha256', $username . microtime(true) . uniqid(mt_rand(), true));
            
            log_action('INFO', 'Successful login', ['username' => $username]);
            
            return $this->success([
                'token' => $token,
                'username' => $username,
                'message' => 'Login successful',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Login error', ['error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * SERVER HEARTBEAT ENDPOINT
     * POST /api.php?action=heartbeat
     * Body: {"job_id": "xyz123", "server_name": "Game 1", "player_count": 5}
     */
    public function heartbeat() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required', 405);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['job_id'])) {
            return $this->error('Missing job_id', 400);
        }
        
        $job_id = sanitize_input($data['job_id'], 'alphanumeric');
        $server_name = sanitize_input($data['server_name'] ?? 'Unnamed Server', 'string');
        $player_count = intval($data['player_count'] ?? 0);
        
        if (empty($job_id)) {
            return $this->error('Invalid job_id format', 400);
        }
        
        try {
            // Use INSERT ... ON DUPLICATE KEY UPDATE for atomic operation
            $stmt = $this->pdo->prepare("
                INSERT INTO servers (job_id, server_name, player_count, status, last_ping)
                VALUES (?, ?, ?, 'active', NOW())
                ON DUPLICATE KEY UPDATE
                    server_name = VALUES(server_name),
                    player_count = VALUES(player_count),
                    status = 'active',
                    last_ping = NOW()
            ");
            $stmt->execute([$job_id, $server_name, $player_count]);
            
            // Log to database (use NULL for system-generated heartbeats)
            $stmt = $this->pdo->prepare("
                INSERT INTO logs (admin_username, action, target_job_id, status)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([null, 'HEARTBEAT', $job_id, 'active']);
            
            return $this->success([
                'job_id' => $job_id,
                'registered' => true,
                'message' => 'Heartbeat received and registered'
            ]);
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Heartbeat error', ['job_id' => $job_id, 'error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * GET ACTIVE SERVERS ENDPOINT
     * GET /api.php?action=get_servers
     * Returns list of currently active servers with auto-cleanup
     */
    public function get_servers() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $this->error('GET method required', 405);
        }
        
        try {
            // Auto-cleanup: mark servers offline if no heartbeat in 30+ seconds
            $this->cleanup_dead_servers();
            
            // Query active servers
            $stmt = $this->pdo->prepare("
                SELECT 
                    job_id,
                    server_name,
                    player_count,
                    status,
                    last_ping,
                    created_at
                FROM servers
                WHERE status = 'active'
                ORDER BY last_ping DESC
            ");
            $stmt->execute();
            $servers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $this->success([
                'servers' => $servers,
                'total_count' => count($servers),
                'timestamp' => date('Y-m-d H:i:s'),
                'next_refresh' => date('Y-m-d H:i:s', strtotime('+5 seconds'))
            ]);
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Get servers error', ['error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * QUEUE COMMAND ENDPOINT
     * POST /api.php?action=queue_command
     * Body: {"command_name": "kick_player", "arguments": "PlayerName", "target": "jobid" or "All", "admin_username": "admin"}
     */
    public function queue_command() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required', 405);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['command_name']) || !isset($data['target'])) {
            return $this->error('Missing command_name or target', 400);
        }
        
        $command_name = sanitize_input($data['command_name'], 'string');
        $target = sanitize_input($data['target'], 'string');
        $arguments = $data['arguments'] ?? '';
        $admin_username = sanitize_input($data['admin_username'] ?? 'unknown', 'string');
        
        if (empty($command_name) || empty($target)) {
            return $this->error('Invalid command_name or target', 400);
        }
        
        try {
            $queued_count = 0;
            
            if ($target === 'All') {
                // Queue for all active servers
                $stmt = $this->pdo->prepare("SELECT job_id FROM servers WHERE status = 'active'");
                $stmt->execute();
                $servers = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (empty($servers)) {
                    return $this->error('No active servers available', 400);
                }
                
                $insert_stmt = $this->pdo->prepare("
                    INSERT INTO commands (job_id, command_name, arguments, status)
                    VALUES (?, ?, ?, 'pending')
                ");
                
                foreach ($servers as $job_id) {
                    $insert_stmt->execute([$job_id, $command_name, $arguments]);
                    
                    $log_stmt = $this->pdo->prepare("
                        INSERT INTO logs (admin_username, action, target_job_id, command_name, arguments)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $log_stmt->execute([$admin_username, 'COMMAND_QUEUED', $job_id, $command_name, $arguments]);
                    
                    $queued_count++;
                }
                
                return $this->success([
                    'queued' => true,
                    'target' => 'All',
                    'servers_count' => $queued_count,
                    'message' => "Command queued for $queued_count server(s)"
                ]);
                
            } else {
                // Queue for specific server
                $verify_stmt = $this->pdo->prepare("SELECT id FROM servers WHERE job_id = ? AND status = 'active'");
                $verify_stmt->execute([$target]);
                
                if (!$verify_stmt->fetch()) {
                    return $this->error('Target server not found or inactive', 404);
                }
                
                $stmt = $this->pdo->prepare("
                    INSERT INTO commands (job_id, command_name, arguments, status)
                    VALUES (?, ?, ?, 'pending')
                ");
                $stmt->execute([$target, $command_name, $arguments]);
                
                $log_stmt = $this->pdo->prepare("
                    INSERT INTO logs (admin_username, action, target_job_id, command_name, arguments)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $log_stmt->execute([$admin_username, 'COMMAND_QUEUED', $target, $command_name, $arguments]);
                
                return $this->success([
                    'queued' => true,
                    'target' => $target,
                    'message' => 'Command queued successfully'
                ]);
            }
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Queue command error', ['error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * FETCH COMMANDS ENDPOINT
     * POST /api.php?action=fetch_commands
     * Body: {"job_id": "xyz123"}
     * Returns pending commands for the server
     */
    public function fetch_commands() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required', 405);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['job_id'])) {
            return $this->error('Missing job_id', 400);
        }
        
        $job_id = sanitize_input($data['job_id'], 'alphanumeric');
        
        if (empty($job_id)) {
            return $this->error('Invalid job_id format', 400);
        }
        
        try {
            // Fetch pending commands
            $stmt = $this->pdo->prepare("
                SELECT id, job_id, command_name, arguments, created_at
                FROM commands
                WHERE job_id = ? AND status = 'pending'
                ORDER BY created_at ASC
                LIMIT 10
            ");
            $stmt->execute([$job_id]);
            $commands = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $this->success([
                'job_id' => $job_id,
                'commands' => $commands,
                'count' => count($commands),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Fetch commands error', ['job_id' => $job_id, 'error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * UPDATE COMMAND STATUS ENDPOINT
     * POST /api.php?action=update_command_status
     * Body: {"command_id": 1, "status": "executed", "error_message": null}
     */
    public function update_command_status() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required', 405);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['command_id']) || !isset($data['status'])) {
            return $this->error('Missing command_id or status', 400);
        }
        
        $command_id = intval($data['command_id']);
        $status = sanitize_input($data['status'], 'string');
        $error_message = $data['error_message'] ?? null;
        
        if ($command_id <= 0 || !in_array($status, ['executed', 'failed', 'pending'])) {
            return $this->error('Invalid command_id or status', 400);
        }
        
        try {
            $stmt = $this->pdo->prepare("
                UPDATE commands
                SET status = ?, executed_at = NOW(), error_message = ?
                WHERE id = ?
            ");
            $stmt->execute([$status, $error_message, $command_id]);
            
            return $this->success([
                'command_id' => $command_id,
                'status' => $status,
                'message' => 'Command status updated'
            ]);
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Update command status error', ['error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * GET ADMIN LIST ENDPOINT
     * GET /api.php?action=get_admin_list
     * Returns list of active admin usernames (for Roblox ingame notification)
     */
    public function get_admin_list() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $this->error('GET method required', 405);
        }
        
        try {
            $stmt = $this->pdo->prepare("SELECT username FROM admins WHERE is_active = 1 ORDER BY username ASC");
            $stmt->execute();
            $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            return $this->success([
                'admins' => $admins,
                'count' => count($admins),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
        } catch (PDOException $e) {
            log_action('ERROR', 'Get admin list error', ['error' => $e->getMessage()]);
            return $this->error('Database error', 500);
        }
    }
    
    /**
     * HELPER METHODS
     */
    
    /**
     * Cleanup servers that haven't sent heartbeat in 30+ seconds
     */
    private function cleanup_dead_servers() {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE servers
                SET status = 'offline'
                WHERE status = 'active'
                AND TIMESTAMPDIFF(SECOND, last_ping, NOW()) > ?
            ");
            $stmt->execute([$this->heartbeat_timeout]);
        } catch (PDOException $e) {
            log_action('ERROR', 'Cleanup servers error', ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Send success JSON response
     */
    private function success($data = [], $status_code = 200) {
        http_response_code($status_code);
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        exit;
    }
    
    /**
     * Send error JSON response
     */
    private function error($message = '', $status_code = 400) {
        http_response_code($status_code);
        echo json_encode([
            'success' => false,
            'error' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
    
    /**
     * Main request handler
     */
    public function handle_request() {
        $action = sanitize_input($_GET['action'] ?? 'unknown', 'string');
        
        switch ($action) {
            case 'login':
                return $this->login();
            case 'heartbeat':
                return $this->heartbeat();
            case 'get_servers':
                return $this->get_servers();
            case 'queue_command':
                return $this->queue_command();
            case 'fetch_commands':
                return $this->fetch_commands();
            case 'update_command_status':
                return $this->update_command_status();
            case 'get_admin_list':
                return $this->get_admin_list();
            default:
                return $this->error('Unknown action: ' . $action, 404);
        }
    }
}

// Initialize and handle request
try {
    $api = new GameAdminAPI();
    $api->handle_request();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    log_action('ERROR', 'API fatal error', ['error' => $e->getMessage()]);
}

// Ensure no extra output
ob_end_clean();
?>