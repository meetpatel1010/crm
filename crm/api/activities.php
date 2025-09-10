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
            requirePermission('activities', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('activities', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('activities', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('activities', 'delete');
            handleDelete();
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('activities API Error: ' . $e->getMessage());
    errorResponse('Internal server error', 500);
}

// Function to handle GET requests (retrieve activities)
function handleGet() {
    try {
        $db = getDB();
        
        // Check if specific activity is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT a.*, 
                       u.full_name as assigned_user,
                       creator.full_name as created_by_user,
                       c.name as contact_name,
                       l.lead_name,
                       acc.account_name,
                       opp.opportunity_name
                FROM activities a 
                LEFT JOIN users u ON a.assigned_to = u.id 
                LEFT JOIN users creator ON a.created_by = creator.id
                LEFT JOIN contacts c ON a.contact_id = c.id
                LEFT JOIN leads l ON a.lead_id = l.id
                LEFT JOIN accounts acc ON a.account_id = acc.id
                LEFT JOIN opportunities opp ON a.opportunity_id = opp.id
                WHERE a.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $activity = $stmt->fetch();
            
            if (!$activity) {
                errorResponse('Activity not found', 404);
            }
            
            successResponse('Activity retrieved', $activity);
        }
        
        // Get all activities with pagination and search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $type = isset($_GET['type']) ? $_GET['type'] : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $assigned_to = isset($_GET['assigned_to']) ? $_GET['assigned_to'] : '';
        
        $query = "
            SELECT a.*, 
                   u.full_name as assigned_user,
                   creator.full_name as created_by_user,
                   c.name as contact_name,
                   l.lead_name,
                   acc.account_name,
                   opp.opportunity_name,
                   CASE 
                       WHEN a.contact_id IS NOT NULL THEN CONCAT('Contact: ', c.name)
                       WHEN a.lead_id IS NOT NULL THEN CONCAT('Lead: ', l.lead_name)
                       WHEN a.account_id IS NOT NULL THEN CONCAT('Account: ', acc.account_name)
                       WHEN a.opportunity_id IS NOT NULL THEN CONCAT('Opportunity: ', opp.opportunity_name)
                       ELSE 'General Activity'
                   END as related_record
            FROM activities a 
            LEFT JOIN users u ON a.assigned_to = u.id 
            LEFT JOIN users creator ON a.created_by = creator.id
            LEFT JOIN contacts c ON a.contact_id = c.id
            LEFT JOIN leads l ON a.lead_id = l.id
            LEFT JOIN accounts acc ON a.account_id = acc.id
            LEFT JOIN opportunities opp ON a.opportunity_id = opp.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (a.subject LIKE ? OR a.description LIKE ? OR c.name LIKE ? OR l.lead_name LIKE ? OR acc.account_name LIKE ? OR opp.opportunity_name LIKE ?)";
            $searchTerm = "%$search%";
            $params = array_fill(0, 6, $searchTerm);
        }
        
        if (!empty($type)) {
            $query .= " AND a.activity_type = ?";
            $params[] = $type;
        }
        
        if (!empty($status)) {
            $query .= " AND a.status = ?";
            $params[] = $status;
        }
        
        if (!empty($assigned_to)) {
            $query .= " AND a.assigned_to = ?";
            $params[] = (int)$assigned_to;
        }
        
        $query .= " ORDER BY a.activity_date DESC, a.created_at DESC";
        
        $result = paginate($query, $params, $page, $limit);
        successResponse('Activities retrieved', $result);
    } catch (Exception $e) {
        logError('Activities API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve activities: ' . $e->getMessage(), 500);
    }
}

