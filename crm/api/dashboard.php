<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once '../config/database.php';
    
    // // Check if utilities file exists
    // if (file_exists('../config/utilities.php')) {
    //     require_once '../config/utilities.php';
    // }

    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Content-Type');

    // Define helper functions if they don't exist
    if (!function_exists('successResponse')) {
        function successResponse($message, $data = null) {
            $response = ['success' => true, 'message' => $message];
            if ($data !== null) {
                $response['data'] = $data;
            }
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
    }

    if (!function_exists('errorResponse')) {
        function errorResponse($message, $code = 400) {
            http_response_code($code);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }
    }

    if (!function_exists('logError')) {
        function logError($message) {
            $logDir = dirname(__FILE__) . '/../logs/';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, $logDir . 'error.log');
        }
    }

    // Check if required functions exist
    if (!function_exists('getDB')) {
        errorResponse('Database configuration error: getDB function not found', 500);
    }

    if (!function_exists('requireLogin')) {
        errorResponse('Authentication configuration error: requireLogin function not found', 500);
    }

    requireLogin();

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }
    
    $db = getDB();
    $dashboard = getDashboardData($db);
    
    successResponse('Dashboard data retrieved', $dashboard);
    
} catch (Exception $e) {
    logError('Dashboard API Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' at line ' . $e->getLine());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Internal server error',
        'debug' => [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
    exit;
}

function getDashboardData($db) {
    $data = [];
    
    try {
        // Get summary statistics
        $data['stats'] = getDashboardStats($db);
        
        // Get recent activities
        $data['recent_activities'] = getRecentActivities($db);
        
        // Get sales performance data for chart
        $data['sales_performance'] = getSalesPerformance($db);
        
        // Get lead sources data for chart
        $data['lead_sources'] = getLeadSources($db);
        
        // Get top opportunities (only if opportunities table exists)
        $data['top_opportunities'] = getTopOpportunities($db);
        
        // Get team performance
        $data['team_performance'] = getTeamPerformance($db);
        
        return $data;
    } catch (Exception $e) {
        logError('Dashboard data error: ' . $e->getMessage());
        throw $e;
    }
}

function getDashboardStats($db) {
    $stats = [];
    
    try {
        // Total contacts
        $stmt = $db->query("SELECT COUNT(*) as total FROM contacts WHERE status = 'active'");
        $result = $stmt->fetch();
        $stats['total_contacts'] = $result ? (int)$result['total'] : 0;
        
        // Active leads
        $stmt = $db->query("SELECT COUNT(*) as total FROM leads WHERE stage NOT IN ('closed_won', 'closed_lost')");
        $result = $stmt->fetch();
        $stats['active_leads'] = $result ? (int)$result['total'] : 0;
        
        // Monthly revenue (current month) - check if opportunities table exists
        $monthly_revenue = 0;
        try {
            $stmt = $db->query("
                SELECT COALESCE(SUM(o.amount), 0) as revenue 
                FROM opportunities o 
                WHERE o.stage = 'closed_won' 
                AND MONTH(o.updated_at) = MONTH(CURRENT_DATE()) 
                AND YEAR(o.updated_at) = YEAR(CURRENT_DATE())
            ");
            $result = $stmt->fetch();
            $monthly_revenue = $result ? (float)$result['revenue'] : 0;
        } catch (Exception $e) {
            // Opportunities table might not exist, use leads value instead
            $stmt = $db->query("
                SELECT COALESCE(SUM(l.value), 0) as revenue 
                FROM leads l 
                WHERE l.stage = 'closed_won' 
                AND MONTH(l.updated_at) = MONTH(CURRENT_DATE()) 
                AND YEAR(l.updated_at) = YEAR(CURRENT_DATE())
            ");
            $result = $stmt->fetch();
            $monthly_revenue = $result ? (float)$result['revenue'] : 0;
        }
        $stats['monthly_revenue'] = $monthly_revenue;
        
        // Goal achievement (mock calculation - you can customize this)
        $monthlyTarget = 100000; // Set your monthly target
        $achievement = $monthly_revenue > 0 ? min(100, round(($monthly_revenue / $monthlyTarget) * 100)) : 0;
        $stats['goal_achievement'] = $achievement;
        
        // Growth rates (compared to previous month)
        $stats['growth_rates'] = getGrowthRates($db);
        
        return $stats;
    } catch (Exception $e) {
        logError('Dashboard stats error: ' . $e->getMessage());
        // Return default values on error
        return [
            'total_contacts' => 0,
            'active_leads' => 0,
            'monthly_revenue' => 0,
            'goal_achievement' => 0,
            'growth_rates' => ['contacts' => 0, 'leads' => 0]
        ];
    }
}

function getGrowthRates($db) {
    $growth = [];
    
    try {
        // Contacts growth
        $stmt = $db->query("
            SELECT 
                COUNT(CASE WHEN MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE()) THEN 1 END) as current_month,
                COUNT(CASE WHEN MONTH(created_at) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) AND YEAR(created_at) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH) THEN 1 END) as previous_month
            FROM contacts
        ");
        $contactData = $stmt->fetch();
        $growth['contacts'] = calculateGrowthRate(
            $contactData ? (int)$contactData['current_month'] : 0, 
            $contactData ? (int)$contactData['previous_month'] : 0
        );
        
        // Leads growth
        $stmt = $db->query("
            SELECT 
                COUNT(CASE WHEN MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE()) THEN 1 END) as current_month,
                COUNT(CASE WHEN MONTH(created_at) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) AND YEAR(created_at) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH) THEN 1 END) as previous_month
            FROM leads
        ");
        $leadData = $stmt->fetch();
        $growth['leads'] = calculateGrowthRate(
            $leadData ? (int)$leadData['current_month'] : 0, 
            $leadData ? (int)$leadData['previous_month'] : 0
        );
        
        return $growth;
    } catch (Exception $e) {
        logError('Growth rates error: ' . $e->getMessage());
        return ['contacts' => 0, 'leads' => 0];
    }
}

