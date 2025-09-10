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
            requirePermission('contacts', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('contacts', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('contacts', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('contacts', 'delete');
            handleDelete();
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('Contacts API Error: ' . $e->getMessage());
    errorResponse('Internal server error: ' . $e->getMessage(), 500);
}

// Function to handle GET requests (retrieve contacts)
function handleGet() {
    try {
        $db = getDB();
        
        // Check if specific contact is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT c.*, u.full_name as assigned_user 
                FROM contacts c 
                LEFT JOIN users u ON c.assigned_to = u.id 
                WHERE c.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $contact = $stmt->fetch();
            
            if (!$contact) {
                errorResponse('Contact not found', 404);
            }
            
            successResponse('Contact retrieved', $contact);
        }
        
        // Get all contacts with pagination and search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        
        $query = "
            SELECT c.*, u.full_name as assigned_user,
                   creator.full_name as created_by_user
            FROM contacts c 
            LEFT JOIN users u ON c.assigned_to = u.id 
            LEFT JOIN users creator ON c.created_by = creator.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($status)) {
            $query .= " AND c.status = ?";
            $params[] = $status;
        }
        
        $query .= " ORDER BY c.created_at DESC";
        
        $result = paginate($query, $params, $page, $limit);
        successResponse('Contacts retrieved', $result);
    } catch (Exception $e) {
        logError('Contacts API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve contacts: ' . $e->getMessage(), 500);
    }
}

// Function to handle POST requests (create new contact)
function handlePost($input) {
    try {
        $required = ['name', 'email'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        if (!validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }
        
        // Validate status
        $validStatuses = ['active', 'pending', 'inactive'];
        if (isset($input['status']) && !in_array($input['status'], $validStatuses)) {
            errorResponse('Invalid status');
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM contacts WHERE email = ?");
        $stmt->execute([$input['email']]);
        if ($stmt->fetch()) {
            errorResponse('Contact with this email already exists');
        }
        
        $stmt = $db->prepare("
            INSERT INTO contacts (
                name, company, email, phone, address, status, assigned_to, created_by
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            sanitizeInput($input['name']),
            sanitizeInput($input['company'] ?? ''),
            $input['email'],
            sanitizeInput($input['phone'] ?? ''),
            sanitizeInput($input['address'] ?? ''),
            $input['status'] ?? 'active',
            $input['assigned_to'] ?? null,
            $currentUser['id']
        ]);
        
        $contactId = $db->lastInsertId();
        
        // Log activity
        logActivity('contact', 'created', $contactId, "Created contact: {$input['name']}");
        
        successResponse('Contact created successfully', ['id' => $contactId]);
    } catch (Exception $e) {
        logError('Contacts API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create contact: ' . $e->getMessage(), 500);
    }
}

// Function to handle PUT requests (update existing contact)
function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Contact ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if contact exists
        $stmt = $db->prepare("SELECT id FROM contacts WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            errorResponse('Contact not found', 404);
        }
        
        if (isset($input['email']) && !empty($input['email']) && !validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }
        
        // Validate status
        if (isset($input['status'])) {
            $validStatuses = ['active', 'pending', 'inactive'];
            if (!in_array($input['status'], $validStatuses)) {
                errorResponse('Invalid status');
            }
        }
        
        // Check for duplicate email (excluding current contact)
        if (isset($input['email']) && !empty($input['email'])) {
            $stmt = $db->prepare("SELECT id FROM contacts WHERE email = ? AND id != ?");
            $stmt->execute([$input['email'], $id]);
            if ($stmt->fetch()) {
                errorResponse('Contact with this email already exists');
            }
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = ['name', 'company', 'email', 'phone', 'address', 'status', 'assigned_to'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                if (in_array($field, ['name', 'company', 'phone', 'address'])) {
                    $params[] = sanitizeInput($input[$field]);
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
        
        $query = "UPDATE contacts SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        // Log activity
        logActivity('contact', 'updated', $id, "Updated contact information");
        
        successResponse('Contact updated successfully');
    } catch (Exception $e) {
        logError('Contacts API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update contact: ' . $e->getMessage(), 500);
    }
}

// Function to handle DELETE requests (delete contact)
function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Contact ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if contact exists
    $stmt = $db->prepare("SELECT name FROM contacts WHERE id = ?");
    $stmt->execute([$id]);
    $contact = $stmt->fetch();
    
    if (!$contact) {
        errorResponse('Contact not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log activity
    logActivity('contact', 'deleted', null, "Deleted contact: {$contact['name']}");
    
    successResponse('Contact deleted successfully');
}

// Activity logging function
function logActivity($type, $action, $recordId, $description) {
    try {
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
    } catch (Exception $e) {
        // Log the error but don't fail the main operation
        logError('Activity logging failed: ' . $e->getMessage());
    }
}
?>