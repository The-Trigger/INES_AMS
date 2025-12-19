/**
 * INES Academic Management System - Main JavaScript
 * Handles all frontend interactions and AJAX requests
 */

// Prevent duplicate declarations
if (typeof window.INES === 'undefined') {
    class INES {
    constructor() {
        this.init();
    }

    init() {
        this.bindEvents();
        this.initializeComponents();
        this.setupAjax();
    }

    bindEvents() {

        // Submenu toggle
        document.addEventListener('click', (e) => {
            if (e.target.matches('.has-submenu > a') || e.target.closest('.has-submenu > a')) {
                e.preventDefault();
                this.toggleSubmenu(e.target.closest('.has-submenu'));
            }
        });

        // Form submissions
        document.addEventListener('submit', (e) => {
            if (e.target.matches('.ajax-form')) {
                e.preventDefault();
                this.handleAjaxForm(e.target);
            }
        });

        // Multi-step form navigation
        document.addEventListener('click', (e) => {
            if (e.target.matches('.next-step')) {
                e.preventDefault();
                this.nextStep();
            }
            if (e.target.matches('.prev-step')) {
                e.preventDefault();
                this.prevStep();
            }
        });

        // Search functionality
        document.addEventListener('input', (e) => {
            if (e.target.matches('.search-input')) {
                this.debounce(() => this.handleSearch(e.target), 300)();
            }
        });

        // Table actions
        document.addEventListener('click', (e) => {
            if (e.target.matches('.btn-delete') || e.target.closest('.btn-delete')) {
                e.preventDefault();
                this.confirmDelete(e.target.closest('.btn-delete'));
            }
        });

        // Modal triggers
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-modal]') || e.target.closest('[data-modal]')) {
                e.preventDefault();
                const modalId = e.target.getAttribute('data-modal') || e.target.closest('[data-modal]').getAttribute('data-modal');
                this.showModal(modalId);
            }
        });

        // Close modals
        document.addEventListener('click', (e) => {
            if (e.target.matches('.modal-close') || e.target.matches('.modal-backdrop')) {
                this.closeModal();
            }
        });

        // Escape key to close modals
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });
    }

    initializeComponents() {
        // Initialize tooltips
        this.initTooltips();
        
        // Initialize select2 dropdowns
        this.initSelect2();
        
        // Initialize date pickers
        this.initDatePickers();
        
        // Initialize file uploads
        this.initFileUploads();
        
        // Load dashboard stats if on dashboard
        if (document.querySelector('.dashboard-stats')) {
            this.loadDashboardStats();
        }
        
        // Auto-refresh attendance logs
        if (document.querySelector('.attendance-logs')) {
            this.startAttendanceRefresh();
        }
    }

    setupAjax() {
        // Set default AJAX headers
        const token = document.querySelector('meta[name="csrf-token"]');
        if (token) {
            this.csrfToken = token.getAttribute('content');
        }
    }


    toggleSubmenu(menuItem) {
        menuItem.classList.toggle('open');
        const submenu = menuItem.querySelector('.submenu');
        if (submenu) {
            submenu.style.display = menuItem.classList.contains('open') ? 'block' : 'none';
        }
    }

    // Multi-step form functionality
    nextStep() {
        const currentStep = document.querySelector('.step-content.active');
        const nextStep = currentStep.nextElementSibling;
        
        if (this.validateStep(currentStep) && nextStep) {
            currentStep.classList.remove('active');
            nextStep.classList.add('active');
            this.updateStepProgress();
        }
    }

    prevStep() {
        const currentStep = document.querySelector('.step-content.active');
        const prevStep = currentStep.previousElementSibling;
        
        if (prevStep) {
            currentStep.classList.remove('active');
            prevStep.classList.add('active');
            this.updateStepProgress();
        }
    }

    validateStep(step) {
        const requiredFields = step.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                this.showFieldError(field, 'This field is required');
                isValid = false;
            } else {
                this.clearFieldError(field);
            }
        });
        
        return isValid;
    }

    updateStepProgress() {
        const steps = document.querySelectorAll('.step-item');
        const activeStep = document.querySelector('.step-content.active');
        const activeIndex = Array.from(document.querySelectorAll('.step-content')).indexOf(activeStep);
        
        steps.forEach((step, index) => {
            step.classList.remove('active', 'completed');
            if (index === activeIndex) {
                step.classList.add('active');
            } else if (index < activeIndex) {
                step.classList.add('completed');
            }
        });
    }

    // AJAX form handling
    async handleAjaxForm(form) {
        const formData = new FormData(form);
        const submitBtn = form.querySelector('[type="submit"]');
        const originalText = submitBtn.textContent;
        
        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
        
        try {
            const response = await fetch(form.action, {
                method: form.method || 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': this.csrfToken
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('success', result.message);
                if (result.redirect) {
                    setTimeout(() => window.location.href = result.redirect, 1500);
                } else if (result.reload) {
                    setTimeout(() => window.location.reload(), 1500);
                }
            } else {
                this.showAlert('error', result.message);
                if (result.errors) {
                    this.showFormErrors(form, result.errors);
                }
            }
        } catch (error) {
            console.error('AJAX Error:', error);
            this.showAlert('error', 'An error occurred. Please try again.');
        } finally {
            // Reset button state
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    }

    // Search functionality
    handleSearch(input) {
        const searchTerm = input.value.trim();
        const targetTable = input.getAttribute('data-target') || '.data-table';
        const table = document.querySelector(targetTable);
        
        if (!table) return;
        
        if (searchTerm.length === 0) {
            this.showAllRows(table);
            return;
        }
        
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm.toLowerCase())) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    showAllRows(table) {
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => row.style.display = '');
    }

    // Alert system
    showAlert(type, message, duration = 5000) {
        const alertContainer = document.querySelector('.alert-container') || this.createAlertContainer();
        
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible`;
        alert.innerHTML = `
            <span>${message}</span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        alertContainer.appendChild(alert);
        
        // Auto remove after duration
        setTimeout(() => {
            if (alert.parentElement) {
                alert.remove();
            }
        }, duration);
    }

    createAlertContainer() {
        const container = document.createElement('div');
        container.className = 'alert-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        `;
        document.body.appendChild(container);
        return container;
    }

    // Form validation
    showFieldError(field, message) {
        this.clearFieldError(field);
        
        field.classList.add('is-invalid');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }

    clearFieldError(field) {
        field.classList.remove('is-invalid');
        const errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (errorDiv) {
            errorDiv.remove();
        }
    }

    showFormErrors(form, errors) {
        Object.keys(errors).forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                this.showFieldError(field, errors[fieldName]);
            }
        });
    }

    // Modal functionality
    showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'block';
            document.body.classList.add('modal-open');
        }
    }

    closeModal() {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.style.display = 'none';
        });
        document.body.classList.remove('modal-open');
    }

    // Delete confirmation
    confirmDelete(button) {
        const message = button.getAttribute('data-message') || 'Are you sure you want to delete this item?';
        
        if (confirm(message)) {
            const url = button.getAttribute('href') || button.getAttribute('data-url');
            this.performDelete(url);
        }
    }

    async performDelete(url) {
        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': this.csrfToken
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('success', result.message);
                setTimeout(() => window.location.reload(), 1500);
            } else {
                this.showAlert('error', result.message);
            }
        } catch (error) {
            console.error('Delete Error:', error);
            this.showAlert('error', 'An error occurred while deleting.');
        }
    }

    // Component initializers
    initTooltips() {
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                this.showTooltip(e.target, e.target.getAttribute('data-tooltip'));
            });
            element.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    }

    showTooltip(element, text) {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        tooltip.style.cssText = `
            position: absolute;
            background: #333;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 10000;
            pointer-events: none;
        `;
        
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
        tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
        
        this.currentTooltip = tooltip;
    }

    hideTooltip() {
        if (this.currentTooltip) {
            this.currentTooltip.remove();
            this.currentTooltip = null;
        }
    }

    initSelect2() {
        // Initialize searchable select boxes
        const selects = document.querySelectorAll('.select2');
        selects.forEach(select => {
            // Simple searchable select implementation
            this.makeSelectSearchable(select);
        });
    }

    makeSelectSearchable(select) {
        const wrapper = document.createElement('div');
        wrapper.className = 'select-wrapper';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'form-control select-search';
        searchInput.placeholder = 'Search...';
        wrapper.insertBefore(searchInput, select);
        
        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.toLowerCase();
            const options = select.querySelectorAll('option');
            
            options.forEach(option => {
                if (option.textContent.toLowerCase().includes(searchTerm)) {
                    option.style.display = '';
                } else {
                    option.style.display = 'none';
                }
            });
        });
    }

    initDatePickers() {
        const dateInputs = document.querySelectorAll('input[type="date"]');
        dateInputs.forEach(input => {
            // Add date validation and formatting
            input.addEventListener('change', (e) => {
                this.validateDate(e.target);
            });
        });
    }

    validateDate(input) {
        const date = new Date(input.value);
        const today = new Date();
        
        if (input.hasAttribute('data-min-date')) {
            const minDate = new Date(input.getAttribute('data-min-date'));
            if (date < minDate) {
                this.showFieldError(input, 'Date cannot be earlier than minimum allowed date');
                return false;
            }
        }
        
        if (input.hasAttribute('data-max-date')) {
            const maxDate = new Date(input.getAttribute('data-max-date'));
            if (date > maxDate) {
                this.showFieldError(input, 'Date cannot be later than maximum allowed date');
                return false;
            }
        }
        
        this.clearFieldError(input);
        return true;
    }

    initFileUploads() {
        const fileInputs = document.querySelectorAll('input[type="file"]');
        fileInputs.forEach(input => {
            input.addEventListener('change', (e) => {
                this.handleFileUpload(e.target);
            });
        });
    }

    handleFileUpload(input) {
        const file = input.files[0];
        if (!file) return;
        
        // Validate file size
        const maxSize = input.getAttribute('data-max-size') || 5242880; // 5MB default
        if (file.size > maxSize) {
            this.showFieldError(input, 'File size exceeds maximum allowed size');
            input.value = '';
            return;
        }
        
        // Validate file type
        const allowedTypes = input.getAttribute('data-allowed-types');
        if (allowedTypes) {
            const types = allowedTypes.split(',');
            const fileExtension = file.name.split('.').pop().toLowerCase();
            if (!types.includes(fileExtension)) {
                this.showFieldError(input, 'File type not allowed');
                input.value = '';
                return;
            }
        }
        
        // Show preview for images
        if (file.type.startsWith('image/')) {
            this.showImagePreview(input, file);
        }
        
        this.clearFieldError(input);
    }

    showImagePreview(input, file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            let preview = input.parentNode.querySelector('.image-preview');
            if (!preview) {
                preview = document.createElement('div');
                preview.className = 'image-preview';
                input.parentNode.appendChild(preview);
            }
            
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 4px; margin-top: 10px;">
            `;
        };
        reader.readAsDataURL(file);
    }

    // Dashboard functionality
    async loadDashboardStats() {
        try {
            const response = await fetch('/api/dashboard-stats.php', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const stats = await response.json();
            this.updateDashboardStats(stats);
        } catch (error) {
            console.error('Failed to load dashboard stats:', error);
        }
    }

    updateDashboardStats(stats) {
        Object.keys(stats).forEach(key => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) {
                element.textContent = stats[key];
            }
        });
    }

    // Attendance refresh
    startAttendanceRefresh() {
        setInterval(() => {
            this.refreshAttendanceLogs();
        }, 30000); // Refresh every 30 seconds
    }

    async refreshAttendanceLogs() {
        try {
            const response = await fetch('/api/attendance-logs.php', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const logs = await response.json();
            this.updateAttendanceLogs(logs);
        } catch (error) {
            console.error('Failed to refresh attendance logs:', error);
        }
    }

    updateAttendanceLogs(logs) {
        const container = document.querySelector('.attendance-logs tbody');
        if (container && logs.length > 0) {
            container.innerHTML = logs.map(log => `
                <tr>
                    <td>${log.user_name}</td>
                    <td>${log.user_type}</td>
                    <td>${log.method}</td>
                    <td><span class="badge badge-${this.getStatusColor(log.status)}">${log.status}</span></td>
                    <td>${log.check_in_time}</td>
                </tr>
            `).join('');
        }
    }

    getStatusColor(status) {
        const colors = {
            'present': 'success',
            'late': 'warning',
            'partial': 'info',
            'absent': 'danger'
        };
        return colors[status] || 'secondary';
    }

    // Utility functions
    debounce(func, wait) {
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

    formatCurrency(amount, currency = 'RWF') {
        return new Intl.NumberFormat('en-RW', {
            style: 'currency',
            currency: currency
        }).format(amount);
    }

    formatDate(date, options = {}) {
        return new Intl.DateTimeFormat('en-RW', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            ...options
        }).format(new Date(date));
    }
    }

    // Initialize the application when DOM is loaded
    document.addEventListener('DOMContentLoaded', () => {
        window.INES = new INES();
        
    });

    // Export for use in other scripts
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = INES;
    }
}
