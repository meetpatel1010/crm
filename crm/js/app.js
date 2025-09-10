// Global variables
let currentSection = 'dashboard';
let currentPage = {
    contacts: 1,
    leads: 1,
    accounts: 1,
    opportunities: 1,
    activities: 1,
    users: 1,
    campaigns: 1, // Added for campaigns
    reports: 1,
};
let dashboardCharts = {};


// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    // Load dashboard data on startup
    loadDashboardData();
    
    // Setup theme toggle
    setupThemeToggle();

    // Setup search 
    setupContactSearch();

    setupActivitySearch();

    setupLeadSearch();

    setupAccountSearch();

    setupOpportunitySearch();

    setupUserSearch();

    setupCampaignSearch();

    setupReportSearch();

    // Setup auto-refresh for dashboard
    setInterval(loadDashboardData, 300000); // Refresh every 5 minutes
});

// Section Management
function showSection(section, event) {
    // Hide all sections
    document.querySelectorAll('.content-section').forEach(el => {
        el.style.display = 'none';
    });
    
    // Remove active class from all sidebar items
    document.querySelectorAll('.sidebar-item').forEach(el => {
        el.classList.remove('active');
    });
    
    // Show selected section
    document.getElementById(section + '-section').style.display = 'block';
    
    // Add active class to current sidebar item
    if (event && event.target) {
        event.target.closest('.sidebar-item').classList.add('active');
    }
    
    // Update page title
    document.getElementById('page-title').textContent = section.charAt(0).toUpperCase() + section.slice(1);
    
    currentSection = section;
    
    // Load section data
     switch(section) {
        case 'dashboard':
            loadDashboardData();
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
            setTimeout(() => loadOpportunities(), 100);
            break;
        case 'activities':
            loadActivities();
            break;
        case 'users':
            loadUsers();
            break;
        case 'campaigns':
            loadCampaigns();
            break;
        case 'reports':
            loadReports();
            break;
    }
}


// Dashboard Functions
async function loadDashboardData() {
    try {
        showLoading();
        const response = await fetch('api/dashboard.php');
        const result = await response.json();
        
        if (result.success) {
            renderDashboardStats(result.data.stats);
            renderRecentActivities(result.data.recent_activities);
            renderSalesChart(result.data.sales_performance);
            renderLeadSourcesChart(result.data.lead_sources);
        } else {
            showAlert('Error loading dashboard data: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Dashboard load error:', error);
        showAlert('Failed to load dashboard data', 'danger');
    } finally {
        hideLoading('leadModal .btn-primary');
    }
}



// Utility Functions
function renderPagination(type, pagination) {
    const paginationHtml = `
        <div>
            <span class="text-muted">
                Showing ${((pagination.current_page - 1) * pagination.limit) + 1} to 
                ${Math.min(pagination.current_page * pagination.limit, pagination.total_records)} 
                of ${pagination.total_records} entries
            </span>
        </div>
        <div>
            <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item ${!pagination.has_prev ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="changePage('${type}', ${pagination.current_page - 1})">Previous</a>
                    </li>
                    ${generatePageNumbers(type, pagination)}
                    <li class="page-item ${!pagination.has_next ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="changePage('${type}', ${pagination.current_page + 1})">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    `;
    
    document.getElementById(`${type}-pagination`).innerHTML = paginationHtml;
}

function generatePageNumbers(type, pagination) {
    let pages = '';
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        pages += `
            <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                <a class="page-link" href="#" onclick="changePage('${type}', ${i})">${i}</a>
            </li>
        `;
    }
    
    return pages;
}

function changePage(type, page) {
    if (type === 'contacts') {
        const search = document.getElementById('contacts-search').value;
        loadContacts(page, search);
    } else if (type === 'leads') {
        const search = document.getElementById('leads-search').value;
        const stage = document.getElementById('leads-stage-filter').value;
        loadLeads(page, search, stage);
    } else if (type === 'accounts') {
        const search = document.getElementById('accounts-search').value;
        loadAccounts(page, search);
    } else if (type === 'opportunities') {
        const search = document.getElementById('opportunities-search').value;
        const stage = document.getElementById('opportunities-stage-filter').value;
        const assignedTo = document.getElementById('opportunities-assigned-filter').value;
        loadOpportunities(page, search, stage, assignedTo);
    } else if (type === 'activities'){
        const search = document.getElementById('activities-search').value;
        const stage = document.getElementById('activities-stage-filter').value;
        const assignedTo = document.getElementById('opportunities-assigned-filter')?.value || '';
        loadActivities(page, search, stage, assignedTo)
    } else if (type === 'users') {
        const search = document.getElementById('users-search').value;
        loadUsers(page, search);
    } else if (type === 'campaigns') {
        const search = document.getElementById('campaigns-search').value;
        loadCampaigns(page, search);
    } else if (type === 'reports') { // Add this block
        const search = document.getElementById('reports-search').value;
        const type = document.getElementById('reports-type-filter').value;
        loadReports(page, search, type);
    }
}

function setupThemeToggle() {
    const themeToggle = document.getElementById('toggle-dark');
    const body = document.body;
    
    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        body.setAttribute('data-theme', 'dark');
        themeToggle.checked = true;
    }
    
    // Theme toggle handler
    themeToggle.addEventListener('change', function() {
        if (this.checked) {
            body.setAttribute('data-theme', 'dark');
            localStorage.setItem('theme', 'dark');
        } else {
            body.removeAttribute('data-theme');
            localStorage.setItem('theme', 'light');
        }
    });
}

// Loading and UI Functions
function showLoading() {
    document.getElementById('loading-overlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('loading-overlay').style.display = 'none';
}

function showButtonLoading(selector) {
    const button = document.querySelector(selector);
    button.querySelector('.btn-text').style.display = 'none';
    button.querySelector('.btn-loading').style.display = 'inline-flex';
    button.disabled = true;
}

function hideButtonLoading(selector) {
    const button = document.querySelector(selector);
    button.querySelector('.btn-text').style.display = 'inline';
    button.querySelector('.btn-loading').style.display = 'none';
    button.disabled = false;
}

function showAlert(message, type = 'info') {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.alert-notification');
    existingAlerts.forEach(alert => alert.remove());
    
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show alert-notification" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', alertHtml);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        const alert = document.querySelector('.alert-notification');
        if (alert) {
            bootstrap.Alert.getOrCreateInstance(alert).close();
        }
    }, 5000);
}

// Helper Functions
function getActivityIcon(type) {
    const icons = {
        'call': 'bi-telephone',
        'email': 'bi-envelope',
        'meeting': 'bi-calendar-event',
        'task': 'bi-check-square',
        'note': 'bi-sticky'
    };
    return icons[type] || 'bi-activity';
}

function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) {
        return 'Just now';
    } else if (diffInSeconds < 3600) {
        const minutes = Math.floor(diffInSeconds / 60);
        return `${minutes} minute${minutes !== 1 ? 's' : ''} ago`;
    } else if (diffInSeconds < 86400) {
        const hours = Math.floor(diffInSeconds / 3600);
        return `${hours} hour${hours !== 1 ? 's' : ''} ago`;
    } else {
        const days = Math.floor(diffInSeconds / 86400);
        return `${days} day${days !== 1 ? 's' : ''} ago`;
    }
}


function renderDashboardStats(stats) {
    const statsHtml = `
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="icon primary-bg text-white">
                    <i class="bi bi-people"></i>
                </div>
                <div class="number">${stats.total_contacts.toLocaleString()}</div>
                <div class="label">Active Contacts</div>
                ${stats.growth_rates?.contacts ? `<small class="text-muted">${stats.growth_rates.contacts > 0 ? '+' : ''}${stats.growth_rates.contacts}% from last month</small>` : ''}
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="icon success-bg text-white">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div class="number">${stats.active_leads.toLocaleString()}</div>
                <div class="label">Active Leads</div>
                ${stats.growth_rates?.leads ? `<small class="text-muted">${stats.growth_rates.leads > 0 ? '+' : ''}${stats.growth_rates.leads}% from last month</small>` : ''}
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="icon warning-bg text-white">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="number">$${Number(stats.monthly_revenue).toLocaleString()}</div>
                <div class="label">Monthly Revenue</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="icon danger-bg text-white">
                    <i class="bi bi-target"></i>
                </div>
                <div class="number">${stats.goal_achievement}%</div>
                <div class="label">Goal Achievement</div>
            </div>
        </div>
    `;
    
    document.getElementById('stats-cards').innerHTML = statsHtml;
}

function renderRecentActivities(activities) {
    const activitiesHtml = activities.map(activity => {
        const iconClass = getActivityIcon(activity.activity_type);
        const timeAgo = getTimeAgo(activity.created_at);
        
        return `
            <div class="activity-item">
                <div class="activity-icon primary-bg text-white">
                    <i class="bi ${iconClass}"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-title">${activity.subject}</div>
                    <div class="activity-time">${timeAgo}</div>
                    ${activity.related_record ? `<small class="text-muted">${activity.related_record }</small>` : ''}
                </div>
            </div>
        `;
    }).join('');
    
    document.getElementById('recent-activities').innerHTML = activitiesHtml;
}

