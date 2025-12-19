/**
 * INES Academic Management System - Admin Layout JavaScript
 * Header functionality
 */

document.addEventListener("DOMContentLoaded", function() {
    initHeader();
    // Remove initSearchSuggestions() as it's handled within initHeader()
    initSidebar();
    initDropdowns();
});


/* ============================================
   HEADER FUNCTIONALITY
   ============================================ */

function initHeader() {
    // Header search auto-suggestions
    const globalSearch = document.getElementById("globalSearch");
    const searchSuggestions = document.getElementById("globalSearchSuggestions");

    if (globalSearch && searchSuggestions) {
        let searchTimeout;

        globalSearch.addEventListener("input", function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();

            if (query.length < 2) {
                searchSuggestions.classList.remove("show");
                return;
            }

            searchTimeout = setTimeout(() => {
                performGlobalSearch(query);
            }, 300);
        });

        // Hide suggestions when clicking outside
        document.addEventListener("click", function(e) {
            if (!globalSearch.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.classList.remove("show");
            }
        });

        // Handle keyboard navigation
        globalSearch.addEventListener("keydown", function(e) {
            if (e.key === "Escape") {
                searchSuggestions.classList.remove("show");
                globalSearch.blur();
            }
        });
    }
}

function performGlobalSearch(query) {
    const suggestions = document.getElementById("globalSearchSuggestions");
    
    // Show loading state
    suggestions.innerHTML = '<div class="suggestion-item loading"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
    suggestions.classList.add("show");
    
    // Make API call to search endpoint
    fetch(`api/search.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.results.length > 0) {
                suggestions.innerHTML = "";
                data.results.forEach(result => {
                    const item = document.createElement("div");
                    item.className = "suggestion-item";
                    item.innerHTML = `
                        <i class="${result.icon}"></i>
                        <div>
                            <strong>${result.title}</strong><br>
                            <small>${result.type.charAt(0).toUpperCase() + result.type.slice(1)}</small>
                        </div>
                    `;
                    item.addEventListener("click", function() {
                        window.location.href = result.url;
                    });
                    suggestions.appendChild(item);
                });
            } else {
                suggestions.innerHTML = '<div class="suggestion-item no-results"><i class="fas fa-search"></i> No results found</div>';
                setTimeout(() => {
                    suggestions.classList.remove("show");
                }, 2000);
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            suggestions.innerHTML = '<div class="suggestion-item error"><i class="fas fa-exclamation-triangle"></i> Search error</div>';
            setTimeout(() => {
                suggestions.classList.remove("show");
            }, 2000);
        });
}

/* ============================================
   DROPDOWN FUNCTIONALITY
   ============================================ */

function initDropdowns() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const userBtn = document.getElementById('userBtn');
    const userDropdown = document.getElementById('userDropdown');
    
    // Notification dropdown toggle
    if (notificationBtn && notificationDropdown) {
        notificationBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Close user dropdown if open
            if (userDropdown) {
                userDropdown.classList.remove('show');
                userBtn.classList.remove('active');
            }
            
            // Toggle notification dropdown
            notificationDropdown.classList.toggle('show');
            notificationBtn.classList.toggle('active');
        });
    }
    
    // User dropdown toggle
    if (userBtn && userDropdown) {
        userBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Close notification dropdown if open
            if (notificationDropdown) {
                notificationDropdown.classList.remove('show');
                notificationBtn.classList.remove('active');
            }
            
            // Toggle user dropdown
            userDropdown.classList.toggle('show');
            userBtn.classList.toggle('active');
        });
    }
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        const isNotificationClick = notificationBtn && (notificationBtn.contains(e.target) || notificationDropdown && notificationDropdown.contains(e.target));
        const isUserClick = userBtn && (userBtn.contains(e.target) || userDropdown && userDropdown.contains(e.target));
        
        if (!isNotificationClick && notificationDropdown) {
            notificationDropdown.classList.remove('show');
            notificationBtn.classList.remove('active');
        }
        
        if (!isUserClick && userDropdown) {
            userDropdown.classList.remove('show');
            userBtn.classList.remove('active');
        }
    });
    
    // Close dropdowns on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (notificationDropdown) {
                notificationDropdown.classList.remove('show');
                notificationBtn.classList.remove('active');
            }
            if (userDropdown) {
                userDropdown.classList.remove('show');
                userBtn.classList.remove('active');
            }
        }
    });
    
    // Handle notification item clicks
    const notificationItems = document.querySelectorAll('.notification-item');
    notificationItems.forEach(item => {
        item.addEventListener('click', function() {
            // Mark as read
            this.classList.remove('unread');
            
            // Update notification count
            updateNotificationCount();
            
            // You can add navigation logic here
            console.log('Notification clicked:', this.querySelector('.notification-text').textContent);
        });
    });
    
    // Handle dropdown item clicks (prevent dropdown from closing when clicking links)
    const dropdownItems = document.querySelectorAll('.dropdown-item');
    dropdownItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Allow normal link behavior
            // The dropdown will close naturally when navigating
        });
    });
}

function updateNotificationCount() {
    const unreadItems = document.querySelectorAll('.notification-item.unread');
    const notificationBadge = document.querySelector('.notification-badge');
    const notificationCount = document.querySelector('.notification-count');
    
    const count = unreadItems.length;
    
    if (notificationBadge) {
        if (count > 0) {
            notificationBadge.textContent = count;
            notificationBadge.style.display = 'flex';
        } else {
            notificationBadge.style.display = 'none';
        }
    }
    
    if (notificationCount) {
        if (count > 0) {
            notificationCount.textContent = count + ' new';
        } else {
            notificationCount.textContent = 'No new notifications';
        }
    }
}





/* ============================================
   UTILITY FUNCTIONS
   ============================================ */

// Show loading overlay
function showLoading() {
    let loadingOverlay = document.getElementById("loadingOverlay");
    if (!loadingOverlay) {
        loadingOverlay = document.createElement("div");
        loadingOverlay.id = "loadingOverlay";
        loadingOverlay.innerHTML = `
            <div class="loading-spinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `;
        document.body.appendChild(loadingOverlay);
    }
    loadingOverlay.style.display = "flex";
}

