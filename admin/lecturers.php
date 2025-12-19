<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Staff Management';
$pageSubtitle = 'Manage staff members and their information';

// Initialize before header to allow redirects
require_once '../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$table = 'lecturers';
$message = '';
$messageType = '';

// Handle delete action
if ($action === 'delete' && isset($_GET['id'])) {
    $lecturerId = (int)$_GET['id'];
    try {
        // Get user_id first
        $lecturer = $db->fetchRow("SELECT user_id FROM $table WHERE id = ?", [$lecturerId]);
        if ($lecturer) {
            // Delete from lecturers/staff table
            $db->delete($table, 'id = ?', [$lecturerId]);
            // Delete from users table
            $db->delete('users', 'id = ?', [$lecturer['user_id']]);
            $_SESSION['toast_message'] = 'Staff member deleted successfully';
            $_SESSION['toast_type'] = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error deleting staff member: ' . $e->getMessage();
        $messageType = 'error';
    }
    header('Location: lecturers.php?type=' . $type);
    exit;
}

// Handle form submissions
if ($_POST && $action === 'add' && isset($_POST['final_submit'])) {
    try {
        // Get core fields from multi-step form
        $email = sanitize($_SESSION['Lecturer_form']['school_email']);
        $username = sanitize($_SESSION['Lecturer_form']['username'] ?? '');
        $rawPassword = $_SESSION['Lecturer_form']['password'] ?? '';
        $confirmPassword = $_SESSION['Lecturer_form']['confirm_password'] ?? '';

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
                header('Location: lecturers.php?action=add&step=1');
                exit;
            }

            if (strlen($rawPassword) < 6) {
                $_SESSION['toast_message'] = 'Password must be at least 6 characters';
                $_SESSION['toast_type'] = 'error';
                header('Location: lecturers.php?action=add&step=1');
                exit;
            }

            if ($rawPassword !== $confirmPassword) {
                $_SESSION['toast_message'] = 'Password and Confirm Password do not match';
                $_SESSION['toast_type'] = 'error';
                header('Location: lecturers.php?action=add&step=1');
                exit;
            }
        }

        // Check if email already exists
        $existingUser = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existingUser) {
            $_SESSION['toast_message'] = 'Email address already exists in the system';
            $_SESSION['toast_type'] = 'error';
            header('Location: lecturers.php?action=add&step=1');
            exit;
        }
        
        // Check if username already exists
        $existingUsername = $db->fetchRow("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existingUsername) {
            // Add a number to make username unique
            $username = $username . rand(100, 999);
        }
        
        // Check if badge_id already exists
        $badgeId = sanitize($_SESSION['Lecturer_form']['badge_id']);
        $existingBadge = $db->fetchRow("SELECT id FROM $table WHERE employee_id = ?", [$badgeId]);
        if ($existingBadge) {
            $_SESSION['toast_message'] = 'Badge ID already exists in the system';
            $_SESSION['toast_type'] = 'error';
            header('Location: lecturers.php?action=add&step=1');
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
                $filename = 'staff_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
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
            'role' => 'lecturer',
            'first_name' => sanitize($_SESSION['Lecturer_form']['first_name']),
            'last_name' => sanitize($_SESSION['Lecturer_form']['last_name']),
            'phone' => sanitize($_SESSION['Lecturer_form']['phone']),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($avatarPath) {
            $userData['avatar'] = $avatarPath;
        }
        
        $userId = $db->insert('users', $userData);
        
        if ($userId) {
            $data = [
                'user_id' => $userId,
                'employee_id' => sanitize($_SESSION['Lecturer_form']['badge_id']),
                'rfid_tag' => sanitize($_SESSION['Lecturer_form']['rfid_tag']),
                'fingerprint_id' => sanitize($_SESSION['Lecturer_form']['fingerprint_id']),
                'attendance_method' => sanitize($_SESSION['Lecturer_form']['attendance_method']),
                'degree' => sanitize($_SESSION['Lecturer_form']['degree'] ?? ''),
                'specialization' => sanitize($_SESSION['Lecturer_form']['specialization'] ?? ''),
                'position' => sanitize($_SESSION['Lecturer_form']['position'] ?? ''),
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert($table, $data)) {
                unset($_SESSION['Lecturer_form']);
                $_SESSION['toast_message'] = 'Staff member created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: lecturers.php');
                exit;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'add') {
    if (!isset($_SESSION['Lecturer_form'])) {
        $_SESSION['Lecturer_form'] = [];
    }
    
    foreach ($_POST as $key => $value) {
        $_SESSION['Lecturer_form'][$key] = $value;
    }
    
    // Redirect to next step
    if ($step < 3) {
        $nextStep = $step + 1;
        header('Location: lecturers.php?action=add&step=' . $nextStep);
        exit;
    }
} elseif ($_POST && $action === 'edit' && isset($_POST['lecturer_id'], $_POST['user_id'])) {
    try {
        $lecturerId = (int)$_POST['lecturer_id'];
        $userId = (int)$_POST['user_id'];

        // Update user account
        $userData = [
            'email' => sanitize($_POST['school_email']),
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'phone' => sanitize($_POST['phone']),
            'status' => sanitize($_POST['status']),
            'role' => sanitize($_POST['position'])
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
                $filename = 'staff_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                $targetPath = $uploadDir . $filename;
                if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $userData['avatar'] = 'uploads/profiles/' . $filename;
                }
            }
        }

        $db->update('users', $userData, 'id = :id', [':id' => $userId]);

        // Update staff/lecturer data
        $data = [
            'employee_id' => sanitize($_POST['badge_id']),
            'rfid_tag' => sanitize($_POST['rfid_tag']),
            'fingerprint_id' => sanitize($_POST['fingerprint_id']),
            'attendance_method' => sanitize($_POST['attendance_method']),
            'degree' => sanitize($_POST['degree'] ?? ''),
            'specialization' => sanitize($_POST['specialization'] ?? ''),
            'position' => sanitize($_POST['position'] ?? '')
        ];

        if ($db->update($table, $data, 'id = :id', [':id' => $lecturerId])) {
            $_SESSION['toast_message'] = 'Staff member updated successfully';
            $_SESSION['toast_type'] = 'success';
            header('Location: lecturers.php');
            exit;
        } else {
            $message = 'Failed to update staff member.';
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'assign' && isset($_POST['lecturer_id'], $_POST['faculty_id'], $_POST['department_id'])) {
    try {
        $lecturerId = (int)$_POST['lecturer_id'];
        $facultyId = (int)$_POST['faculty_id'];
        $departmentId = (int)$_POST['department_id'];

        if ($facultyId <= 0 || $departmentId <= 0) {
            $_SESSION['toast_message'] = 'Please select both faculty and department.';
            $_SESSION['toast_type'] = 'error';
        } else {
            // Get related user_id
            $lectRow = $db->fetchRow("SELECT user_id FROM $table WHERE id = ?", [$lecturerId]);
            if ($lectRow) {
                $db->update($table, ['department_id' => $departmentId], 'id = :id', [':id' => $lecturerId]);
                $db->update('users', [
                    'faculty_id' => $facultyId,
                    'department_id' => $departmentId
                ], 'id = :id', [':id' => $lectRow['user_id']]);

                $_SESSION['toast_message'] = 'Staff member assigned successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Staff member not found.';
                $_SESSION['toast_type'] = 'error';
            }
        }

        header('Location: lecturers.php');
        exit;
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$lecturers = [];
$stats = [];
$roles = [];
$departments = [];
$faculties = [];

try {
    $lecturers = $db->fetchAll("
        SELECT t.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.avatar,
               u.faculty_id, u.department_id AS user_department_id,
               f.name AS faculty_name, d.name AS department_name
        FROM $table t
        JOIN users u ON t.user_id = u.id
        LEFT JOIN faculties f ON u.faculty_id = f.id
        LEFT JOIN departments d ON u.department_id = d.id
        ORDER BY u.first_name, u.last_name
    ");
    
    $lecturersJson = json_encode($lecturers);
    
    $stats = [
        'total' => $db->count($table),
        'active' => $db->count("$table t JOIN users u ON t.user_id = u.id", 'u.status = ?', ['active']),
        'inactive' => $db->count("$table t JOIN users u ON t.user_id = u.id", 'u.status = ?', ['inactive']),
        'departments' => 0
    ];

    // Load distinct roles from users table to use as selectable roles
    $roles = $db->fetchAll("SELECT DISTINCT role FROM users ORDER BY role");

    // Load faculties and departments for assignment
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' ORDER BY name");
} catch (Exception $e) {
    $lecturers = [];
    $lecturersJson = json_encode([]);
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'departments' => 0];
    $roles = [];
    $departments = [];
    $faculties = [];
}

// Get toast message from session
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? '';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);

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

<?php
// Get single staff member for editing
$lecturer = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $lecturerId = (int)$_GET['id'];
    $lecturer = $db->fetchRow("
        SELECT t.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status,
               u.avatar, u.id AS user_id
        FROM $table t
        JOIN users u ON t.user_id = u.id
        WHERE t.id = ?
    ", [$lecturerId]);

    if (!$lecturer) {
        $message = 'Staff member not found.';
        $messageType = 'error';
        $action = 'list';
    }
}
?>

<!-- Type Selector -->
<div class="row mb-4">
    <div class="col-12">
        <h5 class="text-primary">Staff Management</h5>
    </div>
</div>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-users-cog"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Staff</div>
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
            <div class="stats-card-icon yellow"><i class="fas fa-sitemap"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['departments']); ?></div>
            <div class="stats-card-label">Departments</div>
        </div>
    </div>
</div>

<!-- View Staff Modal -->
<div class="modal fade" id="viewStaffModal" tabindex="-1" aria-labelledby="viewStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewStaffModalLabel"><i class="fas fa-users-cog text-primary"></i> Staff Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4 align-items-center">
                    <div class="col-md-4 d-flex justify-content-center mb-3 mb-md-0">
                        <div class="student-avatar-large text-center">
                            <img id="modalStaffAvatar" src="../assets/img/default-avatar.svg" class="rounded-circle" width="160" height="160" alt="Staff Avatar">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h6 class="text-secondary">Personal Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Name:</strong> <span id="modalStaffName">N/A</span></li>
                            <li><strong>Employee ID:</strong> <span id="modalStaffId">N/A</span></li>
                            <li><strong>Email:</strong> <span id="modalStaffEmail">N/A</span></li>
                            <li><strong>Phone:</strong> <span id="modalStaffPhone">N/A</span></li>
                            <li><strong>Status:</strong> <span id="modalStaffStatus" class="badge">N/A</span></li>
                            <li><strong>Assigned:</strong> <span id="modalStaffAssigned">N/A</span></li>
                            <li><strong>Faculty:</strong> <span id="modalStaffFaculty">N/A</span></li>
                            <li><strong>Department:</strong> <span id="modalStaffDepartment">N/A</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-secondary">Professional Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Degree:</strong> <span id="modalStaffDegree">N/A</span></li>
                            <li><strong>Specialization:</strong> <span id="modalStaffSpecialization">N/A</span></li>
                            <li><strong>Role:</strong> <span id="modalStaffPosition">N/A</span></li>
                            <li><strong>Attendance Method:</strong> <span id="modalStaffAttendance">N/A</span></li>
                        </ul>
                    </div>
                </div>
                <div class="row g-4 mt-3">
                    <div class="col-md-6">
                        <h6 class="text-secondary">Attendance IDs</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>RFID Tag:</strong> <span id="modalStaffRFID">Not set</span></li>
                            <li><strong>Fingerprint ID:</strong> <span id="modalStaffFingerprint">Not set</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-secondary">Account Activity</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Last Login:</strong> <span id="modalStaffLastLogin">Never</span></li>
                            <li><strong>Created At:</strong> <span id="modalStaffCreatedAt">N/A</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modalEditLink" class="btn btn-primary"><i class="fas fa-edit"></i> Edit Staff</a>
            </div>
        </div>
    </div>
</div>

<!-- Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-users-cog text-primary"></i>
            Staff Management
        </h5>
        <div class="d-flex gap-2">
            <input type="text" class="form-control" id="searchInput" placeholder="Search staff..." style="width: 300px;">
            <a href="?action=add&step=1" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Staff
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
            <div class="mb-2 mb-md-0">
                <label class="form-label me-2 mb-0">Show</label>
                <select id="staffPageSize" class="form-select d-inline-block w-auto">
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

        <div class="table-responsive">
            <table class="table table-hover" id="staffTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Professional</th>
                        <th>Attendance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lecturers as $staffMember): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-3">
                                    <?php 
                                        $staffAvatarPath = !empty($staffMember['avatar']) ? '../' . $staffMember['avatar'] : '../assets/img/default-avatar.svg';
                                    ?>
                                    <img src="<?php echo htmlspecialchars($staffAvatarPath); ?>" class="rounded-circle" width="40" height="40" alt="Staff Avatar">
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?></h6>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($staffMember['employee_id']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <small>
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($staffMember['email']); ?><br>
                                <?php if ($staffMember['phone']): ?>
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($staffMember['phone']); ?>
                                <?php endif; ?>
                            </small>
                        </td>
                        <td>
                            <small>
                                <strong>Degree:</strong> <?php echo htmlspecialchars($staffMember['degree'] ?? 'N/A'); ?><br>
                                <strong>Position:</strong> <?php echo htmlspecialchars($staffMember['position'] ?? 'N/A'); ?>
                            </small>
                        </td>
                        <td>
                            <?php if ($staffMember['rfid_tag']): ?>
                                <span class="badge badge-success me-1"><i class="fas fa-id-card"></i></span>
                            <?php endif; ?>
                            <?php if ($staffMember['fingerprint_id']): ?>
                                <span class="badge badge-info me-1"><i class="fas fa-fingerprint"></i></span>
                            <?php endif; ?>
                            <br><small><?php echo ucfirst($staffMember['attendance_method'] ?? 'RFID'); ?></small>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $staffMember['user_status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($staffMember['user_status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-info" onclick="viewStaff(<?php echo $staffMember['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="?action=edit&id=<?php echo $staffMember['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-outline-secondary" 
                                        onclick="assignStaff(<?php echo $staffMember['id']; ?>, '<?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?>')">
                                    <i class="fas fa-link"></i>
                                </button>
                                <button class="btn btn-outline-danger" onclick="deleteStaff(<?php echo $staffMember['id']; ?>)">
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
                <button type="button" class="btn btn-outline-secondary btn-sm" id="staffPrevPage">Previous</button>
                <span id="staffPageInfo" class="small text-muted">Page 1</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="staffNextPage">Next</button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Staff Modal -->
<div class="modal fade" id="assignStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Staff - <span id="assignStaffName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignStaffForm" method="POST" action="lecturers.php?action=assign">
                <input type="hidden" id="assignStaffId" name="lecturer_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-select" id="assignFaculty" name="faculty_id" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>"><?php echo htmlspecialchars($faculty['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-select" id="assignDepartment" name="department_id" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" data-faculty="<?php echo $dept['faculty_id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php elseif ($action === 'edit' && $lecturer): ?>
<!-- Edit Staff Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit text-primary"></i> Edit Staff
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="lecturer_id" value="<?php echo $lecturer['id']; ?>">
            <input type="hidden" name="user_id" value="<?php echo $lecturer['user_id']; ?>">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($lecturer['first_name']); ?>" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($lecturer['last_name']); ?>" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Employee/Badge ID *</label>
                        <input type="text" class="form-control" name="badge_id" value="<?php echo htmlspecialchars($lecturer['employee_id']); ?>" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email" value="<?php echo htmlspecialchars($lecturer['email']); ?>" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Profile Photo</label>
                        <?php 
                            $currentAvatar = !empty($lecturer['avatar']) ? '../' . $lecturer['avatar'] : '../assets/img/default-avatar.svg';
                        ?>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?php echo htmlspecialchars($currentAvatar); ?>" class="rounded-circle" width="50" height="50">
                            <input type="file" name="avatar" accept="image/*" class="form-control">
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($lecturer['phone']); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Degree *</label>
                        <select class="form-control" name="degree" required>
                            <option value="">Select Degree</option>
                            <option value="A2" <?php echo ($lecturer['degree'] ?? '') == 'A2' ? 'selected' : ''; ?>>A2</option>
                            <option value="Bachelor" <?php echo ($lecturer['degree'] ?? '') == 'Bachelor' ? 'selected' : ''; ?>>Bachelor</option>
                            <option value="Master" <?php echo ($lecturer['degree'] ?? '') == 'Master' ? 'selected' : ''; ?>>Master</option>
                            <option value="PhD" <?php echo ($lecturer['degree'] ?? '') == 'PhD' ? 'selected' : ''; ?>>PhD</option>
                            <option value="Professor" <?php echo ($lecturer['degree'] ?? '') == 'Professor' ? 'selected' : ''; ?>>Professor</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Specialization</label>
                        <input type="text" class="form-control" name="specialization" value="<?php echo htmlspecialchars($lecturer['specialization'] ?? ''); ?>">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Role *</label>
                        <select class="form-control" name="position" required>
                            <option value="">Select Role</option>
                            <?php 
                            $currentRole = $lecturer['position'] ?? $lecturer['user_status'];
                            foreach ($roles as $roleRow): 
                                $role = $roleRow['role'];
                            ?>
                                <option value="<?php echo htmlspecialchars($role); ?>" <?php echo ($lecturer['position'] ?? '') === $role ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $role))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo $lecturer['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $lecturer['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">RFID Tag</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="rfid_tag" value="<?php echo htmlspecialchars($lecturer['rfid_tag']); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                                <i class="fas fa-id-card"></i> Scan
                            </button>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Fingerprint ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="fingerprint_id" value="<?php echo htmlspecialchars($lecturer['fingerprint_id']); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                                <i class="fas fa-fingerprint"></i> Scan
                            </button>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Attendance Method *</label>
                        <select class="form-control" name="attendance_method" required>
                            <option value="rfid" <?php echo $lecturer['attendance_method'] === 'rfid' ? 'selected' : ''; ?>>RFID</option>
                            <option value="fingerprint" <?php echo $lecturer['attendance_method'] === 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                            <option value="qr" <?php echo $lecturer['attendance_method'] === 'qr' ? 'selected' : ''; ?>>QR Code</option>
                            <option value="manual" <?php echo $lecturer['attendance_method'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Staff
                </button>
            </div>
        </form>
    </div>
</div>
can<?php else: ?>
<!-- Multi-step Form -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus text-primary"></i> Add New Staff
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
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['first_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['last_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['school_email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Address</label>
                        <input type="text" class="form-control" name="address" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['address'] ?? ''); ?>">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" 
                               placeholder="Leave empty to use default: ines@2003">
                        <small class="text-muted">If left empty, default password \"ines@2003\" will be used</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email</label>
                        <input type="email" class="form-control" name="personal_email" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['personal_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Badge ID *</label>
                        <input type="text" class="form-control" name="badge_id" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['badge_id'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['username'] ?? ''); ?>" 
                               placeholder="Leave empty to use part before @ in email">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirm_password" 
                               placeholder="Confirm password or leave empty for default">
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php elseif ($step == 2): ?>
        <!-- Step 2: Professional Info -->
        <h6 class="text-primary mb-3">Step 2: Professional Information</h6>
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">RFID Tag</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="rfid_tag" 
                                   value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['rfid_tag'] ?? ''); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                                <i class="fas fa-id-card"></i> Scan
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Fingerprint ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="fingerprint_id" 
                                   value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['fingerprint_id'] ?? ''); ?>">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                                <i class="fas fa-fingerprint"></i> Scan
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Attendance Method *</label>
                        <select class="form-control" name="attendance_method" required>
                            <option value="rfid" <?php echo ($_SESSION['Lecturer_form']['attendance_method'] ?? 'rfid') == 'rfid' ? 'selected' : ''; ?>>RFID</option>
                            <option value="fingerprint" <?php echo ($_SESSION['Lecturer_form']['attendance_method'] ?? '') == 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                            <option value="qr" <?php echo ($_SESSION['Lecturer_form']['attendance_method'] ?? '') == 'qr' ? 'selected' : ''; ?>>QR Code</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Degree *</label>
                        <select class="form-control" name="degree" required>
                            <option value="">Select Degree</option>
                            <option value="A2" <?php echo ($_SESSION['Lecturer_form']['degree'] ?? '') == 'A2' ? 'selected' : ''; ?>>A2</option>
                            <option value="Bachelor" <?php echo ($_SESSION['Lecturer_form']['degree'] ?? '') == 'Bachelor' ? 'selected' : ''; ?>>Bachelor</option>
                            <option value="Master" <?php echo ($_SESSION['Lecturer_form']['degree'] ?? '') == 'Master' ? 'selected' : ''; ?>>Master</option>
                            <option value="PhD" <?php echo ($_SESSION['Lecturer_form']['degree'] ?? '') == 'PhD' ? 'selected' : ''; ?>>PhD</option>
                            <option value="Professor" <?php echo ($_SESSION['Lecturer_form']['degree'] ?? '') == 'Professor' ? 'selected' : ''; ?>>Professor</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Specialization</label>
                        <input type="text" class="form-control" name="specialization" 
                               value="<?php echo htmlspecialchars($_SESSION['Lecturer_form']['specialization'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Role *</label>
                        <select class="form-control" name="position" required>
                            <option value="">Select Role</option>
                            <?php 
                            $currentRole = $_SESSION['Lecturer_form']['position'] ?? '';
                            foreach ($roles as $roleRow): 
                                $role = $roleRow['role'];
                            ?>
                                <option value="<?php echo htmlspecialchars($role); ?>" <?php echo $currentRole === $role ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $role))); ?>
                                </option>
                            <?php endforeach; ?>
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
                    <tr><td><strong>Name:</strong></td><td><?php echo htmlspecialchars(($_SESSION['Lecturer_form']['first_name'] ?? '') . ' ' . ($_SESSION['Lecturer_form']['last_name'] ?? '')); ?></td></tr>
                    <tr><td><strong>School Email:</strong></td><td><?php echo htmlspecialchars($_SESSION['Lecturer_form']['school_email'] ?? ''); ?></td></tr>
                    <tr><td><strong>Phone:</strong></td><td><?php echo htmlspecialchars($_SESSION['Lecturer_form']['phone'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Employee ID:</strong></td><td><?php echo htmlspecialchars($_SESSION['Lecturer_form']['badge_id'] ?? ''); ?></td></tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <h6 class="text-secondary">Professional Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Degree:</strong></td><td><?php echo htmlspecialchars($_SESSION['Lecturer_form']['degree'] ?? ''); ?></td></tr>
                    <tr><td><strong>Specialization:</strong></td><td><?php echo htmlspecialchars($_SESSION['Lecturer_form']['specialization'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Position:</strong></td><td><?php echo htmlspecialchars($_SESSION['Lecturer_form']['position'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Attendance Method:</strong></td><td><?php echo ucfirst($_SESSION['Lecturer_form']['attendance_method'] ?? 'RFID'); ?></td></tr>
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
                        <i class="fas fa-check"></i> Create Staff
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>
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
const lecturersData = " . $lecturersJson . ";

// Staff search + pagination
(function() {
    const table = document.getElementById('staffTable');
    const searchInput = document.getElementById('searchInput');
    const pageSizeSelect = document.getElementById('staffPageSize');
    const prevBtn = document.getElementById('staffPrevPage');
    const nextBtn = document.getElementById('staffNextPage');
    const pageInfo = document.getElementById('staffPageInfo');

    if (!table || !pageSizeSelect || !prevBtn || !nextBtn || !pageInfo) {
        return;
    }

    const tbody = table.querySelector('tbody');
    if (!tbody) return;
    const allRows = Array.from(tbody.querySelectorAll('tr'));
    if (!allRows.length) return;

    let currentPage = 1;
    let currentSearch = '';

    function getPageSize() {
        const val = parseInt(pageSizeSelect.value, 10);
        return isNaN(val) || val <= 0 ? 10 : val;
    }

    function getFilteredRows() {
        if (!currentSearch) return allRows;
        const term = currentSearch.toLowerCase();
        return allRows.filter(row => row.textContent.toLowerCase().includes(term));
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
})();

function scanRFID() {
    const rfidInput = document.querySelector('[name=\"rfid_tag\"]');
    rfidInput.value = 'RFID_' + Math.random().toString(36).substr(2, 9).toUpperCase();
}

function scanFingerprint() {
    const fpInput = document.querySelector('[name=\"fingerprint_id\"]');
    fpInput.value = 'FP_' + Math.random().toString(36).substr(2, 9).toUpperCase();
}

window.viewStaff = function(staffId) {
    const staff = lecturersData.find(t => t.id == staffId);
    if (!staff) {
        console.warn('Staff not found for modal', staffId);
        return;
    }

    const modalEl = document.getElementById('viewStaffModal');
    if (!modalEl) {
        return;
    }

    const setText = (elementId, value, fallback = 'N/A') => {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = value ? value : fallback;
        }
    };

    const fullName = [staff.first_name, staff.last_name].filter(Boolean).join(' ');
    setText('modalStaffName', fullName || 'N/A');

    // Set avatar in modal
    const avatarImg = document.getElementById('modalStaffAvatar');
    if (avatarImg) {
        const avatarPath = staff.avatar ? ('../' + staff.avatar) : '../assets/img/default-avatar.svg';
        avatarImg.src = avatarPath;
    }

    setText('modalStaffId', staff.employee_id);
    setText('modalStaffEmail', staff.email);
    setText('modalStaffPhone', staff.phone);

    const statusBadge = document.getElementById('modalStaffStatus');
    if (statusBadge) {
        statusBadge.textContent = (staff.user_status || 'N/A').charAt(0).toUpperCase() + (staff.user_status || 'N/A').slice(1);
        statusBadge.className = 'badge ' + (staff.user_status === 'active' ? 'badge-success' : 'badge-warning');
    }

    setText('modalStaffDegree', staff.degree);
    setText('modalStaffSpecialization', staff.specialization);
    setText('modalStaffPosition', staff.position);
    setText('modalStaffAttendance', staff.attendance_method ? staff.attendance_method.toUpperCase() : '');

    // Assignment info (faculty/department)
    const assigned = (staff.faculty_name || staff.department_name) ? 'Assigned' : 'Not assigned';
    setText('modalStaffAssigned', assigned);
    setText('modalStaffFaculty', staff.faculty_name);
    setText('modalStaffDepartment', staff.department_name);

    setText('modalStaffRFID', staff.rfid_tag, 'Not set');
    setText('modalStaffFingerprint', staff.fingerprint_id, 'Not set');

    const formatDateTime = (value) => {
        if (!value) {
            return 'Never';
        }
        return value;
    };

    setText('modalStaffLastLogin', formatDateTime(staff.last_login));
    setText('modalStaffCreatedAt', staff.created_at);

    const editLink = document.getElementById('modalEditLink');
    if (editLink) {
        editLink.href = '?action=edit&id=' + staff.id;
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
    }
}

window.deleteStaff = function(staffId) {
    if (confirm('Are you sure you want to delete this staff member? This action cannot be undone.')) {
        window.location.href = '?action=delete&id=' + staffId;
    }
}

// Open Assign Staff modal
window.assignStaff = function(lecturerId, staffName) {
    var idInput = document.getElementById('assignStaffId');
    var nameSpan = document.getElementById('assignStaffName');
    if (!idInput || !nameSpan) return;

    idInput.value = lecturerId;
    nameSpan.textContent = staffName || '';

    var modalEl = document.getElementById('assignStaffModal');
    if (!modalEl) return;

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
    }
};

// Cascading faculty -> department in Assign Staff modal
document.addEventListener('DOMContentLoaded', function() {
    var facultySelect = document.getElementById('assignFaculty');
    var departmentSelect = document.getElementById('assignDepartment');
    if (!facultySelect || !departmentSelect) return;

    facultySelect.addEventListener('change', function() {
        var facultyId = this.value;
        var options = departmentSelect.querySelectorAll('option');
        options.forEach(function(opt) {
            if (!opt.value) {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            var optFaculty = opt.getAttribute('data-faculty');
            var show = !facultyId || facultyId === optFaculty;
            opt.hidden = !show;
            opt.disabled = !show;
        });

        departmentSelect.value = '';
    });
});
";

require_once 'includes/footer.php';
?>
