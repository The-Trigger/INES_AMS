<?php
$pageTitle = 'Reports';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Reports', 'url' => 'reports.php']
];
require_once '../includes/header.php';

function resolveColumnName(Database $db, string $table, array $candidates): ?string {
    foreach ($candidates as $column) {
        try {
            if (!empty($db->fetchAll("SHOW COLUMNS FROM {$table} LIKE ?", [$column]))) {
                return $column;
            }
        } catch (Exception $e) {
            // ignore and continue
        }
    }
    return null;
}

$roleKey = strtolower($currentUser['role'] ?? '');
$isLecturer = in_array($roleKey, ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'], true);
$isFacultyHead = in_array($roleKey, ['faculty_head', 'dean', 'faculty_secretary'], true);

if ($isFacultyHead) {
    // Faculty Head - Generate reports for all departments in faculty
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();

    $db = $facultySecurity->getDatabase();
    $facultyId = $facultySecurity->getFacultyId();
    $facultyData = $facultySecurity->getFacultyData();

    // Get all departments in faculty
    $departments = $facultySecurity->getAssignedDepartments(true);

    // Generate department reports
    $departmentReports = [];
    foreach ($departments as $dept) {
        $deptId = (int)$dept['id'];

        // Get classes in department
        $classes = $db->fetchAll(
            "SELECT id, name, code FROM classes WHERE department_id = ? AND status = 'active'",
            [$deptId]
        );

        // Get students in department
        $studentCount = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM students WHERE department_id = ? AND status = 'active'",
            [$deptId]
        )['total'];

        // Get modules in department
        $moduleCount = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM modules WHERE department_id = ? AND status = 'active'",
            [$deptId]
        )['total'];

        // Get lecturers in department
        $lecturerCount = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM lecturers WHERE department_id = ? AND status = 'active'",
            [$deptId]
        )['total'];

        // Get attendance statistics
        $attendanceRow = $db->fetchRow(
            "SELECT
                SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) as present_total,
                SUM(CASE WHEN al.status = 'late' THEN 1 ELSE 0 END) as late_total,
                SUM(CASE WHEN al.status = 'absent' THEN 1 ELSE 0 END) as absent_total,
                COUNT(*) as total_records
             FROM attendance_logs al
             JOIN students s ON al.user_id = s.user_id
             WHERE s.department_id = ?",
            [$deptId]
        );

        $departmentReports[] = [
            'department' => $dept,
            'class_count' => count($classes),
            'student_count' => $studentCount,
            'module_count' => $moduleCount,
            'lecturer_count' => $lecturerCount,
            'attendance' => $attendanceRow
        ];
    }

    // Generate class reports for all classes in faculty
    $classReports = [];
    $allClasses = $db->fetchAll(
        "SELECT c.*, d.name as department_name, d.code as department_code
         FROM classes c
         JOIN departments d ON c.department_id = d.id
         WHERE d.faculty_id = ? AND c.status = 'active'
         ORDER BY d.name, c.name",
        [$facultyId]
    );

    foreach ($allClasses as $classRow) {
        $classId = (int)$classRow['id'];

        $studentCount = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM students WHERE class_id = ? AND status = 'active'",
            [$classId]
        )['total'];

        $moduleCount = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM modules WHERE class_id = ? AND status = 'active'",
            [$classId]
        )['total'];

        $attendanceRow = $db->fetchRow(
            "SELECT
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_total,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_total,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_total,
                COUNT(*) as total_records
             FROM attendance_logs
             WHERE class_id = ?",
            [$classId]
        );

        $classReports[] = [
            'class' => $classRow,
            'student_count' => $studentCount,
            'module_count' => $moduleCount,
            'attendance' => $attendanceRow
        ];
    }
} elseif ($isLecturer) {
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();
    $db = $lecturerSecurity->getDatabase();
    $lecturer = $lecturerSecurity->getCurrentUser();

    $assignmentOwnerColumn = resolveColumnName($db, 'assignments', ['lecturer_id', 'teacher_id', 'created_by']);
    $gradeOwnerColumn = resolveColumnName($db, 'grades', ['graded_by', 'lecturer_id', 'teacher_id']);

    $classes = $lecturerSecurity->getAssignedClasses(true);
    $modules = $lecturerSecurity->getAssignedModules(true);
    $modulesByClass = [];
    foreach ($modules as $moduleRow) {
        $classId = (int)($moduleRow['class_id'] ?? 0);
        if (!isset($modulesByClass[$classId])) {
            $modulesByClass[$classId] = [];
        }
        $modulesByClass[$classId][] = $moduleRow;
    }

    $classReports = [];
    foreach ($classes as $classRow) {
        $classId = (int)$classRow['id'];
        $moduleIds = array_map(fn($m) => (int)$m['id'], $modulesByClass[$classId] ?? []);
        if (empty($moduleIds)) {
            $moduleIds = [0];
        }
        $modulePlaceholders = implode(',', array_fill(0, count($moduleIds), '?'));

        $studentCount = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM students WHERE class_id = ?",
            [$classId]
        )['total'];

        $assignmentCount = $assignmentOwnerColumn ? (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM assignments WHERE {$assignmentOwnerColumn} = ? AND module_id IN ({$modulePlaceholders})",
            array_merge([$lecturer['id']], $moduleIds)
        )['total'] : 0;

        $gradeRow = $gradeOwnerColumn ? $db->fetchRow(
            "SELECT AVG(g.grade) as avg_grade, COUNT(*) as grade_count
             FROM grades g
             JOIN assignments a ON a.id = g.assignment_id
             WHERE a.class_id = ? AND g.{$gradeOwnerColumn} = ?",
            [$classId, $lecturer['id']]
        ) : ['avg_grade' => null, 'grade_count' => 0];

        $attendanceRow = $db->fetchRow(
            "SELECT 
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_total,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_total,
                SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial_total,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_total
             FROM attendance_logs
             WHERE class_id = ? AND module_id IN ({$modulePlaceholders})",
            array_merge([$classId], $moduleIds)
        );

        $classReports[] = [
            'class' => $classRow,
            'student_count' => $studentCount,
            'module_count' => count($modulesByClass[$classId] ?? []),
            'assignment_count' => $assignmentCount,
            'avg_grade' => isset($gradeRow['avg_grade']) && $gradeRow['avg_grade'] !== null ? round($gradeRow['avg_grade'], 2) : null,
            'grade_count' => (int)($gradeRow['grade_count'] ?? 0),
            'attendance' => $attendanceRow
        ];
    }
} else {
    $classReports = [];
}
?>
<div class="dashboard-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="mb-0"><i class="fas fa-chart-bar"></i> Reports</h3>
        <?php if (($isLecturer || $isFacultyHead) && !empty($classReports)): ?>
            <div class="btn-group">
                <button type="button" class="btn btn-success btn-sm" onclick="exportReportsToCSV()">
                    <i class="fas fa-file-csv"></i> Export CSV
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="printReports()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-content">
        <?php if ($isFacultyHead): ?>
            <!-- Faculty Reports -->
            <div class="mb-4">
                <h4 class="mb-3"><i class="fas fa-building"></i> Faculty Overview: <?php echo htmlspecialchars($facultyData['name']); ?></h4>

                <!-- Department Reports -->
                <h5 class="mb-3">Department Reports</h5>
                <?php if (empty($departmentReports)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No departments found in your faculty.
                    </div>
                <?php else: ?>
                    <div class="table-responsive mb-4">
                        <table class="table table-hover" id="departmentReportsTable">
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Code</th>
                                    <th>Classes</th>
                                    <th>Students</th>
                                    <th>Modules</th>
                                    <th>Lecturers</th>
                                    <th>Attendance Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($departmentReports as $report):
                                    $dept = $report['department'];
                                    $attendance = $report['attendance'];
                                    $totalRecords = (int)($attendance['total_records'] ?? 0);
                                    $presentTotal = (int)($attendance['present_total'] ?? 0);
                                    $attendanceRate = $totalRecords ? round(($presentTotal / $totalRecords) * 100, 1) : 0;
                                ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($dept['code']); ?></span></td>
                                        <td><?php echo $report['class_count']; ?></td>
                                        <td><?php echo $report['student_count']; ?></td>
                                        <td><?php echo $report['module_count']; ?></td>
                                        <td><?php echo $report['lecturer_count']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?php echo $attendanceRate >= 75 ? 'success' : ($attendanceRate >= 50 ? 'warning' : 'danger'); ?>"
                                                     style="width: <?php echo $attendanceRate; ?>%">
                                                    <?php echo $attendanceRate; ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <!-- Class Reports -->
                <h5 class="mb-3">Class Reports</h5>
                <?php if (empty($classReports)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No classes found in your faculty.
                    </div>
                <?php else: ?>
                    <div class="table-responsive" id="reportsContainer">
                        <table class="table table-hover" id="classReportsTable">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Department</th>
                                    <th>Students</th>
                                    <th>Modules</th>
                                    <th>Attendance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($classReports as $report):
                                    $class = $report['class'];
                                    $attendance = $report['attendance'];
                                    $totalRecords = (int)($attendance['total_records'] ?? 0);
                                    $presentTotal = (int)($attendance['present_total'] ?? 0);
                                    $lateTotal = (int)($attendance['late_total'] ?? 0);
                                    $absentTotal = (int)($attendance['absent_total'] ?? 0);
                                    $attendanceRate = $totalRecords ? round(($presentTotal / $totalRecords) * 100, 1) : 0;
                                ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($class['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($class['department_name']); ?></td>
                                        <td><span class="badge bg-info"><?php echo $report['student_count']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $report['module_count']; ?></span></td>
                                        <td>
                                            <small>
                                                <span class="text-success">Present: <?php echo $presentTotal; ?></span> |
                                                <span class="text-warning">Late: <?php echo $lateTotal; ?></span> |
                                                <span class="text-danger">Absent: <?php echo $absentTotal; ?></span>
                                                <br>
                                                <strong>Rate: <?php echo $attendanceRate; ?>%</strong>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif ($isLecturer): ?>
            <?php if (empty($classReports)): ?>
                <div class="empty-state py-5">
                    <i class="fas fa-school"></i>
                    <p>No classes assigned. Reports will appear once classes are assigned to you.</p>
                </div>
            <?php else: ?>
                <div class="row g-3" id="reportsContainer">
                    <?php foreach ($classReports as $report):
                        $class = $report['class'];
                        $attendance = $report['attendance'];
                        $totalSessions = (int)($attendance['present_total'] + $attendance['late_total'] + $attendance['partial_total'] + $attendance['absent_total']);
                        $presentRate = $totalSessions ? round(($attendance['present_total'] / $totalSessions) * 100, 1) : 0;
                    ?>
                        <div class="col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 text-success">
                                        <i class="fas fa-users-class me-2"></i><?php echo htmlspecialchars($class['name']); ?>
                                    </h5>
                                    <span class="badge bg-info">Students: <?php echo $report['student_count']; ?></span>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3 text-center">
                                        <div class="col-md-4">
                                            <div class="fw-semibold">Modules</div>
                                            <div class="display-6 text-success"><?php echo $report['module_count']; ?></div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="fw-semibold">Assignments</div>
                                            <div class="display-6 text-primary"><?php echo $report['assignment_count']; ?></div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="fw-semibold">Avg Grade</div>
                                            <div class="display-6 text-warning"><?php echo $report['avg_grade'] !== null ? $report['avg_grade'] : '—'; ?></div>
                                            <small class="text-muted">Based on <?php echo $report['grade_count']; ?> entries</small>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Attendance Summary</strong>
                                        <div class="progress" style="height: 12px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $presentRate; ?>%;" aria-valuenow="<?php echo $presentRate; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="row mt-2 text-center">
                                            <div class="col">
                                                <span class="badge bg-success">Present <?php echo (int)$attendance['present_total']; ?></span>
                                            </div>
                                            <div class="col">
                                                <span class="badge bg-warning">Late <?php echo (int)$attendance['late_total']; ?></span>
                                            </div>
                                            <div class="col">
                                                <span class="badge bg-info">Partial <?php echo (int)$attendance['partial_total']; ?></span>
                                            </div>
                                            <div class="col">
                                                <span class="badge bg-danger">Absent <?php echo (int)$attendance['absent_total']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <a class="btn btn-outline-primary btn-sm" href="assignments.php?module_id=<?php echo isset($modulesByClass[(int)$class['id']][0]['id']) ? (int)$modulesByClass[(int)$class['id']][0]['id'] : 0; ?>">
                                            <i class="fas fa-tasks me-1"></i>Manage Assignments
                                        </a>
                                        <small class="text-muted">Last updated: <?php echo htmlspecialchars(date('Y-m-d H:i')); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <?php
            $scope = getStaffScope();
            $roleKey = strtolower($currentUser['role'] ?? '');
            $isDeptHead = ($roleKey === 'department_head');
            
            if ($isDeptHead && $scope['type'] === 'department'):
                $db = new Database();
                $departmentId = (int)$scope['id'];
                
                // Get department statistics
                $deptStats = [
                    'students' => $db->count('students s JOIN classes c ON s.class_id = c.id', 'c.department_id = ?', [$departmentId]),
                    'classes' => $db->count('classes', 'department_id = ?', [$departmentId]),
                    'modules' => $db->count('modules m JOIN classes c ON m.class_id = c.id', 'c.department_id = ?', [$departmentId]),
                    'lecturers' => $db->count('users u JOIN modules m ON m.assigned_lecturer_id = u.id JOIN classes c ON m.class_id = c.id', 'c.department_id = ? AND u.role IN ("lecturer", "senior_lecturer", "head_lecturer", "lecturer_supervisor")', [$departmentId]),
                    'examinations' => $db->count('exams e JOIN modules m ON e.module_id = m.id JOIN classes c ON m.class_id = c.id', 'c.department_id = ?', [$departmentId])
                ];
                
                // Get attendance summary
                $attendanceSummary = $db->fetchRow("
                    SELECT 
                        COUNT(*) as total_records,
                        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_total,
                        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_total,
                        SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial_total,
                        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_total
                    FROM attendance_logs al
                    JOIN classes c ON al.class_id = c.id
                    WHERE c.department_id = ?
                    AND DATE(al.check_in_time) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                ", [$departmentId]);
                
                // Get class reports
                $classReports = $db->fetchAll("
                    SELECT c.id, c.name, c.code,
                           COUNT(DISTINCT s.id) as student_count,
                           COUNT(DISTINCT m.id) as module_count,
                           COUNT(DISTINCT e.id) as exam_count
                    FROM classes c
                    LEFT JOIN students s ON s.class_id = c.id
                    LEFT JOIN modules m ON m.class_id = c.id
                    LEFT JOIN exams e ON e.module_id = m.id
                    WHERE c.department_id = ?
                    GROUP BY c.id
                    ORDER BY c.name
                ", [$departmentId]);
            ?>
                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="stats-card green">
                            <div class="stats-card-icon green"><i class="fas fa-user-graduate"></i></div>
                            <div class="stats-card-number"><?php echo number_format($deptStats['students']); ?></div>
                            <div class="stats-card-label">Students</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="stats-card blue">
                            <div class="stats-card-icon blue"><i class="fas fa-users"></i></div>
                            <div class="stats-card-number"><?php echo number_format($deptStats['classes']); ?></div>
                            <div class="stats-card-label">Classes</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="stats-card yellow">
                            <div class="stats-card-icon yellow"><i class="fas fa-book"></i></div>
                            <div class="stats-card-number"><?php echo number_format($deptStats['modules']); ?></div>
                            <div class="stats-card-label">Modules</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="stats-card green">
                            <div class="stats-card-icon green"><i class="fas fa-clipboard-list"></i></div>
                            <div class="stats-card-number"><?php echo number_format($deptStats['examinations']); ?></div>
                            <div class="stats-card-label">Examinations</div>
                        </div>
                    </div>
                </div>
                
                <!-- Attendance Summary -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Attendance Summary (Last 30 Days)</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $totalRecords = (int)($attendanceSummary['total_records'] ?? 0);
                        $presentRate = $totalRecords ? round((($attendanceSummary['present_total'] ?? 0) / $totalRecords) * 100, 1) : 0;
                        ?>
                        <div class="progress mb-3" style="height: 20px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $presentRate; ?>%;">
                                <?php echo $presentRate; ?>% Present
                            </div>
                        </div>
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="fw-bold text-success"><?php echo number_format($attendanceSummary['present_total'] ?? 0); ?></div>
                                <small class="text-muted">Present</small>
                            </div>
                            <div class="col-md-3">
                                <div class="fw-bold text-warning"><?php echo number_format($attendanceSummary['late_total'] ?? 0); ?></div>
                                <small class="text-muted">Late</small>
                            </div>
                            <div class="col-md-3">
                                <div class="fw-bold text-info"><?php echo number_format($attendanceSummary['partial_total'] ?? 0); ?></div>
                                <small class="text-muted">Partial</small>
                            </div>
                            <div class="col-md-3">
                                <div class="fw-bold text-danger"><?php echo number_format($attendanceSummary['absent_total'] ?? 0); ?></div>
                                <small class="text-muted">Absent</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Class Reports -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Class Performance Reports</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($classReports)): ?>
                            <p class="text-muted">No classes found in your department.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Class</th>
                                            <th>Students</th>
                                            <th>Modules</th>
                                            <th>Examinations</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($classReports as $class): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($class['name']); ?></strong><br>
                                                    <?php if (!empty($class['code'])): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($class['code']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo number_format($class['student_count']); ?></td>
                                                <td><?php echo number_format($class['module_count']); ?></td>
                                                <td><?php echo number_format($class['exam_count']); ?></td>
                                                <td>
                                                    <a href="students.php?class_id=<?php echo (int)$class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i> View Details
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded">
                            <h5>Attendance Summary</h5>
                            <p class="text-muted small">View attendance statistics and reports</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="alert('Attendance report feature coming soon')">Generate Report</button>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded">
                            <h5>Academic Reports</h5>
                            <p class="text-muted small">View academic performance and statistics</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="alert('Academic report feature coming soon')">Generate Report</button>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded">
                            <h5>Student Reports</h5>
                            <p class="text-muted small">View student enrollment and progress reports</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="alert('Student report feature coming soon')">Generate Report</button>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded">
                            <h5>Module Reports</h5>
                            <p class="text-muted small">View module completion and performance reports</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="alert('Module report feature coming soon')">Generate Report</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.stats-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stats-card-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
}

.stats-card-icon.green {
    background: #28a745;
}

.stats-card-icon.blue {
    background: #007bff;
}

.stats-card-icon.yellow {
    background: #ffc107;
}

.stats-card-number {
    font-size: 32px;
    font-weight: bold;
    color: #333;
}

.stats-card-label {
    font-size: 14px;
    color: #666;
    margin-top: 5px;
}

@media print {
    .btn-group, .card-header .btn, nav, .sidebar, footer {
        display: none !important;
    }
    .dashboard-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
}
</style>

<script>
function exportReportsToCSV() {
    <?php if ($isFacultyHead): ?>
        // Faculty export - include both department and class reports
        const departmentData = <?php echo json_encode($departmentReports ?? []); ?>;
        const classData = <?php echo json_encode($classReports ?? []); ?>;

        let csv = 'Faculty Report - <?php echo addslashes($facultyData['name'] ?? 'Faculty'); ?>\n\n';

        // Department Reports
        csv += 'DEPARTMENT REPORTS\n';
        csv += 'Department,Code,Classes,Students,Modules,Lecturers,Present,Late,Absent,Total Records,Attendance Rate\n';

        departmentData.forEach(report => {
            const dept = report.department;
            const att = report.attendance;
            const totalRecords = parseInt(att.total_records || 0);
            const presentTotal = parseInt(att.present_total || 0);
            const attendanceRate = totalRecords ? ((presentTotal / totalRecords) * 100).toFixed(1) : 0;

            csv += `"${dept.name}","${dept.code}",${report.class_count},${report.student_count},${report.module_count},${report.lecturer_count},${presentTotal},${att.late_total || 0},${att.absent_total || 0},${totalRecords},${attendanceRate}%\n`;
        });

        csv += '\n\nCLASS REPORTS\n';
        csv += 'Class,Department,Students,Modules,Present,Late,Absent,Total Records,Attendance Rate\n';

        classData.forEach(report => {
            const cls = report.class;
            const att = report.attendance;
            const totalRecords = parseInt(att.total_records || 0);
            const presentTotal = parseInt(att.present_total || 0);
            const attendanceRate = totalRecords ? ((presentTotal / totalRecords) * 100).toFixed(1) : 0;

            csv += `"${cls.name}","${cls.department_name}",${report.student_count},${report.module_count},${presentTotal},${att.late_total || 0},${att.absent_total || 0},${totalRecords},${attendanceRate}%\n`;
        });

        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'faculty_reports_<?php echo date('Y-m-d'); ?>.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    <?php else: ?>
        // Lecturer export
        const data = <?php echo json_encode($classReports); ?>;

    // Prepare CSV content
    let csv = 'Class Name,Student Count,Module Count,Assignment Count,Average Grade,Grade Entries,Present,Late,Partial,Absent,Attendance Rate\n';

    data.forEach(report => {
        const attendance = report.attendance;
        const totalSessions = parseInt(attendance.present_total || 0) + parseInt(attendance.late_total || 0) +
                            parseInt(attendance.partial_total || 0) + parseInt(attendance.absent_total || 0);
        const presentRate = totalSessions ? ((attendance.present_total / totalSessions) * 100).toFixed(1) : 0;

        csv += `"${report.class.name}",`;
        csv += `${report.student_count},`;
        csv += `${report.module_count},`;
        csv += `${report.assignment_count},`;
        csv += `${report.avg_grade !== null ? report.avg_grade : 'N/A'},`;
        csv += `${report.grade_count},`;
        csv += `${attendance.present_total || 0},`;
        csv += `${attendance.late_total || 0},`;
        csv += `${attendance.partial_total || 0},`;
        csv += `${attendance.absent_total || 0},`;
        csv += `${presentRate}%\n`;
    });

    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', 'lecturer_reports_' + new Date().toISOString().split('T')[0] + '.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    <?php endif; ?>
}

function printReports() {
    window.print();
}
</script>

<?php include '../includes/footer.php'; ?>


