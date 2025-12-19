<?php
$pageTitle = 'Attendance Management';
$pageSubtitle = 'View and manage department attendance records';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'view';

// Handle POST before header
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start();
    require_once '../includes/header.php';
    $departmentId = $hodSecurity->getDepartmentId();
    ob_end_clean();
    
    // Handle bulk class attendance entry
    if ($action === 'bulk_attendance' && isset($_POST['attendance'])) {
        try {
            $attendanceDate = sanitize($_POST['attendance_date']);
            $classId = (int)$_POST['class_id'];
            $moduleId = !empty($_POST['module_id']) ? (int)$_POST['module_id'] : null;
            $attendanceData = $_POST['attendance'];
            $timeInData = $_POST['time_in'] ?? [];
            $timeOutData = $_POST['time_out'] ?? [];

            // Validate class belongs to department
            if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
                $_SESSION['toast_message'] = 'Access denied: Class does not belong to your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: attendance.php?tab=manual');
                exit;
            }

            $successCount = 0;
            $errorCount = 0;

            foreach ($attendanceData as $studentId => $status) {
                $studentId = (int)$studentId;
                
                // Skip if no status selected
                if (empty($status)) {
                    continue;
                }

                // Get student user_id
                $student = $db->fetchRow("SELECT user_id FROM students WHERE id = ?", [$studentId]);
                if (!$student) continue;

                // Check if attendance already exists
                $existing = $db->fetchRow("
                    SELECT id FROM attendance_logs
                    WHERE user_id = ? AND DATE(check_in_time) = ? AND class_id = ?
                ", [$student['user_id'], $attendanceDate, $classId]);

                // Build check_in_time with time if available
                $timeIn = isset($timeInData[$studentId]) && !empty($timeInData[$studentId]) 
                    ? $timeInData[$studentId] . ':00' 
                    : '08:00:00';
                
                $timeOut = isset($timeOutData[$studentId]) && !empty($timeOutData[$studentId]) 
                    ? $timeOutData[$studentId] . ':00' 
                    : null;

                $attendanceRecord = [
                    'method' => 'manual',
                    'user_id' => $student['user_id'],
                    'user_type' => 'student',
                    'class_id' => $classId,
                    'module_id' => $moduleId,
                    'check_in_time' => $attendanceDate . ' ' . $timeIn,
                    'check_out_time' => $timeOut ? $attendanceDate . ' ' . $timeOut : null,
                    'status' => $status,
                    'notes' => 'Bulk entry - In: ' . $timeIn . ($timeOut ? ' Out: ' . $timeOut : '')
                ];

                if ($existing) {
                    if ($db->update('attendance_logs', $attendanceRecord, 'id = ?', [$existing['id']])) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } else {
                    if ($db->insert('attendance_logs', $attendanceRecord)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                }
            }

            $message = "Attendance recorded: $successCount successful";
            if ($errorCount > 0) {
                $message .= ", $errorCount failed";
            }
            $_SESSION['toast_message'] = $message;
            $_SESSION['toast_type'] = $errorCount > 0 ? 'warning' : 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: attendance.php?tab=manual');
        exit;
    }

    // Handle manual attendance entry (single student)
    if ($action === 'manual' && isset($_POST['student_id'], $_POST['date'], $_POST['status'])) {
        try {
            $studentId = (int)$_POST['student_id'];
            $date = sanitize($_POST['date']);
            $status = sanitize($_POST['status']);
            $moduleId = !empty($_POST['module_id']) ? (int)$_POST['module_id'] : null;
            $notes = sanitize($_POST['notes'] ?? '');

            // Validate student belongs to department
            if (!$hodSecurity->validateDepartmentResource('student', $studentId)) {
                $_SESSION['toast_message'] = 'Access denied: Student does not belong to your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: attendance.php?tab=manual');
                exit;
            }

            // Get student's class and user_id
            $student = $db->fetchRow("SELECT user_id, class_id FROM students WHERE id = ?", [$studentId]);

            $data = [
                'method' => 'manual',
                'user_id' => $student['user_id'],
                'user_type' => 'student',
                'class_id' => $student['class_id'],
                'module_id' => $moduleId,
                'check_in_time' => $date . ' 08:00:00',
                'status' => $status,
                'notes' => $notes
            ];

            if ($db->insert('attendance_logs', $data)) {
                $_SESSION['toast_message'] = 'Attendance recorded successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: attendance.php?tab=manual');
        exit;
    }
    
    // Handle status update
    if ($action === 'update_status' && isset($_POST['log_id'], $_POST['status'])) {
        try {
            $logId = (int)$_POST['log_id'];
            $status = sanitize($_POST['status']);
            $notes = sanitize($_POST['notes'] ?? '');
            
            // Validate log belongs to department student
            $log = $db->fetchRow("
                SELECT al.*, s.class_id, c.department_id
                FROM attendance_logs al
                JOIN students s ON al.user_id = s.user_id
                JOIN classes c ON s.class_id = c.id
                WHERE al.id = ?
            ", [$logId]);
            
            if (!$log || $log['department_id'] != $departmentId) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: attendance.php');
                exit;
            }
            
            $updateData = [
                'status' => $status,
                'notes' => $notes
            ];
            
            if ($db->update('attendance_logs', $updateData, 'id = ?', [$logId])) {
                $_SESSION['toast_message'] = 'Attendance status updated successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: attendance.php');
        exit;
    }
    
    // Handle exam attendance update
    if ($action === 'update_exam_attendance' && isset($_POST['user_id'], $_POST['exam_id'], $_POST['status'])) {
        try {
            $userId = (int)$_POST['user_id'];
            $examId = (int)$_POST['exam_id'];
            $status = sanitize($_POST['status']);
            $notes = sanitize($_POST['notes'] ?? '');
            
            // Validate exam belongs to department
            $exam = $db->fetchRow("
                SELECT e.*, m.department_id
                FROM exams e
                JOIN modules m ON e.module_id = m.id
                WHERE e.id = ? AND m.department_id = ?
            ", [$examId, $departmentId]);
            
            if (!$exam) {
                $_SESSION['toast_message'] = 'Access denied: Exam does not belong to your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: attendance.php?tab=examination');
                exit;
            }
            
            // Check if attendance already exists
            $existing = $db->fetchRow("
                SELECT id FROM attendance_logs
                WHERE user_id = ? AND exam_id = ? AND attendance_type = 'exam'
            ", [$userId, $examId]);
            
            $attendanceRecord = [
                'attendance_type' => 'exam',
                'user_id' => $userId,
                'user_type' => 'student',
                'exam_id' => $examId,
                'module_id' => $exam['module_id'],
                'room_id' => $exam['room_id'],
                'method' => 'manual',
                'status' => $status,
                'check_in_time' => $exam['exam_date'] . ' ' . $exam['start_time'],
                'notes' => $notes
            ];
            
            if ($existing) {
                if ($db->update('attendance_logs', $attendanceRecord, 'id = ?', [$existing['id']])) {
                    $_SESSION['toast_message'] = 'Exam attendance updated successfully';
                    $_SESSION['toast_type'] = 'success';
                }
            } else {
                if ($db->insert('attendance_logs', $attendanceRecord)) {
                    $_SESSION['toast_message'] = 'Exam attendance recorded successfully';
                    $_SESSION['toast_type'] = 'success';
                }
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: attendance.php?tab=examination&exam_id=' . $examId);
        exit;
    }
    
    // Handle bulk exam attendance
    if ($action === 'bulk_exam_attendance' && isset($_POST['exam_id'], $_POST['attendance'])) {
        try {
            $examId = (int)$_POST['exam_id'];
            $attendanceData = $_POST['attendance'];
            $notesData = $_POST['notes'] ?? [];
            
            // Validate exam belongs to department
            $exam = $db->fetchRow("
                SELECT e.*, m.department_id
                FROM exams e
                JOIN modules m ON e.module_id = m.id
                WHERE e.id = ? AND m.department_id = ?
            ", [$examId, $departmentId]);
            
            if (!$exam) {
                $_SESSION['toast_message'] = 'Access denied: Exam does not belong to your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: attendance.php?tab=examination');
                exit;
            }
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($attendanceData as $userId => $status) {
                $userId = (int)$userId;
                
                if (empty($status)) continue;
                
                // Check if attendance already exists
                $existing = $db->fetchRow("
                    SELECT id FROM attendance_logs
                    WHERE user_id = ? AND exam_id = ? AND attendance_type = 'exam'
                ", [$userId, $examId]);
                
                $attendanceRecord = [
                    'attendance_type' => 'exam',
                    'user_id' => $userId,
                    'user_type' => 'student',
                    'exam_id' => $examId,
                    'module_id' => $exam['module_id'],
                    'room_id' => $exam['room_id'],
                    'method' => 'manual',
                    'status' => $status,
                    'check_in_time' => $exam['exam_date'] . ' ' . $exam['start_time'],
                    'notes' => $notesData[$userId] ?? ''
                ];
                
                if ($existing) {
                    if ($db->update('attendance_logs', $attendanceRecord, 'id = ?', [$existing['id']])) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } else {
                    if ($db->insert('attendance_logs', $attendanceRecord)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                }
            }
            
            $message = "Bulk exam attendance recorded: $successCount successful";
            if ($errorCount > 0) {
                $message .= ", $errorCount failed";
            }
            $_SESSION['toast_message'] = $message;
            $_SESSION['toast_type'] = $errorCount > 0 ? 'warning' : 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: attendance.php?tab=examination&exam_id=' . $examId);
        exit;
    }
}

// Load header normally
require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();
?>

<style>
/* Exam Attendance Statistics Grid - Following staff.css patterns */
.exam-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.exam-stats-grid .stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    border-left: 4px solid #28a745;
}

.exam-stats-grid .stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.exam-stats-grid .stat-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #4ef8b7b0, #e8ea54);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 20px;
    color: rgb(0, 0, 0);
    font-size: 1.5rem;
}

.exam-stats-grid .stat-icon.present {
    background: linear-gradient(135deg, #28a745b0, #20c997);
    color: white;
}

.exam-stats-grid .stat-icon.late {
    background: linear-gradient(135deg, #ffc107b0, #ff9800);
    color: white;
}

.exam-stats-grid .stat-icon.absent {
    background: linear-gradient(135deg, #dc3545b0, #c82333);
    color: white;
}

.exam-stats-grid .stat-content h3 {
    margin: 0 0 5px 0;
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
}

.exam-stats-grid .stat-content p {
    margin: 0;
    color: #7f8c8d;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Responsive adjustments for exam stats */
@media (max-width: 768px) {
    .exam-stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
    }
    
    .exam-stats-grid .stat-card {
        padding: 20px;
    }
    
    .exam-stats-grid .stat-icon {
        width: 50px;
        height: 50px;
        font-size: 1.2rem;
        margin-right: 15px;
    }
    
    .exam-stats-grid .stat-content h3 {
        font-size: 1.5rem;
    }
}

@media (max-width: 480px) {
    .exam-stats-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .exam-stats-grid .stat-card {
        padding: 15px;
        flex-direction: column;
        text-align: center;
    }
    
    .exam-stats-grid .stat-icon {
        margin-right: 0;
        margin-bottom: 10px;
    }
}

/* Attendance Action Buttons - Grid Styling following staff.css patterns */
.attendance-actions-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    min-width: 120px;
}

.attendance-action-btn {
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    transition: all 0.3s ease;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.attendance-action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.attendance-action-btn:active {
    transform: translateY(0);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Button specific styling */
.attendance-action-btn.btn-in {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
}

.attendance-action-btn.btn-in:hover {
    background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
}

.attendance-action-btn.btn-out {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
}

.attendance-action-btn.btn-out:hover {
    background: linear-gradient(135deg, #138496 0%, #117a8b 100%);
}

.attendance-action-btn.btn-absent {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    color: white;
}

.attendance-action-btn.btn-absent:hover {
    background: linear-gradient(135deg, #c82333 0%, #bd2130 100%);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .attendance-actions-grid {
        gap: 6px;
        min-width: 100px;
    }
    
    .attendance-action-btn {
        width: 32px;
        height: 32px;
        font-size: 12px;
    }
}

@media (max-width: 480px) {
    .attendance-actions-grid {
        gap: 4px;
        min-width: 90px;
    }
    
    .attendance-action-btn {
        width: 28px;
        height: 28px;
        font-size: 11px;
    }
}
</style>

<?php

// Get filters
$filterDate = $_GET['date'] ?? date('Y-m-d');
$filterClass = $_GET['class_id'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// Build where clause
$whereConditions = ["c.department_id = ?"];
$params = [$departmentId];

if ($filterDate) {
    $whereConditions[] = "DATE(al.check_in_time) = ?";
    $params[] = $filterDate;
}

if ($filterClass) {
    $whereConditions[] = "al.class_id = ?";
    $params[] = (int)$filterClass;
}

if ($filterStatus) {
    $whereConditions[] = "al.status = ?";
    $params[] = $filterStatus;
}

$whereClause = implode(' AND ', $whereConditions);

// Get attendance data
$attendanceData = [];
$stats = [];
$classes = [];
$students = [];
$modules = [];

try {
    $attendanceData = $db->fetchAll("
        SELECT al.*, 
               CONCAT(u.first_name, ' ', u.last_name) as student_name,
               s.registration_number,
               c.name as class_name,
               m.name as module_name,
               m.code as module_code,
               CASE 
                   WHEN al.check_in_time IS NOT NULL AND al.check_out_time IS NOT NULL THEN 
                       TIMESTAMPDIFF(MINUTE, al.check_in_time, al.check_out_time)
                   ELSE NULL
               END as duration_minutes
        FROM attendance_logs al
        JOIN students s ON al.user_id = s.user_id
        JOIN users u ON s.user_id = u.id
        LEFT JOIN classes c ON al.class_id = c.id
        LEFT JOIN modules m ON al.module_id = m.id
        WHERE $whereClause
        ORDER BY al.check_in_time DESC
        LIMIT 500
    ", $params);

    // Get statistics using raw SQL queries
    $statsParams = [$departmentId, $filterDate];
    $totalResult = $db->fetchRow("
        SELECT COUNT(*) as count
        FROM attendance_logs al
        JOIN students s ON al.user_id = s.user_id
        JOIN classes c ON s.class_id = c.id
        WHERE c.department_id = ? AND DATE(al.check_in_time) = ?
    ", $statsParams);
    
    $presentResult = $db->fetchRow("
        SELECT COUNT(*) as count
        FROM attendance_logs al
        JOIN students s ON al.user_id = s.user_id
        JOIN classes c ON s.class_id = c.id
        WHERE c.department_id = ? AND DATE(al.check_in_time) = ? AND al.status = 'present'
    ", $statsParams);
    
    $lateResult = $db->fetchRow("
        SELECT COUNT(*) as count
        FROM attendance_logs al
        JOIN students s ON al.user_id = s.user_id
        JOIN classes c ON s.class_id = c.id
        WHERE c.department_id = ? AND DATE(al.check_in_time) = ? AND al.status = 'late'
    ", $statsParams);
    
    $absentResult = $db->fetchRow("
        SELECT COUNT(*) as count
        FROM attendance_logs al
        JOIN students s ON al.user_id = s.user_id
        JOIN classes c ON s.class_id = c.id
        WHERE c.department_id = ? AND DATE(al.check_in_time) = ? AND al.status = 'absent'
    ", $statsParams);
    
    $stats = [
        'total' => $totalResult['count'] ?? 0,
        'present' => $presentResult['count'] ?? 0,
        'late' => $lateResult['count'] ?? 0,
        'absent' => $absentResult['count'] ?? 0,
        'date' => $filterDate
    ];

    // Get classes for filters
    $classes = $db->fetchAll("
        SELECT id, name, code
        FROM classes
        WHERE department_id = ?
        ORDER BY name
    ", [$departmentId]);

    // Get students for manual entry
    $students = $db->fetchAll("
        SELECT s.id, CONCAT(u.first_name, ' ', u.last_name) as name, s.registration_number, c.name as class_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        JOIN classes c ON s.class_id = c.id
        WHERE c.department_id = ? AND u.status = 'active'
        ORDER BY u.first_name, u.last_name
    ", [$departmentId]);

    // Get modules for manual entry
    $modules = $db->fetchAll("
        SELECT id, name, code
        FROM modules
        WHERE department_id = ? AND status = 'active'
        ORDER BY name
    ", [$departmentId]);
} catch (Exception $e) {
    $stats = ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'date' => $filterDate];
}
?>

<?php
$metricCards = [
    ['label' => 'Total Records', 'value' => $stats['total'], 'icon' => 'fas fa-clipboard-list', 'sub' => date('M d, Y', strtotime($stats['date']))],
    ['label' => 'Present', 'value' => $stats['present'], 'icon' => 'fas fa-check-circle', 'sub' => ($stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100, 1) : 0) . '%'],
    ['label' => 'Late', 'value' => $stats['late'], 'icon' => 'fas fa-clock', 'sub' => ($stats['total'] > 0 ? round(($stats['late'] / $stats['total']) * 100, 1) : 0) . '%'],
    ['label' => 'Absent', 'value' => $stats['absent'], 'icon' => 'fas fa-times-circle', 'sub' => ($stats['total'] > 0 ? round(($stats['absent'] / $stats['total']) * 100, 1) : 0) . '%']
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($metricCards as $metric): ?>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo number_format($metric['value']); ?></h3>
                        <h6 class="mb-0"><?php echo strtoupper($metric['label']); ?></h6>
                        <?php if (!empty($metric['sub'])): ?>
                        <small class="text-muted"><?php echo htmlspecialchars($metric['sub']); ?></small>
                        <?php endif; ?>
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

<!-- Tab Navigation -->
<div class="attendance-page">
<ul class="nav nav-tabs" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tab === 'view' ? 'active' : ''; ?>"
           href="attendance.php?tab=view" role="tab">
            <i class="fas fa-list"></i> View Attendance
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tab === 'manual' ? 'active' : ''; ?>"
           href="attendance.php?tab=manual" role="tab">
            <i class="fas fa-edit"></i> Manual Entry
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tab === 'examination' ? 'active' : ''; ?>"
           href="attendance.php?tab=examination" role="tab">
            <i class="fas fa-graduation-cap"></i> Examination Attendance
        </a>
    </li>
</ul>

<!-- Tab Content -->
<div class="tab-content">
    <!-- Examination Attendance Tab -->
    <div class="tab-pane fade <?php echo $tab === 'examination' ? 'show active' : ''; ?>" id="examination-tab">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-graduation-cap"></i> Examination Attendance Management
                </h5>
            </div>
            <div class="card-body">
                <!-- Exam Selection Form -->
                <form method="GET" class="row g-3 mb-4">
                    <input type="hidden" name="tab" value="examination">
                    <div class="col-md-4">
                        <label for="exam_date" class="form-label">Exam Date</label>
                        <input type="date" class="form-control" id="exam_date" name="exam_date"
                               value="<?php echo htmlspecialchars($_GET['exam_date'] ?? date('Y-m-d')); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="exam_class_id" class="form-label">Class</label>
                        <select class="form-control" id="exam_class_id" name="exam_class_id" onchange="loadExams()">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo ($_GET['exam_class_id'] ?? '') == $class['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="exam_id" class="form-label">Exam</label>
                        <select class="form-control" id="exam_id" name="exam_id">
                            <option value="">Select Exam</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-search"></i> Load Exam Attendance
                        </button>
                        <button type="button" class="btn btn-primary ms-2" onclick="showExamAttendanceForm()" id="markAttendanceBtn" style="display:none;">
                            <i class="fas fa-check"></i> Mark Attendance
                        </button>
                    </div>
                </form>

                <!-- Exam Attendance List -->
                <div id="examAttendanceList">
                    <?php if (isset($_GET['exam_id']) && !empty($_GET['exam_id'])): ?>
                        <?php
                        $examId = (int)$_GET['exam_id'];
                        $examData = $db->fetchRow("
                            SELECT e.*, m.name as module_name, m.code as module_code, 
                                   c.name as class_name, r.name as room_name
                            FROM exams e
                            LEFT JOIN modules m ON e.module_id = m.id
                            LEFT JOIN classes c ON e.module_id IN (SELECT module_id FROM class_modules WHERE class_id = c.id)
                            LEFT JOIN rooms r ON e.room_id = r.id
                            WHERE e.id = ? AND e.module_id IN (
                                SELECT id FROM modules WHERE department_id = ?
                            )
                        ", [$examId, $departmentId]);
                        
                        if ($examData):
                            // Get class ID from module assignments
                            $classInfo = $db->fetchRow("
                                SELECT cm.class_id, c.name as class_name
                                FROM class_modules cm
                                JOIN classes c ON cm.class_id = c.id
                                WHERE cm.module_id = ? AND c.department_id = ?
                                LIMIT 1
                            ", [$examData['module_id'], $departmentId]);
                            
                            $examStudents = $db->fetchAll("
                                SELECT s.id, s.user_id, CONCAT(u.first_name, ' ', u.last_name) as student_name,
                                       s.registration_number, al.status as attendance_status,
                                       al.check_in_time, al.check_out_time, al.notes
                                FROM students s
                                JOIN users u ON s.user_id = u.id
                                JOIN classes c ON s.class_id = c.id
                                LEFT JOIN attendance_logs al ON s.user_id = al.user_id 
                                    AND al.exam_id = ? AND al.attendance_type = 'exam'
                                WHERE c.department_id = ? AND s.class_id = ?
                                ORDER BY u.first_name, u.last_name
                            ", [$examId, $departmentId, $classInfo['class_id'] ?? 0]);
                            
                            $examStats = [
                                'total' => count($examStudents),
                                'present' => 0,
                                'absent' => 0,
                                'late' => 0
                            ];
                            
                            foreach ($examStudents as $student) {
                                if ($student['attendance_status'] === 'present') $examStats['present']++;
                                elseif ($student['attendance_status'] === 'absent') $examStats['absent']++;
                                elseif ($student['attendance_status'] === 'late') $examStats['late']++;
                            }
                        ?>
                        <div class="alert alert-info mb-3">
                            <h6 class="mb-2"><i class="fas fa-info-circle"></i> Exam Details</h6>
                            <div class="row">
                                <div class="col-md-3"><strong>Module:</strong> <?php echo htmlspecialchars($examData['module_code'] . ' - ' . $examData['module_name']); ?></div>
                                <div class="col-md-3"><strong>Date:</strong> <?php echo date('d M Y', strtotime($examData['exam_date'])); ?></div>
                                <div class="col-md-3"><strong>Time:</strong> <?php echo date('H:i', strtotime($examData['start_time'])); ?></div>
                                <div class="col-md-3"><strong>Room:</strong> <?php echo htmlspecialchars($examData['room_name'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-12"><strong>Class:</strong> <?php echo htmlspecialchars($classInfo['class_name'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                        
                        <!-- Exam Attendance Statistics Grid -->
                        <div class="exam-stats-grid mb-4">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $examStats['total']; ?></h3>
                                    <p>Total Students</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon present">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $examStats['present']; ?></h3>
                                    <p>Present</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon late">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $examStats['late']; ?></h3>
                                    <p>Late</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon absent">
                                    <i class="fas fa-times-circle"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $examStats['absent']; ?></h3>
                                    <p>Absent</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Reg. Number</th>
                                        <th>Status</th>
                                        <th>Check In Time</th>
                                        <th>Check Out Time</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($examStudents as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                        <td><code><?php echo htmlspecialchars($student['registration_number']); ?></code></td>
                                        <td>
                                            <?php if ($student['attendance_status']): ?>
                                                <?php
                                                $statusClass = [
                                                    'present' => 'success',
                                                    'late' => 'warning',
                                                    'absent' => 'danger'
                                                ];
                                                $class = $statusClass[$student['attendance_status']] ?? 'secondary';
                                                $timeText = '';
                                                if ($student['check_in_time']) {
                                                    $timeText = ' (' . date('H:i', strtotime($student['check_in_time'])) . ')';
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $class; ?>">
                                                    <?php echo ucfirst($student['attendance_status']) . $timeText; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Not Marked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $student['check_in_time'] ? date('H:i', strtotime($student['check_in_time'])) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php echo $student['check_out_time'] ? date('H:i', strtotime($student['check_out_time'])) : '-'; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['notes'] ?? '-'); ?></td>
                                        <td>
                                            <div class="attendance-actions-grid">
                                                <button type="button" class="attendance-action-btn btn-in" 
                                                        title="Mark In (Present/Late)"
                                                        onclick="markExamStudentIn(<?php echo $student['user_id']; ?>, '<?php echo htmlspecialchars($student['student_name']); ?>', <?php echo $_GET['exam_id']; ?>)">
                                                    <i class="fas fa-sign-in-alt"></i>
                                                </button>
                                                <button type="button" class="attendance-action-btn btn-out" 
                                                        title="Mark Out (Check-out)"
                                                        onclick="markExamStudentOut(<?php echo $student['user_id']; ?>, '<?php echo htmlspecialchars($student['student_name']); ?>', <?php echo $_GET['exam_id']; ?>)">
                                                    <i class="fas fa-sign-out-alt"></i>
                                                </button>
                                                <button type="button" class="attendance-action-btn btn-absent" 
                                                        title="Mark Absent"
                                                        onclick="markExamStudentAbsent(<?php echo $student['user_id']; ?>, '<?php echo htmlspecialchars($student['student_name']); ?>', <?php echo $_GET['exam_id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            <input type="hidden" id="exam_check_in_<?php echo $student['user_id']; ?>" value="<?php echo $student['check_in_time'] ? date('H:i:s', strtotime($student['check_in_time'])) : ''; ?>">
                                            <input type="hidden" id="exam_check_out_<?php echo $student['user_id']; ?>" value="<?php echo $student['check_out_time'] ? date('H:i:s', strtotime($student['check_out_time'])) : ''; ?>">
                                            <input type="hidden" id="exam_status_<?php echo $student['user_id']; ?>" value="<?php echo $student['attendance_status'] ?? ''; ?>">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> Exam not found or you don't have permission to view it.
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle"></i> Please select an exam to view and manage attendance.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Update Exam Attendance Modal -->
<div class="modal fade" id="updateExamAttendanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Exam Attendance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="attendance.php?action=update_exam_attendance">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="exam_user_id">
                    <input type="hidden" name="exam_id" id="exam_id_hidden">
                    <p>Student: <strong id="exam_student_name"></strong></p>
                    <div class="mb-3">
                        <label for="exam_attendance_status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-control" id="exam_attendance_status" name="status" required>
                            <option value="">Select Status</option>
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="absent">Absent</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="exam_notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="exam_notes" name="notes" rows="3" 
                                  placeholder="Optional notes about exam attendance"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Attendance</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Exam Attendance Modal -->
<div class="modal fade" id="bulkExamAttendanceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mark Bulk Exam Attendance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="attendance.php?action=bulk_exam_attendance">
                <input type="hidden" name="exam_id" id="bulk_exam_id">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Click the action buttons to mark attendance. Status is automatically calculated based on the exam time and attendance settings.
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="35%">Student Name</th>
                                    <th width="15%">Status</th>
                                    <th width="30%">Actions</th>
                                    <th width="15%">Notes</th>
                                </tr>
                            </thead>
                            <tbody id="bulkExamStudentsList">
                                <!-- Students will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Save Attendance
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tab Content -->
<div class="tab-content">
    <!-- View Attendance Tab -->
    <div class="tab-pane fade <?php echo $tab === 'view' ? 'show active' : ''; ?>" id="view-tab">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> Attendance Records - <?php echo htmlspecialchars($departmentData['name']); ?>
                </h5>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="GET" class="row g-3 mb-3">
                    <input type="hidden" name="tab" value="view">
                    <div class="col-md-3">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date"
                               value="<?php echo htmlspecialchars($filterDate); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo $filterClass == $class['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-control" id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="present" <?php echo $filterStatus === 'present' ? 'selected' : ''; ?>>Present</option>
                            <option value="late" <?php echo $filterStatus === 'late' ? 'selected' : ''; ?>>Late</option>
                            <option value="absent" <?php echo $filterStatus === 'absent' ? 'selected' : ''; ?>>Absent</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>

                <!-- Attendance Table -->
                <?php if (empty($attendanceData)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No attendance records found for the selected filters.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Reg. Number</th>
                                <th>Class</th>
                                <th>Module</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Method</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendanceData as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['class_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($record['module_code']): ?>
                                    <strong><?php echo htmlspecialchars($record['module_code']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($record['module_name']); ?></small>
                                    <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : 'N/A'; ?></td>
                                <td><?php echo $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : 'N/A'; ?></td>
                                <td>
                                    <?php if ($record['duration_minutes']): ?>
                                    <?php echo floor($record['duration_minutes'] / 60) . 'h ' . ($record['duration_minutes'] % 60) . 'm'; ?>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'present' => 'success',
                                        'late' => 'warning',
                                        'absent' => 'danger',
                                        'partial' => 'info'
                                    ];
                                    $class = $statusClass[$record['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $class; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $method = strtolower($record['method'] ?? 'manual');
                                    $methodIcons = [
                                        'manual' => ['icon' => 'fa-keyboard', 'label' => 'Manual', 'badge' => 'primary'],
                                        'rfid' => ['icon' => 'fa-id-card', 'label' => 'RFID', 'badge' => 'success'],
                                        'fingerprint' => ['icon' => 'fa-fingerprint', 'label' => 'Fingerprint', 'badge' => 'info'],
                                        'qr code' => ['icon' => 'fa-qrcode', 'label' => 'QR Code', 'badge' => 'warning'],
                                    ];
                                    
                                    $methodInfo = $methodIcons[$method] ?? ['icon' => 'fa-question', 'label' => ucfirst($method), 'badge' => 'secondary'];
                                    ?>
                                    <span class="badge bg-<?php echo $methodInfo['badge']; ?>" title="<?php echo $methodInfo['label']; ?>">
                                        <i class="fas <?php echo $methodInfo['icon']; ?>"></i> <?php echo $methodInfo['label']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary"
                                            onclick="showUpdateModal(<?php echo $record['id']; ?>, '<?php echo htmlspecialchars($record['student_name']); ?>', '<?php echo $record['status']; ?>')"
                                            title="Update Status">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Manual Entry Tab -->
    <div class="tab-pane fade <?php echo $tab === 'manual' ? 'show active' : ''; ?>" id="manual-tab">
        <div class="row">
            <!-- Bulk Class Attendance -->
            <div class="col-md-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-users"></i> Bulk Class Attendance
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="attendance.php?action=bulk_attendance" id="bulkAttendanceForm">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="bulk_class_id" class="form-label">Select Class <span class="text-danger">*</span></label>
                                    <select class="form-control" id="bulk_class_id" name="class_id" required onchange="loadClassModules(this.value); loadClassStudents(this.value)">
                                        <option value="">-- Select Class --</option>
                                        <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo $class['id']; ?>">
                                            <?php echo htmlspecialchars($class['name'] . ' (' . $class['code'] . ')'); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="bulk_module_id" class="form-label">Select Module <span class="text-danger">*</span></label>
                                    <select class="form-control" id="bulk_module_id" name="module_id" required onchange="loadClassStudents(document.getElementById('bulk_class_id').value)">
                                        <option value="">-- Select Class First --</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="attendance_date" class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="attendance_date" name="attendance_date"
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>

                            <div id="studentsListContainer" style="display: none;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0">Mark Attendance for Students:</h6>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-success" onclick="markAllPresent()">
                                            <i class="fas fa-check"></i> All In
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" onclick="markAllAbsent()">
                                            <i class="fas fa-times"></i> All Absent
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="resetAllStatus()">
                                            <i class="fas fa-redo"></i> Clear All
                                        </button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover" id="studentsTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="2%">#</th>
                                                <th width="8%">Photo</th>
                                                <th width="18%">Student Name</th>
                                                <th width="12%">Reg. Number</th>
                                                <th width="25%">Assigned Modules</th>
                                                <th width="12%">Status</th>
                                                <th width="23%">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="studentsList">
                                            <!-- Students will be loaded here via AJAX -->
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save"></i> Save Bulk Attendance
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-lg" onclick="resetForm()">
                                        <i class="fas fa-redo"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Individual Student Attendance -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-edit"></i> Individual Student Attendance
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="attendance.php?action=manual">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="student_id" class="form-label">Student <span class="text-danger">*</span></label>
                                    <select class="form-control" id="student_id" name="student_id" required>
                                        <option value="">-- Select Student --</option>
                                        <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo htmlspecialchars($student['name'] . ' (' . $student['registration_number'] . ') - ' . $student['class_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date" name="date"
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="module_id" class="form-label">Module (Optional)</label>
                                    <select class="form-control" id="module_id" name="module_id">
                                        <option value="">-- Select Module --</option>
                                        <?php foreach ($modules as $module): ?>
                                        <option value="<?php echo $module['id']; ?>">
                                            <?php echo htmlspecialchars($module['code'] . ' - ' . $module['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="present">Present</option>
                                        <option value="late">Late</option>
                                        <option value="absent">Absent</option>
                                    </select>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"
                                              placeholder="Optional notes about this attendance record"></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Record Attendance
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Attendance Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="attendance.php?action=update_status">
                <div class="modal-body">
                    <input type="hidden" name="log_id" id="updateLogId">
                    <p>Student: <strong id="updateStudentName"></strong></p>
                    <div class="mb-3">
                        <label for="updateStatus" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-control" id="updateStatus" name="status" required>
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="absent">Absent</option>
                            <option value="partial">Partial</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="updateNotes" class="form-label">Notes</label>
                        <textarea class="form-control" id="updateNotes" name="notes" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Ensure modals are visible and closable */
.modal {
    z-index: 1060 !important;
}
.modal-backdrop {
    z-index: 1050 !important;
}

/* Prevent table shaking during load */
#studentsListContainer {
    transition: opacity 0.2s ease-in-out;
    min-height: 100px; /* Reserve space to prevent layout shift */
}

#studentsListContainer[style*="display: none"] {
    opacity: 0;
    min-height: 0;
}

#studentsListContainer:not([style*="display: none"]) {
    opacity: 1;
}

/* Smooth table transitions */
#studentsTable tbody {
    transition: opacity 0.15s ease-in-out;
}

#studentsTable tbody.loading {
    opacity: 0.6;
}

/* Prevent image loading from causing layout shift */
#studentsTable img {
    display: block;
    background-color: #f0f0f0;
    min-width: 50px;
    min-height: 50px;
}
</style>

<script>
// Global unhandled promise rejection handler
window.addEventListener('unhandledrejection', function(event) {
    console.warn('Unhandled promise rejection caught:', event.reason);
    // Prevent the default browser error handling
    event.preventDefault();
    // Log the error for debugging but don't show to user if it's already handled
    if (event.reason && typeof event.reason === 'object') {
        // Check if it's a known error type that we want to suppress
        if (event.reason.code === 403 && event.reason.httpStatus === 200) {
            // This appears to be a false positive from an interceptor
            console.debug('Suppressed false positive 403 error:', event.reason);
            return;
        }
    }
});

// Modal instance
var updateStatusModal = null;

// Initialize modal on page load
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('updateStatusModal');

    if (modalEl && typeof bootstrap !== 'undefined') {
        updateStatusModal = new bootstrap.Modal(modalEl);
    }

    // Reset form when modal is hidden
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function() {
            // Reset the form
            const form = modalEl.querySelector('form');
            if (form) {
                form.reset();
            }
        });
    }

    // Initialize DataTable
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('#attendanceTable').DataTable({
            order: [[4, 'desc']],
            pageLength: 25
        });
    }

    // Listen for module change and reload students
    $('#bulk_module_id').on('change', function() {
        const classId = document.getElementById('bulk_class_id').value;
        if (classId) {
            loadClassStudents(classId);
        }
    });
});

function showUpdateModal(logId, studentName, currentStatus) {
    document.getElementById('updateLogId').value = logId;
    document.getElementById('updateStudentName').textContent = studentName;
    document.getElementById('updateStatus').value = currentStatus;
    document.getElementById('updateNotes').value = '';

    var modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    modal.show();
}

function loadClassModules(classId) {
    const moduleSelect = document.getElementById('bulk_module_id');
    
    console.log('Loading modules for class:', classId);
    
    if (!classId) {
        moduleSelect.innerHTML = '<option value="">-- Select Class First --</option>';
        // Hide students container when class is cleared
        const container = document.getElementById('studentsListContainer');
        if (container) {
            container.style.display = 'none';
        }
        return;
    }
    
    // Show loading
    moduleSelect.innerHTML = '<option value="">Loading modules...</option>';
    
    // Fetch modules for this class
    fetch('../../api/get-class-modules.php?class_id=' + classId)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Modules data:', data);
            if (data.success && data.modules && data.modules.length > 0) {
                let html = '<option value="">-- Select Module --</option>';
                data.modules.forEach(module => {
                    html += `<option value="${module.id}">${module.code} - ${module.name}</option>`;
                });
                moduleSelect.innerHTML = html;
                console.log('Modules loaded successfully');
            } else {
                console.log('No modules found');
                moduleSelect.innerHTML = '<option value="">No modules found for this class</option>';
            }
        })
        .catch(error => {
            console.error('Error loading modules:', error);
            moduleSelect.innerHTML = '<option value="">Error loading modules</option>';
        })
        .finally(() => {
            // Ensure promise is always resolved
            return Promise.resolve();
        });
}

function loadClassStudents(classId) {
    const container = document.getElementById('studentsListContainer');
    const studentsList = document.getElementById('studentsList');
    const moduleId = document.getElementById('bulk_module_id').value;

    if (!classId) {
        if (container) {
            container.style.display = 'none';
        }
        if (studentsList) {
            studentsList.innerHTML = '';
        }
        return;
    }
    
    // Require module selection
    if (!moduleId) {
        if (container) {
            container.style.display = 'none';
        }
        return;
    }

    // Show loading state first (before showing container to prevent shake)
    if (studentsList) {
        studentsList.classList.add('loading');
        studentsList.innerHTML = '<tr><td colspan="7" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading students...</td></tr>';
    }
    
    // Show container smoothly - use requestAnimationFrame to prevent layout shift
    if (container) {
        // If container is hidden, show it first
        if (container.style.display === 'none' || !container.style.display) {
            container.style.display = 'block';
            // Use requestAnimationFrame to ensure smooth transition
            requestAnimationFrame(() => {
                container.style.opacity = '1';
            });
        }
    }

    // Build URL with module parameter and date
    let url = 'ajax/get_class_students.php?class_id=' + classId;
    if (moduleId) {
        url += '&module_id=' + moduleId;
    }
    const attendanceDate = document.getElementById('attendance_date').value;
    if (attendanceDate) {
        url += '&attendance_date=' + attendanceDate;
    }

    // Fetch students via AJAX
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Remove loading class
            if (studentsList) {
                studentsList.classList.remove('loading');
            }
            
            if (data.success && data.students && data.students.length > 0) {
                let html = '';
                data.students.forEach((student, index) => {
                    // Build modules list based on selection
                    let modulesHtml = '';
                    if (moduleId) {
                        // If module is selected, show only selected module
                        const selectedModule = data.students[index].modules.find(m => m.id == moduleId);
                        if (selectedModule) {
                            modulesHtml = `<span class="badge bg-primary">${selectedModule.code} - ${selectedModule.name}</span>`;
                        } else if (student.modules && student.modules.length > 0) {
                            modulesHtml = student.modules.map(m => 
                                `<span class="badge bg-secondary me-1">${m.code}</span>`
                            ).join('');
                        } else {
                            modulesHtml = '<span class="text-muted text-small">Not assigned to selected module</span>';
                        }
                    } else {
                        // If no module selected, show all modules
                        if (student.modules && student.modules.length > 0) {
                            modulesHtml = student.modules.map(m => 
                                `<span class="badge bg-secondary me-1">${m.code}</span>`
                            ).join('');
                        } else {
                            modulesHtml = '<span class="text-muted">No modules assigned</span>';
                        }
                    }
                    
                    // Get student photo with fallback
                    // Photo path is stored as 'uploads/profiles/filename.jpg' in database
                    let photoUrl = '../../assets/images/default-avatar.png';
                    if (student.photo && student.photo.trim() !== '') {
                        // If path already includes 'uploads/', use it as-is, otherwise prepend path
                        if (student.photo.startsWith('uploads/')) {
                            photoUrl = '../../' + student.photo;
                        } else if (student.photo.startsWith('/')) {
                            photoUrl = student.photo;
                        } else {
                            photoUrl = '../../uploads/profiles/' + student.photo;
                        }
                    }
                    
                    html += `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td class="text-center">
                                <img src="${photoUrl}" alt="${student.name}" 
                                     class="img-fluid rounded-circle" style="width: 50px; height: 50px; object-fit: cover;" 
                                     onerror="this.src='../../assets/images/default-avatar.png'">
                            </td>
                            <td>
                                <strong>${student.name}</strong>
                            </td>
                            <td>
                                <code>${student.registration_number}</code>
                            </td>
                            <td>
                                <small>${modulesHtml}</small>
                            </td>
                            <td>
                                <span class="badge status-badge-${student.id} ${getManualStatusBadgeClass(student.attendance_status)}">${getManualStatusText(student.attendance_status, student.check_in_time, student.check_out_time)}</span>
                            </td>
                            <td>
                                <div class="attendance-actions-grid">
                                    <button type="button" class="attendance-action-btn btn-in" 
                                            title="Mark In (Present/Late)"
                                            onclick="markStudentIn(${student.id}, '${student.name.replace(/'/g, "\\'")}')">
                                        <i class="fas fa-sign-in-alt"></i>
                                    </button>
                                    <button type="button" class="attendance-action-btn btn-out" 
                                            title="Mark Out (Check-out)"
                                            onclick="markStudentOut(${student.id}, '${student.name.replace(/'/g, "\\'")}')">
                                        <i class="fas fa-sign-out-alt"></i>
                                    </button>
                                    <button type="button" class="attendance-action-btn btn-absent" 
                                            title="Mark Absent"
                                            onclick="markStudentAbsent(${student.id}, '${student.name.replace(/'/g, "\\'")}')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <input type="hidden" id="time_in_${student.id}" name="time_in[${student.id}]" value="${student.check_in_time || ''}">
                                <input type="hidden" id="time_out_${student.id}" name="time_out[${student.id}]" value="${student.check_out_time || ''}">
                                <input type="hidden" id="status_${student.id}" name="attendance[${student.id}]" value="${student.attendance_status || ''}">
                            </td>
                        </tr>
                    `;
                });
                if (studentsList) {
                    studentsList.innerHTML = html;
                }
            } else if (data.success) {
                if (studentsList) {
                    studentsList.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No students found in this class for selected module</td></tr>';
                }
            } else {
                const errorMsg = data.error || 'Unknown error loading students';
                if (studentsList) {
                    studentsList.innerHTML = '<tr><td colspan="7" class="text-center text-danger"><strong>Error:</strong> ' + errorMsg + '</td></tr>';
                }
                console.error('API Error:', data.error);
            }
        })
        .catch(error => {
            console.error('Fetch Error:', error);
            try {
                if (studentsList) {
                    studentsList.innerHTML = '<tr><td colspan="7" class="text-center text-danger"><strong>Error:</strong> ' + (error.message || 'Unknown error') + '</td></tr>';
                }
            } catch (domError) {
                console.error('Error updating DOM:', domError);
            }
        })
        .finally(() => {
            // Ensure promise is always resolved
            return Promise.resolve();
        });
}

function getManualStatusBadgeClass(status) {
    if (!status) {
        return 'bg-secondary';
    }
    
    switch(status) {
        case 'present':
            return 'bg-success';
        case 'late':
            return 'bg-warning';
        case 'absent':
            return 'bg-danger';
        case 'out':
            return 'bg-info';
        default:
            return 'bg-secondary';
    }
}

function getManualStatusText(status, checkInTime, checkOutTime) {
    if (!status) {
        return 'Not Marked';
    }
    
    if (status === 'out' && checkOutTime) {
        return 'Out (' + checkOutTime + ')';
    }
    
    if (status === 'present' && checkInTime) {
        return 'Present (' + checkInTime + ')';
    }
    
    if (status === 'late' && checkInTime) {
        return 'Late (' + checkInTime + ')';
    }
    
    if (status === 'absent') {
        return 'Absent';
    }
    
    return status;
}

function markStudentIn(studentId, studentName) {
    const now = new Date();
    const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0') + ':' +
                      now.getSeconds().toString().padStart(2, '0');
    
    // Get attendance settings and determine status
    fetch('ajax/get_attendance_settings.php')
        .then(response => response.json())
        .then(settingsData => {
            if (settingsData.success) {
                // Get class start time (assuming 8:00 AM for now)
                const classStartTime = new Date(now);
                classStartTime.setHours(8, 0, 0);
                
                // Calculate status based on attendance settings
                const status = calculateManualAttendanceStatus(now, classStartTime, settingsData.settings);
                
                // Update hidden fields
                document.getElementById('time_in_' + studentId).value = timeString;
                document.getElementById('status_' + studentId).value = status;
                
                // Update status badge
                updateManualStudentStatusBadge(studentId, status, timeString);
                
                // Save to database
                saveManualAttendance(studentId, status, timeString, null);
                
                console.log(`${studentName} marked as ${status} at ${timeString}`);
            } else {
                console.error('Error loading attendance settings');
            }
        })
        .catch(error => {
            console.error('Error loading attendance settings:', error);
        });
}

function markStudentOut(studentId, studentName) {
    const now = new Date();
    const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0') + ':' +
                      now.getSeconds().toString().padStart(2, '0');
    
    // Update hidden field
    document.getElementById('time_out_' + studentId).value = timeString;
    
    // Update badge to show "Out"
    updateManualStudentStatusBadge(studentId, 'out', 'Out at ' + timeString);
    
    // Save to database
    const currentStatus = document.getElementById('status_' + studentId).value;
    const checkInTime = document.getElementById('time_in_' + studentId).value;
    saveManualAttendance(studentId, currentStatus, checkInTime, timeString);
    
    console.log(`${studentName} marked as out at ${timeString}`);
}

function markStudentAbsent(studentId, studentName) {
    // Update hidden fields
    document.getElementById('status_' + studentId).value = 'absent';
    document.getElementById('time_in_' + studentId).value = '';
    document.getElementById('time_out_' + studentId).value = '';
    
    // Update badge
    updateManualStudentStatusBadge(studentId, 'absent', 'Absent');
    
    // Save to database
    saveManualAttendance(studentId, 'absent', null, null);
    
    console.log(`${studentName} marked as absent`);
}

function calculateManualAttendanceStatus(currentTime, startTime, settings) {
    const classSettings = settings.class;
    
    // Convert to minutes for comparison
    const startDiffMinutes = (currentTime - startTime) / (1000 * 60);
    
    // Present window: before start time - present_before to after start time + present_after
    const presentWindowStart = new Date(startTime.getTime() - classSettings.present_before_minutes * 60000);
    const presentWindowEnd = new Date(startTime.getTime() + classSettings.present_after_minutes * 60000);
    
    if (currentTime >= presentWindowStart && currentTime <= presentWindowEnd) {
        return 'present';
    }
    
    // Late window: after present window ends but before end time
    const lateWindowStart = new Date(startTime.getTime() + classSettings.late_start_minutes * 60000);
    
    if (currentTime >= lateWindowStart) {
        return 'late';
    }
    
    // If before present window starts, still consider as present (early arrival)
    if (currentTime < presentWindowStart) {
        return 'present';
    }
    
    return 'present'; // Default fallback
}

function updateManualStudentStatusBadge(studentId, status, label) {
    const badge = document.querySelector('.status-badge-' + studentId);
    if (badge) {
        switch(status) {
            case 'present':
                badge.className = 'badge bg-success status-badge-' + studentId;
                badge.textContent = 'Present (' + label + ')';
                break;
            case 'late':
                badge.className = 'badge bg-warning status-badge-' + studentId;
                badge.textContent = 'Late (' + label + ')';
                break;
            case 'absent':
                badge.className = 'badge bg-danger status-badge-' + studentId;
                badge.textContent = label;
                break;
            case 'out':
                badge.className = 'badge bg-info status-badge-' + studentId;
                badge.textContent = label;
                break;
            default:
                badge.className = 'badge bg-secondary status-badge-' + studentId;
                badge.textContent = label;
        }
    }
}

function saveManualAttendance(studentId, status, checkInTime, checkOutTime) {
    const classId = document.getElementById('bulk_class_id').value;
    const moduleId = document.getElementById('bulk_module_id').value;
    const attendanceDate = document.getElementById('attendance_date').value;
    
    const formData = new FormData();
    formData.append('student_id', studentId);
    formData.append('class_id', classId);
    formData.append('module_id', moduleId || '');
    formData.append('attendance_date', attendanceDate);
    formData.append('status', status);
    formData.append('check_in_time', checkInTime || '');
    formData.append('check_out_time', checkOutTime || '');
    formData.append('method', 'manual');
    
    fetch('ajax/save_manual_attendance.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            console.error('Error saving attendance:', data.error);
        }
    })
    .catch(error => {
        console.error('Error saving attendance:', error);
    });
}

function updateStudentStatusBadge(studentId, status, label) {
    const badge = document.querySelector('.status-badge-' + studentId);
    if (badge) {
        switch(status) {
            case 'present':
                badge.className = 'badge bg-success status-badge-' + studentId;
                badge.textContent = 'Present (' + label + ')';
                break;
            case 'late':
                badge.className = 'badge bg-warning status-badge-' + studentId;
                badge.textContent = 'Late (' + label + ')';
                break;
            case 'absent':
                badge.className = 'badge bg-danger status-badge-' + studentId;
                badge.textContent = label;
                break;
            case 'out':
                badge.className = 'badge bg-info status-badge-' + studentId;
                badge.textContent = label;
                break;
        }
    }
}

function markAllPresent() {
    const now = new Date();
    const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0');
    const classStartTime = new Date(now);
    classStartTime.setHours(8, 0, 0);
    
    const inputs = document.querySelectorAll('input[name^="attendance"]');
    inputs.forEach(input => {
        const studentId = input.name.match(/\[(\d+)\]/)[1];
        let status = 'present';
        if (now > classStartTime) {
            status = 'late';
        }
        document.getElementById('status_' + studentId).value = status;
        document.getElementById('time_in_' + studentId).value = timeString;
        updateStudentStatusBadge(studentId, status, timeString);
    });
}

function markAllAbsent() {
    const inputs = document.querySelectorAll('input[name^="attendance"]');
    inputs.forEach(input => {
        const studentId = input.name.match(/\[(\d+)\]/)[1];
        document.getElementById('status_' + studentId).value = 'absent';
        document.getElementById('time_in_' + studentId).value = '';
        document.getElementById('time_out_' + studentId).value = '';
        updateStudentStatusBadge(studentId, 'absent', 'Absent');
    });
}

function resetAllStatus() {
    const inputs = document.querySelectorAll('input[name^="attendance"]');
    inputs.forEach(input => {
        const studentId = input.name.match(/\[(\d+)\]/)[1];
        document.getElementById('status_' + studentId).value = '';
        document.getElementById('time_in_' + studentId).value = '';
        document.getElementById('time_out_' + studentId).value = '';
        updateStudentStatusBadge(studentId, '', 'No Status');
    });
}

function resetForm() {
    document.getElementById('bulkAttendanceForm').reset();
    document.getElementById('studentsListContainer').style.display = 'none';
    document.getElementById('studentsList').innerHTML = '';
}

// Examination Attendance Functions
function loadExams() {
    const examDate = document.getElementById('exam_date').value;
    const classId = document.getElementById('exam_class_id').value;
    const examSelect = document.getElementById('exam_id');
    
    console.log('Loading exams - Date:', examDate, 'Class ID:', classId);
    
    if (!examDate && !classId) {
        examSelect.innerHTML = '<option value="">Select Exam</option>';
        return;
    }
    
    // Build URL with parameters
    let url = 'ajax/get_exams.php?department_id=' + <?php echo $departmentId; ?>;
    if (examDate) url += '&date=' + examDate;
    if (classId) url += '&class_id=' + classId;
    
    console.log('Fetching exams from:', url);
    
    fetch(url)
        .then(response => {
            console.log('Response status:', response.status);
            
            // Check if response is ok before parsing
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return response.text().then(text => {
                try {
                    const parsed = JSON.parse(text);
                    return parsed;
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    throw new Error('Invalid JSON response from server: ' + text.substring(0, 200));
                }
            });
        })
        .then(data => {
            console.log('Response data:', data);
            examSelect.innerHTML = '<option value="">Select Exam</option>';
            
            // Handle successful response with exams
            if (data.success && data.exams && data.exams.length > 0) {
                data.exams.forEach(exam => {
                    const option = document.createElement('option');
                    option.value = exam.id;
                    option.textContent = exam.module_code + ' - ' + exam.module_name + ' (' + exam.exam_date + ' ' + exam.start_time + ')';
                    examSelect.appendChild(option);
                });
                console.log('Loaded', data.exams.length, 'exams');
            } 
            // Handle successful response but no exams (with debug info)
            else if (data.success && data.debug_info) {
                // Show debug information
                console.log('Debug info:', data.debug_info);
                const message = data.debug_info.message;
                const yourDeptId = data.debug_info.your_department_id;
                const sampleExams = data.debug_info.sample_exams;
                
                let debugMessage = message + ' (Dept ID: ' + yourDeptId + ')';
                if (sampleExams && sampleExams.length > 0) {
                    debugMessage += '\n\nAvailable exams in other departments:';
                    sampleExams.forEach(exam => {
                        debugMessage += '\n- ' + exam.module_code + ' - ' + exam.module_name + ' (Dept: ' + exam.department_name + ')';
                    });
                }
                
                examSelect.innerHTML += '<option value="" disabled>' + debugMessage + '</option>';
                
                // Show toast notification instead of alert for better UX
                try {
                    if (typeof StaffPanel !== 'undefined' && StaffPanel.showAlert) {
                        StaffPanel.showAlert(message, 'info');
                    } else {
                        console.warn(message);
                    }
                } catch (alertError) {
                    console.warn('Could not show alert:', alertError);
                }
            } 
            // Handle error response
            else if (!data.success) {
                const errorMsg = data.error || data.message || 'Unknown error';
                console.log('No exams found or error:', errorMsg);
                examSelect.innerHTML += '<option value="" disabled>No exams found' + (errorMsg ? ': ' + errorMsg : '') + '</option>';
            }
            // Handle empty exams array without debug info
            else {
                console.log('No exams found');
                examSelect.innerHTML += '<option value="" disabled>No exams found for selected criteria</option>';
            }
        })
        .catch(error => {
            console.error('Error loading exams:', error);
            try {
                examSelect.innerHTML = '<option value="" disabled>Error loading exams: ' + (error.message || error.toString() || 'Unknown error') + '</option>';
            } catch (domError) {
                console.error('Error updating DOM:', domError);
            }
        })
        .finally(() => {
            // Ensure promise is always resolved to prevent uncaught rejections
            return Promise.resolve();
        });
}

function updateExamAttendance(userId, studentName, currentStatus) {
    document.getElementById('exam_user_id').value = userId;
    document.getElementById('exam_id_hidden').value = document.getElementById('exam_id').value;
    document.getElementById('exam_student_name').textContent = studentName;
    document.getElementById('exam_attendance_status').value = currentStatus || '';
    document.getElementById('exam_notes').value = '';
    
    const modal = new bootstrap.Modal(document.getElementById('updateExamAttendanceModal'));
    modal.show();
}

function showExamAttendanceForm() {
    const examId = document.getElementById('exam_id').value;
    if (!examId) {
        alert('Please select an exam first');
        return;
    }
    
    // Load students for bulk attendance
    fetch('ajax/get_exam_students.php?exam_id=' + examId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.students && data.students.length > 0) {
                let html = '';
                data.students.forEach((student, index) => {
                    const currentStatus = student.current_status || '';
                    const statusBadge = getStatusBadge(currentStatus, student.check_in_time);
                    
                    html += `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td>
                                <strong>${student.name}</strong>
                                <br>
                                <small class="text-muted">${student.registration_number}</small>
                            </td>
                            <td class="text-center">
                                <span class="badge exam-status-badge-${student.user_id} ${statusBadge.class}">${statusBadge.text}</span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-success" 
                                            title="Mark In (Present/Late)"
                                            onclick="markExamStudentIn(${student.user_id}, '${student.name.replace(/'/g, "\\'")}', ${examId})">
                                        <i class="fas fa-sign-in-alt"></i> In
                                    </button>
                                    <button type="button" class="btn btn-info" 
                                            title="Mark Out (Check-out)"
                                            onclick="markExamStudentOut(${student.user_id}, '${student.name.replace(/'/g, "\\'")}', ${examId})">
                                        <i class="fas fa-sign-out-alt"></i> Out
                                    </button>
                                    <button type="button" class="btn btn-danger" 
                                            title="Mark Absent"
                                            onclick="markExamStudentAbsent(${student.user_id}, '${student.name.replace(/'/g, "\\'")}', ${examId})">
                                        <i class="fas fa-times"></i> Absent
                                    </button>
                                </div>
                                <input type="hidden" id="exam_check_in_${student.user_id}" value="">
                                <input type="hidden" id="exam_check_out_${student.user_id}" value="">
                                <input type="hidden" id="exam_status_${student.user_id}" value="${currentStatus}">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm" 
                                       id="exam_notes_${student.user_id}" 
                                       placeholder="Notes" 
                                       value="${student.notes || ''}"
                                       style="width: 150px;">
                            </td>
                        </tr>
                    `;
                });
                document.getElementById('bulkExamStudentsList').innerHTML = html;
                document.getElementById('bulk_exam_id').value = examId;
                
                const modal = new bootstrap.Modal(document.getElementById('bulkExamAttendanceModal'));
                modal.show();
            } else {
                alert('No students found for this exam');
            }
        })
        .catch(error => {
            console.error('Error loading exam students:', error);
            alert('Error loading students for this exam');
        });
}

function getStatusBadge(status, checkInTime) {
    if (!status) {
        return { class: 'bg-secondary', text: 'Not Marked' };
    }
    
    switch(status) {
        case 'present':
            return { class: 'bg-success', text: 'Present' + (checkInTime ? ' (' + checkInTime + ')' : '') };
        case 'late':
            return { class: 'bg-warning', text: 'Late' + (checkInTime ? ' (' + checkInTime + ')' : '') };
        case 'absent':
            return { class: 'bg-danger', text: 'Absent' };
        default:
            return { class: 'bg-secondary', text: status };
    }
}

function markExamStudentIn(studentId, studentName, examId) {
    const now = new Date();
    const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0') + ':' +
                      now.getSeconds().toString().padStart(2, '0');
    
    // Get exam details to calculate status based on time
    fetch('ajax/get_exam_details.php?exam_id=' + examId)
        .then(response => response.json())
        .then(examData => {
            if (examData.success) {
                const examStartTime = new Date(examData.exam.exam_date + ' ' + examData.exam.start_time);
                const examEndTime = new Date(examData.exam.exam_date + ' ' + (examData.exam.end_time || examData.exam.start_time));
                
                // Add duration to end time if no explicit end time
                if (!examData.exam.end_time && examData.exam.duration) {
                    examEndTime.setMinutes(examEndTime.getMinutes() + examData.exam.duration);
                }
                
                // Calculate status based on attendance settings
                const status = calculateAttendanceStatus(now, examStartTime, examEndTime, examData.settings);
                
                // Update hidden fields
                document.getElementById('exam_check_in_' + studentId).value = timeString;
                document.getElementById('exam_status_' + studentId).value = status;
                
                // Update status badge on current page
                updateExamPageStatusBadge(studentId, status, timeString);
                
                // Update check-in time display
                updateExamPageCheckInTime(studentId, timeString);
                
                // Save to database
                saveExamAttendance(studentId, examId, status, timeString, null, '');
                
                console.log(`${studentName} marked as ${status} at ${timeString}`);
            } else {
                alert('Error loading exam details');
            }
        })
        .catch(error => {
            console.error('Error loading exam details:', error);
            alert('Error loading exam details');
        });
}

function markExamStudentOut(studentId, studentName, examId) {
    const now = new Date();
    const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0') + ':' +
                      now.getSeconds().toString().padStart(2, '0');
    
    // Update hidden field
    document.getElementById('exam_check_out_' + studentId).value = timeString;
    
    // Update status badge to show "Out"
    updateExamPageStatusBadge(studentId, 'out', 'Out at ' + timeString);
    
    // Update check-out time display
    updateExamPageCheckOutTime(studentId, timeString);
    
    // Save to database
    const currentStatus = document.getElementById('exam_status_' + studentId).value;
    const checkInTime = document.getElementById('exam_check_in_' + studentId).value;
    saveExamAttendance(studentId, examId, currentStatus, checkInTime, timeString, '');
    
    console.log(`${studentName} marked as out at ${timeString}`);
}

function markExamStudentAbsent(studentId, studentName, examId) {
    // Update hidden fields
    document.getElementById('exam_status_' + studentId).value = 'absent';
    document.getElementById('exam_check_in_' + studentId).value = '';
    document.getElementById('exam_check_out_' + studentId).value = '';
    
    // Update status badge
    updateExamPageStatusBadge(studentId, 'absent', 'Absent');
    
    // Update check-in/out time displays
    updateExamPageCheckInTime(studentId, '');
    updateExamPageCheckOutTime(studentId, '');
    
    // Save to database
    saveExamAttendance(studentId, examId, 'absent', null, null, '');
    
    console.log(`${studentName} marked as absent`);
}

function updateExamPageStatusBadge(studentId, status, label) {
    // Find the status badge in the exam attendance table
    const row = document.querySelector('tr:has([onclick*="' + studentId + '"])');
    if (row) {
        const statusCell = row.cells[2]; // Status column (index 2)
        if (statusCell) {
            const badge = statusCell.querySelector('.badge');
            if (badge) {
                switch(status) {
                    case 'present':
                        badge.className = 'badge bg-success';
                        badge.textContent = 'Present (' + label + ')';
                        break;
                    case 'late':
                        badge.className = 'badge bg-warning';
                        badge.textContent = 'Late (' + label + ')';
                        break;
                    case 'absent':
                        badge.className = 'badge bg-danger';
                        badge.textContent = label;
                        break;
                    case 'out':
                        badge.className = 'badge bg-info';
                        badge.textContent = label;
                        break;
                    default:
                        badge.className = 'badge bg-secondary';
                        badge.textContent = label;
                }
            }
        }
    }
}

function updateExamPageCheckInTime(studentId, timeString) {
    const row = document.querySelector('tr:has([onclick*="' + studentId + '"])');
    if (row) {
        const checkInCell = row.cells[3]; // Check In Time column (index 3)
        if (checkInCell) {
            checkInCell.textContent = timeString || '-';
        }
    }
}

function updateExamPageCheckOutTime(studentId, timeString) {
    const row = document.querySelector('tr:has([onclick*="' + studentId + '"])');
    if (row) {
        const checkOutCell = row.cells[4]; // Check Out Time column (index 4)
        if (checkOutCell) {
            checkOutCell.textContent = timeString || '-';
        }
    }
}

function calculateAttendanceStatus(currentTime, startTime, endTime, settings) {
    const examSettings = settings.exam;
    
    // Convert to minutes for comparison
    const startDiffMinutes = (currentTime - startTime) / (1000 * 60);
    
    // Present window: before start time - present_before to after start time + present_after
    const presentWindowStart = new Date(startTime.getTime() - examSettings.present_before_minutes * 60000);
    const presentWindowEnd = new Date(startTime.getTime() + examSettings.present_after_minutes * 60000);
    
    if (currentTime >= presentWindowStart && currentTime <= presentWindowEnd) {
        return 'present';
    }
    
    // Late window: after present window ends but before end time
    const lateWindowStart = new Date(startTime.getTime() + examSettings.late_start_minutes * 60000);
    
    if (currentTime >= lateWindowStart && currentTime <= endTime) {
        return 'late';
    }
    
    // If before present window starts, still consider as present (early arrival)
    if (currentTime < presentWindowStart) {
        return 'present';
    }
    
    // If after end time, consider as absent
    if (currentTime > endTime) {
        return 'absent';
    }
    
    return 'present'; // Default fallback
}

function updateExamStudentStatusBadge(studentId, status, label) {
    const badge = document.querySelector('.exam-status-badge-' + studentId);
    if (badge) {
        switch(status) {
            case 'present':
                badge.className = 'badge exam-status-badge-' + studentId + ' bg-success';
                badge.textContent = 'Present (' + label + ')';
                break;
            case 'late':
                badge.className = 'badge exam-status-badge-' + studentId + ' bg-warning';
                badge.textContent = 'Late (' + label + ')';
                break;
            case 'absent':
                badge.className = 'badge exam-status-badge-' + studentId + ' bg-danger';
                badge.textContent = label;
                break;
            case 'out':
                badge.className = 'badge exam-status-badge-' + studentId + ' bg-info';
                badge.textContent = label;
                break;
            default:
                badge.className = 'badge exam-status-badge-' + studentId + ' bg-secondary';
                badge.textContent = label;
        }
    }
}

function saveExamAttendance(studentId, examId, status, checkInTime, checkOutTime, notes) {
    const formData = new FormData();
    formData.append('student_id', studentId);
    formData.append('exam_id', examId);
    formData.append('status', status);
    formData.append('check_in_time', checkInTime || '');
    formData.append('check_out_time', checkOutTime || '');
    formData.append('notes', notes || '');
    formData.append('method', 'manual');
    
    fetch('ajax/save_exam_attendance.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            console.error('Error saving attendance:', data.error);
        }
    })
    .catch(error => {
        console.error('Error saving attendance:', error);
    });
}

// Show/hide mark attendance button based on exam selection
document.addEventListener('DOMContentLoaded', function() {
    const examSelect = document.getElementById('exam_id');
    const markBtn = document.getElementById('markAttendanceBtn');
    
    if (examSelect && markBtn) {
        examSelect.addEventListener('change', function() {
            if (this.value) {
                markBtn.style.display = 'inline-block';
            } else {
                markBtn.style.display = 'none';
            }
        });
        
        // Initial check
        if (examSelect.value) {
            markBtn.style.display = 'inline-block';
        }
    }
    
    // Load exams on page load if date or class is selected
    if (document.getElementById('exam_date').value || document.getElementById('exam_class_id').value) {
        loadExams();
    }
});
</script>

</div>
</div>

<?php require_once '../includes/footer.php'; ?>


