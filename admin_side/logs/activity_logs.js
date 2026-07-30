// Activity Logs JavaScript
let currentPage = 1;
let currentSort = 'created_at';
let currentOrder = 'desc';

document.addEventListener('DOMContentLoaded', function() {
    // Initialize the page
    loadStatistics();
    loadUsers();
    loadLogs();
    
    // Event listeners
    document.getElementById('log-search').addEventListener('input', debounce(loadLogs, 300));
    document.getElementById('filter-user').addEventListener('change', loadLogs);
    document.getElementById('filter-action').addEventListener('change', loadLogs);
    document.getElementById('filter-date').addEventListener('change', loadLogs);
    
    // Sort functionality
    document.querySelectorAll('.sortable').forEach(th => {
        th.addEventListener('click', function() {
            const sortField = this.dataset.sort;
            if (currentSort === sortField) {
                currentOrder = currentOrder === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort = sortField;
                currentOrder = 'desc';
            }
            loadLogs();
        });
    });
    
    // Export functionality
    document.getElementById('export-btn').addEventListener('click', exportLogs);
    
    // Clear logs functionality
    document.getElementById('clear-logs-btn').addEventListener('click', showClearModal);
    document.getElementById('confirm-text').addEventListener('input', toggleClearButton);
    document.getElementById('cancel-clear').addEventListener('click', hideClearModal);
    document.getElementById('confirm-clear').addEventListener('click', clearLogs);
    document.querySelector('.close-modal').addEventListener('click', hideClearModal);
    
    // Modal backdrop click
    document.getElementById('clear-logs-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideClearModal();
        }
    });
});

// Load statistics
async function loadStatistics() {
    try {
        const response = await fetch('operations/get_statistics.php');
        const data = await response.json();
        
        if (data.success) {
            const stats = data.stats;
            document.getElementById('stats-container').innerHTML = `
                <div class="stat-card">
                    <div class="stat-icon blue-bg">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="stat-info">
                        <p>Total Log Entries</p>
                        <span class="stat-number">${stats.total_logs.toLocaleString()}</span>
                        <span class="stat-detail">This month: ${stats.monthly_logs}</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green-bg">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="stat-info">
                        <p>Total Number of Users</p>
                        <span class="stat-number">${stats.active_users}</span>
                        <span class="stat-detail">Users with activity today: ${stats.today_users}</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange-bg">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <p>Security Events</p>
                        <span class="stat-number">${stats.security_events}</span>
                        <span class="stat-detail">Last 7 days</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red-bg">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="stat-info">
                        <p>Log Size</p>
                        <span class="stat-number">${stats.db_size} MB</span>
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> Active</span>
                    </div>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading statistics:', error);
    }
}

// Load users for filter
async function loadUsers() {
    try {
        const response = await fetch('operations/get_users.php');
        const data = await response.json();
        
        if (data.success) {
            const userSelect = document.getElementById('filter-user');
            userSelect.innerHTML = '<option value="all">All Users</option>';
            
            data.users.forEach(user => {
                const option = document.createElement('option');
                option.value = user.UserID;
                option.textContent = user.Username;
                userSelect.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading users:', error);
    }
}

// Load logs with current filters
async function loadLogs(page = 1) {
    currentPage = page;
    
    const search = document.getElementById('log-search').value;
    const userFilter = document.getElementById('filter-user').value;
    const actionFilter = document.getElementById('filter-action').value;
    const dateFilter = document.getElementById('filter-date').value;
    
    const params = new URLSearchParams({
        page: currentPage,
        search: search,
        user: userFilter,
        action: actionFilter,
        date: dateFilter,
        sort: currentSort,
        order: currentOrder
    });
    
    try {
        // Show loading state
        document.getElementById('log-table-body').innerHTML = `
            <tr>
                <td colspan="5" class="text-center">Loading logs...</td>
            </tr>
        `;
        
        const response = await fetch(`operations/get_logs.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            renderLogs(data.logs);
            renderPagination(data.pagination);
        } else {
            document.getElementById('log-table-body').innerHTML = `
                <tr>
                    <td colspan="5" class="text-center">Error loading logs: ${data.message}</td>
                </tr>
            `;
        }
    } catch (error) {
        console.error('Error loading logs:', error);
        document.getElementById('log-table-body').innerHTML = `
            <tr>
                <td colspan="5" class="text-center">Error loading logs. Please try again.</td>
            </tr>
        `;
    }
}

