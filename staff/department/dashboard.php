<?php
$pageTitle = 'Dashboard';
$pageSubtitle = 'Department Overview and Statistics';

require_once '../includes/header.php';

$departmentId = $hodSecurity->getDepartmentId();

// Get dashboard statistics (department-scoped)
$stats = [];
try {
    $stats = [
        'total_students' => $db->count(
            'students', 
            'status = ? AND class_id IN (SELECT id FROM classes WHERE department_id = ?)', 
            ['active', $departmentId]
        ) ?? 0,
        'total_lecturers' => $db->count(
            'lecturers', 
            'status = ? AND department_id = ?', 
            ['active', $departmentId]
        ) ?? 0,
        'total_classes' => $db->count(
            'classes', 
            'status = ? AND department_id = ?', 
            ['active', $departmentId]
        ) ?? 0,
        'total_modules' => $db->count(
            'modules', 
            'status = ? AND department_id = ?', 
            ['active', $departmentId]
        ) ?? 0,
        'today_attendance' => $db->count(
            'attendance_logs', 
            'DATE(check_in_time) = CURDATE() AND class_id IN (SELECT id FROM classes WHERE department_id = ?)',
            [$departmentId]
        ) ?? 0,
        'pending_exams' => $db->count(
            'exams', 
            'status = ? AND module_id IN (SELECT id FROM modules WHERE department_id = ?)', 
            ['scheduled', $departmentId]
        ) ?? 0
    ];
} catch (Exception $e) {
    $stats = [
        'total_students' => 0, 'total_lecturers' => 0, 'total_classes' => 0,
        'total_modules' => 0, 'today_attendance' => 0, 'pending_exams' => 0
    ];
}

// Get attendance summary for today (department-scoped)
$attendanceSummary = [];
try {
    $attendanceSummary = $db->fetchRow("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
        FROM attendance_logs 
        WHERE DATE(check_in_time) = CURDATE()
        AND class_id IN (SELECT id FROM classes WHERE department_id = ?)
    ", [$departmentId]) ?? ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0];
} catch (Exception $e) {
    $attendanceSummary = ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0];
}

// Get attendance trends for charts (last 7 days, department-scoped)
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
        AND class_id IN (SELECT id FROM classes WHERE department_id = ?)
        GROUP BY DATE(check_in_time)
        ORDER BY date ASC
    ", [$departmentId]);
} catch (Exception $e) {
    $attendanceTrends = [];
}