function renderSalesChart(salesData) {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (dashboardCharts.salesChart) {
        dashboardCharts.salesChart.destroy();
    }
    
    dashboardCharts.salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: salesData.map(item => item.month),
            datasets: [{
                label: 'Revenue ($)',
                data: salesData.map(item => item.revenue),
                borderColor: '#435ebe',
                backgroundColor: 'rgba(67, 94, 190, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Revenue: $' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

function renderLeadSourcesChart(leadSources) {
    const ctx = document.getElementById('leadChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (dashboardCharts.leadChart) {
        dashboardCharts.leadChart.destroy();
    }
    
    const colors = [
        '#435ebe', '#198754', '#ffc107', '#dc3545', '#0dcaf0', '#6f42c1'
    ];
    
    dashboardCharts.leadChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: leadSources.map(item => item.source.replace('_', ' ').toUpperCase()),
            datasets: [{
                data: leadSources.map(item => item.count),
                backgroundColor: colors.slice(0, leadSources.length),
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// ---------------------------------------------------Contacts Functions-----------------------------------------------------------

async function loadContacts(page = 1, search = '', status = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            status: status
        });
        
        const response = await fetch(`api/contacts.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderContactsTable(result.data.data);
            renderPagination('contacts', result.data.pagination);
            currentPage.contacts = page;
        } else {
            showAlert('Error loading contacts: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Contacts load error:', error);
        showAlert('Failed to load contacts', 'danger');
    } finally {
        hideLoading();
    }
}

function renderContactsTable(contacts) {
    const tableHtml = contacts.map(contact => `
        <tr>
            <td>${contact.name}</td>
            <td>${contact.company || ''}</td>
            <td>${contact.email}</td>
            <td>${contact.phone || ''}</td>
            <td><span class="status-badge status-${contact.status}">${contact.status}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="viewContact(${contact.id})" title="View">
                    <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-warning me-1" onclick="editContact(${contact.id})" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteContact(${contact.id}, '${contact.name}')" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    document.getElementById('contacts-table').innerHTML = tableHtml;
}

async function saveContact() {
    const form = document.getElementById('contactForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    const isEdit = document.getElementById('contact-id').value;
    const url = isEdit ? `api/contacts.php?id=${isEdit}` : 'api/contacts.php';
    const method = isEdit ? 'PUT' : 'POST';
    
    try {
        showButtonLoading('#contactModal .btn-primary');
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('contactModal')).hide();
            loadContacts(currentPage.contacts);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save contact error:', error);
        showAlert('Failed to save contact', 'danger');
    } finally {
        hideButtonLoading('#contactModal .btn-primary');
    }
}

async function deleteContact(id, name) {
    if (!confirm(`Are you sure you want to delete contact "${name}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/contacts.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadContacts(currentPage.contacts);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete contact error:', error);
        showAlert('Failed to delete contact', 'danger');
    } finally {
        hideLoading();
    }
}

async function editContact(id) {
    try {
        const response = await fetch(`api/contacts.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const contact = result.data;
            
            // Populate form fields
            document.getElementById('contact-id').value = contact.id;
            document.getElementById('contact-name').value = contact.name;
            document.getElementById('contact-company').value = contact.company || '';
            document.getElementById('contact-email').value = contact.email;
            document.getElementById('contact-phone').value = contact.phone || '';
            document.getElementById('contact-address').value = contact.address || '';
            document.getElementById('contact-status').value = contact.status;
            
            // Update modal title
            document.getElementById('contactModalTitle').textContent = 'Edit Contact';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('contactModal')).show();
        } else {
            showAlert('Error loading contact: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load contact error:', error);
        showAlert('Failed to load contact', 'danger');
    }
}

function openContactModal() {
    // Reset form
    document.getElementById('contactForm').reset();
    document.getElementById('contact-id').value = '';
    document.getElementById('contactModalTitle').textContent = 'Add New Contact';
    
    // Show modal
    new bootstrap.Modal(document.getElementById('contactModal')).show();
}

async function viewContact(id) {
    try {
        const response = await fetch(`api/contacts.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const contact = result.data;

            // Populate view modal
            document.getElementById('view-name').textContent = contact.name;
            document.getElementById('view-company').textContent = contact.company || '-';
            document.getElementById('view-email').textContent = contact.email || '-';
            document.getElementById('view-phone').textContent = contact.phone || '-';
            document.getElementById('view-address').textContent = contact.address || '-';
            document.getElementById('view-status').textContent = contact.status || '-';

            // Show modal
            new bootstrap.Modal(document.getElementById('viewContactModal')).show();
        } else {
            showAlert('Error loading contact: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('View contact error:', error);
        showAlert('Failed to load contact', 'danger');
    }
}

function setupContactSearch() {

 
  // Contacts search
    let contactsSearchTimeout;
    document.getElementById('contacts-search')?.addEventListener('input', function(e) {
        clearTimeout(contactsSearchTimeout);
        contactsSearchTimeout = setTimeout(() => {
            loadContacts(1, e.target.value);
        }, 500);
    });
    
}



// ---------------------------------------------Leads Functions------------------------------------------------------

async function deleteLead(id, name) {
    if (!confirm(`Are you sure you want to delete lead "${name}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/leads.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadLeads(currentPage.leads);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete lead error:', error);
        showAlert('Failed to delete lead', 'danger');
    } finally {
        hideLoading();
    }
}

async function editLead(id) {
    try {
        const response = await fetch(`api/leads.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const lead = result.data;
            
            // Populate form fields
            document.getElementById('lead-id').value = lead.id;
            document.getElementById('lead-name').value = lead.lead_name;
            document.getElementById('lead-company').value = lead.company || '';
            document.getElementById('lead-contact-person').value = lead.contact_person || '';
            document.getElementById('lead-email').value = lead.email || '';
            document.getElementById('lead-phone').value = lead.phone || '';
            document.getElementById('lead-source').value = lead.source;
            document.getElementById('lead-value').value = lead.value;
            document.getElementById('lead-stage').value = lead.stage;
            document.getElementById('lead-priority').value = lead.priority;
            
            // Update modal title
            document.getElementById('leadModalTitle').textContent = 'Edit Lead';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('leadModal')).show();
        } else {
            showAlert('Error loading lead: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load lead error:', error);
        showAlert('Failed to load lead', 'danger');
    }
}

function openLeadModal() {
    // Reset form
    document.getElementById('leadForm').reset();
    document.getElementById('lead-id').value = '';
    document.getElementById('leadModalTitle').textContent = 'Add New Lead';
    
    // Show modal
    new bootstrap.Modal(document.getElementById('leadModal')).show();
}

async function loadLeads(page = 1, search = '', stage = '', source = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            stage: stage,
            source: source
        });
        
        const response = await fetch(`api/leads.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderLeadsTable(result.data.data);
            renderPagination('leads', result.data.pagination);
            currentPage.leads = page;
        } else {
            showAlert('Error loading leads: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Leads load error:', error);
        showAlert('Failed to load leads', 'danger');
    } finally {
        hideLoading();
    }
}

function renderLeadsTable(leads) {
    const tableHtml = leads.map(lead => `
        <tr>
            <td>${lead.lead_name}</td>
            <td>${lead.company || ''}</td>
            <td><span class="badge bg-info">${lead.source.replace('_', ' ')}</span></td>
            <td>$${Number(lead.value).toLocaleString()}</td>
            <td><span class="status-badge status-${lead.stage === 'closed_won' ? 'active' : lead.stage === 'closed_lost' ? 'inactive' : 'pending'}">${lead.stage.replace('_', ' ')}</span></td>
            <td>${lead.assigned_user || 'Unassigned'}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="viewLead(${lead.id})" title="View">
                    <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-warning me-1" onclick="editLead(${lead.id})" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteLead(${lead.id}, '${lead.lead_name}')" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    document.getElementById('leads-table').innerHTML = tableHtml;
}

async function saveLead() {
    const form = document.getElementById('leadForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);

    // Convert assigned_to to integer or set to null if empty
    if (data.assigned_to === '') {
        data.assigned_to = null;
    } else if (data.assigned_to) {
        data.assigned_to = parseInt(data.assigned_to);
    }

    const isEdit = document.getElementById('lead-id').value;
    const url = isEdit ? `api/leads.php?id=${isEdit}` : 'api/leads.php';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        showButtonLoading('#leadModal .btn-primary');

        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('leadModal')).hide();
            loadLeads(currentPage.leads);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save lead error:', error);
        showAlert('Failed to save lead', 'danger');
    } finally {
        hideButtonLoading('#leadModal .btn-primary');
    }
}

async function viewLead(id) {
    try {
        const response = await fetch(`api/leads.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const lead = result.data;

            // Populate view modal fields
            document.getElementById('view-lead-name').textContent = lead.lead_name;
            document.getElementById('view-lead-company').textContent = lead.company || '-';
            document.getElementById('view-lead-contact').textContent = lead.contact_person || '-';
            document.getElementById('view-lead-email').textContent = lead.email || '-';
            document.getElementById('view-lead-phone').textContent = lead.phone || '-';
            document.getElementById('view-lead-source').textContent = lead.source || '-';
            document.getElementById('view-lead-value').textContent = lead.value ? `$${Number(lead.value).toLocaleString()}` : '-';
            document.getElementById('view-lead-stage').textContent = lead.stage.replace('_', ' ');
            document.getElementById('view-lead-priority').textContent = lead.priority;
            document.getElementById('view-lead-assigned').textContent = lead.assigned_user || 'Unassigned';

            // Show modal
            new bootstrap.Modal(document.getElementById('viewLeadModal')).show();
        } else {
            showAlert('Error loading lead: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('View lead error:', error);
        showAlert('Failed to load lead', 'danger');
    }
}

function setupLeadSearch() { 
       // Leads search
    let leadsSearchTimeout;
    document.getElementById('leads-search')?.addEventListener('input', function(e) {
        clearTimeout(leadsSearchTimeout);
        leadsSearchTimeout = setTimeout(() => {
            const stage = document.getElementById('leads-stage-filter').value;
            loadLeads(1, e.target.value, stage);
        }, 500);
    });

    // Leads stage filter
    document.getElementById('leads-stage-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('leads-search').value;
        loadLeads(1, search, e.target.value);
    });
}
// -----------------------------------Accounts Functions--------------------------------------------

// Load accounts
async function loadAccounts(page = 1, search = '', status = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            status: status
        });
        
        const response = await fetch(`api/accounts.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderAccountsTable(result.data.data);
            renderPagination('accounts', result.data.pagination);
            currentPage.accounts = page;
        } else {
            showAlert('Error loading accounts: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Accounts load error:', error);
        showAlert('Failed to load accounts', 'danger');
    } finally {
        hideLoading();
    }
}

// Render accounts table
function renderAccountsTable(accounts) {
    const tableHtml = accounts.map(account => `
        <tr>
            <td>${account.account_name}</td>
            <td><span class="badge bg-secondary">${account.account_type.replace('_', ' ')}</span></td>
            <td>${account.industry || ''}</td>
            <td>${account.phone || ''}</td>
            <td>${account.email || ''}</td>
            <td><span class="status-badge status-${account.status}">${account.status}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="viewAccount(${account.id})" title="View">
                    <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-warning me-1" onclick="editAccount(${account.id})" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteAccount(${account.id}, '${account.account_name}')" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    document.getElementById('accounts-table').innerHTML = tableHtml;
}

// Save account
async function saveAccount() {
    const form = document.getElementById('accountForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    const isEdit = document.getElementById('account-id').value;
    const url = isEdit ? `api/accounts.php?id=${isEdit}` : 'api/accounts.php';
    const method = isEdit ? 'PUT' : 'POST';
    
    try {
        showButtonLoading('#accountModal .btn-primary');
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('accountModal')).hide();
            loadAccounts(currentPage.accounts);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save account error:', error);
        showAlert('Failed to save account', 'danger');
    } finally {
        hideButtonLoading('#accountModal .btn-primary');
    }
}

// Delete account
async function deleteAccount(id, name) {
    if (!confirm(`Are you sure you want to delete account "${name}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/accounts.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadAccounts(currentPage.accounts);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete account error:', error);
        showAlert('Failed to delete account', 'danger');
    } finally {
        hideLoading();
    }
}

async function editAccount(id) {
    try {
        const response = await fetch(`api/accounts.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const account = result.data;
            
            // Populate form fields
            document.getElementById('account-id').value = account.id;
            document.getElementById('account-name').value = account.account_name;
            document.getElementById('account-type').value = account.account_type;
            document.getElementById('account-industry').value = account.industry || '';
            document.getElementById('account-phone').value = account.phone || '';
            document.getElementById('account-email').value = account.email || '';
            document.getElementById('account-website').value = account.website || '';
            document.getElementById('account-billing').value = account.billing_address || '';
            document.getElementById('account-shipping').value = account.shipping_address || '';
            document.getElementById('account-revenue').value = account.annual_revenue || '';
            document.getElementById('account-employees').value = account.employees || '';
            document.getElementById('account-status').value = account.status;
            document.getElementById('account-assigned').value = account.assigned_to || '';
            
            // Update modal title
            document.getElementById('accountModalTitle').textContent = 'Edit Account';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('accountModal')).show();
        } else {
            showAlert('Error loading account: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load account error:', error);
        showAlert('Failed to load account', 'danger');
    }
}

function openAccountModal() {
    // Reset form
    document.getElementById('accountForm').reset();
    document.getElementById('account-id').value = '';
    document.getElementById('accountModalTitle').textContent = 'Add New Account';
    
    // Show modal
    new bootstrap.Modal(document.getElementById('accountModal')).show();
}

async function viewAccount(id) {
    try {
        const response = await fetch(`api/accounts.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const account = result.data;

            // Populate view modal fields
            document.getElementById('view-account-name').textContent = account.account_name;
            document.getElementById('view-account-type').textContent = account.account_type.replace('_', ' ');
            document.getElementById('view-account-industry').textContent = account.industry || '-';
            document.getElementById('view-account-phone').textContent = account.phone || '-';
            document.getElementById('view-account-email').textContent = account.email || '-';
            document.getElementById('view-account-website').textContent = account.website || '-';
            document.getElementById('view-account-billing').textContent = account.billing_address || '-';
            document.getElementById('view-account-shipping').textContent = account.shipping_address || '-';
            document.getElementById('view-account-revenue').textContent = account.annual_revenue ? `$${Number(account.annual_revenue).toLocaleString()}` : '-';
            document.getElementById('view-account-employees').textContent = account.employees || '-';
            document.getElementById('view-account-status').textContent = account.status;
            document.getElementById('view-account-assigned').textContent = account.assigned_user || 'Unassigned';

            // Show the modal
            new bootstrap.Modal(document.getElementById('viewAccountModal')).show();
        } else {
            showAlert('Error loading account: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('View account error:', error);
        showAlert('Failed to load account', 'danger');
    }
}
function setupAccountSearch() {
    // Accounts search
    let accountsSearchTimeout;
    document.getElementById('accounts-search')?.addEventListener('input', function(e) {
        clearTimeout(accountsSearchTimeout);
        accountsSearchTimeout = setTimeout(() => {
            loadAccounts(1, e.target.value);
        }, 500);
    });
}
// -----------------------------------Opportunities Functions--------------------------------------------

// Opportunities Functions
async function loadOpportunities(page = 1, search = '', stage = '', assignedTo = '') {  
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            stage: stage,
            assigned_to: assignedTo
        });
        
        
        const response = await fetch(`api/opportunities.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderOpportunitiesTable(result.data.data);
            renderPagination('opportunities', result.data.pagination);
            currentPage.opportunities = page;
        } else {
            showAlert('Error loading opportunities: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Opportunities load error:', error);
        showAlert('Failed to load opportunities', 'danger');
    } finally {
        hideLoading();
    }
}

function renderOpportunitiesTable(opportunities) {
    const tableHtml = opportunities.map(opp => {
        const closeDate = opp.close_date ? new Date(opp.close_date).toLocaleDateString() : '-';
        
        return `
            <tr>
                <td>${opp.opportunity_name}</td>
                <td>${opp.account_name || '-'}</td>
                <td>${opp.contact_name || '-'}</td>
                <td>$${Number(opp.amount).toLocaleString()}</td>
                <td><span class="status-badge status-${getOpportunityStageClass(opp.stage)}">${opp.stage.replace('_', ' ')}</span></td>
                <td>${opp.probability}%</td>
                <td>${closeDate}</td>
                <td>${opp.assigned_user || 'Unassigned'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="viewOpportunity(${opp.id})" title="View">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editOpportunity(${opp.id})" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteOpportunity(${opp.id}, '${opp.opportunity_name}')" title="Delete">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
    
    document.getElementById('opportunities-table').innerHTML = tableHtml;
}

function getOpportunityStageClass(stage) {
    const stageClasses = {
        'prospecting': 'pending',
        'qualification': 'pending',
        'needs_analysis': 'pending',
        'proposal': 'active',
        'negotiation': 'active',
        'closed_won': 'success',
        'closed_lost': 'danger'
    };
    return stageClasses[stage] || 'pending';
}

async function saveOpportunity() {
    const form = document.getElementById('opportunityForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    const isEdit = document.getElementById('opportunity-id').value;
    const url = isEdit ? `api/opportunities.php?id=${isEdit}` : 'api/opportunities.php';
    const method = isEdit ? 'PUT' : 'POST';
    
    try {
        showButtonLoading('#opportunityModal .btn-primary');
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('opportunityModal')).hide();
            loadOpportunities(currentPage.opportunities || 1);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save opportunity error:', error);
        showAlert('Failed to save opportunity', 'danger');
    } finally {
        hideButtonLoading('#opportunityModal .btn-primary');
    }
}

async function deleteOpportunity(id, name) {
    if (!confirm(`Are you sure you want to delete opportunity "${name}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/opportunities.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadOpportunities(currentPage.opportunities || 1);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete opportunity error:', error);
        showAlert('Failed to delete opportunity', 'danger');
    } finally {
        hideLoading();
    }
}

async function editOpportunity(id) {
    try {
        const response = await fetch(`api/opportunities.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const opportunity = result.data;
            
            // Populate form fields
            document.getElementById('opportunity-id').value = opportunity.id;
            document.getElementById('opportunity-name').value = opportunity.opportunity_name;
            document.getElementById('opportunity-account').value = opportunity.account_id || '';
            document.getElementById('opportunity-contact').value = opportunity.contact_id || '';
            document.getElementById('opportunity-amount').value = opportunity.amount;
            document.getElementById('opportunity-stage').value = opportunity.stage;
            document.getElementById('opportunity-probability').value = opportunity.probability;
            document.getElementById('opportunity-close-date').value = opportunity.close_date || '';
            document.getElementById('opportunity-description').value = opportunity.description || '';
            document.getElementById('opportunity-assigned').value = opportunity.assigned_to || '';
            
            // Update modal title
            document.getElementById('opportunityModalTitle').textContent = 'Edit Opportunity';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('opportunityModal')).show();
        } else {
            showAlert('Error loading opportunity: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load opportunity error:', error);
        showAlert('Failed to load opportunity', 'danger');
    }
}

function openOpportunityModal() {
    // Reset form
    document.getElementById('opportunityForm').reset();
    document.getElementById('opportunity-id').value = '';
    document.getElementById('opportunityModalTitle').textContent = 'Add New Opportunity';
    
    // Set default close date to 30 days from now
    const defaultCloseDate = new Date();
    defaultCloseDate.setDate(defaultCloseDate.getDate() + 30);
    document.getElementById('opportunity-close-date').value = defaultCloseDate.toISOString().split('T')[0];
    
    // Show modal
    new bootstrap.Modal(document.getElementById('opportunityModal')).show();
}

async function viewOpportunity(id) {
    try {
        const response = await fetch(`api/opportunities.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const opportunity = result.data;
            const closeDate = opportunity.close_date ? new Date(opportunity.close_date).toLocaleDateString() : '-';
            
            // Populate view modal fields
            document.getElementById('view-opportunity-name').textContent = opportunity.opportunity_name;
            document.getElementById('view-opportunity-account').textContent = opportunity.account_name || '-';
            document.getElementById('view-opportunity-contact').textContent = opportunity.contact_name || '-';
            document.getElementById('view-opportunity-amount').textContent = `$${Number(opportunity.amount).toLocaleString()}`;
            document.getElementById('view-opportunity-stage').textContent = opportunity.stage.replace('_', ' ');
            document.getElementById('view-opportunity-probability').textContent = `${opportunity.probability}%`;
            document.getElementById('view-opportunity-close-date').textContent = closeDate;
            document.getElementById('view-opportunity-description').textContent = opportunity.description || 'No description';
            document.getElementById('view-opportunity-assigned').textContent = opportunity.assigned_user || 'Unassigned';
            document.getElementById('view-opportunity-created').textContent = opportunity.created_by_user || 'Unknown';

            // Show modal
            new bootstrap.Modal(document.getElementById('viewOpportunityModal')).show();
        } else {
            showAlert('Error loading opportunity: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('View opportunity error:', error);
        showAlert('Failed to load opportunity', 'danger');
    }
}

// Setup opportunity search and filters
function setupOpportunitySearch() {
    // Opportunities search
    let opportunitiesSearchTimeout;
    document.getElementById('opportunities-search')?.addEventListener('input', function(e) {
        clearTimeout(opportunitiesSearchTimeout);
        opportunitiesSearchTimeout = setTimeout(() => {
            const stage = document.getElementById('opportunities-stage-filter').value;
            const assignedTo = document.getElementById('opportunities-assigned-filter').value;
            loadOpportunities(1, e.target.value, stage, assignedTo);
        }, 500);
    });
    
    // Opportunities stage filter
    document.getElementById('opportunities-stage-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('opportunities-search').value;
        const assignedTo = document.getElementById('opportunities-assigned-filter').value;
        loadOpportunities(1, search, e.target.value, assignedTo);
    });
    
    // Opportunities assigned filter
    document.getElementById('opportunities-assigned-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('opportunities-search').value;
        const stage = document.getElementById('opportunities-stage-filter').value;
        loadOpportunities(1, search, stage, e.target.value);
    });

   
}


// ------------------------------------------------------Activities Functions--------------------------------------------------------------------------

async function loadActivities(page = 1, search = '', type = '', status = '', assignedTo = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            type: type,
            status: status,
            assigned_to: assignedTo
        });
        
        const response = await fetch(`api/activities.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderActivitiesTable(result.data.data);
            renderPagination('activities', result.data.pagination);
            currentPage.activities = page;
        } else {
            showAlert('Error loading activities: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Activities load error:', error);
        showAlert('Failed to load activities', 'danger');
    } finally {
        hideLoading();
    }
}

function renderActivitiesTable(activities) {
    const tableHtml = activities.map(activity => {
        const activityDate = new Date(activity.activity_date);
        const formattedDate = activityDate.toLocaleDateString();
        const formattedTime = activityDate.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        
        return `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="activity-type-icon me-2">
                            <i class="bi ${getActivityTypeIcon(activity.activity_type)} text-${getActivityTypeColor(activity.activity_type)}"></i>
                        </div>
                        <div>
                            <div class="fw-medium">${activity.subject}</div>
                            <small class="text-muted">${activity.activity_type.charAt(0).toUpperCase() + activity.activity_type.slice(1)}</small>
                        </div>
                    </div>
                </td>
                <td>${activity.related_record || 'General'}</td>
                <td>
                    <div>${formattedDate}</div>
                    <small class="text-muted">${formattedTime}</small>
                </td>
                <td>${activity.duration ? activity.duration + ' min' : '-'}</td>
                <td><span class="status-badge status-${getActivityStatusClass(activity.status)}">${activity.status}</span></td>
                <td><span class="priority-badge priority-${activity.priority}">${activity.priority}</span></td>
                <td>${activity.assigned_user || 'Unassigned'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="viewActivity(${activity.id})" title="View">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editActivity(${activity.id})" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteActivity(${activity.id}, '${activity.subject}')" title="Delete">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
    
    document.getElementById('activities-table').innerHTML = tableHtml;
}

function getActivityTypeIcon(type) {
    const icons = {
        'call': 'bi-telephone',
        'email': 'bi-envelope',
        'meeting': 'bi-calendar-event',
        'task': 'bi-check-square',
        'note': 'bi-sticky'
    };
    return icons[type] || 'bi-activity';
}

function getActivityTypeColor(type) {
    const colors = {
        'call': 'success',
        'email': 'info',
        'meeting': 'warning',
        'task': 'primary',
        'note': 'secondary'
    };
    return colors[type] || 'secondary';
}

function getActivityStatusClass(status) {
    const statusClasses = {
        'planned': 'pending',
        'completed': 'active',
        'cancelled': 'inactive'
    };
    return statusClasses[status] || 'pending';
}

async function saveActivity() {
    const form = document.getElementById('activityForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    // Format the datetime for the backend
    if (data.activity_date && data.activity_time) {
        data.activity_date = data.activity_date + ' ' + data.activity_time + ':00';
    }
    
    // Remove the separate time field as we've combined it
    delete data.activity_time;
    
    const isEdit = document.getElementById('activity-id').value;
    const url = isEdit ? `api/activities.php?id=${isEdit}` : 'api/activities.php';
    const method = isEdit ? 'PUT' : 'POST';
    
    try {
        showButtonLoading('#activityModal .btn-primary');
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('activityModal')).hide();
            loadActivities(currentPage.activities || 1);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save activity error:', error);
        showAlert('Failed to save activity', 'danger');
    } finally {
        hideButtonLoading('#activityModal .btn-primary');
    }
}

async function deleteActivity(id, subject) {
    if (!confirm(`Are you sure you want to delete activity "${subject}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/activities.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadActivities(currentPage.activities || 1);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete activity error:', error);
        showAlert('Failed to delete activity', 'danger');
    } finally {
        hideLoading();
    }
}

async function editActivity(id) {
    try {
        const response = await fetch(`api/activities.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const activity = result.data;
            
            // Populate form fields
            document.getElementById('activity-id').value = activity.id;
            document.getElementById('activity-type').value = activity.activity_type;
            document.getElementById('activity-subject').value = activity.subject;
            document.getElementById('activity-description').value = activity.description || '';
            
            // Handle datetime splitting
            if (activity.activity_date) {
                const datetime = new Date(activity.activity_date);
                const date = datetime.toISOString().split('T')[0];
                const time = datetime.toTimeString().slice(0, 5);
                document.getElementById('activity-date').value = date;
                document.getElementById('activity-time').value = time;
            }
            
            document.getElementById('activity-duration').value = activity.duration || '';
            document.getElementById('activity-status').value = activity.status;
            document.getElementById('activity-priority').value = activity.priority;
            document.getElementById('activity-contact').value = activity.contact_id || '';
            document.getElementById('activity-lead').value = activity.lead_id || '';
            document.getElementById('activity-account').value = activity.account_id || '';
            document.getElementById('activity-opportunity').value = activity.opportunity_id || '';
            document.getElementById('activity-assigned').value = activity.assigned_user || '';
            
            // Update modal title
            document.getElementById('activityModalTitle').textContent = 'Edit Activity';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('activityModal')).show();
        } else {
            showAlert('Error loading activity: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load activity error:', error);
        showAlert('Failed to load activity', 'danger');
    }
}

function openActivityModal() {
    // Reset form
    document.getElementById('activityForm').reset();
    document.getElementById('activity-id').value = '';
    document.getElementById('activityModalTitle').textContent = 'Add New Activity';
    
    // Set default values
    const now = new Date();
    document.getElementById('activity-date').value = now.toISOString().split('T')[0];
    document.getElementById('activity-time').value = now.toTimeString().slice(0, 5);
    
    // Show modal
    new bootstrap.Modal(document.getElementById('activityModal')).show();
}

async function viewActivity(id) {
    try {
        const response = await fetch(`api/activities.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const activity = result.data;
            const activityDate = new Date(activity.activity_date);

            // Populate view modal fields
            document.getElementById('view-activity-type').innerHTML = `
                <i class="bi ${getActivityTypeIcon(activity.activity_type)} text-${getActivityTypeColor(activity.activity_type)} me-2"></i>
                ${activity.activity_type.charAt(0).toUpperCase() + activity.activity_type.slice(1)}
            `;
            document.getElementById('view-activity-subject').textContent = activity.subject;
            document.getElementById('view-activity-description').textContent = activity.description || 'No description';
            document.getElementById('view-activity-date').textContent = activityDate.toLocaleString();
            document.getElementById('view-activity-duration').textContent = activity.duration ? activity.duration + ' minutes' : 'Not specified';
            document.getElementById('view-activity-status').textContent = activity.status;
            document.getElementById('view-activity-priority').textContent = activity.priority;
            document.getElementById('view-activity-related').textContent = activity.related_record || 'General Activity';
            document.getElementById('view-activity-assigned').textContent = activity.assigned_user || 'Unassigned';
            document.getElementById('view-activity-created').textContent = activity.created_by_user || 'Unknown';

            // Show modal
            new bootstrap.Modal(document.getElementById('viewActivityModal')).show();
        } else {
            showAlert('Error loading activity: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('View activity error:', error);
        showAlert('Failed to load activity', 'danger');
    }
}

// Setup activity-specific search and filters
function setupActivitySearch() {
    // Activities search
    let activitiesSearchTimeout;
    document.getElementById('activities-search')?.addEventListener('input', function(e) {
        clearTimeout(activitiesSearchTimeout);
        activitiesSearchTimeout = setTimeout(() => {
            const type = document.getElementById('activities-type-filter').value;
            const status = document.getElementById('activities-status-filter').value;
            const assignedTo = document.getElementById('activities-assigned-filter').value;
            loadActivities(1, e.target.value, type, status, assignedTo);
        }, 500);
    });
    
    // Activities type filter
    document.getElementById('activities-type-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('activities-search').value;
        const status = document.getElementById('activities-status-filter').value;
        const assignedTo = document.getElementById('activities-assigned-filter').value;
        loadActivities(1, search, e.target.value, status, assignedTo);
    });
    
    // Activities status filter
    document.getElementById('activities-status-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('activities-search').value;
        const type = document.getElementById('activities-type-filter').value;
        const assignedTo = document.getElementById('activities-assigned-filter').value;
        loadActivities(1, search, type, e.target.value, assignedTo);
    });
    
    // Activities assigned filter
    document.getElementById('activities-assigned-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('activities-search').value;
        const type = document.getElementById('activities-type-filter').value;
        const status = document.getElementById('activities-status-filter').value;
        loadActivities(1, search, type, status, e.target.value);
    });
}

// Load related records for dropdowns
async function loadActivityRelatedRecords() {
    try {
        // Load contacts
        const contactsResponse = await fetch('api/contacts.php?limit=1000');
        if (contactsResponse.ok) {
            const contactsResult = await contactsResponse.json();
            if (contactsResult.success) {
                populateSelect('activity-contact', contactsResult.data.data, 'id', 'name', '-- Select Contact --');
            }
        }

        // Load leads
        const leadsResponse = await fetch('api/leads.php?limit=1000');
        if (leadsResponse.ok) {
            const leadsResult = await leadsResponse.json();
            if (leadsResult.success) {
                populateSelect('activity-lead', leadsResult.data.data, 'id', 'lead_name', '-- Select Lead --');
            }
        }

        // Load accounts
        const accountsResponse = await fetch('api/accounts.php?limit=1000');
        if (accountsResponse.ok) {
            const accountsResult = await accountsResponse.json();
            if (accountsResult.success) {
                populateSelect('activity-account', accountsResult.data.data, 'id', 'account_name', '-- Select Account --');
            }
        }

        // Load opportunities
        const opportunitiesResponse = await fetch('api/opportunities.php?limit=1000');
        if (opportunitiesResponse.ok) {
            const opportunitiesResult = await opportunitiesResponse.json();
            if (opportunitiesResult.success) {
                populateSelect('activity-opportunity', opportunitiesResult.data.data, 'id', 'opportunity_name', '-- Select Opportunity --');
            }
        }
    } catch (error) {
        console.error('Error loading related records:', error);
    }
}

function populateSelect(selectId, data, valueField, textField, defaultOption) {
    const select = document.getElementById(selectId);
    if (!select) return;
    
    select.innerHTML = `<option value="">${defaultOption}</option>`;
    data.forEach(item => {
        const option = document.createElement('option');
        option.value = item[valueField];
        option.textContent = item[textField];
        select.appendChild(option);
    });
}

// Update changePage function to handle activities
function changeActivityPage(page) {
    const search = document.getElementById('activities-search').value;
    const type = document.getElementById('activities-type-filter').value;
    const status = document.getElementById('activities-status-filter').value;
    const assignedTo = document.getElementById('activities-assigned-filter').value;
    loadActivities(page, search, type, status, assignedTo);
}

// Initialize activities when the page loads
document.addEventListener('DOMContentLoaded', function() {
    setupActivitySearch();
    
    // Load related records when activity modal is opened
    document.getElementById('activityModal')?.addEventListener('show.bs.modal', function() {
        loadActivityRelatedRecords();
    });
    
    // Update the original changePage function to handle activities
    const originalChangePage = window.changePage;
    window.changePage = function(type, page) {
        if (type === 'activities') {
            changeActivityPage(page);
        } else if (originalChangePage) {
            originalChangePage(type, page);
        }
    };
    
    // Add activities to current page tracking
    
});

    
    // Load related records when activity modal is opened
    const activityModal = document.getElementById('activityModal');
    if (activityModal) {
        activityModal.addEventListener('show.bs.modal', function() {
            loadActivityRelatedRecords();
        });
    }
    
    // Clear related record selections when one is selected (only one should be selected at a time)
    const relatedSelects = ['activity-contact', 'activity-lead', 'activity-account', 'activity-opportunity'];
    relatedSelects.forEach(selectId => {
        const select = document.getElementById(selectId);
        if (select) {
            select.addEventListener('change', function() {
                if (this.value) {
                    // Clear other related record selections
                    relatedSelects.forEach(otherId => {
                        if (otherId !== selectId) {
                            const otherSelect = document.getElementById(otherId);
                            if (otherSelect) {
                                otherSelect.value = '';
                            }
                        }
                    });
                }
            });
        }
    });
// }

// ----------------------------------------------------------users------------------------------------------------------------------------------

// Add to existing app.js file - User Management Functions

// ---------------------------------------------------Users Functions-----------------------------------------------------------

// Fixed JavaScript for user management
async function loadUsers(page = 1, search = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search
        });
       
        const response = await fetch(`api/users.php?${params}`);
        const result = await response.json();
       
        if (result.success) {
            renderUsersTable(result.data.data);
            renderPagination('users', result.data.pagination);
            currentPage.users = page;
        } else {
            showAlert('Error loading users: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Users load error:', error);
        showAlert('Failed to load users', 'danger');
    } finally {
        hideLoading();
    }
}

function renderUsersTable(users) {
    const tableHtml = users.map(user => `
        <tr>
            <td>${user.full_name}</td>
            <td>${user.email}</td>
            <td><span class="badge bg-${getRoleBadgeColor(user.role)}">${user.role.toUpperCase()}</span></td>
            <td>${user.department || '-'}</td>
            <td><span class="status-badge status-${user.status}">${user.status}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="viewUser(${user.id})" title="View">
                    <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-warning me-1" onclick="editUser(${user.id})" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id}, '${user.full_name}')" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
   
    document.getElementById('users-table').innerHTML = tableHtml;
}

function getRoleBadgeColor(role) {
    const colors = {
        'admin': 'danger',
        'manager': 'warning',
        'user': 'primary'
    };
    return colors[role] || 'secondary';
}

// FIXED: Save user function with better error handling and permission sync
async function saveUser() {
    const form = document.getElementById('userForm');
    const formData = new FormData(form);
   
    // Convert FormData to object and handle permissions
    const data = {};
    const permissions = {};
   
    for (let [key, value] of formData.entries()) {
        if (key.startsWith('permissions[')) {
            // Parse permissions[module][action] format
            const matches = key.match(/permissions\[([^\]]+)\]\[([^\]]+)\]/);
            if (matches) {
                const module = matches[1];
                const action = matches[2];
                if (!permissions[module]) {
                    permissions[module] = {};
                }
                permissions[module][action] = value === '1';
            }
        } else {
            data[key] = value;
        }
    }
   
    data.permissions = permissions;
   
    // Debug: Log what we're sending
    console.log('Saving user data:', data);
   
    const isEdit = document.getElementById('user-id').value;
    const url = isEdit ? `api/users.php?id=${isEdit}` : 'api/users.php';
    const method = isEdit ? 'PUT' : 'POST';
   
    try {
        showButtonLoading('#userModal .btn-primary');
       
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
       
        const result = await response.json();
       
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
            loadUsers(currentPage.users);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
            console.error('Save user error response:', result);
        }
    } catch (error) {
        console.error('Save user error:', error);
        showAlert('Failed to save user', 'danger');
    } finally {
        hideButtonLoading('#userModal .btn-primary');
    }
}

async function deleteUser(id, name) {
    if (!confirm(`Are you sure you want to delete user "${name}"?`)) {
        return;
    }
   
    try {
        showLoading();
        const response = await fetch(`api/users.php?id=${id}`, {
            method: 'DELETE'
        });
       
        const result = await response.json();
       
        if (result.success) {
            showAlert(result.message, 'success');
            loadUsers(currentPage.users);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete user error:', error);
        showAlert('Failed to delete user', 'danger');
    } finally {
        hideLoading();
    }
}

// FIXED: Edit user function with better permission loading
async function editUser(id) {
    try {
        showLoading();
       
        // First get user data
        const userResponse = await fetch(`api/users.php?id=${id}`);
        const userResult = await userResponse.json();
       
        if (!userResult.success) {
            showAlert('Error loading user: ' + userResult.message, 'danger');
            return;
        }
       
        const user = userResult.data;
       
        // Then get user permissions
        const permResponse = await fetch(`api/permissions.php?user_id=${id}`);
        const permResult = await permResponse.json();
       
        // console.log('User data:', user);
        // console.log('Permission data:', permResult);
       
        // Populate form fields
        document.getElementById('user-id').value = user.id;
        document.getElementById('user-fullname').value = user.full_name;
        document.getElementById('user-email').value = user.email;
        document.getElementById('user-username').value = user.username;
        document.getElementById('user-role').value = user.role;
        document.getElementById('user-department').value = user.department || '';
        document.getElementById('user-phone').value = user.phone || '';
        document.getElementById('user-status').value = user.status;
       
        // Clear password field for editing
        document.getElementById('user-password').value = '';
        document.getElementById('user-password').removeAttribute('required');
       
        // Clear all permissions first
        clearAllPermissions();
       
        // Set permissions if they exist
        if (permResult.success && permResult.data) {
            Object.entries(permResult.data).forEach(([module, perms]) => {
                Object.entries(perms).forEach(([action, value]) => {
                    const checkbox = document.querySelector(`input[name="permissions[${module}][${action}]"]`);
                    if (checkbox && value) {
                        checkbox.checked = true;
                    }
                });
            });
        }
       
        // Update modal title
        document.getElementById('userModalTitle').textContent = 'Edit User';
       
        // Show modal
        new bootstrap.Modal(document.getElementById('userModal')).show();
    } catch (error) {
        console.error('Load user error:', error);
        showAlert('Failed to load user', 'danger');
    } finally {
        hideLoading();
    }
}

// view users
async function viewUser(id) {
    try {
        showLoading();
       
        // First fetch user data
        const userResponse = await fetch(`api/users.php?id=${id}`);
        const userResult = await userResponse.json();

        if (!userResult.success) {
            showAlert('Error loading user: ' + userResult.message, 'danger');
            return;
        }

        // Then fetch permissions
        const permResponse = await fetch(`api/permissions.php?user_id=${id}`);
        const permResult = await permResponse.json();

        const user = userResult.data;
        const permissions = permResult.success ? permResult.data : {};

        console.log('Viewing user permissions:', permissions);

        // Populate view modal
        document.getElementById('view-user-fullname').textContent = user.full_name;
        document.getElementById('view-user-username').textContent = user.username;
        document.getElementById('view-user-email').textContent = user.email;
        document.getElementById('view-user-department').textContent = user.department || '-';
        document.getElementById('view-user-phone').textContent = user.phone || '-';
        document.getElementById('view-user-role').textContent = user.role.toUpperCase();
        document.getElementById('view-user-status').textContent = user.status.toUpperCase();

        // Display permissions
        let permissionsHtml = '';
        if (Object.keys(permissions).length > 0) {
            Object.entries(permissions).forEach(([module, perms]) => {
                const activePerms = Object.entries(perms)
                    .filter(([action, value]) => value)
                    .map(([action]) => action.charAt(0).toUpperCase() + action.slice(1));
               
                if (activePerms.length > 0) {
                    permissionsHtml += `
                        <div class="permission-module mb-2">
                            <strong>${module.charAt(0).toUpperCase() + module.slice(1)}:</strong>
                            <span class="ms-2">${activePerms.join(', ')}</span>
                        </div>
                    `;
                }
            });
        }
       
        if (!permissionsHtml) {
            permissionsHtml = '<p class="text-muted">No permissions assigned</p>';
        }
       
        document.getElementById('view-user-permissions').innerHTML = permissionsHtml;

        // Show modal
        new bootstrap.Modal(document.getElementById('viewUserModal')).show();
    } catch (error) {
        console.error('View user error:', error);
        showAlert('Failed to load user', 'danger');
    } finally {
        hideLoading();
    }
}

function openUserModal() {
    // Reset form
    document.getElementById('userForm').reset();
    document.getElementById('user-id').value = '';
    document.getElementById('userModalTitle').textContent = 'Add New User';
   
    // Make password required for new users
    document.getElementById('user-password').setAttribute('required', 'required');
   
    // Clear all permissions
    clearAllPermissions();
   
    // Show modal
    new bootstrap.Modal(document.getElementById('userModal')).show();
}

// Permission helper functions
function selectAllPermissions() {
    const checkboxes = document.querySelectorAll('#userModal input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
}

function clearAllPermissions() {
    const checkboxes = document.querySelectorAll('#userModal input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
}

function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const button = field.parentNode.querySelector('.password-toggle i');
   
    if (field.type === 'password') {
        field.type = 'text';
        button.className = 'bi bi-eye-slash';
    } else {
        field.type = 'password';
        button.className = 'bi bi-eye';
    }
}

function setupUserSearch() {
    let usersSearchTimeout;
    document.getElementById('users-search')?.addEventListener('input', function(e) {
        clearTimeout(usersSearchTimeout);
        usersSearchTimeout = setTimeout(() => {
            loadUsers(1, e.target.value);
        }, 500);
    });
}
 


// ADDITIONAL: Function to test permissions (for debugging)
async function testUserPermissions(userId) {
    try {
        const response = await fetch(`api/permissions.php?user_id=${userId}`);
        const result = await response.json();
       
        console.log('Permission test result:', result);
        return result;
    } catch (error) {
        console.error('Permission test error:', error);
        return null;
    }
}

// -------------------------------------------------campaigns functions-------------------------------------------------------------

// Campaigns Functions
async function loadCampaigns(page = 1, search = '', status = '', type = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            status: status,
            type: type
        });
        
        const response = await fetch(`api/campaigns.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderCampaignsTable(result.data.data);
            renderPagination('campaigns', result.data.pagination);
            currentPage.campaigns = page;
        } else {
            showAlert('Error loading campaigns: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Campaigns load error:', error);
        showAlert('Failed to load campaigns', 'danger');
    } finally {
        hideLoading();
    }
}

function renderCampaignsTable(campaigns) {
    const tableHtml = campaigns.map(campaign => {
        const startDate = campaign.start_date ? new Date(campaign.start_date).toLocaleDateString() : '-';
        const endDate = campaign.end_date ? new Date(campaign.end_date).toLocaleDateString() : '-';
        const budget = campaign.budget ? `$${Number(campaign.budget).toLocaleString()}` : '-';
        
        return `
            <tr>
                <td>${campaign.campaign_name}</td>
                <td><span class="badge bg-secondary">${campaign.campaign_code || '-'}</span></td>
                <td><span class="badge bg-info">${campaign.campaign_type.replace('_', ' ')}</span></td>
                <td><span class="status-badge status-${campaign.status}">${campaign.status}</span></td>
                <td>${startDate}</td>
                <td>${endDate}</td>
                <td>${budget}</td>
                <td>${campaign.total_members || 0}</td>
                <td>${campaign.total_responses || 0}</td>
                <td>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" role="progressbar" style="width: ${campaign.progress || 0}%;" 
                             aria-valuenow="${campaign.progress || 0}" aria-valuemin="0" aria-valuemax="100">
                        </div>
                    </div>
                    <small>${campaign.progress || 0}%</small>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="viewCampaign(${campaign.id})" title="View">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editCampaign(${campaign.id})" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCampaign(${campaign.id}, '${campaign.campaign_name}')" title="Delete">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
    
    document.getElementById('campaigns-table').innerHTML = tableHtml;
}

async function saveCampaign() {
    const form = document.getElementById('campaignForm');
    const formData = new FormData(form);
    
    // Collect member data
    const members = [];
    const memberRows = document.querySelectorAll('#members-table tbody tr');
    memberRows.forEach(row => {
        const typeSelect = row.querySelector('.member-type');
        const entitySelect = row.querySelector('.member-entity');
        const statusSelect = row.querySelector('.member-status');
        
        if (typeSelect && entitySelect && entitySelect.value) {
            const member = {
                status: statusSelect.value
            };
            
            if (typeSelect.value === 'contact') {
                member.contact_id = entitySelect.value;
            } else {
                member.lead_id = entitySelect.value;
            }
            
            members.push(member);
        }
    });
    
    const data = Object.fromEntries(formData);
    data.members = members;
    
    const isEdit = document.getElementById('campaign-id').value;
    const url = isEdit ? `api/campaigns.php?id=${isEdit}` : 'api/campaigns.php';
    const method = isEdit ? 'PUT' : 'POST';
    
    try {
        showButtonLoading('#campaignModal .btn-primary');
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('campaignModal')).hide();
            loadCampaigns(currentPage.campaigns || 1);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save campaign error:', error);
        showAlert('Failed to save campaign', 'danger');
    } finally {
        hideButtonLoading('#campaignModal .btn-primary');
    }
}

async function deleteCampaign(id, name) {
    if (!confirm(`Are you sure you want to delete campaign "${name}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/campaigns.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadCampaigns(currentPage.campaigns || 1);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete campaign error:', error);
        showAlert('Failed to delete campaign', 'danger');
    } finally {
        hideLoading();
    }
}

async function editCampaign(id) {
    try {
        const response = await fetch(`api/campaigns.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const campaign = result.data;
            
            // Populate form fields
            document.getElementById('campaign-id').value = campaign.id;
            document.getElementById('campaign-name').value = campaign.campaign_name;
            document.getElementById('campaign-code').value = campaign.campaign_code || '';
            document.getElementById('campaign-type').value = campaign.campaign_type;
            document.getElementById('campaign-status').value = campaign.status;
            document.getElementById('campaign-progress').value = campaign.progress || 0;
            document.getElementById('campaign-start-date').value = campaign.start_date || '';
            document.getElementById('campaign-end-date').value = campaign.end_date || '';
            document.getElementById('campaign-budget').value = campaign.budget || '';
            document.getElementById('campaign-expected-response').value = campaign.expected_response || '';
            document.getElementById('campaign-expected-revenue').value = campaign.expected_revenue || '';
            document.getElementById('campaign-target-audience').value = campaign.target_audience || '';
            document.getElementById('campaign-description').value = campaign.description || '';
            document.getElementById('campaign-notes').value = campaign.notes || '';
            document.getElementById('campaign-assigned').value = campaign.assigned_to || '';
            
            // Populate members table
            const membersTable = document.getElementById('members-table').querySelector('tbody');
            membersTable.innerHTML = '';
            
            if (campaign.members && campaign.members.length > 0) {
                campaign.members.forEach(member => {
                    addMemberRow(member);
                });
            }
            
            // Update modal title
            document.getElementById('campaignModalTitle').textContent = 'Edit Campaign';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('campaignModal')).show();
        } else {
            showAlert('Error loading campaign: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load campaign error:', error);
        showAlert('Failed to load campaign', 'danger');
    }
}

function openCampaignModal() {
    // Reset form
    document.getElementById('campaignForm').reset();
    document.getElementById('campaign-id').value = '';
    document.getElementById('campaignModalTitle').textContent = 'Add New Campaign';
    
    // Clear members table
    document.getElementById('members-table').querySelector('tbody').innerHTML = '';
    
    // Show modal
    new bootstrap.Modal(document.getElementById('campaignModal')).show();
}

function addMemberRow(memberData = null) {
    const membersTable = document.getElementById('members-table').querySelector('tbody');
    const row = document.createElement('tr');
    
    const type = memberData ? (memberData.contact_id ? 'contact' : 'lead') : 'contact';
    const entityId = memberData ? (memberData.contact_id || memberData.lead_id) : '';
    const status = memberData ? memberData.status : 'sent';
    
    row.innerHTML = `
        <td>
            <select class="form-select form-select-sm member-type" onchange="updateMemberEntities(this)">
                <option value="contact" ${type === 'contact' ? 'selected' : ''}>Contact</option>
                <option value="lead" ${type === 'lead' ? 'selected' : ''}>Lead</option>
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm member-entity" required>
                <option value="">-- Select --</option>
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm member-status">
                <option value="sent" ${status === 'sent' ? 'selected' : ''}>Sent</option>
                <option value="opened" ${status === 'opened' ? 'selected' : ''}>Opened</option>
                <option value="responded" ${status === 'responded' ? 'selected' : ''}>Responded</option>
                <option value="unsubscribed" ${status === 'unsubscribed' ? 'selected' : ''}>Unsubscribed</option>
            </select>
        </td>
        <td>
            <button class="btn btn-sm btn-outline-danger remove-member" onclick="this.closest('tr').remove()" title="Remove">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    `;
    
    membersTable.appendChild(row);
    
    // Populate the entity dropdown after the row is added
    updateMemberEntities(row.querySelector('.member-type'), entityId);
}

async function updateMemberEntities(selectElement, selectedId = '') {
    const row = selectElement.closest('tr');
    const entitySelect = row.querySelector('.member-entity');
    const type = selectElement.value;
    
    try {
        let response, result;
        
        if (type === 'contact') {
            response = await fetch('api/contacts.php?limit=1000');
        } else {
            response = await fetch('api/leads.php?limit=1000');
        }
        
        result = await response.json();
        
        if (result.success) {
            entitySelect.innerHTML = '<option value="">-- Select --</option>';
            
            result.data.data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = type === 'contact' ? item.name : item.lead_name;
                if (item.id == selectedId) {
                    option.selected = true;
                }
                entitySelect.appendChild(option);
            });
        } else {
            showAlert(`Error loading ${type}s: ${result.message}`, 'danger');
        }
    } catch (error) {
        console.error(`Error loading ${type}s:`, error);
        showAlert(`Failed to load ${type}s`, 'danger');
    }
}

function setupCampaignSearch() {
    let campaignsSearchTimeout;
    
    // Campaigns search
    document.getElementById('campaigns-search')?.addEventListener('input', function(e) {
        clearTimeout(campaignsSearchTimeout);
        campaignsSearchTimeout = setTimeout(() => {
            const status = document.getElementById('campaigns-status-filter')?.value || '';
            const type = document.getElementById('campaigns-type-filter')?.value || '';
            loadCampaigns(1, e.target.value, status, type);
        }, 500);
    });
    
    // Campaigns status filter
    document.getElementById('campaigns-status-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('campaigns-search')?.value || '';
        const type = document.getElementById('campaigns-type-filter')?.value || '';
        loadCampaigns(1, search, e.target.value, type);
    });
    
    // Campaigns type filter
    document.getElementById('campaigns-type-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('campaigns-search')?.value || '';
        const status = document.getElementById('campaigns-status-filter')?.value || '';
        loadCampaigns(1, search, status, e.target.value);
    });
}

async function viewCampaign(id) {
    try {
        // Check if modal exists (permission check)
        if (!document.getElementById('viewCampaignModal')) {
            showAlert('You do not have permission to view campaigns.', 'danger');
            return;
        }

        const response = await fetch(`api/campaigns.php?id=${id}`);
        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Unknown error from API');
        }

        const campaign = result.data;
        if (!campaign) {
            throw new Error('No campaign data returned');
        }

        // Format dates and numbers
        const startDate = campaign.start_date ? new Date(campaign.start_date).toLocaleDateString() : '-';
        const endDate = campaign.end_date ? new Date(campaign.end_date).toLocaleDateString() : '-';
        const budget = campaign.budget ? `$${Number(campaign.budget).toLocaleString()}` : '-';
        const expectedRevenue = campaign.expected_revenue ? `$${Number(campaign.expected_revenue).toLocaleString()}` : '-';

        // Populate view modal fields
        document.getElementById('view-campaign-name').textContent = campaign.campaign_name || '-';
        document.getElementById('view-campaign-code').textContent = campaign.campaign_code || '-';
        document.getElementById('view-campaign-type').textContent = campaign.campaign_type ? campaign.campaign_type.replace('_', ' ') : '-';
        document.getElementById('view-campaign-status').textContent = campaign.status || '-';
        document.getElementById('view-campaign-progress').textContent = campaign.progress ? `${campaign.progress}%` : '0%';
        document.getElementById('view-campaign-start-date').textContent = startDate;
        document.getElementById('view-campaign-end-date').textContent = endDate;
        document.getElementById('view-campaign-budget').textContent = budget;
        document.getElementById('view-campaign-expected-responses').textContent = campaign.expected_response || '-';
        document.getElementById('view-campaign-expected-revenue').textContent = expectedRevenue;
        document.getElementById('view-campaign-target-audience').textContent = campaign.target_audience || '-';
        document.getElementById('view-campaign-description').textContent = campaign.description || 'No description';
        document.getElementById('view-campaign-notes').textContent = campaign.notes || 'No notes';
        document.getElementById('view-campaign-assigned').textContent = campaign.assigned_user || 'Unassigned';

        // Populate members list
        const membersList = document.getElementById('view-campaign-members');
        membersList.innerHTML = '';
        if (campaign.members && Array.isArray(campaign.members) && campaign.members.length > 0) {
            campaign.members.forEach(member => {
                const li = document.createElement('li');
                li.className = 'list-group-item';
                // Determine member type based on contact_id or lead_id
                const memberType = member.contact_id ? 'Contact' : 'Lead';
                li.textContent = `${member.member_name || 'Unknown'},[${memberType}, Status: ${member.status || 'N/A'}]`;
                membersList.appendChild(li);
            });
        } else {
            membersList.innerHTML = '<li class="list-group-item text-muted">No members assigned</li>';
        }

        // Show modal
        new bootstrap.Modal(document.getElementById('viewCampaignModal')).show();
    } catch (error) {
        console.error('View campaign error:', error);
        showAlert(`Failed to load campaign: ${error.message}`, 'danger');
    }
}


// --------------------------------------------------reports functions---------------------------------------------------

// Reports Functions
let reportsCharts = {};

// Load Reports Data
async function loadReports(page = 1, search = '', type = '') {
    try {
        showLoading();
        const params = new URLSearchParams({
            page: page,
            limit: 10,
            search: search,
            type: type
        });
        
        const response = await fetch(`api/reports.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            renderReportsTable(result.data.data);
            renderPagination('reports', result.data.pagination);
            loadReportsStats(result.data.stats);
            currentPage.reports = page;
        } else {
            showAlert('Error loading reports: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Reports load error:', error);
        showAlert('Failed to load reports', 'danger');
    } finally {
        hideLoading();
    }
}

// Render Reports Table
function renderReportsTable(reports) {
    const tableHtml = reports.map(report => `
        <tr>
            <td>
                <div class="fw-bold">${report.report_name}</div>
                <small class="text-muted">${report.description || ''}</small>
            </td>
            <td><span class="badge bg-info">${report.report_type.replace('_', ' ')}</span></td>
            <td>${report.schedule_type || 'Manual'}</td>
            <td>${report.last_run_at ? formatDate(report.last_run_at) : 'Never'}</td>
            <td><span class="status-badge status-${report.status}">${report.status}</span></td>
            <td>${report.created_by_user || 'System'}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="viewReport(${report.id})" title="View Report">
                    <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-success me-1" onclick="runReport(${report.id})" title="Run Report">
                    <i class="bi bi-play"></i>
                </button>
                <button class="btn btn-sm btn-outline-warning me-1" onclick="editReport(${report.id})" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteReport(${report.id}, '${report.report_name}')" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    document.getElementById('reports-table').innerHTML = tableHtml;
}

// Load Reports Statistics
function loadReportsStats(stats) {
    if (stats) {
        document.getElementById('total-reports').textContent = stats.total_reports || 0;
        document.getElementById('active-reports').textContent = stats.active_reports || 0;
        document.getElementById('weekly-reports').textContent = stats.weekly_reports || 0;
        document.getElementById('report-views').textContent = stats.report_views || 0;
    }
}

// Open Report Modal
function openReportModal() {
    // Reset form
    document.getElementById('reportForm').reset();
    document.getElementById('report-id').value = '';
    document.getElementById('reportModalTitle').textContent = 'Create New Report';
    
    // Set default dates
    const today = new Date();
    const lastMonth = new Date(today.getFullYear(), today.getMonth() - 1, today.getDate());
    
    document.getElementById('report-date-from').value = formatDateForInput(lastMonth);
    document.getElementById('report-date-to').value = formatDateForInput(today);
    
    // Show modal
    new bootstrap.Modal(document.getElementById('reportModal')).show();
}

// Save Report
async function saveReport() {
    const form = document.getElementById('reportForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    const isEdit = document.getElementById('report-id').value;
    const url = isEdit ? `api/reports.php?id=${isEdit}` : 'api/reports.php';
    const method = isEdit ? 'PUT' : 'POST';
    
    try {
        showButtonLoading('#reportModal .btn-primary');
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('reportModal')).hide();
            loadReports(currentPage.reports);
            form.reset();
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Save report error:', error);
        showAlert('Failed to save report', 'danger');
    } finally {
        hideButtonLoading('#reportModal .btn-primary');
    }
}

// Generate Report
async function generateReport() {
    const reportId = document.getElementById('report-id').value;
    
    try {
        showButtonLoading('#reportModal .btn-success');
        
        const response = await fetch(`api/reports.php?action=generate&id=${reportId}`, {
            method: 'POST'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert('Report generated successfully', 'success');
            bootstrap.Modal.getInstance(document.getElementById('reportModal')).hide();
            
            // Show the generated report
            if (result.data) {
                viewReportData(result.data);
            }
        } else {
            showAlert('Error generating report: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Generate report error:', error);
        showAlert('Failed to generate report', 'danger');
    } finally {
        hideButtonLoading('#reportModal .btn-success');
    }
}

// View Report
async function viewReport(id) {
    try {
        showLoading();
        const response = await fetch(`api/reports.php?id=${id}&action=view`);
        const result = await response.json();
        
        if (result.success) {
            viewReportData(result.data);
        } else {
            showAlert('Error loading report: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('View report error:', error);
        showAlert('Failed to load report', 'danger');
    } finally {
        hideLoading();
    }
}

// View Report Data in Modal
function viewReportData(reportData) {
    const modal = document.getElementById('viewReportModal');
    const content = document.getElementById('report-content');
    
    document.getElementById('viewReportModalTitle').textContent = reportData.report_name || 'Report';
    
    let html = `
        <div class="report-header mb-4">
            <h4>${reportData.report_name}</h4>
            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted">
                        <strong>Type:</strong> ${reportData.report_type}<br>
                        <strong>Generated:</strong> ${new Date().toLocaleString()}<br>
                        <strong>Period:</strong> ${reportData.date_from || 'N/A'} to ${reportData.date_to || 'N/A'}
                    </small>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">
                        <strong>Total Records:</strong> ${reportData.total_records || 0}<br>
                        <strong>Created By:</strong> ${reportData.created_by_user || 'System'}
                    </small>
                </div>
            </div>
        </div>
    `;
    
    // Add summary cards if available
    if (reportData.summary) {
        html += `
            <div class="row mb-4">
                ${Object.entries(reportData.summary).map(([key, value]) => `
                    <div class="col-md-3 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">${value}</h5>
                                <p class="card-text">${key.replace('_', ' ').toUpperCase()}</p>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }
    
    // Add chart if available
    if (reportData.chart_data) {
        html += `
            <div class="mb-4">
                <canvas id="reportChart" style="max-height: 400px;"></canvas>
            </div>
        `;
    }
    
    // Add data table
    if (reportData.data && reportData.data.length > 0) {
        const headers = Object.keys(reportData.data[0]);
        html += `
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            ${headers.map(header => `<th>${header.replace('_', ' ').toUpperCase()}</th>`).join('')}
                        </tr>
                    </thead>
                    <tbody>
                        ${reportData.data.map(row => `
                            <tr>
                                ${headers.map(header => `<td>${row[header] || '-'}</td>`).join('')}
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }
    
    content.innerHTML = html;
    
    // Create chart if data is available
    if (reportData.chart_data) {
        setTimeout(() => {
            createReportChart(reportData.chart_data, reportData.report_type);
        }, 100);
    }
    
    new bootstrap.Modal(modal).show();
}
-// Create Report Chart

function createReportChart(chartData, reportType) {
   const ctx = document.getElementById('reportChart');
    if (!ctx) return;

    // Destroy existing chart if it exists
    if (reportsCharts.reportChart) {
        reportsCharts.reportChart.destroy();
    }

    let chartConfig = {
        type: 'bar',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: `${reportType.replace('_', ' ').toUpperCase()} Report`
                }
            }
        }
    };

    // Customize chart based on report type
    if (reportType === 'sales' || reportType === 'performance') {
        chartConfig.type = 'line';
        chartConfig.options.scales = {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '$' + value.toLocaleString();
                    }
                }
            }
        };
    } else if (reportType === 'leads') {
        chartConfig.type = 'doughnut';
    }

    reportsCharts.reportChart = new Chart(ctx, chartConfig);
}

// Run Report
async function runReport(id) {
    try {
        showLoading();
        const response = await fetch(`api/reports.php?action=run&id=${id}`, {
            method: 'POST'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert('Report executed successfully', 'success');
            loadReports(currentPage.reports);
            
            if (result.data) {
                viewReportData(result.data);
            }
        } else {
            showAlert('Error running report: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Run report error:', error);
        showAlert('Failed to run report', 'danger');
    } finally {
        hideLoading();
    }
}

// Edit Report
async function editReport(id) {
    try {
        const response = await fetch(`api/reports.php?id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            const report = result.data;
            
            // Populate form fields
            document.getElementById('report-id').value = report.id;
            document.getElementById('report-name').value = report.report_name;
            document.getElementById('report-type').value = report.report_type;
            document.getElementById('report-date-range').value = report.date_range || 'last_30_days';
            document.getElementById('report-date-from').value = report.date_from || '';
            document.getElementById('report-date-to').value = report.date_to || '';
            document.getElementById('report-assigned').value = report.assigned_to || '';
            document.getElementById('report-status-filter').value = report.status_filter || '';
            document.getElementById('report-description').value = report.description || '';
            document.getElementById('report-schedule').value = report.schedule_type || 'manual';
            document.getElementById('report-status').value = report.status || 'active';
            
            // Update modal title
            document.getElementById('reportModalTitle').textContent = 'Edit Report';
            
            // Show modal
            new bootstrap.Modal(document.getElementById('reportModal')).show();
        } else {
            showAlert('Error loading report: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Load report error:', error);
        showAlert('Failed to load report', 'danger');
    }
}

// Delete Report
async function deleteReport(id, name) {
    if (!confirm(`Are you sure you want to delete report "${name}"?`)) {
        return;
    }
    
    try {
        showLoading();
        const response = await fetch(`api/reports.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            loadReports(currentPage.reports);
        } else {
            showAlert('Error: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Delete report error:', error);
        showAlert('Failed to delete report', 'danger');
    } finally {
        hideLoading();
    }
}

// Generate Quick Reports
async function generateQuickReport(type) {
    try {
        showLoading();
        const response = await fetch(`api/reports.php?action=quick&type=${type}`, {
            method: 'POST'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert('Quick report generated', 'success');
            
            // Create download link
            const blob = new Blob([JSON.stringify(result.data, null, 2)], { type: 'application/json' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${type}_report_${new Date().toISOString().split('T')[0]}.json`;
            a.click();
            window.URL.revokeObjectURL(url);
        } else {
            showAlert('Error generating report: ' + result.message, 'danger');
        }
    } catch (error) {
        console.error('Quick report error:', error);
        showAlert('Failed to generate quick report', 'danger');
    } finally {
        hideLoading();
    }
}

// Export Report
function exportReport() {
    const reportContent = document.getElementById('report-content');
    const reportTitle = document.getElementById('viewReportModalTitle').textContent;
    
    // Create a new window for printing
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${reportTitle}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { padding: 20px; }
                .no-print { display: none !important; }
                @media print {
                    .btn { display: none !important; }
                }
            </style>
        </head>
        <body>
            <div class="container-fluid">
                <h2>${reportTitle}</h2>
                <p><small>Generated on: ${new Date().toLocaleString()}</small></p>
                ${reportContent.innerHTML}
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 500);
}

// Print Report
function printReport() {
    window.print();
}

// Load Quick Charts for Dashboard
async function loadQuickCharts() {
    try {
        const response = await fetch('api/reports.php?action=quick_charts');
        const result = await response.json();
        
        if (result.success) {
            if (result.data.sales_chart) {
                renderQuickSalesChart(result.data.sales_chart);
            }
            if (result.data.leads_chart) {
                renderQuickLeadsChart(result.data.leads_chart);
            }
        } else {
            console.error('Failed to load quick charts:', result.message);
        }
    } catch (error) {
        console.error('Quick charts load error:', error);
    }
}

// Render Quick Sales Chart
function renderQuickSalesChart(salesData) {
    const ctx = document.getElementById('quickSalesChart');
    if (!ctx) return;
    
     if (dashboardCharts.salesChart) {
        dashboardCharts.salesChart.destroy();
    }
    
    dashboardCharts.salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: salesData.map(item => item.month),
            datasets: [{
                label: 'Revenue ($)',
                data: salesData.map(item => item.revenue),
                borderColor: '#435ebe',
                backgroundColor: 'rgba(67, 94, 190, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Revenue: $' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

// Render Quick Leads Chart
function renderQuickLeadsChart(leadsData) {
    const ctx = document.getElementById('quickLeadsChart');
    if (!ctx) return;
    
    // Destroy existing chart if it exists
    if (reportsCharts.quickLeadsChart) {
        reportsCharts.quickLeadsChart.destroy();
    }
    
    const colors = ['#435ebe', '#198754', '#ffc107', '#dc3545', '#0dcaf0', '#6f42c1'];
    
    reportsCharts.quickLeadsChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: leadsData.labels || [],
            datasets: [{
                data: leadsData.data || [],
                backgroundColor: colors.slice(0, (leadsData.labels || []).length),
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Setup Report Search
function setupReportSearch() {
    // Reports search
    let reportsSearchTimeout;
    document.getElementById('reports-search')?.addEventListener('input', function(e) {
        clearTimeout(reportsSearchTimeout);
        reportsSearchTimeout = setTimeout(() => {
            const type = document.getElementById('reports-type-filter').value;
            loadReports(1, e.target.value, type);
        }, 500);
    });

    // Reports type filter
    document.getElementById('reports-type-filter')?.addEventListener('change', function(e) {
        const search = document.getElementById('reports-search').value;
        loadReports(1, search, e.target.value);
    });
    
    // Date range change handler
    document.getElementById('report-date-range')?.addEventListener('change', function(e) {
        const customFields = document.querySelectorAll('#report-date-from, #report-date-to');
        if (e.target.value === 'custom') {
            customFields.forEach(field => field.style.display = 'block');
        } else {
            customFields.forEach(field => field.style.display = 'none');
            
            // Set predefined date ranges
            const today = new Date();
            let fromDate = new Date();
            
            switch(e.target.value) {
                case 'last_7_days':
                    fromDate.setDate(today.getDate() - 7);
                    break;
                case 'last_30_days':
                    fromDate.setDate(today.getDate() - 30);
                    break;
                case 'last_90_days':
                    fromDate.setDate(today.getDate() - 90);
                    break;
                case 'this_month':
                    fromDate = new Date(today.getFullYear(), today.getMonth(), 1);
                    break;
                case 'last_month':
                    fromDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    today.setDate(0); // Last day of previous month
                    break;
                case 'this_quarter':
                    const quarter = Math.floor(today.getMonth() / 3);
                    fromDate = new Date(today.getFullYear(), quarter * 3, 1);
                    break;
                case 'this_year':
                    fromDate = new Date(today.getFullYear(), 0, 1);
                    break;
            }
            
            document.getElementById('report-date-from').value = formatDateForInput(fromDate);
            document.getElementById('report-date-to').value = formatDateForInput(today);
        }
    });
}

// Helper function to format date for input
function formatDateForInput(date) {
    return date.toISOString().split('T')[0];
}

// Helper function to format date for display
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
}

// Initialize Reports when section loads
function initializeReports() {
    loadReports();
    loadQuickCharts();
    setupReportSearch();
}

// Add this to the main switch statement in showSection function
// case 'reports':
//     initializeReports();
//     break;