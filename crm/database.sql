-- CRM Database Schema
CREATE DATABASE IF NOT EXISTS crm_system;
USE crm_system;

-- Users table for system users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'manager', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Contacts table
CREATE TABLE contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    company VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
    assigned_to INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Leads table
CREATE TABLE leads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_name VARCHAR(100) NOT NULL,
    company VARCHAR(100),
    contact_person VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    source ENUM('website', 'referral', 'social_media', 'advertisement', 'cold_call', 'other') DEFAULT 'website',
    value DECIMAL(10,2) DEFAULT 0.00,
    stage ENUM('new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed_won', 'closed_lost') DEFAULT 'new',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assigned_to INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Accounts table
CREATE TABLE accounts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    account_name VARCHAR(100) NOT NULL,
    account_type ENUM('prospect', 'customer', 'partner', 'competitor') DEFAULT 'prospect',
    industry VARCHAR(50),
    website VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    billing_address TEXT,
    shipping_address TEXT,
    annual_revenue DECIMAL(15,2),
    employees INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    assigned_to INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Opportunities table
CREATE TABLE opportunities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    opportunity_name VARCHAR(100) NOT NULL,
    account_id INT,
    contact_id INT,
    amount DECIMAL(10,2) NOT NULL,
    stage ENUM('prospecting', 'qualification', 'needs_analysis', 'proposal', 'negotiation', 'closed_won', 'closed_lost') DEFAULT 'prospecting',
    probability INT DEFAULT 0,
    close_date DATE,
    description TEXT,
    assigned_to INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Activities table for tracking interactions
CREATE TABLE activities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    activity_type ENUM('call', 'email', 'meeting', 'task', 'note') NOT NULL,
    subject VARCHAR(200) NOT NULL,
    description TEXT,
    activity_date DATETIME NOT NULL,
    duration INT, -- in minutes
    status ENUM('planned', 'completed', 'cancelled') DEFAULT 'planned',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    contact_id INT,
    lead_id INT,
    account_id INT,
    opportunity_id INT,
    assigned_to INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (opportunity_id) REFERENCES opportunities(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Campaigns table
CREATE TABLE campaigns (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campaign_name VARCHAR(100) NOT NULL,
    campaign_type ENUM('email', 'social_media', 'advertisement', 'webinar', 'event', 'other') NOT NULL,
    status ENUM('planning', 'active', 'paused', 'completed', 'cancelled') DEFAULT 'planning',
    start_date DATE,
    end_date DATE,
    budget DECIMAL(10,2),
    expected_response INT,
    actual_response INT DEFAULT 0,
    expected_revenue DECIMAL(10,2),
    actual_revenue DECIMAL(10,2) DEFAULT 0.00,
    description TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Lists table for contact lists
CREATE TABLE lists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    list_name VARCHAR(100) NOT NULL,
    description TEXT,
    list_type ENUM('static', 'dynamic') DEFAULT 'static',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- List members table (many-to-many relationship)
CREATE TABLE list_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    list_id INT NOT NULL,
    contact_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (list_id) REFERENCES lists(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    UNIQUE KEY unique_list_member (list_id, contact_id)
);

-- Insert sample data
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@crm.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin'),
('john_doe', 'john@crm.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'manager'),
('jane_smith', 'jane@crm.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Smith', 'user');

INSERT INTO contacts (name, company, email, phone, status, assigned_to, created_by) VALUES
('John Smith', 'ABC Corp', 'john.smith@abccorp.com', '+1 234 567 8900', 'active', 2, 1),
('Sarah Johnson', 'XYZ Ltd', 'sarah.j@xyzltd.com', '+1 234 567 8901', 'pending', 3, 1),
('Mike Wilson', 'Tech Solutions', 'mike@techsol.com', '+1 234 567 8902', 'active', 2, 1);

INSERT INTO leads (lead_name, company, contact_person, email, phone, source, value, stage, assigned_to, created_by) VALUES
('Tech Solutions Inc', 'Tech Solutions Inc', 'Mike Wilson', 'mike@techsol.com', '+1 234 567 8902', 'website', 25000.00, 'qualified', 2, 1),
('Marketing Campaign', 'ABC Corp', 'John Smith', 'john.smith@abccorp.com', '+1 234 567 8900', 'referral', 15000.00, 'contacted', 3, 1);

INSERT INTO activities (activity_type, subject, description, activity_date, status, contact_id, assigned_to, created_by) VALUES
('call', 'Follow-up call with John Smith', 'Discussed project requirements and timeline', NOW() - INTERVAL 2 HOUR, 'completed', 1, 2, 1),
('email', 'Sent proposal to Sarah Johnson', 'Proposal for marketing automation system', NOW() - INTERVAL 1 DAY, 'completed', 2, 3, 1),
('meeting', 'Product demo with Tech Solutions', 'Scheduled product demonstration', NOW() + INTERVAL 2 DAY, 'planned', 3, 2, 1);


-------------------------------------------------------------


ALTER TABLE users ADD COLUMN department VARCHAR(50) AFTER role;
ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER department;

-- Create user_permissions table for granular permissions
CREATE TABLE user_permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    module_name VARCHAR(50) NOT NULL,
    can_view BOOLEAN DEFAULT FALSE,
    can_create BOOLEAN DEFAULT FALSE,
    can_edit BOOLEAN DEFAULT FALSE,
    can_delete BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_module (user_id, module_name)
);

-- Update users table role enum to include more roles
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'manager', 'user') DEFAULT 'user';

-- Insert default admin user with all permissions
INSERT IGNORE INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete) 
SELECT 1, module_name, TRUE, TRUE, TRUE, TRUE FROM (
    SELECT 'dashboard' as module_name
    UNION SELECT 'contacts'
    UNION SELECT 'leads' 
    UNION SELECT 'accounts'
    UNION SELECT 'opportunities'
    UNION SELECT 'activities'
    UNION SELECT 'campaigns'
    UNION SELECT 'reports'
    UNION SELECT 'settings'
) modules
WHERE EXISTS (SELECT 1 FROM users WHERE id = 1 AND role = 'admin');


