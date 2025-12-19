<?php
$pageTitle = 'Attendance';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Attendance', 'url' => 'attendance.php']
];
require_once '../includes/header.php';

$db = new Database();
$scope = getStaffScope();
$roleKey = strtolower($currentUser['role'] ?? '');
$lecturerRoles = ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'];
$isLecturer = in_array($roleKey, $lecturerRoles, true);
$isDeptHead = ($roleKey === 'department_head');

// Get current selections from GET parameters
$classId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$moduleId = isset($_GET['module_id']) ? (int)$_GET['module_id'] : 0;
$dateFilter = $_GET['date'] ?? '';

// Debug: Log what we received
error_log("Attendance.php - Received: class_id=$classId, module_id=$moduleId, user_id=" . ($currentUser['id'] ?? 'unknown'));

$lecturerSecurity = null;
$classes = [];
$modules = [];
$studentsList = [];
$myAttendanceLogs = [];
$classAttendanceLogs = [];
$examAttendanceLogs = [];
$attendanceSummary = [
    'total' => 0,
    'present_total' => 0,
    'late_total' => 0,
    'partial_total' => 0,
    'absent_total' => 0
];
$markingAllowed = false;

$statusOptions = [
    'present' => 'Present',
    'late' => 'Late',
    'partial' => 'Partial',
    'absent' => 'Absent'
];

