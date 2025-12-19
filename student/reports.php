<?php
/**
 * Student Reports
 * Generate and export student performance reports
 */

$pageTitle = 'My Reports';
require_once 'includes/header.php';

// StudentSecurity already initialized in header
$db = $security->getDatabase();
$studentData = $security->getStudentData();
$studentId = $security->getStudentId();
$classId = $security->getClassId();
$currentUser = $security->getCurrentUser();

// Get attendance report
$attendanceRecords = $security->getAttendanceRecords();
$attendanceByModule = [];
$totalPresent = 0;
$totalLate = 0;
$totalAbsent = 0;

foreach ($attendanceRecords as $record) {
    $moduleId = $record['module_id'] ?? 0;
    if (!isset($attendanceByModule[$moduleId])) {
        $attendanceByModule[$moduleId] = [
            'module_name' => $record['module_name'] ?? 'Unknown',
            'module_code' => $record['module_code'] ?? 'N/A',
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'total' => 0
        ];
    }
    
    $attendanceByModule[$moduleId]['total']++;
    if ($record['status'] === 'present') {
        $attendanceByModule[$moduleId]['present']++;
        $totalPresent++;
    } elseif ($record['status'] === 'late') {
        $attendanceByModule[$moduleId]['late']++;
        $totalLate++;
    } elseif ($record['status'] === 'absent') {
        $attendanceByModule[$moduleId]['absent']++;
        $totalAbsent++;
    }
}

$totalAttendance = $totalPresent + $totalLate + $totalAbsent;
$overallAttendanceRate = $totalAttendance > 0 ? (($totalPresent + $totalLate) / $totalAttendance) * 100 : 0;

// Get grades report
$grades = $security->getGrades();
$gradesByModule = [];
$totalMarks = 0;
$gradeCount = 0;

foreach ($grades as $grade) {
    $moduleId = $grade['module_id'] ?? 0;
    if (!isset($gradesByModule[$moduleId])) {
        $gradesByModule[$moduleId] = [
            'module_name' => $grade['module_name'] ?? 'Unknown',
            'module_code' => $grade['module_code'] ?? 'N/A',
            'grades' => []
        ];
    }
    
    $gradesByModule[$moduleId]['grades'][] = $grade;
    
    if (isset($grade['marks_obtained']) && isset($grade['total_marks']) && $grade['total_marks'] > 0) {
        $percentage = ($grade['marks_obtained'] / $grade['total_marks']) * 100;
        $totalMarks += $percentage;
        $gradeCount++;
    }
}

$averageGrade = $gradeCount > 0 ? $totalMarks / $gradeCount : 0;

// Get assignments report
$assignments = $security->getAssignments();
$assignmentStats = [
    'total' => count($assignments),
    'submitted' => 0,
    'pending' => 0,
    'graded' => 0
];

foreach ($assignments as $assignment) {
    if ($assignment['submission_count'] > 0) {
        $assignmentStats['submitted']++;
    } else {
        $assignmentStats['pending']++;
    }
}

// Get exam eligibility
$examEligibility = $security->checkExamEligibility();
?>

