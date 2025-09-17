<?php
/**
 * Migration script to import existing JSON orders into MySQL database
 * Run this script to migrate data from JSON files to MySQL for WAMP server
 */

require_once __DIR__ . '/../config/db.php';

/**
 * Migrate orders from JSON to MySQL
 */
function migrateOrdersFromJSON() {
    // Force MySQL mode for migration
    $_ENV['STORAGE_METHOD'] = 'mysql';
    $json_file = __DIR__ . '/../api/data/orders.json';
    
    // Check if JSON file exists
    if (!file_exists($json_file)) {
        echo "No JSON orders file found at: $json_file\n";
        echo "Nothing to migrate.\n";
        return true;
    }
    
    // Load JSON data
    $json_data = file_get_contents($json_file);
    $orders = json_decode($json_data, true);
    
    if (!$orders || !is_array($orders)) {
        echo "Invalid or empty JSON data.\n";
        return false;
    }
    
    // Get MySQL connection
    $pdo = getMySQLConnection();
    if (!$pdo) {
        echo "Failed to connect to MySQL database.\n";
        echo "Please check your database configuration in config/db.php\n";
        return false;
    }
    
    echo "Found " . count($orders) . " orders to migrate.\n";
    
    // Prepare statements
    $orderStmt = $pdo->prepare("
        INSERT INTO orders (id, order_code, customer_name, turn_number, order_type, status, queue_type, total, order_date, delivery_data)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            order_code = VALUES(order_code),
            customer_name = VALUES(customer_name),
            turn_number = VALUES(turn_number),
            order_type = VALUES(order_type),
            status = VALUES(status),
            queue_type = VALUES(queue_type),
            total = VALUES(total),
            order_date = VALUES(order_date),
            delivery_data = VALUES(delivery_data)
    ");
    
    $orderItemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, menu_item_id, quantity, price)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            quantity = VALUES(quantity),
            price = VALUES(price)
    ");
    
    $migrated_count = 0;
    $errors = [];
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        foreach ($orders as $order) {
            // Validate required fields
            if (!isset($order['id']) || !isset($order['items'])) {
                $errors[] = "Order missing required fields: " . json_encode($order);
                continue;
            }
            
            // Prepare delivery data as JSON string
            $delivery_data = null;
            if (isset($order['deliveryData']) && $order['deliveryData']) {
                $delivery_data = json_encode($order['deliveryData']);
            }
            
            // Insert order
            $orderStmt->execute([
                $order['id'],
                $order['orderCode'] ?? '',
                $order['customerName'] ?? '',
                $order['turnNumber'] ?? '',
                $order['orderType'] ?? 'physical',
                $order['status'] ?? 'pending',
                $order['queueType'] ?? 'tradicionales',
                $order['total'] ?? 0,
                $order['orderDate'] ?? date('Y-m-d H:i:s'),
                $delivery_data
            ]);
            
            // Delete existing order items first (to handle re-runs)
            $deleteStmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
            $deleteStmt->execute([$order['id']]);
            
            // Insert order items
            if (isset($order['items']) && is_array($order['items'])) {
                foreach ($order['items'] as $item) {
                    if (isset($item['id']) && isset($item['quantity']) && isset($item['price'])) {
                        $orderItemStmt->execute([
                            $order['id'],
                            $item['id'],
                            $item['quantity'],
                            $item['price']
                        ]);
                    }
                }
            }
            
            $migrated_count++;
        }
        
        // Commit transaction
        $pdo->commit();
        
        echo "\nMigration completed successfully!\n";
        echo "Migrated: $migrated_count orders\n";
        
        if (!empty($errors)) {
            echo "\nErrors encountered:\n";
            foreach ($errors as $error) {
                echo "- $error\n";
            }
        }
        
        // Create backup of JSON file
        $backup_file = $json_file . '.backup.' . date('Y-m-d_H-i-s');
        if (copy($json_file, $backup_file)) {
            echo "\nJSON file backed up to: $backup_file\n";
        }
        
        return true;
        
    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "Migration failed: " . $e->getMessage() . "\n";
        return false;
    }
}

/**
 * Test MySQL connection and display configuration
 */
function testMySQLSetup() {
    echo "Testing MySQL setup...\n";
    echo "Storage method: " . getStorageMethod() . "\n";
    
    $connection_test = testDatabaseConnection();
    echo "Connection test: " . ($connection_test['success'] ? 'SUCCESS' : 'FAILED') . "\n";
    echo "Message: " . $connection_test['message'] . "\n";
    
    if (!$connection_test['success']) {
        echo "\nTroubleshooting:\n";
        echo "1. Make sure MySQL/MariaDB is running in WAMP\n";
        echo "2. Create the database 'bunuelos_db' in phpMyAdmin\n";
        echo "3. Import the schema.sql file in phpMyAdmin\n";
        echo "4. Check database credentials in config/db.php\n";
        return false;
    }
    
    return true;
}

// Main execution
echo "=== Buñuelos Order Migration Tool ===\n\n";

// Test MySQL setup first
if (!testMySQLSetup()) {
    echo "\nPlease fix MySQL setup before running migration.\n";
    exit(1);
}

echo "\nReady to migrate. Do you want to continue? (y/n): ";
$handle = fopen("php://stdin", "r");
$line = fgets($handle);
fclose($handle);

if (trim(strtolower($line)) === 'y') {
    echo "\nStarting migration...\n";
    if (migrateOrdersFromJSON()) {
        echo "\nMigration completed!\n";
        echo "You can now set STORAGE_METHOD=mysql in your environment or config.\n";
    } else {
        echo "\nMigration failed. Please check the errors above.\n";
        exit(1);
    }
} else {
    echo "Migration cancelled.\n";
}
?>