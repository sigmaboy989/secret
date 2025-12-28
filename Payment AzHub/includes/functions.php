<?php
/**
 * Helper Functions untuk Login Tracking dan Admin Features
 */

require_once __DIR__ . '/../config.php';

/**
 * Get real IP address (support proxy & cloudflare)
 */
function getIPAddress() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}

/**
 * Get location from IP address using ip-api.com (free, no key needed)
 */
function getLocationFromIP($ip) {
    // Skip for localhost/private IPs
    if ($ip === '127.0.0.1' || $ip === '::1' || $ip === 'Unknown') {
        return [
            'country' => 'Local',
            'city' => 'Localhost',
            'coords' => '0,0'
        ];
    }
    
    try {
        $url = "http://ip-api.com/json/{$ip}?fields=status,country,city,lat,lon";
        $context = stream_context_create([
            'http' => [
                'timeout' => 3,
                'ignore_errors' => true
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            throw new Exception('API request failed');
        }
        
        $data = json_decode($response, true);
        
        if ($data && $data['status'] === 'success') {
            return [
                'country' => $data['country'] ?? 'Unknown',
                'city' => $data['city'] ?? 'Unknown',
                'coords' => ($data['lat'] ?? 0) . ',' . ($data['lon'] ?? 0)
            ];
        }
    } catch (Exception $e) {
        // Fallback jika API gagal
    }
    
    return [
        'country' => 'Unknown',
        'city' => 'Unknown',
        'coords' => '0,0'
    ];
}

/**
 * Parse User-Agent untuk detect device, browser, OS
 */
function parseUserAgent($userAgent) {
    $result = [
        'device_type' => 'Desktop',
        'browser' => 'Unknown',
        'os' => 'Unknown'
    ];
    
    // Detect Device Type
    if (preg_match('/mobile|android|iphone|ipad|tablet/i', $userAgent)) {
        if (preg_match('/tablet|ipad/i', $userAgent)) {
            $result['device_type'] = 'Tablet';
        } else {
            $result['device_type'] = 'Mobile';
        }
    }
    
    // Detect Browser
    if (preg_match('/Edge\/([0-9.]+)/i', $userAgent, $matches)) {
        $result['browser'] = 'Edge ' . $matches[1];
    } elseif (preg_match('/Edg\/([0-9.]+)/i', $userAgent, $matches)) {
        $result['browser'] = 'Edge ' . $matches[1];
    } elseif (preg_match('/Chrome\/([0-9.]+)/i', $userAgent, $matches)) {
        $result['browser'] = 'Chrome ' . $matches[1];
    } elseif (preg_match('/Safari\/([0-9.]+)/i', $userAgent, $matches)) {
        if (!preg_match('/Chrome/i', $userAgent)) {
            $result['browser'] = 'Safari ' . $matches[1];
        }
    } elseif (preg_match('/Firefox\/([0-9.]+)/i', $userAgent, $matches)) {
        $result['browser'] = 'Firefox ' . $matches[1];
    } elseif (preg_match('/Opera\/([0-9.]+)/i', $userAgent, $matches)) {
        $result['browser'] = 'Opera ' . $matches[1];
    }
    
    // Detect OS
    if (preg_match('/Windows NT ([0-9.]+)/i', $userAgent, $matches)) {
        $version = $matches[1];
        $windows_versions = [
            '10.0' => 'Windows 10/11',
            '6.3' => 'Windows 8.1',
            '6.2' => 'Windows 8',
            '6.1' => 'Windows 7'
        ];
        $result['os'] = $windows_versions[$version] ?? 'Windows';
    } elseif (preg_match('/Mac OS X ([0-9_]+)/i', $userAgent, $matches)) {
        $result['os'] = 'macOS ' . str_replace('_', '.', $matches[1]);
    } elseif (preg_match('/Android ([0-9.]+)/i', $userAgent, $matches)) {
        $result['os'] = 'Android ' . $matches[1];
    } elseif (preg_match('/iPhone OS ([0-9_]+)/i', $userAgent, $matches)) {
        $result['os'] = 'iOS ' . str_replace('_', '.', $matches[1]);
    } elseif (preg_match('/Linux/i', $userAgent)) {
        $result['os'] = 'Linux';
    }
    
    return $result;
}

/**
 * Check if user is super admin
 */
function isSuperAdmin($discord_id) {
    return $discord_id === '1207074565109456959';
}

/**
 * Log user login to database
 */
function logUserLogin($discord_id, $discord_username, $discord_avatar = null) {
    global $pdo;
    
    try {
        // Get tracking data
        $ip = getIPAddress();
        $location = getLocationFromIP($ip);
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $deviceInfo = parseUserAgent($userAgent);
        
        // Insert login log
        $stmt = $pdo->prepare("
            INSERT INTO login_logs (
                discord_id,
                discord_username,
                discord_avatar,
                ip_address,
                location_country,
                location_city,
                location_coords,
                device_type,
                browser,
                os,
                user_agent,
                login_time
            ) VALUES (
                :discord_id,
                :discord_username,
                :discord_avatar,
                :ip_address,
                :location_country,
                :location_city,
                :location_coords,
                :device_type,
                :browser,
                :os,
                :user_agent,
                NOW()
            )
        ");
        
        $stmt->execute([
            ':discord_id' => $discord_id,
            ':discord_username' => $discord_username,
            ':discord_avatar' => $discord_avatar,
            ':ip_address' => $ip,
            ':location_country' => $location['country'],
            ':location_city' => $location['city'],
            ':location_coords' => $location['coords'],
            ':device_type' => $deviceInfo['device_type'],
            ':browser' => $deviceInfo['browser'],
            ':os' => $deviceInfo['os'],
            ':user_agent' => $userAgent
        ]);
        
        // Update user stats
        updateUserStats($discord_id, $discord_username, $discord_avatar);
        
        return true;
    } catch (PDOException $e) {
        error_log("Login tracking error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update user statistics
 */
function updateUserStats($discord_id, $discord_username, $discord_avatar = null) {
    global $pdo;
    
    try {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, total_logins FROM users WHERE discord_id = :discord_id");
        $stmt->execute([':discord_id' => $discord_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Update existing user
            $stmt = $pdo->prepare("
                UPDATE users 
                SET discord_username = :discord_username,
                    discord_avatar = :discord_avatar,
                    last_login = NOW(),
                    total_logins = total_logins + 1
                WHERE discord_id = :discord_id
            ");
            $stmt->execute([
                ':discord_id' => $discord_id,
                ':discord_username' => $discord_username,
                ':discord_avatar' => $discord_avatar
            ]);
        } else {
            // Insert new user
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    discord_id,
                    discord_username,
                    discord_avatar,
                    role,
                    is_active,
                    first_login,
                    last_login,
                    total_logins
                ) VALUES (
                    :discord_id,
                    :discord_username,
                    :discord_avatar,
                    'staff',
                    TRUE,
                    NOW(),
                    NOW(),
                    1
                )
            ");
            $stmt->execute([
                ':discord_id' => $discord_id,
                ':discord_username' => $discord_username,
                ':discord_avatar' => $discord_avatar
            ]);
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("User stats update error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user by Discord ID
 */
function getUserByDiscordId($discord_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE discord_id = :discord_id");
    $stmt->execute([':discord_id' => $discord_id]);
    return $stmt->fetch();
}

/**
 * Format timestamp untuk display
 */
function formatLoginTime($datetime) {
    return date('d/m/Y H:i:s', strtotime($datetime));
}
