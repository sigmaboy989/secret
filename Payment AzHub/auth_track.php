<?php
/**
 * Auth Tracking Wrapper
 * File ini dipanggil SETELAH Discord OAuth berhasil
 * Untuk tracking login tanpa mengubah auth.php yang sudah ada
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load helper functions
require_once __DIR__ . '/includes/functions.php';

// Check if this is a fresh login (not just page refresh)
// We track based on session variable
if (isset($_SESSION['discord_id']) && !isset($_SESSION['login_tracked'])) {
    
    $discord_id = $_SESSION['discord_id'];
    $discord_username = $_SESSION['discord_username'] ?? 'Unknown';
    $discord_avatar = $_SESSION['discord_avatar'] ?? null;
    
    // Log the login
    logUserLogin($discord_id, $discord_username, $discord_avatar);
    
    // Mark as tracked untuk session ini
    $_SESSION['login_tracked'] = true;
}

// ==================== SESSION AUTO-REFRESH ====================
// Refresh session on activity to keep users logged in
if (isset($_SESSION['discord_id'])) {
    // Check if we need to regenerate session ID (every 30 minutes for security)
    if (isset($_SESSION['LAST_ACTIVITY'])) {
        if (time() - $_SESSION['LAST_ACTIVITY'] > 1800) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
        }
    }
    
    // Update last activity timestamp
    $_SESSION['LAST_ACTIVITY'] = time();
}
