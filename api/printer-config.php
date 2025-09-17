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

// JSON file path for printer configuration
$configFile = __DIR__ . '/data/printer-config.json';

// Default printer configuration for JALPOS80U JALTECH
$defaultConfig = [
    'printer_model' => 'JALPOS80U_JALTECH',
    'paper_width' => 80, // mm
    'margins' => [
        'top' => 5,     // mm
        'bottom' => 10, // mm
        'left' => 5,    // mm
        'right' => 5    // mm
    ],
    'spacing' => [
        'line_height' => 1.2,        // Line spacing multiplier
        'paragraph_spacing' => 8,     // pixels between sections
        'item_spacing' => 4,          // pixels between items
        'header_spacing' => 12        // pixels after header
    ],
    'font' => [
        'family' => 'monospace',
        'size' => '12px',
        'header_size' => '14px',
        'total_size' => '16px'
    ],
    'layout' => [
        'max_width' => '72mm',        // Printable width
        'character_width' => 42,      // Characters per line
        'cut_after_print' => true,
        'auto_feed' => 3              // Lines to feed after print
    ],
    'business_info' => [
        'name' => 'El Rey de los Buñuelos',
        'address' => '',
        'phone' => '',
        'footer_message' => 'Gracias por su compra'
    ]
];

// ===== STORAGE FUNCTIONS =====

function loadPrinterConfigFromJSON() {
    global $configFile, $defaultConfig;
    
    if (!file_exists($configFile)) {
        return $defaultConfig;
    }
    
    $data = file_get_contents($configFile);
    $config = json_decode($data, true);
    
    // Merge with defaults to ensure all keys exist
    return array_merge_recursive($defaultConfig, $config ?? []);
}

function savePrinterConfigToJSON($config) {
    global $configFile;
    
    // Ensure data directory exists
    $dataDir = dirname($configFile);
    if (!file_exists($dataDir)) {
        mkdir($dataDir, 0755, true);
    }
    
    return file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));
}

function loadPrinterConfigFromMySQL() {
    $pdo = getMySQLConnection();
    if (!$pdo) {
        throw new Exception("Cannot connect to MySQL database");
    }
    
    $stmt = $pdo->query("SELECT config_data FROM printer_settings WHERE id = 1");
    $result = $stmt->fetch();
    
    if ($result) {
        return json_decode($result['config_data'], true);
    }
    
    return null;
}

function savePrinterConfigToMySQL($config) {
    $pdo = getMySQLConnection();
    if (!$pdo) {
        throw new Exception("Cannot connect to MySQL database");
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO printer_settings (id, config_data, updated_at) 
        VALUES (1, ?, NOW()) 
        ON DUPLICATE KEY UPDATE 
            config_data = VALUES(config_data), 
            updated_at = NOW()
    ");
    
    return $stmt->execute([json_encode($config)]);
}

// ===== MAIN FUNCTIONS =====

function loadPrinterConfig() {
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        try {
            $config = loadPrinterConfigFromMySQL();
            if ($config) {
                return $config;
            }
        } catch (Exception $e) {
            error_log("MySQL printer config error: " . $e->getMessage());
        }
    }
    
    // Fallback to JSON or return default
    return loadPrinterConfigFromJSON();
}

function savePrinterConfig($config) {
    global $defaultConfig;
    
    // Merge with defaults and validate
    $config = array_merge_recursive($defaultConfig, $config);
    
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        try {
            savePrinterConfigToMySQL($config);
            return ['success' => true, 'storage_used' => 'mysql'];
        } catch (Exception $e) {
            error_log("MySQL printer config error: " . $e->getMessage());
            // Fallback to JSON
        }
    }
    
    // JSON storage
    if (savePrinterConfigToJSON($config)) {
        return ['success' => true, 'storage_used' => 'json'];
    } else {
        return ['success' => false, 'error' => 'Failed to save configuration'];
    }
}

function validatePrinterConfig($config) {
    $errors = [];
    
    // Validate margins
    if (isset($config['margins'])) {
        foreach (['top', 'bottom', 'left', 'right'] as $margin) {
            if (isset($config['margins'][$margin])) {
                $value = $config['margins'][$margin];
                if (!is_numeric($value) || $value < 0 || $value > 20) {
                    $errors[] = "Margin $margin must be between 0 and 20mm";
                }
            }
        }
    }
    
    // Validate spacing
    if (isset($config['spacing']['line_height'])) {
        $value = $config['spacing']['line_height'];
        if (!is_numeric($value) || $value < 0.8 || $value > 3.0) {
            $errors[] = "Line height must be between 0.8 and 3.0";
        }
    }
    
    // Validate paper width
    if (isset($config['paper_width'])) {
        $value = $config['paper_width'];
        if (!is_numeric($value) || $value < 50 || $value > 100) {
            $errors[] = "Paper width must be between 50 and 100mm";
        }
    }
    
    return $errors;
}

// ===== API ENDPOINTS =====

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        try {
            $config = loadPrinterConfig();
            echo json_encode([
                'success' => true,
                'data' => $config,
                'storage_method' => getStorageMethod()
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to load printer configuration: ' . $e->getMessage()
            ]);
        }
        break;
    
    case 'POST':
    case 'PUT':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid JSON input'
            ]);
            break;
        }
        
        // Validate configuration
        $errors = validatePrinterConfig($input);
        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Validation errors',
                'details' => $errors
            ]);
            break;
        }
        
        try {
            $result = savePrinterConfig($input);
            
            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Printer configuration saved successfully',
                    'storage_used' => $result['storage_used']
                ]);
            } else {
                http_response_code(500);
                echo json_encode($result);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to save printer configuration: ' . $e->getMessage()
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