<?php
// Get notification counts
try {
    $unreadMessages = $security->getDatabase()->fetchOne(
        "SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND read_at IS NULL",
        [$currentUser['id']]
    ) ?? 0;
    
    $unreadNotifications = $security->getDatabase()->fetchOne(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
        [$currentUser['id']]
    ) ?? 0;
    
    $pendingAssignments = $security->getDatabase()->fetchOne(
        "SELECT COUNT(*) FROM assignments a 
         JOIN class_modules cm ON a.module_id = cm.module_id 
         WHERE cm.class_id = ? AND a.due_date >= CURDATE() 
         AND a.id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id = ?)",
        [$studentData['class_id'] ?? 0, $currentUser['id']]
    ) ?? 0;
} catch (Exception $e) {
    $unreadMessages = 0;
    $unreadNotifications = 0;
    $pendingAssignments = 0;
}

// Define menu items for Student Panel with organized sections
$menuSections = [
    'main' => [
        'title' => 'Main',
        'items' => [
            [
                'title' => 'Dashboard',
                'icon' => 'fas fa-tachometer-alt',
                'url' => 'index.php'
            ],
            [
                'title' => 'My Profile',
                'icon' => 'fas fa-user',
                'url' => 'profile.php'
            ]
        ]
    ],
    'academic' => [
        'title' => 'Academic',
        'items' => [
            [
                'title' => 'My Modules',
                'icon' => 'fas fa-book',
                'url' => 'modules.php'
            ],
            [
                'title' => 'Timetable',
                'icon' => 'fas fa-calendar-alt',
                'url' => 'timetable.php'
            ],
            [
                'title' => 'Assignments',
                'icon' => 'fas fa-tasks',
                'url' => 'assignments.php',
                'badge' => $pendingAssignments > 0 ? $pendingAssignments : null,
                'badge_color' => 'warning'
            ],
            [
                'title' => 'Attendance',
                'icon' => 'fas fa-calendar-check',
                'url' => 'attendance.php'
            ],
            [
                'title' => 'Exams & Results',
                'icon' => 'fas fa-graduation-cap',
                'url' => 'exams.php'
            ]
        ]
    ],
    'communication' => [
        'title' => 'Communication',
        'items' => [
            [
                'title' => 'Messages',
                'icon' => 'fas fa-envelope',
                'url' => 'messages.php',
                'badge' => $unreadMessages > 0 ? $unreadMessages : null,
                'badge_color' => 'danger'
            ],
            [
                'title' => 'Announcements',
                'icon' => 'fas fa-bullhorn',
                'url' => 'announcements.php'
            ],
            [
                'title' => 'Notifications',
                'icon' => 'fas fa-bell',
                'url' => 'notifications.php',
                'badge' => $unreadNotifications > 0 ? $unreadNotifications : null,
                'badge_color' => 'info'
            ]
        ]
    ],
    'services' => [
        'title' => 'Services',
        'items' => [
            [
                'title' => 'Payments & Fees',
                'icon' => 'fas fa-credit-card',
                'url' => 'payments.php'
            ],
            [
                'title' => 'Library',
                'icon' => 'fas fa-book-open',
                'url' => 'library.php'
            ],
            [
                'title' => 'Support',
                'icon' => 'fas fa-life-ring',
                'url' => 'support.php'
            ]
        ]
    ]
];

// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="../uploads/ines.png" alt="INES AMS Logo" class="sidebar-logo-image">
            <span class="sidebar-title">Student Portal</span>
        </div>
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- User Profile Section -->
    <div class="sidebar-user">
        <div class="user-avatar">
            <?php if (!empty($currentUser['profile_picture'])): ?>
                <img src="../uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>" alt="Profile">
            <?php else: ?>
                <div class="avatar-placeholder">
                    <i class="fas fa-user"></i>
                </div>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <div class="user-name"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></div>
            <div class="user-role">Student ID: <?php echo htmlspecialchars($currentUser['student_id'] ?? $currentUser['id']); ?></div>
            <?php if (!empty($studentData['class_name'])): ?>
                <div class="user-department"><?php echo htmlspecialchars($studentData['class_name']); ?></div>
            <?php endif; ?>
        </div>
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
        <?php foreach ($menuSections as $sectionKey => $section): ?>
            <div class="menu-section">
                <div class="menu-section-title">
                    <?php echo $section['title']; ?>
                </div>
                <ul class="menu-list">
                    <?php foreach ($section['items'] as $item): ?>
                        <li class="menu-item">
                            <a href="<?php echo $item['url']; ?>" 
                               class="menu-link <?php echo $currentPage === $item['url'] ? 'active' : ''; ?>">
                                <i class="<?php echo $item['icon']; ?>"></i>
                                <span class="menu-text"><?php echo $item['title']; ?></span>
                                <?php if (isset($item['badge']) && $item['badge']): ?>
                                    <span class="badge bg-<?php echo $item['badge_color'] ?? 'primary'; ?>">
                                        <?php echo $item['badge']; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
        
        <!-- Quick Actions Section -->
        <div class="menu-section">
            <div class="menu-section-title">Quick Actions</div>
            <div class="quick-actions-grid">
                <a href="assignments.php" class="quick-action-btn" title="View Assignments">
                    <i class="fas fa-tasks"></i>
                    <span>Assignments</span>
                    <?php if ($pendingAssignments > 0): ?>
                        <span class="quick-badge"><?php echo $pendingAssignments; ?></span>
                    <?php endif; ?>
                </a>
                <a href="timetable.php" class="quick-action-btn" title="View Timetable">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Timetable</span>
                </a>
                <a href="attendance.php" class="quick-action-btn" title="View Attendance">
                    <i class="fas fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>
                <a href="exams.php" class="quick-action-btn" title="View Exams">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Exams</span>
                </a>
            </div>
        </div>
        
        <!-- Settings Section -->
        <div class="menu-section">
            <ul class="menu-list">
                <li class="menu-item">
                    <a href="settings.php" class="menu-link <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <span class="menu-text">Settings</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="quick-stats">
            <div class="stat-item">
                <i class="fas fa-percentage"></i>
                <span>Attendance: <strong><?php echo number_format($studentData['attendance']['attendance_percentage'] ?? 0, 1); ?>%</strong></span>
            </div>
            <div class="stat-item">
                <i class="fas fa-dollar-sign"></i>
                <span>Balance: <strong><?php echo formatCurrency($studentData['fees']['balance'] ?? 0); ?></strong></span>
            </div>
        </div>
        
        <a href="../logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
