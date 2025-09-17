<?php
// Bootstrap security configuration
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Include database configuration
require_once __DIR__ . '/../config/db.php';

// JSON file path for file-based storage
$ordersFile = __DIR__ . '/data/orders.json';

// Ensure data directory exists for JSON storage
if (!file_exists(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0755, true);
}

// Initialize orders file if it doesn't exist
if (!file_exists($ordersFile)) {
    file_put_contents($ordersFile, json_encode([]));
}

// ===== JSON STORAGE FUNCTIONS =====

function loadOrdersFromJSON() {
    global $ordersFile;
    $data = file_get_contents($ordersFile);
    return json_decode($data, true) ?? [];
}

function saveOrdersToJSON($orders) {
    global $ordersFile;
    file_put_contents($ordersFile, json_encode($orders, JSON_PRETTY_PRINT));
}

// ===== MYSQL STORAGE FUNCTIONS =====

function loadOrdersFromMySQL() {
    $pdo = getMySQLConnection();
    if (!$pdo) {
        throw new Exception("Cannot connect to MySQL database");
    }
    
    $stmt = $pdo->query("
        SELECT o.*, 
               GROUP_CONCAT(
                   JSON_OBJECT(
                       'id', oi.menu_item_id,
                       'name', mi.name,
                       'price', oi.price,
                       'quantity', oi.quantity,
                       'category', mi.category
                   )
               ) as items_json
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id
        GROUP BY o.id
        ORDER BY o.order_date DESC
    ");
    
    $orders = [];
    while ($row = $stmt->fetch()) {
        $order = [
            'id' => $row['id'],
            'orderCode' => $row['order_code'],
            'customerName' => $row['customer_name'],
            'turnNumber' => $row['turn_number'],
            'orderType' => $row['order_type'],
            'status' => $row['status'],
            'queueType' => $row['queue_type'],
            'total' => (int)$row['total'],
            'orderDate' => $row['order_date'],
            'deliveryData' => $row['delivery_data'] ? json_decode($row['delivery_data'], true) : null,
            'items' => []
        ];
        
        if ($row['items_json']) {
            $items_str = '[' . $row['items_json'] . ']';
            $items = json_decode($items_str, true);
            if ($items) {
                $order['items'] = $items;
            }
        }
        
        $orders[] = $order;
    }
    
    return $orders;
}

function saveOrderToMySQL($order) {
    $pdo = getMySQLConnection();
    if (!$pdo) {
        throw new Exception("Cannot connect to MySQL database");
    }
    
    $pdo->beginTransaction();
    
    try {
        // Insert order
        $stmt = $pdo->prepare("
            INSERT INTO orders (id, order_code, customer_name, turn_number, order_type, status, queue_type, total, order_date, delivery_data)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $order['id'],
            $order['orderCode'],
            $order['customerName'],
            $order['turnNumber'],
            $order['orderType'],
            $order['status'],
            $order['queueType'],
            $order['total'],
            $order['orderDate'],
            $order['deliveryData'] ? json_encode($order['deliveryData']) : null
        ]);
        
        // Insert order items
        $itemStmt = $pdo->prepare("
            INSERT INTO order_items (order_id, menu_item_id, quantity, price)
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($order['items'] as $item) {
            $itemStmt->execute([
                $order['id'],
                $item['id'],
                $item['quantity'],
                $item['price']
            ]);
        }
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function updateOrderStatusInMySQL($orderId, $status) {
    $pdo = getMySQLConnection();
    if (!$pdo) {
        throw new Exception("Cannot connect to MySQL database");
    }
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $result = $stmt->execute([$status, $orderId]);
    
    return $stmt->rowCount() > 0;
}

// ===== COMMON FUNCTIONS =====

function generateOrderCode() {
    $maxAttempts = 10;
    $storage = getStorageMethod();
    
    for ($i = 0; $i < $maxAttempts; $i++) {
        $code = 'PED' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Check for duplicates if using MySQL
        if ($storage === 'mysql') {
            $pdo = getMySQLConnection();
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_code = ?");
                $stmt->execute([$code]);
                if ($stmt->fetchColumn() == 0) {
                    return $code;
                }
            } else {
                // MySQL not available, just return the code
                return $code;
            }
        } else {
            // For JSON storage, just return the code (collision very unlikely)
            return $code;
        }
    }
    
    // Fallback with timestamp if all attempts failed
    return 'PED' . substr(time(), -4);
}

function generateTurnNumber() {
    return 'T' . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
}

function getMenuItems() {
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        $pdo = getMySQLConnection();
        if ($pdo) {
            $stmt = $pdo->query("SELECT * FROM menu_items ORDER BY category, name");
            return $stmt->fetchAll();
        }
    }
    
    // Fallback to hardcoded menu (same as before)
    return [
        [
            'id' => 'bunuelo-clasico',
            'name' => 'Buñuelo Clásico',
            'description' => 'Buñuelo tradicional con miel, receta original de la abuela',
            'price' => 1500,
            'category' => 'traditional'
        ],
        [
            'id' => 'bunuelo-azucar',
            'name' => 'Buñuelo con Azúcar',
            'description' => 'Buñuelo espolvoreado con azúcar refinada',
            'price' => 2000,
            'category' => 'traditional'
        ],
        [
            'id' => 'bunuelo-queso',
            'name' => 'Buñuelo de Queso Mozarella',
            'description' => 'Buñuelo relleno de queso mozarella derretido',
            'price' => 2500,
            'category' => 'traditional'
        ],
        [
            'id' => 'bunuelo-hawaiano',
            'name' => 'Buñuelo Hawaiano',
            'description' => 'Buñuelo relleno de piña y queso, una combinación tropical',
            'price' => 3000,
            'category' => 'special'
        ],
        [
            'id' => 'bunuelo-ranchero',
            'name' => 'Buñuelo Ranchero',
            'description' => 'Buñuelo relleno de salchicha y queso, sabor tradicional',
            'price' => 3000,
            'category' => 'special'
        ],
        [
            'id' => 'bunuelo-mermelada',
            'name' => 'Buñuelo de Mermelada',
            'description' => 'Buñuelo relleno de mermelada de frutas',
            'price' => 2000,
            'category' => 'special'
        ],
        [
            'id' => 'bunuelo-bocadillo',
            'name' => 'Buñuelo de Bocadillo',
            'description' => 'Buñuelo relleno de bocadillo de guayaba',
            'price' => 2000,
            'category' => 'special'
        ],
        [
            'id' => 'bunuelo-arequipe',
            'name' => 'Buñuelo de Arequipe',
            'description' => 'Buñuelo relleno de arequipe casero',
            'price' => 2000,
            'category' => 'special'
        ]
    ];
}

function validateAndCalculateOrder($items) {
    $menuItems = getMenuItems();
    $menuLookup = [];
    
    // Create lookup array for fast item validation
    foreach ($menuItems as $menuItem) {
        $menuLookup[$menuItem['id']] = $menuItem;
    }
    
    $validatedItems = [];
    $total = 0;
    
    foreach ($items as $item) {
        // Validate item exists in menu
        if (!isset($menuLookup[$item['id']])) {
            throw new Exception("Invalid menu item: " . $item['id']);
        }
        
        $menuItem = $menuLookup[$item['id']];
        
        // Validate quantity
        if (!isset($item['quantity']) || $item['quantity'] < 1) {
            throw new Exception("Invalid quantity for item: " . $item['id']);
        }
        
        // Use server-side price (NEVER trust client prices)
        $validatedItem = [
            'id' => $menuItem['id'],
            'name' => $menuItem['name'],
            'price' => $menuItem['price'], // Always use server price
            'quantity' => (int)$item['quantity'],
            'category' => $menuItem['category']
        ];
        
        $validatedItems[] = $validatedItem;
        $total += $menuItem['price'] * $item['quantity'];
    }
    
    return ['items' => $validatedItems, 'total' => $total];
}

// ===== STORAGE LAYER ABSTRACTION =====

function loadOrders() {
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        try {
            $orders = loadOrdersFromMySQL();
            return ['orders' => $orders, 'storage_used' => 'mysql'];
        } catch (Exception $e) {
            error_log("MySQL error: " . $e->getMessage());
            // Fallback to JSON
            $orders = loadOrdersFromJSON();
            return ['orders' => $orders, 'storage_used' => 'json'];
        }
    } else {
        $orders = loadOrdersFromJSON();
        return ['orders' => $orders, 'storage_used' => 'json'];
    }
}

