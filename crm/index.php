<?php
require_once 'config/database.php';
requireLogin();
$currentUser = getCurrentUser();

// Get allowed modules for current user
$allowedModules = getUserAllowedModules();

// Fetch users for assigned_to dropdown (only if user has access)
$users = [];
if (in_array('users', $allowedModules) || checkPermission('users', 'view')) {
    try {
        $db = getDB();
        $stmtUsers = $db->query("SELECT id, full_name FROM users ORDER BY full_name ASC");
        $users = $stmtUsers->fetchAll();
    } catch (Exception $e) {
        $users = [];
    }
}

// Define all available modules with their details
$moduleDetails = [
    'dashboard' => ['icon' => 'bi-grid-fill', 'label' => 'Dashboard'],
    'users' => ['icon' => 'bi-people-fill', 'label' => 'Users'],
    'contacts' => ['icon' => 'bi-person-fill', 'label' => 'Contacts'],
    'leads' => ['icon' => 'bi-collection-fill', 'label' => 'Leads'],
    'accounts' => ['icon' => 'bi-building', 'label' => 'Accounts'],
    'opportunities' => ['icon' => 'bi-graph-up', 'label' => 'Opportunities'],
    'activities' => ['icon' => 'bi-calendar-event', 'label' => 'Activities'],
    'campaigns' => ['icon' => 'bi-megaphone', 'label' => 'Campaigns'],
    'reports' => ['icon' => 'bi-bar-chart', 'label' => 'Reports'],
    'settings' => ['icon' => 'bi-gear', 'label' => 'Settings']
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM Dashboard - Mazer Admin</title>
    
    <link rel="shortcut icon" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACEAAAAiCAYAAADRcLDBAAAEs2lUWHRYTUw6Y29tLmFkb2JlLnhtcAAAAAAAPD94cGFja2V0IGJlZ2luPSLvu78iIGlkPSJXNU0wTXBDZWhpSHpyZVN6TlRjemtjOWQiPz4KPHg6eG1wbWV0YSB4bWxuczp4PSJhZG9iZTpuczptZXRhLyIgeDp4bXB0az0iWE1QIENvcmUgNS41LjAiPgogPHJkZjpSREYgeG1sbnM6cmRmPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5LzAyLzIyLXJkZi1zeW50YXgtbnMjIj4KICA8cmRmOkRlc2NyaXB0aW9uIHJkZjphYm91dD0iIgogICAgeG1sbnM6ZXhpZj0iaHR0cDovL25zLmFkb2JlLmNvbS9leGlmLzEuMC8iCiAgICB4bWxuczp0aWZmPSJodHRwOi8vbnMuYWRvYmUuY29tL3RpZmYvMS4wLyIKICAgIHhtbG5zOnBob3Rvc2hvcD0iaHR0cDovL25zLmFkb2JlLmNvbS9waG90b3Nob3AvMS4wLyIKICAgIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIKICAgIHhtbG5zOnhtcE1NPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvbW0vIgogICAgeG1sbnM6c3RFdnQ9Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9zVHlwZS9SZXNvdXJjZUV2ZW50IyIKICAgZXhpZjpQaXhlbFhEaW1lbnNpb249IjMzIgogICBleGlmOlBpeGVsWURpbWVuc2lvbj0iMzQiCiAgIGV4aWY6Q29sb3JTcGFjZT0iMSIKICAgdGlmZjpJbWFnZVdpZHRoPSIzMyIKICAgdGlmZjpJbWFnZUxlbmd0aD0iMzQiCiAgIHRpZmY6UmVzb2x1dGlvblVuaXQ9IjIiCiAgIHRpZmY6WFJlc29sdXRpb249Ijk2LjAiCiAgIHRpZmY6WVJlc29sdXRpb249Ijk2LjAiCiAgIHBob3Rvc2hvcDpDb2xvck1vZGU9IjMiCiAgIHBob3Rvc2hvcDpJQ0NQcm9maWxlPSJzUkdCIElFQzYxOTY2LTIuMSIKICAgeG1wOk1vZGlmeURhdGU9IjIwMjItMDMtMzFUMTA6NTA6MjMrMDI6MDAiCiAgIHhtcDpNZXRhZGF0YURhdGU9IjIwMjItMDMtMzFUMTA6NTA6MjMrMDI6MDAiPgogICA8eG1wTU06SGlzdG9yeT4KICAgIDxyZGY6U2VxPgogICAgIDxyZGY6bGkKICAgICAgc3RFdnQ6YWN0aW9uPSJwcm9kdWNlZCIKICAgICAgc3RFdnQ6c29mdHdhcmVBZ2VudD0iQWZmaW5pdHkgRGVzaWduZXIgMS4xMC4xIgogICAgICBzdEV2dDp3aGVuPSIyMDIyLTAzLTMxVDEwOjUwOjIzKzAyOjAwIi8+CiAgICA8L3JkZjpTZXE+CiAgIDwveG1wTU06SGlzdG9yeT4KICA8L3JkZjpEZXNjcmlwdGlvbj4KIDwvcmRmOlJERj4KPC94OnhtcG1ldGE+Cjw/eHBhY2tldCBlbmQ9InIiPz5V57uAAAABgmlDQ1BzUkdCIElFQzYxOTY2LTIuMQAAKJF1kc8rRFEUxz9maORHo1hYKC9hISNGTWwsRn4VFmOUX5uZZ36oeTOv954kW2WrKLHxa8FfwFZZK0WkZClrYoOe87ypmWTO7dzzud97z+nec8ETzaiaWd4NWtYyIiNhZWZ2TvE946WZSjqoj6mmPjE1HKWkfdxR5sSbgFOr9Ll/rXoxYapQVik8oOqGJTwqPL5i6Q5vCzeo6dii8KlwpyEXFL519LjLLw6nXP5y2IhGBsFTJ6ykijhexGra0ITl5bRqmWU1fx/nJTWJ7PSUxBbxJkwijBBGYYwhBgnRQ7/MIQIE6ZIVJfK7f/MnyUmuKrPOKgZLpEhj0SnqslRPSEyKnpCRYdXp/9++msneoFu9JgwVT7b91ga+LfjetO3PQ9v+PgLvI1xkC/m5A+h7F32zoLXug38dzi4LWnwHzjeg8UGPGbFfySvuSSbh9QRqZ6H+Gqrm3Z7l9zm+h+iafNUV7O5Bu5z3L/wAdthn7QIme0YAAAAJcEhZcwAADsQAAA7EAZUrDhsAAAJTSURBVFiF7Zi9axRBGIefEw2IdxFBRQsLWUTBaywSK4ubdSGVIY1Y6HZql8ZKCGIqwX/AYLmCgVQKfiDn7jZeEQMWfsSAHAiKqPiB5mIgELWYOW5vzc3O7niHhT/YZvY37/swM/vOzJbIqVq9uQ04CYwCI8AhYAlYAB4Dc7HnrOSJWcoJcBS4ARzQ2F4BZ2LPmTeNuykHwEWgkQGAet9QfiMZjUSt3hwD7psGTWgs9pwH1hC1enMYeA7sKwDxBqjGnvNdZzKZjqmCAKh+U1kmEwi3IEBbIsugnY5avTkEtIAtFhBrQCX2nLVehqyRqFoCAAwBh3WGLAhbgCRIYYinwLolwLqKUwwi9pxV4KUlxKKKUwxC6ZElRCPLYAJxGfhSEOCz6m8HEXvOB2CyIMSk6m8HoXQTmMkJcA2YNTHm3congOvATo3tE3A29pxbpnFzQSiQPcB55IFmFNgFfEQeahaAGZMpsIJIAZWAHcDX2HN+2cT6r39GxmvC9aPNwH5gO1BOPFuBVWAZue0vA9+A12EgjPadnhCuH1WAE8ivYAQ4ohKaagV4gvxi5oG7YSA2vApsCOH60WngKrA3R9IsvQUuhIGY00K4flQG7gHH/mLytB4C42EgfrQb0mV7us8AAMeBS8mGNMR4nwHamtBB7B4QRNdaS0M8GxDEog7iyoAguvJ0QYSBuAOcAt71Kfl7wA8DcTvZ2KtOlJEr+ByyQtqqhTyHTIeB+ONeqi3brh+VgIN0fohUgWGggizZFTplu12yW8iy/YLOGWMpDMTPXnl+Az9vj2HERYqPAAAAAElFTkSuQmCC" type="image/png">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
    
    <style>
    .password-input-group {
        position: relative;
    }
    .password-toggle {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #6c757d;
    }
    .permissions-section {
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        overflow: hidden;
    }
    .permission-header, .permission-row {
        display: flex;
        align-items: center;
        padding: 0.75rem;
        border-bottom: 1px solid #dee2e6;
    }
    .permission-header {
        background-color: #f8f9fa;
        font-weight: 600;
    }
    .permission-row:last-child {
        border-bottom: none;
    }
    .module-name {
        flex: 1;
        display: flex;
        align-items: center;
    }
    .module-icon {
        margin-right: 0.5rem;
    }
    .permission-checkboxes {
        display: flex;
        width: 300px;
    }
    .permission-item {
        flex: 1;
        text-align: center;
    }
    .permission-module {
        padding: 0.5rem;
        background-color: #f8f9fa;
        border-radius: 0.25rem;
        margin-bottom: 0.5rem;
    }
    </style>
</head>

<body>

   

        <!-- Loading Overlay -->
    <div id="loading-overlay" style="display: none;">
        <div class="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>
    

    <div id="app">
        <!-- Sidebar -->
        <div id="sidebar">
            <div class="sidebar-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="logo">
                        <h4 class="text-white mb-0 bi bi-diagram-3">    CRM Pro</h4>
                    </div>
                    <div class="theme-toggle d-flex gap-2 align-items-center">
                        <i class="bi bi-sun"></i>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="toggle-dark">
                        </div>
                        <i class="bi bi-moon"></i>
                    </div>
                </div>
            </div>

            <!-- <li class="sidebar-item">
                        <a href="#" class="sidebar-link" onclick="showSection('opportunities')">
                            <i class="bi bi-graph-up"></i>
                            <span>Opportunities</span>
                        </a>
                    </li> -->


                    <div class="sidebar-menu">
                                <ul class="menu">
                                    <li class="sidebar-title">Menu</li>
                                    
                                    <?php foreach ($allowedModules as $module): ?>
                                        <?php if (isset($moduleDetails[$module])): ?>
                                            <li class="sidebar-item <?php echo $module === 'dashboard' ? 'active' : ''; ?>">
                                                <a href="#" class="sidebar-link" onclick="showSection('<?php echo $module; ?>',event)">
                                                    <i class="bi <?php echo $moduleDetails[$module]['icon']; ?>"></i>
                                                    <span><?php echo $moduleDetails[$module]['label']; ?></span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                    </div>
        </div>

        <!-- Main Content -->
        <div id="main">
            <!-- Header -->
            <div class="header d-flex justify-content-between align-items-center">
                <h1 class="page-heading" id="page-title">Dashboard</h1>
                
                <div class="d-flex align-items-center ms-auto">
                    <!-- Create Button -->
                    <div class="dropdown me-3">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-plus-circle"></i> Create
                        </button>
                        <ul class="dropdown-menu">
                            <?php if (checkPermission('contacts', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openContactModal()"><i class="bi bi-person-fill"></i> Add Contact</a></li>
                            <?php endif; ?>
                            <?php if (checkPermission('leads', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openLeadModal()"><i class="bi bi-collection-fill"></i> Add Lead</a></li>
                            <?php endif; ?>
                            <?php if (checkPermission('accounts', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openAccountModal()"><i class="bi bi-building"></i> Add Account</a></li>
                            <?php endif; ?>
                            <?php if (checkpermission('opportunities' , 'create')): ?>
                            <li><a class="dropdown-item" onclick="openOpportunityModal()"><i class="bi bi-graph-up"></i> Add Opportunity</a></li>
                            <?php endif; ?>
                            <?php if (checkPermission('activities', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openActivityModal()"><i class="bi bi-calendar-event"></i> Add Activity</a></li>
                            <?php endif; ?>
                            <?php if (checkPermission('users', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openUserModal()"><i class="bi bi-people-fill"></i> Add User</a></li>
                            <?php endif; ?>
                            <?php if (checkPermission('campaigns', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openCampaignModal()"><i class="bi bi-megaphone"></i> Add Campaign</a></li>
                            <?php endif; ?>
                            <?php if (checkPermission('reports', 'create')): ?>
                            <li><a class="dropdown-item" onclick="openReportModal()"><i class="bi bi-bar-chart"></i> Add Report</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- User Dropdown -->
                    <div class="user-dropdown d-flex align-items-center">
                        <span class="me-2">Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#"><i class="bi bi-person"></i> Profile</a></li>
                                <li><a class="dropdown-item" href="#"><i class="bi bi-gear"></i> Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <!-- Dashboard Section -->
                <?php if (in_array('dashboard', $allowedModules)): ?>
                <div id="dashboard-section" class="content-section fade-in">
                    <!-- Stats Cards -->
                    <div class="row mb-4" id="stats-cards">
                        <!-- Stats will be loaded via AJAX -->
                    </div>

                    <!-- Charts Row -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="chart-container">
                                <h5 class="chart-title">Sales Performance</h5>
                                <canvas id="salesChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="chart-container">
                                <h5 class="chart-title">Lead Sources</h5>
                                <canvas id="leadChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities -->
                    <div class="chart-container mt-4">
                        <h5 class="chart-title">Recent Activities</h5>
                        <div id="recent-activities">
                            <!-- Activities will be loaded via AJAX -->
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Users Section - Only for Admin -->
                <?php if (in_array('users', $allowedModules)): ?>
                <div id="users-section" class="content-section" style="display: none;">
                    <div class="table-container">
                        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h5 class="table-title mb-0">Users Management</h5>
                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                <input type="text" class="form-control" placeholder="Search users..." id="users-search" style="width: 300px;">
                                <?php if (checkPermission('users', 'create')): ?>
                                <button class="btn btn-primary" onclick="openUserModal()">
                                    <i class="bi bi-plus"></i> Add User
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="users-table">
                                    <!-- Users will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>
                        <div id="users-pagination" class="d-flex justify-content-between align-items-center p-3">
                            <!-- Pagination will be loaded via AJAX -->
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Contacts Section -->
                <?php if (in_array('contacts', $allowedModules)): ?>
                <div id="contacts-section" class="content-section" style="display: none;">
                    <div class="table-container">
                        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h5 class="table-title mb-0">Contacts Management</h5>
                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                <input type="text" class="form-control" placeholder="Search contacts..." id="contacts-search" style="width: 300px;">
                                <?php if (checkPermission('contacts', 'create')): ?>
                                <button class="btn btn-primary" onclick="openContactModal()">
                                    <i class="bi bi-plus"></i> Add Contact
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Company</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="contacts-table">
                                    <!-- Contacts will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>
                        <div id="contacts-pagination" class="d-flex justify-content-between align-items-center p-3">
                            <!-- Pagination will be loaded via AJAX -->
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                
                 <!-- Leads Section -->
                                  <?php if (in_array('leads', $allowedModules)): ?>
                
                                <div id="leads-section" class="content-section" style="display: none;">
                                    <div class="table-container">
                                        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                            <h5 class="table-title mb-0">Leads Management</h5>
                                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                                <input type="text" class="form-control" placeholder="Search leads..." id="leads-search" style="width: 300px;">
                                                <?php if (checkPermission('leads', 'create')): ?>
                                                <select class="form-select" id="leads-stage-filter" style="width: 150px;">
                                                    <option value="">All Stages</option>
                                                    <option value="new">New</option>
                                                    <option value="contacted">Contacted</option>
                                                    <option value="qualified">Qualified</option>
                                                    <option value="proposal">Proposal</option>
                                                    <option value="negotiation">Negotiation</option>
                                                    <option value="closed_won">Closed Won</option>
                                                    <option value="closed_lost">Closed Lost</option>
                                                </select>
                                                <button class="btn btn-primary" onclick="openLeadModal()">
                                                    <i class="bi bi-plus"></i> Add Lead
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Lead Name</th>
                                                        <th>Company</th>
                                                        <th>Source</th>
                                                        <th>Value</th>
                                                        <th>Stage</th>
                                                        <th>Assigned To</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="leads-table">
                                                    <!-- Leads will be loaded via AJAX -->
                                                </tbody>
                                            </table>
                                        </div>
                                        <div id="leads-pagination" class="d-flex justify-content-between align-items-center p-3">
                                            <!-- Pagination will be loaded via AJAX -->
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            
                  <!-- Account Section -->
                                   <?php if (in_array('accounts', $allowedModules)): ?>
                
                                <div id="accounts-section" class="content-section" style="display: none;">
                                    <div class="table-container">
                                        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                            <h5 class="table-title mb-0">Accounts Management</h5>
                                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                                <input type="text" class="form-control" placeholder="Search accounts..." id="accounts-search" style="width: 300px;">
                                                <?php if (checkPermission('accounts', 'create')): ?>
                                                <button class="btn btn-primary" onclick="openAccountModal()">
                                                    <i class="bi bi-plus"></i> Add Account
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Account Name</th>
                                                        <th>Type</th>
                                                        <th>Industry</th>
                                                        <th>Phone</th>
                                                        <th>Email</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="accounts-table">
                                                    <!-- Filled via AJAX -->
                                                </tbody>
                                            </table>
                                        </div>
                                        <div id="accounts-pagination" class="d-flex justify-content-between align-items-center p-3">
                                            <!-- Pagination will be loaded via AJAX -->
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                
                
                <!-- opportunities Section -->
                   <?php if (in_array('opportunities', $allowedModules)): ?>
<div id="opportunities-section" class="content-section" style="display: none;">
    <div class="table-container">
        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="table-title mb-0">Opportunities Management</h5>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <input type="text" class="form-control" placeholder="Search opportunities..." id="opportunities-search" style="width: 300px;">
                
               
                
                <?php if (checkPermission('opportunities', 'create')): ?>
                <select class="form-select" id="opportunities-stage-filter" style="width: 150px;">
                    <option value="">All Stages</option>
                    <option value="prospecting">Prospecting</option>
                    <option value="qualification">Qualification</option>
                    <option value="needs_analysis">Needs Analysis</option>
                    <option value="proposal">Proposal</option>
                    <option value="negotiation">Negotiation</option>
                    <option value="closed_won">Closed Won</option>
                    <option value="closed_lost">Closed Lost</option>
                </select>
                <select class="form-select" id="opportunities-assigned-filter" style="width: 150px;">
                    <option value="">All Users</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" onclick="openOpportunityModal()">
                    <i class="bi bi-plus"></i> Add Opportunity
                </button>
                <?php endif; ?>
                
                
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Opportunity Name</th>
                        <th>Account</th>
                        <th>Contact</th>
                        <th>Amount</th>
                        <th>Stage</th>
                        <th>Probability</th>
                        <th>Close Date</th>
                        <th>Assigned To</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="opportunities-table">
                    <!-- Opportunities will be loaded via AJAX -->
                </tbody>
            </table>
        </div>
        <div id="opportunities-pagination" class="d-flex justify-content-between align-items-center p-3">
            <!-- Pagination will be loaded via AJAX -->
        </div>
    </div>
</div>
<?php endif; ?>

                
                    <!-- activities Section -->
                                     <?php if (in_array('activities', $allowedModules)): ?>
                
                                <div id="activities-section" class="content-section" style="display: none;">
                    <div class="table-container">
                                        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h5 class="table-title mb-0">Activities Management</h5>
                                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                <input type="text" class="form-control" placeholder="Search activities..." id="activities-search" style="width: 250px;">
                                <?php if (checkPermission('activities', 'create')): ?>
                                <select class="form-select" id="activities-type-filter" style="width: 120px;">
                                    <option value="">All Types</option>
                                    <option value="call">Call</option>
                                    <option value="email">Email</option>
                                    <option value="meeting">Meeting</option>
                                    <option value="task">Task</option>
                                    <option value="note">Note</option>
                                </select>
                                <select class="form-select" id="activities-status-filter" style="width: 130px;">
                                    <option value="">All Status</option>
                                    <option value="planned">Planned</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                <select class="form-select" id="activities-assigned-filter" style="width: 150px;">
                                    <option value="">All Users</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary" onclick="openActivityModal()">
                                    <i class="bi bi-plus"></i> Add Activity
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Activity</th>
                                        <th>Related To</th>
                                        <th>Date & Time</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Assigned To</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="activities-table">
                                    <!-- Activities will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>
                        <div id="activities-pagination" class="d-flex justify-content-between align-items-center p-3">
                            <!-- Pagination will be loaded via AJAX -->
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                

                                        <!-- Campaigns Section -->
<?php if (in_array('campaigns', $allowedModules)): ?>
<div id="campaigns-section" class="content-section" style="display: none;">
    <div class="table-container">
        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="table-title mb-0">Campaigns Management</h5>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <input type="text" class="form-control" placeholder="Search campaigns..." id="campaigns-search" style="width: 300px;">
                <select class="form-select" id="campaigns-status-filter" style="width: 150px;">
                    <option value="">All Status</option>
                    <option value="planning">Planning</option>
                    <option value="active">Active</option>
                    <option value="paused">Paused</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <select class="form-select" id="campaigns-type-filter" style="width: 150px;">
                    <option value="">All Types</option>
                    <option value="email">Email</option>
                    <option value="social_media">Social Media</option>
                    <option value="advertisement">Advertisement</option>
                    <option value="webinar">Webinar</option>
                    <option value="event">Event</option>
                    <option value="other">Other</option>
                </select>
                <?php if (checkPermission('campaigns', 'create')): ?>
                <button class="btn btn-primary" onclick="openCampaignModal()">
                    <i class="bi bi-plus"></i> Add Campaign
                </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Campaign Name</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Budget</th>
                        <th>Members</th>
                        <th>Responses</th>
                        <th>Progress</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="campaigns-table">
                    <!-- Campaigns will be loaded via AJAX -->
                </tbody>
            </table>
        </div>
        <div id="campaigns-pagination" class="d-flex justify-content-between align-items-center p-3">
            <!-- Pagination will be loaded via AJAX -->
        </div>
    </div>
</div>
<?php endif; ?>

                          <!-- Reports Section -->
<?php if (in_array('reports', $allowedModules)): ?>
<div id="reports-section" class="content-section" style="display: none;">
    <!-- Reports Header -->
    <div class="table-container">
        <div class="table-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="table-title mb-0">Reports & Analytics</h5>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <select class="form-select" id="reports-type-filter" style="width: 200px;">
                    <option value="">All Reports</option>
                    <option value="sales">Sales Reports</option>
                    <option value="leads">Lead Reports</option>
                    <option value="activities">Activity Reports</option>
                    <option value="performance">Performance Reports</option>
                </select>
                <input type="text" class="form-control" placeholder="Search reports..." id="reports-search" style="width: 300px;">
                <?php if (checkPermission('reports', 'create')): ?>
                <button class="btn btn-primary" onclick="openReportModal()">
                    <i class="bi bi-plus"></i> Create Report
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reports Dashboard Cards -->
        <div class="row mb-4" id="reports-stats">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stats-card">
                    <div class="icon primary-bg text-white">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <div class="number" id="total-reports">0</div>
                    <div class="label">Total Reports</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stats-card">
                    <div class="icon success-bg text-white">
                        <i class="bi bi-file-earmark-bar-graph"></i>
                    </div>
                    <div class="number" id="active-reports">0</div>
                    <div class="label">Active Reports</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stats-card">
                    <div class="icon warning-bg text-white">
                        <i class="bi bi-calendar-week"></i>
                    </div>
                    <div class="number" id="weekly-reports">0</div>
                    <div class="label">This Week</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stats-card">
                    <div class="icon danger-bg text-white">
                        <i class="bi bi-eye"></i>
                    </div>
                    <div class="number" id="report-views">0</div>
                    <div class="label">Total Views</div>
                </div>
            </div>
        </div>

        <!-- Quick Reports -->
        <!-- <div class="row mb-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <h6 class="chart-title d-flex justify-content-between align-items-center">
                        Sales Performance (Last 6 Months)
                        <button class="btn btn-sm btn-outline-primary" onclick="generateQuickReport('sales')">
                            <i class="bi bi-download"></i> Export
                        </button>
                    </h6>
                    <canvas id="quickSalesChart" style="height: 300px;"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h6 class="chart-title d-flex justify-content-between align-items-center">
                        Lead Conversion Rate
                        <button class="btn btn-sm btn-outline-primary" onclick="generateQuickReport('leads')">
                            <i class="bi bi-download"></i> Export
                        </button>
                    </h6>
                    <canvas id="quickLeadsChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div> -->

        <!-- Saved Reports Table -->
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Report Name</th>
                        <th>Type</th>
                        <th>Schedule</th>
                        <th>Last Run</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="reports-table">
                    <!-- Reports will be loaded via AJAX -->
                </tbody>
            </table>
        </div>
        <div id="reports-pagination" class="d-flex justify-content-between align-items-center p-3">
            <!-- Pagination will be loaded via AJAX -->
        </div>
    </div>
</div>
<?php endif; ?>
                                
                
                                <div id="settings-section" class="content-section" style="display: none;">
                                    <h3>System Settings</h3>
                                    <p>Configuration settings coming soon...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                
                <!-- Placeholder for modules without permission -->
                <div id="no-access-section" class="content-section" style="display: none;">
                    <div class="alert alert-warning">
                        <h4><i class="bi bi-exclamation-triangle"></i> Access Denied</h4>
                        <p>You do not have permission to access this module. Please contact your administrator.</p>
                    </div>
                </div>


<!-- ---------------------------------------------------------------------------------------------------------------------------------------------------------------------     -->
           

<!-- user model -->
                 <?php if (checkPermission('users', 'view') || checkPermission('users', 'create') || checkPermission('users', 'edit')): ?>
                    <div class="modal fade" id="userModal" tabindex="-1" data-bs-backdrop="static">
                        <div class="modal-dialog modal-xl">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="userModalTitle">Add New User</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="userForm">
                                        <input type="hidden" id="user-id" name="id">
                                        
                                        <!-- Basic Information -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label">Full Name *</label>
                                                <input type="text" class="form-control" id="user-fullname" name="full_name" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Email *</label>
                                                <input type="email" class="form-control" id="user-email" name="email" required>
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label">Username *</label>
                                                <input type="text" class="form-control" id="user-username" name="username" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Password *</label>
                                                <div class="password-input-group">
                                                    <input type="password" class="form-control" id="user-password" name="password" required>
                                                    <button type="button" class="password-toggle" onclick="togglePassword('user-password')">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                </div>
                                                <small class="text-muted">Minimum 8 characters</small>
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label">Role</label>
                                                <select class="form-select" id="user-role" name="role">
                                                    <option value="user">User</option>
                                                    <option value="manager">Manager</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Department</label>
                                                <input type="text" class="form-control" id="user-department" name="department" placeholder="Sales, Marketing, etc.">
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label">Phone</label>
                                                <input type="tel" class="form-control" id="user-phone" name="phone">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" id="user-status" name="status">
                                                    <option value="active">Active</option>
                                                    <option value="inactive">Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                
                                        <!-- Permissions Section -->
                                        <div class="mb-4">
                                            <h6 class="mb-3">
                                                Module Permissions
                                                <button type="button" class="btn btn-sm btn-outline-secondary ms-2" onclick="selectAllPermissions()">
                                                    Select All
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary ms-1" onclick="clearAllPermissions()">
                                                    Clear All
                                                </button>
                                            </h6>
                                            
                                            
                                            <table class="table table-bordered align-middle text-center">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="text-start">Module</th>
                                                    <th>View</th>
                                                    <th>Create</th>
                                                    <th>Edit</th>
                                                    <th>Delete</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <!-- Dashboard -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-grid-fill text-primary me-2"></i> Dashboard
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[dashboard][view]" value="1"></td>
                                                    <td>-</td>
                                                    <td>-</td>
                                                    <td>-</td>
                                                </tr>

                                                <!-- Contacts -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-person-fill text-success me-2"></i> Contacts
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[contacts][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[contacts][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[contacts][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[contacts][delete]" value="1"></td>
                                                </tr>

                                                <!-- Leads -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-collection-fill text-warning me-2"></i> Leads
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[leads][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[leads][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[leads][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[leads][delete]" value="1"></td>
                                                </tr>

                                                <!-- Accounts -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-building text-info me-2"></i> Accounts
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[accounts][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[accounts][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[accounts][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[accounts][delete]" value="1"></td>
                                                </tr>

                                                <!-- Opportunities -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-briefcase-fill text-secondary me-2"></i> Opportunities
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[opportunities][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[opportunities][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[opportunities][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[opportunities][delete]" value="1"></td>
                                                </tr>
                                                

                                                <!-- Activities -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-calendar-event text-danger me-2"></i> Activities
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[activities][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[activities][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[activities][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[activities][delete]" value="1"></td>
                                                </tr>

                                                <!-- Campaigns -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-megaphone text-secondary me-2"></i> Campaigns
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[campaigns][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[campaigns][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[campaigns][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[campaigns][delete]" value="1"></td>
                                                </tr>

                                                <!-- Reports -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-bar-chart text-success me-2"></i> Reports
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[reports][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[reports][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[reports][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[reports][delete]" value="1"></td>
                                                </tr>

                                                <!-- Settings -->
                                                <tr>
                                                    <td class="text-start">
                                                        <i class="bi bi-gear text-warning me-2"></i> Settings
                                                    </td>
                                                    <td><input type="checkbox" name="permissions[settings][view]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[settings][create]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[settings][edit]" value="1"></td>
                                                    <td><input type="checkbox" name="permissions[settings][delete]" value="1"></td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary" onclick="saveUser()">
                                        <span class="btn-text">Save User</span>
                                        <span class="btn-loading" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                    <!-- Contact Modal -->
                      <?php if (checkPermission('contacts', 'view') || checkPermission('contacts', 'create') || checkPermission('contacts', 'edit')): ?>
                
                    <div class="modal fade" id="contactModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="contactModalTitle">Add New Contact</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="contactForm">
                                        <input type="hidden" id="contact-id" name="id">
                                        <div class="mb-3">
                                            <label class="form-label">Full Name *</label>
                                            <input type="text" class="form-control" name="name" id="contact-name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Company</label>
                                            <input type="text" class="form-control" name="company" id="contact-company">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email *</label>
                                            <input type="email" class="form-control" name="email" id="contact-email" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="tel" class="form-control" name="phone" id="contact-phone">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Address</label>
                                            <textarea class="form-control" name="address" id="contact-address" rows="3"></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status" id="contact-status">
                                                <option value="active">Active</option>
                                                <option value="pending">Pending</option>
                                                <option value="inactive">Inactive</option>
                                            </select>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary" onclick="saveContact()">
                                        <span class="btn-text">Save Contact</span>
                                        <span class="btn-loading" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                
                    <!-- Lead Modal -->
                      <?php if (checkPermission('leads', 'view') || checkPermission('leads', 'create') || checkPermission('leads', 'edit')): ?>
                
                    <div class="modal fade" id="leadModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="leadModalTitle">Add New Lead</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="leadForm">
                                        <input type="hidden" id="lead-id" name="id">
                                        <div class="mb-3">
                                            <label class="form-label">Lead Name *</label>
                                            <input type="text" class="form-control" name="lead_name" id="lead-name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Company</label>
                                            <input type="text" class="form-control" name="company" id="lead-company">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Contact Person</label>
                                            <input type="text" class="form-control" name="contact_person" id="lead-contact-person">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" id="lead-email">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="tel" class="form-control" name="phone" id="lead-phone">
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Source</label>
                                                    <select class="form-select" name="source" id="lead-source">
                                                        <option value="website">Website</option>
                                                        <option value="referral">Referral</option>
                                                        <option value="social_media">Social Media</option>
                                                        <option value="advertisement">Advertisement</option>
                                                        <option value="cold_call">Cold Call</option>
                                                        <option value="other">Other</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Value ($)</label>
                                                    <input type="number" class="form-control" name="value" id="lead-value" step="0.01">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">assigned-to</label>
                                            <select class="form-select" name="assigned_to" id="assigned_user" required>
                                                <option value="">-- Select User --</option>
                                                <?php foreach ($users as $user): ?>
                                                    <option value="<?= htmlspecialchars($user['id']) ?>">
                                                            <?= htmlspecialchars($user['full_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Stage</label>
                                                    <select class="form-select" name="stage" id="lead-stage">
                                                        <option value="new">New</option>
                                                        <option value="contacted">Contacted</option>
                                                        <option value="qualified">Qualified</option>
                                                        <option value="proposal">Proposal</option>
                                                        <option value="negotiation">Negotiation</option>
                                                        <option value="closed_won">Closed Won</option>
                                                        <option value="closed_lost">Closed Lost</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Priority</label>
                                                    <select class="form-select" name="priority" id="lead-priority">
                                                        <option value="low">Low</option>
                                                        <option value="medium">Medium</option>
                                                        <option value="high">High</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary" onclick="saveLead()">
                                        <span class="btn-text">Save Lead</span>
                                        <span class="btn-loading" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                
                    <!-- Account Modal -->
                      <?php if (checkPermission('accounts', 'view') || checkPermission('accounts', 'create') || checkPermission('accounts', 'edit')): ?>
                
                    <div class="modal fade" id="accountModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="accountModalTitle">Add New Account</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="accountForm">
                                    <input type="hidden" name="id" id="account-id">
                                    <div class="mb-3">
                                        <label class="form-label">Account Name *</label>
                                        <input type="text" class="form-control" name="account_name" id="account-name" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Account Type</label>
                                            <select class="form-select" name="account_type" id="account-type">
                                                <option value="prospect">Prospect</option>
                                                <option value="customer">Customer</option>
                                                <option value="partner">Partner</option>
                                                <option value="competitor">Competitor</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Industry</label>
                                            <input type="text" class="form-control" name="industry" id="account-industry">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="text" class="form-control" name="phone" id="account-phone">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" id="account-email">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Website</label>
                                        <input type="url" class="form-control" name="website" id="account-website">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Billing Address</label>
                                        <textarea class="form-control" name="billing_address" id="account-billing" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Shipping Address</label>
                                        <textarea class="form-control" name="shipping_address" id="account-shipping" rows="2"></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Annual Revenue</label>
                                            <input type="number" step="0.01" class="form-control" name="annual_revenue" id="account-revenue">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Employees</label>
                                            <input type="number" class="form-control" name="employees" id="account-employees">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status" id="account-status">
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Assign To</label>
                                        <select class="form-select" name="assigned_to" id="account-assigned">
                                            <option value="">-- Select User --</option>
                                            <?php foreach ($users as $user): ?>
                                                <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary" onclick="saveAccount()">
                                    <span class="btn-text">Save Account</span>
                                    <span class="btn-loading" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Opportunity Modal -->
               <?php if (checkPermission('opportunities', 'view') || checkPermission('opportunities', 'create') || checkPermission('opportunities', 'edit')): ?>
<div class="modal fade" id="opportunityModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="opportunityModalTitle">Add New Opportunity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="opportunityForm">
                    <input type="hidden" id="opportunity-id" name="id">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Opportunity Name *</label>
                            <input type="text" class="form-control" name="opportunity_name" id="opportunity-name" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Amount ($) *</label>
                            <input type="number" class="form-control" name="amount" id="opportunity-amount" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Account</label>
                            <select class="form-select" name="account_id" id="opportunity-account">
                                <option value="">-- Select Account --</option>
                                <?php
                                try {
                                    $db = getDB();
                                    $stmt = $db->query("SELECT id, account_name FROM accounts WHERE status = 'active' ORDER BY account_name ASC");
                                    $accounts = $stmt->fetchAll();
                                    foreach ($accounts as $account): ?>
                                        <option value="<?= htmlspecialchars($account['id']) ?>"><?= htmlspecialchars($account['account_name']) ?></option>
                                    <?php endforeach;
                                } catch (Exception $e) {
                                    // Handle error
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact</label>
                            <select class="form-select" name="contact_id" id="opportunity-contact">
                                <option value="">-- Select Contact --</option>
                                <?php
                                try {
                                    $stmt = $db->query("SELECT id, name FROM contacts WHERE status = 'active' ORDER BY name ASC");
                                    $contacts = $stmt->fetchAll();
                                    foreach ($contacts as $contact): ?>
                                        <option value="<?= htmlspecialchars($contact['id']) ?>"><?= htmlspecialchars($contact['name']) ?></option>
                                    <?php endforeach;
                                } catch (Exception $e) {
                                    // Handle error
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Stage *</label>
                            <select class="form-select" name="stage" id="opportunity-stage" required>
                                <option value="prospecting">Prospecting</option>
                                <option value="qualification">Qualification</option>
                                <option value="needs_analysis">Needs Analysis</option>
                                <option value="proposal">Proposal</option>
                                <option value="negotiation">Negotiation</option>
                                <option value="closed_won">Closed Won</option>
                                <option value="closed_lost">Closed Lost</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Probability (%)</label>
                            <input type="number" class="form-control" name="probability" id="opportunity-probability" min="0" max="100" value="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Close Date</label>
                            <input type="date" class="form-control" name="close_date" id="opportunity-close-date">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="opportunity-description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assigned To</label>
                        <select class="form-select" name="assigned_to" id="opportunity-assigned">
                            <option value="">-- Select User --</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveOpportunity()">
                    <span class="btn-text">Save Opportunity</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
                
                <!-- Activity Modal -->
                  <?php if (checkPermission('activities', 'view') || checkPermission('activities', 'create') || checkPermission('activities', 'edit')): ?>
                
                <div class="modal fade" id="activityModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="activityModalTitle">Add New Activity</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="activityForm">
                                    <input type="hidden" name="id" id="activity-id">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Activity Type *</label>
                                            <select class="form-select" name="activity_type" id="activity-type" required>
                                                <option value="">-- Select Type --</option>
                                                <option value="call">Call</option>
                                                <option value="email">Email</option>
                                                <option value="meeting">Meeting</option>
                                                <option value="task">Task</option>
                                                <option value="note">Note</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Priority</label>
                                            <select class="form-select" name="priority" id="activity-priority">
                                                <option value="low">Low</option>
                                                <option value="medium" selected>Medium</option>
                                                <option value="high">High</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Subject *</label>
                                        <input type="text" class="form-control" name="subject" id="activity-subject" required placeholder="Enter activity subject">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea class="form-control" name="description" id="activity-description" rows="3" placeholder="Enter activity description..."></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Date *</label>
                                            <input type="date" class="form-control" name="activity_date" id="activity-date" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Time *</label>
                                            <input type="time" class="form-control" name="activity_time" id="activity-time" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Duration (minutes)</label>
                                            <input type="number" class="form-control" name="duration" id="activity-duration" min="1" placeholder="e.g., 30">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status" id="activity-status">
                                                <option value="planned" selected>Planned</option>
                                                <option value="completed">Completed</option>
                                                <option value="cancelled">Cancelled</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <!-- Related Records Section -->
                                    <div class="mb-3">
                                        <label class="form-label">Related To (Optional)</label>
                                        <div class="row">
                                            <div class="col-md-6 mb-2">
                                                <select class="form-select" name="contact_id" id="activity-contact">
                                                    <option value="">-- Select Contact --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <select class="form-select" name="lead_id" id="activity-lead">
                                                    <option value="">-- Select Lead --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <select class="form-select" name="account_id" id="activity-account">
                                                    <option value="">-- Select Account --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <select class="form-select" name="opportunity_id" id="activity-opportunity">
                                                    <option value="">-- Select Opportunity --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <small class="text-muted">Select one related record (Contact, Lead, Account, or Opportunity)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Assigned To</label>
                                        <select class="form-select" name="assigned_to" id="activity-assigned">
                                            <option value="">-- Select User --</option>
                                            <?php foreach ($users as $user): ?>
                                                <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" onclick="saveActivity()">
                                    <span class="btn-text">Save Activity</span>
                                    <span class="btn-loading" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php endif; ?>
            </div>
        </div>
    </div>

   
        <!-- campain modal -->
<!-- Campaign Modal -->
<?php if (checkPermission('campaigns', 'view') || checkPermission('campaigns', 'create') || checkPermission('campaigns', 'edit')): ?>
<div class="modal fade" id="campaignModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="campaignModalTitle">Add New Campaign</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="campaignForm">
                    <input type="hidden" id="campaign-id" name="id">
                    
                    <!-- Basic Information -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <label class="form-label">Campaign Name *</label>
                            <input type="text" class="form-control" name="campaign_name" id="campaign-name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campaign Code</label>
                            <input type="text" class="form-control" name="campaign_code" id="campaign-code">
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Campaign Type *</label>
                            <select class="form-select" name="campaign_type" id="campaign-type" required>
                                <option value="">-- Select Type --</option>
                                <option value="email">Email</option>
                                <option value="social_media">Social Media</option>
                                <option value="advertisement">Advertisement</option>
                                <option value="webinar">Webinar</option>
                                <option value="event">Event</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="campaign-status">
                                <option value="planning">Planning</option>
                                <option value="active">Active</option>
                                <option value="paused">Paused</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Progress (%)</label>
                            <input type="number" class="form-control" name="progress" id="campaign-progress" min="0" max="100">
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" id="campaign-start-date">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" id="campaign-end-date">
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Budget ($)</label>
                            <input type="number" class="form-control" name="budget" id="campaign-budget" step="0.01" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expected Responses</label>
                            <input type="number" class="form-control" name="expected_response" id="campaign-expected-response" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expected Revenue ($)</label>
                            <input type="number" class="form-control" name="expected_revenue" id="campaign-expected-revenue" step="0.01" min="0">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Target Audience</label>
                        <textarea class="form-control" name="target_audience" id="campaign-target-audience" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="campaign-description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" id="campaign-notes" rows="2"></textarea>
                    </div>
                   
                    <div class="mb-4">
                        <label class="form-label">Assigned To</label>
                        <select class="form-select" name="assigned_to" id="campaign-assigned">
                            <option value="">-- Select User --</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Campaign Members Section -->
                    <div class="mb-4">
                        <h6 class="mb-3">
                            Campaign Members
                            <button type="button" class="btn btn-sm btn-outline-primary ms-2" onclick="addMemberRow()">
                                <i class="bi bi-plus"></i> Add Member
                            </button>
                        </h6>
                        
                        <div class="table-responsive">
                            <table class="table table-sm" id="members-table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Contact/Lead</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Member rows will be added here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveCampaign()">
                    <span class="btn-text">Save Campaign</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

 <!-- Report Modal -->
<?php if (checkPermission('reports', 'view') || checkPermission('reports', 'create') || checkPermission('reports', 'edit')): ?>
<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reportModalTitle">Create New Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="reportForm">
                    <input type="hidden" name="id" id="report-id">
                    
                    <!-- Report Basic Info -->
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Report Name *</label>
                            <input type="text" class="form-control" name="report_name" id="report-name" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Report Type *</label>
                            <select class="form-select" name="report_type" id="report-type" required>
                                <option value="">Select Type</option>
                                <option value="sales">Sales Report</option>
                                <option value="leads">Lead Report</option>
                                <option value="activities">Activity Report</option>
                                <option value="contacts">Contact Report</option>
                                <option value="opportunities">Opportunity Report</option>
                                <option value="accounts">Account Report</option>
                                <option value="performance">Performance Report</option>
                                <option value="custom">Custom Report</option>
                            </select>
                        </div>
                    </div>

                    <!-- Date Range -->
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Date Range</label>
                            <select class="form-select" name="date_range" id="report-date-range">
                                <option value="last_7_days">Last 7 Days</option>
                                <option value="last_30_days">Last 30 Days</option>
                                <option value="last_90_days">Last 90 Days</option>
                                <option value="this_month">This Month</option>
                                <option value="last_month">Last Month</option>
                                <option value="this_quarter">This Quarter</option>
                                <option value="this_year">This Year</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">From Date</label>
                            <input type="date" class="form-control" name="date_from" id="report-date-from">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">To Date</label>
                            <input type="date" class="form-control" name="date_to" id="report-date-to">
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Assigned To</label>
                            <select class="form-select" name="assigned_to" id="report-assigned">
                                <option value="">All Users</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status Filter</label>
                            <input type="text" class="form-control" name="status_filter" id="report-status-filter" placeholder="e.g., active, completed">
                        </div>
                    </div>

                    <!-- Report Configuration -->
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="report-description" rows="3"></textarea>
                    </div>

                    <!-- Schedule Settings -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Schedule</label>
                            <select class="form-select" name="schedule_type" id="report-schedule">
                                <option value="manual">Manual</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="report-status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="saveReport()">
                    <span class="btn-text">Save Report</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-2"></span>Saving...
                    </span>
                </button>
                <button class="btn btn-success" onclick="generateReport()">
                    <span class="btn-text">Generate Now</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-2"></span>Generating...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>



    <!-- Loading Overlay -->
    <div id="loading-overlay" style="display: none;">
        <div class="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>
    





<!-- -------------------------------------------------for show the details----------------------------------------------------- -->

  <!-- View User Modal -->
    <?php if (checkPermission('users', 'view')): ?>
    <div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewUserModalLabel">View User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <dl class="row">
                        <dt class="col-sm-3">Full Name</dt>
                        <dd class="col-sm-9" id="view-user-fullname"></dd>

                        <dt class="col-sm-3">Username</dt>
                        <dd class="col-sm-9" id="view-user-username"></dd>

                        <dt class="col-sm-3">Email</dt>
                        <dd class="col-sm-9" id="view-user-email"></dd>

                        <dt class="col-sm-3">Department</dt>
                        <dd class="col-sm-9" id="view-user-department"></dd>

                        <dt class="col-sm-3">Phone</dt>
                        <dd class="col-sm-9" id="view-user-phone"></dd>

                        <dt class="col-sm-3">Role</dt>
                        <dd class="col-sm-9" id="view-user-role"></dd>

                        <dt class="col-sm-3">Status</dt>
                        <dd class="col-sm-9" id="view-user-status"></dd>
                    </dl>
                   
                    <h6 class="mb-3">Permissions</h6>
                    <div id="view-user-permissions">
                        <!-- Permissions will be displayed here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>


<!-- view contact model -->
 <?php if (checkPermission('contacts', 'view')): ?>
<div class="modal fade" id="viewContactModal" tabindex="-1" aria-labelledby="viewContactModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewContactModalLabel">View Contact Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <dl class="row">
          <dt class="col-sm-3">Name</dt>
          <dd class="col-sm-9" id="view-name"></dd>

          <dt class="col-sm-3">Company</dt>
          <dd class="col-sm-9" id="view-company"></dd>

          <dt class="col-sm-3">Email</dt>
          <dd class="col-sm-9" id="view-email"></dd>

          <dt class="col-sm-3">Phone</dt>
          <dd class="col-sm-9" id="view-phone"></dd>

          <dt class="col-sm-3">Address</dt>
          <dd class="col-sm-9" id="view-address"></dd>

          <dt class="col-sm-3">Status</dt>
          <dd class="col-sm-9" id="view-status"></dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>



<!-- view lead model -->
 <?php if (checkPermission('leads', 'view')): ?>
<div class="modal fade" id="viewLeadModal" tabindex="-1" aria-labelledby="viewLeadModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewLeadModalLabel">Lead Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <dl class="row">
          <dt class="col-sm-4">Name</dt>
          <dd class="col-sm-8" id="view-lead-name"></dd>

          <dt class="col-sm-4">Company</dt>
          <dd class="col-sm-8" id="view-lead-company"></dd>

          <dt class="col-sm-4">Contact Person</dt>
          <dd class="col-sm-8" id="view-lead-contact"></dd>

          <dt class="col-sm-4">Email</dt>
          <dd class="col-sm-8" id="view-lead-email"></dd>

          <dt class="col-sm-4">Phone</dt>
          <dd class="col-sm-8" id="view-lead-phone"></dd>

          <dt class="col-sm-4">Source</dt>
          <dd class="col-sm-8" id="view-lead-source"></dd>

          <dt class="col-sm-4">Estimated Value</dt>
          <dd class="col-sm-8" id="view-lead-value"></dd>

          <dt class="col-sm-4">Stage</dt>
          <dd class="col-sm-8" id="view-lead-stage"></dd>

          <dt class="col-sm-4">Priority</dt>
          <dd class="col-sm-8" id="view-lead-priority"></dd>

          <dt class="col-sm-4">Assigned To</dt>
          <dd class="col-sm-8" id="view-lead-assigned"></dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>




<!-- view Account Modal -->
 <?php if (checkPermission('accounts', 'view')): ?>
<div class="modal fade" id="viewAccountModal" tabindex="-1" aria-labelledby="viewAccountModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewAccountModalLabel">Account Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <dl class="row">
          <dt class="col-sm-4">Name</dt>
          <dd class="col-sm-8" id="view-account-name"></dd>

          <dt class="col-sm-4">Type</dt>
          <dd class="col-sm-8" id="view-account-type"></dd>

          <dt class="col-sm-4">Industry</dt>
          <dd class="col-sm-8" id="view-account-industry"></dd>

          <dt class="col-sm-4">Phone</dt>
          <dd class="col-sm-8" id="view-account-phone"></dd>

          <dt class="col-sm-4">Email</dt>
          <dd class="col-sm-8" id="view-account-email"></dd>

          <dt class="col-sm-4">Website</dt>
          <dd class="col-sm-8" id="view-account-website"></dd>

          <dt class="col-sm-4">Billing Address</dt>
          <dd class="col-sm-8" id="view-account-billing"></dd>

          <dt class="col-sm-4">Shipping Address</dt>
          <dd class="col-sm-8" id="view-account-shipping"></dd>

          <dt class="col-sm-4">Annual Revenue</dt>
          <dd class="col-sm-8" id="view-account-revenue"></dd>

          <dt class="col-sm-4">Employees</dt>
          <dd class="col-sm-8" id="view-account-employees"></dd>

          <dt class="col-sm-4">Status</dt>
          <dd class="col-sm-8" id="view-account-status"></dd>

          <dt class="col-sm-4">Assigned To</dt>
          <dd class="col-sm-8" id="view-account-assigned"></dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- view opportunity modal -->
<?php if (checkPermission('opportunities', 'view')): ?>
<div class="modal fade" id="viewOpportunityModal" tabindex="-1" aria-labelledby="viewOpportunityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewOpportunityModalLabel">Opportunity Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row">
                    <dt class="col-sm-3">Name:</dt>
                    <dd class="col-sm-9" id="view-opportunity-name"></dd>

                    <dt class="col-sm-3">Account:</dt>
                    <dd class="col-sm-9" id="view-opportunity-account"></dd>

                    <dt class="col-sm-3">Contact:</dt>
                    <dd class="col-sm-9" id="view-opportunity-contact"></dd>

                    <dt class="col-sm-3">Amount:</dt>
                    <dd class="col-sm-9" id="view-opportunity-amount"></dd>

                    <dt class="col-sm-3">Stage:</dt>
                    <dd class="col-sm-9" id="view-opportunity-stage"></dd>

                    <dt class="col-sm-3">Probability:</dt>
                    <dd class="col-sm-9" id="view-opportunity-probability"></dd>

                    <dt class="col-sm-3">Close Date:</dt>
                    <dd class="col-sm-9" id="view-opportunity-close-date"></dd>

                    <dt class="col-sm-3">Description:</dt>
                    <dd class="col-sm-9" id="view-opportunity-description"></dd>

                    <dt class="col-sm-3">Assigned To:</dt>
                    <dd class="col-sm-9" id="view-opportunity-assigned"></dd>

                    <dt class="col-sm-3">Created By:</dt>
                    <dd class="col-sm-9" id="view-opportunity-created"></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


<!-- View Activity Modal -->
<?php if (checkPermission('activities', 'view')): ?>
<div class="modal fade" id="viewActivityModal" tabindex="-1" aria-labelledby="viewActivityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewActivityModalLabel">Activity Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row">
                    <dt class="col-sm-3">Type:</dt>
                    <dd class="col-sm-9" id="view-activity-type"></dd>

                    <dt class="col-sm-3">Subject:</dt>
                    <dd class="col-sm-9" id="view-activity-subject"></dd>

                    <dt class="col-sm-3">Description:</dt>
                    <dd class="col-sm-9" id="view-activity-description"></dd>

                    <dt class="col-sm-3">Date & Time:</dt>
                    <dd class="col-sm-9" id="view-activity-date"></dd>

                    <dt class="col-sm-3">Duration:</dt>
                    <dd class="col-sm-9" id="view-activity-duration"></dd>

                    <dt class="col-sm-3">Status:</dt>
                    <dd class="col-sm-9" id="view-activity-status"> </dd>

                    <dt class="col-sm-3">Priority:</dt>
                    <dd class="col-sm-9" id="view-activity-priority" > </dd>

                    <dt class="col-sm-3">Related To:</dt>
                    <dd class="col-sm-9" id="view-activity-related"></dd>

                    <dt class="col-sm-3">Assigned To:</dt>
                    <dd class="col-sm-9" id="view-activity-assigned"></dd>

                    <dt class="col-sm-3">Created By:</dt>
                    <dd class="col-sm-9" id="view-activity-created"></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- view campaign modal -->
 <?php if (checkPermission('campaigns', 'view')): ?>
<div class="modal fade" id="viewCampaignModal" tabindex="-1" aria-labelledby="viewCampaignModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewCampaignModalLabel">Campaign Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <dl class="row">
            <dt class="col-sm-4">Campaign Name</dt>
            <dd class="col-sm-8" id="view-campaign-name"></dd>

            <dt class="col-sm-4">Campaign Code</dt>
            <dd class="col-sm-8" id="view-campaign-code"></dd>

            <dt class="col-sm-4">Campaign Type</dt>
            <dd class="col-sm-8" id="view-campaign-type"></dd>

            <dt class="col-sm-4">Status</dt>
            <dd class="col-sm-8" id="view-campaign-status"></dd>

            <dt class="col-sm-4">Progress (%)</dt>
            <dd class="col-sm-8" id="view-campaign-progress"></dd>

            <dt class="col-sm-4">Start Date</dt>
            <dd class="col-sm-8" id="view-campaign-start-date"></dd>

            <dt class="col-sm-4">End Date</dt>
            <dd class="col-sm-8" id="view-campaign-end-date"></dd>

            <dt class="col-sm-4">Budget ($)</dt>
            <dd class="col-sm-8" id="view-campaign-budget"></dd>

            <dt class="col-sm-4">Expected Responses</dt>
            <dd class="col-sm-8" id="view-campaign-expected-responses"></dd>

            <dt class="col-sm-4">Expected Revenue ($)</dt>
            <dd class="col-sm-8" id="view-campaign-expected-revenue"></dd>

            <dt class="col-sm-4">Target Audience</dt>
            <dd class="col-sm-8" id="view-campaign-target-audience"></dd>

            <dt class="col-sm-4">Description</dt>
            <dd class="col-sm-8" id="view-campaign-description"></dd>

            <dt class="col-sm-4">Notes</dt>
            <dd class="col-sm-8" id="view-campaign-notes"></dd>

            <dt class="col-sm-4">Assigned To</dt>
            <dd class="col-sm-8" id="view-campaign-assigned"></dd>

            <dt class="col-sm-4">Members</dt>
            <dd class="col-sm-8">
              <ul class="list-group" id="view-campaign-members"></ul>
            </dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>


 <!-- View Report Modal -->
<?php if (checkPermission('reports', 'view')): ?>
<div class="modal fade" id="viewReportModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewReportModalTitle">Report Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="report-content">
                    <!-- Report content will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="exportReport()">
                    <i class="bi bi-download"></i> Export
                </button>
                <button type="button" class="btn btn-info" onclick="printReport()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>     

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showSection(section, event) {
            // Prevent default if event is provided
            if (event) {
                event.preventDefault();
            }
            
            // Check if user has access to this module
            if (!window.userPermissions || !window.userPermissions.allowedModules.includes(section)) {
                // Show no access section
                document.querySelectorAll('.content-section').forEach(el => {
                    el.style.display = 'none';
                });
                document.getElementById('no-access-section').style.display = 'block';
                
                // Update page title
                document.getElementById('page-title').textContent = 'Access Denied';
                return;
            }
            
            // Hide all sections
            document.querySelectorAll('.content-section').forEach(el => {
                el.style.display = 'none';
            });
            
            // Remove active class from all sidebar items
            document.querySelectorAll('.sidebar-item').forEach(el => {
                el.classList.remove('active');
            });
            
            // Show selected section
            const sectionElement = document.getElementById(section + '-section');
            if (sectionElement) {
                sectionElement.style.display = 'block';
            }
            
            // Add active class to current sidebar item
            const sidebarItem = document.querySelector(`.sidebar-item a[onclick*="${section}"]`).closest('.sidebar-item');
            if (sidebarItem) {
                sidebarItem.classList.add('active');
            }
            
            // Update page title
            document.getElementById('page-title').textContent = section.charAt(0).toUpperCase() + section.slice(1);
            
            // Load section data
            switch(section) {
                case 'dashboard':
                    loadDashboardData();
                    break;
                case 'users':
                    loadUsers();
                    break;
                case 'contacts':
                    loadContacts();
                    break;
                case 'leads':
                    loadLeads();
                    break;
                case 'accounts':
                    loadAccounts();
                    break;
                case 'opportunities':
                    loadOpportunities();
                    break;
                case 'activities':
                    loadActivities();
                    break;
                case 'campaigns':
                    loadCampaigns();
                    break;
            }
        }

        // Pass PHP variables to JavaScript
        window.userPermissions = <?php echo json_encode([
            'isAdmin' => $currentUser['role'] === 'admin',
            'allowedModules' => $allowedModules
        ]); ?>;

    

            // Auto-load contacts when switching to contacts section
            const originalShowSection = window.showSection;
            window.showSection = function(section) {
                originalShowSection(section);
                
                if (section === 'contacts') {
                    setTimeout(() => loadContacts(), 100);
                } else if (section === 'leads') {
                    setTimeout(() => loadLeads(), 100);
                } else if (section === 'accounts') {
                    setTimeout(() => loadAccounts(), 100);
                } else if (section === 'opportunities') {
                    setTimeout(() => loadOpportunities(), 100);
                } else if (section === 'activities') {
                    setTimeout(() => loadActivities(), 100);
                } else if (section === 'dashboard') {
                    setTimeout(() => loadDashboardData(), 100);
                } else if (section === 'users') {
                    setTimeout(() => loadUsers(), 100);
                } else if (section === 'campaigns') {
                    setTimeout(() => loadCampaigns(), 100);
                }
            };

     </script>
    <!-- Custom JS -->
    <script src="js/app.js"></script>
    
</body>

</html>


