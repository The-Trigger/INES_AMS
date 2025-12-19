/**
 * INES Admin Panel - Utility Functions
 * Provides common functions for AJAX, notifications, and UI interactions
 */

// Admin API Base URL
const ADMIN_API_URL = '/INES/admin/api';

/**
 * Make AJAX request to API endpoint
 */
async function apiCall(endpoint, method = 'GET', data = null) {
    try {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (data && (method === 'POST' || method === 'PUT')) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(`${ADMIN_API_URL}/${endpoint}`, options);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        showNotification('Error: ' + error.message, 'error');
        return { success: false, error: error.message };
    }
}

/**
 * Show notification toast
 */
function showNotification(message, type = 'info', duration = 3000) {
    const alertClass = {
        'success': 'alert-success',
        'error': 'alert-danger',
        'warning': 'alert-warning',
        'info': 'alert-info'
    }[type] || 'alert-info';

    const alertHTML = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;

    const container = document.querySelector('.page-header') || document.body;
    const alertElement = document.createElement('div');
    alertElement.innerHTML = alertHTML;
    container.insertAdjacentElement('afterend', alertElement);

    if (duration > 0) {
        setTimeout(() => {
            alertElement.remove();
        }, duration);
    }
}

/**
 * Format date to readable format
 */
function formatDate(dateString, format = 'short') {
    const date = new Date(dateString);
    
    if (format === 'short') {
        return date.toLocaleDateString();
    } else if (format === 'long') {
        return date.toLocaleDateString('en-US', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
    } else if (format === 'time') {
        return date.toLocaleTimeString();
    }
    
    return date.toLocaleString();
}

/**
 * Format currency
 */
function formatCurrency(amount, currency = 'RWF') {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency
    }).format(amount);
}

/**
 * Format percentage
 */
function formatPercentage(value, decimals = 1) {
    return (parseFloat(value) || 0).toFixed(decimals) + '%';
}

/**
 * Confirm action before proceeding
 */
function confirmAction(message = 'Are you sure?') {
    return confirm(message);
}

/**
 * Load dashboard statistics
 */
async function loadDashboardStats() {
    const response = await apiCall('dashboard-stats.php');
    
    if (response.success) {
        updateDashboardCards(response.stats);
        updateAttendanceSummary(response.attendanceSummary);
    }
}

/**
 * Update dashboard stat cards
 */
function updateDashboardCards(stats) {
    const cardMap = {
        'total_students': 'students-card',
        'total_lecturers': 'lecturers-card',
        'total_faculties': 'faculties-card',
        'total_departments': 'departments-card',
        'total_classes': 'classes-card',
        'total_modules': 'modules-card',
        'today_attendance': 'attendance-card',
        'pending_payments': 'payments-card'
    };

    for (const [key, cardId] of Object.entries(cardMap)) {
        const card = document.getElementById(cardId);
        if (card && stats[key] !== undefined) {
            const valueElement = card.querySelector('.stat-value') || card.querySelector('h3');
            if (valueElement) {
                valueElement.textContent = stats[key].toLocaleString();
            }
        }
    }
}

/**
 * Update attendance summary
 */
function updateAttendanceSummary(summary) {
    const summaryElement = document.getElementById('attendance-summary');
    if (summaryElement) {
        summaryElement.innerHTML = `
            <div class="row">
                <div class="col-md-3">
                    <div class="text-center">
                        <h5>${summary.present || 0}</h5>
                        <small class="text-success">Present</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <h5>${summary.late || 0}</h5>
                        <small class="text-warning">Late</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <h5>${summary.absent || 0}</h5>
                        <small class="text-danger">Absent</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <h5>${summary.partial || 0}</h5>
                        <small class="text-info">Partial</small>
                    </div>
                </div>
            </div>
        `;
    }
}

/**
 * Load notifications count
 */
async function loadNotificationsCount() {
    const response = await apiCall('notifications-count.php');
    
    if (response.success) {
        updateNotificationBadge(response.unread_count);
    }
}

/**
 * Update notification badge
 */
function updateNotificationBadge(count) {
    const badge = document.getElementById('notificationCount');
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

/**
 * Load user statistics
 */
async function loadUserStats() {
    const response = await apiCall('user-stats.php');
    
    if (response.success) {
        updateUserStatsDisplay(response.stats);
    }
}

/**
 * Load attendance statistics
 */
async function loadAttendanceStats(date = null) {
    const params = date ? `?date=${date}` : '';
    const response = await apiCall(`attendance-stats.php${params}`);
    
    if (response.success) {
        updateAttendanceStatsDisplay(response);
    }
}

/**
 * Load finance statistics
 */
async function loadFinanceStats(month = null) {
    const params = month ? `?month=${month}` : '';
    const response = await apiCall(`finance-stats.php${params}`);
    
    if (response.success) {
        updateFinanceStatsDisplay(response);
    }
}

/**
 * Update user stats display
 */
function updateUserStatsDisplay(stats) {
    console.log('User Stats:', stats);
    // Implementation depends on page structure
}

/**
 * Update attendance stats display
 */
function updateAttendanceStatsDisplay(data) {
    console.log('Attendance Stats:', data);
    // Implementation depends on page structure
}

/**
 * Update finance stats display
 */
function updateFinanceStatsDisplay(data) {
    console.log('Finance Stats:', data);
    // Implementation depends on page structure
}

/**
 * Initialize auto-refresh for dashboard
 */
function initAutoRefresh(interval = 60000) {
    setInterval(() => {
        loadDashboardStats();
        loadNotificationsCount();
    }, interval);
}

/**
 * Initialize page on load
 */
document.addEventListener('DOMContentLoaded', function() {
    // Load initial data
    if (document.body.classList.contains('dashboard-page')) {
        loadDashboardStats();
        loadNotificationsCount();
        initAutoRefresh();
    }
});

/**
 * Export data to CSV
 */
function exportToCSV(data, filename = 'export.csv') {
    let csv = '';
    
    // Add headers
    if (data.length > 0) {
        csv += Object.keys(data[0]).join(',') + '\n';
    }
    
    // Add rows
    data.forEach(row => {
        csv += Object.values(row).map(val => `"${val}"`).join(',') + '\n';
    });
    
    // Create blob and download
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
}

/**
 * Print page
 */
function printPage(title = 'Print') {
    window.print();
}

/**
 * Debounce function for search
 */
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

/**
 * Search functionality
 */
const performSearch = debounce(async function(query) {
    if (query.length < 2) return;
    
    const response = await apiCall(`search.php?q=${encodeURIComponent(query)}`);
    if (response.success) {
        displaySearchResults(response.results);
    }
}, 300);

/**
 * Display search results
 */
function displaySearchResults(results) {
    const container = document.getElementById('globalSearchSuggestions');
    if (!container) return;
    
    if (results.length === 0) {
        container.innerHTML = '<div class="p-2 text-muted">No results found</div>';
        return;
    }
    
    let html = '';
    results.forEach(result => {
        html += `
            <a href="${result.url}" class="dropdown-item">
                <i class="${result.icon}"></i> ${result.title}
            </a>
        `;
    });
    
    container.innerHTML = html;
}

// Export functions for use in other scripts
window.AdminUtils = {
    apiCall,
    showNotification,
    formatDate,
    formatCurrency,
    formatPercentage,
    confirmAction,
    loadDashboardStats,
    loadNotificationsCount,
    loadUserStats,
    loadAttendanceStats,
    loadFinanceStats,
    exportToCSV,
    printPage,
    debounce,
    performSearch
};
