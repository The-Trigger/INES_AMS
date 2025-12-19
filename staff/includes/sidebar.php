<?php
require_once __DIR__ . '/../../classes/RoleAccess.php';

// Get current user role
$userRole = $currentUser['role'] ?? 'staff';

// Get features available for this role
$availableFeatures = RoleAccess::getFeatures($userRole);

// Get pending exam requests count
$pendingExamRequestsCount = 0;
if ($currentUser && RoleAccess::hasAccess($userRole, 'examinations')) {
    $db = new Database();
    try {
        $pendingExamRequestsCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM exam_requests WHERE status = 'pending'");
    } catch (Exception $e) {
        $pendingExamRequestsCount = 0;
    }
}

// Determine role directory for navigation
$roleDirectoryMap = [
    'department_head' => 'department',
    'department_secretary' => 'department',
    'ict_director' => 'ict',
    'examinator' => 'examination',
    'finance' => 'finance',
    'finance_secretary' => 'finance',
    'finance_assistant' => 'finance',
    'faculty_head' => 'faculty',
    'faculty_secretary' => 'faculty',
    'dean' => 'faculty',
    'director_laboratories' => 'laboratory',
    'lecturer' => 'lecturer',
    'senior_lecturer' => 'lecturer',
    'head_lecturer' => 'lecturer',
    'director_academics' => 'registration',
    'student_supporter' => 'student-support',
    'lecturer_supervisor' => 'supervisor',
    'blog_manager' => 'blog',
    'internal_security_officer' => 'security',
    'staff' => 'general',
];

$roleDirectory = $roleDirectoryMap[strtolower($userRole)] ?? 'general';

// Check if we're in a subdirectory
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$isSubdirectory = preg_match('#/staff/[^/]+/#', $requestUri);

// If we're already in a subdirectory, use relative paths; otherwise use role directory
$navPrefix = $isSubdirectory ? '' : $roleDirectory . '/';

