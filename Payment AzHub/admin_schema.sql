-- Admin Panel Database Schema
-- Tables untuk login tracking dan user management

USE payment_proof;

-- Table untuk tracking semua login
CREATE TABLE IF NOT EXISTS login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    discord_id VARCHAR(50) NOT NULL,
    discord_username VARCHAR(100) NOT NULL,
    discord_avatar VARCHAR(255) DEFAULT NULL,
    ip_address VARCHAR(45) NOT NULL,
    location_country VARCHAR(100) DEFAULT NULL,
    location_city VARCHAR(100) DEFAULT NULL,
    location_coords VARCHAR(50) DEFAULT NULL,
    device_type VARCHAR(50) DEFAULT NULL,
    browser VARCHAR(100) DEFAULT NULL,
    os VARCHAR(100) DEFAULT NULL,
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_discord_id (discord_id),
    INDEX idx_login_time (login_time),
    INDEX idx_ip_address (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table untuk manage users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    discord_id VARCHAR(50) NOT NULL UNIQUE,
    discord_username VARCHAR(100) NOT NULL,
    discord_avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('super_admin', 'admin', 'staff') DEFAULT 'staff',
    is_active BOOLEAN DEFAULT TRUE,
    first_login TIMESTAMP NULL,
    last_login TIMESTAMP NULL,
    total_logins INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_discord_id (discord_id),
    INDEX idx_role (role),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert super admin user
INSERT INTO users (discord_id, discord_username, role, is_active, first_login, last_login) 
VALUES ('1207074565109456959', 'Super Admin', 'super_admin', TRUE, NOW(), NOW())
ON DUPLICATE KEY UPDATE role = 'super_admin', is_active = TRUE;
