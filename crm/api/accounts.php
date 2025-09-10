<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

// If input is empty and method is POST/PUT, try $_POST (for form submissions)
if (($method === 'POST' || $method === 'PUT') && empty($input)) {
    $input = $_POST;
}

try {
    switch ($method) {
        case 'GET':
            requirePermission('accounts', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('accounts', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('accounts', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('accounts', 'delete');
            handleDelete();
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('accounts API Error: ' . $e->getMessage());
    errorResponse('Internal server error: ' . $e->getMessage(), 500);
}

// Function to handle GET requests (retrieve accounts)
function handleGet() {
    try {
        $db = getDB();
        
        // Check if specific account is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT a.*, u.full_name as assigned_user 
                FROM accounts a 
                LEFT JOIN users u ON a.assigned_to = u.id 
                WHERE a.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $account = $stmt->fetch();
            
            if (!$account) {
                errorResponse('Account not found', 404);
            }
            
            successResponse('Account retrieved', $account);
        }
        
        // Get all accounts with pagination and search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        
        $query = "
            SELECT a.*, u.full_name as assigned_user,
                   creator.full_name as created_by_user
            FROM accounts a 
            LEFT JOIN users u ON a.assigned_to = u.id 
            LEFT JOIN users creator ON a.created_by = creator.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (a.account_name LIKE ? OR a.industry LIKE ? OR a.email LIKE ? OR a.website LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($status)) {
            $query .= " AND a.status = ?";
            $params[] = $status;
        }
        
        $query .= " ORDER BY a.created_at DESC";
        
        $result = paginate($query, $params, $page, $limit);
        successResponse('Accounts retrieved', $result);
    } catch (Exception $e) {
        logError('Accounts API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve accounts: ' . $e->getMessage(), 500);
    }
}

// Function to handle POST requests (create new account)
function handlePost($input) {
    try {
        $required = ['account_name'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        if (isset($input['email']) && !empty($input['email']) && !validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }
        
        // Validate account type
        $validTypes = ['prospect', 'customer', 'partner', 'competitor'];
        if (isset($input['account_type']) && !in_array($input['account_type'], $validTypes)) {
            errorResponse('Invalid account type');
        }
        
        // Validate status
        $validStatuses = ['active', 'inactive'];
        if (isset($input['status']) && !in_array($input['status'], $validStatuses)) {
            errorResponse('Invalid status');
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        // Check if account name already exists
        $stmt = $db->prepare("SELECT id FROM accounts WHERE account_name = ?");
        $stmt->execute([$input['account_name']]);
        if ($stmt->fetch()) {
            errorResponse('Account with this name already exists');
        }
        
        // Check if email already exists (if provided)
        if (!empty($input['email'])) {
            $stmt = $db->prepare("SELECT id FROM accounts WHERE email = ?");
            $stmt->execute([$input['email']]);
            if ($stmt->fetch()) {
                errorResponse('Account with this email already exists');
            }
        }
        
        $stmt = $db->prepare("
            INSERT INTO accounts (
                account_name, account_type, industry, website, phone, email, 
                billing_address, shipping_address, annual_revenue, employees, 
                status, assigned_to, created_by
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            sanitizeInput($input['account_name']),
            $input['account_type'] ?? 'prospect',
            sanitizeInput($input['industry'] ?? ''),
            sanitizeInput($input['website'] ?? ''),
            sanitizeInput($input['phone'] ?? ''),
            $input['email'] ?? '',
            sanitizeInput($input['billing_address'] ?? ''),
            sanitizeInput($input['shipping_address'] ?? ''),
            isset($input['annual_revenue']) && $input['annual_revenue'] !== '' ? (float)$input['annual_revenue'] : null,
            isset($input['employees']) && $input['employees'] !== '' ? (int)$input['employees'] : null,
            $input['status'] ?? 'active',
            isset($input['assigned_to']) && $input['assigned_to'] !== '' ? (int)$input['assigned_to'] : null,
            (int)$currentUser['id']
        ]);
        
        $accountId = $db->lastInsertId();
        
        // Log activity
        logActivity('account', 'created', $accountId, "Created account: {$input['account_name']}");
        
        successResponse('Account created successfully', ['id' => $accountId]);
    } catch (Exception $e) {
        logError('Accounts API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create account: ' . $e->getMessage(), 500);
    }
}

// Function to handle PUT requests (update existing account)
function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Account ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if account exists
        $stmt = $db->prepare("SELECT id FROM accounts WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            errorResponse('Account not found', 404);
        }
        
        if (isset($input['email']) && !empty($input['email']) && !validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }
        
        // Validate account type
        if (isset($input['account_type'])) {
            $validTypes = ['prospect', 'customer', 'partner', 'competitor'];
            if (!in_array($input['account_type'], $validTypes)) {
                errorResponse('Invalid account type');
            }
        }
        
        // Validate status
        if (isset($input['status'])) {
            $validStatuses = ['active', 'inactive'];
            if (!in_array($input['status'], $validStatuses)) {
                errorResponse('Invalid status');
            }
        }
        
        // Check for duplicate account name (excluding current account)
        if (isset($input['account_name'])) {
            $stmt = $db->prepare("SELECT id FROM accounts WHERE account_name = ? AND id != ?");
            $stmt->execute([$input['account_name'], $id]);
            if ($stmt->fetch()) {
                errorResponse('Account with this name already exists');
            }
        }
        
        // Check for duplicate email (excluding current account)
        if (isset($input['email']) && !empty($input['email'])) {
            $stmt = $db->prepare("SELECT id FROM accounts WHERE email = ? AND id != ?");
            $stmt->execute([$input['email'], $id]);
            if ($stmt->fetch()) {
                errorResponse('Account with this email already exists');
            }
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = [
            'account_name', 'account_type', 'industry', 'website', 'phone', 
            'email', 'billing_address', 'shipping_address', 'annual_revenue', 
            'employees', 'status', 'assigned_to'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                if (in_array($field, ['account_name', 'industry', 'website', 'phone', 'billing_address', 'shipping_address'])) {
                    $params[] = sanitizeInput($input[$field]);
                } elseif ($field === 'annual_revenue') {
                    $params[] = $input[$field] !== '' ? (float)$input[$field] : null;
                } elseif ($field === 'employees') {
                    $params[] = $input[$field] !== '' ? (int)$input[$field] : null;
                } elseif ($field === 'assigned_to') {
                    $params[] = isset($input[$field]) && $input[$field] !== '' ? (int)$input[$field] : null;
                } else {
                    $params[] = $input[$field];
                }
            }
        }
        
        if (empty($updateFields)) {
            errorResponse('No fields to update');
        }
        
        $updateFields[] = "updated_at = NOW()";
        $params[] = $id;
        
        $query = "UPDATE accounts SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        // Log activity
        logActivity('account', 'updated', $id, "Updated account information");
        
        successResponse('Account updated successfully');
    } catch (Exception $e) {
        logError('Accounts API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update account: ' . $e->getMessage(), 500);
    }
}

// Function to handle DELETE requests (delete account)
function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Account ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if account exists
    $stmt = $db->prepare("SELECT account_name FROM accounts WHERE id = ?");
    $stmt->execute([$id]);
    $account = $stmt->fetch();
    
    if (!$account) {
        errorResponse('Account not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM accounts WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log activity
    logActivity('account', 'deleted', null, "Deleted account: {$account['account_name']}");
    
    successResponse('Account deleted successfully');
}

//
function logActivity($type, $action, $recordId, $description) {
    $db = getDB();
    $currentUser = getCurrentUser();
    
    $stmt = $db->prepare("
        INSERT INTO activities (activity_type, subject, description, activity_date, status, contact_id, assigned_to, created_by) 
        VALUES ('note', ?, ?, NOW(), 'completed', ?, ?, ?)
    ");
    
    $stmt->execute([
        ucfirst($action) . ' ' . $type,
        $description,
        $recordId,
        $currentUser['id'],
        $currentUser['id']
    ]);
}
?>