// Define menu items for Staff Panel with feature mapping
$menuItems = [
    [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => $navPrefix . 'index.php',
        'feature' => 'dashboard'
    ],
    [
        'title' => 'Drafts',
        'icon' => 'fas fa-file-alt',
        'url' => $navPrefix . 'drafts.php',
        'feature' => 'drafts'
    ],
    [
        'title' => 'Submissions',
        'icon' => 'fas fa-paper-plane',
        'url' => $navPrefix . 'submissions.php',
        'feature' => 'submissions'
    ],
    [
        'title' => 'Classes',
        'icon' => 'fas fa-door-open',
        'url' => $navPrefix . 'classes.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Class Details',
        'icon' => 'fas fa-info-circle',
        'url' => $navPrefix . 'class-details.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Lecturers',
        'icon' => 'fas fa-chalkboard-Lecturer',
        'url' => $navPrefix . 'staffs.php',
        'feature' => 'lecturers'
    ],

    [
        'title' => 'Timetable',
        'icon' => 'fas fa-calendar-alt',
        'url' => $navPrefix . 'timetable.php',
        'feature' => 'timetable'
    ],
    [
        'title' => 'Attendance',
        'icon' => 'fas fa-calendar-check',
        'url' => $navPrefix . 'attendance.php',
        'feature' => 'attendance'
    ],
    [
        'title' => 'Classes',
        'icon' => 'fas fa-chalkboard',
        'url' => $navPrefix . 'classes.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Modules',
        'icon' => 'fas fa-book',
        'url' => $navPrefix . 'modules.php',
        'feature' => 'modules'
    ],
    [
        'title' => 'Assignments',
        'icon' => 'fas fa-tasks',
        'url' => $navPrefix . 'assignments.php',
        'feature' => 'assignments'
    ],
    [
        'title' => 'Grades',
        'icon' => 'fas fa-chart-line',
        'url' => $navPrefix . 'grades.php',
        'feature' => 'grades'
    ],
    [
        'title' => 'Examinations',
        'icon' => 'fas fa-clipboard-list',
        'url' => $navPrefix . 'examinations.php',
        'feature' => 'examinations'
    ],
    [
        'title' => 'Exam Requests',
        'icon' => 'fas fa-clipboard-check',
        'url' => $navPrefix . 'exam-requests.php',
        'feature' => 'examinations',
        'badge' => $pendingExamRequestsCount > 0 ? $pendingExamRequestsCount : null
    ],
    [
        'title' => 'Finance',
        'icon' => 'fas fa-money-bill-wave',
        'url' => $navPrefix . 'finance.php',
        'feature' => 'finance'
    ],
    [
        'title' => 'Fees',
        'icon' => 'fas fa-coins',
        'url' => $navPrefix . 'fees.php',
        'feature' => 'fees'
    ],
    [
        'title' => 'Payments',
        'icon' => 'fas fa-credit-card',
        'url' => $navPrefix . 'payments.php',
        'feature' => 'payments'
    ],
    [
        'title' => 'Transactions',
        'icon' => 'fas fa-exchange-alt',
        'url' => $navPrefix . 'transactions.php',
        'feature' => 'transactions'
    ],
    [
        'title' => 'Invoices',
        'icon' => 'fas fa-file-invoice',
        'url' => $navPrefix . 'invoices.php',
        'feature' => 'invoices'
    ],
    [
        'title' => 'Receipts',
        'icon' => 'fas fa-receipt',
        'url' => $navPrefix . 'receipts.php',
        'feature' => 'receipts'
    ],
    [
        'title' => 'Fee Structure',
        'icon' => 'fas fa-list-alt',
        'url' => $navPrefix . 'fee_structure.php',
        'feature' => 'fee_structure'
    ],
    [
        'title' => 'Rooms',
        'icon' => 'fas fa-building',
        'url' => $navPrefix . 'rooms.php',
        'feature' => 'department'
    ],
    [
        'title' => 'Departments',
        'icon' => 'fas fa-building',
        'url' => $navPrefix . 'departments.php',
        'feature' => 'departments'
    ],
    [
        'title' => 'Users',
        'icon' => 'fas fa-users',
        'url' => $navPrefix . 'users.php',
        'feature' => 'users'
    ],
    [
        'title' => 'Systems',
        'icon' => 'fas fa-server',
        'url' => $navPrefix . 'systems.php',
        'feature' => 'systems'
    ],
    [
        'title' => 'Blog/Content',
        'icon' => 'fas fa-blog',
        'url' => $navPrefix . 'blog.php',
        'feature' => 'blog'
    ],
    [
        'title' => 'News',
        'icon' => 'fas fa-newspaper',
        'url' => $navPrefix . 'news.php',
        'feature' => 'news'
    ],
    [
        'title' => 'Events',
        'icon' => 'fas fa-calendar-week',
        'url' => $navPrefix . 'events.php',
        'feature' => 'events'
    ],
    [
        'title' => 'Gallery',
        'icon' => 'fas fa-images',
        'url' => $navPrefix . 'gallery.php',
        'feature' => 'gallery'
    ],
    [
        'title' => 'Security',
        'icon' => 'fas fa-shield-alt',
        'url' => $navPrefix . 'security.php',
        'feature' => 'security'
    ],
    [
        'title' => 'System Logs',
        'icon' => 'fas fa-file-alt',
        'url' => $navPrefix . 'logs.php',
        'feature' => 'logs'
    ],
    [
        'title' => 'ICT Management',
        'icon' => 'fas fa-server',
        'url' => $navPrefix . 'ict.php',
        'feature' => 'ict'
    ],
    [
        'title' => 'Devices',
        'icon' => 'fas fa-microchip',
        'url' => $navPrefix . 'devices.php',
        'feature' => 'devices'
    ],
    [
        'title' => 'Academics',
        'icon' => 'fas fa-graduation-cap',
        'url' => $navPrefix . 'academics.php',
        'feature' => 'academics'
    ],
    [
        'title' => 'Registration',
        'icon' => 'fas fa-user-plus',
        'url' => $navPrefix . 'registration.php',
        'feature' => 'registration'
    ],
    [
        'title' => 'Laboratories',
        'icon' => 'fas fa-flask',
        'url' => $navPrefix . 'laboratories.php',
        'feature' => 'laboratories'
    ],
    [
        'title' => 'Equipment',
        'icon' => 'fas fa-tools',
        'url' => $navPrefix . 'equipment.php',
        'feature' => 'equipment'
    ],
    [
        'title' => 'Notices',
        'icon' => 'fas fa-bullhorn',
        'url' => $navPrefix . 'notices.php',
        'feature' => 'notices'
    ],
    [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-bar',
        'url' => $navPrefix . 'reports.php',
        'feature' => 'reports'
    ],
    [
        'title' => 'Profile',
        'icon' => 'fas fa-user',
        'url' => $navPrefix . 'profile.php',
        'feature' => 'profile'
    ]
];

