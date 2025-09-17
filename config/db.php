<?php
/**
 * Database configuration for Buñuelos Ordering System
 * Supports both JSON file storage and MySQL database
 */

// Storage method configuration - can be 'json' or 'mysql'
$storage_method = $_ENV['STORAGE_METHOD'] ?? 'json';

// MySQL configuration (for WAMP server or other MySQL environments)
$mysql_config = [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'database' => $_ENV['DB_NAME'] ?? 'bunuelos_db',
    'username' => $_ENV['DB_USER'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4'
];

/**
 * Get database connection for MySQL
 * @return PDO|null Returns PDO connection or null if connection fails
 */
function getMySQLConnection() {
    global $mysql_config;
    
    try {
        $dsn = "mysql:host={$mysql_config['host']};port={$mysql_config['port']};dbname={$mysql_config['database']};charset={$mysql_config['charset']}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];
        
        return new PDO($dsn, $mysql_config['username'], $mysql_config['password'], $options);
    } catch (PDOException $e) {
        error_log("MySQL connection failed: " . $e->getMessage());
        return null;
    }
}

/**
 * Test database connection
 * @return array Status of connection test
 */
function testDatabaseConnection() {
    global $storage_method;
    
    if ($storage_method === 'mysql') {
        $connection = getMySQLConnection();
        if ($connection) {
            return ['success' => true, 'message' => 'MySQL connection successful'];
        } else {
            return ['success' => false, 'message' => 'MySQL connection failed'];
        }
    } else {
        // Test JSON file storage
        $data_dir = __DIR__ . '/../api/data';
        if (!is_dir($data_dir)) {
            if (!mkdir($data_dir, 0755, true)) {
                return ['success' => false, 'message' => 'Cannot create data directory'];
            }
        }
        
        if (!is_writable($data_dir)) {
            return ['success' => false, 'message' => 'Data directory is not writable'];
        }
        
        return ['success' => true, 'message' => 'JSON storage ready'];
    }
}

/**
 * Get current storage method
 * @return string Current storage method ('json' or 'mysql')
 */
function getStorageMethod() {
    global $storage_method;
    return $storage_method;
}
?>