if ($isLecturer) {
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();

    // Get the lecturer record ID (not user ID) like timetable.php does
    $lecturerRecord = $db->fetchOne("
        SELECT id FROM lecturers WHERE user_id = ?
    ", [$currentUser['id']]);
    
    $actualLecturerId = $lecturerRecord['id'] ?? 0;
    error_log("Lecturer user ID: " . ($currentUser['id'] ?? 'unknown') . ", Lecturer record ID: " . $actualLecturerId);

    // Method 1: Check lecturer_modules table (primary assignment method)
    $classes = [];
    if ($actualLecturerId) {
        $classes = $db->fetchAll("
            SELECT DISTINCT c.* FROM classes c
            JOIN modules m ON m.class_id = c.id
            JOIN lecturer_modules lm ON lm.module_id = m.id
            WHERE lm.lecturer_id = ?
            AND c.status = 'active'
            AND lm.status = 'active'
            ORDER BY c.name
        ", [$actualLecturerId]);
    }
    
    // Method 2: If no classes via lecturer_modules, check assigned_lecturer_id (user ID)
    if (empty($classes)) {
        $classes = $db->fetchAll("
            SELECT DISTINCT c.* FROM classes c
            JOIN modules m ON m.class_id = c.id
            WHERE m.assigned_lecturer_id = ? AND c.status = 'active'
            ORDER BY c.name
        ", [$currentUser['id']]);
    }
    
    // Debug: Check if classes are being loaded
    if (empty($classes)) {
        error_log("No classes found for lecturer using both methods");
        
        // Try alternative method - check direct class assignments through module_assignments
        $directClasses = $db->fetchAll("
            SELECT DISTINCT c.* FROM classes c
            JOIN module_assignments ma ON ma.class_id = c.id
            WHERE ma.teacher_id = ? AND ma.status = 'active'
        ", [$actualLecturerId]);
        
        error_log("Direct class assignments found: " . count($directClasses));
        
        // Try another method - check through staff_assignments
        $staffClasses = $db->fetchAll("
            SELECT DISTINCT c.* FROM classes c
            JOIN staff_assignments sa ON sa.scope_id = c.id AND sa.scope_type = 'class'
            WHERE sa.user_id = ?
        ", [$currentUser['id']]);
        
        error_log("Staff assignment classes found: " . count($staffClasses));
        
        // Use whichever method works
        if (!empty($directClasses)) {
            $classes = $directClasses;
        } elseif (!empty($staffClasses)) {
            $classes = $staffClasses;
        }
    } else {
        error_log("Found " . count($classes) . " classes for lecturer using lecturer_modules");
    }
    
    if (!$classId && !empty($classes)) {
        $classId = (int)$classes[0]['id'];
    }
    if ($classId && !$lecturerSecurity->canAccess('class', $classId)) {
        $classId = 0;
        $moduleId = 0;
    }

    if ($classId) {
        $modules = $lecturerSecurity->getModulesForClass($classId, true);
        if (!$moduleId && !empty($modules)) {
            $moduleId = (int)$modules[0]['id'];
        }
        if ($moduleId && !$lecturerSecurity->canAccess('module', $moduleId)) {
            $moduleId = 0;
        }
    } else {
        $moduleId = 0;
    }

    if ($classId && $moduleId) {
        $studentsList = $lecturerSecurity->getAssignedStudents($classId);
        $markingAllowed = !empty($studentsList);

        $classAttendanceLogs = $db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name\n             FROM attendance_logs al\n             JOIN users u ON u.id = al.user_id\n             WHERE al.class_id = ? AND al.module_id = ?\n             ORDER BY al.check_in_time DESC\n             LIMIT 50",
            [$classId, $moduleId]
        );

        $summaryRow = $db->fetchRow(
            "SELECT \n                COUNT(*) as total,\n                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_total,\n                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_total,\n                SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial_total,\n                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_total\n             FROM attendance_logs\n             WHERE class_id = ? AND module_id = ?",
            [$classId, $moduleId]
        );
        if ($summaryRow) {
            $attendanceSummary = array_merge($attendanceSummary, $summaryRow);
        }
    }

    $myAttendanceLogs = $db->fetchAll(
        "SELECT al.*, COALESCE(c.name, '-') as class_name, COALESCE(m.name, '-') as module_name\n         FROM attendance_logs al\n         LEFT JOIN classes c ON c.id = al.class_id\n         LEFT JOIN modules m ON m.id = al.module_id\n         WHERE al.user_id = ?\n         ORDER BY al.check_in_time DESC\n         LIMIT 50",
        [$currentUser['id']]
    );

    // Fetch examination attendance for assigned classes
    $examAttendanceLogs = [];
    if ($classId) {
        $examAttendanceLogs = $db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name, c.name as class_name, m.name as module_name, e.name as exam_name
             FROM attendance_logs al
             JOIN users u ON u.id = al.user_id
             LEFT JOIN classes c ON c.id = al.class_id
             LEFT JOIN modules m ON m.id = al.module_id
             LEFT JOIN exams e ON e.id = al.exam_id
             WHERE al.attendance_type = 'exam' AND al.class_id = ?
             ORDER BY al.check_in_time DESC
             LIMIT 100",
            [$classId]
        );
    }
} else {
    if ($scope['type'] === 'department') {
        $classes = $db->fetchAll("SELECT id, name FROM classes WHERE department_id = ? ORDER BY name", [$scope['id']]);
        $modules = $db->fetchAll(
            "SELECT m.id, m.name FROM modules m\n            JOIN classes c ON m.class_id = c.id\n            WHERE c.department_id = ?\n            ORDER BY m.name",
            [$scope['id']]
        );
    } else {
        $classes = $db->fetchAll("SELECT id, name FROM classes ORDER BY name LIMIT 500");
        $modules = $db->fetchAll("SELECT id, name FROM modules ORDER BY name LIMIT 500");
    }
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-calendar-check"></i> Attendance Overview</h3>
    </div>
    <div class="card-content">
        <?php if ($isLecturer): ?>
            <div class="border rounded p-3 mb-3 bg-light">
                <form class="row g-3 align-items-end" method="get" action="attendance.php">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-success">Class</label>
                        <select name="class_id" class="form-select" id="classSelect">
                            <?php if (empty($classes)): ?>
                                <option value="">No classes assigned</option>
                            <?php else: ?>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo (int)$class['id']; ?>" <?php echo $classId === (int)$class['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['name'] ?? ('Class #' . $class['id'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-success">Module</label>
                        <select name="module_id" class="form-select" id="moduleSelect">
                            <?php if (empty($modules)): ?>
                                <option value="">Select class first</option>
                            <?php else: ?>
                                <option value="">Select Module</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo (int)$module['id']; ?>" <?php echo $moduleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($module['name'] ?? ('Module #' . $module['id'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-search"></i> Load Attendance
                        </button>
                    </div>
                </form>
            </div>
            
            <script>
            document.getElementById('classSelect').addEventListener('change', function() {
                const form = this.closest('form');
                const moduleSelect = document.getElementById('moduleSelect');
                
                // Clear module selection when class changes
                moduleSelect.value = '';
                
                // Submit form to load modules for selected class
                form.submit();
            });
            
            document.getElementById('moduleSelect').addEventListener('change', function() {
                // Submit form when module is selected
                this.form.submit();
            });
            </script>

            <ul class="nav nav-tabs" id="attendanceTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="my-attendance-tab" data-bs-toggle="tab" data-bs-target="#my-attendance" type="button" role="tab">
                        <i class="fas fa-user-check me-1"></i> My Attendance
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="class-attendance-tab" data-bs-toggle="tab" data-bs-target="#class-attendance" type="button" role="tab">
                        <i class="fas fa-clipboard-list me-1"></i> Class Attendance
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="exam-attendance-tab" data-bs-toggle="tab" data-bs-target="#exam-attendance" type="button" role="tab">
                        <i class="fas fa-graduation-cap me-1"></i> Examination
                    </button>
                </li>
            </ul>

            <div class="tab-content mt-3">
                <div class="tab-pane fade show active" id="my-attendance" role="tabpanel" aria-labelledby="my-attendance-tab">
                    <?php if (empty($myAttendanceLogs)): ?>
                        <div class="empty-state py-5">
                            <i class="fas fa-id-badge"></i>
                            <p>No personal attendance records yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                        <th>Class</th>
                                        <th>Module</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myAttendanceLogs as $log): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($log['check_in_time']))); ?></td>
                                            <td><?php echo htmlspecialchars(date('H:i', strtotime($log['check_in_time']))); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $log['status'] === 'present' ? 'success' : ($log['status'] === 'late' ? 'warning' : 'secondary'); ?>">
                                                    <?php echo htmlspecialchars(ucfirst($log['status'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($log['class_name']); ?></td>
                                            <td><?php echo htmlspecialchars($log['module_name']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="class-attendance" role="tabpanel" aria-labelledby="class-attendance-tab">
                    <?php if (!$classId || !$moduleId): ?>
                        <div class="empty-state py-5">
                            <i class="fas fa-sliders-h"></i>
                            <p>Select a class and module to begin marking attendance.</p>
                        </div>
                    <?php elseif (!$markingAllowed): ?>
                        <div class="empty-state py-5">
                            <i class="fas fa-users-slash"></i>
                            <p>No students found for the selected class.</p>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-lg-7">
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><i class="fas fa-user-check me-2 text-success"></i>Mark Attendance</h5>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-success" onclick="markAllAttendance('present')" title="Mark all students as present">
                                                <i class="fas fa-check-double"></i> All Present
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="markAllAttendance('absent')" title="Mark all students as absent">
                                                <i class="fas fa-times-circle"></i> All Absent
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning" onclick="markAllAttendance('late')" title="Mark all students as late">
                                                <i class="fas fa-clock"></i> All Late
                                            </button>
                                        </div>
                                    </div>
                                    <form method="post" action="attendance.php">
                                        <input type="hidden" name="action" value="mark_attendance">
                                        <input type="hidden" name="class_id" value="<?php echo (int)$classId; ?>">
                                        <input type="hidden" name="module_id" value="<?php echo (int)$moduleId; ?>">
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Student</th>
                                                            <th>Registration</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($studentsList as $student):
                                                            $fullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
                                                        ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($fullName ?: 'Student #' . $student['id']); ?></td>
                                                                <td><?php echo htmlspecialchars($student['student_identifier'] ?? 'N/A'); ?></td>
                                                                <td>
                                                                    <select name="statuses[<?php echo (int)$student['id']; ?>]" class="form-select form-select-sm attendance-status">
                                                                        <?php foreach ($statusOptions as $value => $label): ?>
                                                                            <option value="<?php echo $value; ?>" <?php echo $value === 'present' ? 'selected' : ''; ?>>
                                                                                <?php echo $label; ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-white">
                                            <div class="row g-2 align-items-end">
                                                <div class="col-md-4">
                                                    <label class="form-label">Date</label>
                                                    <input type="date" name="session_date" class="form-control" value="<?php echo htmlspecialchars(date('Y-m-d')); ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Time</label>
                                                    <input type="time" name="session_time" class="form-control" value="<?php echo htmlspecialchars(date('H:i')); ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Notes (optional)</label>
                                                    <input type="text" name="notes" class="form-control" placeholder="e.g., Week 3 lecture">
                                                </div>
                                                <div class="col-12 text-end mt-3">
                                                    <button class="btn btn-success" type="submit">
                                                        <i class="fas fa-save me-1"></i>Save Attendance
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2 text-success"></i>Summary</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if ((int)$attendanceSummary['total'] === 0): ?>
                                            <p class="text-muted mb-0">No attendance records yet for this module.</p>
                                        <?php else:
                                            $totalSessions = (int)$attendanceSummary['total'];
                                            $present = (int)$attendanceSummary['present_total'];
                                            $late = (int)$attendanceSummary['late_total'];
                                            $partial = (int)$attendanceSummary['partial_total'];
                                            $absent = (int)$attendanceSummary['absent_total'];
                                            $presentRate = $totalSessions ? round(($present / $totalSessions) * 100, 1) : 0;
                                        ?>
                                            <div class="progress mb-3" style="height: 12px;">
                                                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $presentRate; ?>%;">
                                                    <?php echo $presentRate; ?>%
                                                </div>
                                            </div>
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span><i class="fas fa-user-check text-success me-2"></i>Present</span>
                                                    <strong><?php echo $present; ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span><i class="fas fa-clock text-warning me-2"></i>Late</span>
                                                    <strong><?php echo $late; ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span><i class="fas fa-adjust text-info me-2"></i>Partial</span>
                                                    <strong><?php echo $partial; ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span><i class="fas fa-user-times text-danger me-2"></i>Absent</span>
                                                    <strong><?php echo $absent; ?></strong>
                                                </li>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0"><i class="fas fa-history me-2 text-success"></i>Recent Records</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($classAttendanceLogs)): ?>
                                            <p class="text-muted mb-0">No attendance recorded for this class yet.</p>
                                        <?php else: ?>
                                            <div class="list-group">
                                                <?php foreach ($classAttendanceLogs as $log):
                                                    $studentName = trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''));
                                                ?>
                                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($studentName ?: 'Student #' . $log['user_id']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($log['check_in_time']))); ?></small>
                                                        </div>
                                                        <span class="badge bg-<?php echo $log['status'] === 'present' ? 'success' : ($log['status'] === 'late' ? 'warning' : ($log['status'] === 'partial' ? 'info' : 'danger')); ?>">
                                                            <?php echo htmlspecialchars(ucfirst($log['status'])); ?>
                                                        </span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <?php if ($isDeptHead && $scope['type'] === 'department'): ?>
                <?php
                // Load department classes and modules
                $classes = $db->fetchAll("SELECT id, name FROM classes WHERE department_id = ? ORDER BY name", [$scope['id']]);
                $modules = $db->fetchAll("
                    SELECT m.id, m.name 
                    FROM modules m
                    JOIN classes c ON m.class_id = c.id
                    WHERE c.department_id = ?
                    ORDER BY m.name
                ", [$scope['id']]);
                
                // Load staff and lecturers in department
                $staffList = $db->fetchAll("
                    SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.role, u.status
                    FROM users u
                    WHERE u.role IN ('staff', 'department_secretary') 
                    AND EXISTS (
                        SELECT 1 FROM staff_assignments sa 
                        WHERE sa.user_id = u.id AND sa.scope_type = 'department' AND sa.scope_id = ?
                    )
                    ORDER BY u.first_name
                ", [$scope['id']]);
                
                $lecturersList = $db->fetchAll("
                    SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.role, u.status
                    FROM users u
                    JOIN modules m ON m.assigned_lecturer_id = u.id
                    JOIN classes c ON m.class_id = c.id
                    WHERE u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor') 
                    AND c.department_id = ?
                    ORDER BY u.first_name
                ", [$scope['id']]);
                
                // Get attendance data
                $studentAttendance = [];
                $staffAttendance = [];
                $lecturerAttendance = [];
                
                $whereConditions = [];
                $params = [];
                
                if (!empty($dateFilter)) {
                    $whereConditions[] = 'DATE(al.check_in_time) = ?';
                    $params[] = $dateFilter;
                } else {
                    $whereConditions[] = 'DATE(al.check_in_time) = CURDATE()';
                }
                
                if (!empty($classId)) {
                    $whereConditions[] = 'al.class_id = ?';
                    $params[] = $classId;
                }
                if (!empty($moduleId)) {
                    $whereConditions[] = 'al.module_id = ?';
                    $params[] = $moduleId;
                }
                
                $whereSql = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
                
                // Student attendance
                $studentAttendance = $db->fetchAll("
                    SELECT al.*, u.first_name, u.last_name, u.email, c.name as class_name, m.name as module_name
                    FROM attendance_logs al
                    LEFT JOIN users u ON u.id = al.user_id
                    LEFT JOIN classes c ON c.id = al.class_id
                    LEFT JOIN modules m ON m.id = al.module_id
                    LEFT JOIN students s ON s.user_id = u.id
                    {$whereSql}
                    AND u.role = 'student'
                    AND (c.department_id = ? OR s.department_id = ?)
                    ORDER BY al.check_in_time DESC
                    LIMIT 500
                ", array_merge($params, [$scope['id'], $scope['id']]));
                
                // Staff attendance
                $staffAttendance = $db->fetchAll("
                    SELECT al.*, u.first_name, u.last_name, u.email, u.role
                    FROM attendance_logs al
                    LEFT JOIN users u ON u.id = al.user_id
                    {$whereSql}
                    AND u.role IN ('staff', 'department_secretary')
                    AND EXISTS (
                        SELECT 1 FROM staff_assignments sa 
                        WHERE sa.user_id = u.id AND sa.scope_type = 'department' AND sa.scope_id = ?
                    )
                    ORDER BY al.check_in_time DESC
                    LIMIT 200
                ", array_merge($params, [$scope['id']]));
                
                // Lecturer attendance
                $lecturerAttendance = $db->fetchAll("
                    SELECT al.*, u.first_name, u.last_name, u.email, u.role
                    FROM attendance_logs al
                    LEFT JOIN users u ON u.id = al.user_id
                    {$whereSql}
                    AND u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor')
                    AND EXISTS (
                        SELECT 1 FROM modules m
                        JOIN classes c ON m.class_id = c.id
                        WHERE m.assigned_lecturer_id = u.id AND c.department_id = ?
                    )
                    ORDER BY al.check_in_time DESC
                    LIMIT 200
                ", array_merge($params, [$scope['id']]));
                ?>
                
                <ul class="nav nav-tabs mb-3" id="attendanceTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="students-tab" data-bs-toggle="tab" data-bs-target="#students" type="button" role="tab">
                            <i class="fas fa-user-graduate me-1"></i> Students
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="lecturers-tab" data-bs-toggle="tab" data-bs-target="#lecturers" type="button" role="tab">
                            <i class="fas fa-chalkboard-teacher me-1"></i> Lecturers
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="staff-tab" data-bs-toggle="tab" data-bs-target="#staff" type="button" role="tab">
                            <i class="fas fa-users me-1"></i> Staff
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="attendanceTabContent">
                    <!-- Students Tab -->
                    <div class="tab-pane fade show active" id="students" role="tabpanel">
                        <form class="row g-2 mb-3" method="get">
                            <input type="hidden" name="tab" value="students">
                            <div class="col-md-3">
                                <select name="class_id" class="form-select">
                                    <option value="">All classes</option>
                                    <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo (int)$c['id']; ?>" <?php echo $classId===(int)$c['id']?'selected':''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="module_id" class="form-select">
                                    <option value="">All modules</option>
                                    <?php foreach ($modules as $m): ?>
                                    <option value="<?php echo (int)$m['id']; ?>" <?php echo $moduleId===(int)$m['id']?'selected':''; ?>><?php echo htmlspecialchars($m['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($dateFilter); ?>">
                            </div>
                            <div class="col-md-3 d-grid">
                                <button class="btn btn-outline-primary" type="submit">Filter</button>
                            </div>
                        </form>
                        
                        <div class="border rounded p-3 mb-3">
                            <h6 class="mb-2">Manual Attendance - Students</h6>
                            <form method="post" action="../api/attendance.php">
                                <input type="hidden" name="action" value="create_manual">
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <input type="number" class="form-control" name="user_id" placeholder="Student ID" required>
                                    </div>
                                    <div class="col-md-2">
                                        <select name="status" class="form-select">
                                            <option value="present">Present</option>
                                            <option value="late">Late</option>
                                            <option value="partial">Partial</option>
                                            <option value="absent">Absent</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="class_id" class="form-select">
                                            <option value="">Class (optional)</option>
                                            <?php foreach ($classes as $c): ?>
                                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="module_id" class="form-select">
                                            <option value="">Module (optional)</option>
                                            <?php foreach ($modules as $m): ?>
                                            <option value="<?php echo (int)$m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-1 d-grid">
                                        <button class="btn btn-primary" type="submit">Mark</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Class</th>
                                        <th>Module</th>
                                        <th>Status</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($studentAttendance)): ?>
                                        <tr><td colspan="5" class="text-center text-muted">No student attendance records</td></tr>
                                    <?php else:
                                        foreach ($studentAttendance as $r): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars($r['class_name'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($r['module_name'] ?? '-'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $r['status'] === 'present' ? 'success' : ($r['status'] === 'late' ? 'warning' : ($r['status'] === 'partial' ? 'info' : 'danger')); ?>">
                                                        <?php echo htmlspecialchars(ucfirst($r['status'] ?? '-')); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($r['check_in_time']))); ?></td>
                                            </tr>
                                        <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Lecturers Tab -->
                    <div class="tab-pane fade" id="lecturers" role="tabpanel">
                        <form class="row g-2 mb-3" method="get">
                            <input type="hidden" name="tab" value="lecturers">
                            <div class="col-md-4">
                                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($dateFilter); ?>">
                            </div>
                            <div class="col-md-2 d-grid">
                                <button class="btn btn-outline-primary" type="submit">Filter</button>
                            </div>
                        </form>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Lecturer</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($lecturerAttendance)): ?>
                                        <tr><td colspan="4" class="text-center text-muted">No lecturer attendance records</td></tr>
                                    <?php else:
                                        foreach ($lecturerAttendance as $r): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars(RoleAccess::getRoleDisplayName($r['role'] ?? 'lecturer')); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $r['status'] === 'present' ? 'success' : ($r['status'] === 'late' ? 'warning' : ($r['status'] === 'partial' ? 'info' : 'danger')); ?>">
                                                        <?php echo htmlspecialchars(ucfirst($r['status'] ?? '-')); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($r['check_in_time']))); ?></td>
                                            </tr>
                                        <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Staff Tab -->
                    <div class="tab-pane fade" id="staff" role="tabpanel">
                        <form class="row g-2 mb-3" method="get">
                            <input type="hidden" name="tab" value="staff">
                            <div class="col-md-4">
                                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($dateFilter); ?>">
                            </div>
                            <div class="col-md-2 d-grid">
                                <button class="btn btn-outline-primary" type="submit">Filter</button>
                            </div>
                        </form>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Staff</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($staffAttendance)): ?>
                                        <tr><td colspan="4" class="text-center text-muted">No staff attendance records</td></tr>
                                    <?php else:
                                        foreach ($staffAttendance as $r): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars(RoleAccess::getRoleDisplayName($r['role'] ?? 'staff')); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $r['status'] === 'present' ? 'success' : ($r['status'] === 'late' ? 'warning' : ($r['status'] === 'partial' ? 'info' : 'danger')); ?>">
                                                        <?php echo htmlspecialchars(ucfirst($r['status'] ?? '-')); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($r['check_in_time']))); ?></td>
                                            </tr>
                                        <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar"></i>
                    <p>Attendance view coming soon.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?php if ($isLecturer): ?>
<script>
function markAllAttendance(status) {
    document.querySelectorAll('.attendance-status').forEach(function (select) {
        select.value = status;
    });
}
</script>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