// Define department-specific menu items
$departmentMenuItems = [
    [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => $navPrefix . 'index.php',
        'feature' => 'dashboard'
    ],
    [
        'title' => 'Students',
        'icon' => 'fas fa-user-graduate',
        'url' => $navPrefix . 'students.php',
        'feature' => 'students'
    ],
    [
        'title' => 'Staffs',
        'icon' => 'fas fa-chalkboard-teacher',
        'url' => $navPrefix . 'staffs.php',
        'feature' => 'lecturers'
    ],
    [
        'title' => 'Modules',
        'icon' => 'fas fa-book',
        'url' => $navPrefix . 'modules.php',
        'feature' => 'modules'
    ],
    [
        'title' => 'Classes',
        'icon' => 'fas fa-chalkboard',
        'url' => $navPrefix . 'classes.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Timetable',
        'icon' => 'fas fa-calendar-alt',
        'url' => $navPrefix . 'timetable.php',
        'feature' => 'timetable'
    ],
    [
        'title' => 'Attendance',
        'icon' => 'fas fa-calendar-check',
        'url' => $navPrefix . 'attendance.php',
        'feature' => 'attendance'
    ],
    [
        'title' => 'Examinations',
        'icon' => 'fas fa-clipboard-list',
        'url' => $navPrefix . 'examinations.php',
        'feature' => 'examinations'
    ],
    [
        'title' => 'Rooms',
        'icon' => 'fas fa-building',
        'url' => $navPrefix . 'rooms.php',
        'feature' => 'department'
    ],
    [
        'title' => 'Notices',
        'icon' => 'fas fa-bullhorn',
        'url' => $navPrefix . 'notices.php',
        'feature' => 'notices'
    ],
    [
        'title' => 'Messages',
        'icon' => 'fas fa-comments',
        'url' => $navPrefix . 'messages.php',
        'feature' => 'messages'
    ],
    [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-bar',
        'url' => $navPrefix . 'reports.php',
        'feature' => 'reports'
    ]
];

// Define examination-specific menu items for examination staff
$examinationMenuItems = [
    [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => $navPrefix . 'index.php',
        'feature' => 'dashboard'
    ],
    [
        'title' => 'Students',
        'icon' => 'fas fa-user-graduate',
        'url' => $navPrefix . 'students.php',
        'feature' => 'students'
    ],
    [
        'title' => 'Classes',
        'icon' => 'fas fa-chalkboard',
        'url' => $navPrefix . 'classes.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Examinations',
        'icon' => 'fas fa-clipboard-list',
        'url' => $navPrefix . 'examinations.php',
        'feature' => 'examinations'
    ],
    [
        'title' => 'Exam Requests',
        'icon' => 'fas fa-clipboard-check',
        'url' => $navPrefix . 'exam-requests.php',
        'feature' => 'examinations',
        'badge' => $pendingExamRequestsCount > 0 ? $pendingExamRequestsCount : null
    ],
    [
        'title' => 'Grades',
        'icon' => 'fas fa-chart-line',
        'url' => $navPrefix . 'grades.php',
        'feature' => 'grades'
    ],
    [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-bar',
        'url' => $navPrefix . 'reports.php',
        'feature' => 'reports'
    ],
   
];

