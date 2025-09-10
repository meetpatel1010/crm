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
            requirePermission('reports', 'view');
            handleGet();
            break;
        case 'POST':
            requirePermission('reports', 'create');
            handlePost($input);
            break;
        case 'PUT':
            requirePermission('reports', 'edit');
            handlePut($input);
            break;
        case 'DELETE':
            requirePermission('reports', 'delete');
            handleDelete();
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    logError('Reports API Error: ' . $e->getMessage());
    errorResponse('Internal server error: ' . $e->getMessage(), 500);
}

// Function to handle GET requests
function handleGet() {
    try {
        $db = getDB();
        $action = $_GET['action'] ?? '';
        
        // Handle different actions
        switch ($action) {
            case 'quick_charts':
                handleQuickCharts();
                return;
            case 'view':
            case 'run':
                handleRunReport($_GET['id'] ?? null);
                return;
        }
        
        // Check if specific report is requested
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("
                SELECT r.*, u.full_name as created_by_user 
                FROM reports r 
                LEFT JOIN users u ON r.created_by = u.id 
                WHERE r.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $report = $stmt->fetch();
            
            if (!$report) {
                errorResponse('Report not found', 404);
            }
            
            successResponse('Report retrieved', $report);
        }
        
        // Get all reports with pagination and search
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $type = isset($_GET['type']) ? $_GET['type'] : '';
        
        $query = "
            SELECT r.*, u.full_name as created_by_user
            FROM reports r 
            LEFT JOIN users u ON r.created_by = u.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (r.report_name LIKE ? OR r.description LIKE ? OR r.report_type LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($type)) {
            $query .= " AND r.report_type = ?";
            $params[] = $type;
        }
        
        $query .= " ORDER BY r.created_at DESC";
        
        $result = paginate($query, $params, $page, $limit);
        
        // Add stats to result
        $result['stats'] = getReportStats();
        
        successResponse('Reports retrieved', $result);
    } catch (Exception $e) {
        logError('Reports API GET Error: ' . $e->getMessage());
        errorResponse('Failed to retrieve reports: ' . $e->getMessage(), 500);
    }
}