function calculateGrowthRate($current, $previous) {
    if ($previous == 0) {
        return $current > 0 ? 100 : 0;
    }
    return round((($current - $previous) / $previous) * 100, 1);
}

function getRecentActivities($db) {
    try {
        $stmt = $db->prepare("
            SELECT a.*, u.full_name as assigned_user,
                   CASE 
                       WHEN a.contact_id IS NOT NULL THEN CONCAT('Contact: ', COALESCE(c.name, 'Unknown'))
                       WHEN a.lead_id IS NOT NULL THEN CONCAT('Lead: ', COALESCE(l.lead_name, 'Unknown'))
                       WHEN a.account_id IS NOT NULL THEN CONCAT('Account: ', COALESCE(acc.account_name, 'Unknown'))
                       WHEN a.opportunity_id IS NOT NULL THEN CONCAT('Opportunity: ', COALESCE(o.opportunity_name, 'Unknown'))
                       ELSE 'General Activity'
                   END as related_record
            FROM activities a
            LEFT JOIN users u ON a.assigned_to = u.id
            LEFT JOIN contacts c ON a.contact_id = c.id
            LEFT JOIN leads l ON a.lead_id = l.id
            LEFT JOIN accounts acc ON a.account_id = acc.id
            LEFT JOIN opportunities o ON a.opportunity_id = o.id
            ORDER BY a.created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        
        return $stmt->fetchAll() ?: [];
    } catch (Exception $e) {
        logError('Recent activities error: ' . $e->getMessage());
        return [];
    }
}

function getSalesPerformance($db) {
    try {
        // Try opportunities table first
        $stmt = $db->query("
            SELECT 
                DATE_FORMAT(updated_at, '%Y-%m') as month,
                COALESCE(SUM(amount), 0) as revenue,
                COUNT(*) as deals_closed
            FROM opportunities 
            WHERE stage = 'closed_won' 
            AND updated_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(updated_at, '%Y-%m')
            ORDER BY month
        ");
        
        $data = $stmt->fetchAll();
    } catch (Exception $e) {
        // Fall back to leads table
        try {
            $stmt = $db->query("
                SELECT 
                    DATE_FORMAT(updated_at, '%Y-%m') as month,
                    COALESCE(SUM(value), 0) as revenue,
                    COUNT(*) as deals_closed
                FROM leads 
                WHERE stage = 'closed_won' 
                AND updated_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(updated_at, '%Y-%m')
                ORDER BY month
            ");
            
            $data = $stmt->fetchAll();
        } catch (Exception $e2) {
            logError('Sales performance error: ' . $e2->getMessage());
            $data = [];
        }
    }
    
    // Fill in missing months with zero values
    $result = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $monthName = date('M Y', strtotime("-$i months"));
        
        $found = false;
        foreach ($data as $row) {
            if ($row['month'] === $month) {
                $result[] = [
                    'month' => $monthName,
                    'revenue' => (float)$row['revenue'],
                    'deals' => (int)$row['deals_closed']
                ];
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $result[] = [
                'month' => $monthName,
                'revenue' => 0,
                'deals' => 0
            ];
        }
    }
    
    return $result;
}

function getLeadSources($db) {
    try {
        $stmt = $db->query("
            SELECT source, COUNT(*) as count, COALESCE(SUM(value), 0) as total_value
            FROM leads 
            WHERE created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 3 MONTH)
            GROUP BY source
            ORDER BY count DESC
        ");
        
        return $stmt->fetchAll() ?: [];
    } catch (Exception $e) {
        logError('Lead sources error: ' . $e->getMessage());
        return [];
    }
}

function getTopOpportunities($db) {
    try {
        $stmt = $db->prepare("
            SELECT o.*, a.account_name, u.full_name as assigned_user
            FROM opportunities o
            LEFT JOIN accounts a ON o.account_id = a.id
            LEFT JOIN users u ON o.assigned_to = u.id
            WHERE o.stage NOT IN ('closed_won', 'closed_lost')
            ORDER BY o.amount DESC
            LIMIT 5
        ");
        $stmt->execute();
        
        return $stmt->fetchAll() ?: [];
    } catch (Exception $e) {
        // Opportunities table might not exist, use leads instead
        try {
            $stmt = $db->prepare("
                SELECT l.*, l.lead_name as opportunity_name, l.value as amount, 
                       l.company as account_name, u.full_name as assigned_user
                FROM leads l
                LEFT JOIN users u ON l.assigned_to = u.id
                WHERE l.stage NOT IN ('closed_won', 'closed_lost')
                ORDER BY l.value DESC
                LIMIT 5
            ");
            $stmt->execute();
            
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e2) {
            logError('Top opportunities error: ' . $e2->getMessage());
            return [];
        }
    }
}

function getTeamPerformance($db) {
    try {
        $stmt = $db->query("
            SELECT 
                u.full_name,
                COUNT(DISTINCT c.id) as contacts_managed,
                COUNT(DISTINCT l.id) as leads_managed,
                COALESCE(SUM(COALESCE(o.amount, l.value)), 0) as total_opportunities,
                COUNT(DISTINCT CASE WHEN COALESCE(o.stage, l.stage) = 'closed_won' THEN COALESCE(o.id, l.id) END) as deals_won
            FROM users u
            LEFT JOIN contacts c ON u.id = c.assigned_to
            LEFT JOIN leads l ON u.id = l.assigned_to
            LEFT JOIN opportunities o ON u.id = o.assigned_to
            WHERE u.role IN ('manager', 'user', 'agent')
            GROUP BY u.id, u.full_name
            ORDER BY total_opportunities DESC
        ");
        
        return $stmt->fetchAll() ?: [];
    } catch (Exception $e) {
        logError('Team performance error: ' . $e->getMessage());
        return [];
    }
}
?>