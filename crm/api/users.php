<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-HTTP-Method-Override');

requireLogin();

// Determine method, supporting method override from form (_method) or header X-HTTP-Method-Override
$method = $_SERVER['REQUEST_METHOD'];

// Accept overrides for POST requests coming from HTML forms (common pattern)
if ($method === 'POST') {
    // 1) Form override using a hidden input named _method
    if (isset($_POST['_method']) && !empty($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    }
    // 2) Header override (useful for some clients)
    elseif (!empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
        $method = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
    }
}

// Read JSON input if provided
$input = json_decode(file_get_contents('php://input'), true);

// If input is empty and method is POST/PUT, fall back to $_POST (form submissions)
if ((($method === 'POST' || $method === 'PUT') && empty($input)) && !empty($_POST)) {
    $input = $_POST;
}

// If _method was included in $input, remove it to avoid validation confusion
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
            // CORS preflight - respond empty 200
            http_response_code(200);
            echo json_encode(['success' => true]);
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('Users API Error: ' . $e->getMessage());
    errorResponse('Internal server error', 500);
}

/**
 * GET handlers:
 * - ?export=all  -> returns all rows for CSV/PDF export
 * - ?id=NN       -> returns single user
 * - otherwise    -> paginated list with search/filter
 */
function handleGet() {
    try {
        $db = getDB();

        // Export all users
        if (isset($_GET['export']) && $_GET['export'] === 'all') {
            $stmt = $db->prepare("SELECT id, username, full_name, email, role,department, status, created_at FROM users ORDER BY created_at DESC");
            $stmt->execute();
            $rows = $stmt->fetchAll();
            successResponse('Users exported', $rows);
            return;
        }

        // Single user
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("SELECT id, username, full_name, email, role, department, status, phone, created_at, updated_at FROM users WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $user = $stmt->fetch();

            if (!$user) {
                errorResponse('User not found', 404);
            }

            successResponse('User retrieved', $user);
            return;
        }

        // List with pagination/search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $role = isset($_GET['role']) ? $_GET['role'] : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';

        $query = "SELECT id, username, full_name, email, role,department, status, created_at FROM users WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $query .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
            $term = "%$search%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($role)) {
            $query .= " AND role = ?";
            $params[] = $role;
        }

        if (!empty($status)) {
            $query .= " AND status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY created_at DESC";

        $result = paginate($query, $params, $page, $limit);
        successResponse('Users retrieved', $result);
    } catch (Exception $e) {
        logError('Users API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve users: ' . $e->getMessage(), 500);
    }
}

/**
 * POST: create new user
 * Required: username, full_name, email, password, role
 * Optional: permissions array
 */
function handlePost($input) {
    try {
        // Ensure $input is an array
        $input = is_array($input) ? $input : [];

        $required = ['username', 'full_name', 'email', 'password', 'role'];
        $missing = validateRequired($required, $input);

        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }

        if (!validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }

        $db = getDB();

        // Duplicate checks: username and email
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([ $input['username'], $input['email'] ]);
        if ($stmt->fetch()) {
            errorResponse('Username or email already exists');
        }

        $passwordHash = password_hash($input['password'], PASSWORD_DEFAULT);

        // Begin transaction
        $db->beginTransaction();

        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, full_name, role, department, status, phone) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            sanitizeInput($input['username']),
            $input['email'],
            $passwordHash,
            sanitizeInput($input['full_name']),
            $input['role'],
            isset($input['department']) ? sanitizeInput($input['department']) : null,
            $input['status'] ?? 'active',
            isset($input['phone']) ? sanitizeInput($input['phone']) : null
        ]);

        $userId = $db->lastInsertId();

        // Handle permissions
        $permissions = $input['permissions'] ?? [];
        if (empty($permissions)) {
            // Assign default permissions based on role
            $permissions = getDefaultPermissions($input['role']);
        }

        if (!empty($permissions)) {
            $stmt = $db->prepare("
                INSERT INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($permissions as $module => $perms) {
                $stmt->execute([
                    $userId,
                    $module,
                    (int)($perms['view'] ?? 0),
                    (int)($perms['create'] ?? 0),
                    (int)($perms['edit'] ?? 0),
                    (int)($perms['delete'] ?? 0)
                ]);
            }
        }

        // Commit transaction
        $db->commit();

        // Optional: log activity
        if (function_exists('logActivity')) {
            logActivity('user', 'created', $userId, "Created user: {$input['username']}");
        }

        // Return user data with permissions
        $userData = [
            'id' => $userId,
            'username' => $input['username'],
            'full_name' => $input['full_name'],
            'email' => $input['email'],
            'phone' => $input['phone'] ?? null,
            'role' => $input['role'],
            'permissions' => $permissions
        ];

        successResponse('User created successfully', $userData);
    } catch (Exception $e) {
        $db->rollBack();
        logError('Users API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create user: ' . $e->getMessage(), 500);
    }
}

/**
 * Get default permissions based on user role
 */
