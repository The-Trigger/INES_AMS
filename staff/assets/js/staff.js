/**
 * Staff Panel JavaScript
 * Handles staff-specific functionality including auto-save, notifications, and AJAX operations
 */

// Constants
const AUTO_SAVE_INTERVAL = 30; // seconds

const INES_BASE = (window.INES_BASE_URL || '').replace(/\/$/, '');
const buildApiUrl = (path) => {
    if (/^https?:\/\//i.test(path)) {
        return path;
    }
    const normalized = path.startsWith('/') ? path : `/${path}`;
    return INES_BASE ? `${INES_BASE}${normalized}` : normalized;
};

const parseJsonResponse = (response) =>
    response.text().then(text => {
        const sanitized = text.replace(/^\uFEFF/, '').trim();
        if (!sanitized) {
            return {};
        }
        try {
            return JSON.parse(sanitized);
        } catch (e) {
            console.error('JSON parse error:', e, 'Text:', sanitized.substring(0, 100));
            return {};
        }
    });

// Staff Panel Object
const StaffPanel = {
    // Initialize the panel
    init: function() {
        this.bindEvents();
        this.loadNotifications(); // Load notifications on page load
        // this.initAutoSave(); // Disabled - may not be needed for all pages
        // this.initRealTimeUpdates(); // Disabled - API not implemented
    },

    // Bind event listeners
    bindEvents: function() {
        // Quick actions modal
        const quickActionsBtn = document.querySelector('[onclick="showQuickActions()"]');
        if (quickActionsBtn) {
            quickActionsBtn.addEventListener('click', this.showQuickActions);
        }

        // Global search
        const globalSearch = document.getElementById('globalSearch');
        if (globalSearch) {
            globalSearch.addEventListener('input', (e) => this.handleGlobalSearch(e));
        }

        // Notification button
        const notificationBtn = document.getElementById('notificationBtn');
        if (notificationBtn) {
            notificationBtn.addEventListener('click', this.showNotifications);
        }

        // User dropdown
        const userBtn = document.getElementById('userBtn');
        if (userBtn) {
            userBtn.addEventListener('click', this.showUserDropdown);
        }

        // Sidebar toggle button
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', this.toggleSidebar);
        }

        // Sidebar close button
        const sidebarClose = document.getElementById('sidebarClose');
        if (sidebarClose) {
            sidebarClose.addEventListener('click', this.closeSidebar);
        }

        // Sidebar overlay
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', this.closeSidebar);
        }

        // Close modals on outside click
        document.addEventListener('click', this.handleOutsideClick);

        // Form auto-save triggers
        this.bindAutoSaveEvents();
    },

    // Show quick actions modal
    showQuickActions: function() {
        const modal = document.getElementById('quickActionsModal');
        if (modal) {
            modal.classList.add('show');
            modal.style.display = 'flex';
        }
    },

    // Close quick actions modal
    closeQuickActions: function() {
        const modal = document.getElementById('quickActionsModal');
        if (modal) {
            modal.classList.remove('show');
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
        }
    },

    // Handle global search
    handleGlobalSearch: function(e) {
        const searchTerm = e.target.value.trim();
        const suggestions = document.getElementById('globalSearchSuggestions');
        
        if (searchTerm.length > 2) {
            // Show loading state
            suggestions.innerHTML = '<div class="search-loading"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
            suggestions.style.display = 'block';
            
            // Perform search
            setTimeout(() => {
                StaffPanel.performSearch(searchTerm, suggestions);
            }, 500);
        } else {
            suggestions.style.display = 'none';
        }
    },

    // Perform search
    performSearch: function(term, container) {
        // Construct the search URL properly
        let searchUrl = '/INES/staff/api/search.php';
        
        // If INES_BASE_URL is available, use it
        if (window.INES_BASE_URL) {
            searchUrl = window.INES_BASE_URL.replace(/\/$/, '') + '/staff/api/search.php';
        }
        
        console.log('Search URL:', searchUrl);
        
        fetch(searchUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({search: term})
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', {
                'Content-Type': response.headers.get('Content-Type')
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(text => {
            console.log('Response text (first 500 chars):', text.substring(0, 500));
            try {
                const data = JSON.parse(text);
                return data;
            } catch (e) {
                console.error('Failed to parse JSON:', e);
                console.error('Raw response:', text);
                throw new Error('Invalid JSON response from server');
            }
        })
        .then(data => {
            console.log('Search response data:', data);
            console.log('Results array:', data.results);
            console.log('Results count:', data.results ? data.results.length : 0);
            
            if (data.success && data.results && data.results.length > 0) {
                console.log('Rendering', data.results.length, 'results');
                container.innerHTML = data.results.map(result => `
                    <div class="search-result" onclick="window.location.href='${result.url}'; return false;">
                        <div class="search-result-icon">
                            <i class="fas fa-${result.icon || 'search'}"></i>
                        </div>
                        <div class="search-result-content">
                            <div class="search-result-title">${result.title || 'Result'}</div>
                            <div class="search-result-subtitle">${result.subtitle || ''}</div>
                            <div class="search-result-description">${result.description || ''}</div>
                        </div>
                        <div class="search-result-type">
                            <span class="type-badge type-${(result.type || 'other').toLowerCase()}">${result.type || 'Result'}</span>
                        </div>
                    </div>
                `).join('');
            } else {
                console.log('No results found or search not successful. Success:', data.success, 'Results:', data.results);
                container.innerHTML = '<div class="search-no-results"><i class="fas fa-search"></i> No results found for "' + term + '"</div>';
            }
            container.style.display = 'block';
        })
        .catch(error => {
            console.error('Search error:', error);
            console.error('Error stack:', error.stack);
            container.innerHTML = '<div class="search-no-results"><i class="fas fa-exclamation-triangle"></i> Search error: ' + error.message + '</div>';
            container.style.display = 'block';
        });
    },

    // Load notifications
    loadNotifications: function() {
        fetch(buildApiUrl('/api/notifications.php'))
        .then(parseJsonResponse)
        .then(data => {
            if (data.success) {
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    badge.textContent = data.unread_count || 0;
                    badge.style.display = data.unread_count > 0 ? 'block' : 'none';
                }
            }
        })
        .catch(error => {
            console.error('Notification load error:', error);
        });
    },

    // Show notifications
    showNotifications: function() {
        const dropdown = document.getElementById('notificationDropdown');
        
        if (dropdown) {
            // Load notifications via AJAX
            fetch(buildApiUrl('/api/notifications.php'))
            .then(parseJsonResponse)
            .then(data => {
                if (data.success) {
                    const notificationList = dropdown.querySelector('.dropdown-body') || dropdown;
                    notificationList.innerHTML = data.notifications.length > 0 ? 
                        data.notifications.map(n => `
                            <div class="notification-item ${n.read ? '' : 'unread'}">
                                <div class="notification-icon">
                                    <i class="fas fa-${StaffPanel.getNotificationIcon(n.type)} text-${StaffPanel.getNotificationColor(n.type)}"></i>
                                </div>
                                <div class="notification-content">
                                    <p class="notification-text">${n.message}</p>
                                    <small class="notification-time">${StaffPanel.timeAgo(n.created_at)}</small>
                                </div>
                            </div>
                        `).join('') : 
                        '<div class="notification-item"><div class="notification-content"><p class="notification-text">No notifications</p></div></div>';
                    
                    // Update notification count in header
                    const countElement = dropdown.querySelector('.notification-count');
                    if (countElement) {
                        countElement.textContent = data.unread_count > 0 ? data.unread_count : '';
                        countElement.style.display = data.unread_count > 0 ? 'inline-block' : 'none';
                    }
                }
            })
            .catch(error => {
                console.error('Error loading notifications:', error);
            });
            
            // Toggle dropdown visibility using CSS class
            dropdown.classList.toggle('show');
        }
    },

    // Mark all notifications as read
    markAllAsRead: function() {
        // TODO: Implement mark all as read functionality in API
        console.log('Mark all as read not yet implemented');
        
        // For now, just close the dropdown
        const dropdown = document.getElementById('notificationDropdown');
        if (dropdown) {
            dropdown.classList.remove('show');
        }
    },

    // Show user dropdown
    showUserDropdown: function() {
        const dropdown = document.getElementById('userDropdown');
        
        if (dropdown) {
            // Toggle dropdown visibility using CSS class
            dropdown.classList.toggle('show');
        }
    },

    // Toggle sidebar
    toggleSidebar: function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (sidebar && overlay) {
            const isOpen = sidebar.classList.contains('show');
            
            if (isOpen) {
                StaffPanel.closeSidebar();
            } else {
                StaffPanel.openSidebar();
            }
        }
    },

    // Open sidebar
    openSidebar: function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (sidebar && overlay) {
            sidebar.classList.add('show');
            overlay.classList.add('show');
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }
    },

    // Close sidebar
    closeSidebar: function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (sidebar && overlay) {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
            document.body.style.overflow = ''; // Restore background scrolling
        }
    },

    // Handle outside clicks
    handleOutsideClick: function(e) {
        // Close dropdowns when clicking outside
        const notificationDropdown = document.getElementById('notificationDropdown');
        const userDropdown = document.getElementById('userDropdown');
        const sidebar = document.getElementById('sidebar');
        
        if (notificationDropdown && !e.target.closest('.notification-btn') && !e.target.closest('#notificationDropdown')) {
            notificationDropdown.classList.remove('show');
        }
        
        if (userDropdown && !e.target.closest('.user-btn') && !e.target.closest('#userDropdown')) {
            userDropdown.classList.remove('show');
        }

        // Close sidebar on mobile when clicking outside
        if (sidebar && window.innerWidth <= 768) {
            if (!e.target.closest('#sidebar') && !e.target.closest('#sidebarToggle') && sidebar.classList.contains('show')) {
                StaffPanel.closeSidebar();
            }
        }
    },

    // Initialize auto-save functionality
    initAutoSave: function() {
        // Auto-save drafts every 30 seconds
        setInterval(() => {
            this.autoSaveDrafts();
        }, AUTO_SAVE_INTERVAL * 1000);
    },

    // Auto-save drafts
    autoSaveDrafts: function() {
        const draftForms = document.querySelectorAll('[data-auto-save="true"]');
        
        draftForms.forEach(form => {
            const formData = new FormData(form);
            const draftId = form.querySelector('[name="draft_id"]')?.value;
            
            if (draftId || formData.get('title') || formData.get('content')) {
                this.saveDraft(formData, draftId);
            }
        });
    },

    // Save draft via AJAX
    saveDraft: function(formData, draftId = null) {
        const url = draftId ? '../api/drafts.php?action=update' : '../api/drafts.php?action=create';
        
        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show auto-save indicator
                this.showAutoSaveIndicator();
                
                // Update draft ID if it's a new draft
                if (!draftId && data.draft_id) {
                    const draftIdInput = document.querySelector('[name="draft_id"]');
                    if (draftIdInput) {
                        draftIdInput.value = data.draft_id;
                    }
                }
            }
        })
        .catch(error => {
            console.error('Auto-save error:', error);
        });
    },

    // Show auto-save indicator
    showAutoSaveIndicator: function() {
        let indicator = document.getElementById('autoSaveIndicator');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.id = 'autoSaveIndicator';
            indicator.className = 'auto-save-indicator';
            indicator.innerHTML = '<i class="fas fa-save"></i> Auto-saved';
            document.body.appendChild(indicator);
        }
        
        indicator.style.display = 'block';
        setTimeout(() => {
            indicator.style.display = 'none';
        }, 2000);
    },

    // Bind auto-save events
    bindAutoSaveEvents: function() {
        // Mark forms for auto-save
        const draftForms = document.querySelectorAll('form[data-draft="true"]');
        draftForms.forEach(form => {
            form.setAttribute('data-auto-save', 'true');
            
            // Add change listeners
            const inputs = form.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                input.addEventListener('input', () => {
                    this.scheduleAutoSave(form);
                });
            });
        });
    },

    // Schedule auto-save
    scheduleAutoSave: function(form) {
        // Clear existing timeout
        if (form.autoSaveTimeout) {
            clearTimeout(form.autoSaveTimeout);
        }
        
        // Schedule new auto-save
        form.autoSaveTimeout = setTimeout(() => {
            this.autoSaveDrafts();
        }, 5000); // Save 5 seconds after last change
    },

    // Initialize real-time updates
    initRealTimeUpdates: function() {
        // Check for updates every 30 seconds
        setInterval(() => {
            this.checkForUpdates();
        }, 30000);
    },

    // Check for updates
    checkForUpdates: function() {
        fetch('../api/updates.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.hasUpdates) {
                this.loadNotifications();
                this.showUpdateNotification(data.updates);
            }
        })
        .catch(error => {
            console.error('Update check error:', error);
        });
    },

    // Show update notification
    showUpdateNotification: function(updates) {
        const notification = document.createElement('div');
        notification.className = 'update-notification';
        notification.innerHTML = `
            <div class="update-content">
                <i class="fas fa-sync-alt"></i>
                <span>${updates.length} new update${updates.length > 1 ? 's' : ''} available</span>
                <button onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    },

    // Utility functions
    getNotificationIcon: function(type) {
        const icons = {
            'draft_approved': 'check-circle',
            'draft_rejected': 'times-circle',
            'new_assignment': 'tasks',
            'timetable_change': 'calendar-alt',
            'attendance_alert': 'exclamation-triangle'
        };
        return icons[type] || 'bell';
    },

    getNotificationColor: function(type) {
        const colors = {
            'draft_approved': 'success',
            'draft_rejected': 'danger',
            'new_assignment': 'info',
            'timetable_change': 'warning',
            'attendance_alert': 'warning'
        };
        return colors[type] || 'primary';
    },

    timeAgo: function(datetime) {
        const now = new Date();
        const past = new Date(datetime);
        const diff = now - past;
        
        const seconds = Math.floor(diff / 1000);
        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);
        const days = Math.floor(hours / 24);
        
        if (days > 0) return `${days} day${days > 1 ? 's' : ''} ago`;
        if (hours > 0) return `${hours} hour${hours > 1 ? 's' : ''} ago`;
        if (minutes > 0) return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
        return 'just now';
    },

    // AJAX helper
    ajax: function(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        };
        
        const config = { ...defaultOptions, ...options };
        
        return fetch(url, config)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .catch(error => {
                console.error('AJAX Error:', error);
                this.showAlert('An error occurred while processing your request.', 'danger');
                throw error;
            });
    },

    // Show alert
    showAlert: function(message, type = 'info') {
        const alertContainer = document.querySelector('.alert-container');
        if (alertContainer) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible`;
            alert.innerHTML = `
                ${message}
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            alertContainer.appendChild(alert);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alert.parentElement) {
                    alert.remove();
                }
            }, 5000);
        }
    }
};

// Global functions for backward compatibility
function showQuickActions() {
    StaffPanel.showQuickActions();
}

function closeQuickActions() {
    StaffPanel.closeQuickActions();
}

function markAllAsRead() {
    StaffPanel.markAllAsRead();
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    StaffPanel.init();
});

// Export for use in other scripts
window.StaffPanel = StaffPanel;
