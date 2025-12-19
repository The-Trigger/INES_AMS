<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Manual Attendance';
$pageSubtitle = 'Record attendance manually for students, lecturers, and staff';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'student';
$facultyId = $_GET['faculty_id'] ?? null;
$departmentId = $_GET['department_id'] ?? null;
$classId = $_GET['class_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'student' && isset($_POST['attendance'])) {
            $attendanceDate = sanitize($_POST['attendance_date']);
            $classId = (int)$_POST['class_id'];
            $attendanceData = $_POST['attendance'];
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($attendanceData as $studentId => $status) {
                $studentId = (int)$studentId;
                
                // Check if attendance already exists
                $existing = $db->fetchOne("
                    SELECT id FROM attendance 
                    WHERE student_id = ? AND date = ? AND class_id = ?
                ", [$studentId, $attendanceDate, $classId]);
                
                $attendanceRecord = [
                    'student_id' => $studentId,
                    'class_id' => $classId,
                    'date' => $attendanceDate,
                    'status' => $status,
                    'method' => 'manual',
                    'device_id' => 'MANUAL_ENTRY',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($status === 'present') {
                    $attendanceRecord['time_in'] = $_POST['time_in'][$studentId] ?? '08:00:00';
                    $attendanceRecord['time_out'] = $_POST['time_out'][$studentId] ?? '17:00:00';
                } elseif ($status === 'late') {
                    $attendanceRecord['time_in'] = $_POST['time_in'][$studentId] ?? '08:30:00';
                    $attendanceRecord['time_out'] = $_POST['time_out'][$studentId] ?? '17:00:00';
                }
                
                if ($existing) {
                    if ($db->update('attendance', $attendanceRecord, 'id = ?', [$existing['id']])) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } else {
                    if ($db->insert('attendance', $attendanceRecord)) {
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
            $messageType = $errorCount > 0 ? 'warning' : 'success';
            
        } elseif ($action === 'Lecturer' && isset($_POST['Lecturer_attendance'])) {
            $attendanceDate = sanitize($_POST['attendance_date']);
            $lecturerAttendance = $_POST['Lecturer_attendance'];
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($lecturerAttendance as $lecturerId => $status) {
                $lecturerId = (int)$lecturerId;
                
                // Check if attendance already exists
                $existing = $db->fetchOne("
                    SELECT id FROM Lecturer_attendance 
                    WHERE lecturer_id = ? AND date = ?
                ", [$lecturerId, $attendanceDate]);
                
                $attendanceRecord = [
                    'lecturer_id' => $lecturerId,
                    'date' => $attendanceDate,
                    'status' => $status,
                    'method' => 'manual',
                    'device_id' => 'MANUAL_ENTRY',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($status === 'present') {
                    $attendanceRecord['time_in'] = $_POST['Lecturer_time_in'][$lecturerId] ?? '08:00:00';
                    $attendanceRecord['time_out'] = $_POST['Lecturer_time_out'][$lecturerId] ?? '17:00:00';
                } elseif ($status === 'late') {
                    $attendanceRecord['time_in'] = $_POST['Lecturer_time_in'][$lecturerId] ?? '08:30:00';
                    $attendanceRecord['time_out'] = $_POST['Lecturer_time_out'][$lecturerId] ?? '17:00:00';
                }
                
                if ($existing) {
                    if ($db->update('Lecturer_attendance', $attendanceRecord, 'id = ?', [$existing['id']])) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } else {
                    if ($db->insert('Lecturer_attendance', $attendanceRecord)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                }
            }
            
            $message = "Lecturer attendance recorded: $successCount successful";
            if ($errorCount > 0) {
                $message .= ", $errorCount failed";
            }
            $messageType = $errorCount > 0 ? 'warning' : 'success';
            
        } elseif ($action === 'staff' && isset($_POST['staff_attendance'])) {
            $attendanceDate = sanitize($_POST['attendance_date']);
            $staffAttendance = $_POST['staff_attendance'];
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($staffAttendance as $staffId => $status) {
                $staffId = (int)$staffId;
                
                // Check if attendance already exists
                $existing = $db->fetchOne("
                    SELECT id FROM staff_attendance 
                    WHERE staff_id = ? AND date = ?
                ", [$staffId, $attendanceDate]);
                
                $attendanceRecord = [
                    'staff_id' => $staffId,
                    'date' => $attendanceDate,
                    'status' => $status,
                    'method' => 'manual',
                    'device_id' => 'MANUAL_ENTRY',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($status === 'present') {
                    $attendanceRecord['time_in'] = $_POST['staff_time_in'][$staffId] ?? '08:00:00';
                    $attendanceRecord['time_out'] = $_POST['staff_time_out'][$staffId] ?? '17:00:00';
                } elseif ($status === 'late') {
                    $attendanceRecord['time_in'] = $_POST['staff_time_in'][$staffId] ?? '08:30:00';
                    $attendanceRecord['time_out'] = $_POST['staff_time_out'][$staffId] ?? '17:00:00';
                }
                
                if ($existing) {
                    if ($db->update('staff_attendance', $attendanceRecord, 'id = ?', [$existing['id']])) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } else {
                    if ($db->insert('staff_attendance', $attendanceRecord)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                }
            }
            
            $message = "Staff attendance recorded: $successCount successful";
            if ($errorCount > 0) {
                $message .= ", $errorCount failed";
            }
            $messageType = $errorCount > 0 ? 'warning' : 'success';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$faculties = [];
$departments = [];
$classes = [];
$students = [];
$lecturers = [];
$existingAttendance = [];

try {
    // Get all faculties
    $faculties = $db->fetchAll("
        SELECT id, name, code
        FROM faculties
        WHERE status = 'active'
        ORDER BY name ASC
    ");
    
    // Get departments if faculty is selected
    if ($facultyId) {
        $departments = $db->fetchAll("
            SELECT id, name, code
            FROM departments
            WHERE faculty_id = ? AND status = 'active'
            ORDER BY name ASC
        ", [$facultyId]);
    }
    
    // Get classes if department is selected
    if ($departmentId) {
        $classes = $db->fetchAll("
            SELECT c.id, c.name, c.code, c.semester, c.academic_year
            FROM classes c
            WHERE c.department_id = ? AND c.status = 'active'
            ORDER BY c.name ASC
        ", [$departmentId]);
    }
    
    if ($action === 'student' && $classId) {
        // Debug: Check if class exists
        $classCheck = $db->fetchOne("SELECT id, name FROM classes WHERE id = ?", [$classId]);
        
        $students = $db->fetchAll("
            SELECT s.*, u.email, u.first_name, u.last_name
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE s.class_id = ? AND u.status = 'active'
            ORDER BY u.first_name, u.last_name
        ", [$classId]);
        
        // If no students found, show debug info
        if (empty($students)) {
            // Try to get any students to see what class_ids exist
            $allStudents = $db->fetchAll("
                SELECT s.id, s.class_id, u.first_name, u.last_name
                FROM students s
                JOIN users u ON s.user_id = u.id
                WHERE u.status = 'active'
            ");
        }
        
        // Get existing attendance for the date
        $existingAttendance = $db->fetchAll("
            SELECT student_id, status, time_in, time_out
            FROM attendance
            WHERE class_id = ? AND date = ?
        ", [$classId, $date]);
        
        // Convert to associative array for easy lookup
        $attendanceMap = [];
        foreach ($existingAttendance as $att) {
            $attendanceMap[$att['student_id']] = $att;
        }
        $existingAttendance = $attendanceMap;
    }
    
    if ($action === 'Lecturer') {
        $lecturers = $db->fetchAll("
            SELECT t.*, u.email, d.name as department_name
            FROM lecturers t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN departments d ON t.department_id = d.id
            WHERE u.status = 'active'
            ORDER BY t.first_name, t.last_name
        ");
        
        // Get existing Lecturer attendance for the date
        $existingLecturerAttendance = $db->fetchAll("
            SELECT lecturer_id, status, time_in, time_out
            FROM Lecturer_attendance
            WHERE date = ?
        ", [$date]);
        
        // Convert to associative array for easy lookup
        $lecturerAttendanceMap = [];
        foreach ($existingLecturerAttendance as $att) {
            $lecturerAttendanceMap[$att['lecturer_id']] = $att;
        }
        $existingLecturerAttendance = $lecturerAttendanceMap;
    }
} catch (Exception $e) {
    $faculties = [];
    $departments = [];
    $classes = [];
    $students = [];
    $lecturers = [];
}
?>

<style>
    /* Using project's existing color scheme */
    :root {
        --primary-green: #28a745;
        --primary-green-dark: #1e7e34;
        --primary-green-light: #34ce57;
        --secondary-yellow: #ffc107;
        --secondary-yellow-dark: #e0a800;
        --secondary-yellow-light: #fff3cd;
        --white: #ffffff;
        --light-gray: #f8f9fa;
        --medium-gray: #6c757d;
        --dark-gray: #343a40;
        --border-color: #dee2e6;
        --shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        --shadow-lg: 0 1rem 3rem rgba(0, 0, 0, 0.175);
        --border-radius: 0.375rem;
        --transition: all 0.3s ease;
    }
    
    .attendance-card {
        border: none;
        box-shadow: var(--shadow);
        border-radius: var(--border-radius);
    }
    
    .attendance-card .card-header {
        background: var(--primary-green);
        color: var(--white);
        border-radius: var(--border-radius) var(--border-radius) 0 0;
        padding: 1.5rem;
    }
    
    .attendance-card .card-header .card-title {
        font-weight: 600;
        font-size: 1.1rem;
    }
    
    .filter-section {
        background: var(--light-gray);
        padding: 1.5rem;
        border-radius: var(--border-radius);
        margin-bottom: 1.5rem;
        border-left: 4px solid var(--primary-green);
    }
    
    .filter-section .form-label {
        font-weight: 600;
        color: var(--dark-gray);
        margin-bottom: 0.5rem;
        font-size: 0.95rem;
    }
    
    .filter-section .form-control,
    .filter-section .form-select {
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius);
        padding: 0.625rem 0.875rem;
        font-size: 0.95rem;
        transition: var(--transition);
    }
    
    .filter-section .form-control:focus,
    .filter-section .form-select:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .action-buttons .btn {
        font-size: 0.875rem;
        padding: 0.5rem 1rem;
        border-radius: var(--border-radius);
        font-weight: 500;
        transition: var(--transition);
    }
    
    .action-buttons .btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }
    
    .attendance-table {
        font-size: 0.95rem;
    }
    
    .attendance-table thead {
        background: var(--light-gray);
        border-bottom: 2px solid var(--border-color);
    }
    
    .attendance-table thead th {
        font-weight: 600;
        color: var(--dark-gray);
        padding: 1rem;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
    }
    
    .attendance-table tbody tr {
        border-bottom: 1px solid var(--border-color);
        transition: background-color 0.2s ease;
    }
    
    .attendance-table tbody tr:hover {
        background-color: rgba(40, 167, 69, 0.05);
    }
    
    .attendance-table tbody td {
        padding: 1rem;
        vertical-align: middle;
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .user-avatar {
        flex-shrink: 0;
    }
    
    .user-avatar img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--border-color);
    }
    
    .user-details h6 {
        margin: 0;
        font-weight: 600;
        color: var(--dark-gray);
        font-size: 0.95rem;
    }
    
    .user-details small {
        color: var(--medium-gray);
        font-size: 0.85rem;
    }
    
    .status-select {
        border-radius: var(--border-radius);
        border: 1px solid var(--border-color);
        padding: 0.5rem 0.75rem;
        font-size: 0.9rem;
        transition: var(--transition);
    }
    
    .status-select:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }
    
    .time-input {
        border-radius: var(--border-radius);
        border: 1px solid var(--border-color);
        padding: 0.5rem 0.75rem;
        font-size: 0.9rem;
        transition: var(--transition);
    }
    
    .time-input:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }
    
    .time-input:disabled {
        background-color: var(--light-gray);
        color: var(--medium-gray);
        cursor: not-allowed;
    }
    
    .tab-buttons {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 2rem;
    }
    
    .tab-buttons .btn {
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        border-radius: var(--border-radius);
        transition: var(--transition);
    }
    
    .tab-buttons .btn-primary {
        background: var(--primary-green);
        border: none;
        color: var(--white);
    }
    
    .tab-buttons .btn-primary:hover {
        background: var(--primary-green-dark);
    }
    
    .tab-buttons .btn-outline-primary {
        color: var(--primary-green);
        border: 2px solid var(--primary-green);
        background: transparent;
    }
    
    .tab-buttons .btn-outline-primary:hover {
        background: var(--primary-green);
        color: var(--white);
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }
    
    .empty-state i {
        color: var(--border-color);
        margin-bottom: 1rem;
    }
    
    .empty-state h5 {
        color: var(--medium-gray);
        font-weight: 600;
    }
    
    .empty-state p {
        color: var(--medium-gray);
        font-size: 0.95rem;
    }
    
    .save-button {
        background: var(--primary-green);
        border: none;
        padding: 0.75rem 2rem;
        font-weight: 600;
        border-radius: var(--border-radius);
        transition: var(--transition);
        color: var(--white);
    }
    
    .save-button:hover {
        background: var(--primary-green-dark);
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }
    
    .alert {
        border-radius: var(--border-radius);
        border: none;
        padding: 1rem 1.5rem;
        font-weight: 500;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.1);
        color: var(--primary-green-dark);
        border: 1px solid var(--primary-green);
    }
    
    .alert-warning {
        background: var(--secondary-yellow-light);
        color: var(--secondary-yellow-dark);
        border: 1px solid var(--secondary-yellow);
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #721c24;
        border: 1px solid #dc3545;
    }
    
    .loading-spinner {
        display: none;
        text-align: center;
        padding: 2rem;
    }
    
    .loading-spinner.active {
        display: block;
    }
</style>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : ($messageType === 'warning' ? 'warning' : 'danger'); ?> alert-dismissible fade show">
    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'times-circle'); ?>"></i>
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Tab Navigation -->
<div class="tab-buttons">
    <a href="?action=student" class="btn btn-<?php echo $action === 'student' ? 'primary' : 'outline-primary'; ?>">
        <i class="fas fa-user-graduate"></i> Student Attendance
    </a>
    <a href="?action=Lecturer" class="btn btn-<?php echo $action === 'Lecturer' ? 'primary' : 'outline-primary'; ?>">
        <i class="fas fa-chalkboard-Lecturer"></i> Lecturer Attendance
    </a>
    <a href="?action=staff" class="btn btn-<?php echo $action === 'staff' ? 'primary' : 'outline-primary'; ?>">
        <i class="fas fa-users"></i> Staff Attendance
    </a>
</div>

<?php if ($action === 'student'): ?>
<!-- Student Attendance -->
<div class="card attendance-card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-user-graduate"></i> Student Attendance
        </h5>
    </div>
    <div class="card-body">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" id="filterForm">
                <input type="hidden" name="action" value="student">
                <div class="row g-3">
                    <!-- Faculty Selection -->
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-building"></i> Faculty *
                        </label>
                        <select class="form-select" name="faculty_id" id="facultySelect" onchange="loadDepartments()">
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" <?php echo $facultyId == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Department Selection -->
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-sitemap"></i> Department *
                        </label>
                        <select class="form-select" name="department_id" id="departmentSelect" onchange="loadClasses()">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo $departmentId == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Class Selection -->
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-book"></i> Class *
                        </label>
                        <select class="form-select" name="class_id" id="classSelect" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo $classId == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' (' . $class['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Date Selection -->
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-calendar"></i> Date *
                        </label>
                        <input type="date" class="form-control" name="date" value="<?php echo $date; ?>" onchange="document.getElementById('filterForm').submit()">
                    </div>
                </div>
            </form>
        </div>
        
        <?php if ($classId && !empty($students)): ?>
        <form method="POST">
            <input type="hidden" name="class_id" value="<?php echo $classId; ?>">
            <input type="hidden" name="attendance_date" value="<?php echo $date; ?>">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h6 class="mb-1">Mark Attendance</h6>
                    <small class="text-muted">
                        <i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y', strtotime($date)); ?>
                    </small>
                </div>
                <div class="action-buttons">
                    <button type="button" class="btn btn-success" onclick="markAll('present')">
                        <i class="fas fa-check"></i> Mark All Present
                    </button>
                    <button type="button" class="btn btn-warning" onclick="markAll('late')">
                        <i class="fas fa-clock"></i> Mark All Late
                    </button>
                    <button type="button" class="btn btn-danger" onclick="markAll('absent')">
                        <i class="fas fa-times"></i> Mark All Absent
                    </button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table attendance-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <?php 
                        $existing = $existingAttendance[$student['id']] ?? null;
                        $currentStatus = $existing['status'] ?? 'absent';
                        $currentTimeIn = $existing['time_in'] ?? '08:00';
                        $currentTimeOut = $existing['time_out'] ?? '17:00';
                        ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <img src="../assets/img/default-avatar.svg" alt="Avatar">
                                    </div>
                                    <div class="user-details">
                                        <h6><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                        <small><?php echo htmlspecialchars($student['email']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td>
                                <select class="form-select status-select attendance-status" name="attendance[<?php echo $student['id']; ?>]" onchange="toggleTimeFields(this)">
                                    <option value="present" <?php echo $currentStatus === 'present' ? 'selected' : ''; ?>>Present</option>
                                    <option value="late" <?php echo $currentStatus === 'late' ? 'selected' : ''; ?>>Late</option>
                                    <option value="absent" <?php echo $currentStatus === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                    <option value="excused" <?php echo $currentStatus === 'excused' ? 'selected' : ''; ?>>Excused</option>
                                </select>
                            </td>
                            <td>
                                <input type="time" class="form-control time-input time-in" name="time_in[<?php echo $student['id']; ?>]" 
                                       value="<?php echo $currentTimeIn; ?>" <?php echo $currentStatus === 'absent' ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <input type="time" class="form-control time-input time-out" name="time_out[<?php echo $student['id']; ?>]" 
                                       value="<?php echo $currentTimeOut; ?>" <?php echo $currentStatus === 'absent' ? 'disabled' : ''; ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="text-end mt-4">
                <button type="submit" class="btn save-button">
                    <i class="fas fa-save"></i> Save Attendance
                </button>
            </div>
        </form>
        <?php elseif ($classId): ?>
        <div class="empty-state">
            <i class="fas fa-users fa-4x"></i>
            <h5>No Students Found</h5>
            <p>No students are enrolled in the selected class.</p>
        </div>
        <?php elseif (!$facultyId || !$departmentId): ?>
        <div class="empty-state">
            <i class="fas fa-arrow-up fa-4x"></i>
            <h5>Select Faculty, Department & Class</h5>
            <p>Please select a faculty, department, and class to view students.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'Lecturer'): ?>
<!-- Lecturer Attendance -->
<div class="card attendance-card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-chalkboard-Lecturer"></i> Lecturer Attendance
        </h5>
    </div>
    <div class="card-body">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" id="lecturerFilterForm">
                <input type="hidden" name="action" value="Lecturer">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-calendar"></i> Date *
                        </label>
                        <input type="date" class="form-control" name="date" value="<?php echo $date; ?>" onchange="document.getElementById('LecturerFilterForm').submit()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Load Lecturers
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <form method="POST">
            <input type="hidden" name="attendance_date" value="<?php echo $date; ?>">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h6 class="mb-1">Mark Lecturer Attendance</h6>
                    <small class="text-muted">
                        <i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y', strtotime($date)); ?>
                    </small>
                </div>
                <div class="action-buttons">
                    <button type="button" class="btn btn-success" onclick="markAllLecturers('present')">
                        <i class="fas fa-check"></i> Mark All Present
                    </button>
                    <button type="button" class="btn btn-warning" onclick="markAllLecturers('late')">
                        <i class="fas fa-clock"></i> Mark All Late
                    </button>
                    <button type="button" class="btn btn-danger" onclick="markAllLecturers('absent')">
                        <i class="fas fa-times"></i> Mark All Absent
                    </button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table attendance-table">
                    <thead>
                        <tr>
                            <th>Lecturer</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lecturers as $lecturer): ?>
                        <?php 
                        $existing = $existingLecturerAttendance[$lecturer['id']] ?? null;
                        $currentStatus = $existing['status'] ?? 'absent';
                        $currentTimeIn = $existing['time_in'] ?? '08:00';
                        $currentTimeOut = $existing['time_out'] ?? '17:00';
                        ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <img src="../assets/img/default-avatar.svg" alt="Avatar">
                                    </div>
                                    <div class="user-details">
                                        <h6><?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?></h6>
                                        <small><?php echo htmlspecialchars($lecturer['email']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($lecturer['department_name'] ?? 'N/A'); ?></td>
                            <td>
                                <select class="form-select status-select Lecturer-attendance-status" name="lecturer_attendance[<?php echo $lecturer['id']; ?>]" onchange="toggleLecturerTimeFields(this)">
                                    <option value="present" <?php echo $currentStatus === 'present' ? 'selected' : ''; ?>>Present</option>
                                    <option value="late" <?php echo $currentStatus === 'late' ? 'selected' : ''; ?>>Late</option>
                                    <option value="absent" <?php echo $currentStatus === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                    <option value="leave" <?php echo $currentStatus === 'leave' ? 'selected' : ''; ?>>On Leave</option>
                                </select>
                            </td>
                            <td>
                                <input type="time" class="form-control time-input Lecturer-time-in" name="lecturer_time_in[<?php echo $lecturer['id']; ?>]" 
                                       value="<?php echo $currentTimeIn; ?>" <?php echo in_array($currentStatus, ['absent', 'leave']) ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <input type="time" class="form-control time-input Lecturer-time-out" name="lecturer_time_out[<?php echo $lecturer['id']; ?>]" 
                                       value="<?php echo $currentTimeOut; ?>" <?php echo in_array($currentStatus, ['absent', 'leave']) ? 'disabled' : ''; ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="text-end mt-4">
                <button type="submit" class="btn save-button">
                    <i class="fas fa-save"></i> Save Lecturer Attendance
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Staff Attendance -->
<div class="card attendance-card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-users"></i> Staff Attendance
        </h5>
    </div>
    <div class="card-body">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" id="staffFilterForm">
                <input type="hidden" name="action" value="staff">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-calendar"></i> Date *
                        </label>
                        <input type="date" class="form-control" name="date" value="<?php echo $date; ?>" onchange="document.getElementById('staffFilterForm').submit()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Load Staff
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <?php 
        // Get staff members
        $staff = [];
        $existingStaffAttendance = [];
        try {
            $staff = $db->fetchAll("
                SELECT s.*, u.email, d.name as department_name
                FROM staff s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN departments d ON s.department_id = d.id
                WHERE u.status = 'active'
                ORDER BY s.first_name, s.last_name
            ");
            
            // Get existing staff attendance for the date
            $existingStaffAttendance = $db->fetchAll("
                SELECT staff_id, status, time_in, time_out
                FROM staff_attendance
                WHERE date = ?
            ", [$date]);
            
            // Convert to associative array for easy lookup
            $staffAttendanceMap = [];
            foreach ($existingStaffAttendance as $att) {
                $staffAttendanceMap[$att['staff_id']] = $att;
            }
            $existingStaffAttendance = $staffAttendanceMap;
        } catch (Exception $e) {
            $staff = [];
            $existingStaffAttendance = [];
        }
        ?>
        
        <?php if (!empty($staff)): ?>
        <form method="POST">
            <input type="hidden" name="attendance_date" value="<?php echo $date; ?>">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h6 class="mb-1">Mark Staff Attendance</h6>
                    <small class="text-muted">
                        <i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y', strtotime($date)); ?>
                    </small>
                </div>
                <div class="action-buttons">
                    <button type="button" class="btn btn-success" onclick="markAllStaff('present')">
                        <i class="fas fa-check"></i> Mark All Present
                    </button>
                    <button type="button" class="btn btn-warning" onclick="markAllStaff('late')">
                        <i class="fas fa-clock"></i> Mark All Late
                    </button>
                    <button type="button" class="btn btn-danger" onclick="markAllStaff('absent')">
                        <i class="fas fa-times"></i> Mark All Absent
                    </button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table attendance-table">
                    <thead>
                        <tr>
                            <th>Staff Member</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff as $staffMember): ?>
                        <?php 
                        $existing = $existingStaffAttendance[$staffMember['id']] ?? null;
                        $currentStatus = $existing['status'] ?? 'absent';
                        $currentTimeIn = $existing['time_in'] ?? '08:00';
                        $currentTimeOut = $existing['time_out'] ?? '17:00';
                        ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <img src="../assets/img/default-avatar.svg" alt="Avatar">
                                    </div>
                                    <div class="user-details">
                                        <h6><?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?></h6>
                                        <small><?php echo htmlspecialchars($staffMember['email']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($staffMember['department_name'] ?? 'N/A'); ?></td>
                            <td>
                                <select class="form-select status-select staff-attendance-status" name="staff_attendance[<?php echo $staffMember['id']; ?>]" onchange="toggleStaffTimeFields(this)">
                                    <option value="present" <?php echo $currentStatus === 'present' ? 'selected' : ''; ?>>Present</option>
                                    <option value="late" <?php echo $currentStatus === 'late' ? 'selected' : ''; ?>>Late</option>
                                    <option value="absent" <?php echo $currentStatus === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                    <option value="leave" <?php echo $currentStatus === 'leave' ? 'selected' : ''; ?>>On Leave</option>
                                </select>
                            </td>
                            <td>
                                <input type="time" class="form-control time-input staff-time-in" name="staff_time_in[<?php echo $staffMember['id']; ?>]" 
                                       value="<?php echo $currentTimeIn; ?>" <?php echo in_array($currentStatus, ['absent', 'leave']) ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <input type="time" class="form-control time-input staff-time-out" name="staff_time_out[<?php echo $staffMember['id']; ?>]" 
                                       value="<?php echo $currentTimeOut; ?>" <?php echo in_array($currentStatus, ['absent', 'leave']) ? 'disabled' : ''; ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="text-end mt-4">
                <button type="submit" class="btn save-button">
                    <i class="fas fa-save"></i> Save Staff Attendance
                </button>
            </div>
        </form>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-users fa-4x"></i>
            <h5>No Staff Found</h5>
            <p>No active staff members found in the system.</p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php
$inlineJS = "
// Load departments based on selected faculty
function loadDepartments() {
    const facultyId = document.getElementById('facultySelect').value;
    const departmentSelect = document.getElementById('departmentSelect');
    const classSelect = document.getElementById('classSelect');
    
    // Reset dependent selects
    departmentSelect.innerHTML = '<option value=\"\">Select Department</option>';
    classSelect.innerHTML = '<option value=\"\">Select Class</option>';
    
    if (!facultyId) return;
    
    // Fetch departments
    fetch('../api/get_departments.php?faculty_id=' + facultyId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.departments) {
                data.departments.forEach(dept => {
                    const option = document.createElement('option');
                    option.value = dept.id;
                    option.textContent = dept.name;
                    departmentSelect.appendChild(option);
                });
            }
        })
        .catch(error => console.error('Error loading departments:', error));
}

// Load classes based on selected department
function loadClasses() {
    const departmentId = document.getElementById('departmentSelect').value;
    const classSelect = document.getElementById('classSelect');
    
    // Reset class select
    classSelect.innerHTML = '<option value=\"\">Select Class</option>';
    
    if (!departmentId) return;
    
    // Fetch classes
    fetch('../api/get_classes.php?department_id=' + departmentId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes) {
                data.classes.forEach(cls => {
                    const option = document.createElement('option');
                    option.value = cls.id;
                    option.textContent = cls.name + ' (' + cls.code + ')';
                    classSelect.appendChild(option);
                });
            }
        })
        .catch(error => console.error('Error loading classes:', error));
}

function markAll(status) {
    const selects = document.querySelectorAll('.attendance-status');
    selects.forEach(select => {
        select.value = status;
        toggleTimeFields(select);
    });
}

function markAllLecturers(status) {
    const selects = document.querySelectorAll('.Lecturer-attendance-status');
    selects.forEach(select => {
        select.value = status;
        toggleLecturerTimeFields(select);
    });
}

function toggleTimeFields(selectElement) {
    const row = selectElement.closest('tr');
    const timeIn = row.querySelector('.time-in');
    const timeOut = row.querySelector('.time-out');
    
    if (selectElement.value === 'absent') {
        timeIn.disabled = true;
        timeOut.disabled = true;
        timeIn.value = '';
        timeOut.value = '';
    } else {
        timeIn.disabled = false;
        timeOut.disabled = false;
        if (!timeIn.value) timeIn.value = '08:00';
        if (!timeOut.value) timeOut.value = '17:00';
    }
}

function toggleLecturerTimeFields(selectElement) {
    const row = selectElement.closest('tr');
    const timeIn = row.querySelector('.Lecturer-time-in');
    const timeOut = row.querySelector('.Lecturer-time-out');
    
    if (selectElement.value === 'absent' || selectElement.value === 'leave') {
        timeIn.disabled = true;
        timeOut.disabled = true;
        timeIn.value = '';
        timeOut.value = '';
    } else {
        timeIn.disabled = false;
        timeOut.disabled = false;
        if (!timeIn.value) timeIn.value = '08:00';
        if (!timeOut.value) timeOut.value = '17:00';
    }
}

function markAllStaff(status) {
    const selects = document.querySelectorAll('.staff-attendance-status');
    selects.forEach(select => {
        select.value = status;
        toggleStaffTimeFields(select);
    });
}

function toggleStaffTimeFields(selectElement) {
    const row = selectElement.closest('tr');
    const timeIn = row.querySelector('.staff-time-in');
    const timeOut = row.querySelector('.staff-time-out');
    
    if (selectElement.value === 'absent' || selectElement.value === 'leave') {
        timeIn.disabled = true;
        timeOut.disabled = true;
        timeIn.value = '';
        timeOut.value = '';
    } else {
        timeIn.disabled = false;
        timeOut.disabled = false;
        if (!timeIn.value) timeIn.value = '08:00';
        if (!timeOut.value) timeOut.value = '17:00';
    }
}

// Initialize time fields on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.attendance-status').forEach(toggleTimeFields);
    document.querySelectorAll('.Lecturer-attendance-status').forEach(toggleLecturerTimeFields);
    document.querySelectorAll('.staff-attendance-status').forEach(toggleStaffTimeFields);
});
";

require_once 'includes/footer.php';
?>
