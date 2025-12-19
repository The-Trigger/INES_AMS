<?php
// Detect if we're in a subdirectory (role-specific folder)
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
$roleDirectories = ['ict', 'examination', 'finance', 'faculty', 'laboratory', 'lecturer', 'registration', 'student-support', 'supervisor', 'blog', 'security', 'general', 'department'];
$isSubdirectory = in_array($currentDir, $roleDirectories);
$pathPrefix = $isSubdirectory ? '../' : '';

require_once ($isSubdirectory ? '../../' : '../') . 'config/config.php';

// Validate access
validateStaffAccess();

$security = new StaffSecurity();
$currentUser = $security->getCurrentUser();
$userRole = $currentUser['role'] ?? 'staff';
$scope = getStaffScope();

// Initialize role-specific security classes
$db = $security->getDatabase();

// Initialize security objects
$hodSecurity = null;

// Get system name from database
$systemName = 'INES AMS'; // Default fallback
try {
    $systemName = $db->fetchColumn("SELECT value FROM settings WHERE `key` = 'site_name' AND category = 'general'") ?: 'INES AMS';
} catch (Exception $e) {
    // Keep default if query fails
}

// For Department Head - initialize HoDSecurity
if (strtolower($userRole) === 'department_head' && $currentDir === 'department') {
    require_once __DIR__ . '/../../classes/HoDSecurity.php';
    $hodSecurity = new HoDSecurity();
    $hodSecurity->validateAccess();
}

// Validate access for department pages
if ($currentDir === 'department' && !$hodSecurity) {
    header('Location: ../dashboard.php?error=access_denied');
    exit;
}

// For Faculty Head - initialize FacultySecurity
if (in_array(strtolower($userRole), ['faculty_head', 'dean', 'faculty_secretary']) && $currentDir === 'faculty') {
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();
}

// For Lecturer - initialize LecturerSecurity
if (in_array(strtolower($userRole), ['lecturer', 'senior_lecturer', 'head_lecturer']) && $currentDir === 'lecturer') {
    require_once __DIR__ . '/../../config/functions.php';
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();
}

// Feature-level access guard based on current page
require_once __DIR__ . '/../../classes/RoleAccess.php';
$script = basename($_SERVER['PHP_SELF']);
$featureMap = [
    'index.php' => 'dashboard',
    'dashboard.php' => 'dashboard',
    'drafts.php' => 'drafts',
    'submissions.php' => 'submissions',
    'students.php' => 'students',
    'lecturers.php' => 'lecturers',
    'timetable.php' => 'timetable',
    'attendance.php' => 'attendance',
    'classes.php' => 'classes',
    'modules.php' => 'modules',
    'assignments.php' => 'assignments',
    'grades.php' => 'grades',
    'examinations.php' => 'examinations',
    'exam-requests.php' => 'examinations',
    'finance.php' => 'finance',
    'fees.php' => 'fees',
    'payments.php' => 'payments',
    'transactions.php' => 'transactions',
    'invoices.php' => 'invoices',
    'receipts.php' => 'receipts',
    'fee_structure.php' => 'fee_structure',
    'department.php' => 'department',
    'departments.php' => 'departments',
    'users.php' => 'users',
    'systems.php' => 'systems',
    'blog.php' => 'blog',
    'news.php' => 'news',
    'events.php' => 'events',
    'gallery.php' => 'gallery',
    'security.php' => 'security',
    'logs.php' => 'logs',
    'ict.php' => 'ict',
    'devices.php' => 'devices',
    'academics.php' => 'academics',
    'registration.php' => 'registration',
    'laboratories.php' => 'laboratories',
    'equipment.php' => 'equipment',
    'notices.php' => 'notices',
    'reports.php' => 'reports',
    'profile.php' => 'profile'
];
$currentFeature = $featureMap[$script] ?? null;
if ($currentFeature && !RoleAccess::hasAccess($userRole, $currentFeature)) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}

