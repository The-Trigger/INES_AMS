<?php
/**
 * Student Dashboard
 * Main dashboard page for student portal
 */

$pageTitle = 'Student Dashboard';
require_once 'includes/header.php';

// StudentSecurity already initialized in header
$db = $security->getDatabase();
$studentData = $security->getStudentData();
$studentId = $security->getStudentId();
$classId = $security->getClassId();
$departmentId = $security->getDepartmentId();
$facultyId = $security->getFacultyId();

// Get assigned modules
$assignedModules = $security->getAssignedModules(true);
$moduleCount = count($assignedModules);

// Get upcoming assignments
$upcomingAssignments = $security->getAssignments(null, 'active');
$upcomingAssignments = array_slice($upcomingAssignments, 0, 5); // Limit to 5

// Get recent attendance records
$recentAttendance = $security->getAttendanceRecords(null, date('Y-m-d', strtotime('-30 days')), date('Y-m-d'));

// Calculate attendance statistics
$totalAttendance = count($recentAttendance);
$presentCount = 0;
$lateCount = 0;
$absentCount = 0;

foreach ($recentAttendance as $record) {
    if ($record['status'] === 'present') $presentCount++;
    elseif ($record['status'] === 'late') $lateCount++;
    elseif ($record['status'] === 'absent') $absentCount++;
}

$attendancePercentage = $totalAttendance > 0 ? round((($presentCount + $lateCount) / $totalAttendance) * 100, 1) : 0;
$attendanceStatus = 'danger';
if ($attendancePercentage >= 90) $attendanceStatus = 'success';
elseif ($attendancePercentage >= 75) $attendanceStatus = 'info';
elseif ($attendancePercentage >= 60) $attendanceStatus = 'warning';

// Get recent announcements (from announcements table)
$recentAnnouncements = $db->fetchAll(
    "SELECT a.*, u.first_name, u.last_name
     FROM announcements a
     LEFT JOIN users u ON a.created_by = u.id
     WHERE a.status = 'published' AND a.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     ORDER BY a.created_at DESC
     LIMIT 3"
);

// Get payment status
$paymentStatus = $security->getPaymentStatus();
$feeBalance = $paymentStatus['balance'] ?? 0;
$feeStatus = $feeBalance > 0 ? 'warning' : 'success';

// Check exam eligibility
$isEligibleForExams = $security->isEligibleForExams();

// Get current semester and academic year
$currentSemester = $studentData['semester'] ?? 'Semester 1';
$currentAcademicYear = $studentData['academic_year'] ?? date('Y');

// Get pending submissions count
$pendingSubmissions = 0;
foreach ($upcomingAssignments as $assignment) {
    if ($assignment['submission_count'] == 0 && strtotime($assignment['due_date']) >= time()) {
        $pendingSubmissions++;
    }
}

// Get grades summary
$grades = $security->getGrades();
$averageGrade = 0;
if (!empty($grades)) {
    $totalMarks = 0;
    $gradeCount = 0;
    foreach ($grades as $grade) {
        if ($grade['marks_obtained'] !== null && $grade['total_marks'] > 0) {
            $totalMarks += ($grade['marks_obtained'] / $grade['total_marks']) * 100;
            $gradeCount++;
        }
    }
    $averageGrade = $gradeCount > 0 ? round($totalMarks / $gradeCount, 1) : 0;
}
?>