// Hide loading overlay
function hideLoading() {
    const loadingOverlay = document.getElementById("loadingOverlay");
    if (loadingOverlay) {
        loadingOverlay.style.display = "none";
    }
}

// Flash message
function showMessage(message, type = "info") {
    const alert = document.createElement("div");
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;

    const container = document.querySelector(".page-content");
    if (container) {
        container.insertBefore(alert, container.firstChild);
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
}

/* ============================================
   SIDEBAR FUNCTIONALITY
   ============================================ */

function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarSearch = document.getElementById('sidebarSearch');
    
    // Check if overlay exists (it should be in sidebar.php)
    const overlay = sidebarOverlay || document.getElementById('sidebarOverlay');
    
    // Sidebar toggle functionality
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            toggleSidebar();
        });
    }
    
    // Sidebar close functionality
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            closeSidebar();
        });
    }
    
    // Overlay click to close sidebar
    if (overlay) {
        overlay.addEventListener('click', function() {
            closeSidebar();
        });
    }
    
    // Initialize submenu toggles
    initSubmenuToggles();
    
    // Initialize sidebar search
    if (sidebarSearch) {
        initSidebarSearch();
    }
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 1024) {
            // Desktop view - ensure sidebar is visible and overlay is hidden
            if (sidebar) {
                sidebar.classList.remove('show');
            }
            if (overlay) {
                overlay.classList.remove('show');
            }
        }
    });
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // ESC key to close sidebar on mobile
        if (e.key === 'Escape' && window.innerWidth <= 1024) {
            closeSidebar();
        }
    });
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarToggle = document.getElementById('sidebarToggle');
    
    if (sidebar && sidebarOverlay) {
        const isOpen = sidebar.classList.contains('show');
        
        if (isOpen) {
            closeSidebar();
        } else {
            openSidebar();
        }
        
        // Toggle button active state
        if (sidebarToggle) {
            sidebarToggle.classList.toggle('active', !isOpen);
        }
    }
}

function openSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    if (sidebar) {
        sidebar.classList.add('show');
    }
    
    if (sidebarOverlay && window.innerWidth <= 1024) {
        sidebarOverlay.classList.add('show');
    }
    
    // Prevent body scroll on mobile
    if (window.innerWidth <= 767) {
        document.body.style.overflow = 'hidden';
    }
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarToggle = document.getElementById('sidebarToggle');
    
    if (sidebar) {
        sidebar.classList.remove('show');
    }
    
    if (sidebarOverlay) {
        sidebarOverlay.classList.remove('show');
    }
    
    // Remove active state from toggle button
    if (sidebarToggle) {
        sidebarToggle.classList.remove('active');
    }
    
    // Restore body scroll
    document.body.style.overflow = '';
}

function initSubmenuToggles() {
    // Wait for DOM to be fully loaded
    setTimeout(() => {
        const submenuToggles = document.querySelectorAll('.submenu-toggle');
        
        submenuToggles.forEach(toggle => {
            // Remove any existing listeners to prevent duplicates
            toggle.removeEventListener('click', handleSubmenuClick);
            toggle.addEventListener('click', handleSubmenuClick);
        });
    }, 200);
}

function handleSubmenuClick(e) {
    e.preventDefault();
    e.stopPropagation();
    
    const menuItem = this.closest('.menu-item');
    if (!menuItem) return;
    
    const isOpen = menuItem.classList.contains('open');
    
    // Close all other submenus first
    document.querySelectorAll('.menu-item.has-submenu').forEach(item => {
        if (item !== menuItem) {
            item.classList.remove('open');
            const otherArrow = item.querySelector('.submenu-arrow');
            if (otherArrow) {
                otherArrow.style.transform = 'rotate(0deg)';
            }
        }
    });
    
    // Toggle current submenu
    menuItem.classList.toggle('open');
    
    // Rotate arrow
    const arrow = this.querySelector('.submenu-arrow');
    if (arrow) {
        const newIsOpen = menuItem.classList.contains('open');
        arrow.style.transform = newIsOpen ? 'rotate(180deg)' : 'rotate(0deg)';
    }
}

function initSidebarSearch() {
    const sidebarSearch = document.getElementById('sidebarSearch');
    const menuItems = document.querySelectorAll('.menu-item');
    
    sidebarSearch.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        
        menuItems.forEach(item => {
            const menuLink = item.querySelector('.menu-link');
            const submenuLinks = item.querySelectorAll('.submenu-link');
            
            if (!menuLink) return;
            
            const menuText = menuLink.textContent.toLowerCase();
            let hasMatch = menuText.includes(query);
            
            // Check submenu items
            let submenuMatches = [];
            submenuLinks.forEach(submenuLink => {
                const submenuText = submenuLink.textContent.toLowerCase();
                if (submenuText.includes(query)) {
                    hasMatch = true;
                    submenuMatches.push(submenuLink.closest('.submenu-item'));
                }
            });
            
            if (query === '') {
                // Show all items when search is empty
                item.style.display = '';
                submenuLinks.forEach(link => {
                    link.closest('.submenu-item').style.display = '';
                });
                item.classList.remove('open');
            } else if (hasMatch) {
                // Show matching items
                item.style.display = '';
                
                // If submenu has matches, open it and show only matching items
                if (submenuMatches.length > 0) {
                    item.classList.add('open');
                    submenuLinks.forEach(link => {
                        const submenuItem = link.closest('.submenu-item');
                        if (submenuMatches.includes(submenuItem)) {
                            submenuItem.style.display = '';
                        } else {
                            submenuItem.style.display = 'none';
                        }
                    });
                } else {
                    // Main menu item matches
                    submenuLinks.forEach(link => {
                        link.closest('.submenu-item').style.display = '';
                    });
                }
            } else {
                // Hide non-matching items
                item.style.display = 'none';
            }
        });
    });
}

/* ============================================
   AUTO-REFRESH FUNCTIONALITY
   ============================================ */