-------------------

-- Add more fields to campaigns table for better tracking
ALTER TABLE campaigns 
ADD COLUMN campaign_code VARCHAR(20) AFTER campaign_name,
ADD COLUMN target_audience TEXT AFTER campaign_type,
ADD COLUMN notes TEXT AFTER description,
ADD COLUMN assigned_to INT AFTER created_by,
ADD COLUMN progress INT DEFAULT 0 AFTER actual_revenue;

-- Add foreign key for assigned_to
ALTER TABLE campaigns 
ADD FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL;

-- Create campaign responses table to track interactions
CREATE TABLE campaign_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT NOT NULL,
    contact_id INT,
    lead_id INT,
    response_type ENUM('email_open', 'link_click', 'form_submit', 'phone_call', 'meeting', 'purchase') NOT NULL,
    response_date DATETIME NOT NULL,
    response_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL
);

-- Create campaign members table (many-to-many relationship)
CREATE TABLE campaign_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT NOT NULL,
    contact_id INT,
    lead_id INT,
    status ENUM('sent', 'opened', 'clicked', 'responded', 'converted', 'bounced') DEFAULT 'sent',
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    UNIQUE KEY unique_campaign_member (campaign_id, contact_id, lead_id)
);

----------------------------------------------

-- Reports table for storing custom reports
CREATE TABLE reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_name VARCHAR(100) NOT NULL,
    report_type ENUM('sales', 'leads', 'activities', 'contacts', 'opportunities', 'accounts', 'performance', 'custom') NOT NULL,
    description TEXT,
    date_range ENUM('last_7_days', 'last_30_days', 'last_90_days', 'this_month', 'last_month', 'this_quarter', 'this_year', 'custom') DEFAULT 'last_30_days',
    date_from DATE,
    date_to DATE,
    assigned_to INT,
    status_filter VARCHAR(100),
    schedule_type ENUM('manual', 'daily', 'weekly', 'monthly', 'quarterly') DEFAULT 'manual',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_run_at TIMESTAMP NULL,
    run_count INT DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Report results table for storing generated report data (optional)
CREATE TABLE report_results (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_id INT NOT NULL,
    result_data JSON,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    generated_by INT,
    file_path VARCHAR(255),
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert sample reports
INSERT INTO reports (report_name, report_type, description, date_range, schedule_type, status, created_by) VALUES
('Monthly Sales Report', 'sales', 'Monthly sales performance and revenue analysis', 'this_month', 'monthly', 'active', 1),
('Lead Conversion Analysis', 'leads', 'Analysis of lead sources and conversion rates', 'last_30_days', 'weekly', 'active', 1),
('Activity Summary', 'activities', 'Summary of all activities and completion rates', 'last_7_days', 'weekly', 'active', 1),
('Quarterly Performance', 'performance', 'Quarterly team performance metrics', 'this_quarter', 'quarterly', 'active', 1),
('New Contacts Report', 'contacts', 'Report of newly added contacts', 'last_30_days', 'monthly', 'active', 1);

-- Add reports permission to user_permissions for existing users
INSERT IGNORE INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete) 
SELECT 1, 'reports', TRUE, TRUE, TRUE, TRUE
WHERE EXISTS (SELECT 1 FROM users WHERE id = 1 AND role = 'admin');

-- Grant reports view permission to managers and users
INSERT IGNORE INTO user_permissions (user_id, module_name, can_view, can_create, can_edit, can_delete)
SELECT u.id, 'reports', TRUE, 
       CASE WHEN u.role = 'manager' THEN TRUE ELSE FALSE END,
       CASE WHEN u.role = 'manager' THEN TRUE ELSE FALSE END,
       FALSE
FROM users u 
WHERE u.role IN ('manager', 'user') AND u.status = 'active';

-- Create indexes for better performance
CREATE INDEX idx_reports_type ON reports(report_type);
CREATE INDEX idx_reports_status ON reports(status);
CREATE INDEX idx_reports_created_by ON reports(created_by);
CREATE INDEX idx_reports_last_run ON reports(last_run_at);
CREATE INDEX idx_report_results_report_id ON report_results(report_id);
CREATE INDEX idx_report_results_generated_at ON report_results(generated_at);

-- INSERT INTO users (id, username, email, password, full_name, role)
-- VALUES (1, 'admin', 'admin@crm.com', 'password', 'System Administrator', 'admin');

------------------------------------------------------------------------------------------------------
ALTER TABLE campaign_members 
MODIFY status ENUM('sent', 'opened', 'clicked', 'responded', 'converted', 'bounced', 'unsubscribed') DEFAULT 'sent';

 
INSERT INTO activities (activity_type, subject, activity_date, account_id, contact_id)
VALUES ('call', 'Discussed account update', NOW(), 5, NULL);

 