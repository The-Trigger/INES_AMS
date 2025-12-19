<?php
require_once '../config/config.php';

$auth = new Auth();
$currentUser = $auth->getCurrentUser();
$userRole = $currentUser['role'] ?? null;

// Define menu items with role-based access
$menuItems = [
    [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => 'dashboard.php',
        'roles' => ['super_admin', 'admin', 'Lecturer', 'student', 'bursar']
    ],
    [
        'title' => 'Academic Structure',
        'icon' => 'fas fa-university',
        'roles' => ['super_admin', 'admin'],
        'submenu' => [
            ['title' => 'Faculties', 'url' => 'faculties.php', 'icon' => 'fas fa-building'],
            ['title' => 'Departments', 'url' => 'departments.php', 'icon' => 'fas fa-sitemap'],
            ['title' => 'Classes', 'url' => 'classes.php', 'icon' => 'fas fa-chalkboard'],
            ['title' => 'Rooms', 'url' => 'rooms.php', 'icon' => 'fas fa-door-open'],
            ['title' => 'Modules', 'url' => 'modules.php', 'icon' => 'fas fa-book']
        ]
    ],
    [
        'title' => 'People',
        'icon' => 'fas fa-users',
        'roles' => ['super_admin', 'admin', 'Lecturer'],
        'submenu' => [
            ['title' => 'Lecturers', 'url' => 'lecturers.php', 'icon' => 'fas fa-chalkboard-Lecturer'],
            ['title' => 'Students', 'url' => 'students.php', 'icon' => 'fas fa-user-graduate']
        ]
    ],
    [
        'title' => 'Attendance',
        'icon' => 'fas fa-calendar-check',
        'roles' => ['super_admin', 'admin', 'Lecturer', 'student'],
        'submenu' => [
            ['title' => 'View Attendance', 'url' => 'attendance.php', 'icon' => 'fas fa-eye'],
            ['title' => 'Manual Entry', 'url' => 'attendance-manual.php', 'roles' => ['super_admin', 'admin', 'Lecturer'], 'icon' => 'fas fa-edit'],
            ['title' => 'Reports', 'url' => 'attendance-reports.php', 'icon' => 'fas fa-chart-line']
        ]
    ],
    [
        'title' => 'Timetable',
        'icon' => 'fas fa-calendar-alt',
        'url' => 'timetable.php',
        'roles' => ['super_admin', 'admin', 'Lecturer', 'student']
    ],
    [
        'title' => 'Assignments',
        'icon' => 'fas fa-tasks',
        'roles' => ['super_admin', 'admin'],
        'submenu' => [
            ['title' => 'Module Assignments', 'url' => 'assigned.php', 'icon' => 'fas fa-clipboard-list'],
            ['title' => 'Student Assignments', 'url' => 'assignments.php', 'icon' => 'fas fa-tasks']
        ]
    ],
    [
        'title' => 'Examinations',
        'icon' => 'fas fa-file-alt',
        'roles' => ['super_admin', 'admin', 'Lecturer'],
        'submenu' => [
            ['title' => 'Exams', 'url' => 'examination.php', 'icon' => 'fas fa-file-alt'],
            ['title' => 'Exam Requests', 'url' => 'exam-requests.php', 'icon' => 'fas fa-clipboard-list'],
            ['title' => 'Schedule', 'url' => 'exam-schedule.php', 'icon' => 'fas fa-calendar-alt'],
            ['title' => 'Reports', 'url' => 'exam-reports.php', 'icon' => 'fas fa-chart-bar']
        ]
    ],
    [
        'title' => 'Finance',
        'icon' => 'fas fa-money-bill-wave',
        'url' => 'finance.php',
        'roles' => ['super_admin', 'admin', 'bursar']
    ],
    [
        'title' => 'Reports & Analytics',
        'icon' => 'fas fa-chart-bar',
        'roles' => ['super_admin', 'admin'],
        'submenu' => [
            ['title' => 'General Reports', 'url' => 'reports.php', 'icon' => 'fas fa-file-alt'],
            ['title' => 'Financial Reports', 'url' => 'financial-reports.php', 'icon' => 'fas fa-dollar-sign'],
            ['title' => 'Academic Reports', 'url' => 'academic-reports.php', 'icon' => 'fas fa-graduation-cap'],
            ['title' => 'Enrollment Reports', 'url' => 'enrollment-reports.php', 'icon' => 'fas fa-user-plus']
        ]
    ],
    [
        'title' => 'Public Website',
        'icon' => 'fas fa-globe',
        'roles' => ['super_admin', 'admin'],
        'submenu' => [
            ['title' => 'News', 'url' => 'news.php', 'icon' => 'fas fa-newspaper'],
            ['title' => 'Events', 'url' => 'events.php', 'icon' => 'fas fa-calendar-day'],
            ['title' => 'Gallery', 'url' => 'gallery.php', 'icon' => 'fas fa-images']
        ]
    ],
    [
        'title' => 'Super Admin',
        'icon' => 'fas fa-crown',
        'roles' => ['super_admin'],
        'submenu' => [
            ['title' => 'Backups', 'url' => 'backups.php', 'icon' => 'fas fa-database'],
            ['title' => 'System Logs', 'url' => 'system_logs.php', 'icon' => 'fas fa-list-alt'],
            ['title' => 'Public Manager', 'url' => 'public_manager.php', 'icon' => 'fas fa-cog']
        ]
    ],
    [
        'title' => 'System',
        'icon' => 'fas fa-cogs',
        'roles' => ['super_admin', 'admin'],
        'submenu' => [
            ['title' => 'Users', 'url' => 'users.php', 'icon' => 'fas fa-users-cog'],
            ['title' => 'Devices', 'url' => 'devices.php', 'icon' => 'fas fa-tablet-alt'],
            ['title' => 'Settings', 'url' => 'settings.php', 'icon' => 'fas fa-cogs'],
            ['title' => 'Notifications', 'url' => 'notifications.php', 'icon' => 'fas fa-bell']
        ]
    ]
];