// Function to handle POST requests
function handlePost($input) {
    try {
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'generate':
                handleRunReport($_GET['id'] ?? null);
                return;
            case 'run':
                handleRunReport($_GET['id'] ?? null);
                return;
            case 'quick':
                handleQuickReport($_GET['type'] ?? '');
                return;
        }
        
        // Create new report
        $required = ['report_name', 'report_type'];
        $missing = validateRequired($required, $input);
        
        if (!empty($missing)) {
            errorResponse('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Validate report type
        $validTypes = ['sales', 'leads', 'activities', 'contacts', 'opportunities', 'accounts', 'performance', 'custom'];
        if (!in_array($input['report_type'], $validTypes)) {
            errorResponse('Invalid report type');
        }
        
        $db = getDB();
        $currentUser = getCurrentUser();
        
        $stmt = $db->prepare("
            INSERT INTO reports (
                report_name, report_type, date_range, date_from, date_to, 
                assigned_to, status_filter, description, schedule_type, status, created_by
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            sanitizeInput($input['report_name']),
            $input['report_type'],
            $input['date_range'] ?? 'last_30_days',
            $input['date_from'] ?? null,
            $input['date_to'] ?? null,
            isset($input['assigned_to']) && $input['assigned_to'] !== '' ? (int)$input['assigned_to'] : null,
            sanitizeInput($input['status_filter'] ?? ''),
            sanitizeInput($input['description'] ?? ''),
            $input['schedule_type'] ?? 'manual',
            $input['status'] ?? 'active',
            (int)$currentUser['id']
        ]);
        
        $reportId = $db->lastInsertId();
        
        successResponse('Report created successfully', ['id' => $reportId]);
    } catch (Exception $e) {
        logError('Reports API POST Error: ' . $e->getMessage());
        errorResponse('Failed to create report: ' . $e->getMessage(), 500);
    }
}

// Function to handle PUT requests
function handlePut($input) {
    try {
        if (!isset($_GET['id'])) {
            errorResponse('Report ID required');
        }
        
        $id = (int)$_GET['id'];
        $db = getDB();
        
        // Check if report exists
        $stmt = $db->prepare("SELECT id FROM reports WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            errorResponse('Report not found', 404);
        }
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = [
            'report_name', 'report_type', 'date_range', 'date_from', 'date_to',
            'assigned_to', 'status_filter', 'description', 'schedule_type', 'status'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                if (in_array($field, ['report_name', 'description', 'status_filter'])) {
                    $params[] = sanitizeInput($input[$field]);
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
        
        $query = "UPDATE reports SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        successResponse('Report updated successfully');
    } catch (Exception $e) {
        logError('Reports API PUT Error: ' . $e->getMessage());
        errorResponse('Failed to update report: ' . $e->getMessage(), 500);
    }
}

// Function to handle DELETE requests
function handleDelete() {
    if (!isset($_GET['id'])) {
        errorResponse('Report ID required');
    }
    
    $id = (int)$_GET['id'];
    $db = getDB();
    
    // Check if report exists
    $stmt = $db->prepare("SELECT report_name FROM reports WHERE id = ?");
    $stmt->execute([$id]);
    $report = $stmt->fetch();
    
    if (!$report) {
        errorResponse('Report not found', 404);
    }
    
    $stmt = $db->prepare("DELETE FROM reports WHERE id = ?");
    $stmt->execute([$id]);
    
    successResponse('Report deleted successfully');
}

// Generate/Run Report
function handleRunReport($reportId) {
    if (!$reportId) {
        errorResponse('Report ID required');
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM reports WHERE id = ?");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();
    
    if (!$report) {
        errorResponse('Report not found', 404);
    }
    
    // Generate report data based on type
    $reportData = generateReportData($report);
    
    // Update last run time
    $updateStmt = $db->prepare("UPDATE reports SET last_run_at = NOW(), run_count = run_count + 1 WHERE id = ?");
    $updateStmt->execute([$reportId]);
    
    successResponse('Report generated successfully', $reportData);
}

// Generate Report Data
function generateReportData($report) {
    $db = getDB();
    $reportData = [
        'report_name' => $report['report_name'],
        'report_type' => $report['report_type'],
        'date_from' => $report['date_from'],
        'date_to' => $report['date_to'],
        'created_by_user' => getCurrentUser()['full_name'],
        'data' => [],
        'summary' => [],
        'chart_data' => null,
        'total_records' => 0
    ];
    
    // Set date range if not specified
    if (!$report['date_from'] || !$report['date_to']) {
        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime('-30 days'));
        
        switch ($report['date_range']) {
            case 'last_7_days':
                $dateFrom = date('Y-m-d', strtotime('-7 days'));
                break;
            case 'last_90_days':
                $dateFrom = date('Y-m-d', strtotime('-90 days'));
                break;
            case 'this_month':
                $dateFrom = date('Y-m-01');
                break;
            case 'last_month':
                $dateFrom = date('Y-m-01', strtotime('first day of last month'));
                $dateTo = date('Y-m-t', strtotime('last day of last month'));
                break;
        }
        
        $reportData['date_from'] = $report['date_from'] ?: $dateFrom;
        $reportData['date_to'] = $report['date_to'] ?: $dateTo;
    }
    
    switch ($report['report_type']) {
        case 'sales':
            return generateSalesReport($reportData, $report);
        case 'leads':
            return generateLeadsReport($reportData, $report);
        case 'activities':
            return generateActivitiesReport($reportData, $report);
        case 'contacts':
            return generateContactsReport($reportData, $report);
        case 'opportunities':
            return generateOpportunitiesReport($reportData, $report);
        case 'accounts':
            return generateAccountsReport($reportData, $report);
        case 'performance':
            return generatePerformanceReport($reportData, $report);
        default:
            return $reportData;
    }
}

// Generate Sales Report
function generateSalesReport($reportData, $report) {
    $db = getDB();
    
    // Get sales data from opportunities
    $query = "
        SELECT
            o.opportunity_name,
            o.amount,
            o.close_date,
            o.stage,
            a.account_name,
            u.full_name as assigned_user,
            DATE_FORMAT(o.close_date, '%Y-%m') as month_year
        FROM opportunities o
        LEFT JOIN accounts a ON o.account_id = a.id
        LEFT JOIN users u ON o.assigned_to = u.id
        WHERE o.stage IN ('closed_won') 
        AND o.close_date BETWEEN ? AND ?
    ";
    
    $params = [$reportData['date_from'], $reportData['date_to']];
    
    if ($report['assigned_to']) {
        $query .= " AND o.assigned_to = ?";
        $params[] = $report['assigned_to'];
    }
    
    $query .= " ORDER BY o.close_date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    
    // Calculate summary
    $totalRevenue = array_sum(array_column($data, 'amount'));
    $avgDealSize = count($data) > 0 ? $totalRevenue / count($data) : 0;
    
    $reportData['summary'] = [
        'total_revenue' => number_format($totalRevenue, 2),
        'total_deals' => count($data),
        'average_deal_size' => number_format($avgDealSize, 2)
    ];
    
    // Generate chart data
    $monthlyData = [];
    foreach ($data as $row) {
        $month = $row['month_year'];
        if (!isset($monthlyData[$month])) {
            $monthlyData[$month] = 0;
        }
        $monthlyData[$month] += $row['amount'];
    }
    
    $reportData['chart_data'] = [
        'labels' => array_keys($monthlyData),
        'datasets' => [[
            'label' => 'Revenue',
            'data' => array_values($monthlyData),
            'backgroundColor' => '#435ebe'
        ]]
    ];
    
    return $reportData;
}

// Generate Leads Report
function generateLeadsReport($reportData, $report) {
    $db = getDB();
    
    $query = "
        SELECT 
            l.lead_name,
            l.company,
            l.source,
            l.value,
            l.stage,
            l.priority,
            u.full_name as assigned_user,
            l.created_at
        FROM leads l
        LEFT JOIN users u ON l.assigned_to = u.id
        WHERE DATE(l.created_at) BETWEEN ? AND ?
    ";
    
    $params = [$reportData['date_from'], $reportData['date_to']];
    
    if ($report['assigned_to']) {
        $query .= " AND l.assigned_to = ?";
        $params[] = $report['assigned_to'];
    }
    
    $query .= " ORDER BY l.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    
    // Calculate summary
    $totalValue = array_sum(array_column($data, 'value'));
    $stageDistribution = [];
    
    foreach ($data as $row) {
        $stage = $row['stage'];
        if (!isset($stageDistribution[$stage])) {
            $stageDistribution[$stage] = 0;
        }
        $stageDistribution[$stage]++;
    }
    
    $reportData['summary'] = [
        'total_leads' => count($data),
        'total_value' => number_format($totalValue, 2),
        'qualified_leads' => $stageDistribution['qualified'] ?? 0,
        'conversion_rate' => count($data) > 0 ? round(($stageDistribution['closed_won'] ?? 0) / count($data) * 100, 2) . '%' : '0%'
    ];
    
    // Generate chart data for lead sources
    $sourceDistribution = [];
    foreach ($data as $row) {
        $source = $row['source'];
        if (!isset($sourceDistribution[$source])) {
            $sourceDistribution[$source] = 0;
        }
        $sourceDistribution[$source]++;
    }
    
    $reportData['chart_data'] = [
        'labels' => array_keys($sourceDistribution),
        'datasets' => [[
            'data' => array_values($sourceDistribution),
            'backgroundColor' => ['#435ebe', '#198754', '#ffc107', '#dc3545', '#0dcaf0']
        ]]
    ];
    
    return $reportData;
}

// Generate Activities Report
function generateActivitiesReport($reportData, $report) {
    $db = getDB();
    
    $query = "
        SELECT 
            a.activity_type,
            a.subject,
            a.status,
            a.priority,
            a.activity_date,
            c.name as contact_name,
            u.full_name as assigned_user,
            a.created_at
        FROM activities a
        LEFT JOIN contacts c ON a.contact_id = c.id
        LEFT JOIN users u ON a.assigned_to = u.id
        WHERE DATE(a.activity_date) BETWEEN ? AND ?
    ";
    
    $params = [$reportData['date_from'], $reportData['date_to']];
    
    if ($report['assigned_to']) {
        $query .= " AND a.assigned_to = ?";
        $params[] = $report['assigned_to'];
    }
    
    $query .= " ORDER BY a.activity_date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    
    // Calculate summary
    $statusDistribution = [];
    $typeDistribution = [];
    
    foreach ($data as $row) {
        $status = $row['status'];
        $type = $row['activity_type'];
        
        if (!isset($statusDistribution[$status])) {
            $statusDistribution[$status] = 0;
        }
        $statusDistribution[$status]++;
        
        if (!isset($typeDistribution[$type])) {
            $typeDistribution[$type] = 0;
        }
        $typeDistribution[$type]++;
    }
    
    $reportData['summary'] = [
        'total_activities' => count($data),
        'completed_activities' => $statusDistribution['completed'] ?? 0,
        'planned_activities' => $statusDistribution['planned'] ?? 0,
        'completion_rate' => count($data) > 0 ? round(($statusDistribution['completed'] ?? 0) / count($data) * 100, 2) . '%' : '0%'
    ];
    
    return $reportData;
}

// Generate other report types (simplified versions)
function generateContactsReport($reportData, $report) {
    $db = getDB();
    
    $query = "
        SELECT name, company, email, status, created_at
        FROM contacts 
        WHERE DATE(created_at) BETWEEN ? AND ?
        ORDER BY created_at DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$reportData['date_from'], $reportData['date_to']]);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    $reportData['summary'] = ['total_contacts' => count($data)];
    
    return $reportData;
}

function generateOpportunitiesReport($reportData, $report) {
    $db = getDB();
    
    $query = "
        SELECT o.opportunity_name, o.amount, o.stage, o.probability,
               a.account_name, o.close_date
        FROM opportunities o
        LEFT JOIN accounts a ON o.account_id = a.id
        WHERE DATE(o.created_at) BETWEEN ? AND ?
        ORDER BY o.amount DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$reportData['date_from'], $reportData['date_to']]);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    $reportData['summary'] = [
        'total_opportunities' => count($data),
        'total_value' => number_format(array_sum(array_column($data, 'amount')), 2)
    ];
    
    return $reportData;
}

