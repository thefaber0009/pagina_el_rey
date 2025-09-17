<?php
/**
 * Bootstrap file for Buñuelos System
 * Centralizes security configuration and session management
 */

// Include environment configuration
require_once __DIR__ . '/environment.php';

// Set secure session cookie parameters based on environment
session_set_cookie_params([
    'lifetime' => 3600, // 1 hour
    'path' => '/',
    'domain' => '',
    'secure' => getConfig('session_secure', false),
    'httponly' => true,
    'samesite' => 'Strict'
]);

// Start session with secure parameters
session_start();

/**
 * Security headers and HTTPS enforcement
 */
if (getConfig('require_https', false)) {
    // Force HTTPS in production
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        $redirectURL = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header("Location: $redirectURL", true, 301);
        exit();
    }
    
    // Add HSTS header for HTTPS enforcement
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

/**
 * Common security functions
 */

/**
 * Check if user is authenticated
 */
function isUserAuthenticated() {
    return isset($_SESSION['admin_user']) && $_SESSION['admin_user'];
}

/**
 * Require authentication for admin pages
 */
function requireAuthentication() {
    if (!isUserAuthenticated()) {
        header('Location: /login');
        exit();
    }
}
?>