// Auto-refresh for dashboard and attendance pages
function initAutoRefresh() {
    const currentPage = window.location.pathname.split('/').pop();
    const refreshPages = ['dashboard.php', 'attendance.php', 'devices.php'];
    
    if (refreshPages.includes(currentPage)) {
        // Refresh every 60 seconds
        setInterval(() => {
            refreshPageData();
        }, 60000);
    }
}

function refreshPageData() {
    const currentPage = window.location.pathname.split('/').pop();
    
    switch (currentPage) {
        case 'dashboard.php':
            refreshDashboardStats();
            break;
        case 'attendance.php':
            refreshAttendanceData();
            break;
        case 'devices.php':
            refreshDeviceStatus();
            break;
    }
}

function refreshDashboardStats() {
    fetch('api/dashboard-stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stat cards
                updateStatCard('total-students', data.stats.total_students);
                updateStatCard('total-lecturers', data.stats.total_lecturers);
                updateStatCard('total-faculties', data.stats.total_faculties);
                updateStatCard('today-attendance', data.stats.today_attendance);
            }
        })
        .catch(error => console.error('Dashboard refresh error:', error));
}

function refreshAttendanceData() {
    // Reload attendance table data
    const attendanceTable = document.querySelector('#attendanceTable');
    if (attendanceTable) {
        location.reload(); // Simple reload for now
    }
}

function refreshDeviceStatus() {
    fetch('api/device-status-all.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDeviceStatuses(data.devices);
            }
        })
        .catch(error => console.error('Device status refresh error:', error));
}

function updateStatCard(cardId, value) {
    const card = document.querySelector(`[data-stat="${cardId}"]`);
    if (card) {
        const valueElement = card.querySelector('.stat-value');
        if (valueElement) {
            valueElement.textContent = value;
        }
    }
}

function updateDeviceStatuses(devices) {
    devices.forEach(device => {
        const statusElement = document.querySelector(`[data-device-id="${device.id}"] .device-status`);
        if (statusElement) {
            statusElement.className = `device-status status-${device.status}`;
            statusElement.textContent = device.status.charAt(0).toUpperCase() + device.status.slice(1);
        }
    });
}

// Initialize auto-refresh when page loads
document.addEventListener('DOMContentLoaded', function() {
    initAutoRefresh();
    initCharts();
    initRichTextEditor();
    initBackCancelButtons();
});

/* ============================================
   BACK/CANCEL BUTTON STYLING
   ============================================ */

function initBackCancelButtons() {
    // Find all buttons and links that contain back/cancel text
    const buttons = document.querySelectorAll('button, a, input[type="button"], input[type="submit"]');
    
    buttons.forEach(button => {
        const text = button.textContent || button.value || '';
        const lowerText = text.toLowerCase().trim();
        
        // Check if button contains back, cancel, or back to list text
        if (lowerText.includes('back to list') || 
            lowerText.includes('back') || 
            lowerText.includes('cancel') ||
            lowerText === 'back' ||
            lowerText === 'cancel' ||
            button.getAttribute('onclick')?.includes('history.back') ||
            button.getAttribute('href')?.includes('back')) {
            
            // Add grey button class
            button.classList.add('btn-grey-back');
        }
    });
}

/* ============================================
   CHART INITIALIZATION
   ============================================ */

function initCharts() {
    // Only initialize charts on dashboard
    if (window.location.pathname.includes('dashboard.php')) {
        initAttendanceChart();
        initMonthlyChart();
    }
}

function initAttendanceChart() {
    const ctx = document.getElementById('attendanceChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Late', 'Absent', 'Partial'],
            datasets: [{
                data: [0, 0, 0, 0], // Will be updated via AJAX
                backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#17a2b8']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function initMonthlyChart() {
    const ctx = document.getElementById('monthlyChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: [], // Will be updated via AJAX
            datasets: [{
                label: 'Monthly Attendance',
                data: [],
                borderColor: '#2d7a3e',
                backgroundColor: 'rgba(45, 122, 62, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

/* ============================================
   RICH TEXT EDITOR
   ============================================ */

function initRichTextEditor() {
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '.rich-text-editor',
            height: 300,
            menubar: false,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | bold italic forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; }'
        });
    }
}