function generateAccountsReport($reportData, $report) {
    $db = getDB();
    
    $query = "
        SELECT account_name, account_type, industry, status, created_at
        FROM accounts 
        WHERE DATE(created_at) BETWEEN ? AND ?
        ORDER BY created_at DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$reportData['date_from'], $reportData['date_to']]);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    $reportData['summary'] = ['total_accounts' => count($data)];
    
    return $reportData;
}

function generatePerformanceReport($reportData, $report) {
    $db = getDB();
    
    // This would be a comprehensive performance report
    // For now, just return basic user performance data
    $query = "
        SELECT 
            u.full_name as user_name,
            COUNT(DISTINCT l.id) as leads_created,
            COUNT(DISTINCT o.id) as opportunities_created,
            COUNT(DISTINCT a.id) as activities_completed
        FROM users u
        LEFT JOIN leads l ON u.id = l.created_by AND DATE(l.created_at) BETWEEN ? AND ?
        LEFT JOIN opportunities o ON u.id = o.created_by AND DATE(o.created_at) BETWEEN ? AND ?
        LEFT JOIN activities a ON u.id = a.created_by AND a.status = 'completed' AND DATE(a.activity_date) BETWEEN ? AND ?
        WHERE u.status = 'active'
        GROUP BY u.id, u.full_name
        ORDER BY leads_created DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $reportData['date_from'], $reportData['date_to'],
        $reportData['date_from'], $reportData['date_to'],
        $reportData['date_from'], $reportData['date_to']
    ]);
    $data = $stmt->fetchAll();
    
    $reportData['data'] = $data;
    $reportData['total_records'] = count($data);
    $reportData['summary'] = ['total_users' => count($data)];
    
    return $reportData;
}

