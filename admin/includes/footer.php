            </div>
        </div>
    </div>
    
    <!-- Alert Container for Dynamic Messages -->
    <div class="alert-container"></div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="loading-logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="spinner-dual-ring"></div>
            <div class="loading-text">Loading, please wait...</div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="../assets/js/loading.js"></script>
    <script src="../assets/js/main.js"></script>
    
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
    </script>
</body>
</html>