// Get recent attendance logs (department-scoped)
$recentAttendance = [];
try {
    $recentAttendance = $db->fetchAll("
        SELECT al.*, u.first_name, u.last_name, u.role, c.name as class_name
        FROM attendance_logs al
        JOIN users u ON al.user_id = u.id
        LEFT JOIN classes c ON al.class_id = c.id
        WHERE al.class_id IN (SELECT id FROM classes WHERE department_id = ?)
        ORDER BY al.check_in_time DESC
        LIMIT 10
    ", [$departmentId]);
} catch (Exception $e) {
    $recentAttendance = [];
}

// Get upcoming exams (department-scoped)
$upcomingExams = [];
try {
    $upcomingExams = $db->fetchAll("
        SELECT e.*, m.name as module_name, m.code as module_code, r.name as room_name
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        LEFT JOIN rooms r ON e.room_id = r.id
        WHERE e.exam_date >= CURDATE() 
        AND e.status = 'scheduled'
        AND m.department_id = ?
        ORDER BY e.exam_date ASC, e.start_time ASC
        LIMIT 5
    ", [$departmentId]);
} catch (Exception $e) {
    $upcomingExams = [];
}

// Get class performance summary
$classPerformance = [];
try {
    $classPerformance = $db->fetchAll("
        SELECT 
            c.id, c.name, c.code,
            COUNT(DISTINCT s.id) as student_count,
            COUNT(DISTINCT al.id) as attendance_count,
            ROUND(AVG(CASE WHEN al.status = 'present' THEN 100 ELSE 0 END), 2) as attendance_rate
        FROM classes c
        LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
        LEFT JOIN attendance_logs al ON c.id = al.class_id AND DATE(al.check_in_time) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE c.department_id = ? AND c.status = 'active'
        GROUP BY c.id
        ORDER BY c.name
    ", [$departmentId]);
} catch (Exception $e) {
    $classPerformance = [];
}
?>

<?php
$metricCards = [
    ['label' => 'Total Students', 'value' => $stats['total_students'], 'icon' => 'fas fa-user-graduate'],
    ['label' => 'Total Lecturers', 'value' => $stats['total_lecturers'], 'icon' => 'fas fa-chalkboard-teacher'],
    ['label' => 'Total Classes', 'value' => $stats['total_classes'], 'icon' => 'fas fa-users'],
    ['label' => 'Total Modules', 'value' => $stats['total_modules'], 'icon' => 'fas fa-book'],
    ['label' => "Today's Attendance", 'value' => $stats['today_attendance'], 'icon' => 'fas fa-clipboard-check'],
    ['label' => 'Upcoming Exams', 'value' => $stats['pending_exams'], 'icon' => 'fas fa-file-alt']
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($metricCards as $metric): ?>
    <div class="col-6 col-sm-6 col-md-4 col-lg-3 col-xl-2">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo number_format($metric['value']); ?></h3>
                        <h6 class="mb-0"><?php echo strtoupper($metric['label']); ?></h6>
                    </div>
                    <div class="stats-icon">
                        <i class="<?php echo $metric['icon']; ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Attendance Summary -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-gradient-primary text-white">
            <div class="card-header border-0">
                <h5 class="card-title mb-0 text-white">
                    <i class="fas fa-chart-line"></i>
                    Today's Attendance Summary - <?php echo date('l, F j, Y'); ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-lg-3 col-md-6 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-white"><?php echo number_format((int)($attendanceSummary['total'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Total Records</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-success"><?php echo number_format((int)($attendanceSummary['present'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Present</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-warning"><?php echo number_format((int)($attendanceSummary['late'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Late</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6 mb-3">
                        <div class="attendance-stat">
                            <div class="stat-number text-danger"><?php echo number_format((int)($attendanceSummary['absent'] ?? 0)); ?></div>
                            <div class="stat-label text-white-50">Absent</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Tables Row -->
<div class="row mb-4">
    <!-- Attendance Trends Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-area"></i>
                    Attendance Trends (Last 7 Days)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="attendanceTrendsChart" height="80"></canvas>
            </div>
        </div>
    </div>

    <!-- Class Performance -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-trophy"></i>
                    Class Performance
                </h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (!empty($classPerformance)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($classPerformance as $class): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($class['name']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($class['code']); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-primary"><?php echo $class['student_count']; ?> students</span>
                                        <br>
                                        <small class="text-success"><?php echo number_format($class['attendance_rate'], 1); ?>% attendance</small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No class data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity and Upcoming Exams -->
<div class="row mb-4">
    <!-- Recent Attendance -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history"></i>
                    Recent Attendance
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentAttendance)): ?>
                                <?php foreach ($recentAttendance as $attendance): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($attendance['first_name'] . ' ' . $attendance['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($attendance['class_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = [
                                                'present' => 'success',
                                                'late' => 'warning',
                                                'absent' => 'danger',
                                                'partial' => 'info'
                                            ];
                                            $status = $attendance['status'] ?? 'unknown';
                                            $badgeClass = $statusClass[$status] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $badgeClass; ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('H:i', strtotime($attendance['check_in_time'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No recent attendance records</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Exams -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-calendar-check"></i>
                    Upcoming Examinations
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($upcomingExams)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingExams as $exam): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($exam['module_name']); ?></h6>
                                        <p class="mb-1 text-muted small">
                                            <i class="fas fa-code"></i> <?php echo htmlspecialchars($exam['module_code']); ?>
                                        </p>
                                        <p class="mb-0 text-muted small">
                                            <i class="fas fa-door-open"></i> <?php echo htmlspecialchars($exam['room_name'] ?? 'TBA'); ?>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-info"><?php echo date('M d, Y', strtotime($exam['exam_date'])); ?></span>
                                        <br>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($exam['start_time'])); ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No upcoming examinations</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <a href="students.php?action=add" class="btn btn-outline-primary w-100">
                            <i class="fas fa-user-plus"></i> Add Student
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="staffs.php?action=add" class="btn btn-outline-success w-100">
                            <i class="fas fa-user-tie"></i> Add Staff
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="classes.php?action=add" class="btn btn-outline-info w-100">
                            <i class="fas fa-users"></i> Add Class
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="modules.php?action=add" class="btn btn-outline-warning w-100">
                            <i class="fas fa-book"></i> Add Module
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="attendance.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-clipboard-check"></i> View Attendance
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="timetable.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-calendar-alt"></i> View Timetable
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="notices.php?action=add" class="btn btn-outline-success w-100">
                            <i class="fas fa-bullhorn"></i> Create Notice
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="reports.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-chart-bar"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Attendance Trends Chart
const attendanceTrendsData = <?php echo json_encode($attendanceTrends); ?>;
const ctx = document.getElementById('attendanceTrendsChart');

if (ctx && attendanceTrendsData.length > 0) {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: attendanceTrendsData.map(d => new Date(d.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
            datasets: [
                {
                    label: 'Present',
                    data: attendanceTrendsData.map(d => d.present),
                    borderColor: 'rgb(40, 167, 69)',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'Late',
                    data: attendanceTrendsData.map(d => d.late),
                    borderColor: 'rgb(255, 193, 7)',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'Absent',
                    data: attendanceTrendsData.map(d => d.absent),
                    borderColor: 'rgb(220, 53, 69)',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>