// Function to handle POST requests (create new activity)
function handlePost($input) {
    try {
        $required = ['activity_type', 'subject', 'activity_date'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Validate activity type
        $validTypes = ['call', 'email', 'meeting', 'task', 'note'];
        if (!in_array($input['activity_type'], $validTypes)) {
            errorResponse('Invalid activity type');
        }
        
        // Validate status
        $validStatuses = ['planned', 'completed', 'cancelled'];
        if (isset($input['status']) && !in_array($input['status'], $validStatuses)) {
            errorResponse('Invalid status');
        }
        
        // Validate priority
        $validPriorities = ['low', 'medium', 'high'];
        if (isset($input['priority']) && !in_array($input['priority'], $validPriorities)) {
            errorResponse('Invalid priority');
        }
        
        // Validate activity date
        if (!validateDateTime($input['activity_date'])) {
            errorResponse('Invalid activity date format');
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        $stmt = $db->prepare("
            INSERT INTO activities (
                activity_type, subject, description, activity_date, duration, 
                status, priority, contact_id, lead_id, account_id, opportunity_id, 
                assigned_to, created_by
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $input['activity_type'],
            sanitizeInput($input['subject']),
            sanitizeInput($input['description'] ?? ''),
            $input['activity_date'],
            isset($input['duration']) && $input['duration'] !== '' ? (int)$input['duration'] : null,
            $input['status'] ?? 'planned',
            $input['priority'] ?? 'medium',
            !empty($input['contact_id']) ? (int)$input['contact_id'] : null,
            !empty($input['lead_id']) ? (int)$input['lead_id'] : null,
            !empty($input['account_id']) ? (int)$input['account_id'] : null,
            !empty($input['opportunity_id']) ? (int)$input['opportunity_id'] : null,
            !empty($input['assigned_to']) ? (int)$input['assigned_to'] : (int)$currentUser['id'],
            (int)$currentUser['id']
        ]);
        
        $activityId = $db->lastInsertId();
        
        successResponse('Activity created successfully', ['id' => $activityId]);
    } catch (Exception $e) {
        logError('Activities API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create activity: ' . $e->getMessage(), 500);
    }
}

// Function to handle PUT requests (update existing activity)
function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Activity ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if activity exists
        $stmt = $db->prepare("SELECT id FROM activities WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            errorResponse('Activity not found', 404);
        }
        
        // Validate activity type if provided
        if (isset($input['activity_type'])) {
            $validTypes = ['call', 'email', 'meeting', 'task', 'note'];
            if (!in_array($input['activity_type'], $validTypes)) {
                errorResponse('Invalid activity type');
            }
        }
        
        // Validate status if provided
        if (isset($input['status'])) {
            $validStatuses = ['planned', 'completed', 'cancelled'];
            if (!in_array($input['status'], $validStatuses)) {
                errorResponse('Invalid status');
            }
        }
        
        // Validate priority if provided
        if (isset($input['priority'])) {
            $validPriorities = ['low', 'medium', 'high'];
            if (!in_array($input['priority'], $validPriorities)) {
                errorResponse('Invalid priority');
            }
        }
        
        // Validate activity date if provided
        if (isset($input['activity_date']) && !validateDateTime($input['activity_date'])) {
            errorResponse('Invalid activity date format');
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = [
            'activity_type', 'subject', 'description', 'activity_date', 'duration',
            'status', 'priority', 'contact_id', 'lead_id', 'account_id', 
            'opportunity_id', 'assigned_to'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                if (in_array($field, ['subject', 'description'])) {
                    $params[] = sanitizeInput($input[$field]);
                } elseif ($field === 'duration') {
                    $params[] = $input[$field] !== '' ? (int)$input[$field] : null;
                } elseif (in_array($field, ['contact_id', 'lead_id', 'account_id', 'opportunity_id', 'assigned_to'])) {
                    $params[] = !empty($input[$field]) ? (int)$input[$field] : null;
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
        
        $query = "UPDATE activities SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        successResponse('Activity updated successfully');
    } catch (Exception $e) {
        logError('Activities API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update activity: ' . $e->getMessage(), 500);
    }
}

// Function to handle DELETE requests (delete activity)
function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Activity ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if activity exists
    $stmt = $db->prepare("SELECT subject FROM activities WHERE id = ?");
    $stmt->execute([$id]);
    $activity = $stmt->fetch();
    
    if (!$activity) {
        errorResponse('Activity not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM activities WHERE id = ?");
    $stmt->execute([$id]);
    
    successResponse('Activity deleted successfully');
}

// Helper function to validate datetime
function validateDateTime($datetime) {
    $d = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
    if (!$d) {
        $d = DateTime::createFromFormat('Y-m-d\TH:i', $datetime);
    }
    return $d && $d->format('Y-m-d H:i:s') == $datetime || 
           $d && $d->format('Y-m-d\TH:i') == $datetime;
}
?>