// Handle Quick Charts for Dashboard
function handleQuickCharts() {
    $db = getDB();
    
    // Sales chart data (last 6 months)
    $salesQuery = "
        SELECT 
            DATE_FORMAT(close_date, '%Y-%m') as month,
            SUM(amount) as revenue
        FROM opportunities 
        WHERE stage = 'closed_won' 
        AND close_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(close_date, '%Y-%m')
        ORDER BY month ASC
    ";
    
    $stmt = $db->prepare($salesQuery);
    $stmt->execute();
    $salesData = $stmt->fetchAll();
    
    $salesChart = [
        'labels' => array_column($salesData, 'month'),
        'data' => array_column($salesData, 'revenue')
    ];
    
    // Leads chart data (by source)
    $leadsQuery = "
        SELECT 
            source,
            COUNT(*) as count
        FROM leads 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY source
        ORDER BY count DESC
    ";
    
    $stmt = $db->prepare($leadsQuery);
    $stmt->execute();
    $leadsData = $stmt->fetchAll();
    
    $leadsChart = [
        'labels' => array_column($leadsData, 'source'),
        'data' => array_column($leadsData, 'count')
    ];
    
    successResponse('Quick charts data retrieved', [
        'sales_chart' => $salesChart,
        'leads_chart' => $leadsChart
    ]);
}

