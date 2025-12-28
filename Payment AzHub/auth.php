<?php
/**
 * Authentication Handler
 * Discord OAuth Integration with Persistent Session Management
 * Session Lifetime: 7 days (configured in config.php)
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID periodically for security (every 30 minutes)
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return isset($_SESSION['discord_id']) && 
           isset($_SESSION['discord_username']) &&
           isset($_SESSION['auth_time']);
}

/**
 * Check if session is expired (7 days)
 */
function isSessionExpired() {
    if (!isset($_SESSION['auth_time'])) {
        return true;
    }
    
    // 7 days in seconds (same as config.php)
    $session_lifetime = 604800;
    return (time() - $_SESSION['auth_time']) > $session_lifetime;
}

/**
 * Validate and refresh session
 */
function validateSession() {
    if (!isAuthenticated()) {
        return false;
    }
    
    if (isSessionExpired()) {
        destroySession();
        return false;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    return true;
}

/**
 * Create authenticated session
 * Called after successful Discord OAuth
 */
function createAuthSession($discord_id, $discord_username, $discord_avatar = null, $role = 'staff') {
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Set session data
    $_SESSION['discord_id'] = $discord_id;
    $_SESSION['discord_username'] = $discord_username;
    $_SESSION['discord_avatar'] = $discord_avatar;
    $_SESSION['role'] = $role;
    $_SESSION['auth_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['last_regeneration'] = time();
    
    // Generate CSRF token
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return true;
}

/**
 * Destroy session and logout
 */
function destroySession() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Require authentication or redirect to login
 * This is the main function called by protected pages
 */
function requireAuth($redirect_to_login = true) {
    if (!validateSession()) {
        if ($redirect_to_login) {
            // TODO: Replace with your Discord OAuth login URL
            // For now, show error message
            http_response_code(401);
            die('
            <!DOCTYPE html>
            <html lang="id">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Authentication Required</title>
                <link rel="stylesheet" href="style.css">
            </head>
            <body>
                <div class="container" style="text-align: center; padding-top: 10rem;">
                    <h1 style="font-size: 4rem; margin-bottom: 1rem;">🔒</h1>
                    <h2>Authentication Required</h2>
                    <p style="color: var(--text-secondary); margin-bottom: 2rem;">
                        Please login with Discord to access this page.
                    </p>
                    <a href="login.php" class="btn-primary">🎮 Login with Discord</a>
                    <p style="margin-top: 2rem; color: var(--text-muted); font-size: 0.9rem;">
                        Session may have expired. Please login again.
                    </p>
                </div>
            </body>
            </html>
            ');
        }
        return false;
    }
    
    return true;
}

/**
 * Get current user's Discord ID
 */
function getCurrentUserId() {
    return $_SESSION['discord_id'] ?? null;
}

/**
 * Get current user's role
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? 'staff';
}

/**
 * Check if current user has permission
 */
function hasPermission($required_role) {
    $role = getCurrentUserRole();
    
    $role_hierarchy = [
        'staff' => 1,
        'admin' => 2,
        'super_admin' => 3
    ];
    
    $user_level = $role_hierarchy[$role] ?? 0;
    $required_level = $role_hierarchy[$required_role] ?? 0;
    
    return $user_level >= $required_level;
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token
 */
function getCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Auto-validate session on every page load
// If invalid, the requireAuth() function will handle redirect
if (isAuthenticated() && isSessionExpired()) {
    destroySession();
}