function saveOrder($order) {
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        try {
            saveOrderToMySQL($order);
            return ['success' => true, 'storage_used' => 'mysql'];
        } catch (Exception $e) {
            error_log("MySQL error: " . $e->getMessage());
            // Fallback to JSON
            $orders = loadOrdersFromJSON();
            $orders[] = $order;
            saveOrdersToJSON($orders);
            return ['success' => true, 'storage_used' => 'json'];
        }
    } else {
        $orders = loadOrdersFromJSON();
        $orders[] = $order;
        saveOrdersToJSON($orders);
        return ['success' => true, 'storage_used' => 'json'];
    }
}

function updateOrderStatus($orderId, $status) {
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        try {
            return updateOrderStatusInMySQL($orderId, $status);
        } catch (Exception $e) {
            error_log("MySQL error: " . $e->getMessage());
            // Fallback to JSON
        }
    }
    
    // JSON fallback or primary method
    $orders = loadOrdersFromJSON();
    for ($i = 0; $i < count($orders); $i++) {
        if ($orders[$i]['id'] === $orderId) {
            $orders[$i]['status'] = $status;
            saveOrdersToJSON($orders);
            return true;
        }
    }
    
    return false;
}

// ===== API ENDPOINTS =====

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        try {
            $result = loadOrders();
            echo json_encode([
                'success' => true,
                'data' => $result['orders'],
                'storage_method' => getStorageMethod(),
                'storage_used' => $result['storage_used']
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to load orders: ' . $e->getMessage()
            ]);
        }
        break;
    
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid JSON input'
            ]);
            break;
        }
        
        // Validate required fields
        $requiredFields = ['customerName', 'orderType', 'items'];
        foreach ($requiredFields as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => "Field '$field' is required"
                ]);
                exit;
            }
        }
        
        // Validate items and calculate total securely using server-side prices
        try {
            $validation = validateAndCalculateOrder($input['items']);
            $validatedItems = $validation['items'];
            $total = $validation['total'];
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Order validation failed: ' . $e->getMessage()
            ]);
            exit;
        }
        
        // Create new order with validated data
        $order = [
            'id' => uniqid(),
            'orderCode' => generateOrderCode(),
            'customerName' => $input['customerName'],
            'turnNumber' => generateTurnNumber(),
            'orderType' => $input['orderType'], // 'physical' or 'delivery'
            'status' => 'pending', // pending, preparing, ready, delivered
            'items' => $validatedItems, // Use validated items with server-side prices
            'total' => $total, // Use calculated total from server-side prices
            'orderDate' => date('c'),
            'deliveryData' => $input['deliveryData'] ?? null
        ];
        
        // Determine queue type based on validated items
        $hasTraditional = false;
        $hasSpecial = false;
        foreach ($validatedItems as $item) {
            if ($item['category'] === 'traditional') $hasTraditional = true;
            if ($item['category'] === 'special') $hasSpecial = true;
        }
        
        if ($hasTraditional && $hasSpecial) {
            $order['queueType'] = 'mixtos';
        } elseif ($hasSpecial) {
            $order['queueType'] = 'especiales';
        } else {
            $order['queueType'] = 'tradicionales';
        }
        
        // Save order
        try {
            $result = saveOrder($order);
            echo json_encode([
                'success' => true,
                'data' => $order,
                'storage_method' => getStorageMethod(),
                'storage_used' => $result['storage_used']
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to save order: ' . $e->getMessage()
            ]);
        }
        break;
    
    case 'PUT':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['id']) || !isset($input['status'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Order ID and status are required'
            ]);
            break;
        }
        
        try {
            $success = updateOrderStatus($input['id'], $input['status']);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Order status updated',
                    'storage_method' => getStorageMethod()
                ]);
            } else {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'error' => 'Order not found'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to update order: ' . $e->getMessage()
            ]);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'error' => 'Method not allowed'
        ]);
        break;
}
?>