/**
 * Student Panel JavaScript
 * Custom functionality for student portal
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize student portal functionality
    initializeStudentPortal();
    
    // Auto-refresh notifications every 5 minutes
    setInterval(refreshNotifications, 300000);
    
    // Initialize real-time features
    initializeRealTimeFeatures();
});

/**
 * Initialize Student Portal
 */
function initializeStudentPortal() {
    // Sidebar toggle functionality
    const sidebarToggle = document.getElementById('sidebarToggleBtn');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.body.classList.toggle('sidebar-collapsed');
        });
    }
    
    // Initialize tooltips and popovers
    initializeBootstrapComponents();
    
    // Initialize form validations
    initializeFormValidations();
    
    // Initialize file upload handlers
    initializeFileUploads();
    
    // Initialize dashboard charts
    initializeDashboardCharts();
}

/**
 * Initialize Bootstrap Components
 */
function initializeBootstrapComponents() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * Initialize Form Validations
 */
function initializeFormValidations() {
    // Custom form validation
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Real-time validation for specific fields
    const emailFields = document.querySelectorAll('input[type="email"]');
    emailFields.forEach(function(field) {
        field.addEventListener('blur', validateEmail);
    });
    
    const phoneFields = document.querySelectorAll('input[type="tel"]');
    phoneFields.forEach(function(field) {
        field.addEventListener('blur', validatePhone);
    });
}

/**
 * Initialize File Upload Handlers
 */
function initializeFileUploads() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    
    fileInputs.forEach(function(input) {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                validateFileUpload(file, input);
                showFilePreview(file, input);
            }
        });
    });
}

/**
 * Validate File Upload
 */
function validateFileUpload(file, input) {
    const maxSize = 5 * 1024 * 1024; // 5MB
    const allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'];
    const fileExtension = file.name.split('.').pop().toLowerCase();
    
    // Check file size
    if (file.size > maxSize) {
        showAlert('File size must be less than 5MB', 'danger');
        input.value = '';
        return false;
    }
    
    // Check file type
    if (!allowedTypes.includes(fileExtension)) {
        showAlert('Invalid file type. Allowed types: ' + allowedTypes.join(', '), 'danger');
        input.value = '';
        return false;
    }
    
    return true;
}

/**
 * Show File Preview
 */
function showFilePreview(file, input) {
    const previewContainer = input.parentElement.querySelector('.file-preview');
    if (!previewContainer) return;
    
    const fileName = file.name;
    const fileSize = formatFileSize(file.size);
    
    previewContainer.innerHTML = `
        <div class="file-info">
            <i class="fas fa-file"></i>
            <div class="file-details">
                <div class="file-name">${fileName}</div>
                <div class="file-size">${fileSize}</div>
            </div>
            <button type="button" class="btn-remove-file" onclick="removeFile(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
}

/**
 * Remove File
 */
function removeFile(button) {
    const previewContainer = button.closest('.file-preview');
    const fileInput = previewContainer.parentElement.querySelector('input[type="file"]');
    
    fileInput.value = '';
    previewContainer.innerHTML = '';
}

/**
 * Format File Size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Initialize Dashboard Charts
 */
function initializeDashboardCharts() {
    // Attendance Chart
    const attendanceChart = document.getElementById('attendanceChart');
    if (attendanceChart) {
        createAttendanceChart(attendanceChart);
    }
    
    // Grade Progress Chart
    const gradeChart = document.getElementById('gradeChart');
    if (gradeChart) {
        createGradeChart(gradeChart);
    }
}

/**
 * Create Attendance Chart
 */
function createAttendanceChart(canvas) {
    const ctx = canvas.getContext('2d');
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [75, 15, 10],
                backgroundColor: [
                    '#10b981',
                    '#ef4444',
                    '#f59e0b'
                ],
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

/**
 * Create Grade Chart
 */
function createGradeChart(canvas) {
    const ctx = canvas.getContext('2d');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Module 1', 'Module 2', 'Module 3', 'Module 4', 'Module 5'],
            datasets: [{
                label: 'Grades',
                data: [85, 78, 92, 88, 90],
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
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
                    max: 100
                }
            }
        }
    });
}

/**
 * Refresh Notifications
 */
function refreshNotifications() {
    fetch('controllers/notificationController.php?action=getUnread', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': window.csrfToken || ''
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            updateNotificationBadge(data.count);
            updateNotificationDropdown(data.notifications);
        }
    })
    .catch(error => {
        console.error('Error refreshing notifications:', error);
        // Silently fail to prevent uncaught promise errors
    });
}

/**
 * Update Notification Badge
 */
function updateNotificationBadge(count) {
    const badges = document.querySelectorAll('.notification-badge');
    badges.forEach(badge => {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline';
        } else {
            badge.style.display = 'none';
        }
    });
}

/**
 * Initialize Real-time Features
 */
function initializeRealTimeFeatures() {
    // Check for new messages every 30 seconds
    setInterval(checkNewMessages, 30000);
    
    // Check for assignment updates
    setInterval(checkAssignmentUpdates, 60000);
}

/**
 * Check New Messages
 */
function checkNewMessages() {
    fetch('controllers/messageController.php?action=checkNew', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': window.csrfToken || ''
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.hasNew) {
            showNotification('You have new messages', 'info');
            updateMessageBadge(data.count);
        }
    })
    .catch(error => {
        console.error('Error checking messages:', error);
        // Silently fail to prevent uncaught promise errors
    });
}

/**
 * Check Assignment Updates
 */
function checkAssignmentUpdates() {
    fetch('controllers/assignmentController.php?action=checkUpdates', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': window.csrfToken || ''
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.hasUpdates) {
            showNotification('Assignment updates available', 'info');
        }
    })
    .catch(error => {
        console.error('Error checking assignments:', error);
        // Silently fail to prevent uncaught promise errors
    });
}

/**
 * Show Alert Message
 */
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alertContainer') || createAlertContainer();
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    alertContainer.appendChild(alert);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}

/**
 * Create Alert Container
 */
function createAlertContainer() {
    const container = document.createElement('div');
    container.id = 'alertContainer';
    container.className = 'alert-container';
    
    const contentWrapper = document.querySelector('.content-wrapper');
    if (contentWrapper) {
        contentWrapper.insertBefore(container, contentWrapper.firstChild);
    }
    
    return container;
}

/**
 * Show Toast Notification
 */
function showNotification(message, type = 'info') {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    // Add to toast container
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(toastContainer);
    }
    
    toastContainer.appendChild(toast);
    
    // Initialize and show toast
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove from DOM after hiding
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

/**
 * Validate Email
 */
function validateEmail(event) {
    const email = event.target.value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (email && !emailRegex.test(email)) {
        event.target.setCustomValidity('Please enter a valid email address');
    } else {
        event.target.setCustomValidity('');
    }
}

/**
 * Validate Phone
 */
function validatePhone(event) {
    const phone = event.target.value;
    const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,}$/;
    
    if (phone && !phoneRegex.test(phone)) {
        event.target.setCustomValidity('Please enter a valid phone number');
    } else {
        event.target.setCustomValidity('');
    }
}

/**
 * AJAX Helper Function
 */
function makeAjaxRequest(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'X-CSRF-TOKEN': window.csrfToken,
            'Content-Type': 'application/json'
        }
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    return fetch(url, options)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        });
}

/**
 * Update Message Badge
 */
function updateMessageBadge(count) {
    const badges = document.querySelectorAll('.message-badge');
    badges.forEach(badge => {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline';
        } else {
            badge.style.display = 'none';
        }
    });
}
