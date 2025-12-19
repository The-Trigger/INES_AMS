<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome to INES Attendance Management System';

require_once 'includes/header.php';

$db = new Database();

// Get dashboard statistics with error handling
$stats = [];
try {
    $stats = [
        'total_students' => $db->count('students', 'status = ?', ['active']) ?? 0,
        'total_lecturers' => $db->count('lecturers', 'status = ?', ['active']) ?? 0,
        'total_faculties' => $db->count('faculties', 'status = ?', ['active']) ?? 0,
        'total_departments' => $db->count('departments', 'status = ?', ['active']) ?? 0,
        'total_classes' => $db->count('classes', 'status = ?', ['active']) ?? 0,
        'total_modules' => $db->count('modules', 'status = ?', ['active']) ?? 0,
        'today_attendance' => $db->count('attendance_logs', 'DATE(check_in_time) = CURDATE()') ?? 0,
        'pending_payments' => $db->count('payments', 'status = ?', ['pending']) ?? 0,
        'online_devices' => $db->count('devices', 'status = ? AND last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)', ['online']) ?? 0,
        'total_devices' => $db->count('devices') ?? 0
    ];
} catch (Exception $e) {
    $stats = [
        'total_students' => 0, 'total_lecturers' => 0, 'total_faculties' => 0,
        'total_departments' => 0, 'total_classes' => 0, 'total_modules' => 0,
        'today_attendance' => 0, 'pending_payments' => 0, 'online_devices' => 0, 'total_devices' => 0
    ];
}

// Get attendance summary for today
$attendanceSummary = [];
try {
    $attendanceSummary = $db->fetchRow("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial
        FROM attendance_logs 
        WHERE DATE(check_in_time) = CURDATE()
    ") ?? ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'partial' => 0];
} catch (Exception $e) {
    $attendanceSummary = ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'partial' => 0];
}