// Helper function to check if user has access to menu item
function hasMenuAccess($item, $userRole) {
    if (!isset($item['roles'])) return true;
    return in_array($userRole, $item['roles']);
}

// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="../uploads/ines.png" alt="INES AMS Logo" class="sidebar-logo-image">
            <span class="sidebar-title">INES AMS</span>
        </div>
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Sidebar Search -->
    <div class="sidebar-search">
        <div class="search-container">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Search menu..." id="sidebarSearch">
        </div>
    </div>

    <!-- Sidebar Menu -->
    <div class="sidebar-menu">
        <ul class="menu-list">
            <?php foreach ($menuItems as $item): ?>
                <?php if (hasMenuAccess($item, $userRole)): ?>
                    <li class="menu-item <?php echo isset($item['submenu']) ? 'has-submenu' : ''; ?>">
                        <?php if (isset($item['submenu'])): ?>
                            <!-- Menu with submenu -->
                            <a href="#" class="menu-link submenu-toggle">
                                <i class="<?php echo $item['icon']; ?>"></i>
                                <span class="menu-text"><?php echo $item['title']; ?></span>
                                <i class="fas fa-chevron-down submenu-arrow"></i>
                            </a>
                            <ul class="submenu">
                                <?php foreach ($item['submenu'] as $subitem): ?>
                                    <?php if (!isset($subitem['roles']) || hasMenuAccess($subitem, $userRole)): ?>
                                        <li class="submenu-item">
                                            <a href="<?php echo $subitem['url']; ?>" 
                                               class="submenu-link <?php echo $currentPage === $subitem['url'] ? 'active' : ''; ?>">
                                                <?php if (isset($subitem['icon'])): ?>
                                                    <i class="<?php echo $subitem['icon']; ?>"></i>
                                                <?php endif; ?>
                                                <span><?php echo $subitem['title']; ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <!-- Single menu item -->
                            <a href="<?php echo $item['url']; ?>" 
                               class="menu-link <?php echo $currentPage === $item['url'] ? 'active' : ''; ?>">
                                <i class="<?php echo $item['icon']; ?>"></i>
                                <span class="menu-text"><?php echo $item['title']; ?></span>
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <!-- My Profile - Always visible -->
            <li class="menu-item">
                <a href="profile.php" class="menu-link <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i>
                    <span class="menu-text">My Profile</span>
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