<div class="dashboard-container">
    <!-- Welcome Section -->
    <div class="welcome-section mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">Welcome back, <?php echo htmlspecialchars($studentData['first_name'] ?? 'Student'); ?>! 👋</h2>
                <p class="text-muted mb-0">
                    Here's what's happening with your studies today.
                    <br><strong><?php echo htmlspecialchars($studentData['class_name'] ?? 'No Class Assigned'); ?></strong> •
                    <?php echo htmlspecialchars($studentData['department_name'] ?? 'No Department'); ?> •
                    <?php echo htmlspecialchars($studentData['faculty_name'] ?? 'No Faculty'); ?>
                    <br>Registration: <strong><?php echo htmlspecialchars($studentData['registration_number'] ?? 'N/A'); ?></strong> •
                    Year <?php echo $studentData['year_of_study'] ?? '1'; ?>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <div class="current-time">
                    <div class="time"><?php echo date('H:i'); ?></div>
                    <div class="date"><?php echo date('l, F j, Y'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Stats Grid -->
    <div class="row mb-4">
        <!-- Attendance Card -->
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-<?php echo $attendanceStatus; ?>">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo number_format($attendancePercentage, 1); ?>%</h3>
                    <p class="stat-label">Attendance Rate</p>
                    <small class="text-muted"><?php echo $presentCount; ?> present, <?php echo $absentCount; ?> absent</small>
                </div>
            </div>
        </div>

        <!-- Modules Card -->
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $moduleCount; ?></h3>
                    <p class="stat-label">Enrolled Modules</p>
                    <small class="text-muted">This semester</small>
                </div>
            </div>
        </div>

        <!-- Assignments Card -->
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $pendingSubmissions; ?></h3>
                    <p class="stat-label">Pending Assignments</p>
                    <small class="text-muted"><?php echo count($upcomingAssignments); ?> total assignments</small>
                </div>
            </div>
        </div>

        <!-- Average Grade Card -->
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo number_format($averageGrade, 1); ?>%</h3>
                    <p class="stat-label">Average Grade</p>
                    <small class="text-muted"><?php echo count($grades); ?> graded items</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Exam Eligibility Alert -->
    <?php if (!$isEligibleForExams): ?>
    <div class="alert alert-warning mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Exam Eligibility Warning:</strong>
        <?php if ($attendancePercentage < DEFAULT_ATTENDANCE_THRESHOLD): ?>
            Your attendance rate (<?php echo $attendancePercentage; ?>%) is below the required threshold (<?php echo DEFAULT_ATTENDANCE_THRESHOLD; ?>%).
        <?php endif; ?>
        <?php if ($studentData['finance_verified'] == 0): ?>
            Your payment status needs verification. Please contact the finance office.
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="alert alert-success mb-4">
        <i class="fas fa-check-circle me-2"></i>
        <strong>Exam Eligible:</strong> You meet all requirements to sit for examinations.
    </div>
    <?php endif; ?>

        <!-- Average Grade Card -->
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo number_format($studentData['average_grade'] ?? 0, 1); ?>%</h3>
                    <p class="stat-label">Average Grade</p>
                </div>
            </div>
        </div>

        <!-- Fee Balance Card -->
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo formatCurrency($feeBalance); ?></h3>
                    <p class="stat-label">Fee Balance</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Upcoming Assignments -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-tasks text-primary me-2"></i>
                        Upcoming Assignments
                    </h5>
                    <a href="assignments.php" class="btn btn-outline-primary btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcomingAssignments)): ?>
                        <?php foreach ($upcomingAssignments as $assignment): ?>
                            <?php
                            $daysUntilDue = ceil((strtotime($assignment['due_date']) - time()) / (60 * 60 * 24));
                            $urgencyClass = $daysUntilDue <= 1 ? 'danger' : ($daysUntilDue <= 3 ? 'warning' : 'info');
                            ?>
                            <div class="assignment-item border-start border-<?php echo $urgencyClass; ?> border-3 ps-3 mb-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($assignment['title']); ?></h6>
                                        <p class="text-muted mb-1">
                                            <small>
                                                <i class="fas fa-book me-1"></i>
                                                <?php echo htmlspecialchars($assignment['module_name']); ?>
                                                (<?php echo htmlspecialchars($assignment['module_code']); ?>)
                                            </small>
                                        </p>
                                        <p class="text-muted mb-0">
                                            <small>
                                                <i class="fas fa-calendar me-1"></i>
                                                Due: <?php echo formatDate($assignment['due_date'], 'M j, Y g:i A'); ?>
                                            </small>
                                        </p>
                                    </div>
                                    <span class="badge bg-<?php echo $urgencyClass; ?>">
                                        <?php echo $daysUntilDue; ?> day<?php echo $daysUntilDue != 1 ? 's' : ''; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No upcoming assignments</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-bullhorn text-warning me-2"></i>
                        Announcements
                    </h5>
                    <a href="announcements.php" class="btn btn-outline-warning btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentAnnouncements)): ?>
                        <?php foreach ($recentAnnouncements as $announcement): ?>
                            <div class="announcement-item mb-3 pb-3 border-bottom">
                                <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                <?php if (!empty($announcement['content'])): ?>
                                    <p class="mb-2 small"><?php echo htmlspecialchars(substr($announcement['content'], 0, 100)) . (strlen($announcement['content']) > 100 ? '...' : ''); ?></p>
                                <?php endif; ?>
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php echo formatDate($announcement['created_at'], 'M j, Y'); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent announcements</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt text-info me-2"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="assignments.php" class="btn btn-outline-primary">
                            <i class="fas fa-tasks me-2"></i>Submit Assignment
                        </a>
                        <a href="attendance.php" class="btn btn-outline-info">
                            <i class="fas fa-calendar-check me-2"></i>View Attendance
                        </a>
                        <a href="payments.php" class="btn btn-outline-warning">
                            <i class="fas fa-credit-card me-2"></i>Pay Fees
                        </a>
                        <a href="messages.php" class="btn btn-outline-success">
                            <i class="fas fa-envelope me-2"></i>Send Message
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row mt-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie text-success me-2"></i>
                        Attendance Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="attendanceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-line text-primary me-2"></i>
                        Grade Progress
                    </h5>
                </div>
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="gradeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.welcome-section {
    background: linear-gradient(135deg, #cedd019e 0%, #04d92bd7 100%);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
}

.current-time {
    text-align: center;
}

.current-time .time {
    font-size: 2rem;
    font-weight: 700;
}

.current-time .date {
    font-size: 0.9rem;
    opacity: 0.9;
}

.assignment-item:last-child {
    border-bottom: none !important;
    margin-bottom: 0 !important;
}

.announcement-item:last-child {
    border-bottom: none !important;
    margin-bottom: 0 !important;
    padding-bottom: 0 !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>
