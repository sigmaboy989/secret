-- Database Migration for User Profile Enhancements
-- Run this if you want to add custom profile fields
-- This is OPTIONAL - only for enhanced profile features

USE payment_proof;

-- Check if columns don't exist before adding
-- Add bio field for user profiles
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS theme_preference VARCHAR(20) DEFAULT 'dark',
ADD COLUMN IF NOT EXISTS notification_enabled BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Add index on last_login for performance
ALTER TABLE users 
ADD INDEX IF NOT EXISTS idx_last_login (last_login);

-- Add index on role for faster RBAC queries
ALTER TABLE users 
ADD INDEX IF NOT EXISTS idx_role (role);

-- Add index on discord_id for faster lookups
ALTER TABLE users 
ADD INDEX IF NOT EXISTS idx_discord_id (discord_id);

-- Update existing session configuration in PHP
-- Note: This is handled in config.php and auth.php
-- Session lifetime is already set to 7 days (604800 seconds)

-- Optional: Create a sessions table for better session management
CREATE TABLE IF NOT EXISTS sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    discord_id VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    INDEX idx_discord_id (discord_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Note: This migration is OPTIONAL
-- The system works without these additional fields
-- Run only if you want enhanced profile features
-- ================================================
