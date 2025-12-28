<?php
/**
 * Database Configuration
 * Update kredensial sesuai dengan environment Anda
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'payment_proof');
define('DB_USER', 'root');
define('DB_PASS', '');

// ==================== SESSION CONFIGURATION ====================
// Configure persistent sessions (7 days login lifetime)
ini_set('session.gc_maxlifetime', 604800);  // 7 days in seconds
ini_set('session.cookie_lifetime', 604800); // 7 days

// Set secure session cookie parameters
session_set_cookie_params([
    'lifetime' => 604800,        // 7 days
    'path' => '/',
    'domain' => '',              // Current domain
    'secure' => false,           // Set to true in production with HTTPS
    'httponly' => true,          // Prevent JavaScript access
    'samesite' => 'Lax'          // CSRF protection
]);

// PDO Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Timezone
date_default_timezone_set('Asia/Jakarta');