// Render logs table
function renderLogs(logs) {
    const tbody = document.getElementById('log-table-body');
    
    if (logs.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center">No logs found matching your criteria.</td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = logs.map(log => `
        <tr>
            <td>
                <div class="timestamp">
                    <span class="date">${formatDate(log.created_at)}</span>
                    <span class="time">${formatTime(log.created_at)}</span>
                </div>
            </td>
            <td>
                <div class="user-info">
                    <div class="user-avatar ${getUserAvatarClass(log.Role)}">
                        <i class="${getUserIcon(log.Role)}"></i>
                    </div>
                    <span class="user-name">${log.Username || 'System'}</span>
                </div>
            </td>
            <td><span class="action-tag ${getActionTagClass(log.action)}">${getActionDisplay(log.action)}</span></td>
            <td>${getActionDescription(log)}</td>
            <td>${log.ip_address || 'N/A'}</td>
        </tr>
    `).join('');
}

// Render pagination
function renderPagination(pagination) {
    const infoDiv = document.getElementById('pagination-info');
    const buttonsDiv = document.getElementById('pagination-buttons');
    
    const start = ((pagination.current_page - 1) * pagination.per_page) + 1;
    const end = Math.min(start + pagination.per_page - 1, pagination.total_records);
    
    infoDiv.innerHTML = `Showing <strong>${start}-${end}</strong> of <strong>${pagination.total_records.toLocaleString()}</strong> entries`;
    
    let buttons = '';
    
    // Previous button
    if (pagination.current_page > 1) {
        buttons += `<button class="action-btn secondary-btn" onclick="loadLogs(${pagination.current_page - 1})">
            <i class="fas fa-chevron-left"></i> Previous
        </button>`;
    } else {
        buttons += `<button class="action-btn secondary-btn" disabled>
            <i class="fas fa-chevron-left"></i> Previous
        </button>`;
    }
    
    // Page numbers
    const maxVisiblePages = 5;
    let startPage = Math.max(1, pagination.current_page - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(pagination.total_pages, startPage + maxVisiblePages - 1);
    
    if (endPage - startPage + 1 < maxVisiblePages) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }
    
    if (startPage > 1) {
        buttons += `<button class="action-btn secondary-btn" onclick="loadLogs(1)">1</button>`;
        if (startPage > 2) {
            buttons += `<span class="pagination-ellipsis">...</span>`;
        }
    }
    
    for (let i = startPage; i <= endPage; i++) {
        if (i === pagination.current_page) {
            buttons += `<button class="action-btn">${i}</button>`;
        } else {
            buttons += `<button class="action-btn secondary-btn" onclick="loadLogs(${i})">${i}</button>`;
        }
    }
    
    if (endPage < pagination.total_pages) {
        if (endPage < pagination.total_pages - 1) {
            buttons += `<span class="pagination-ellipsis">...</span>`;
        }
        buttons += `<button class="action-btn secondary-btn" onclick="loadLogs(${pagination.total_pages})">${pagination.total_pages}</button>`;
    }
    
    // Next button
    if (pagination.current_page < pagination.total_pages) {
        buttons += `<button class="action-btn secondary-btn" onclick="loadLogs(${pagination.current_page + 1})">
            Next <i class="fas fa-chevron-right"></i>
        </button>`;
    } else {
        buttons += `<button class="action-btn secondary-btn" disabled>
            Next <i class="fas fa-chevron-right"></i>
        </button>`;
    }
    
    buttonsDiv.innerHTML = buttons;
}

// Export logs to CSV
function exportLogs() {
    const search = document.getElementById('log-search').value;
    const userFilter = document.getElementById('filter-user').value;
    const actionFilter = document.getElementById('filter-action').value;
    const dateFilter = document.getElementById('filter-date').value;
    
    const params = new URLSearchParams({
        search: search,
        user: userFilter,
        action: actionFilter,
        date: dateFilter
    });
    
    window.open(`operations/export_logs.php?${params}`, '_blank');
}

// Clear logs modal functions
function showClearModal() {
    document.getElementById('clear-logs-modal').classList.add('active');
    document.getElementById('confirm-text').value = '';
    document.getElementById('confirm-clear').disabled = true;
}

function hideClearModal() {
    document.getElementById('clear-logs-modal').classList.remove('active');
}

function toggleClearButton() {
    const confirmText = document.getElementById('confirm-text').value;
    document.getElementById('confirm-clear').disabled = confirmText !== 'DELETE';
}

async function clearLogs() {
    const days = 90; // Clear logs older than 90 days
    
    try {
        const response = await fetch('operations/clear_logs.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `days=${days}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert(data.message);
            hideClearModal();
            loadStatistics();
            loadLogs();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error clearing logs:', error);
        alert('Error clearing logs. Please try again.');
    }
}

