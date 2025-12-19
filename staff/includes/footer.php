            </div>
        </div>
    </div>
    
    <!-- Alert Container for Dynamic Messages -->
    <div class="alert-container"></div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="loading-logo">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="spinner-dual-ring"></div>
            <div class="loading-text">Loading, please wait...</div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="<?php echo isset($pathPrefix) ? $pathPrefix : ''; ?>../assets/js/loading.js"></script>
    <script src="<?php echo isset($pathPrefix) ? $pathPrefix : ''; ?>../assets/js/main.js"></script>
    
    <!-- Additional page-specific scripts -->
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript -->
    <script>
        // Global search functionality
        const globalSearch = document.getElementById('globalSearch');
        if (globalSearch) {
            globalSearch.addEventListener('input', function() {
                const searchTerm = this.value.trim();
                if (searchTerm.length > 2) {
                    // Implement global search functionality
                    console.log('Searching for:', searchTerm);
                    // You can implement AJAX search here
                }
            });
        }
        
        // Mobile responsiveness enhancements
        function initMobileResponsiveness() {
            // Add touch-friendly classes for mobile
            if (window.innerWidth <= 768) {
                document.body.classList.add('mobile-device');
                
                // Make tables horizontally scrollable on mobile
                const tables = document.querySelectorAll('.table-responsive');
                tables.forEach(table => {
                    table.style.overflowX = 'auto';
                    table.style.webkitOverflowScrolling = 'touch';
                });
                
                // Add mobile-friendly button spacing
                const btnGroups = document.querySelectorAll('.btn-group');
                btnGroups.forEach(group => {
                    if (window.innerWidth <= 576) {
                        group.classList.add('btn-group-vertical');
                    }
                });
                
                // Optimize form layouts for mobile
                const formRows = document.querySelectorAll('.form-row');
                formRows.forEach(row => {
                    if (window.innerWidth <= 768) {
                        row.classList.add('mobile-form-row');
                    }
                });
            }
        }
        
        // Initialize mobile responsiveness on load and resize
        initMobileResponsiveness();
        window.addEventListener('resize', initMobileResponsiveness);
        
        // Touch-friendly interactions
        if ('ontouchstart' in window) {
            document.body.classList.add('touch-device');
            
            // Add touch feedback for buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.95)';
                });
                
                button.addEventListener('touchend', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        }
        
        // Page-specific JavaScript
        <?php if (isset($inlineJS)): ?>
            <?php echo $inlineJS; ?>
        <?php endif; ?>
        
        // Toast notification functions
        function showSessionToast() {
            // Check for session toast messages
            const toastMessage = '<?php echo isset($_SESSION["toast_message"]) ? addslashes($_SESSION["toast_message"]) : ""; ?>';
            const toastType = '<?php echo isset($_SESSION["toast_type"]) ? addslashes($_SESSION["toast_type"]) : "info"; ?>';
            
            if (toastMessage) {
                showToast(toastMessage, toastType);
                // Clear session variables after showing
                <?php 
                if (isset($_SESSION['toast_message'])) {
                    unset($_SESSION['toast_message']);
                    unset($_SESSION['toast_type']);
                }
                ?>
            }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            
            const iconMap = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                warning: 'fas fa-exclamation-triangle',
                info: 'fas fa-info-circle'
            };
            
            const titleMap = {
                success: 'Success',
                error: 'Error',
                warning: 'Warning',
                info: 'Information'
            };

            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="${iconMap[type] || iconMap.info}"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-title">${titleMap[type] || 'Information'}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="closeToast(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            container.appendChild(toast);
            
            // Trigger animation
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            
            // Auto-dismiss after 5 seconds
            setTimeout(() => {
                closeToast(toast.querySelector('.toast-close'));
            }, 5000);
        }

        function closeToast(closeBtn) {
            const toast = closeBtn.closest('.toast-notification');
            if (toast) {
                toast.classList.remove('show');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }
        }

        // Show session toast on page load
        document.addEventListener('DOMContentLoaded', function() {
            showSessionToast();
        });
    </script>
</body>
</html>
