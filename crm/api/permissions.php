<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-HTTP-Method-Override');

requireLogin();
// Determine method
$method = $_SERVER['REQUEST_METHOD'];

// Accept overrides for POST requests
if ($method === 'POST') {
    if (isset($_POST['_method']) && !empty($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    } elseif (!empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
        $method = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
    }
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
if ((($method === 'POST' || $method === 'PUT') && empty($input)) && !empty($_POST)) {
    $input = $_POST;
}

if (is_array($input) && isset($input['_method'])) {
    unset($input['_method']);
}

try {
    switch ($method) {
        case 'GET':
            handleGet();
            break;
        case 'POST':
            handlePost($input);
            break;
        case 'PUT':
            handlePut($input);
            break;
        case 'DELETE':
            handleDelete();
            break;
        case 'OPTIONS':
            http_response_code(200);
            echo json_encode(['success' => true]);
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('Permissions API Error: ' . $e->getMessage());
    errorResponse('Internal server error', 500);
}

/**
 * GET: Retrieve permissions for a user
 * ?user_id=NN - Get permissions for specific user
 */
function handleGet() {
    try {
        $db = getDB();
        
        if (!isset($_GET['user_id'])) {
            errorResponse('User ID required');
        }
        
        $userId = (int)$_GET['user_id'];
        
        // Check if user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            errorResponse('User not found', 404);
        }
        
        // Get all permissions for the user
        $stmt = $db->prepare("
            SELECT module_name, can_view, can_create, can_edit, can_delete 
            FROM user_permissions 
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format permissions as associative array
        $formattedPermissions = [];
        foreach ($permissions as $perm) {
            $formattedPermissions[$perm['module_name']] = [
                'view' => (bool)$perm['can_view'],
                'create' => (bool)$perm['can_create'],
                'edit' => (bool)$perm['can_edit'],
                'delete' => (bool)$perm['can_delete']
            ];
        }
        
        successResponse('Permissions retrieved', $formattedPermissions);
    } catch (Exception $e) {
        logError('Permissions API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve permissions', 500);
    }
}

/**
 * POST: Create or update permissions for a user
 */
function handlePost($input) {
    try {
        $db = getDB();
        
        if (!isset($input['user_id']) || !isset($input['permissions'])) {
            errorResponse('User ID and permissions required');
        }
        
        $userId = (int)$input['user_id'];
        $permissions = $input['permissions'];
        
        // Check if user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            errorResponse('User not found', 404);
        }
        
        // Begin transaction
        $db->beginTransaction();
        
        // Delete existing permissions
        $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Insert new permissions
        $stmt = $db->prepare("
            INSERT INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($permissions as $module => $perms) {
            $stmt->execute([
                $userId,
                $module,
                (int)($perms['view'] ?? false),
                (int)($perms['create'] ?? false),
                (int)($perms['edit'] ?? false),
                (int)($perms['delete'] ?? false)
            ]);
        }
        
        $db->commit();
        
        successResponse('Permissions updated successfully');
    } catch (Exception $e) {
        $db->rollBack();
        logError('Permissions API POST Error: ' . $e->getMessage());
        errorResponse('Failed to update permissions', 500);
    }
}

/**
 * PUT: Update specific permissions for a user
 */
function handlePut($input) {
    try {
        $db = getDB();
        
        if (!isset($input['user_id']) || !isset($input['permissions'])) {
            errorResponse('User ID and permissions required');
        }
        
        $userId = (int)$input['user_id'];
        $permissions = $input['permissions'];
        
        // Check if user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            errorResponse('User not found', 404);
        }
        
        // Begin transaction
        $db->beginTransaction();
        
        // Update permissions one by one
        $stmt = $db->prepare("
            INSERT INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                can_view = VALUES(can_view),
                can_create = VALUES(can_create),
                can_edit = VALUES(can_edit),
                can_delete = VALUES(can_delete)
        ");
        
        foreach ($permissions as $module => $perms) {
            $stmt->execute([
                $userId,
                $module,
                (int)($perms['view'] ?? false),
                (int)($perms['create'] ?? false),
                (int)($perms['edit'] ?? false),
                (int)($perms['delete'] ?? false)
            ]);
        }
        
        $db->commit();
        
        successResponse('Permissions updated successfully');
    } catch (Exception $e) {
        $db->rollBack();
        logError('Permissions API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update permissions', 500);
    }
}

/**
 * DELETE: Remove all permissions for a user
 */
function handleDelete() {
    try {
        $db = getDB();
        
        if (!isset($_GET['user_id'])) {
            errorResponse('User ID required');
        }
        
        $userId = (int)$_GET['user_id'];
        
        $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        successResponse('Permissions cleared successfully');
    } catch (Exception $e) {
        logError('Permissions API DELETE Error: ' . $e->getMessage());
        errorResponse('Failed to clear permissions', 500);
    }
}
?>