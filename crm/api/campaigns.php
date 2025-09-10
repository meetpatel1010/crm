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
            requirePermission('campaigns', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('campaigns', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('campaigns', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('campaigns', 'delete');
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
    logError('Campaigns API Error: ' . $e->getMessage());
    errorResponse('Internal server error: ' . $e->getMessage(), 500);
}

function handleGet() {
    try {
        $db = getDB();
        
        // Check if specific campaign is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT c.*, u.full_name as assigned_user, creator.full_name as created_by_user,
                    COUNT(DISTINCT cm.id) as total_members,
                    COUNT(DISTINCT cr.id) as total_responses
                FROM campaigns c
                LEFT JOIN users u ON c.assigned_to = u.id
                LEFT JOIN users creator ON c.created_by = creator.id
                LEFT JOIN campaign_members cm ON c.id = cm.campaign_id
                LEFT JOIN campaign_responses cr ON c.id = cr.campaign_id
                WHERE c.id = ?
                GROUP BY c.id
            ");
            $stmt->execute([$_GET['id']]);
            $campaign = $stmt->fetch();
            
            if (!$campaign) {
                errorResponse('Campaign not found', 404);
            }
            
            // Get campaign members
            $stmt = $db->prepare("
                SELECT cm.*, 
                    COALESCE(con.name, l.lead_name) as member_name,
                    COALESCE(con.email, l.email) as email,
                    COALESCE(con.phone, l.phone) as phone
                FROM campaign_members cm
                LEFT JOIN contacts con ON cm.contact_id = con.id
                LEFT JOIN leads l ON cm.lead_id = l.id
                WHERE cm.campaign_id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $campaign['members'] = $stmt->fetchAll();
            
            // Get campaign responses
            $stmt = $db->prepare("
                SELECT cr.*, 
                    COALESCE(con.name, l.lead_name) as respondent_name
                FROM campaign_responses cr
                LEFT JOIN contacts con ON cr.contact_id = con.id
                LEFT JOIN leads l ON cr.lead_id = l.id
                WHERE cr.campaign_id = ?
                ORDER BY cr.response_date DESC
            ");
            $stmt->execute([$_GET['id']]);
            $campaign['responses'] = $stmt->fetchAll();
            
            successResponse('Campaign retrieved', $campaign);
        }
        
        // Get all campaigns with pagination and search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $type = isset($_GET['type']) ? $_GET['type'] : '';
        
        $query = "
            SELECT c.*, u.full_name as assigned_user, creator.full_name as created_by_user,
                COUNT(DISTINCT cm.id) as total_members,
                COUNT(DISTINCT cr.id) as total_responses
            FROM campaigns c
            LEFT JOIN users u ON c.assigned_to = u.id
            LEFT JOIN users creator ON c.created_by = creator.id
            LEFT JOIN campaign_members cm ON c.id = cm.campaign_id
            LEFT JOIN campaign_responses cr ON c.id = cr.campaign_id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (c.campaign_name LIKE ? OR c.campaign_code LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($status)) {
            $query .= " AND c.status = ?";
            $params[] = $status;
        }
        
        if (!empty($type)) {
            $query .= " AND c.campaign_type = ?";
            $params[] = $type;
        }
        
        $query .= " GROUP BY c.id ORDER BY c.created_at DESC";

        $result = paginate($query, $params, $page, $limit);
        successResponse('Campaigns retrieved', $result);
    } catch (Exception $e) {
        logError('Campaigns API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve campaigns: ' . $e->getMessage(), 500);
    }
}

function handlePost($input) {
    try {
        $required = ['campaign_name', 'campaign_type'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Validate campaign type
        $validTypes = ['email', 'social_media', 'advertisement', 'webinar', 'event', 'other'];
        if (!in_array($input['campaign_type'], $validTypes)) {
            errorResponse('Invalid campaign type');
        }
        
        // Validate status
        if (isset($input['status'])) {
            $validStatuses = ['planning', 'active', 'paused', 'completed', 'cancelled'];
            if (!in_array($input['status'], $validStatuses)) {
                errorResponse('Invalid status');
            }
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        // Generate campaign code if not provided
        $campaignCode = isset($input['campaign_code']) ? $input['campaign_code'] : generateCampaignCode();
        
        $stmt = $db->prepare("
            INSERT INTO campaigns (
                campaign_name, campaign_code, campaign_type, status, start_date, end_date,
                budget, expected_response, expected_revenue, target_audience, description,
                notes, assigned_to, created_by
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            sanitizeInput($input['campaign_name']),
            $campaignCode,
            $input['campaign_type'],
            $input['status'] ?? 'planning',
            isset($input['start_date']) && !empty($input['start_date']) ? $input['start_date'] : null,
            isset($input['end_date']) && !empty($input['end_date']) ? $input['end_date'] : null,
            isset($input['budget']) ? (float)$input['budget'] : null,
            isset($input['expected_response']) ? (int)$input['expected_response'] : null,
            isset($input['expected_revenue']) ? (float)$input['expected_revenue'] : null,
            sanitizeInput($input['target_audience'] ?? ''),
            sanitizeInput($input['description'] ?? ''),
            sanitizeInput($input['notes'] ?? ''),
            isset($input['assigned_to']) && $input['assigned_to'] !== '' ? (int)$input['assigned_to'] : null,
            (int)$currentUser['id']
        ]);
        
        $campaignId = $db->lastInsertId();
        
        // Add members if provided
        if (isset($input['members']) && is_array($input['members'])) {
            addCampaignMembers($campaignId, $input['members']);
        }
        
        // Log activity
        logActivity('campaign', 'created', $campaignId, "Created campaign: {$input['campaign_name']}");
        
        successResponse('Campaign created successfully', ['id' => $campaignId]);
    } catch (Exception $e) {
        logError('Campaigns API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create campaign: ' . $e->getMessage(), 500);
    }
}

function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Campaign ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if campaign exists
        $stmt = $db->prepare("SELECT id, campaign_name FROM campaigns WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            errorResponse('Campaign not found', 404);
        }
        
        // Validate campaign type
        if (isset($input['campaign_type'])) {
            $validTypes = ['email', 'social_media', 'advertisement', 'webinar', 'event', 'other'];
            if (!in_array($input['campaign_type'], $validTypes)) {
                errorResponse('Invalid campaign type');
            }
        }
        
        // Validate status
        if (isset($input['status'])) {
            $validStatuses = ['planning', 'active', 'paused', 'completed', 'cancelled'];
            if (!in_array($input['status'], $validStatuses)) {
                errorResponse('Invalid status');
            }
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = [
            'campaign_name', 'campaign_code', 'campaign_type', 'status', 'start_date', 
            'end_date', 'budget', 'expected_response', 'expected_revenue', 'actual_response',
            'actual_revenue', 'target_audience', 'description', 'notes', 'assigned_to', 'progress'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                if (in_array($field, ['campaign_name', 'campaign_code', 'target_audience', 'description', 'notes'])) {
                    $params[] = sanitizeInput($input[$field]);
                } elseif (in_array($field, ['assigned_to'])) {
                    $params[] = $input[$field] !== '' ? (int)$input[$field] : null;
                } elseif (in_array($field, ['budget', 'expected_revenue', 'actual_revenue'])) {
                    $params[] = (float)$input[$field];
                } elseif (in_array($field, ['expected_response', 'actual_response', 'progress'])) {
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
        
        $query = "UPDATE campaigns SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        // Update members if provided
        if (isset($input['members']) && is_array($input['members'])) {
            // First remove existing members
            $stmt = $db->prepare("DELETE FROM campaign_members WHERE campaign_id = ?");
            $stmt->execute([$id]);
            
            // Add new members
            addCampaignMembers($id, $input['members']);
        }
        
        // Log activity
        logActivity('campaign', 'updated', $id, "Updated campaign information");
        
        successResponse('Campaign updated successfully');
    } catch (Exception $e) {
        logError('Campaigns API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update campaign: ' . $e->getMessage(), 500);
    }
}

function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Campaign ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if campaign exists
    $stmt = $db->prepare("SELECT campaign_name FROM campaigns WHERE id = ?");
    $stmt->execute([$id]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        errorResponse('Campaign not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM campaigns WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log activity
    logActivity('campaign', 'deleted', null, "Deleted campaign: {$campaign['campaign_name']}");
    
    successResponse('Campaign deleted successfully');
}

function addCampaignMembers($campaignId, $members) {
    $db = getDB();
    
    foreach ($members as $member) {
        $stmt = $db->prepare("
            INSERT INTO campaign_members (campaign_id, contact_id, lead_id, status)
            VALUES (?, ?, ?, ?)
        ");
        
        $contactId = isset($member['contact_id']) && $member['contact_id'] !== '' ? (int)$member['contact_id'] : null;
        $leadId = isset($member['lead_id']) && $member['lead_id'] !== '' ? (int)$member['lead_id'] : null;
        $status = $member['status'] ?? 'sent';
        
        $stmt->execute([$campaignId, $contactId, $leadId, $status]);
    }
}

function generateCampaignCode() {
    return 'CMP-' . date('Ymd') . '-' . substr(strtoupper(uniqid()), -6);
}

// Activity logging function
function logActivity($type, $action, $recordId, $description) {
    try {
        $db = getDB();
        $currentUser = getCurrentUser();
        
        $stmt = $db->prepare("
            INSERT INTO activities (activity_type, subject, description, activity_date, status, assigned_to, created_by) 
            VALUES ('note', ?, ?, NOW(), 'completed', ?, ?)
        ");
        
        $stmt->execute([
            ucfirst($action) . ' ' . $type,
            $description,
            $currentUser['id'],
            $currentUser['id']
        ]);
    } catch (Exception $e) {
        // Log the error but don't fail the main operation
        logError('Activity logging failed: ' . $e->getMessage());
    }
}
?>