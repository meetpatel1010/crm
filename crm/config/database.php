<?php
// Database configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'crm_system';
    private $username = 'root';
    private $password = 'kingasterisk';
    private $conn;

    // Get database connection
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
                )
            );
        } catch(PDOException $e) {
            echo "Connection error: " . $e->getMessage();
        }
        
        return $this->conn;
    }
}

// Global database connection function
function getDB() {
    $database = new Database();
    return $database->getConnection();
}

// Response helper functions
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function successResponse($message, $data = null) {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

function errorResponse($message, $status = 400) {
    jsonResponse([
        'success' => false,
        'message' => $message
    ], $status);
}

// Validation helper functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function validateRequired($fields, $data) {
    $missing = [];
    foreach ($fields as $field) {
        if (empty($data[$field])) {
            $missing[] = $field;
        }
    }
    return $missing;
}

// Session management
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            errorResponse('Authentication required', 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, full_name, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Pagination helper
function paginate($query, $params, $page = 1, $limit = 10) {
    $db = getDB();
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM ($query) as count_table";
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $total = $countStmt->fetch()['total'];
    
    // Calculate pagination
    $offset = ($page - 1) * $limit;
    $totalPages = ceil($total / $limit);
    
    // Get paginated results
    $paginatedQuery = $query . " LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($paginatedQuery);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
    
    return [
        'data' => $results,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $total,
            'limit' => $limit,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ]
    ];
}

// Error logging
function logError($message, $context = []) {
    $log = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $log .= " - Context: " . json_encode($context);
    }
    $log .= PHP_EOL;
    
    error_log($log, 3, 'logs/error.log');
}

// Create logs directory if it doesn't exist
if (!file_exists('logs')) {
    mkdir('logs', 0777, true);
}
?>

<?php
// Add to existing config/database.php file

// Function to check user permissions
function checkPermission($module, $action) {
    if (!isset($_SESSION['user_id'])) {
        logError("Permission check failed: No user session");
        return false;
    }
    
    $currentUser = getCurrentUser();
    
    // Admin has all permissions
    if ($currentUser['role'] === 'admin') {
        return true;
    }
    
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT can_view, can_create, can_edit, can_delete 
            FROM user_permissions 
            WHERE user_id = ? AND module_name = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $module]);
        $permission = $stmt->fetch();
        
        if (!$permission) {
            logError("Permission check failed: No permissions found for user {$_SESSION['user_id']} on module {$module}");
            return false;
        }
        
        $hasPermission = false;
        switch ($action) {
            case 'view':
                $hasPermission = (bool)$permission['can_view'];
                break;
            case 'create':
                $hasPermission = (bool)$permission['can_create'];
                break;
            case 'edit':
                $hasPermission = (bool)$permission['can_edit'];
                break;
            case 'delete':
                $hasPermission = (bool)$permission['can_delete'];
                break;
            default:
                $hasPermission = false;
        }
        
        if (!$hasPermission) {
            logError("Permission denied: User {$_SESSION['user_id']} lacks {$action} permission for {$module}");
        }
        
        return $hasPermission;
        
    } catch (Exception $e) {
        logError('Permission check error: ' . $e->getMessage());
        return false;
    }
}

// Function to require specific permission
function requirePermission($module, $action) {
    if (!checkPermission($module, $action)) {
        $currentUser = getCurrentUser();
        $username = $currentUser ? $currentUser['username'] : 'unknown';
        logError("Permission denied: User {$username} (ID: {$_SESSION['user_id']}) attempted to {$action} {$module} without permission");
        
        http_response_code(403);
        echo json_encode([
            'success' => false, 
            'message' => 'Access denied. You do not have permission to ' . $action . ' ' . $module
        ]);
        exit;
    }
}

// Function to get user modules based on permissions
function getUserAllowedModules($userId = null) {
    if (!$userId) {
        $userId = $_SESSION['user_id'] ?? null;
    }
    
    if (!$userId) {
        return [];
    }

    
    
    $currentUser = getCurrentUser();
    
    // Admin has access to all modules
    if ($currentUser['role'] === 'admin') {
        return [
            'dashboard', 'users', 'contacts', 'leads', 'accounts', 
            'opportunities', 'activities', 'campaigns', 'reports', 'settings'
        ];
    }
    
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT DISTINCT module_name 
            FROM user_permissions 
            WHERE user_id = ? AND can_view = 1
        ");
        $stmt->execute([$userId]);
        
        $modules = [];
        while ($row = $stmt->fetch()) {
            $modules[] = $row['module_name'];
        }
        
        // Always include dashboard if user has any permissions
        if (!empty($modules) && !in_array('dashboard', $modules)) {
            array_unshift($modules, 'dashboard');
        }
        
        return $modules;
        
    } catch (Exception $e) {
        error_log('Get user modules error: ' . $e->getMessage());
        return ['dashboard']; // Fallback to dashboard only
    }
}