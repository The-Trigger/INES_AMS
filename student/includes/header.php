<?php
require_once '../config/config.php';
require_once '../classes/StudentSecurity.php';

// Validate student access
$security = new StudentSecurity();
$security->validateAccess();

$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

$pageTitle = $pageTitle ?? 'Student Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="icon" type="image/png" href="../uploads/ines.png">
    <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo APP_NAME; ?></title>
    <meta name="csrf-token" content="<?php echo CSRFProtection::generateToken(); ?>">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-layout.css">
    <link rel="stylesheet" href="../admin/assets/css/admin-enhancements.css">
    <link rel="stylesheet" href="assets/css/student-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin-layout.js"></script>
    <script src="assets/js/student.js"></script>
    
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <style>
        <?php if (isset($inlineCSS)): ?>
            <?php echo $inlineCSS; ?>
        <?php endif; ?>
    </style>
</head>
<body>
    <div class="admin-wrapper">
        
        <!-- Include Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Header -->
            <header class="header">
                <!-- Left Section -->
                <div class="header-left">
                    <!-- Sidebar Toggle Button -->
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <!-- Site Branding -->
                    <div class="site-branding">
                        <span class="site-name">Student Portal</span>
                    </div>
                </div>
                
                <!-- Center Section with Search -->
                <div class="header-center">
                    <div class="header-search">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" placeholder="Search modules, assignments, grades..." class="search-input" id="globalSearch">
                        <div class="search-suggestions" id="globalSearchSuggestions"></div>
                    </div>
                </div>
                
                <!-- Header Right: Icons -->
                <div class="header-right">
                    <!-- Notification Icon with Dropdown -->
                    <div class="dropdown-container">
                        <button class="header-icon notification-btn" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge">2</span>
                        </button>
                        
                        <!-- Notification Dropdown -->
                        <div class="dropdown-menu notification-dropdown" id="notificationDropdown">
                            <div class="dropdown-header">
                                <h6>Notifications</h6>
                                <span class="notification-count">2 new</span>
                            </div>
                            <div class="dropdown-body">
                                <div class="notification-item unread">
                                    <div class="notification-icon">
                                        <i class="fas fa-clipboard-list text-warning"></i>
                                    </div>
                                    <div class="notification-content">
                                        <p class="notification-text">New assignment posted in Mathematics</p>
                                        <small class="notification-time">10 minutes ago</small>
                                    </div>
                                </div>
                                <div class="notification-item unread">
                                    <div class="notification-icon">
                                        <i class="fas fa-star text-success"></i>
                                    </div>
                                    <div class="notification-content">
                                        <p class="notification-text">Grade posted for Physics Lab Report</p>
                                        <small class="notification-time">1 hour ago</small>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown-footer">
                                <a href="notifications.php" class="btn btn-sm btn-outline-primary">View All Notifications</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Avatar with Dropdown -->
                    <div class="dropdown-container">
                        <button class="header-icon user-btn" id="userBtn">
                            <div class="user-avatar">
                                <?php if (!empty($currentUser['profile_picture'])): ?>
                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>" alt="User Avatar">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                        </button>
                        
                        <!-- User Dropdown -->
                        <div class="dropdown-menu user-dropdown" id="userDropdown">
                            <div class="dropdown-header">
                                <div class="user-info">
                                    <div class="user-avatar-large">
                                        <?php if (!empty($currentUser['profile_picture'])): ?>
                                            <img src="../uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>" alt="User Avatar">
                                        <?php else: ?>
                                            <i class="fas fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-details">
                                        <h6><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h6>
                                        <small><?php echo htmlspecialchars($currentUser['email']); ?></small>
                                        <span class="user-role">Student</span>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown-body">
                                <a href="profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i>
                                    <span>My Profile</span>
                                </a>
                                <a href="settings.php" class="dropdown-item">
                                    <i class="fas fa-cog"></i>
                                    <span>Settings</span>
                                </a>
                                <a href="help.php" class="dropdown-item">
                                    <i class="fas fa-question-circle"></i>
                                    <span>Help & Support</span>
                                </a>
                                <div class="dropdown-divider"></div>
                                <a href="../logout.php" class="dropdown-item logout-item">
                                    <i class="fas fa-sign-out-alt"></i>
                                    <span>Logout</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Page Content -->
            <div class="page-content">
                <?php
                // Display flash messages
                $flash = getFlashMessage();
                if ($flash):
                    $message = $flash['message'];
                    // Handle array messages
                    if (is_array($message)) {
                        $message = implode(' ', $message);
                    }
                ?>
                <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : $flash['type']; ?> alert-dismissible">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php endif; ?>
                
                <!-- Breadcrumb -->
                <?php if (isset($breadcrumbs) && !empty($breadcrumbs)): ?>
                <nav class="breadcrumb">
                    <?php foreach ($breadcrumbs as $index => $crumb): ?>
                        <?php if ($index === count($breadcrumbs) - 1): ?>
                            <span class="breadcrumb-item active"><?php echo htmlspecialchars($crumb['title']); ?></span>
                        <?php else: ?>
                            <a href="<?php echo $crumb['url']; ?>" class="breadcrumb-item"><?php echo htmlspecialchars($crumb['title']); ?></a>
                            <span class="breadcrumb-separator">/</span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <?php endif; ?>
                
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
                    <?php if (isset($pageSubtitle)): ?>
                        <p class="page-subtitle"><?php echo htmlspecialchars($pageSubtitle); ?></p>
                    <?php endif; ?>
                </div>
