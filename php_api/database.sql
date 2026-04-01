-- Game Admin System - MySQL Database Schema
-- Version 1.0
-- 
-- INSTRUCTIONS:
-- 1. Open phpMyAdmin
-- 2. Click on "SQL" tab
-- 3. Copy and paste ALL text from this file
-- 4. Click "Go" or "Execute"
-- 5. Database and tables will be created automatically
-- 
-- This will create: admins, servers, commands, logs tables

-- Create database
CREATE DATABASE IF NOT EXISTS backdoor 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE backdoor;

-- ===== ADMINS TABLE =====
-- Stores admin user accounts with password hashes
CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    is_active TINYINT DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== SERVERS TABLE =====
-- Tracks active game servers with heartbeat timestamps
CREATE TABLE IF NOT EXISTS servers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_id VARCHAR(255) UNIQUE NOT NULL,
    server_name VARCHAR(100),
    player_count INT DEFAULT 0,
    status ENUM('active', 'inactive', 'offline') DEFAULT 'active',
    last_ping TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_job_id (job_id),
    INDEX idx_status (status),
    INDEX idx_last_ping (last_ping)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== COMMANDS TABLE =====
-- Queue for commands to be executed on game servers
CREATE TABLE IF NOT EXISTS commands (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_id VARCHAR(255) NOT NULL,
    command_name VARCHAR(100) NOT NULL,
    arguments TEXT,
    status ENUM('pending', 'executed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    executed_at TIMESTAMP NULL,
    error_message TEXT,
    FOREIGN KEY (job_id) REFERENCES servers(job_id) ON DELETE CASCADE,
    INDEX idx_job_id (job_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== LOGS TABLE =====
-- Audit trail of all admin actions and commands
CREATE TABLE IF NOT EXISTS logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_username VARCHAR(50),
    action VARCHAR(100) NOT NULL,
    target_job_id VARCHAR(255),
    command_name VARCHAR(100),
    arguments TEXT,
    status VARCHAR(20),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_username) REFERENCES admins(username) ON DELETE SET NULL,
    INDEX idx_admin (admin_username),
    INDEX idx_timestamp (timestamp),
    INDEX idx_target (target_job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== INSERT DEFAULT ADMIN ACCOUNT =====
-- Username: admin
-- Password: admin123
-- Hash created with: password_hash('admin123', PASSWORD_BCRYPT)

INSERT IGNORE INTO admins (username, password_hash, email, is_active) 
VALUES ('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMyu55v2yG3vfKWJKHIa01fIYsJEFmr1NcW', 'admin@gameadmin.local', 1);

-- ===== STORED PROCEDURES =====

-- Procedure to clean up offline servers (run periodically in PHP)
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS cleanup_offline_servers()
BEGIN
    UPDATE servers 
    SET status = 'offline' 
    WHERE status = 'active' 
    AND TIMESTAMPDIFF(SECOND, last_ping, NOW()) > 30;
END$$

DELIMITER ;

-- Procedure to get admin list for Roblox
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS get_admin_list()
BEGIN
    SELECT username FROM admins WHERE is_active = 1 ORDER BY username ASC;
END$$

DELIMITER ;

-- ===== VERIFICATION QUERIES =====
-- Run these to verify the database is set up correctly:

-- Check tables created:
-- SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'game_admin_system';

-- Check admin account:
-- SELECT id, username, email, is_active FROM admins;
-- Should show: 1 | admin | admin@gameadmin.local | 1

-- Check no servers yet:
-- SELECT COUNT(*) FROM servers;
-- Should show: 0