// Utility functions
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatTime(dateString) {
    return new Date(dateString).toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}

function getUserAvatarClass(role) {
    switch (role) {
        case 'Admin': return 'admin';
        case 'Counselor': return 'counselor';
        default: return 'system';
    }
}

function getUserIcon(role) {
    switch (role) {
        case 'Admin': return 'fas fa-user-shield';
        case 'Counselor': return 'fas fa-user';
        default: return 'fas fa-server';
    }
}

function getActionTagClass(action) {
    if (action.includes('create') || action.includes('insert')) return 'tag-create';
    if (action.includes('update') || action.includes('modify')) return 'tag-update';
    if (action.includes('delete') || action.includes('remove')) return 'tag-delete';
    if (action.includes('logout')) return 'tag-logout';
    if (action.includes('login')) return 'tag-login';
    if (action.includes('register')) return 'tag-system'; // treat register as system-level action
    return 'tag-system';
}

function getActionDisplay(action) {
    if (action.includes('create') || action.includes('insert')) return 'Create';
    if (action.includes('update') || action.includes('modify')) return 'Update';
    if (action.includes('delete') || action.includes('remove')) return 'Delete';
    if (action.includes('logout')) return 'Logout';
    if (action.includes('login')) return 'Login';
    return 'System';
}

function getActionDescription(log) {
    let description = '';
    
    if (log.action && log.action.includes('register')) {
        // System registration (e.g., new student registered via login page)
        description = `System registered a new user in <strong>${log.table_name}</strong>`;
        if (log.record_id) {
            description += ` (User ID: ${log.record_id})`;
        }
    } else if (log.action && log.action.includes('create_user_')) {
        // Decode created role from action, e.g. create_user_admin, create_user_senior_counselor
        const roleSlug = log.action.replace('create_user_', '');
        const roleLabel = roleSlug
            .split('_')
            .map(part => part.charAt(0).toUpperCase() + part.slice(1))
            .join(' ');

        description = `Create ${roleLabel} account in <strong>${log.table_name}</strong>`;
        if (log.record_id) {
            description += ` (User ID: ${log.record_id})`;
        }
    } else if (log.action && log.table_name) {
        description = `${getActionDisplay(log.action)} <strong>${log.table_name}</strong>`;
        if (log.record_id) {
            description += ` (Record ID: ${log.record_id})`;
        }
    } else {
        description = log.action || 'System Action';
    }
    
    // Add user agent info if available and action is login
    if (log.action && log.action.includes('login') && log.user_agent) {
        description += `<br><small>Device: ${parseUserAgent(log.user_agent)}</small>`;
    }
    
    return description;
}

// Simple user agent parser for display
function parseUserAgent(userAgent) {
    if (!userAgent) return 'Unknown';
    
    if (userAgent.includes('Chrome')) return 'Chrome';
    if (userAgent.includes('Firefox')) return 'Firefox';
    if (userAgent.includes('Safari')) return 'Safari';
    if (userAgent.includes('Edge')) return 'Edge';
    if (userAgent.includes('Mobile')) return 'Mobile Device';
    
    return 'Web Browser';
}

// Add text-center utility class if not exists
if (!document.querySelector('.text-center')) {
    const style = document.createElement('style');
    style.textContent = '.text-center { text-align: center; }';
    document.head.appendChild(style);
}