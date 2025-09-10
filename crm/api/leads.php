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
            requirePermission('leads', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('leads', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('leads', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('leads', 'delete');
            handleDelete();
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('leads API Error: ' . $e->getMessage());
    errorResponse('Internal server error', 500);
}

// Function to handle GET requests (retrive leads)
function handleGet() {
    try {
        $db = getDB();
        
        // Check if specific lead is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT l.*, u.full_name as assigned_user 
                FROM leads l 
                LEFT JOIN users u ON l.assigned_to = u.id 
                WHERE l.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $lead = $stmt->fetch();
            
            if (!$lead) {
                errorResponse('Lead not found', 404);
            }
            
            successResponse('Lead retrieved', $lead);
        }
        
        // Get statistics if requested
        if (isset($_GET['stats'])) {
            $stats = getLeadStats($db);
            successResponse('Lead statistics retrieved', $stats);
        }
        
        // Get all leads with pagination and filters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $stage = isset($_GET['stage']) ? $_GET['stage'] : '';
        $source = isset($_GET['source']) ? $_GET['source'] : '';
        
        $query = "
            SELECT l.*, u.full_name as assigned_user,
                   creator.full_name as created_by_user
            FROM leads l 
            LEFT JOIN users u ON l.assigned_to = u.id 
            LEFT JOIN users creator ON l.created_by = creator.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (l.lead_name LIKE ? OR l.company LIKE ? OR l.contact_person LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($stage)) {
            $query .= " AND l.stage = ?";
            $params[] = $stage;
        }
        
        if (!empty($source)) {
            $query .= " AND l.source = ?";
            $params[] = $source;
        }
        
        $query .= " ORDER BY l.created_at DESC";
        
        $result = paginate($query, $params, $page, $limit);
        successResponse('Leads retrieved', $result);
    } catch (Exception $e) {
        logError('Leads API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve leads: ' . $e->getMessage(), 500);
    }
}

// Function to handle POST requests (Create a new Lead)
function handlePost($input) {
    try {
        $required = ['lead_name'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        if (isset($input['email']) && !empty($input['email']) && !validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        $stmt = $db->prepare("
            INSERT INTO leads (lead_name, company, contact_person, email, phone, source, value, stage, priority, assigned_to, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            sanitizeInput($input['lead_name']),
            sanitizeInput($input['company'] ?? ''),
            sanitizeInput($input['contact_person'] ?? ''),
            $input['email'] ?? null,
            sanitizeInput($input['phone'] ?? ''),
            $input['source'] ?? 'website',
            $input['value'] ?? 0.00,
            $input['stage'] ?? 'new',
            $input['priority'] ?? 'medium',
            isset($input['assigned_to']) && $input['assigned_to'] !== '' ? (int)$input['assigned_to'] : null,
            (int)$currentUser['id']
        ]);
        
        $leadId = $db->lastInsertId();
        
        // Log activity
        logLeadActivity('lead', 'created', $leadId, "Created lead: {$input['lead_name']}");
        
        successResponse('Lead created successfully', ['id' => $leadId]);
    } catch (Exception $e) {
        logError('Leads API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create lead: ' . $e->getMessage(), 500);
    }
}

// Function to handle PUT requests (Update an existing Lead)
function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Lead ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if lead exists
        $stmt = $db->prepare("SELECT id, stage FROM leads WHERE id = ?");
        $stmt->execute([$id]);
        $currentLead = $stmt->fetch();
        
        if (!$currentLead) {
            errorResponse('Lead not found', 404);
        }
        
        if (isset($input['email']) && !empty($input['email']) && !validateEmail($input['email'])) {
            errorResponse('Invalid email format');
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = ['lead_name', 'company', 'contact_person', 'email', 'phone', 'source', 'value', 'stage', 'priority', 'assigned_to'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
        $updateFields[] = "$field = ?";
        $params[] = in_array($field, ['lead_name', 'company', 'contact_person', 'phone']) 
            ? sanitizeInput($input[$field]) 
            : (in_array($field, ['assigned_to']) && $input[$field] !== '' ? (int)$input[$field] : $input[$field]);
            }
        }
        
        if (empty($updateFields)) {
            errorResponse('No fields to update');
        }
        
        $updateFields[] = "updated_at = NOW()";
        $params[] = $id;
        
        $query = "UPDATE leads SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        // Log stage change if applicable
        if (isset($input['stage']) && $input['stage'] !== $currentLead['stage']) {
            logLeadActivity('lead', 'stage_changed', $id, "Stage changed from {$currentLead['stage']} to {$input['stage']}");
        } else {
            logLeadActivity('lead', 'updated', $id, "Updated lead information");
        }
        
        successResponse('Lead updated successfully');
    } catch (Exception $e) {
        logError('Leads API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update lead: ' . $e->getMessage(), 500);
    }
}


// Function to handle DELETE requests (Delete a Lead)
function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Lead ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if lead exists
    $stmt = $db->prepare("SELECT lead_name FROM leads WHERE id = ?");
    $stmt->execute([$id]);
    $lead = $stmt->fetch();
    
    if (!$lead) {
        errorResponse('Lead not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM leads WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log activity
    logLeadActivity('lead', 'deleted', null, "Deleted lead: {$lead['lead_name']}");
    
    successResponse('Lead deleted successfully');
}

// Function to get lead Statistics
function getLeadStats($db) {
    $stats = [];
    
    // Total leads
    $stmt = $db->query("SELECT COUNT(*) as total FROM leads");
    $stats['total_leads'] = $stmt->fetch()['total'];
    
    // Leads by stage
    $stmt = $db->query("SELECT stage, COUNT(*) as count FROM leads GROUP BY stage");
    $stats['by_stage'] = $stmt->fetchAll();
    
    // Leads by source
    $stmt = $db->query("SELECT source, COUNT(*) as count FROM leads GROUP BY source");
    $stats['by_source'] = $stmt->fetchAll();
    
    // Total value
    $stmt = $db->query("SELECT SUM(value) as total_value FROM leads WHERE stage NOT IN ('closed_lost')");
    $stats['total_value'] = $stmt->fetch()['total_value'] ?? 0;
    
    // Conversion rate
    $stmt = $db->query("SELECT COUNT(*) as won FROM leads WHERE stage = 'closed_won'");
    $won = $stmt->fetch()['won'];
    $stats['conversion_rate'] = $stats['total_leads'] > 0 ? round(($won / $stats['total_leads']) * 100, 2) : 0;
    
    return $stats;
}

function logLeadActivity($type, $action, $recordId, $description) {
    $db = getDB();
    $currentUser = getCurrentUser();
    
    $stmt = $db->prepare("
        INSERT INTO activities (activity_type, subject, description, activity_date, status, lead_id, assigned_to, created_by) 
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