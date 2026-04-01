<?php
/**
 * Game Admin System - Configuration File
 * 
 * IMPORTANT: Update these credentials to match your MySQL setup
 * 
 * LOCAL XAMPP: Leave as-is (root, no password)
 * SHARED HOSTING: Update with credentials provided by your host
 */

// ===== DATABASE CONFIGURATION =====
// !!! EDIT THESE VALUES FOR YOUR SETUP !!!

define('DB_HOST', 'localhost');              // XAMPP: localhost | Hosting: usually localhost
define('DB_USER', 'root');                   // XAMPP: root | Hosting: cpanel_user_admin
define('DB_PASS', '');                       // XAMPP: (empty) | Hosting: your-password
define('DB_NAME', '');      // Your database name
define('DB_PORT', 3306);                     // Standard MySQL port

// ===== API SETTINGS =====
define('API_BASE_URL', 'https://localhost/game-admin-system/php_api');
define('API_TIMEOUT', 5);                    // seconds for HTTP operations
define('HEARTBEAT_TIMEOUT', 30);             // seconds before marking server offline
define('COMMAND_LOG_LIMIT', 100);            // max log entries to keep

// ===== SECURITY SETTINGS =====
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_TIMEOUT', 300);        // 5 minutes
define('ALLOWED_ORIGINS', ['localhost', '127.0.0.1', '*']);

// ===== ROBLOX SETTINGS =====
define('ROBLOX_API_TIMEOUT', 10);
define('ROBLOX_HEARTBEAT_INTERVAL', 10);     // seconds
define('ROBLOX_COMMAND_POLL_INTERVAL', 3);   // seconds

// ===== FILE PATHS =====
define('LOG_DIR', __DIR__ . '/logs');
define('TEMP_DIR', __DIR__ . '/temp');

// Ensure directories exist
if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
}

if (!is_dir(TEMP_DIR)) {
    @mkdir(TEMP_DIR, 0755, true);
}

/**
 * Get PDO database connection
 * Uses PDO with prepared statements for security
 */
function get_db_connection() {
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        throw new Exception('Database connection failed: ' . $e->getMessage());
    }
}

/**
 * Log action to file
 */
function log_action($level, $message, $context = []) {
    $log_file = LOG_DIR . '/' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $context_str = !empty($context) ? json_encode($context) : '';
    $log_entry = sprintf(
        "[%s] [%s] %s %s\n",
        $timestamp,
        $level,
        $message,
        $context_str
    );
    
    @error_log($log_entry, 3, $log_file);
}

/**
 * Sanitize input data
 */
function sanitize_input($data, $type = 'string') {
    if ($type === 'string') {
        return trim(filter_var($data, FILTER_SANITIZE_FULL_SPECIAL_CHARS));
    } elseif ($type === 'email') {
        return filter_var($data, FILTER_SANITIZE_EMAIL);
    } elseif ($type === 'int') {
        return intval($data);
    } elseif ($type === 'alphanumeric') {
        return preg_replace('/[^a-zA-Z0-9\-_]/', '', $data);
    }
    return $data;
}

/**
 * Check if origin is allowed (CORS)
 */
function is_allowed_origin() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    return in_array($origin, ALLOWED_ORIGINS) || 
           in_array('*', ALLOWED_ORIGINS) || 
           strpos($origin, 'localhost') !== false;
}

?>
