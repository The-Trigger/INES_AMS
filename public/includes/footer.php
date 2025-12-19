    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-grid">
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="timetable.php">Timetable</a></li>
                        <li><a href="news.php">News</a></li>
                        <li><a href="events.php">Events</a></li>
                        <li><a href="gallery.php">Gallery</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Academic</h4>
                    <ul>
                        <li><a href="../login.php">Student Portal</a></li>
                        <li><a href="../login.php">Staff Portal</a></li>
                        <li><a href="timetable.php">Class Schedule</a></li>
                        <li><a href="events.php">Academic Calendar</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <div class="contact-info-horizontal">
                        <div class="contact-item">
                            <i class="fas fa-globe"></i>
                            <a href="https://<?php echo htmlspecialchars($settings['website_name'] ?: 'www.ines.ac.rw'); ?>" target="_blank" rel="noopener noreferrer" class="contact-link">
                                <?php echo htmlspecialchars($settings['website_name'] ?: 'Website name not set'); ?>
                            </a>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <a href="mailto:<?php echo htmlspecialchars($settings['contact_email'] ?: 'info@ines.ac.rw'); ?>" class="contact-link">
                                <?php echo htmlspecialchars($settings['contact_email'] ?: 'Email not set'); ?>
                            </a>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <a href="tel:<?php echo htmlspecialchars($settings['contact_phone'] ?: '+250788123456'); ?>" class="contact-link">
                                <?php echo htmlspecialchars($settings['contact_phone'] ?: 'Phone not set'); ?>
                            </a>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($settings['address'] ?: 'Address not set'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Follow Us</h4>
                    <ul>
                        <li><a href="#"><i class="fab fa-facebook"></i> Facebook</a></li>
                        <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                        <li><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></li>
                        <li><a href="#"><i class="fab fa-instagram"></i> Instagram</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($settings['school_name'] ?? 'INES Attendance Management System'); ?>. All rights reserved.</p>
                
            </div>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script src="../assets/js/main.js"></script>
    
    <!-- Additional page-specific scripts -->
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript -->
    <?php if (isset($inlineJS)): ?>
        <script>
            <?php echo $inlineJS; ?>
        </script>
    <?php endif; ?>
    
    <style>
        .footer {
            background: var(--dark-gray);
            color: var(--white);
            padding: 3rem 0 1rem;
            margin-top: 4rem;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .footer-section h4 {
            color: var(--secondary-yellow);
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .footer-section ul {
            list-style: none;
            padding: 0;
        }
        
        .footer-section ul li {
            margin-bottom: 0.75rem;
        }
        
        .footer-section ul li a {
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .footer-section ul li a:hover {
            color: var(--secondary-yellow);
        }
        
        .footer-section ul li i {
            width: 16px;
            font-size: 16px;
            color: var(--secondary-yellow);
            display: inline-block;
            text-align: center;
            line-height: 1;
        }
        
        /* Contact Info Links */
        .footer-section ul li a.contact-link {
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .footer-section ul li a.contact-link:hover {
            color: var(--secondary-yellow);
            text-decoration: underline;
        }
        
        /* Horizontal Contact Info Layout */
        .contact-info-horizontal {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: center;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .contact-item i {
            width: 16px;
            font-size: 16px;
            color: var(--secondary-yellow);
            display: inline-block;
            text-align: center;
            line-height: 1;
            flex-shrink: 0;
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 2rem;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .footer-bottom p {
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .footer {
                padding: 2rem 0 1rem;
            }
            
            .footer-content {
                padding: 0 1rem;
            }
            
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            /* Mobile: Contact items stack vertically */
            .contact-info-horizontal {
                flex-direction: column;
                gap: 0.75rem;
                align-items: flex-start;
            }
            
            .contact-item {
                gap: 0.5rem;
            }
        }
    </style>
</body>
</html>
