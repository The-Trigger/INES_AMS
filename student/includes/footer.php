            </div>
            <!-- End Page Content -->
            
        </div>
        <!-- End Main Content -->
        
    </div>
    <!-- End Admin Wrapper -->
    
    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-content">
            <div class="footer-left">
                <span>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> Student Portal. All rights reserved.</span>
            </div>
            <div class="footer-right">
                <span>Version <?php echo APP_VERSION ?? '1.0.0'; ?></span>
                <span class="separator">|</span>
                <a href="help.php" class="footer-link">Help & Support</a>
                <span class="separator">|</span>
                <a href="privacy.php" class="footer-link">Privacy Policy</a>
            </div>
        </div>
    </footer>
    
    <style>
        .main-footer {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-top: 2px solid #28a745;
            padding: 2rem 1.5rem;
            margin-top: 3rem;
            box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.05);
            position: relative;
            bottom: 0;
            width: 100%;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .footer-left {
            color: #666;
            font-size: 0.9rem;
        }

        .footer-right {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
            color: #666;
            font-size: 0.9rem;
        }

        .footer-link {
            color: #28a745;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .footer-link:hover {
            color: #1e8449;
            text-decoration: underline;
        }

        .separator {
            color: #ccc;
            margin: 0 0.25rem;
        }

        @media (max-width: 768px) {
            .main-footer {
                padding: 1.5rem 1rem;
                margin-top: 2rem;
            }

            .footer-content {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }

            .footer-left,
            .footer-right {
                width: 100%;
            }

            .footer-right {
                justify-content: center;
            }
        }
    </style>
    
    <!-- Custom JavaScript -->
    <script>
        // CSRF Token for AJAX requests
        window.csrfToken = '<?php echo CSRFProtection::generateToken(); ?>';
        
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
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        if (alert.parentNode) {
                            alert.parentNode.removeChild(alert);
                        }
                    }, 300);
                }, 5000);
            });
        }, 100);
    </script>
    
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (isset($inlineJS)): ?>
        <script>
            <?php echo $inlineJS; ?>
        </script>
    <?php endif; ?>
    
</body>
</html>