// Determine panel name based on role
$panelName = 'Staff Panel';
if ($userRole === 'lecturer') {
    $panelName = 'Lecturer Panel';
} elseif (in_array($userRole, ['department_head', 'faculty_head'])) {
    $panelName = 'Academic Panel';
}

$pageTitle = $pageTitle ?? 'Staff Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo APP_NAME; ?></title>
    <meta name="csrf-token" content="<?php echo CSRFProtection::generateToken(); ?>">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?php echo $pathPrefix; ?>../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="<?php echo $pathPrefix; ?>assets/css/staff-layout.css">
    <link rel="stylesheet" href="<?php echo $pathPrefix; ?>assets/css/staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.INES_BASE_URL = '<?php echo rtrim(APP_URL, '/'); ?>';
    </script>
    <script src="<?php echo $pathPrefix; ?>assets/js/staff.js"></script>
    
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <style>
        <?php if (isset($inlineCSS)): ?>
            <?php echo $inlineCSS; ?>
        <?php endif; ?>
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        }

        .toast-notification {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            margin-bottom: 10px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            transform: translateX(400px);
            opacity: 0;
            transition: all 0.3s ease;
            border-left: 4px solid;
            min-width: 350px;
        }

        .toast-notification.show {
            transform: translateX(0);
            opacity: 1;
        }

        .toast-notification.success {
            border-left-color: #28a745;
        }

        .toast-notification.error {
            border-left-color: #dc3545;
        }

        .toast-notification.warning {
            border-left-color: #ffc107;
        }

        .toast-notification.info {
            border-left-color: #17a2b8;
        }

        .toast-icon {
            margin-right: 12px;
            font-size: 20px;
            flex-shrink: 0;
            order: -1;
        }

        .toast-notification.success .toast-icon {
            color: #28a745;
        }

        .toast-notification.error .toast-icon {
            color: #dc3545;
        }

        .toast-notification.warning .toast-icon {
            color: #ffc107;
        }

        .toast-notification.info .toast-icon {
            color: #17a2b8;
        }

        .toast-content {
            flex-grow: 1;
        }

        .toast-title {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .toast-message {
            font-size: 13px;
            color: #666;
            line-height: 1.4;
        }

        .toast-close {
            background: none;
            border: none;
            font-size: 16px;
            color: #999;
            cursor: pointer;
            padding: 0;
            margin-left: 12px;
            flex-shrink: 0;
            transition: color 0.2s ease;
        }

        .toast-close:hover {
            color: #666;
        }

        /* Metric / stats cards */
        .stats-card {
            border: none;
            border-radius: 26px;
            background: #ffffff;
            box-shadow: 0 15px 40px rgba(15, 23, 42, 0.08);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            height: 100%;
            padding: 0.35rem;
        }
        .stats-card .card-body {
            padding: 0.9rem 1.15rem;
        }
        .stats-card .card-body .d-flex {
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 1.15rem;
            flex-wrap: nowrap;
        }
        .stats-card .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #0f172a;
            background: linear-gradient(140deg, #6ee7b7, #fef08a);
            box-shadow: inset 0 0 18px rgba(255, 255, 255, 0.35);
            flex-shrink: 0;
            order: -1;
        }
        .stats-card h6 {
            font-size: 0.7rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            margin-bottom: 0;
            color: #9ca3af;
        }
        .stats-card h3 {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0;
            color: #0f172a;
        }
        .stats-card small {
            font-size: 0.72rem;
            color: #94a3b8;
        }
        .stats-card .card-body .d-flex > div:first-child {
            display: flex;
            flex-direction: column;
            gap: 0.1rem;
            min-width: 0;
        }
        .stats-card .card-body .d-flex > div:first-child h6 {
            order: 2;
        }
        .stats-card .card-body .d-flex > div:first-child h3 {
            order: 1;
        }
        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 22px 48px rgba(15, 23, 42, 0.12);
        }
        .stats-card .stats-icon.bg-primary {
            background: linear-gradient(135deg, #a0f0ff, #4cc9ff);
            color: #083344;
        }
        .stats-card .stats-icon.bg-success {
            background: linear-gradient(135deg, #a8ff78, #78ffd6);
            color: #0f3d1e;
        }
        .stats-card .stats-icon.bg-warning {
            background: linear-gradient(135deg, #ffe259, #ffa751);
            color: #4c230f;
        }
        .stats-card .stats-icon.bg-info {
            background: linear-gradient(135deg, #9face6, #74ebd5);
            color: #083344;
        }
        .stats-card .stats-icon.bg-secondary {
            background: linear-gradient(135deg, #dfe9f3, #ccd5e0);
            color: #475569;
        }
        .stats-card .stats-icon.bg-danger {
            background: linear-gradient(135deg, #ff9a9e, #f6416c);
            color: #43060e;
        }
        
        /* Menu Badge Styles */
        .menu-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            font-size: 10px;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
            line-height: 1.2;
            box-shadow: 0 2px 4px rgba(238, 90, 36, 0.3);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 2px 4px rgba(238, 90, 36, 0.3);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 2px 8px rgba(238, 90, 36, 0.5);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 2px 4px rgba(238, 90, 36, 0.3);
            }
        }
        
        .menu-link {
            position: relative;
        }
        
        /* Enhanced Search Results */
        .header-search {
            position: relative;
            width: 100%;
            max-width: 500px;
        }
        
        .search-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            margin-top: 8px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .search-result {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        
        .search-result:hover {
            background-color: #f8f9fa;
            border-left-color: #667eea;
            transform: translateX(4px);
            box-shadow: inset 0 0 8px rgba(102, 126, 234, 0.1);
        }
        
        .search-result:active {
            background-color: #e9ecef;
        }
        
        .search-result:last-child {
            border-bottom: none;
        }
        
        .search-result-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-size: 14px;
            margin-right: 12px;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        
        .search-result:hover .search-result-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        /* Icon color variations based on type */
        .type-room .search-result-icon {
            background: linear-gradient(135deg, #ffc107, #ff9800);
        }
        
        .type-room:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.4);
        }
        
        .type-student .search-result-icon {
            background: linear-gradient(135deg, #42a5f5, #2196f3);
        }
        
        .type-student:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(33, 150, 243, 0.4);
        }
        
        .type-lecturer .search-result-icon {
            background: linear-gradient(135deg, #ab47bc, #7b1fa2);
        }
        
        .type-lecturer:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(123, 31, 162, 0.4);
        }
        
        .type-class .search-result-icon {
            background: linear-gradient(135deg, #ff7043, #e64a19);
        }
        
        .type-class:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(230, 74, 25, 0.4);
        }
        
        .type-module .search-result-icon {
            background: linear-gradient(135deg, #ec407a, #c2185b);
        }
        
        .type-module:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(194, 24, 91, 0.4);
        }
        
        .type-exam .search-result-icon {
            background: linear-gradient(135deg, #5c6bc0, #3f51b5);
        }
        
        .type-exam:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(63, 81, 181, 0.4);
        }
        
        .type-assignment .search-result-icon {
            background: linear-gradient(135deg, #26a69a, #009688);
        }
        
        .type-assignment:hover .search-result-icon {
            box-shadow: 0 4px 12px rgba(0, 150, 136, 0.4);
        }
        
        .search-result-content {
            flex-grow: 1;
            min-width: 0;
        }
        
        .search-result-title {
            font-weight: 600;
            font-size: 14px;
            color: #2c3e50;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: color 0.2s ease;
        }
        
        .search-result:hover .search-result-title {
            color: #667eea;
        }
        
        .search-result-subtitle {
            font-size: 12px;
            color: #6c757d;
            margin-bottom: 2px;
        }
        
        .search-result-description {
            font-size: 11px;
            color: #868e96;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .search-result-type {
            flex-shrink: 0;
            margin-left: 8px;
        }
        
        .type-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: transform 0.2s ease;
        }
        
        .search-result:hover .type-badge {
            transform: scale(1.05);
        }
        
        .type-student { background: #e3f2fd; color: #1976d2; }
        .type-lecturer { background: #f3e5f5; color: #7b1fa2; }
        .type-lecturer_supervisor, .type-senior_lecturer, .type-head_lecturer { background: #f3e5f5; color: #7b1fa2; }
        .type-department_head, .type-faculty_head { background: #e8f5e8; color: #388e3c; }
        .type-class { background: #fff3e0; color: #f57c00; }
        .type-module { background: #fce4ec; color: #c2185b; }
        .type-exam { background: #e8eaf6; color: #3f51b5; }
        .type-request { background: #f1f8e9; color: #689f38; }
        .type-assignment { background: #e0f2f1; color: #00796b; }
        .type-room { background: #e0f2f1; color: #00796b; }
        
        .search-no-results {
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }
        
        .search-no-results i {
            font-size: 24px;
            margin-bottom: 8px;
            display: block;
            color: #dee2e6;
        }
        
        .search-loading {
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }
        
        .search-loading i {
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="staff-wrapper">
        
        <!-- Toast Notification Container -->
        <div id="toast-container" class="toast-container"></div>
        
        <!-- Include Sidebar -->
        <?php include 'sidebar.php'; ?>
        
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
                        <span class="site-name">
                            <?php echo htmlspecialchars($systemName); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Center Section with Search -->
                <div class="header-center">
                    <div class="header-search">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" placeholder="Search names, IDs, classes, exams, modules, assignments..." class="search-input" id="globalSearch">
                        <div class="search-suggestions" id="globalSearchSuggestions"></div>
                    </div>
                </div>
                
                <!-- Header Right: Icons -->
                <div class="header-right">
                    <!-- Notification Icon with Dropdown -->
                    <div class="dropdown-container">
                        <button class="header-icon notification-btn" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge">3</span>
                        </button>
                        
                        <!-- Notification Dropdown -->
                        <div class="dropdown-menu notification-dropdown" id="notificationDropdown">
                            <div class="dropdown-header">
                                <h6>Notifications</h6>
                                <span class="notification-count">3 new</span>
                            </div>
                            <div class="dropdown-body">
                                <div class="notification-item unread">
                                    <div class="notification-icon">
                                        <i class="fas fa-file-alt text-success"></i>
                                    </div>
                                    <div class="notification-content">
                                        <p class="notification-text">New draft submitted for review</p>
                                        <small class="notification-time">5 minutes ago</small>
                                    </div>
                                </div>
                                <div class="notification-item unread">
                                    <div class="notification-icon">
                                        <i class="fas fa-user-graduate text-info"></i>
                                    </div>
                                    <div class="notification-content">
                                        <p class="notification-text">Student enrollment update required</p>
                                        <small class="notification-time">20 minutes ago</small>
                                    </div>
                                </div>
                                <div class="notification-item unread">
                                    <div class="notification-icon">
                                        <i class="fas fa-calendar text-warning"></i>
                                    </div>
                                    <div class="notification-content">
                                        <p class="notification-text">Timetable changes pending approval</p>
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
                                <h6><?php echo htmlspecialchars(($currentUser['first_name'] ?? 'Guest') . ' ' . ($currentUser['last_name'] ?? '')); ?></h6>
                                <small><?php echo htmlspecialchars($currentUser['email'] ?? 'guest@example.com'); ?></small>
                                <span class="user-role"><?php 
                                    require_once __DIR__ . '/../../classes/RoleAccess.php';
                                    echo htmlspecialchars(RoleAccess::getRoleDisplayName($currentUser['role'] ?? 'staff')); 
                                ?></span>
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
                                <a href="/INES/logout.php" class="dropdown-item logout-item">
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
                ?>
                <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : $flash['type']; ?> alert-dismissible">
                    <?php echo htmlspecialchars($flash['message']); ?>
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