// Define registration-specific menu items for director_academics
$registrationMenuItems = [
    [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => $navPrefix . 'index.php',
        'feature' => 'dashboard'
    ],
    [
        'title' => 'Students',
        'icon' => 'fas fa-user-graduate',
        'url' => $navPrefix . 'students.php',
        'feature' => 'students'
    ],
    [
        'title' => 'Staff',
        'icon' => 'fas fa-chalkboard-teacher',
        'url' => $navPrefix . 'staffs.php',
        'feature' => 'lecturers'
    ],
    [
        'title' => 'Class',
        'icon' => 'fas fa-chalkboard',
        'url' => $navPrefix . 'classes.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Registration',
        'icon' => 'fas fa-user-plus',
        'url' => $navPrefix . 'registrations.php',
        'feature' => 'registration'
    ],
    [
        'title' => 'Academics',
        'icon' => 'fas fa-graduation-cap',
        'url' => $navPrefix . 'academics.php',
        'feature' => 'academics'
    ],
    [
        'title' => 'Message',
        'icon' => 'fas fa-comments',
        'url' => $navPrefix . 'messages.php',
        'feature' => 'messages'
    ],
    [
        'title' => 'Notices',
        'icon' => 'fas fa-bullhorn',
        'url' => $navPrefix . 'notices.php',
        'feature' => 'notices'
    ],
    [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-bar',
        'url' => $navPrefix . 'reports.php',
        'feature' => 'reports'
    ]
];

// Get published exams count for finance users (only those without fees set)
$publishedExamsCount = 0;
try {
    $db = new Database();
    $publishedExamsCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM exam_requests er LEFT JOIN exam_fees ef ON er.id = ef.exam_request_id WHERE er.status = 'published' AND ef.exam_request_id IS NULL");
} catch (Exception $e) {
    $publishedExamsCount = 0;
}

// Define finance-specific menu items
$financeMenuItems = [
    [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => $navPrefix . 'index.php',
        'feature' => 'dashboard'
    ],
    [
        'title' => 'Students',
        'icon' => 'fas fa-user-graduate',
        'url' => $navPrefix . 'students.php',
        'feature' => 'students'
    ],
    [
        'title' => 'Class',
        'icon' => 'fas fa-chalkboard',
        'url' => $navPrefix . 'classes.php',
        'feature' => 'classes'
    ],
    [
        'title' => 'Payments',
        'icon' => 'fas fa-credit-card',
        'url' => $navPrefix . 'payments.php',
        'feature' => 'payments'
    ],
    [
        'title' => 'Examinations',
        'icon' => 'fas fa-clipboard-list',
        'url' => $navPrefix . 'examinations.php',
        'feature' => 'examinations',
        'badge' => $publishedExamsCount ?? 0
    ],
    [
        'title' => 'Fee Structures',
        'icon' => 'fas fa-list-alt',
        'url' => $navPrefix . 'fee_structure.php',
        'feature' => 'fee_structure'
    ],
    [
        'title' => 'Message',
        'icon' => 'fas fa-comments',
        'url' => $navPrefix . 'messages.php',
        'feature' => 'messages'
    ],
    [
        'title' => 'Notices',
        'icon' => 'fas fa-bullhorn',
        'url' => $navPrefix . 'notices.php',
        'feature' => 'notices'
    ],
    [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-bar',
        'url' => $navPrefix . 'reports.php',
        'feature' => 'reports'
    ]
];

// Helper function to check if user has access to menu item
if (!function_exists('hasMenuAccess')) {
    function hasMenuAccess($item, $userRole) {
        if (!$userRole) {
            return false;
        }
        
        if (!isset($item['feature'])) {
            return true;
        }

        return RoleAccess::hasAccess($userRole, $item['feature']);
    }
}

// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF']);