// Get attendance trends for charts (last 7 days)
$attendanceTrends = [];
try {
    $attendanceTrends = $db->fetchAll("
        SELECT 
            DATE(check_in_time) as date,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
        FROM attendance_logs 
        WHERE check_in_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(check_in_time)
        ORDER BY date ASC
    ");
} catch (Exception $e) {
    $attendanceTrends = [];
}

// Get monthly attendance data
$monthlyAttendance = [];
try {
    $monthlyAttendance = $db->fetchAll("
        SELECT 
            MONTH(check_in_time) as month,
            YEAR(check_in_time) as year,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present
        FROM attendance_logs 
        WHERE check_in_time >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY YEAR(check_in_time), MONTH(check_in_time)
        ORDER BY year ASC, month ASC
    ");
} catch (Exception $e) {
    $monthlyAttendance = [];
}

// Get recent attendance logs
$recentAttendance = $db->fetchAll("
    SELECT al.*, u.first_name, u.last_name, u.role
    FROM attendance_logs al
    JOIN users u ON al.user_id = u.id
    ORDER BY al.check_in_time DESC
    LIMIT 10
");

// Get upcoming exams
$upcomingExams = $db->fetchAll("
    SELECT e.*, m.name as module_name, r.name as room_name
    FROM exams e
    JOIN modules m ON e.module_id = m.id
    JOIN rooms r ON e.room_id = r.id
    WHERE e.exam_date >= CURDATE() AND e.status = 'scheduled'
    ORDER BY e.exam_date ASC, e.start_time ASC
    LIMIT 5
");

// Get recent news
$recentNews = $db->fetchAll("
    SELECT n.*, u.first_name, u.last_name
    FROM news n
    JOIN users u ON n.author_id = u.id
    WHERE n.status = 'published'
    ORDER BY n.published_at DESC
    LIMIT 5
");
?>

<!-- Real-time Attendance Summary -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-gradient-primary text-white">
            <div class="card-header border-0">
                <h5 class="card-title mb-0 text-white">
                    <i class="fas fa-chart-line"></i>
                    Real-time Attendance Summary - <?php echo date('l, F j, Y'); ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-white"><?php echo number_format((int)($attendanceSummary['total'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Total Records</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-success"><?php echo number_format((int)($attendanceSummary['present'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Present</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-warning"><?php echo number_format((int)($attendanceSummary['late'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Late</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-info"><?php echo number_format((int)($attendanceSummary['partial'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Partial</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-danger"><?php echo number_format((int)($attendanceSummary['absent'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Absent</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-white">
                                <?php 
                                $total = (int)($attendanceSummary['total'] ?? 0);
                                $present = (int)($attendanceSummary['present'] ?? 0);
                                echo $total > 0 ? round(($present / $total) * 100, 1) : 0; 
                                ?>%
                            </div>
                            <div class="stat-label text-white-50">Attendance Rate</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stats-card-number" data-stat="total_students"><?php echo number_format((int)($stats['total_students'] ?? 0)); ?></div>
            <div class="stats-card-label">Total Students</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-chalkboard-Lecturer"></i>
            </div>
            <div class="stats-card-number" data-stat="total_lecturers"><?php echo number_format((int)($stats['total_lecturers'] ?? 0)); ?></div>
            <div class="stats-card-label">Lecturers/Staff</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-building"></i>
            </div>
            <div class="stats-card-number" data-stat="total_faculties"><?php echo number_format((int)($stats['total_faculties'] ?? 0)); ?></div>
            <div class="stats-card-label">Faculties</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-sitemap"></i>
            </div>
            <div class="stats-card-number" data-stat="total_departments"><?php echo number_format((int)($stats['total_departments'] ?? 0)); ?></div>
            <div class="stats-card-label">Departments</div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-users"></i>
            </div>
            <div class="stats-card-number" data-stat="total_classes"><?php echo number_format((int)($stats['total_classes'] ?? 0)); ?></div>
            <div class="stats-card-label">Classes</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-book"></i>
            </div>
            <div class="stats-card-number" data-stat="total_modules"><?php echo number_format((int)($stats['total_modules'] ?? 0)); ?></div>
            <div class="stats-card-label">Modules</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="stats-card-number" data-stat="today_attendance"><?php echo number_format((int)($stats['today_attendance'] ?? 0)); ?></div>
            <div class="stats-card-label">Today's Attendance</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stats-card-number" data-stat="pending_payments"><?php echo number_format((int)($stats['pending_payments'] ?? 0)); ?></div>
            <div class="stats-card-label">Pending Payments</div>
        </div>
    </div>
</div>

<!-- IoT & System Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-wifi"></i>
            </div>
            <div class="stats-card-number" data-stat="online_devices"><?php echo number_format((int)($stats['online_devices'] ?? 0)); ?></div>
            <div class="stats-card-label">Online Devices</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-microchip"></i>
            </div>
            <div class="stats-card-number" data-stat="total_devices"><?php echo number_format((int)($stats['total_devices'] ?? 0)); ?></div>
            <div class="stats-card-label">Total Devices</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-users-cog"></i>
            </div>
            <div class="stats-card-number" id="online-users">0</div>
            <div class="stats-card-label">Online Users</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-server"></i>
            </div>
            <div class="stats-card-number" id="system-status">
                <i class="fas fa-circle text-success"></i>
            </div>
            <div class="stats-card-label">System Status</div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mb-4">
    <!-- Daily Attendance Trends -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-line text-primary"></i>
                    Daily Attendance Trends (Last 7 Days)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="dailyAttendanceChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Attendance Methods Distribution -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-pie text-primary"></i>
                    Attendance Methods
                </h5>
            </div>
            <div class="card-body">
                <canvas id="attendanceMethodsChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <!-- Monthly Attendance Overview -->
    <div class="col-lg-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-bar text-primary"></i>
                    Monthly Attendance Overview (Last 12 Months)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="monthlyAttendanceChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Content -->
<div class="row">
    <!-- Recent Attendance -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clipboard-check text-primary"></i>
                    Recent Attendance
                </h5>
                <a href="attendance.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentAttendance)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-clipboard-check fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No attendance records found</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover attendance-logs">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentAttendance as $log): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($log['first_name'] . ' ' . $log['last_name']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $log['role'])); ?></span>
                                    </td>
                                    <td>
                                        <i class="fas fa-<?php echo $log['method'] === 'rfid' ? 'id-card' : ($log['method'] === 'fingerprint' ? 'fingerprint' : 'qrcode'); ?>"></i>
                                        <?php echo strtoupper($log['method']); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo getAttendanceStatusColor($log['status']); ?>">
                                            <?php echo ucfirst($log['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($log['check_in_time'], 'H:i'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt text-warning"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if (hasRole(['super_admin', 'admin'])): ?>
                    <a href="students.php?action=add" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i>
                        Add Student
                    </a>
                    <a href="timetable.php?action=add" class="btn btn-success">
                        <i class="fas fa-calendar-plus"></i>
                        Add Timetable
                    </a>
                    <a href="news.php?action=add" class="btn btn-info">
                        <i class="fas fa-newspaper"></i>
                        Post News
                    </a>
                    <a href="lecturers.php?action=add" class="btn btn-secondary">
                        <i class="fas fa-chalkboard-Lecturer"></i>
                        Add Lecturer/Staff
                    </a>
                    <a href="devices.php" class="btn btn-warning">
                        <i class="fas fa-microchip"></i>
                        IoT Devices
                    </a>
                    <?php endif; ?>
                    
                    <a href="attendance.php" class="btn btn-outline-primary">
                        <i class="fas fa-clipboard-check"></i>
                        Attendance
                    </a>
                    <a href="reports.php" class="btn btn-outline-success">
                        <i class="fas fa-chart-bar"></i>
                        Reports & Analytics
                    </a>
                    <a href="settings.php" class="btn btn-outline-secondary">
                        <i class="fas fa-cog"></i>
                        System Settings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Upcoming Exams -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-file-alt text-primary"></i>
                    Upcoming Exams
                </h5>
                <a href="exams.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingExams)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No upcoming exams scheduled</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingExams as $exam): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($exam['name']); ?></h6>
                                    <p class="mb-1 text-muted">
                                        <i class="fas fa-book"></i> <?php echo htmlspecialchars($exam['module_name']); ?>
                                    </p>
                                    <small class="text-muted">
                                        <i class="fas fa-door-open"></i> <?php echo htmlspecialchars($exam['room_name']); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <small class="text-primary">
                                        <?php echo formatDate($exam['exam_date'], 'M d'); ?>
                                    </small>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo formatDate($exam['start_time'], 'H:i'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent News -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-newspaper text-primary"></i>
                    Recent News
                </h5>
                <a href="news.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentNews)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No news articles found</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentNews as $news): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($news['title']); ?></h6>
                                    <p class="mb-1 text-muted">
                                        <?php echo htmlspecialchars(substr($news['excerpt'] ?? '', 0, 100)); ?>...
                                    </p>
                                    <small class="text-muted">
                                        By <?php echo htmlspecialchars($news['first_name'] . ' ' . $news['last_name']); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted">
                                        <?php echo timeAgo($news['published_at']); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    .row {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -15px;
    }
    
    .col-lg-3, .col-lg-4, .col-lg-6, .col-lg-8 {
        padding: 0 15px;
    }
    
    .col-lg-3 { flex: 0 0 25%; max-width: 25%; }
    .col-lg-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
    .col-lg-6 { flex: 0 0 50%; max-width: 50%; }
    .col-lg-8 { flex: 0 0 66.666667%; max-width: 66.666667%; }
    
    .col-md-6 { flex: 0 0 50%; max-width: 50%; }
    
    .list-group {
        display: flex;
        flex-direction: column;
        padding-left: 0;
        margin-bottom: 0;
    }
    
    .list-group-flush .list-group-item {
        border-right: 0;
        border-left: 0;
        border-radius: 0;
    }
    
    .list-group-item {
        position: relative;
        display: block;
        padding: 0.75rem 1.25rem;
        background-color: var(--white);
        border: 1px solid var(--border-color);
    }
    
    .d-grid {
        display: grid;
    }
    
    .gap-2 {
        gap: 0.5rem;
    }
    
    .text-end {
        text-align: right;
    }
    
    @media (max-width: 992px) {
        .col-lg-3, .col-lg-4, .col-lg-6, .col-lg-8 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
    
    @media (max-width: 768px) {
        .col-md-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
    
    /* Enhanced Dashboard Styles */
    .bg-gradient-primary {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
    }
    
    .attendance-stat {
        padding: 1rem 0;
    }
    
    .attendance-stat .stat-number {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .attendance-stat .stat-label {
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .text-white-50 {
        color: rgba(255, 255, 255, 0.5) !important;
    }
    
    .stats-card {
        position: relative;
        overflow: hidden;
        transition: var(--transition);
    }
    
    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }
    
    .stats-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        transform: translate(30px, -30px);
    }
    
    .card {
        border: none;
        box-shadow: var(--shadow);
        border-radius: var(--border-radius);
        transition: var(--transition);
    }
    
    .card:hover {
        box-shadow: var(--shadow-lg);
    }
    
    .card-header {
        background: var(--white);
        border-bottom: 1px solid var(--border-color);
        padding: 1.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    #online-users, #system-status {
        color: var(--primary-green);
    }
    
    .real-time-indicator {
        display: inline-block;
        width: 8px;
        height: 8px;
        background: #28a745;
        border-radius: 50%;
        animation: pulse 2s infinite;
        margin-right: 0.5rem;
    }
    
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
</style>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php
$inlineJS = "
// Dashboard data for charts
const attendanceTrends = " . json_encode($attendanceTrends) . ";
const monthlyAttendance = " . json_encode($monthlyAttendance) . ";
const attendanceSummary = " . json_encode($attendanceSummary) . ";

// Dashboard-specific JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeDashboardCharts();
    initializeRealTimeUpdates();
    
    // Auto-refresh dashboard stats every 5 minutes
    setInterval(function() {
        refreshDashboardStats();
        updateOnlineUsers();
    }, 300000);
    
    // Update online users every 30 seconds
    setInterval(updateOnlineUsers, 30000);
    
    console.log('Dashboard loaded successfully');
});

function initializeDashboardCharts() {
    // Daily Attendance Trends Chart
    const dailyCtx = document.getElementById('dailyAttendanceChart');
    if (dailyCtx) {
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: attendanceTrends.map(item => new Date(item.date).toLocaleDateString('en-US', {month: 'short', day: 'numeric'})),
                datasets: [{
                    label: 'Present',
                    data: attendanceTrends.map(item => item.present),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Late',
                    data: attendanceTrends.map(item => item.late),
                    borderColor: '#ffc107',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Absent',
                    data: attendanceTrends.map(item => item.absent),
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Attendance Methods Pie Chart
    const methodsCtx = document.getElementById('attendanceMethodsChart');
    if (methodsCtx) {
        new Chart(methodsCtx, {
            type: 'doughnut',
            data: {
                labels: ['RFID', 'Fingerprint', 'QR Code', 'Manual'],
                datasets: [{
                    data: [45, 30, 20, 5], // Sample data - replace with actual
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#6c757d'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    }

    // Monthly Attendance Bar Chart
    const monthlyCtx = document.getElementById('monthlyAttendanceChart');
    if (monthlyCtx) {
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyAttendance.map(item => monthNames[item.month - 1] + ' ' + item.year),
                datasets: [{
                    label: 'Total Attendance',
                    data: monthlyAttendance.map(item => item.total),
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: '#28a745',
                    borderWidth: 1
                }, {
                    label: 'Present',
                    data: monthlyAttendance.map(item => item.present),
                    backgroundColor: 'rgba(23, 162, 184, 0.8)',
                    borderColor: '#17a2b8',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
}

function initializeRealTimeUpdates() {
    // Add real-time indicators
    const attendanceTitle = document.querySelector('.card-title');
    if (attendanceTitle && attendanceTitle.textContent.includes('Real-time')) {
        const indicator = document.createElement('span');
        indicator.className = 'real-time-indicator';
        attendanceTitle.insertBefore(indicator, attendanceTitle.firstChild);
    }
}

function refreshDashboardStats() {
    // Fetch updated statistics
    fetch('api/dashboard-stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stat cards
                Object.keys(data.stats).forEach(key => {
                    const element = document.querySelector('[data-stat=\"' + key + '\"]');
                    if (element) {
                        animateNumber(element, data.stats[key]);
                    }
                });
                
                // Update attendance summary
                if (data.attendanceSummary) {
                    updateAttendanceSummary(data.attendanceSummary);
                }
            }
        })
        .catch(error => console.error('Error refreshing stats:', error));
}

function updateOnlineUsers() {
    fetch('api/online-users.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const onlineUsersElement = document.getElementById('online-users');
                if (onlineUsersElement) {
                    animateNumber(onlineUsersElement, data.count);
                }
            }
        })
        .catch(error => console.error('Error updating online users:', error));
}

function animateNumber(element, targetValue) {
    const currentValue = parseInt(element.textContent.replace(/,/g, '')) || 0;
    const increment = (targetValue - currentValue) / 20;
    let current = currentValue;
    
    const timer = setInterval(() => {
        current += increment;
        if ((increment > 0 && current >= targetValue) || (increment < 0 && current <= targetValue)) {
            current = targetValue;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, 50);
}

function updateAttendanceSummary(summary) {
    // Update attendance summary cards
    const summaryElements = {
        'total': document.querySelector('.attendance-stat .stat-number'),
        'present': document.querySelectorAll('.attendance-stat .stat-number')[1],
        'late': document.querySelectorAll('.attendance-stat .stat-number')[2],
        'partial': document.querySelectorAll('.attendance-stat .stat-number')[3],
        'absent': document.querySelectorAll('.attendance-stat .stat-number')[4]
    };
    
    Object.keys(summaryElements).forEach(key => {
        if (summaryElements[key] && summary[key] !== undefined) {
            animateNumber(summaryElements[key], summary[key]);
        }
    });
    
    // Update attendance rate
    const rateElement = document.querySelectorAll('.attendance-stat .stat-number')[5];
    if (rateElement && summary.total > 0) {
        const rate = Math.round((summary.present / summary.total) * 100 * 10) / 10;
        rateElement.textContent = rate + '%';
    }
}
";

require_once 'includes/footer.php';
?>
