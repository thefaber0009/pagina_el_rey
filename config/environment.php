<?php
/**
 * Environment configuration for Buñuelos System
 * Controls feature flags and security settings
 */

// Environment detection
$environment = $_ENV['APP_ENV'] ?? 'development';

// Feature flags
$config = [
    'environment' => $environment,
    'debug' => $environment === 'development',
    
    // Security settings
    'allow_static_auth_fallback' => $environment === 'development', // NEVER enable in production
    'require_https' => $environment === 'production',
    'session_secure' => $environment === 'production',
    
    // Database settings
    'storage_method' => $_ENV['STORAGE_METHOD'] ?? 'json',
    
    // Thermal printer settings
    'thermal_printer_width' => 80, // mm
    'thermal_printer_model' => 'JALPOS80U_JALTECH'
];

// Apply security settings
if ($config['require_https'] && !isset($_SERVER['HTTPS'])) {
    // Force HTTPS in production
    $redirectURL = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header("Location: $redirectURL");
    exit();
}

/**
 * Get configuration value
 */
function getConfig($key, $default = null) {
    global $config;
    return $config[$key] ?? $default;
}

/**
 * Check if feature is enabled
 */
function isFeatureEnabled($feature) {
    return getConfig($feature, false);
}
?>