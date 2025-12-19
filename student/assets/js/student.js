/**
 * INES Student Portal - JavaScript
 * Uses Admin Layout JS as base with student-specific functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    // Student-specific initialization
    initializeStudentPortal();
    
    // Initialize search functionality
    initializeSearch();
    
    // Initialize notifications
    initializeNotifications();
    
    // Initialize dropdowns
    initializeDropdowns();
});

function initializeStudentPortal() {
    console.log('Student Portal initialized');
    
    // Update notification count
    updateNotificationCount();
    
    // Initialize dashboard widgets if on dashboard
    if (window.location.pathname.includes('index.php') || window.location.pathname.endsWith('/student/')) {
        initializeDashboard();
    }
}

function initializeSearch() {
    const searchInput = document.getElementById('globalSearch');
    const searchSuggestions = document.getElementById('globalSearchSuggestions');
    
    if (searchInput && searchSuggestions) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            if (query.length >= 2) {
                // Show search suggestions
                searchSuggestions.innerHTML = `
                    <div class="search-suggestion">
                        <i class="fas fa-book"></i>
                        <span>Search in modules...</span>
                    </div>
                    <div class="search-suggestion">
                        <i class="fas fa-tasks"></i>
                        <span>Search assignments...</span>
                    </div>
                    <div class="search-suggestion">
                        <i class="fas fa-star"></i>
                        <span>Search grades...</span>
                    </div>
                `;
                searchSuggestions.style.display = 'block';
            } else {
                searchSuggestions.style.display = 'none';
            }
        });
        
        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.style.display = 'none';
            }
        });
    }
}

function initializeNotifications() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    
    if (notificationBtn && notificationDropdown) {
        notificationBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Toggle dropdown
            const isVisible = notificationDropdown.style.display === 'block';
            
            // Hide all dropdowns first
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
            });
            
            if (!isVisible) {
                notificationDropdown.style.display = 'block';
                // Mark notifications as read
                markNotificationsAsRead();
            }
        });
    }
}

function initializeDropdowns() {
    const userBtn = document.getElementById('userBtn');
    const userDropdown = document.getElementById('userDropdown');
    
    if (userBtn && userDropdown) {
        userBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Toggle dropdown
            const isVisible = userDropdown.style.display === 'block';
            
            // Hide all dropdowns first
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
            });
            
            if (!isVisible) {
                userDropdown.style.display = 'block';
            }
        });
    }
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown-container')) {
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
            });
        }
    });
}

function updateNotificationCount() {
    // This would typically fetch from an API
    const notificationBadge = document.querySelector('.notification-badge');
    if (notificationBadge) {
        // Example: Update with actual count
        // notificationBadge.textContent = actualCount;
    }
}

function markNotificationsAsRead() {
    // Mark notification items as read
    document.querySelectorAll('.notification-item.unread').forEach(item => {
        setTimeout(() => {
            item.classList.remove('unread');
        }, 1000);
    });
    
    // Update badge count
    setTimeout(() => {
        const badge = document.querySelector('.notification-badge');
        if (badge) {
            badge.textContent = '0';
            badge.style.display = 'none';
        }
    }, 2000);
}

function initializeDashboard() {
    // Initialize dashboard-specific functionality
    initializeStatCards();
    initializeCharts();
}

function initializeStatCards() {
    // Add hover effects and animations to stat cards
    document.querySelectorAll('.student-stat-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

function initializeCharts() {
    // Initialize attendance chart if element exists
    const attendanceChart = document.getElementById('attendanceChart');
    if (attendanceChart && typeof Chart !== 'undefined') {
        new Chart(attendanceChart, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent', 'Late'],
                datasets: [{
                    data: [85, 10, 5],
                    backgroundColor: ['#28a745', '#dc3545', '#ffc107'],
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
    
    // Initialize grades chart if element exists
    const gradesChart = document.getElementById('gradesChart');
    if (gradesChart && typeof Chart !== 'undefined') {
        new Chart(gradesChart, {
            type: 'bar',
            data: {
                labels: ['Math', 'Physics', 'Chemistry', 'Biology', 'English'],
                datasets: [{
                    label: 'Grades',
                    data: [85, 92, 78, 88, 90],
                    backgroundColor: '#007bff',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
}

// Utility functions
function showToast(message, type = 'info') {
    // Create and show toast notification
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-body">
            <i class="fas fa-info-circle"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Show toast
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    // Hide toast after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatDate(date) {
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    }).format(new Date(date));
}

// Export functions for use in other scripts
window.StudentPortal = {
    showToast,
    formatCurrency,
    formatDate,
    updateNotificationCount
};
