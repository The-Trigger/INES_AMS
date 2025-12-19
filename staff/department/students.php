<?php
$pageTitle = 'Student Management';
$pageSubtitle = 'Manage students in your department';

// Initialize before header to allow redirects
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$studentId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Will be set by header.php
$departmentId = null;

// Handle form submissions (BEFORE header include to allow redirects)
if ($_POST && $action === 'add' && isset($_POST['final_submit'])) {
    // Load header early to get department ID
    ob_start();
    require_once '../includes/header.php';
    $departmentId = $hodSecurity->getDepartmentId();
    ob_end_clean();
    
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
            $rawPassword = $confirmPassword = 'ines@2003';
        } else {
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
        
        // Validate that selected class belongs to HoD's department
        $classId = (int)$_SESSION['student_form']['class_id'];
        if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
            $_SESSION['toast_message'] = 'Invalid class selection';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=add&step=2');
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
            'personal_email' => sanitize($_SESSION['student_form']['personal_email'] ?? ''),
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
                'qr_code' => sanitize($_SESSION['student_form']['qr_code'] ?? ''),
                'attendance_method' => sanitize($_SESSION['student_form']['attendance_method']),
                'class_id' => $classId,
                'department_id' => $departmentId,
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
} elseif ($_POST && $action === 'edit' && $studentId) {
    // Load header early to get department ID
    ob_start();
    require_once '../includes/header.php';
    $departmentId = $hodSecurity->getDepartmentId();
    ob_end_clean();

    try {
        // Validate that student belongs to HoD's department
        if (!$hodSecurity->validateDepartmentResource('student', $studentId)) {
            $_SESSION['toast_message'] = 'Access denied: Student not in your department';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php');
            exit;
        }

        // Validate that selected class belongs to HoD's department
        $classId = (int)$_POST['class_id'];
        if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
            $_SESSION['toast_message'] = 'Invalid class selection';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=edit&id=' . $studentId);
            exit;
        }

        // Update user account first
        $userData = [
            'email' => sanitize($_POST['school_email']),
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'phone' => sanitize($_POST['phone']),
            'personal_email' => sanitize($_POST['personal_email'] ?? ''),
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
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $userData['avatar'] = 'uploads/profiles/' . $filename;
                    $_SESSION['toast_message'] = 'Student updated successfully. Photo uploaded.';
                } else {
                    $_SESSION['toast_message'] = 'Student updated but photo upload failed.';
                    $_SESSION['toast_type'] = 'warning';
                }
            }
        }

        $userUpdateResult = $db->update('users', $userData, 'id = :id', [':id' => $_POST['user_id']]);
        
        if (!$userUpdateResult) {
            $_SESSION['toast_message'] = 'Failed to update user information';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=edit&id=' . $studentId);
            exit;
        }

        // Update student data
        $data = [
            'registration_number' => sanitize($_POST['student_id']),
            'rfid_tag' => sanitize($_POST['rfid_tag']),
            'fingerprint_id' => sanitize($_POST['fingerprint_id']),
            'qr_code' => sanitize($_POST['qr_code'] ?? ''),
            'attendance_method' => sanitize($_POST['attendance_method']),
            'class_id' => $classId,
            'department_id' => $departmentId,
            'year_of_study' => (int)$_POST['year_of_study'],
            'admission_date' => sanitize($_POST['enrollment_date']), // Form field is enrollment_date, DB column is admission_date
            'status' => sanitize($_POST['status'])
        ];

        // Debug: Log the data being updated
        error_log('Student update data: ' . print_r($data, true));
        error_log('Student ID: ' . $studentId);

        $result = $db->update('students', $data, 'id = :id', [':id' => $studentId]);
        
        error_log('Update result (row count): ' . $result);
        
        if ($result > 0) {
            $_SESSION['toast_message'] = 'Student updated successfully';
            $_SESSION['toast_type'] = 'success';
            header('Location: students.php');
            exit;
        } elseif ($result === 0) {
            $_SESSION['toast_message'] = 'No changes were made to student data';
            $_SESSION['toast_type'] = 'info';
            header('Location: students.php');
            exit;
        } else {
            error_log('Student update failed for ID: ' . $studentId);
            $_SESSION['toast_message'] = 'Failed to update student data. Please check all required fields.';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=edit&id=' . $studentId);
            exit;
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

// Now load header normally
require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();

// Get department-scoped data for forms
$faculties = $db->fetchAll("SELECT * FROM faculties WHERE status = 'active' ORDER BY name");
$departments = $db->fetchAll("SELECT * FROM departments WHERE id = ? AND status = 'active'", [$departmentId]);
$classes = $db->fetchAll("SELECT * FROM classes WHERE department_id = ? AND status = 'active' ORDER BY name", [$departmentId]);

// For list view - get all students in department
if ($action === 'list') {
    $students = $db->fetchAll("
        SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.personal_email, u.status as user_status, u.avatar,
               c.name as class_name, c.code as class_code
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE c.department_id = ?
        ORDER BY s.registration_number
    ", [$departmentId]);
}

// For edit - get specific student details and validate department ownership
$student = null;
if ($action === 'edit' && $studentId) {
    $student = $db->fetchRow(
        "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.personal_email, u.status as user_status, u.avatar, u.id as user_id,
               c.name as class_name, c.code as class_code
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.id = ?",
        [$studentId]
    );

    if (!$student || !$hodSecurity->validateDepartmentResource('student', $studentId)) {
        $_SESSION['toast_message'] = 'Access denied: Student not in your department';
        $_SESSION['toast_type'] = 'error';
        header('Location: students.php');
        exit;
    }
}
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Student List View -->
<div class="card students-card shadow-sm border-0">
    <div class="card-header bg-white border-bottom-0">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="fas fa-user-graduate me-2 text-primary"></i> Students in Your Department
            </h5>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-borderless table-hover table-styled" id="studentsTable">
                <thead>
                    <tr>
                        <th class="text-uppercase">Photo</th>
                        <th class="text-uppercase">Reg. Number</th>
                        <th class="text-uppercase">Name</th>
                        <th class="text-uppercase">School Email</th>
                        <th class="text-uppercase">Class</th>
                        <th class="text-uppercase">Attendance Method</th>
                        <th class="text-uppercase">Status</th>
                        <th class="text-uppercase text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($students)): ?>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td class="student-photo">
                                    <?php if (!empty($student['avatar']) && file_exists(__DIR__ . '/../' . $student['avatar'])): ?>
                                        <img src="/INES/<?php echo htmlspecialchars($student['avatar']); ?>" 
                                             alt="Student Photo" class="student-avatar-img">
                                    <?php else: ?>
                                        <div class="student-avatar-placeholder">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="reg-number">
                                    <span><?php echo htmlspecialchars($student['registration_number']); ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </td>
                                <td class="email-column">
                                    <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>">
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </a>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($student['class_code'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-attendance">
                                        <?php
                                            $method = ucfirst($student['attendance_method'] ?? 'RFID');
                                            if ($method === 'Rfid' || $method === 'Rfid.qr') {
                                                echo 'Rfid.qr';
                                            } elseif ($method === 'Rnd') {
                                                echo 'Rnd';
                                            } else {
                                                echo $method;
                                            }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-status <?php echo $student['user_status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo ucfirst($student['user_status']); ?>
                                    </span>
                                </td>
                                <td class="text-end actions-cell">
                                    <div class="action-pill-group">
                                        <button type="button" class="action-pill action-pill-view student-view-btn" title="View"
                                                data-student-id="<?php echo htmlspecialchars($student['id']); ?>"
                                                data-student-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>"
                                                data-student-email="<?php echo htmlspecialchars($student['email']); ?>"
                                                data-student-personal-email="<?php echo htmlspecialchars($student['personal_email'] ?? ''); ?>"
                                                data-student-phone="<?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?>"
                                                data-student-class="<?php echo htmlspecialchars($student['class_name'] ?? ''); ?>"
                                                data-student-class-code="<?php echo htmlspecialchars($student['class_code'] ?? ''); ?>"
                                                data-student-year="<?php echo htmlspecialchars($student['year_of_study']); ?>"
                                                data-student-attendance="<?php echo htmlspecialchars($student['attendance_method'] ?? 'RFID'); ?>"
                                                data-student-status="<?php echo htmlspecialchars($student['user_status']); ?>"
                                                data-student-reg="<?php echo htmlspecialchars($student['registration_number']); ?>"
                                                data-student-admission="<?php echo htmlspecialchars($student['admission_date'] ?? ''); ?>"
                                                data-student-remarks="<?php echo htmlspecialchars($student['assigned_status'] ?? ''); ?>"
                                                data-student-avatar="<?php echo htmlspecialchars($student['avatar'] ?? ''); ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="action-pill action-pill-edit" title="Edit"
                                                onclick="location.href='?action=edit&id=<?php echo $student['id']; ?>'">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.5;"></i>
                                <p class="mt-2 mb-0">No students found in your department</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .students-card {
        border-radius: 15px;
    }
    .students-card .card-header {
        border-radius: 15px 15px 0 0;
        border-bottom: 1px solid #e9ecef;
        background-color: #fff;
    }
    .table-styled thead th {
        font-size: 0.75rem;
        letter-spacing: 0.05em;
        font-weight: 600;
        color: #6c757d;
        border-bottom: 2px solid #e9ecef;
    }
    .table-styled tbody tr {
        border-bottom: 1px solid #e9ecef;
        background-color: #fff;
        transition: background-color 0.2s ease;
    }
    .table-styled tbody tr:nth-child(odd) {
        background-color: #f8f9fa;
    }
    .table-styled tbody tr:hover {
        background-color: #e2e6ea;
    }
    .table-styled td {
        vertical-align: middle;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
    }
    .table-styled td.reg-number span {
        font-weight: 600;
        color: #007bff;
    }
    .table-styled td.email-column a {
        color: #0d6efd;
        text-decoration: none;
    }
    .table-styled td.email-column a:hover {
        text-decoration: underline;
    }
    .add-student-btn {
        border-radius: 10px;
        padding: 0.35rem 1rem;
        background: linear-gradient(135deg, #f5c518, #f0a500);
        border-color: transparent;
    }
    .badge-attendance {
        background-color: #0dcaf0;
        color: #fff;
        border-radius: 20px;
        padding: 0.4rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 600;
    }
    .badge-status {
        border-radius: 20px;
        padding: 0.4rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 600;
        color: #fff;
    }
    .badge-status.status-active {
        background-color: #2c9f32;
    }
    .badge-status.status-inactive {
        background-color: #f0ad4e;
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
    .action-pill-edit {
        background-color: #ffc107;
        color: #3d2c00;
    }
    .action-pill-delete {
        background-color: #f44336;
        color: #fff;
    }
    .action-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
    }
    .student-photo {
        width: 50px;
        text-align: center;
    }
    .student-avatar-img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #e9ecef;
    }
    .student-avatar-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #f8f9fa;
        border: 2px solid #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        color: #6c757d;
        font-size: 14px;
    }
</style>

<script>
if (typeof $ !== 'undefined') {
    $(document).ready(function() {
        if ($.fn.DataTable) {
            $('#studentsTable').DataTable({
                order: [[0, 'asc']],
                pageLength: 25
            });
        }

        const studentModalEl = document.getElementById('studentViewModal');
        let studentModalInstance = null;
        if (studentModalEl && typeof bootstrap !== 'undefined') {
            studentModalInstance = new bootstrap.Modal(studentModalEl);
        }

        $('#studentsTable').on('click', '.student-view-btn', function () {
            const btn = this;
            document.getElementById('studentViewName').textContent = btn.dataset.studentName || '';
            document.getElementById('studentViewReg').textContent = btn.dataset.studentReg || '';
            document.getElementById('studentViewEmail').textContent = btn.dataset.studentEmail || '';
            document.getElementById('studentViewPersonalEmail').textContent = btn.dataset.studentPersonalEmail || 'N/A';
            document.getElementById('studentViewPhone').textContent = btn.dataset.studentPhone || 'N/A';
            document.getElementById('studentViewClass').textContent = btn.dataset.studentClass ? btn.dataset.studentClass + ' (' + (btn.dataset.studentClassCode || '') + ')' : '';
            document.getElementById('studentViewYear').textContent = btn.dataset.studentYear ? 'Year ' + btn.dataset.studentYear : '';
            document.getElementById('studentViewMethod').textContent = btn.dataset.studentAttendance || '';
            document.getElementById('studentViewStatus').textContent = btn.dataset.studentStatus || '';
            document.getElementById('studentViewAdmission').textContent = btn.dataset.studentAdmission || 'N/A';
            
            // Handle student photo
            const photoDiv = document.getElementById('studentViewPhoto');
            if (btn.dataset.studentAvatar && btn.dataset.studentAvatar !== 'null') {
                photoDiv.innerHTML = `<img src="/INES/${btn.dataset.studentAvatar}" alt="Student Photo" class="img-fluid rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">`;
            } else {
                photoDiv.innerHTML = '<div class="avatar-placeholder-large"><i class="fas fa-user"></i></div>';
            }
            
            if (studentModalInstance) {
                studentModalInstance.show();
            }
        });
    });
}
</script>

<!-- Student View Modal -->
<div class="modal fade" id="studentViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="studentViewName"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div id="studentViewPhoto" class="mb-3">
                            <!-- Student photo will be displayed here -->
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Reg. Number:</strong> <span id="studentViewReg"></span></p>
                                <p><strong>School Email:</strong> <span id="studentViewEmail"></span></p>
                                <p><strong>Personal Email:</strong> <span id="studentViewPersonalEmail"></span></p>
                                <p><strong>Phone:</strong> <span id="studentViewPhone"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Class:</strong> <span id="studentViewClass"></span></p>
                                <p><strong>Year:</strong> <span id="studentViewYear"></span></p>
                                <p><strong>Attendance Method:</strong> <span id="studentViewMethod"></span></p>
                                <p><strong>Status:</strong> <span id="studentViewStatus"></span></p>
                                <p><strong>Admission Date:</strong> <span id="studentViewAdmission"></span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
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
.avatar-placeholder-large {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background-color: #f8f9fa;
    border: 2px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: #6c757d;
    font-size: 48px;
}
</style>
<?php elseif ($action === 'view' && $student): ?>
<?php
    $attendanceMethodLabel = ucfirst($student['attendance_method'] ?? 'rfid');
    if (in_array(strtolower($attendanceMethodLabel), ['rfid', 'rfid.qr'])) {
        $attendanceMethodLabel = 'Rfid.qr';
    }
    if ($attendanceMethodLabel === 'Rnd') {
        $attendanceMethodLabel = 'Rnd';
    }
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white border-bottom">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="card-title mb-0">Student Details</h5>
                <small class="text-muted">Registration: <?php echo htmlspecialchars($student['registration_number']); ?></small>
            </div>
            <div class="d-flex gap-2">
                <a href="students.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to list
                </a>
                <a href="students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit"></i> Edit
                </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row gy-3">
            <div class="col-md-6">
                <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                <p class="mb-1"><strong>School Email:</strong> <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>"><?php echo htmlspecialchars($student['email']); ?></a></p>
                <p class="mb-1"><strong>Personal Email:</strong> 
                    <?php if (!empty($student['personal_email'])): ?>
                        <a href="mailto:<?php echo htmlspecialchars($student['personal_email']); ?>"><?php echo htmlspecialchars($student['personal_email']); ?></a>
                    <?php else: ?>
                        <span class="text-muted">Not provided</span>
                    <?php endif; ?>
                </p>
                <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?> <span class="text-muted">(<?php echo htmlspecialchars($student['class_code'] ?? ''); ?>)</span></p>
                <p class="mb-1"><strong>Year of Study:</strong> Year <?php echo htmlspecialchars($student['year_of_study'] ?? '1'); ?></p>
                <p class="mb-1"><strong>Attendance Method:</strong> <span class="badge badge-attendance "><?php echo htmlspecialchars($attendanceMethodLabel); ?></span></p>
                <p class="mb-1"><strong>Status:</strong> <span class="badge badge-status <?php echo $student['user_status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                    <?php echo ucfirst($student['user_status']); ?></span></p>
                <p class="mb-0"><strong>Admission Date:</strong> <?php echo htmlspecialchars($student['admission_date'] ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'add'): ?>
<!-- Multi-step Add Student Form -->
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
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['last_name'] ?? ''); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['school_email'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email (optional)</label>
                        <input type="email" class="form-control" name="personal_email"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['personal_email'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" name="phone"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['phone'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Student ID/Registration Number *</label>
                        <input type="text" class="form-control" name="student_id"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['student_id'] ?? ''); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Password (optional)</label>
                        <input type="password" class="form-control" name="password">
                        <small class="text-muted">Leave blank to use default: ines@2003</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirm_password">
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="students.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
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
                        <label class="form-label">Department *</label>
                        <select class="form-control" required disabled>
                            <option value="<?php echo $departmentId; ?>" selected>
                                <?php echo htmlspecialchars($hodSecurity->getDepartmentData()['name']); ?>
                            </option>
                        </select>
                        <input type="hidden" name="department_id" value="<?php echo $departmentId; ?>">
                        <small class="text-muted">Locked to your department</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"
                                        <?php echo ($_SESSION['student_form']['class_id'] ?? '') == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' (' . $class['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-control" name="year_of_study" required>
                            <option value="">Select Year</option>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                        <?php echo ($_SESSION['student_form']['year_of_study'] ?? '') == $i ? 'selected' : ''; ?>>
                                    Year <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" class="form-control" name="enrollment_date"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['enrollment_date'] ?? date('Y-m-d')); ?>" required>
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
        <!-- Step 3: Attendance Info & Review -->
        <h6 class="text-primary mb-3">Step 3: Attendance Information & Review</h6>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Attendance Method *</label>
                    <select class="form-control" name="attendance_method" id="attendanceMethod">
                        <option value="rfid" <?php echo ($_SESSION['student_form']['attendance_method'] ?? 'rfid') == 'rfid' ? 'selected' : ''; ?>>RFID Card</option>
                        <option value="fingerprint" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                        <option value="qr_code" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'qr_code' ? 'selected' : ''; ?>>QR Code</option>
                        <option value="manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'manual' ? 'selected' : ''; ?>>Manual</option>
                        <option value="rfid.fingerprint" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint' ? 'selected' : ''; ?>>RFID + Fingerprint</option>
                        <option value="rfid.qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.qr' ? 'selected' : ''; ?>>RFID + QR Code</option>
                        <option value="rfid.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.manual' ? 'selected' : ''; ?>>RFID + Manual</option>
                        <option value="fingerprint.qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint.qr' ? 'selected' : ''; ?>>Fingerprint + QR Code</option>
                        <option value="fingerprint.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint.manual' ? 'selected' : ''; ?>>Fingerprint + Manual</option>
                        <option value="qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'qr.manual' ? 'selected' : ''; ?>>QR Code + Manual</option>
                        <option value="rfid.fingerprint.qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint.qr' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code</option>
                        <option value="rfid.fingerprint.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + Manual</option>
                        <option value="rfid.qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.qr.manual' ? 'selected' : ''; ?>>RFID + QR Code + Manual</option>
                        <option value="fingerprint.qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint.qr.manual' ? 'selected' : ''; ?>>Fingerprint + QR Code + Manual</option>
                        <option value="rfid.fingerprint.qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint.qr.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code + Manual</option>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Assigned Status</label>
                    <select class="form-control" name="assigned_status">
                        <option value="not_assigned" <?php echo ($_SESSION['student_form']['assigned_status'] ?? 'not_assigned') == 'not_assigned' ? 'selected' : ''; ?>>Not Assigned</option>
                        <option value="assigned" <?php echo ($_SESSION['student_form']['assigned_status'] ?? '') == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="rfidField">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">RFID Tag</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="rfid_tag"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['rfid_tag'] ?? ''); ?>"
                               placeholder="Enter RFID tag or scan">
                        <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                            <i class="fas fa-wifi"></i> Scan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="fingerprintField" style="display: none;">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Fingerprint ID</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="fingerprint_id"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['fingerprint_id'] ?? ''); ?>"
                               placeholder="Enter fingerprint ID or scan">
                        <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                            <i class="fas fa-fingerprint"></i> Scan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="qrField" style="display: none;">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">QR Code ID</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="qr_code"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['qr_code'] ?? ''); ?>"
                               placeholder="Enter QR code or scan">
                        <button type="button" class="btn btn-outline-secondary" onclick="scanQRCode()">
                            <i class="fas fa-qrcode"></i> Scan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Summary -->
        <div class="card bg-light mt-4">
            <div class="card-header">
                <h6 class="mb-0">Review Information</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars(($_SESSION['student_form']['first_name'] ?? '') . ' ' . ($_SESSION['student_form']['last_name'] ?? '')); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['school_email'] ?? ''); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['phone'] ?? ''); ?></p>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['student_id'] ?? ''); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($hodSecurity->getDepartmentData()['name']); ?></p>
                        <p><strong>Year of Study:</strong> Year <?php echo htmlspecialchars($_SESSION['student_form']['year_of_study'] ?? ''); ?></p>
                        <p><strong>Enrollment Date:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['enrollment_date'] ?? ''); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="final_submit" value="1">
            <input type="hidden" name="attendance_method" id="hiddenAttendanceMethod" value="<?php echo htmlspecialchars($_SESSION['student_form']['attendance_method'] ?? 'rfid'); ?>">
            <input type="hidden" name="assigned_status" id="hiddenAssignedStatus" value="<?php echo htmlspecialchars($_SESSION['student_form']['assigned_status'] ?? 'not_assigned'); ?>">
            <input type="hidden" name="rfid_tag" id="hiddenRfidTag" value="<?php echo htmlspecialchars($_SESSION['student_form']['rfid_tag'] ?? ''); ?>">
            <input type="hidden" name="fingerprint_id" id="hiddenFingerprintId" value="<?php echo htmlspecialchars($_SESSION['student_form']['fingerprint_id'] ?? ''); ?>">
            <input type="hidden" name="qr_code" id="hiddenQrCode" value="<?php echo htmlspecialchars($_SESSION['student_form']['qr_code'] ?? ''); ?>">

            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=2" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <div class="d-flex gap-3 align-items-center">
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

        <script>
        // Update hidden fields when form fields change
        document.getElementById('attendanceMethod')?.addEventListener('change', function() {
            document.getElementById('hiddenAttendanceMethod').value = this.value;

            // Show/hide relevant fields based on attendance method
            const method = this.value;
            const methods = method.split('.');
            
            document.getElementById('rfidField').style.display = methods.includes('rfid') ? 'block' : 'none';
            document.getElementById('fingerprintField').style.display = methods.includes('fingerprint') ? 'block' : 'none';
            document.getElementById('qrField').style.display = methods.includes('qr_code') ? 'block' : 'none';
        });

        document.querySelector('select[name="assigned_status"]')?.addEventListener('change', function() {
            document.getElementById('hiddenAssignedStatus').value = this.value;
        });

        document.querySelector('input[name="rfid_tag"]')?.addEventListener('input', function() {
            document.getElementById('hiddenRfidTag').value = this.value;
        });

        document.querySelector('input[name="fingerprint_id"]')?.addEventListener('input', function() {
            document.getElementById('hiddenFingerprintId').value = this.value;
        });

        document.querySelector('input[name="qr_code"]')?.addEventListener('input', function() {
            document.getElementById('hiddenQrCode').value = this.value;
        });

        // Initialize field visibility
        const method = document.getElementById('attendanceMethod')?.value || 'rfid';
        const methods = method.split('.');
        document.getElementById('rfidField').style.display = methods.includes('rfid') ? 'block' : 'none';
        document.getElementById('fingerprintField').style.display = methods.includes('fingerprint') ? 'block' : 'none';
        document.getElementById('qrField').style.display = methods.includes('qr_code') ? 'block' : 'none';

        // Scanning functions (placeholder implementations)
        function scanRFID() {
            alert('RFID Scanner: Please scan the RFID card now.\\n\\nThis would integrate with a hardware RFID scanner.');
            // In a real implementation, this would interface with the RFID scanner hardware
            // and automatically populate the RFID tag field
        }

        function scanFingerprint() {
            alert('Fingerprint Scanner: Please place finger on the scanner.\\n\\nThis would integrate with a fingerprint scanner hardware.');
            // In a real implementation, this would interface with the fingerprint scanner
            // and automatically populate the fingerprint ID field
        }

        function scanQRCode() {
            alert('QR Code Scanner: Please scan the QR code.\\n\\nThis would integrate with a QR code scanner or camera.');
            // In a real implementation, this would interface with a QR code scanner
            // and automatically populate the QR code field
        }
        </script>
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

            <h6 class="text-primary mb-3">Personal Information</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="first_name"
                               value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name"
                               value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email"
                               value="<?php echo htmlspecialchars($student['email']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email (optional)</label>
                        <input type="email" class="form-control" name="personal_email"
                               value="<?php echo htmlspecialchars($student['personal_email'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" name="phone"
                               value="<?php echo htmlspecialchars($student['phone']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Student ID/Registration Number *</label>
                        <input type="text" class="form-control" name="student_id"
                               value="<?php echo htmlspecialchars($student['registration_number']); ?>" required>
                    </div>
                </div>
            </div>

            <h6 class="text-primary mb-3 mt-4">Academic Information</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" required disabled>
                            <option value="<?php echo $departmentId; ?>" selected>
                                <?php echo htmlspecialchars($hodSecurity->getDepartmentData()['name']); ?>
                            </option>
                        </select>
                        <input type="hidden" name="department_id" value="<?php echo $departmentId; ?>">
                        <small class="text-muted">Locked to your department</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"
                                        <?php echo $student['class_id'] == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' (' . $class['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-control" name="year_of_study" required>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                        <?php echo $student['year_of_study'] == $i ? 'selected' : ''; ?>>
                                    Year <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" class="form-control" name="enrollment_date"
                               value="<?php echo htmlspecialchars($student['admission_date']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo $student['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $student['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo $student['user_status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                </div>
            </div>

            <h6 class="text-primary mb-3 mt-4">Attendance Information</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Attendance Method *</label>
                        <select class="form-control" name="attendance_method" required>
                            <option value="rfid" <?php echo $student['attendance_method'] === 'rfid' ? 'selected' : ''; ?>>RFID Card</option>
                            <option value="fingerprint" <?php echo $student['attendance_method'] === 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                            <option value="qr_code" <?php echo $student['attendance_method'] === 'qr_code' ? 'selected' : ''; ?>>QR Code</option>
                            <option value="manual" <?php echo $student['attendance_method'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
                            <option value="rfid.fingerprint" <?php echo $student['attendance_method'] === 'rfid.fingerprint' ? 'selected' : ''; ?>>RFID + Fingerprint</option>
                            <option value="rfid.qr" <?php echo $student['attendance_method'] === 'rfid.qr' ? 'selected' : ''; ?>>RFID + QR Code</option>
                            <option value="rfid.manual" <?php echo $student['attendance_method'] === 'rfid.manual' ? 'selected' : ''; ?>>RFID + Manual</option>
                            <option value="fingerprint.qr" <?php echo $student['attendance_method'] === 'fingerprint.qr' ? 'selected' : ''; ?>>Fingerprint + QR Code</option>
                            <option value="fingerprint.manual" <?php echo $student['attendance_method'] === 'fingerprint.manual' ? 'selected' : ''; ?>>Fingerprint + Manual</option>
                            <option value="qr.manual" <?php echo $student['attendance_method'] === 'qr.manual' ? 'selected' : ''; ?>>QR Code + Manual</option>
                            <option value="rfid.fingerprint.qr" <?php echo $student['attendance_method'] === 'rfid.fingerprint.qr' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code</option>
                            <option value="rfid.fingerprint.manual" <?php echo $student['attendance_method'] === 'rfid.fingerprint.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + Manual</option>
                            <option value="rfid.qr.manual" <?php echo $student['attendance_method'] === 'rfid.qr.manual' ? 'selected' : ''; ?>>RFID + QR Code + Manual</option>
                            <option value="fingerprint.qr.manual" <?php echo $student['attendance_method'] === 'fingerprint.qr.manual' ? 'selected' : ''; ?>>Fingerprint + QR Code + Manual</option>
                            <option value="rfid.fingerprint.qr.manual" <?php echo $student['attendance_method'] === 'rfid.fingerprint.qr.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code + Manual</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">RFID Tag</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="rfid_tag"
                                   value="<?php echo htmlspecialchars($student['rfid_tag'] ?? ''); ?>"
                                   placeholder="Enter RFID tag or scan">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                                <i class="fas fa-wifi"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Fingerprint ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="fingerprint_id"
                                   value="<?php echo htmlspecialchars($student['fingerprint_id'] ?? ''); ?>"
                                   placeholder="Enter fingerprint ID or scan">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                                <i class="fas fa-fingerprint"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">QR Code ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="qr_code"
                                   value="<?php echo htmlspecialchars($student['qr_code'] ?? ''); ?>"
                                   placeholder="Enter QR code or scan">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanQRCode()">
                                <i class="fas fa-qrcode"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Profile Photo (optional)</label>
                        <input type="file" name="avatar" accept="image/*" class="form-control">
                        <?php if (!empty($student['avatar'])): ?>
                            <small class="text-muted">Current: <?php echo basename($student['avatar']); ?></small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="students.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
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
    gap: 0.5rem;
}

.step-indicator .step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #6c757d;
}

.step-indicator .step.active {
    background: #28a745;
    color: white;
}
</style>

<script>
// Scanning functions (placeholder implementations)
function scanRFID() {
    alert('RFID Scanner: Please scan the RFID card now.\n\nThis would integrate with a hardware RFID scanner.');
    // In a real implementation, this would interface with the RFID scanner hardware
    // and automatically populate the RFID tag field
}

function scanFingerprint() {
    alert('Fingerprint Scanner: Please place finger on the scanner.\n\nThis would integrate with a fingerprint scanner hardware.');
    // In a real implementation, this would interface with the fingerprint scanner
    // and automatically populate the fingerprint ID field
}

function scanQRCode() {
    alert('QR Code Scanner: Please scan the QR code.\n\nThis would integrate with a QR code scanner or camera.');
    // In a real implementation, this would interface with a QR code scanner
    // and automatically populate the QR code field
}
</script>

<?php require_once '../includes/footer.php'; ?>