<div class="reports-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">My Academic Reports</h2>
                <p class="text-muted mb-0">View and export your academic performance reports</p>
            </div>
            <div class="col-md-4 text-end">
                <button onclick="window.print()" class="btn btn-primary me-2">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                <button onclick="exportToCSV()" class="btn btn-success">
                    <i class="fas fa-file-excel me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <!-- Student Information Card -->
    <div class="card mb-4 no-print">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-user me-2"></i>Student Information</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <p class="text-muted mb-1">Name</p>
                    <h6><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h6>
                </div>
                <div class="col-md-3">
                    <p class="text-muted mb-1">Registration Number</p>
                    <h6><?php echo htmlspecialchars($studentData['registration_number'] ?? 'N/A'); ?></h6>
                </div>
                <div class="col-md-3">
                    <p class="text-muted mb-1">Class</p>
                    <h6><?php echo htmlspecialchars($studentData['class_name'] ?? 'N/A'); ?></h6>
                </div>
                <div class="col-md-3">
                    <p class="text-muted mb-1">Department</p>
                    <h6><?php echo htmlspecialchars($studentData['department_name'] ?? 'N/A'); ?></h6>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card bg-success text-white">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo number_format($overallAttendanceRate, 1); ?>%</h3>
                    <p class="stat-label">Attendance Rate</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card bg-primary text-white">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo number_format($averageGrade, 1); ?>%</h3>
                    <p class="stat-label">Average Grade</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card bg-warning text-white">
                <div class="stat-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $assignmentStats['submitted']; ?>/<?php echo $assignmentStats['total']; ?></h3>
                    <p class="stat-label">Assignments Submitted</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card <?php echo $examEligibility['eligible'] ? 'bg-success' : 'bg-danger'; ?> text-white">
                <div class="stat-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $examEligibility['eligible'] ? 'Yes' : 'No'; ?></h3>
                    <p class="stat-label">Exam Eligible</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Report -->
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Attendance Report by Module</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="attendanceTable">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Code</th>
                            <th>Present</th>
                            <th>Late</th>
                            <th>Absent</th>
                            <th>Total</th>
                            <th>Attendance Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($attendanceByModule)): ?>
                            <?php foreach ($attendanceByModule as $moduleData): ?>
                                <?php
                                $rate = $moduleData['total'] > 0 ? (($moduleData['present'] + $moduleData['late']) / $moduleData['total']) * 100 : 0;
                                $rateClass = $rate >= 75 ? 'success' : ($rate >= 60 ? 'warning' : 'danger');
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($moduleData['module_name']); ?></td>
                                    <td><?php echo htmlspecialchars($moduleData['module_code']); ?></td>
                                    <td><span class="badge bg-success"><?php echo $moduleData['present']; ?></span></td>
                                    <td><span class="badge bg-warning"><?php echo $moduleData['late']; ?></span></td>
                                    <td><span class="badge bg-danger"><?php echo $moduleData['absent']; ?></span></td>
                                    <td><strong><?php echo $moduleData['total']; ?></strong></td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-<?php echo $rateClass; ?>" role="progressbar"
                                                 style="width: <?php echo $rate; ?>%">
                                                <?php echo number_format($rate, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">No attendance records found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Grades Report -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Grades Report by Module</h5>
        </div>
        <div class="card-body">
            <?php if (!empty($gradesByModule)): ?>
                <?php foreach ($gradesByModule as $moduleData): ?>
                    <div class="module-grades mb-4">
                        <h6 class="border-bottom pb-2">
                            <?php echo htmlspecialchars($moduleData['module_name']); ?>
                            <span class="text-muted">(<?php echo htmlspecialchars($moduleData['module_code']); ?>)</span>
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Assignment</th>
                                        <th>Marks Obtained</th>
                                        <th>Total Marks</th>
                                        <th>Percentage</th>
                                        <th>Feedback</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($moduleData['grades'] as $grade): ?>
                                        <?php
                                        $percentage = isset($grade['marks_obtained']) && isset($grade['total_marks']) && $grade['total_marks'] > 0
                                            ? ($grade['marks_obtained'] / $grade['total_marks']) * 100
                                            : 0;
                                        $gradeClass = $percentage >= 70 ? 'success' : ($percentage >= 50 ? 'warning' : 'danger');
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($grade['assignment_title'] ?? 'N/A'); ?></td>
                                            <td><?php echo $grade['marks_obtained'] ?? 'N/A'; ?></td>
                                            <td><?php echo $grade['total_marks'] ?? 'N/A'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $gradeClass; ?>">
                                                    <?php echo number_format($percentage, 1); ?>%
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($grade['feedback'] ?? 'No feedback'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-chart-bar fa-4x text-muted mb-3"></i>
                    <p class="text-muted">No grades available yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print, .btn, .page-header button {
        display: none !important;
    }

    .card {
        break-inside: avoid;
        page-break-inside: avoid;
    }
}

.stat-card {
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}

.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    margin-bottom: 0;
}
</style>

<script>
function exportToCSV() {
    let csv = 'Student Academic Report\n\n';

    // Student Info
    csv += 'Name,<?php echo addslashes($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?>\n';
    csv += 'Registration Number,<?php echo addslashes($studentData['registration_number'] ?? 'N/A'); ?>\n';
    csv += 'Class,<?php echo addslashes($studentData['class_name'] ?? 'N/A'); ?>\n';
    csv += 'Department,<?php echo addslashes($studentData['department_name'] ?? 'N/A'); ?>\n\n';

    // Attendance Report
    csv += 'ATTENDANCE REPORT\n';
    csv += 'Module,Code,Present,Late,Absent,Total,Attendance Rate\n';
    <?php foreach ($attendanceByModule as $moduleData): ?>
        <?php $rate = $moduleData['total'] > 0 ? (($moduleData['present'] + $moduleData['late']) / $moduleData['total']) * 100 : 0; ?>
        csv += '<?php echo addslashes($moduleData['module_name']); ?>,<?php echo addslashes($moduleData['module_code']); ?>,<?php echo $moduleData['present']; ?>,<?php echo $moduleData['late']; ?>,<?php echo $moduleData['absent']; ?>,<?php echo $moduleData['total']; ?>,<?php echo number_format($rate, 1); ?>%\n';
    <?php endforeach; ?>

    csv += '\nGRADES REPORT\n';
    csv += 'Module,Assignment,Marks Obtained,Total Marks,Percentage,Feedback\n';
    <?php foreach ($gradesByModule as $moduleData): ?>
        <?php foreach ($moduleData['grades'] as $grade): ?>
            <?php
            $percentage = isset($grade['marks_obtained']) && isset($grade['total_marks']) && $grade['total_marks'] > 0
                ? ($grade['marks_obtained'] / $grade['total_marks']) * 100
                : 0;
            ?>
            csv += '<?php echo addslashes($moduleData['module_name']); ?>,<?php echo addslashes($grade['assignment_title'] ?? 'N/A'); ?>,<?php echo $grade['marks_obtained'] ?? 'N/A'; ?>,<?php echo $grade['total_marks'] ?? 'N/A'; ?>,<?php echo number_format($percentage, 1); ?>%,<?php echo addslashes($grade['feedback'] ?? 'No feedback'); ?>\n';
        <?php endforeach; ?>
    <?php endforeach; ?>

    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'student_report_<?php echo date('Y-m-d'); ?>.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
</script>

<?php require_once 'includes/footer.php'; ?>