function getDefaultPermissions($role) {
    $defaultPermissions = [
        'admin' => [
            'dashboard' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'contacts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'leads' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'accounts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'opportunities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'activities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'campaigns' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'reports' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'settings' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true]
        ],
        'manager' => [
            'dashboard' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'contacts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'leads' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'accounts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'opportunities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'activities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'campaigns' => ['view' => true, 'create' => true, 'edit ' => true, 'delete' => false],
            'reports' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'settings' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false]
        ],
        'agent' => [
            'dashboard' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'contacts' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'leads' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'accounts' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'opportunities' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],            
            'activities' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'campaigns' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false],
            'reports' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false],
            'settings' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false]
        ],
        // Fallback for any other roles
        // You can add more roles as needed
    ];

    return $defaultPermissions[$role] ?? [];
}
function assignDefaultPermissions($db, $userId, $role) {
    // Define default permissions per role
    $rolePermissions = [
        'admin' => [
            'dashboard' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'contacts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'leads' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'accounts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'opportunities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'activities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'campaigns' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'reports' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
            'settings' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true],
        ],
        'manager' => [
            'dashboard' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'contacts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'leads' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'accounts' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'opportunities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'activities' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => false],
            'campaigns' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'reports' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'settings' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false],
        ],
        'agent' => [
            'dashboard' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'contacts' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'leads' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'accounts' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'opportunities' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
            'activities' => ['view' => true, 'create' => true, 'edit' => false, 'delete' => false],
            'campaigns' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false],
            'reports' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false],
            'settings' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false],
        ],
        'user' => [ // fallback role
            'dashboard' => ['view' => true, 'create' => false, 'edit' => false, 'delete' => false],
        ],
    ];

    $permissions = $rolePermissions[$role] ?? $rolePermissions['user'];

    $stmt = $db->prepare("
        INSERT INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($permissions as $module => $perms) {
        $stmt->execute([
            $userId,
            $module,
            (int)($perms['view'] ?? 0),
            (int)($perms['create'] ?? 0),
            (int)($perms['edit'] ?? 0),
            (int)($perms['delete'] ?? 0)
        ]);
    }
}


/**
 * PUT: update user (id passed as query param ?id=NN)
 * Allowed updates: username, full_name, email, role, status, password (optional)
 */
function handlePut($input) {
    try {
        // Ensure $input is an array
        $input = is_array($input) ? $input : [];

        if (!isset($_GET['id'])) {
            errorResponse('User ID required');
        }
        $id = (int)$_GET['id'];
        $db = getDB();

        // Check existence
        $stmt = $db->prepare("SELECT id, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            errorResponse('User not found', 404);
        }

        if (isset($input['email']) && !validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }

        // Duplicate checks for username/email when provided
        if (isset($input['username'])) {
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$input['username'], $id]);
            if ($stmt->fetch()) errorResponse('Username already taken');
        }
        if (isset($input['email'])) {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$input['email'], $id]);
            if ($stmt->fetch()) errorResponse('Email already taken');
        }

        // Begin transaction
        $db->beginTransaction();

        // Update user fields
        $allowedFields = ['username', 'full_name', 'email', 'role', 'department', 'status', 'phone'];
        $updateFields = [];
        $params = [];

        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                // sanitize username and full_name
                if (in_array($field, ['username', 'full_name', 'phone'])) {
                    $params[] = sanitizeInput($input[$field]);
                } else {
                    $params[] = $input[$field];
                }
            }
        }

        // Password update (optional) — only update if non-empty password provided
        if (isset($input['password']) && $input['password'] !== '') {
            $updateFields[] = "password = ?";
            $params[] = password_hash($input['password'], PASSWORD_DEFAULT);
        }

        if (!empty($updateFields)) {
            $updateFields[] = "updated_at = NOW()";
            $params[] = $id;

            $query = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
        }

        // Handle permissions update if provided
        if (isset($input['permissions']) && is_array($input['permissions'])) {
            // First delete existing permissions
            $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
            $stmt->execute([$id]);

            // Insert new permissions
            $stmt = $db->prepare("
                INSERT INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($input['permissions'] as $module => $perms) {
                $stmt->execute([
                    $id,
                    $module,
                    (int)($perms['view'] ?? 0),
                    (int)($perms['create'] ?? 0),
                    (int)($perms['edit'] ?? 0),
                    (int)($perms['delete'] ?? 0)
                ]);
            }
        }
        // If role changed but permissions not provided, update to default permissions for new role
        elseif (isset($input['role']) && $input['role'] !== $user['role']) {
            // Delete existing permissions
            $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
            $stmt->execute([$id]);

            // Assign default permissions for new role
            $defaultPermissions = getDefaultPermissions($input['role']);
            if (!empty($defaultPermissions)) {
                $stmt = $db->prepare("
                    INSERT INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                foreach ($defaultPermissions as $module => $perms) {
                    $stmt->execute([
                        $id,
                        $module,
                        (int)($perms['view'] ?? 0),
                        (int)($perms['create'] ?? 0),
                        (int)($perms['edit'] ?? 0),
                        (int)($perms['delete'] ?? 0)
                    ]);
                }
            }
        }

        // Commit transaction
        $db->commit();

        if (function_exists('logActivity')) {
            logActivity('user', 'updated', $id, "Updated user id {$id}");
        }

        // Return updated user data with permissions
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $userData = $stmt->fetch();

        // Get permissions
        $stmt = $db->prepare("SELECT module_name, can_view, can_create, can_edit, can_delete FROM user_permissions WHERE user_id = ?");
        $stmt->execute([$id]);
        $permissions = [];
        while ($row = $stmt->fetch()) {
            $permissions[$row['module_name']] = [
                'view' => (bool)$row['can_view'],
                'create' => (bool)$row['can_create'],
                'edit' => (bool)$row['can_edit'],
                'delete' => (bool)$row['can_delete']
            ];
        }

        $userData['permissions'] = $permissions;

        successResponse('User updated successfully', $userData);
    } catch (Exception $e) {
        $db->rollBack();
        logError('Users API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update user: ' . $e->getMessage(), 500);
    }
}

/**
 * DELETE: remove user by id (?id=NN)
 */
function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('User ID required');
    }

    $id = (int)$_GET['id'];
    $db = getDB();

    // Check existence
    $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        errorResponse('User not found', 404);
    }

    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    if (function_exists('logActivity')) {
        logActivity('user', 'deleted', $id, "Deleted user: {$user['username']}");
    }

    successResponse('User deleted successfully');
}


?>

