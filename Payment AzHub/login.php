<?php
/**
 * Discord OAuth Login Handler
 * Implements complete Discord OAuth 2.0 flow
 */

require_once 'config.php';
require_once 'auth.php';
require_once 'includes/functions.php';
require_once 'discord_config.php';

// If already authenticated, redirect to dashboard
if (isAuthenticated()) {
    header('Location: admin.php');
    exit;
}

// ==================== STEP 1: Generate OAuth URL ====================
if (!isset($_GET['code'])) {
    // Generate state token for CSRF protection
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    
    // Build authorization URL
    $authorize_params = [
        'client_id' => DISCORD_CLIENT_ID,
        'redirect_uri' => DISCORD_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => DISCORD_OAUTH_SCOPES,
        'state' => $state
    ];
    
    $authorize_url = DISCORD_OAUTH_AUTHORIZE_URL . '?' . http_build_query($authorize_params);
}

// ==================== STEP 2: Handle OAuth Callback ====================
if (isset($_GET['code'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Verify state token (CSRF protection)
    if (!isset($_GET['state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
        die('Invalid state parameter. Possible CSRF attack.');
    }
    
    // Clear state token
    unset($_SESSION['oauth_state']);
    
    $code = $_GET['code'];
    
    // Exchange code for access token
    $token_params = [
        'client_id' => DISCORD_CLIENT_ID,
        'client_secret' => DISCORD_CLIENT_SECRET,
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => DISCORD_REDIRECT_URI
    ];
    
    $ch = curl_init(DISCORD_OAUTH_TOKEN_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    
    $token_response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        die('Failed to exchange code for token. HTTP ' . $http_code . ': ' . $token_response);
    }
    
    $token_data = json_decode($token_response, true);
    $access_token = $token_data['access_token'];
    
    // Fetch user info from Discord API
    $ch = curl_init(DISCORD_USER_INFO_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token
    ]);
    
    $user_response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        die('Failed to fetch user info. HTTP ' . $http_code . ': ' . $user_response);
    }
    
    $user_data = json_decode($user_response, true);
    
    // Extract user information
    $discord_id = $user_data['id'];
    $discord_username = $user_data['username'];
    $discord_avatar = $user_data['avatar'];
    
    // Check if user is whitelisted
    if (!isWhitelisted($discord_id)) {
        http_response_code(403);
        die('
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Access Denied</title>
            <link rel="stylesheet" href="style.css">
        </head>
        <body>
            <div class="container" style="text-align: center; padding-top: 10rem;">
                <h1 style="font-size: 4rem; margin-bottom: 1rem;">🚫</h1>
                <h2>Access Denied</h2>
                <p style="color: var(--text-secondary); margin-bottom: 2rem;">
                    Your Discord account is not whitelisted for this system.<br>
                    Please contact the administrator.
                </p>
                <p style="color: var(--text-muted); font-family: monospace;">
                    Discord ID: ' . htmlspecialchars($discord_id) . '
                </p>
                <a href="login.php" class="btn-secondary" style="margin-top: 2rem; display: inline-block;">← Back to Login</a>
            </div>
        </body>
        </html>
        ');
    }
    
    // Get role for this Discord ID
    $role = getRoleForDiscordId($discord_id);
    
    // Get or create user in database
    $user = getUserByDiscordId($discord_id);
    
    if (!$user) {
        // User doesn't exist, will be created by logUserLogin
        logUserLogin($discord_id, $discord_username, $discord_avatar);
        $user = getUserByDiscordId($discord_id);
        
        // Set initial role
        $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE discord_id = :discord_id");
        $stmt->execute([
            ':role' => $role,
            ':discord_id' => $discord_id
        ]);
    } else {
        // User exists, log this login
        logUserLogin($discord_id, $discord_username, $discord_avatar);
        
        // Update role if it changed in config
        $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE discord_id = :discord_id");
        $stmt->execute([
            ':role' => $role,
            ':discord_id' => $discord_id
        ]);
    }
    
    // Create authenticated session
    createAuthSession($discord_id, $discord_username, $discord_avatar, $role);
    
    // Redirect to dashboard
    header('Location: admin.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Payment Proof System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container" style="text-align: center; padding-top: 8rem;">
        <header style="border: none;">
            <h1 style="font-size: 3.5rem; margin-bottom: 1rem;">💰 Payment Proof System</h1>
            <p style="font-size: 1.2rem; color: var(--text-secondary);">Internal Staff Portal</p>
        </header>

        <div class="glass-card" style="max-width: 500px; margin: 3rem auto; padding: 3rem; text-align: center;">
            <div style="font-size: 4rem; margin-bottom: 1.5rem;">🎮</div>
            <h2 style="margin-bottom: 1rem;">Login with Discord</h2>
            <p style="color: var(--text-secondary); margin-bottom: 2rem;">
                Authenticate with your Discord account to access the system.
            </p>
            
            <a href="<?php echo htmlspecialchars($authorize_url); ?>" class="btn-primary" style="display: inline-block; font-size: 1.1rem; padding: 1.2rem 3rem;">
                <span style="margin-right: 0.5rem;">🔐</span> Sign in with Discord
            </a>
            
            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--glass-border);">
                <p style="font-size: 0.9rem; color: var(--text-muted);">
                    Only whitelisted staff members can access this system.
                </p>
            </div>
        </div>

        <footer style="margin-top: 3rem; border: none;">
            <p style="color: var(--text-muted);">
                Secure authentication powered by Discord OAuth 2.0
            </p>
        </footer>
    </div>
</body>
</html>
