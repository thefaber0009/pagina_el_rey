<?php
// Bootstrap security configuration
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');
// Security: No CORS for auth endpoints - same-origin only
// header('Access-Control-Allow-Origin: null'); // Removed for security
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Include database configuration
require_once __DIR__ . '/../config/db.php';

/**
 * Authenticate admin user against database or fallback credentials
 */
function authenticateAdmin($username, $password) {
    $storage = getStorageMethod();
    
    if ($storage === 'mysql') {
        try {
            $pdo = getMySQLConnection();
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT id, username, password_hash, full_name, email FROM admin_users WHERE username = ? AND is_active = 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    // Update last login
                    $updateStmt = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                    
                    return [
                        'success' => true,
                        'user' => [
                            'id' => $user['id'],
                            'username' => $user['username'],
                            'full_name' => $user['full_name'],
                            'email' => $user['email']
                        ]
                    ];
                }
            }
        } catch (Exception $e) {
            error_log("MySQL auth error: " . $e->getMessage());
            // No fallback - MySQL required for security
        }
    }
    
    // Fallback disabled for security - MySQL required
    // Static credentials removed for production security
    
    return ['success' => false, 'message' => 'Credenciales incorrectas'];
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return isset($_SESSION['admin_user']) && $_SESSION['admin_user'];
}

/**
 * Get current authenticated user
 */
function getCurrentUser() {
    if (isAuthenticated()) {
        return $_SESSION['admin_user'];
    }
    return null;
}

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['action'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Action is required']);
            break;
        }
        
        switch ($input['action']) {
            case 'login':
                if (!isset($input['username']) || !isset($input['password'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Username and password are required']);
                    break;
                }
                
                $result = authenticateAdmin($input['username'], $input['password']);
                
                if ($result['success']) {
                    // Regenerate session ID for security on all successful logins
                    session_regenerate_id(true);
                    
                    $_SESSION['admin_user'] = $result['user'];
                    $_SESSION['login_time'] = time();
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Login successful',
                        'user' => $result['user']
                    ]);
                } else {
                    http_response_code(401);
                    echo json_encode([
                        'success' => false,
                        'error' => $result['message']
                    ]);
                }
                break;
                
            case 'logout':
                // Clear session data and destroy session
                session_unset();
                session_destroy();
                
                // Clear session cookie
                if (ini_get("session.use_cookies")) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000,
                        $params["path"], $params["domain"],
                        $params["secure"], $params["httponly"]
                    );
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Logout successful'
                ]);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
                break;
        }
        break;
        
    case 'GET':
        if (isset($_GET['action']) && $_GET['action'] === 'check') {
            if (isAuthenticated()) {
                echo json_encode([
                    'success' => true,
                    'authenticated' => true,
                    'user' => getCurrentUser()
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'authenticated' => false
                ]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid request']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        break;
}
?>