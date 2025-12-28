<?php
/**
 * Discord OAuth Configuration
 * 
 * Setup Instructions:
 * 1. Go to https://discord.com/developers/applications
 * 2. Create a new application
 * 3. Go to OAuth2 settings
 * 4. Add redirect URI: http://localhost/payment-proof/login.php (adjust to your domain)
 * 5. Copy Client ID and Client Secret below
 * 6. In Bot section, you don't need to create a bot for OAuth
 */

// Discord OAuth Credentials
define('DISCORD_CLIENT_ID', '1454824440885022745');
define('DISCORD_CLIENT_SECRET', 'YOUR_DISCORD_CLIENT_SECRET_HERE');
define('DISCORD_REDIRECT_URI', 'http://localhost/payment-proof/login.php'); // Adjust to your domain

// Discord API Endpoints
define('DISCORD_API_ENDPOINT', 'https://discord.com/api/v10');
define('DISCORD_OAUTH_AUTHORIZE_URL', 'https://discord.com/oauth2/authorize');
define('DISCORD_OAUTH_TOKEN_URL', DISCORD_API_ENDPOINT . '/oauth2/token');
define('DISCORD_USER_INFO_URL', DISCORD_API_ENDPOINT . '/users/@me');

// OAuth Scopes
define('DISCORD_OAUTH_SCOPES', 'identify'); // We only need basic user info

// Whitelist - Discord IDs yang boleh login
// Tambahkan Discord ID staff yang diizinkan di sini
$DISCORD_WHITELIST = [
    '1207074565109456959', // Your super admin ID
    // Add more Discord IDs here, example:
    // '123456789012345678',
    // '234567890123456789',
];

// Role assignment based on Discord ID
// Super admin will be auto-assigned, others default to 'staff'
$DISCORD_ROLE_MAPPING = [
    '1207074565109456959' => 'super_admin', // Your ID
    // Add more mappings:
    // '123456789012345678' => 'admin',
    // '234567890123456789' => 'staff',
];

/**
 * Check if Discord ID is whitelisted
 */
function isWhitelisted($discord_id) {
    global $DISCORD_WHITELIST;
    return in_array($discord_id, $DISCORD_WHITELIST);
}

/**
 * Get role for Discord ID
 */
function getRoleForDiscordId($discord_id) {
    global $DISCORD_ROLE_MAPPING;
    
    // Check if specific role is mapped
    if (isset($DISCORD_ROLE_MAPPING[$discord_id])) {
        return $DISCORD_ROLE_MAPPING[$discord_id];
    }
    
    // Default to staff for whitelisted users
    return 'staff';
}