// Handle Quick Report Generation
function handleQuickReport($type) {
    $db = getDB();
    $dateFrom = date('Y-m-d', strtotime('-30 days'));
    $dateTo = date('Y-m-d');
    
    switch ($type) {
        case 'sales':
            $query = "
                SELECT 
                    o.opportunity_name,
                    o.amount,
                    o.close_date,
                    a.account_name
                FROM opportunities o
                LEFT JOIN accounts a ON o.account_id = a.id
                WHERE o.stage = 'closed_won' 
                AND o.close_date BETWEEN ? AND ?
                ORDER BY o.close_date DESC
            ";
            break;
            
        case 'leads':
            $query = "
                SELECT 
                    lead_name,
                    company,
                    source,
                    value,
                    stage,
                    created_at
                FROM leads 
                WHERE DATE(created_at) BETWEEN ? AND ?
                ORDER BY created_at DESC
            ";
            break;
            
        default:
            errorResponse('Invalid quick report type');
            return;
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute([$dateFrom, $dateTo]);
    $data = $stmt->fetchAll();
    
    successResponse('Quick report generated', [
        'type' => $type,
        'date_range' => "$dateFrom to $dateTo",
        'total_records' => count($data),
        'data' => $data
    ]);
}

// Get Report Statistics
function getReportStats() {
    $db = getDB();
    
    // Total reports
    $stmt = $db->query("SELECT COUNT(*) as total FROM reports");
    $totalReports = $stmt->fetch()['total'];
    
    // Active reports
    $stmt = $db->query("SELECT COUNT(*) as active FROM reports WHERE status = 'active'");
    $activeReports = $stmt->fetch()['active'];
    
    // Reports run this week
    $stmt = $db->query("
        SELECT COUNT(*) as weekly 
        FROM reports 
        WHERE last_run_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)
    ");
    $weeklyReports = $stmt->fetch()['weekly'];
    
    // Total report views (run count)
    $stmt = $db->query("SELECT SUM(run_count) as views FROM reports");
    $reportViews = $stmt->fetch()['views'] ?? 0;
    
    return [
        'total_reports' => $totalReports,
        'active_reports' => $activeReports,
        'weekly_reports' => $weeklyReports,
        'report_views' => $reportViews
    ];
}
?>