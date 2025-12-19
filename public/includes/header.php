<?php
if (!defined('PUBLIC_ACCESS')) {
    die('Direct access not allowed');
}

require_once '../config/config.php';

$db = new Database();

// Get site settings
$settings = [];
$settingsData = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE category IN ('general', 'public')");
foreach ($settingsData as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// Set default page title if not set
if (!isset($pageTitle)) {
    $pageTitle = $settings['school_name'] ?? 'INES Attendance Management System';
}

// Set default page description if not set
if (!isset($pageDescription)) {
    $pageDescription = $settings['seo_description'] ?? 'Modern academic management system with IoT attendance tracking';
}

// Get current page for navigation
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta name="keywords" content="academic management, education, IoT attendance, student portal, timetable, news, events">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo PUBLIC_URL . '/' . basename($_SERVER['PHP_SELF']); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../uploads/ines.png">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/css/public.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Additional CSS -->
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <style>
        /* Public Header Styles */
        .public-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            color: var(--white);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
        }
        
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 1001;
        }

        .navbar-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            border-radius: 26px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .navbar-brand span {
            font-weight: 700;
        }
        
        .navbar-nav {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 0.5rem;
            align-items: center;
        }
        
        .navbar-nav li {
            position: relative;
        }
        
        .navbar-nav a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .navbar-nav a:hover {
            background: rgba(255, 255, 255, 0.15);
            color: var(--secondary-yellow);
            transform: translateY(-2px);
        }
        
        .navbar-nav a.active {
            background: rgba(255, 255, 255, 0.2);
            color: var(--secondary-yellow);
        }
        
        .navbar-nav a.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 30px;
            height: 3px;
            background: var(--secondary-yellow);
            border-radius: 2px;
        }
        
        /* Login Button Styling */
        .navbar-nav a[href*="login"] {
            background: var(--secondary-yellow);
            color: var(--dark-gray);
            font-weight: 600;
            border: 2px solid var(--secondary-yellow);
            margin-left: 0.5rem;
        }
        
        .navbar-nav a[href*="login"]:hover {
            background: transparent;
            color: var(--white);
            border-color: var(--white);
            transform: translateY(-2px);
        }
        
        .navbar-nav a[href*="login"] i {
            font-size: 1rem;
        }
        
        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: var(--white);
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem 0.75rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            z-index: 1001;
        }
        
        .mobile-menu-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: var(--secondary-yellow);
        }
        
        .mobile-menu-toggle:active {
            transform: scale(0.95);
        }
        
        .mobile-menu-toggle i {
            transition: transform 0.3s ease;
        }
        
        .mobile-menu-toggle.active i {
            transform: rotate(90deg);
        }
        
        /* Responsive Design */
        @media (max-width: 968px) {
            .navbar {
                padding: 0 1.5rem;
            }
            
            .navbar-nav {
                gap: 0.25rem;
            }
            
            .navbar-nav a {
                padding: 0.6rem 0.8rem;
                font-size: 0.9rem;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                padding: 0 1rem;
            }
            
            .navbar-brand {
                font-size: 1.25rem;
            }
            
            .navbar-logo {
                width: 35px;
                height: 35px;
            }
            
            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .navbar-nav {
                display: none;
                position: absolute;
                top: calc(100% + 1rem);
                right: 1rem;
                width: calc(100% - 2rem);
                max-width: 320px;
                flex-direction: column;
                gap: 0;
                background: var(--white);
                border-radius: var(--border-radius);
                padding: 0.5rem;
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
                animation: slideDown 0.3s ease-out;
            }
            
            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .navbar-nav.show {
                display: flex;
            }
            
            .navbar-nav li {
                width: 100%;
                border-bottom: 1px solid var(--border-color);
            }
            
            .navbar-nav li:last-child {
                border-bottom: none;
            }
            
            .navbar-nav a {
                color: var(--dark-gray);
                padding: 1rem;
                text-align: left;
                width: 100%;
                border-radius: 0;
                justify-content: flex-start;
            }
            
            .navbar-nav a:hover {
                background: var(--light-gray);
                color: var(--primary-green);
                transform: translateX(5px);
            }
            
            .navbar-nav a.active {
                background: rgba(40, 167, 69, 0.1);
                color: var(--primary-green);
                font-weight: 600;
                border-left: 4px solid var(--primary-green);
            }
            
            .navbar-nav a.active::after {
                display: none;
            }
            
            /* Login Button Mobile Style */
            .navbar-nav a[href*="login"] {
                background: var(--primary-green);
                color: var(--white);
                font-weight: 600;
                border: none;
                border-left: 4px solid var(--secondary-yellow);
                margin-left: 0;
                margin-top: 0.5rem;
                border-radius: var(--border-radius);
            }
            
            .navbar-nav a[href*="login"]:hover {
                background: var(--primary-green-dark);
                color: var(--white);
                transform: translateX(5px);
                border-left-color: var(--secondary-yellow);
            }
            
            .navbar-nav a[href*="login"] i {
                color: var(--secondary-yellow);
            }
        }
        
        @media (max-width: 480px) {
            .navbar {
                padding: 0.5rem 1rem;
            }
            
            .navbar-brand {
                font-size: 1.1rem;
            }
            
            .navbar-logo {
                width: 30px;
                height: 30px;
            }
            
            .navbar-nav {
                right: 0.5rem;
                width: calc(100% - 1rem);
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="public-header">
        <nav class="navbar">
            <a href="index.php" class="navbar-brand">
                <img src="../uploads/ines.png" alt="INES AMS Logo" class="navbar-logo">
                <span><?php echo htmlspecialchars($settings['site_name'] ?? 'INES AMS'); ?></span>
            </a>
            
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()" aria-label="Toggle navigation menu">
                <i class="fas fa-bars"></i>
            </button>
            
            <ul class="navbar-nav" id="navbarNav">
                <li>
                    <a href="index.php" class="<?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li>
                    <a href="timetable.php" class="<?php echo $currentPage === 'timetable' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Timetable</span>
                    </a>
                </li>
                <li>
                    <a href="news.php" class="<?php echo $currentPage === 'news' ? 'active' : ''; ?>">
                        <i class="fas fa-newspaper"></i>
                        <span>News</span>
                    </a>
                </li>
                <li>
                    <a href="events.php" class="<?php echo $currentPage === 'events' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Events</span>
                    </a>
                </li>
                <li>
                    <a href="gallery.php" class="<?php echo $currentPage === 'gallery' ? 'active' : ''; ?>">
                        <i class="fas fa-images"></i>
                        <span>Gallery</span>
                    </a>
                </li>
                <li>
                    <a href="../login.php">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login</span>
                    </a>
                </li>
            </ul>
        </nav>
    </header>
    
    <script>
        function toggleMobileMenu() {
            const nav = document.getElementById('navbarNav');
            const toggle = document.querySelector('.mobile-menu-toggle');
            const icon = toggle.querySelector('i');
            
            nav.classList.toggle('show');
            toggle.classList.toggle('active');
            
            // Change icon between bars and times
            if (nav.classList.contains('show')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            const nav = document.getElementById('navbarNav');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            if (nav && toggle && !nav.contains(e.target) && !toggle.contains(e.target)) {
                nav.classList.remove('show');
                toggle.classList.remove('active');
                const icon = toggle.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });
        
        // Close mobile menu when clicking on a link
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.navbar-nav a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const nav = document.getElementById('navbarNav');
                    const toggle = document.querySelector('.mobile-menu-toggle');
                    
                    if (window.innerWidth <= 768) {
                        nav.classList.remove('show');
                        toggle.classList.remove('active');
                        const icon = toggle.querySelector('i');
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                    }
                });
            });
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const nav = document.getElementById('navbarNav');
                const toggle = document.querySelector('.mobile-menu-toggle');
                
                if (nav.classList.contains('show')) {
                    nav.classList.remove('show');
                    toggle.classList.remove('active');
                    const icon = toggle.querySelector('i');
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            }
        });
    </script>
