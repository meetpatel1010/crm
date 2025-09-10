<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-HTTP-Method-Override');

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

// Read JSON input
if ((($method === 'POST' || $method === 'PUT') && empty($input)) ){
    $input = $_POST;
}



try {
    switch ($method) {
        case 'GET':
            requirePermission('opportunities', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('opportunities', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('opportunities', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('opportunities', 'delete');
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
    logError('Opportunities API Error: ' . $e->getMessage());
    errorResponse('Internal server error: ' . $e->getMessage(), 500);
}

function handleGet() {
    try {
        $db = getDB();
        
        // Check if specific opportunity is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT o.*, a.account_name, c.name as contact_name, 
                       u.full_name as assigned_user, creator.full_name as created_by_user
                FROM opportunities o
                LEFT JOIN accounts a ON o.account_id = a.id
                LEFT JOIN contacts c ON o.contact_id = c.id
                LEFT JOIN users u ON o.assigned_to = u.id
                LEFT JOIN users creator ON o.created_by = creator.id
                WHERE o.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $opportunity = $stmt->fetch();
            
            if (!$opportunity) {
                errorResponse('Opportunity not found', 404);
            }
            
            successResponse('Opportunity retrieved', $opportunity);
        }
        
        // Get all opportunities with pagination and  search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $stage = isset($_GET['stage']) ? $_GET['stage'] : '';
        $assigned_to = isset($_GET['assigned_to']) ? $_GET['assigned_to'] : '';
        
       
        $query = "
            SELECT o.*, a.account_name, c.name as contact_name, 
                   u.full_name as assigned_user, creator.full_name as created_by_user
            FROM opportunities o
            LEFT JOIN accounts a ON o.account_id = a.id
            LEFT JOIN contacts c ON o.contact_id = c.id
            LEFT JOIN users u ON o.assigned_to = u.id
            LEFT JOIN users creator ON o.created_by = creator.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
-            $query .= " AND (o.opportunity_name LIKE ? OR a.account_name LIKE ? OR c.name LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($stage)) {
            $query .= " AND o.stage = ?";
            $params[] = $stage;
        }
        
        if (!empty($assigned_to)) {
            $query .= " AND o.assigned_to = ?";
            $params[] = $assigned_to;
        }
        
     $query .= " ORDER BY o.created_at DESC";

        $result = paginate($query, $params, $page, $limit);
        successResponse('Opportunities retrieved', $result);
    } catch (Exception $e) {
        logError('Opportunities API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve opportunities: ' . $e->getMessage(), 500);
    }
}

function handlePost($input) {
    try {
        $required = ['opportunity_name', 'amount', 'stage'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Validate stage
        $validStages = ['prospecting', 'qualification', 'needs_analysis', 'proposal', 'negotiation', 'closed_won', 'closed_lost'];
        if (!in_array($input['stage'], $validStages)) {
            errorResponse('Invalid stage');
        }
        
        // Validate probability (0-100)
        if (isset($input['probability']) && ($input['probability'] < 0 || $input['probability'] > 100)) {
            errorResponse('Probability must be between 0 and 100');
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        $stmt = $db->prepare("
            INSERT INTO opportunities (
                opportunity_name, account_id, contact_id, amount, stage, probability,
                close_date, description, assigned_to, created_by
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            sanitizeInput($input['opportunity_name']),
            isset($input['account_id']) && $input['account_id'] !== '' ? (int)$input['account_id'] : null,
            isset($input['contact_id']) && $input['contact_id'] !== '' ? (int)$input['contact_id'] : null,
            (float)$input['amount'],
            $input['stage'],
            isset($input['probability']) ? (int)$input['probability'] : 0,
            isset($input['close_date']) && !empty($input['close_date']) ? $input['close_date'] : null,
            sanitizeInput($input['description'] ?? ''),
            isset($input['assigned_to']) && $input['assigned_to'] !== '' ? (int)$input['assigned_to'] : null,
            (int)$currentUser['id']
        ]);
        
        $opportunityId = $db->lastInsertId();
        
        // Log activity
        logActivity('opportunity', 'created', $opportunityId, "Created opportunity: {$input['opportunity_name']}");
        
        successResponse('Opportunity created successfully', ['id' => $opportunityId]);
    } catch (Exception $e) {
        logError('Opportunities API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create opportunity: ' . $e->getMessage(), 500);
    }
}

function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Opportunity ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if opportunity exists
        $stmt = $db->prepare("SELECT id FROM opportunities WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            errorResponse('Opportunity not found', 404);
        }
        
        // Validate stage
        if (isset($input['stage'])) {
            $validStages = ['prospecting', 'qualification', 'needs_analysis', 'proposal', 'negotiation', 'closed_won', 'closed_lost'];
            if (!in_array($input['stage'], $validStages)) {
                errorResponse('Invalid stage');
            }
        }
        
        // Validate probability
        if (isset($input['probability']) && ($input['probability'] < 0 || $input['probability'] > 100)) {
            errorResponse('Probability must be between 0 and 100');
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = [
            'opportunity_name', 'account_id', 'contact_id', 'amount', 'stage',
            'probability', 'close_date', 'description', 'assigned_to'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                if (in_array($field, ['opportunity_name', 'description'])) {
                    $params[] = sanitizeInput($input[$field]);
                } elseif (in_array($field, ['account_id', 'contact_id', 'assigned_to'])) {
                    $params[] = $input[$field] !== '' ? (int)$input[$field] : null;
                } elseif ($field === 'amount') {
                    $params[] = (float)$input[$field];
                } elseif ($field === 'probability') {
                    $params[] = (int)$input[$field];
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
        
        $query = "UPDATE opportunities SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        // Log activity
        logActivity('opportunity', 'updated', $id, "Updated opportunity information");
        
        successResponse('Opportunity updated successfully');
    } catch (Exception $e) {
        logError('Opportunities API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update opportunity: ' . $e->getMessage(), 500);
    }
}

function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Opportunity ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if opportunity exists
    $stmt = $db->prepare("SELECT opportunity_name FROM opportunities WHERE id = ?");
    $stmt->execute([$id]);
    $opportunity = $stmt->fetch();
    
    if (!$opportunity) {
        errorResponse('Opportunity not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM opportunities WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log activity
    logActivity('opportunity', 'deleted', null, "Deleted opportunity: {$opportunity['opportunity_name']}");
    
    successResponse('Opportunity deleted successfully');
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