// Determine panel name based on role and directory
$panelName = 'Staff Panel';
if (strtolower($userRole) === 'lecturer') {
    $panelName = 'Lecturer Panel';
} elseif (in_array(strtolower($userRole), ['department_head', 'faculty_head'])) {
    $panelName = 'Academic Panel';
} elseif (strpos($_SERVER['REQUEST_URI'], '/staff/examination/') !== false || strtolower($userRole) === 'examinator') {
    $panelName = 'Examination Panel';
} elseif (strpos($_SERVER['REQUEST_URI'], '/staff/registration/') !== false || strtolower($userRole) === 'director_academics') {
    $panelName = 'Registration Panel';
} elseif (strpos($_SERVER['REQUEST_URI'], '/staff/finance/') !== false || in_array(strtolower($userRole), ['finance', 'finance_secretary', 'finance_assistant'])) {
    $panelName = 'Finance Panel';
}
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="/INES/uploads/ines.png" alt="INES AMS Logo" class="sidebar-logo-image">
            <span class="sidebar-title"><?php echo $panelName; ?></span>
        </div>
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- User Profile Section -->
    <div class="sidebar-user" style="display: none;">
        <div class="user-avatar">
            <?php if ($currentUser && !empty($currentUser['profile_picture'])): ?>
                <img src="/INES/uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>" alt="Profile">
            <?php else: ?>
                <div class="avatar-placeholder">
                    <i class="fas fa-user"></i>
                </div>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <div class="user-name"><?php echo htmlspecialchars(($currentUser['first_name'] ?? 'Unknown') . ' ' . ($currentUser['last_name'] ?? 'User')); ?></div>
            <div class="user-role"><?php echo htmlspecialchars($currentUser ? RoleAccess::getRoleDisplayName($currentUser['role']) : 'User'); ?></div>
            <?php if ($scope && isset($scope['type']) && isset($scope['data']) && $scope['data'] && $scope['type'] === 'department'): ?>
                <div class="user-department"><?php echo htmlspecialchars($scope['data']['name']); ?></div>
            <?php elseif ($scope && isset($scope['type']) && isset($scope['data']) && $scope['data'] && $scope['type'] === 'faculty'): ?>
                <div class="user-department"><?php echo htmlspecialchars($scope['data']['name']); ?></div>
            <?php endif; ?>
        </div>
    </div>


    <!-- Sidebar Menu -->
    <div class="sidebar-menu">
        <ul class="menu-list">
            <?php 
            // Use appropriate menu based on user role and directory
            if (strpos($_SERVER['REQUEST_URI'], '/staff/finance/') !== false || in_array(strtolower($userRole), ['finance', 'finance_secretary', 'finance_assistant'])) {
                // Use finance-specific menu for finance directory or finance roles
                $currentMenuItems = $financeMenuItems;
            } elseif (strpos($_SERVER['REQUEST_URI'], '/staff/department/') !== false) {
                // Use department-specific menu for department directory
                $currentMenuItems = $departmentMenuItems;
            } elseif (strpos($_SERVER['REQUEST_URI'], '/staff/examination/') !== false || strtolower($userRole) === 'examinator') {
                // Use examination menu for examination directory or examinator role
                $currentMenuItems = $examinationMenuItems;
            } elseif (strpos($_SERVER['REQUEST_URI'], '/staff/registration/') !== false || strtolower($userRole) === 'director_academics') {
                // Use registration menu for registration directory or director_academics role
                $currentMenuItems = $registrationMenuItems;
            } else {
                // Use default menu for all other cases
                $currentMenuItems = $menuItems;
            }
            
            foreach ($currentMenuItems as $item): 
            ?>
                <?php if ($currentUser && hasMenuAccess($item, $currentUser['role'])): ?>
                    <li class="menu-item">
                        <a href="<?php echo $item['url']; ?>" 
                           class="menu-link <?php echo $currentPage === basename($item['url']) ? 'active' : ''; ?>">
                            <i class="<?php echo $item['icon']; ?>"></i>
                            <span class="menu-text"><?php echo $item['title']; ?></span>
                            <?php if (isset($item['badge']) && $item['badge'] > 0): ?>
                                <span class="menu-badge"><?php echo (int)$item['badge']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="quick-stats">
            <div class="stat-item">
                <i class="fas fa-file-alt"></i>
                <span>Drafts: <strong id="draftCount">0</strong></span>
            </div>
            <div class="stat-item">
                <i class="fas fa-paper-plane"></i>
                <span>Pending: <strong id="pendingCount">0</strong></span>
            </div>
        </div>
    </div>
</div>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
