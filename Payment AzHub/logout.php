<?php
/**
 * Logout Handler
 * Destroys session and redirects to login
 */

require_once 'auth.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destroy the session
destroySession();

// Redirect to login page
header('Location: login.php');
exit;
