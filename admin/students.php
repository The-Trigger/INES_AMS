<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Student Management';
$pageSubtitle = 'Manage student records and information';

// Initialize before header to allow redirects
require_once '../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$studentId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions (BEFORE header include to allow redirects)
if ($_POST && $action === 'add' && isset($_POST['final_submit'])) {
    try {
        // Get core fields from multi-step form
        $email = sanitize($_SESSION['student_form']['school_email']);
        $username = sanitize($_SESSION['student_form']['username'] ?? '');
        $rawPassword = $_SESSION['student_form']['password'] ?? '';
        $confirmPassword = $_SESSION['student_form']['confirm_password'] ?? '';

        // Fallback: generate username from email if not provided
        if (!$username) {
            $username = explode('@', $email)[0];
        }

        // Password handling: if both empty, use default; otherwise validate
        if (!$rawPassword && !$confirmPassword) {
            // Use default password when both fields are empty
            $rawPassword = $confirmPassword = 'ines@2003';
        } else {
            // Basic password validation (required, min 6 chars, matches confirm)
            if (!$rawPassword || !$confirmPassword) {
                $_SESSION['toast_message'] = 'Please enter and confirm the password';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=1');
                exit;
            }

            if (strlen($rawPassword) < 6) {
                $_SESSION['toast_message'] = 'Password must be at least 6 characters';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=1');
                exit;
            }

            if ($rawPassword !== $confirmPassword) {
                $_SESSION['toast_message'] = 'Password and Confirm Password do not match';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=1');
                exit;
            }
        }

        // Check if email already exists
        $existingUser = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existingUser) {
            $_SESSION['toast_message'] = 'Email address already exists in the system';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=add&step=1');
            exit;
        }
        
        // Check if username already exists
        $existingUsername = $db->fetchRow("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existingUsername) {
            // Add a number to make username unique
            $username = $username . rand(100, 999);
        }
        
        // Check if registration number already exists
        $registrationNumber = sanitize($_SESSION['student_form']['student_id']);
        $existingStudent = $db->fetchRow("SELECT id FROM students WHERE registration_number = ?", [$registrationNumber]);
        if ($existingStudent) {
            $_SESSION['toast_message'] = 'Student ID/Registration number already exists';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=add&step=1');
            exit;
        }
        
        // Handle optional avatar upload
        $avatarPath = null;
        if (!empty($_FILES['avatar']['name']) && isset($_FILES['avatar']['tmp_name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__) . '/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
            if ($safeExtension) {
                $filename = 'student_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                $targetPath = $uploadDir . $filename;
                if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $avatarPath = 'uploads/profiles/' . $filename;
                }
            }
        }

        // Create user account first
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => password_hash($rawPassword, PASSWORD_DEFAULT),
            'role' => 'student',
            'first_name' => sanitize($_SESSION['student_form']['first_name']),
            'last_name' => sanitize($_SESSION['student_form']['last_name']),
            'phone' => sanitize($_SESSION['student_form']['phone']),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($avatarPath) {
            $userData['avatar'] = $avatarPath;
        }
        
        $userId = $db->insert('users', $userData);
        
        if ($userId) {
            $assignedStatus = $_SESSION['student_form']['assigned_status'] ?? 'not_assigned';

            $data = [
                'user_id' => $userId,
                'registration_number' => sanitize($_SESSION['student_form']['student_id']),
                'rfid_tag' => sanitize($_SESSION['student_form']['rfid_tag']),
                'fingerprint_id' => sanitize($_SESSION['student_form']['fingerprint_id']),
                'attendance_method' => sanitize($_SESSION['student_form']['attendance_method']),
                'class_id' => (int)$_SESSION['student_form']['class_id'],
                'department_id' => (int)$_SESSION['student_form']['department_id'],
                'faculty_id' => (int)$_SESSION['student_form']['faculty_id'],
                'year_of_study' => (int)$_SESSION['student_form']['year_of_study'],
                'admission_date' => sanitize($_SESSION['student_form']['enrollment_date']),
                'status' => 'active',
                'assigned_status' => $assignedStatus,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('students', $data)) {
                unset($_SESSION['student_form']);
                $_SESSION['toast_message'] = 'Student created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: students.php');
                exit;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'delete' && isset($_POST['student_id'], $_POST['user_id'])) {
    try {
        $studentIdToDelete = (int)$_POST['student_id'];
        $userIdToDelete = (int)$_POST['user_id'];

        // Delete student record first (if it still exists)
        $db->delete('students', 'id = ?', [$studentIdToDelete]);

        // Then delete the related user account
        if ($db->delete('users', 'id = ?', [$userIdToDelete])) {
            $_SESSION['toast_message'] = 'Student deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Failed to delete student';
            $_SESSION['toast_type'] = 'error';
        }

        header('Location: students.php');
        exit;
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'edit' && $studentId) {
    try {
        // Update user account
        $userData = [
            'email' => sanitize($_POST['school_email']),
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'phone' => sanitize($_POST['phone']),
            'status' => sanitize($_POST['status'])
        ];

        // Handle optional avatar upload on edit
        if (!empty($_FILES['avatar']['name']) && isset($_FILES['avatar']['tmp_name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__) . '/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
            if ($safeExtension) {
                $filename = 'student_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                $targetPath = $uploadDir . $filename;
                if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $userData['avatar'] = 'uploads/profiles/' . $filename;
                }
            }
        }

        $db->update('users', $userData, 'id = :id', [':id' => $_POST['user_id']]);
        
        // Update student data
        $data = [
            'registration_number' => sanitize($_POST['student_id']),
            'rfid_tag' => sanitize($_POST['rfid_tag']),
            'fingerprint_id' => sanitize($_POST['fingerprint_id']),
            'attendance_method' => sanitize($_POST['attendance_method']),
            'class_id' => (int)$_POST['class_id'],
            'department_id' => (int)$_POST['department_id'],
            'faculty_id' => (int)$_POST['faculty_id'],
            'year_of_study' => (int)$_POST['year_of_study'],
            'admission_date' => sanitize($_POST['enrollment_date']),
            'status' => sanitize($_POST['status'])
        ];
        
        if ($db->update('students', $data, 'id = :id', [':id' => $studentId])) {
            $_SESSION['toast_message'] = 'Student updated successfully';
            $_SESSION['toast_type'] = 'success';
            header('Location: students.php');
            exit;
        } else {
            $message = 'Failed to update student.';
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'add') {
    if (!isset($_SESSION['student_form'])) {
        $_SESSION['student_form'] = [];
    }
    
    foreach ($_POST as $key => $value) {
        $_SESSION['student_form'][$key] = $value;
    }
    
    // Redirect to next step
    if ($step < 3) {
        $nextStep = $step + 1;
        header('Location: students.php?action=add&step=' . $nextStep);
        exit;
    }
}

// Get data
$students = [];
$stats = [];
$faculties = [];
$departments = [];
$classes = [];

// Convert data to JSON for JavaScript
$departmentsJson = '[]';
$classesJson = '[]';
$studentsJson = '[]';

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' ORDER BY name");
    $classes = $db->fetchAll("SELECT id, name, department_id FROM classes WHERE status = 'active' ORDER BY name");
    
    $departmentsJson = json_encode($departments);
    $classesJson = json_encode($classes);
    
    $students = $db->fetchAll("
        SELECT s.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.last_login,
               u.avatar,
               c.name as class_name, d.name as department_name, f.name as faculty_name,
               s.registration_number as student_id
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN faculties f ON s.faculty_id = f.id
        ORDER BY u.first_name, u.last_name
    ");
    $studentsJson = json_encode($students);
    
    $stats = [
        'total' => $db->count('students'),
        'active' => $db->count('students s JOIN users u ON s.user_id = u.id', 'u.status = ?', ['active']),
        'inactive' => $db->count('students s JOIN users u ON s.user_id = u.id', 'u.status = ?', ['inactive']),
    ];

    $distinctClassCount = $db->fetchRow("SELECT COUNT(DISTINCT class_id) AS count FROM students WHERE class_id IS NOT NULL");
    $stats['classes'] = $distinctClassCount['count'] ?? 0;
} catch (Exception $e) {
    $students = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'classes' => 0];
    $message = 'Database Error: ' . $e->getMessage();
    $messageType = 'error';
    error_log('Students page error: ' . $e->getMessage());
}

// Get toast message from session
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? '';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);

// Get student for editing
$student = null;
if ($action === 'edit' && $studentId) {
    $student = $db->fetchRow("
        SELECT s.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status,
               s.registration_number as student_id
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ?
    ", [$studentId]);
    
    if (!$student) {
        $message = 'Student not found.';
        $messageType = 'error';
        $action = 'list';
    }
}

// NOW include header after all redirects are done
require_once 'includes/header.php';
?>

<?php if ($toastMessage): ?>
<div id="toastNotification" class="toast-notification <?php echo $toastType; ?>">
    <i class="fas fa-<?php echo $toastType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
    <span><?php echo htmlspecialchars($toastMessage); ?></span>
</div>
<?php endif; ?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Students</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['active']); ?></div>
            <div class="stats-card-label">Active</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-pause-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['inactive']); ?></div>
            <div class="stats-card-label">Inactive</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-users"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['classes']); ?></div>
            <div class="stats-card-label">Classes</div>
        </div>
    </div>
</div>

<!-- Student Detail Modal -->
<div class="modal fade" id="viewStudentModal" tabindex="-1" aria-labelledby="viewStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewStudentModalLabel"><i class="fas fa-user-graduate text-primary"></i> Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4 align-items-center">
                    <div class="col-md-4 d-flex justify-content-center mb-3 mb-md-0">
                        <div class="student-avatar-large text-center">
                            <img id="modalStudentAvatar" src="../assets/img/default-avatar.svg" class="rounded-circle" width="160" height="160" alt="Student Avatar">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h6 class="text-secondary">Personal Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Name:</strong> <span id="modalStudentName">N/A</span></li>
                            <li><strong>Student ID:</strong> <span id="modalStudentId">N/A</span></li>
                            <li><strong>Email:</strong> <span id="modalStudentEmail">N/A</span></li>
                            <li><strong>Personal Email:</strong> <span id="modalStudentPersonalEmail">N/A</span></li>
                            <li><strong>Phone:</strong> <span id="modalStudentPhone">N/A</span></li>
                            <li><strong>Status:</strong> <span id="modalStudentStatus" class="badge">N/A</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-secondary">Academic Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Faculty:</strong> <span id="modalStudentFaculty">N/A</span></li>
                            <li><strong>Department:</strong> <span id="modalStudentDepartment">N/A</span></li>
                            <li><strong>Class:</strong> <span id="modalStudentClass">N/A</span></li>
                            <li><strong>Year:</strong> <span id="modalStudentYear">N/A</span></li>
                            <li><strong>Attendance Method:</strong> <span id="modalStudentAttendance">N/A</span></li>
                            <li><strong>Enrollment Date:</strong> <span id="modalStudentEnrollment">N/A</span></li>
                        </ul>
                    </div>
                </div>
                <div class="row g-4 mt-3">
                    <div class="col-md-6">
                        <h6 class="text-secondary">Attendance IDs</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>RFID Tag:</strong> <span id="modalStudentRFID">Not set</span></li>
                            <li><strong>Fingerprint ID:</strong> <span id="modalStudentFingerprint">Not set</span></li>
                            <li><strong>QR Code:</strong> <span id="modalStudentQR">Not set</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-secondary">Account Activity</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Last Login:</strong> <span id="modalStudentLastLogin">Never</span></li>
                            <li><strong>Created At:</strong> <span id="modalStudentCreatedAt">N/A</span></li>
                            <li><strong>Updated At:</strong> <span id="modalStudentUpdatedAt">N/A</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modalEditLink" class="btn btn-primary"><i class="fas fa-edit"></i> Edit Student</a>
            </div>
        </div>
    </div>
</div>

<!-- Management -->
<div class="card">
    <div class="card-header py-2 d-flex flex-column flex-lg-row gap-2 gap-lg-0 justify-content-between align-items-lg-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-user-graduate text-primary"></i> Student Management
        </h5>
        <div class="d-flex flex-column flex-md-row gap-1 w-100 w-lg-auto">
            <select class="form-select" id="filterDepartment" style="min-width: 220px;">
                <option value="">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <select class="form-select" id="filterClass" style="min-width: 220px;">
                <option value="">All Classes</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <div class="d-flex flex-column flex-md-row gap-2">
                <input type="text" class="form-control flex-fill" id="searchInput" placeholder="Search students...">
                <a href="?action=add&step=1" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Student
            </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
            <div class="mb-1 mb-md-0">
                <label class="form-label me-2 mb-0 small">Show</label>
                <select id="studentsPageSize" class="form-select form-select-sm d-inline-block w-auto">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="500">500+</option>
                </select>
                <span class="ms-2">entries</span>
            </div>
        </div>

        <div class="table-responsive table-responsive-sm">
            <table class="table table-hover align-middle" id="studentsTable">
                <thead>
                    <tr>
                        <th>Student Info</th>
                        <th>Contact</th>
                        <th>Academic</th>
                        <th>Attendance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr data-class="<?php echo $student['class_id']; ?>" data-department="<?php echo $student['department_id']; ?>">
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-3">
                                    <?php 
                                        $avatarPath = !empty($student['avatar']) ? '../' . $student['avatar'] : '../assets/img/default-avatar.svg';
                                    ?>
                                    <img src="<?php echo htmlspecialchars($avatarPath); ?>" class="rounded-circle" width="40" height="40">
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($student['student_id']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <small>
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($student['email']); ?><br>
                                <?php if (!empty($student['personal_email'] ?? null)): ?>
                                    <i class="fas fa-envelope-open"></i> <?php echo htmlspecialchars($student['personal_email'] ?? ''); ?><br>
                                <?php endif; ?>
                                <?php if ($student['phone']): ?>
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($student['phone']); ?>
                                <?php endif; ?>
                            </small>
                        </td>
                        <td>
                            <span class="badge badge-primary"><?php echo htmlspecialchars($student['faculty_name'] ?? 'N/A'); ?></span><br>
                            <span class="badge badge-info"><?php echo htmlspecialchars($student['department_name'] ?? 'N/A'); ?></span><br>
                            <span class="badge badge-secondary"><?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?></span><br>
                            <small class="text-muted">Year <?php echo $student['year_of_study']; ?></small>
                        </td>
                        <td>
                            <?php if ($student['rfid_tag']): ?>
                                <span class="badge badge-success me-1" title="RFID: <?php echo $student['rfid_tag']; ?>">
                                    <i class="fas fa-id-card"></i>
                                </span>
                            <?php endif; ?>
                            <?php if ($student['fingerprint_id']): ?>
                                <span class="badge badge-info me-1" title="Fingerprint ID: <?php echo $student['fingerprint_id']; ?>">
                                    <i class="fas fa-fingerprint"></i>
                                </span>
                            <?php endif; ?>
                            <br><small><?php echo ucfirst($student['attendance_method'] ?? 'RFID'); ?></small>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $student['user_status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($student['user_status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-info" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" 
                                        onclick="deleteStudent(<?php echo $student['id']; ?>, <?php echo $student['user_id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mt-3">
            <div></div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="studentsPrevPage">Previous</button>
                <span id="studentsPageInfo" class="small text-muted">Page 1</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="studentsNextPage">Next</button>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'add'): ?>
<!-- Multi-step Form -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus text-primary"></i> Add New Student
            </h5>
            <div class="step-indicator">
                <span class="step <?php echo $step >= 1 ? 'active' : ''; ?>">1</span>
                <span class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</span>
                <span class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if ($step == 1): ?>
        <!-- Step 1: Personal Info -->
        <h6 class="text-primary mb-3">Step 1: Personal Information</h6>
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="first_name" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['first_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['last_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Student ID *</label>
                        <input type="text" class="form-control" name="student_id" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['student_id'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['school_email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" 
                               value="" 
                               placeholder="Leave empty to use default: ines@2003">
                        <small class="text-muted">If left empty, default password \"ines@2003\" will be used</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email</label>
                        <input type="email" class="form-control" name="personal_email" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['personal_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" class="form-control" name="enrollment_date" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['enrollment_date'] ?? date('Y-m-d')); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" 
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['username'] ?? ''); ?>" 
                               placeholder="Leave empty to use part before @ in email">
                    </div>
                    

                    <div class="form-group mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirm_password" 
                               value="" 
                               placeholder="Confirm password or leave empty for default">
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php elseif ($step == 2): ?>
        <!-- Step 2: Academic Info -->
        <h6 class="text-primary mb-3">Step 2: Academic Information</h6>
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" id="facultySelect" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo ($_SESSION['student_form']['faculty_id'] ?? '') == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" name="department_id" id="departmentSelect" required
                                data-selected="<?php echo $_SESSION['student_form']['department_id'] ?? ''; ?>">
                            <option value="">Select Department</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" id="classSelect" required
                                data-selected="<?php echo $_SESSION['student_form']['class_id'] ?? ''; ?>">
                            <option value="">Select Class</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Assigned Status</label>
                        <select class="form-control" name="assigned_status">
                            <?php $assignedStatusValue = $_SESSION['student_form']['assigned_status'] ?? 'not_assigned'; ?>
                            <option value="assigned" <?php echo $assignedStatusValue === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                            <option value="not_assigned" <?php echo $assignedStatusValue === 'not_assigned' ? 'selected' : ''; ?>>Not Assigned</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-control" name="year_of_study" required>
                            <option value="">Select Year</option>
                            <option value="1" <?php echo ($_SESSION['student_form']['year_of_study'] ?? '') == '1' ? 'selected' : ''; ?>>Year 1</option>
                            <option value="2" <?php echo ($_SESSION['student_form']['year_of_study'] ?? '') == '2' ? 'selected' : ''; ?>>Year 2</option>
                            <option value="3" <?php echo ($_SESSION['student_form']['year_of_study'] ?? '') == '3' ? 'selected' : ''; ?>>Year 3</option>
                            <option value="4" <?php echo ($_SESSION['student_form']['year_of_study'] ?? '') == '4' ? 'selected' : ''; ?>>Year 4</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">RFID Tag</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="rfid_tag" 
                                   value="<?php echo htmlspecialchars($_SESSION['student_form']['rfid_tag'] ?? ''); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                                <i class="fas fa-id-card"></i> Scan
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Fingerprint ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="fingerprint_id" 
                                   value="<?php echo htmlspecialchars($_SESSION['student_form']['fingerprint_id'] ?? ''); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                                <i class="fas fa-fingerprint"></i> Scan
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Attendance Method *</label>
                        <select class="form-control" name="attendance_method" required>
                            <option value="rfid" <?php echo ($_SESSION['student_form']['attendance_method'] ?? 'rfid') == 'rfid' ? 'selected' : ''; ?>>RFID</option>
                            <option value="fingerprint" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                            <option value="qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'qr' ? 'selected' : ''; ?>>QR Code</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=1" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php elseif ($step == 3): ?>
        <!-- Step 3: Review & Confirm -->
        <h6 class="text-primary mb-3">Step 3: Review & Confirm</h6>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-secondary">Personal Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Name:</strong></td><td><?php echo htmlspecialchars(($_SESSION['student_form']['first_name'] ?? '') . ' ' . ($_SESSION['student_form']['last_name'] ?? '')); ?></td></tr>
                    <tr><td><strong>Student ID:</strong></td><td><?php echo htmlspecialchars($_SESSION['student_form']['student_id'] ?? ''); ?></td></tr>
                    <tr><td><strong>School Email:</strong></td><td><?php echo htmlspecialchars($_SESSION['student_form']['school_email'] ?? ''); ?></td></tr>
                    <tr><td><strong>Phone:</strong></td><td><?php echo htmlspecialchars($_SESSION['student_form']['phone'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Enrollment Date:</strong></td><td><?php echo htmlspecialchars($_SESSION['student_form']['enrollment_date'] ?? ''); ?></td></tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <h6 class="text-secondary">Academic Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Year of Study:</strong></td><td>Year <?php echo htmlspecialchars($_SESSION['student_form']['year_of_study'] ?? ''); ?></td></tr>
                    <tr><td><strong>Attendance Method:</strong></td><td><?php echo ucfirst($_SESSION['student_form']['attendance_method'] ?? 'RFID'); ?></td></tr>
                    <tr><td><strong>RFID Tag:</strong></td><td><?php echo htmlspecialchars($_SESSION['student_form']['rfid_tag'] ?? 'Not set'); ?></td></tr>
                    <tr><td><strong>Fingerprint ID:</strong></td><td><?php echo htmlspecialchars($_SESSION['student_form']['fingerprint_id'] ?? 'Not set'); ?></td></tr>
                </table>
            </div>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="final_submit" value="1">
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=2" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <div class="d-flex flex-column flex-md-row gap-3 align-items-md-center">
                    <div class="form-group mb-0">
                        <label class="form-label mb-1">Profile Photo (optional)</label>
                        <input type="file" name="avatar" accept="image/*" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Create Student
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'edit' && $student): ?>
<!-- Edit Student Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit text-primary"></i> Edit Student
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="user_id" value="<?php echo $student['user_id']; ?>">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="first_name" 
                               value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name" 
                               value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Student ID *</label>
                        <input type="text" class="form-control" name="student_id" 
                               value="<?php echo htmlspecialchars($student['student_id']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email" 
                               value="<?php echo htmlspecialchars($student['email']); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Profile Photo</label>
                        <?php 
                            $currentAvatar = !empty($student['avatar']) ? '../' . $student['avatar'] : '../assets/img/default-avatar.svg';
                        ?>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?php echo htmlspecialchars($currentAvatar); ?>" class="rounded-circle" width="50" height="50">
                            <input type="file" name="avatar" accept="image/*" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email</label>
                        <input type="email" class="form-control" name="personal_email" 
                               value="<?php echo htmlspecialchars($student['personal_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($student['phone']); ?>">
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" id="facultySelect" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo $student['faculty_id'] == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" name="department_id" id="departmentSelect" required
                                data-selected="<?php echo $student['department_id'] ?? ''; ?>">
                            <option value="">Select Department</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" id="classSelect" required
                                data-selected="<?php echo $student['class_id'] ?? ''; ?>">
                            <option value="">Select Class</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-control" name="year_of_study" required>
                            <option value="">Select Year</option>
                            <?php for ($i = 1; $i <= 4; $i++): ?>
                                <option value="<?php echo $i; ?>" 
                                        <?php echo $student['year_of_study'] == $i ? 'selected' : ''; ?>>
                                    Year <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" class="form-control" name="enrollment_date" 
                               value="<?php echo htmlspecialchars($student['admission_date'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo $student['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $student['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <h6 class="text-primary mb-3">Attendance Settings</h6>
                </div>
                
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label class="form-label">RFID Tag</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="rfid_tag" 
                                   value="<?php echo htmlspecialchars($student['rfid_tag']); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                                <i class="fas fa-qrcode"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label class="form-label">Fingerprint ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="fingerprint_id" 
                                   value="<?php echo htmlspecialchars($student['fingerprint_id']); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                                <i class="fas fa-fingerprint"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label class="form-label">Attendance Method *</label>
                        <select class="form-control" name="attendance_method" required>
                            <option value="rfid" <?php echo $student['attendance_method'] === 'rfid' ? 'selected' : ''; ?>>RFID</option>
                            <option value="fingerprint" <?php echo $student['attendance_method'] === 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                            <option value="qr" <?php echo $student['attendance_method'] === 'qr' ? 'selected' : ''; ?>>QR Code</option>
                            <option value="manual" <?php echo $student['attendance_method'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Student
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
.step-indicator {
    display: flex;
    gap: 10px;
}

.step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #6c757d;
}

.step.active {
    background: var(--primary-green);
    color: white;
}

.user-avatar img {
    object-fit: cover;
}

.toast-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 8px;
    color: white;
    font-weight: 500;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    animation: slideIn 0.3s ease-out;
}

.toast-notification.success {
    background: #28a745;
}

.toast-notification.error {
    background: #dc3545;
}

@keyframes slideIn {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOut {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(400px);
        opacity: 0;
    }
}
</style>

<script>
// Auto-hide toast notification after 10 seconds
const toast = document.getElementById('toastNotification');
if (toast) {
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 10000);
}
</script>

<?php
$inlineJS = "
// Pre-loaded data for cascading selects
const allDepartments = " . $departmentsJson . ";
const allClasses = " . $classesJson . ";
const studentsData = " . $studentsJson . ";

const studentsById = {};
studentsData.forEach(student => {
    studentsById[student.id] = student;
});

// NOTE: Search and class filter are handled together with pagination further below

// Cascade dropdowns - Load departments when faculty changes
const facultySelect = document.getElementById('facultySelect');
const departmentSelect = document.getElementById('departmentSelect');
const classSelect = document.getElementById('classSelect');

if (facultySelect && departmentSelect) {
    facultySelect.addEventListener('change', function() {
        const facultyId = this.value;
        
        // Clear and reset department and class
        departmentSelect.innerHTML = '<option value=\"\">Select Department</option>';
        if (classSelect) {
            classSelect.innerHTML = '<option value=\"\">Select Class</option>';
        }
        
        if (facultyId) {
            // Filter and add departments for selected faculty
            const filteredDepts = allDepartments.filter(dept => dept.faculty_id == facultyId);
            filteredDepts.forEach(dept => {
                const option = document.createElement('option');
                option.value = dept.id;
                option.textContent = dept.name;
                departmentSelect.appendChild(option);
            });
            console.log('Loaded', filteredDepts.length, 'departments for faculty', facultyId);
        }
    });
}

if (departmentSelect && classSelect) {
    departmentSelect.addEventListener('change', function() {
        const departmentId = this.value;
        
        // Clear and reset class
        classSelect.innerHTML = '<option value=\"\">Select Class</option>';
        
        if (departmentId) {
            // Filter and add classes for selected department
            const filteredClasses = allClasses.filter(cls => cls.department_id == departmentId);
            filteredClasses.forEach(cls => {
                const option = document.createElement('option');
                option.value = cls.id;
                option.textContent = cls.name;
                classSelect.appendChild(option);
            });
            console.log('Loaded', filteredClasses.length, 'classes for department', departmentId);
        }
    });
}

// Utility: turn a <select> into a Bootstrap-style dropdown with search inside the menu
function initSearchableSelect(selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;

    // Use first option text as placeholder/label
    const firstOption = select.options[0];
    const placeholder = firstOption ? firstOption.textContent : 'Select';

    // If previously initialized, remove old wrapper
    if (select._dropdownWrapper && select._dropdownWrapper.parentNode) {
        select._dropdownWrapper.parentNode.removeChild(select._dropdownWrapper);
        select._dropdownWrapper = null;
    }

    // Hide original select but keep it in DOM for JS logic
    select.classList.add('d-none');

    const wrapper = document.createElement('div');
    wrapper.className = 'dropdown';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline-secondary dropdown-toggle';
    button.setAttribute('data-bs-toggle', 'dropdown');
    button.setAttribute('aria-expanded', 'false');
    button.style.minWidth = select.style.minWidth || '220px';

    const getSelectedLabel = () => {
        const selectedOption = select.options[select.selectedIndex];
        return selectedOption && selectedOption.value !== '' ? selectedOption.textContent : placeholder;
    };
    button.textContent = getSelectedLabel();

    const menu = document.createElement('div');
    menu.className = 'dropdown-menu p-2';
    menu.style.minWidth = button.style.minWidth;

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'form-control mb-2';
    searchInput.placeholder = 'Search...';

    const listContainer = document.createElement('div');
    listContainer.style.maxHeight = '250px';
    listContainer.style.overflowY = 'auto';

    const optionButtons = [];
    for (let i = 0; i < select.options.length; i++) {
        const opt = select.options[i];
        const value = opt.value;
        const label = opt.textContent;

        const itemBtn = document.createElement('button');
        itemBtn.type = 'button';
        itemBtn.className = 'dropdown-item';
        itemBtn.textContent = label;
        itemBtn.dataset.value = value;

        itemBtn.addEventListener('click', function() {
            select.value = value;
            select.dispatchEvent(new Event('change'));
            button.textContent = label;

            // Close dropdown if Bootstrap is available
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                const dropdownInstance = bootstrap.Dropdown.getOrCreateInstance(button);
                dropdownInstance.hide();
            }
        });

        optionButtons.push(itemBtn);
        listContainer.appendChild(itemBtn);
    }

    searchInput.addEventListener('input', function() {
        const term = this.value.toLowerCase();
        optionButtons.forEach(btn => {
            const text = btn.textContent.toLowerCase();
            btn.style.display = text.includes(term) ? '' : 'none';
        });
    });

    menu.appendChild(searchInput);
    menu.appendChild(listContainer);

    wrapper.appendChild(button);
    wrapper.appendChild(menu);

    // Insert wrapper before the select
    select.parentNode.insertBefore(wrapper, select);

    // Save reference for future updates
    select._dropdownWrapper = wrapper;
}

// Helper to rebuild dropdown when select options change (used for Class filter)
window.updateSearchableSelect = function(selectElem) {
    if (!selectElem || !selectElem.id) return;
    initSearchableSelect(selectElem.id);
};

// Initialize on page load if values are already selected
document.addEventListener('DOMContentLoaded', function() {
    // Existing cascading selects for the add/edit form
    if (facultySelect && facultySelect.value && departmentSelect) {
        facultySelect.dispatchEvent(new Event('change'));
        
        // Wait a bit then restore department selection
        setTimeout(() => {
            const savedDeptId = departmentSelect.getAttribute('data-selected');
            if (savedDeptId) {
                departmentSelect.value = savedDeptId;
                departmentSelect.dispatchEvent(new Event('change'));
                
                // Wait a bit then restore class selection
                setTimeout(() => {
                    const savedClassId = classSelect?.getAttribute('data-selected');
                    if (savedClassId && classSelect) {
                        classSelect.value = savedClassId;
                    }
                }, 100);
            }
        }, 100);
    }

    // Header filters: reload classes when department changes (Student Management list)
    const headerDeptFilter = document.getElementById('filterDepartment');
    const headerClassFilter = document.getElementById('filterClass');

    if (headerDeptFilter && headerClassFilter && Array.isArray(allClasses)) {
        headerDeptFilter.addEventListener('change', function() {
            const deptId = this.value;

            // Preserve current selection to avoid breaking pagination
            const previousClass = headerClassFilter.value;

            // Reset class options
            headerClassFilter.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'All Classes';
            headerClassFilter.appendChild(defaultOpt);

            // If a department is selected, add its classes only
            if (deptId) {
                const filteredClasses = allClasses.filter(c => String(c.department_id) === String(deptId));
                filteredClasses.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name;
                    headerClassFilter.appendChild(opt);
                });
            } else {
                // No department filter: show all classes
                allClasses.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name;
                    headerClassFilter.appendChild(opt);
                });
            }

            // If previous class does not belong to current dept, clear it
            if (deptId) {
                const stillValid = Array.from(headerClassFilter.options).some(o => o.value === previousClass);
                headerClassFilter.value = stillValid ? previousClass : '';
            } else {
                headerClassFilter.value = previousClass;
            }

            // Rebuild searchable dropdown UI for class filter
            if (window.updateSearchableSelect) {
                window.updateSearchableSelect(headerClassFilter);
            }

            // Trigger change so pagination + filters recompute
            headerClassFilter.dispatchEvent(new Event('change'));
        });
    }

    // Build searchable dropdowns for header Department and Class filters
    initSearchableSelect('filterDepartment');
    initSearchableSelect('filterClass');
});

function scanRFID() {
    const rfidInput = document.querySelector('[name=\"rfid_tag\"]');
    rfidInput.value = 'RFID_' + Math.random().toString(36).substr(2, 9).toUpperCase();
}

function scanFingerprint() {
    const fpInput = document.querySelector('[name=\"fingerprint_id\"]');
    fpInput.value = 'FP_' + Math.random().toString(36).substr(2, 9).toUpperCase();
}

function deleteStudent(studentId, userId) {
    if (!confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'students.php?action=delete';

    const inputStudent = document.createElement('input');
    inputStudent.type = 'hidden';
    inputStudent.name = 'student_id';
    inputStudent.value = studentId;

    const inputUser = document.createElement('input');
    inputUser.type = 'hidden';
    inputUser.name = 'user_id';
    inputUser.value = userId;

    form.appendChild(inputStudent);
    form.appendChild(inputUser);
    document.body.appendChild(form);
    form.submit();
}

window.viewStudent = function(studentId) {
    const student = studentsById[studentId];
    if (!student) {
        console.warn('Student not found for modal', studentId);
        return;
    }

    const modalEl = document.getElementById('viewStudentModal');
    if (!modalEl) {
        return;
    }

    const setText = (elementId, value, fallback = 'N/A') => {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = value ? value : fallback;
        }
    };

    const fullName = [student.first_name, student.last_name].filter(Boolean).join(' ');
    setText('modalStudentName', fullName || 'N/A');

    // Set avatar image in modal
    const avatarImg = document.getElementById('modalStudentAvatar');
    if (avatarImg) {
        const avatarPath = student.avatar ? ('../' + student.avatar) : '../assets/img/default-avatar.svg';
        avatarImg.src = avatarPath;
    }
    setText('modalStudentId', student.student_id);
    setText('modalStudentEmail', student.email);
    setText('modalStudentPersonalEmail', student.personal_email ?? '');
    setText('modalStudentPhone', student.phone);

    const statusBadge = document.getElementById('modalStudentStatus');
    if (statusBadge) {
        statusBadge.textContent = (student.user_status || 'N/A').charAt(0).toUpperCase() + (student.user_status || 'N/A').slice(1);
        statusBadge.className = 'badge ' + (student.user_status === 'active' ? 'badge-success' : 'badge-warning');
    }

    setText('modalStudentFaculty', student.faculty_name);
    setText('modalStudentDepartment', student.department_name);
    setText('modalStudentClass', student.class_name);
    setText('modalStudentYear', student.year_of_study ? 'Year ' + student.year_of_study : '');
    setText('modalStudentAttendance', student.attendance_method ? student.attendance_method.toUpperCase() : '');
    setText('modalStudentEnrollment', student.admission_date);

    setText('modalStudentRFID', student.rfid_tag, 'Not set');
    setText('modalStudentFingerprint', student.fingerprint_id, 'Not set');
    setText('modalStudentQR', student.qr_code, 'Not set');

    const formatDateTime = (value) => {
        if (!value) {
            return 'Never';
        }
        return value;
    };

    setText('modalStudentLastLogin', formatDateTime(student.last_login));
    setText('modalStudentCreatedAt', student.created_at);
    setText('modalStudentUpdatedAt', student.updated_at);

    const editLink = document.getElementById('modalEditLink');
    if (editLink) {
        editLink.href = `?action=edit&id=\${student.id}`;
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        // Fallback: toggle modal via data attributes if Bootstrap JS missing
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
    }
}

// Search + department + class filter + pagination for students table
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('studentsTable');
    const searchInput = document.getElementById('searchInput');
    const departmentFilter = document.getElementById('filterDepartment');
    const classFilter = document.getElementById('filterClass');
    const pageSizeSelect = document.getElementById('studentsPageSize');
    const prevBtn = document.getElementById('studentsPrevPage');
    const nextBtn = document.getElementById('studentsNextPage');
    const pageInfo = document.getElementById('studentsPageInfo');

    if (!table || !pageSizeSelect || !prevBtn || !nextBtn || !pageInfo) {
        return;
    }

    const tbody = table.querySelector('tbody');
    if (!tbody) return;
    const allRows = Array.from(tbody.querySelectorAll('tr'));
    if (!allRows.length) return;

    let currentPage = 1;
    let currentSearch = '';
    let currentDepartment = '';
    let currentClass = '';

    function getPageSize() {
        const val = parseInt(pageSizeSelect.value, 10);
        return isNaN(val) || val <= 0 ? 10 : val;
    }

    function getFilteredRows() {
        return allRows.filter(row => {
            const text = row.textContent.toLowerCase();
            const matchesSearch = !currentSearch || text.includes(currentSearch.toLowerCase());

            const rowDept = row.dataset.department || '';
            const matchesDept = !currentDepartment || rowDept === currentDepartment;

            const rowClass = row.dataset.class || '';
            const matchesClass = !currentClass || rowClass === currentClass;

            return matchesSearch && matchesDept && matchesClass;
        });
    }

    function renderPage() {
        const pageSize = getPageSize();
        const filtered = getFilteredRows();
        const totalRows = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalRows / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        // Hide all rows first
        allRows.forEach(row => { row.style.display = 'none'; });

        const startIndex = (currentPage - 1) * pageSize;
        const endIndex = startIndex + pageSize;

        filtered.forEach((row, index) => {
            if (index >= startIndex && index < endIndex) {
                row.style.display = '';
            }
        });

        pageInfo.textContent = 'Page ' + currentPage + ' of ' + totalPages;
        prevBtn.disabled = currentPage <= 1;
        nextBtn.disabled = currentPage >= totalPages;
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            currentSearch = this.value || '';
            currentPage = 1;
            renderPage();
        });
    }

    if (departmentFilter) {
        departmentFilter.addEventListener('change', function() {
            currentDepartment = this.value || '';
            currentPage = 1;
            renderPage();
        });
    }

    if (classFilter) {
        classFilter.addEventListener('change', function() {
            currentClass = this.value || '';
            currentPage = 1;
            renderPage();
        });
    }

    pageSizeSelect.addEventListener('change', function() {
        currentPage = 1;
        renderPage();
    });

    prevBtn.addEventListener('click', function() {
        if (currentPage > 1) {
            currentPage--;
            renderPage();
        }
    });

    nextBtn.addEventListener('click', function() {
        const pageSize = getPageSize();
        const totalPages = Math.max(1, Math.ceil(getFilteredRows().length / pageSize));
        if (currentPage < totalPages) {
            currentPage++;
            renderPage();
        }
    });

    // Initial render
    renderPage();
});
";

require_once 'includes/footer.php';
?>
