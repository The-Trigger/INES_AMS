<?php
// Start session and include required files
session_start();
require_once '../../config/config.php';
require_once '../../classes/Database.php';
require_once '../../config/functions.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

// Get current user
$currentUser = [
    'id' => $_SESSION['user_id'],
    'role' => $_SESSION['user_role'] ?? 'staff',
    'name' => $_SESSION['user_name'] ?? 'User'
];

// Check access
require_once '../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($currentUser['role'], 'classes')) {
    $_SESSION['error'] = 'You do not have permission to access this page.';
    header('Location: dashboard.php');
    exit;
}

// Get class ID
$classId = (int)($_GET['id'] ?? 0);
if (!$classId) {
    $_SESSION['error'] = 'Class ID is required';
    header('Location: classes.php');
    exit;
}

// Initialize database
$db = new Database();

// Get class details
$class = $db->fetchRow("
    SELECT 
        c.*,
        d.name as department_name,
        f.name as faculty_name
    FROM classes c
    LEFT JOIN departments d ON c.department_id = d.id
    LEFT JOIN faculties f ON c.faculty_id = f.id
    WHERE c.id = ? AND c.status != 'deleted'
", [$classId]);

if (!$class) {
    $_SESSION['error'] = 'Class not found';
    header('Location: classes.php');
    exit;
}

// Get class statistics
$stats = [
    'total_students' => $db->fetchColumn("SELECT COUNT(*) FROM students WHERE class_id = ? AND status != 'deleted'", [$classId]),
    'male_students' => 0, // Gender column not available
    'female_students' => 0, // Gender column not available
    'assigned_students' => $db->fetchColumn("SELECT COUNT(*) FROM students WHERE class_id = ? AND status != 'deleted'", [$classId]),
    'total_modules' => $db->fetchColumn("SELECT COUNT(*) FROM module_assignments WHERE class_id = ? AND status = 'active'", [$classId]),
    'active_modules' => $db->fetchColumn("SELECT COUNT(*) FROM module_assignments WHERE class_id = ? AND status = 'active' AND academic_year = ? AND semester = ?", [$classId, $class['academic_year'] ?? '2024/2025', $class['semester'] ?? 1]),
    'total_lecturers' => $db->fetchColumn("SELECT COUNT(DISTINCT teacher_id) FROM module_assignments WHERE class_id = ? AND status = 'active'", [$classId])
];

// Get students in this class
$students = $db->fetchAll("
    SELECT 
        s.*,
        u.first_name,
        u.last_name,
        u.email,
        u.phone,
        u.status as user_status
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.status != 'deleted'
    ORDER BY u.first_name, u.last_name
", [$classId]);

// Get modules assigned to this class
$modules = $db->fetchAll("
    SELECT 
        ma.*,
        m.name as module_name,
        m.code as module_code,
        r.name as room_name
    FROM module_assignments ma
    LEFT JOIN modules m ON ma.module_id = m.id
    LEFT JOIN rooms r ON ma.room_id = r.id
    WHERE ma.class_id = ? AND ma.status = 'active'
    ORDER BY m.code
", [$classId]);

// Get timetable for this class
$timetable = $db->fetchAll("
    SELECT 
        t.*,
        m.name as module_name,
        m.code as module_code,
        r.name as room_name
    FROM timetables t
    LEFT JOIN modules m ON t.module_id = m.id
    LEFT JOIN rooms r ON t.room_id = r.id
    WHERE t.class_id = ?
    ORDER BY t.day_of_week, t.start_time
", [$classId]);

// Get attendance summary - table doesn't exist, set to empty array
$attendanceSummary = [];

// Page setup
$pageTitle = 'Class Details - ' . htmlspecialchars($class['name']);
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Classes', 'url' => 'classes.php'],
    ['title' => 'Class Details', 'url' => '#']
];

// Add CSS for responsive design
$inlineCSS = "
    .badge-active { background-color: #28a745; }
    .badge-inactive { background-color: #6c757d; }
    .badge-full { background-color: #dc3545; }
    .badge-available { background-color: #28a745; }
    .badge-warning { background-color: #ffc107; color: #000; }

    .stats-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .class-card {
        border-left: 4px solid #007bff;
        transition: all 0.3s ease;
    }

    .class-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .btn-view-details {
        background-color: #00BCD4;
        color: black !important;
        border-radius: 8px;
        padding: 5px 10px;
        border: none;
    }
    .btn-view-details:hover {
        background-color: #00acc1;
    }

    .action-pill-group {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background-color: #f2f3f5;
        padding: 0.25rem 0.55rem;
        border-radius: 12px;
    }
    .action-pill {
        width: 34px;
        height: 34px;
        border: none;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .action-pill i {
        pointer-events: none;
    }
    .action-pill-view {
        background-color: #11c5e8;
        color: #012132;
    }
    .action-pill-students {
        background-color: #28a745;
        color: #fff;
    }
    .action-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
    }

    .info-card {
        border-left: 4px solid #007bff;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .module-card {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        transition: all 0.3s ease;
    }

    .module-card:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .timetable-slot {
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 10px;
        margin-bottom: 10px;
        background: #f8f9fa;
    }

    .badge-assigned { background-color: #28a745; }
    .badge-not-assigned { background-color: #6c757d; }
    .badge-present { background-color: #28a745; }
    .badge-absent { background-color: #dc3545; }
    .badge-late { background-color: #ffc107; color: #000; }

    @media (max-width: 768px) {
        .table-responsive {
            font-size: 0.85rem;
        }

        .stats-card {
            margin-bottom: 15px;
        }
    }
";

// Include header
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <?php foreach ($breadcrumbs as $i => $crumb): ?>
                <li class="breadcrumb-item <?php echo $i === count($breadcrumbs) - 1 ? 'active' : ''; ?>">
                    <?php if ($i === count($breadcrumbs) - 1): ?>
                        <?php echo htmlspecialchars($crumb['title']); ?>
                    <?php else: ?>
                        <a href="<?php echo $crumb['url']; ?>"><?php echo htmlspecialchars($crumb['title']); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>

    <!-- Class Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-door-open"></i> <?php echo htmlspecialchars($class['name']); ?></h2>
                    <p class="text-muted mb-0">
                        Code: <?php echo htmlspecialchars($class['code']); ?> | 
                        Department: <?php echo htmlspecialchars($class['department_name'] ?? 'N/A'); ?> | 
                        Faculty: <?php echo htmlspecialchars($class['faculty_name'] ?? 'N/A'); ?>
                    </p>
                </div>
                <div>
                    <a href="classes.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Classes
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-sm-6 col-md-3 col-lg-3">
            <div class="stats-card h-100">
                <div class="card-body">
                    <div class="d-flex">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['total_students']; ?></h3>
                            <h6 class="mb-0">TOTAL STUDENTS</h6>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-6 col-md-3 col-lg-3">
            <div class="stats-card h-100">
                <div class="card-body">
                    <div class="d-flex">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['assigned_students']; ?></h3>
                            <h6 class="mb-0">ASSIGNED STUDENTS</h6>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-6 col-md-3 col-lg-3">
            <div class="stats-card h-100">
                <div class="card-body">
                    <div class="d-flex">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['total_modules']; ?></h3>
                            <h6 class="mb-0">TOTAL MODULES</h6>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-6 col-md-3 col-lg-3">
            <div class="stats-card h-100">
                <div class="card-body">
                    <div class="d-flex">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['active_modules']; ?></h3>
                            <h6 class="mb-0">ACTIVE MODULES</h6>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-play-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-6 col-md-3 col-lg-3">
            <div class="stats-card h-100">
                <div class="card-body">
                    <div class="d-flex">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['total_lecturers']; ?></h3>
                            <h6 class="mb-0">TOTAL LECTURERS</h6>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-6 col-md-3 col-lg-3">
            <div class="stats-card h-100">
                <div class="card-body">
                    <div class="d-flex">
                        <div>
                            <h3 class="mb-0"><?php echo $class['capacity'] ?? 0; ?></h3>
                            <h6 class="mb-0">CLASS CAPACITY</h6>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Class Information -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="info-card">
                <h5><i class="fas fa-info-circle"></i> Class Information</h5>
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Class Name:</strong></td>
                        <td><?php echo htmlspecialchars($class['name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Class Code:</strong></td>
                        <td><?php echo htmlspecialchars($class['code']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Department:</strong></td>
                        <td><?php echo htmlspecialchars($class['department_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Faculty:</strong></td>
                        <td><?php echo htmlspecialchars($class['faculty_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Capacity:</strong></td>
                        <td><?php echo $class['capacity'] ?? 0; ?> students</td>
                    </tr>
                    <tr>
                        <td><strong>Academic Year:</strong></td>
                        <td><?php echo htmlspecialchars($class['academic_year'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Semester:</strong></td>
                        <td>Semester <?php echo $class['semester'] ?? 1; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <?php if ($class['status'] === 'active'): ?>
                                <span class="badge badge-active">Active</span>
                            <?php else: ?>
                                <span class="badge badge-inactive">Inactive</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <div class="col-md-6">
            <div class="info-card">
                <h5><i class="fas fa-chart-pie"></i> Student Distribution</h5>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Total Students:</span>
                        <strong><?php echo $stats['total_students']; ?></strong>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-info" style="width: 100%"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Assigned Students:</span>
                        <strong><?php echo $stats['assigned_students']; ?> / <?php echo $stats['total_students']; ?></strong>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <?php 
                        $assignedPercentage = $stats['total_students'] > 0 ? ($stats['assigned_students'] / $stats['total_students']) * 100 : 0;
                        ?>
                        <div class="progress-bar bg-success" style="width: <?php echo $assignedPercentage; ?>%"></div>
                    </div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Class Occupancy:</span>
                        <strong><?php echo $stats['total_students']; ?> / <?php echo $class['capacity'] ?? 0; ?></strong>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <?php 
                        $capacity = $class['capacity'] ?? 0;
                        $occupancyPercentage = $capacity > 0 ? ($stats['total_students'] / $capacity) * 100 : 0;
                        $progressColor = $occupancyPercentage >= 90 ? 'danger' : ($occupancyPercentage >= 70 ? 'warning' : 'success');
                        ?>
                        <div class="progress-bar bg-<?php echo $progressColor; ?>" style="width: <?php echo $occupancyPercentage; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modules Assigned -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-book"></i> Modules Assigned (<?php echo count($modules); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (count($modules) > 0): ?>
                        <div class="row">
                            <?php foreach ($modules as $module): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="module-card">
                                        <h6><?php echo htmlspecialchars($module['module_code']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($module['module_name']); ?></p>
                                        <small class="text-muted">
                                            <?php if ($module['room_name']): ?>
                                                <i class="fas fa-door-closed"></i> <?php echo htmlspecialchars($module['room_name']); ?><br>
                                            <?php endif; ?>
                                            <i class="fas fa-clock"></i> <?php echo htmlspecialchars($module['start_time'] ?? ''); ?> - <?php echo htmlspecialchars($module['end_time'] ?? ''); ?><br>
                                            <i class="fas fa-calendar"></i> <?php echo htmlspecialchars(ucfirst($module['day_of_week'] ?? '')); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No modules assigned to this class yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Students List -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-users"></i> Students (<?php echo count($students); ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Registration Number</th>
                                    <th>Contact</th>
                                    <th>Assigned Status</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['registration_number'] ?? 'N/A'); ?></td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?><br>
                                                <?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if (($student['assigned_status'] ?? 'not_assigned') === 'assigned'): ?>
                                                <span class="badge badge-assigned">✓ Assigned</span>
                                            <?php else: ?>
                                                <span class="badge badge-not-assigned">✗ Not Assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($student['user_status'] === 'active'): ?>
                                                <span class="badge badge-active">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Timetable -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-calendar-alt"></i> Timetable</h5>
                </div>
                <div class="card-body">
                    <?php if (count($timetable) > 0): ?>
                        <div class="row">
                            <?php 
                            $daysOfWeek = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                            foreach ($daysOfWeek as $day): 
                                $daySchedule = array_filter($timetable, fn($t) => $t['day_of_week'] === $day);
                                if (count($daySchedule) > 0):
                            ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <h6 class="text-capitalize"><?php echo $day; ?></h6>
                                    <?php foreach ($daySchedule as $schedule): ?>
                                        <div class="timetable-slot">
                                            <strong><?php echo htmlspecialchars($schedule['module_code']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($schedule['module_name']); ?></small><br>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($schedule['start_time']); ?> - <?php echo htmlspecialchars($schedule['end_time']); ?><br>
                                                <?php echo htmlspecialchars($schedule['room_name'] ?? 'No Room'); ?>
                                            </small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No timetable entries found for this class.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Summary -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-bar"></i> Attendance Summary</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Attendance tracking feature is not available at the moment. The attendance module needs to be implemented to track student attendance for this class.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function editClass(classId) {
    window.location.href = `classes.php?edit=${classId}`;
}
</script>

<?php include '../includes/footer.php'; ?>
