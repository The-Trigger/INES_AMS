<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'User Management';
$pageSubtitle = 'Manage Students, Lecturers, and Staff';

// Load config BEFORE header to handle redirects
require_once '../config/config.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$userType = $_GET['type'] ?? 'students'; // students, staff, admin
$userId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions BEFORE header output
if ($_POST) {
    try {
        if ($action === 'delete' && $userId) {
            // Delete related student record first (if exists), then delete user
            try {
                $db->delete('students', 'user_id = ?', [$userId]);
            } catch (Exception $e) {
                // Ignore if no student record or table not relevant
            }

            if ($db->delete('users', 'id = ?', [$userId])) {
                $_SESSION['toast_message'] = 'User deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete user';
                $_SESSION['toast_type'] = 'error';
            }

            header('Location: ?type=' . $userType);
            exit;
        } elseif ($action === 'reset_password' && $userId) {
            $newPassword = generateRandomString(8);
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            if ($db->update('users', ['password' => $hashedPassword], 'id = ?', [$userId])) {
                $message = "Password reset successfully. New password: $newPassword";
                $messageType = 'success';
            }
        } elseif ($action === 'reset_password_custom' && $userId) {
            // Handle custom password reset from modal
            $newPassword = $_POST['new_password'] ?? null;
            $confirmPassword = $_POST['confirm_password'] ?? null;
            
            if (!$newPassword || !$confirmPassword) {
                $_SESSION['toast_message'] = 'Please enter both password fields';
                $_SESSION['toast_type'] = 'error';
            } elseif ($newPassword !== $confirmPassword) {
                $_SESSION['toast_message'] = 'Passwords do not match';
                $_SESSION['toast_type'] = 'error';
            } elseif (strlen($newPassword) < 6) {
                $_SESSION['toast_message'] = 'Password must be at least 6 characters';
                $_SESSION['toast_type'] = 'error';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($db->update('users', ['password' => $hashedPassword], 'id = ?', [$userId])) {
                    $_SESSION['toast_message'] = 'Password reset successfully';
                    $_SESSION['toast_type'] = 'success';
                    header('Location: ?type=' . $userType);
                    exit;
                } else {
                    $_SESSION['toast_message'] = 'Failed to reset password';
                    $_SESSION['toast_type'] = 'error';
                }
            }
            header('Location: ?type=' . $userType);
            exit;
        } elseif ($action === 'generate_qr' && $userId) {
            $qrCode = generateQRCode($userId, ['type' => $userType]);
            if ($db->update('users', ['qr_code' => $qrCode], 'id = ?', [$userId])) {
                $message = 'QR code generated successfully';
                $messageType = 'success';
            }
        } elseif ($action === 'assign_student' && $userId) {
            // Handle student assignment to faculty/department/class
            $facultyId = $_POST['faculty_id'] ?? null;
            $departmentId = $_POST['department_id'] ?? null;
            $classId = $_POST['class_id'] ?? null;
            $yearOfStudy = $_POST['year_of_study'] ?? null;
            
            if (!$facultyId || !$departmentId || !$classId || !$yearOfStudy) {
                $_SESSION['toast_message'] = 'Please select all required fields';
                $_SESSION['toast_type'] = 'error';
                header('Location: ?type=students');
                exit;
            } else {
                // Update students table with assignment
                $result = $db->update('students', [
                    'faculty_id' => $facultyId,
                    'department_id' => $departmentId,
                    'class_id' => $classId,
                    'year_of_study' => $yearOfStudy,
                    'assigned_status' => 'assigned'
                ], 'user_id = ?', [$userId]);
                
                if ($result) {
                    $_SESSION['toast_message'] = 'Student assigned successfully';
                    $_SESSION['toast_type'] = 'success';
                } else {
                    $_SESSION['toast_message'] = 'Failed to assign student';
                    $_SESSION['toast_type'] = 'error';
                }
            }
            header('Location: ?type=students');
            exit;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Include header AFTER handling redirects
require_once 'includes/header.php';

// Get users and statistics
$users = [];
$stats = [];
try {
    if ($userType === 'students') {
        // Fetch students from users table with role = 'student'
        $users = $db->fetchAll("
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status as user_status, 
                   u.last_login, u.role, u.id as user_id,
                   s.registration_number, s.rfid_tag, s.fingerprint_id, s.qr_code, s.assigned_status,
                   c.name as class_name, d.name as department_name, f.name as faculty_name,
                   s.id as student_id
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN classes c ON s.class_id = c.id
            LEFT JOIN departments d ON s.department_id = d.id
            LEFT JOIN faculties f ON s.faculty_id = f.id
            WHERE u.role = 'student'
            ORDER BY u.first_name, u.last_name
        ");
        
        $stats = [
            'total' => $db->count('users', 'role = ?', ['student']),
            'active' => $db->count('users', 'role = ? AND status = ?', ['student', 'active']),
            'inactive' => $db->count('users', 'role = ? AND status = ?', ['student', 'inactive']),
            'departments' => count($db->fetchAll("SELECT DISTINCT d.id FROM users u LEFT JOIN students s ON u.id = s.user_id LEFT JOIN departments d ON s.department_id = d.id WHERE u.role = ? AND d.id IS NOT NULL", ['student']))
        ];
    } elseif ($userType === 'staff') {
        // Fetch staff from users table with staff roles (lecturer, finance, staff, etc.)
        $staffRoles = ['lecturer', 'staff', 'finance', 'faculty_head', 'department_head', 'department_secretary', 
                      'faculty_secretary', 'finance_secretary', 'examinator', 'blog_manager', 'internal_security_officer', 
                      'ict_director', 'director_academics', 'lecturer_supervisor', 'student_supporter', 'finance_assistant'];
        
        $placeholders = implode(',', array_fill(0, count($staffRoles), '?'));
        $users = $db->fetchAll("
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status as user_status, 
                   u.last_login, u.role, u.id as user_id,
                   d.name as department_name, f.name as faculty_name
            FROM users u
            LEFT JOIN departments d ON u.department_id = d.id
            LEFT JOIN faculties f ON u.faculty_id = f.id
            WHERE u.role IN ($placeholders)
            ORDER BY u.first_name, u.last_name
        ", $staffRoles);
        
        $stats = [
            'total' => $db->count('users', 'role IN (' . $placeholders . ')', $staffRoles),
            'active' => $db->count('users', 'role IN (' . $placeholders . ') AND status = ?', array_merge($staffRoles, ['active'])),
            'inactive' => $db->count('users', 'role IN (' . $placeholders . ') AND status = ?', array_merge($staffRoles, ['inactive'])),
            'departments' => count($db->fetchAll("SELECT DISTINCT department_id FROM users WHERE role IN (" . $placeholders . ") AND department_id IS NOT NULL", $staffRoles))
        ];
    } else { // admin tab
        // Fetch admin users from users table with role = 'super_admin' or 'admin'
        $adminRoles = ['super_admin', 'admin'];
        $placeholders = implode(',', array_fill(0, count($adminRoles), '?'));
        
        $users = $db->fetchAll("
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status as user_status, 
                   u.last_login, u.role, u.id as user_id,
                   d.name as department_name, f.name as faculty_name
            FROM users u
            LEFT JOIN departments d ON u.department_id = d.id
            LEFT JOIN faculties f ON u.faculty_id = f.id
            WHERE u.role IN ($placeholders)
            ORDER BY u.first_name, u.last_name
        ", $adminRoles);
        
        $stats = [
            'total' => $db->count('users', 'role IN (' . $placeholders . ')', $adminRoles),
            'active' => $db->count('users', 'role IN (' . $placeholders . ') AND status = ?', array_merge($adminRoles, ['active'])),
            'inactive' => $db->count('users', 'role IN (' . $placeholders . ') AND status = ?', array_merge($adminRoles, ['inactive'])),
            'departments' => 0
        ];
    }
} catch (Exception $e) {
    $users = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'departments' => 0];
}
?>

<!-- Toast Notification Container -->
<div id="toastContainer" class="toast-container"></div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- User Type Selector -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?type=students" class="btn btn-<?php echo $userType === 'students' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-user-graduate"></i> Students
            </a>
            <a href="?type=staff" class="btn btn-<?php echo $userType === 'staff' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-users-cog"></i> Staff
            </a>
            <a href="?type=admin" class="btn btn-<?php echo $userType === 'admin' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-shield-alt"></i> Admin
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-users"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total <?php echo ucfirst($userType); ?></div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['active']); ?></div>
            <div class="stats-card-label">Active</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-pause-circle"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['inactive']); ?></div>
            <div class="stats-card-label">Inactive</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-sitemap"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['departments']); ?></div>
            <div class="stats-card-label">Departments</div>
        </div>
    </div>
</div>

<!-- User Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $userType === 'students' ? 'user-graduate' : ($userType === 'lecturers' ? 'chalkboard-Lecturer' : 'users-cog'); ?> text-primary"></i>
            <?php echo ucfirst($userType); ?> Management
        </h5>
    </div>
    
    <!-- Filter Section for Students -->
    <?php if ($userType === 'students'): ?>
    <div class="card-body border-bottom">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Faculty</label>
                <select class="form-select" id="filterFaculty" onchange="loadFilterDepartments()">
                    <option value="">All Faculties</option>
                    <?php 
                    try {
                        $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
                        foreach ($faculties as $faculty) {
                            echo '<option value="' . $faculty['id'] . '">' . htmlspecialchars($faculty['name']) . '</option>';
                        }
                    } catch (Exception $e) {
                        echo '<option disabled>Error loading faculties</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Department</label>
                <select class="form-select" id="filterDepartment" onchange="loadFilterClasses()">
                    <option value="">All Departments</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Class</label>
                <select class="form-select" id="filterClass">
                    <option value="">All Classes</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button class="btn btn-primary w-100" onclick="applyStudentFilters()">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <button class="btn btn-outline-secondary" onclick="resetStudentFilters()">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="card-body d-flex justify-content-between align-items-center border-bottom">
        <div class="d-flex gap-2">
            <div class="input-group" style="width: 300px;">
                <input type="text" class="form-control" id="searchInput" placeholder="Search <?php echo $userType; ?>...">
                <button class="btn btn-outline-secondary" type="button" onclick="searchUsers()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-filter"></i> Status
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="filterByStatus('all')">All Users</a></li>
                    <li><a class="dropdown-item" href="#" onclick="filterByStatus('active')">Active Only</a></li>
                    <li><a class="dropdown-item" href="#" onclick="filterByStatus('inactive')">Inactive Only</a></li>
                </ul>
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <label class="form-label mb-0">Show:</label>
            <select class="form-select" id="rowsPerPage" style="width: auto;" onchange="changeRowsPerPage()">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="500">500+</option>
            </select>
            <span class="text-muted">entries</span>
            <a href="<?php echo $userType; ?>.php?action=add" class="btn btn-primary ms-2">
                <i class="fas fa-plus"></i>
                Add <?php echo ucfirst(substr($userType, 0, -1)); ?>
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($users)): ?>
            <div class="text-center py-5">
                <i class="fas fa-<?php echo $userType === 'students' ? 'user-graduate' : ($userType === 'lecturers' ? 'chalkboard-Lecturer' : 'users-cog'); ?> fa-3x text-muted mb-3"></i>
                <h5>No <?php echo ucfirst($userType); ?> Found</h5>
                <p class="text-muted">Start by adding your first <?php echo substr($userType, 0, -1); ?> to the system.</p>
                <a href="<?php echo $userType; ?>.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add First <?php echo ucfirst(substr($userType, 0, -1)); ?>
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="usersTable">
                    <thead>
                        <tr>
                            <th>User Info</th>
                            <th>Contact</th>
                            <th><?php echo $userType === 'students' ? 'Academic Info' : 'Department'; ?></th>
                            <th>Attendance Methods</th>
                            <th>Assigned Status</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr data-status="<?php echo $user['user_status']; ?>">
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar me-3">
                                        <img src="<?php echo getUserAvatar($user['user_id'], $user['email']); ?>" 
                                             class="rounded-circle" width="40" height="40">
                                    </div>
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                        <small class="text-muted">
                                            <?php if ($userType === 'students'): ?>
                                                Reg: <?php echo htmlspecialchars($user['registration_number'] ?? 'N/A'); ?>
                                            <?php else: ?>
                                                ID: <?php echo htmlspecialchars($user['employee_id'] ?? $user['staff_id'] ?? 'N/A'); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="contact-info">
                                    <small class="text-muted">
                                        <i class="fas fa-envelope"></i>
                                        <?php echo htmlspecialchars($user['email']); ?><br>
                                        <?php if ($user['phone']): ?>
                                            <i class="fas fa-phone"></i>
                                            <?php echo htmlspecialchars($user['phone']); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </td>
                            <td>
                                <?php if ($userType === 'students'): ?>
                                    <div class="academic-info">
                                        <?php if ($user['class_name']): ?>
                                            <strong><?php echo htmlspecialchars($user['class_name']); ?></strong><br>
                                        <?php endif; ?>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($user['department_name'] ?? 'No Department'); ?><br>
                                            <?php echo htmlspecialchars($user['faculty_name'] ?? 'No Faculty'); ?>
                                        </small>
                                    </div>
                                <?php else: ?>
                                    <span class="badge badge-info">
                                        <?php echo htmlspecialchars($user['department_name'] ?? 'No Department'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="attendance-methods">
                                    <?php if (!empty($user['rfid_tag'])): ?>
                                        <span class="badge badge-success me-1" title="RFID: <?php echo $user['rfid_tag']; ?>">
                                            <i class="fas fa-id-card"></i>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($user['fingerprint_id'])): ?>
                                        <span class="badge badge-info me-1" title="Fingerprint ID: <?php echo $user['fingerprint_id']; ?>">
                                            <i class="fas fa-fingerprint"></i>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($user['qr_code'])): ?>
                                        <span class="badge badge-warning me-1" title="QR Code Available">
                                            <i class="fas fa-qrcode"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php 
                                    $assignedStatus = $user['assigned_status'] ?? 'not_assigned';
                                    // Use green for assigned and red for not assigned
                                    $badgeClass = $assignedStatus === 'assigned' ? 'success' : 'danger';
                                    $statusLabel = $assignedStatus === 'assigned' ? '✓ Assigned' : '✗ Not Assigned';
                                ?>
                                <span class="badge badge-<?php echo $badgeClass; ?>">
                                    <?php echo $statusLabel; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $user['user_status'] === 'active' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($user['user_status']); ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo $user['last_login'] ? timeAgo($user['last_login']) : 'Never'; ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewUser(<?php echo $user['id']; ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="<?php echo $userType; ?>.php?action=edit&id=<?php echo $user['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($userType === 'students'): ?>
                                    <button class="btn btn-sm btn-outline-secondary" 
                                            onclick="assignStudent(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" title="Assign Faculty/Department">
                                        <i class="fas fa-link"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-warning" 
                                            onclick="resetPassword(<?php echo $user['user_id']; ?>)" title="Reset Password">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success" 
                                            onclick="generateQR(<?php echo $user['user_id']; ?>)" title="Generate QR">
                                        <i class="fas fa-qrcode"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="deleteUser(<?php echo $user['id']; ?>)" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- User Details Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userModalBody">
                <!-- User details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="resetPasswordForm" method="POST">
                <input type="hidden" id="resetPasswordUserId" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" class="form-control" id="newPassword" name="new_password" placeholder="Leave empty to use default: ines@2003">
                        <small class="text-muted">If left empty, default password "ines@2003" will be used</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" placeholder="Confirm password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitResetPassword()">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Student Modal -->
<div class="modal fade" id="assignStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Student - <span id="assignStudentName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignStudentForm" method="POST">
                <input type="hidden" id="assignStudentId" name="id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Faculty *</label>
                                <select class="form-select" id="assignFaculty" onchange="loadAssignDepartments()">
                                    <option value="">Select Faculty</option>
                                    <?php 
                                    try {
                                        $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
                                        foreach ($faculties as $faculty) {
                                            echo '<option value="' . $faculty['id'] . '">' . htmlspecialchars($faculty['name']) . '</option>';
                                        }
                                    } catch (Exception $e) {
                                        echo '<option disabled>Error loading faculties</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Department *</label>
                                <select class="form-select" id="assignDepartment" onchange="loadAssignClasses()">
                                    <option value="">Select Department</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Class *</label>
                                <select class="form-select" id="assignClass">
                                    <option value="">Select Class</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-select" id="assignYear">
                            <option value="">Select Year</option>
                            <option value="1">Year 1</option>
                            <option value="2">Year 2</option>
                            <option value="3">Year 3</option>
                            <option value="4">Year 4</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitAssignStudent()">Assign Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.user-avatar img {
    object-fit: cover;
}

.contact-info {
    line-height: 1.6;
}

.academic-info {
    line-height: 1.4;
}

.attendance-methods .badge {
    font-size: 0.75rem;
}

.btn-group .btn {
    border-radius: 0;
}

.btn-group .btn:first-child {
    border-top-left-radius: var(--border-radius);
    border-bottom-left-radius: var(--border-radius);
}

.btn-group .btn:last-child {
    border-top-right-radius: var(--border-radius);
    border-bottom-right-radius: var(--border-radius);
}

/* Toast Notification Styling */
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.toast-notification {
    min-width: 300px;
    padding: 16px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease-out;
    font-weight: 500;
}

.toast-notification.success {
    background-color: #28a745;
    color: white;
    border-left: 4px solid #1e7e34;
}

.toast-notification.error {
    background-color: #dc3545;
    color: white;
    border-left: 4px solid #bd2130;
}

.toast-notification.info {
    background-color: #17a2b8;
    color: white;
    border-left: 4px solid #0c5460;
}

.toast-notification .toast-icon {
    font-size: 18px;
}

.toast-notification .toast-message {
    flex: 1;
}

.toast-notification .toast-close {
    background: none;
    border: none;
    color: inherit;
    font-size: 20px;
    cursor: pointer;
    padding: 0;
    opacity: 0.7;
    transition: opacity 0.2s;
}

.toast-notification .toast-close:hover {
    opacity: 1;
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

.toast-notification.removing {
    animation: slideOut 0.3s ease-out;
}
</style>

<?php
$inlineJS = "
document.addEventListener('DOMContentLoaded', function() {
    initializeSearch();
    initializeFilters();
    showSessionToast();
});

function showSessionToast() {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    // Check for SESSION toast message
    const toastMessage = document.body.getAttribute('data-toast-message');
    const toastType = document.body.getAttribute('data-toast-type');
    
    if (toastMessage) {
        showToast(toastMessage, toastType || 'info');
    }
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = 'toast-notification ' + type;
    
    let icon = 'fa-info-circle';
    if (type === 'success') icon = 'fa-check-circle';
    if (type === 'error') icon = 'fa-exclamation-circle';
    
    toast.innerHTML = `
        <i class=\"fas \${icon} toast-icon\"></i>
        <span class=\"toast-message\">\${message}</span>
        <button class=\"toast-close\" onclick=\"this.parentElement.remove()\">×</button>
    `;
    
    container.appendChild(toast);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
}

function initializeSearch() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#usersTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
}

function initializeFilters() {
    // Filter functionality is handled by filterUsers function
}

function filterByStatus(status) {
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        if (status === 'all') {
            row.style.display = '';
        } else {
            const rowStatus = row.getAttribute('data-status');
            row.style.display = rowStatus === status ? '' : 'none';
        }
    });
}

function changeRowsPerPage() {
    const rowsPerPage = document.getElementById('rowsPerPage').value;
    const rows = document.querySelectorAll('#usersTable tbody tr');
    const limit = rowsPerPage === '500' ? rows.length : parseInt(rowsPerPage);
    
    rows.forEach((row, index) => {
        row.style.display = index < limit ? '' : 'none';
    });
}

function searchUsers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}

function loadFilterDepartments() {
    const facultyId = document.getElementById('filterFaculty').value;
    const departmentSelect = document.getElementById('filterDepartment');
    
    departmentSelect.innerHTML = '<option value=\"\">All Departments</option>';
    
    if (!facultyId) return;
    
    fetch('../api/get-departments.php?faculty_id=' + facultyId)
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

function loadFilterClasses() {
    const departmentId = document.getElementById('filterDepartment').value;
    const classSelect = document.getElementById('filterClass');
    
    classSelect.innerHTML = '<option value=\"\">All Classes</option>';
    
    if (!departmentId) return;
    
    fetch('../api/get-classes.php?department_id=' + departmentId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes) {
                data.classes.forEach(cls => {
                    const option = document.createElement('option');
                    option.value = cls.id;
                    option.textContent = cls.name;
                    classSelect.appendChild(option);
                });
            }
        })
        .catch(error => console.error('Error loading classes:', error));
}

function applyStudentFilters() {
    const facultyId = document.getElementById('filterFaculty').value;
    const departmentId = document.getElementById('filterDepartment').value;
    const classId = document.getElementById('filterClass').value;
    
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        let show = true;
        
        // Check faculty filter
        if (facultyId) {
            const facultyCell = row.querySelector('td:nth-child(3)');
            if (facultyCell && !facultyCell.textContent.includes(document.querySelector('#filterFaculty option:checked').textContent)) {
                show = false;
            }
        }
        
        // Check department filter
        if (departmentId && show) {
            const deptCell = row.querySelector('td:nth-child(3)');
            if (deptCell && !deptCell.textContent.includes(document.querySelector('#filterDepartment option:checked').textContent)) {
                show = false;
            }
        }
        
        // Check class filter
        if (classId && show) {
            const classCell = row.querySelector('td:nth-child(3)');
            if (classCell && !classCell.textContent.includes(document.querySelector('#filterClass option:checked').textContent)) {
                show = false;
            }
        }
        
        row.style.display = show ? '' : 'none';
    });
}

function resetStudentFilters() {
    document.getElementById('filterFaculty').value = '';
    document.getElementById('filterDepartment').value = '';
    document.getElementById('filterDepartment').innerHTML = '<option value=\"\">All Departments</option>';
    document.getElementById('filterClass').value = '';
    document.getElementById('filterClass').innerHTML = '<option value=\"\">All Classes</option>';
    document.getElementById('searchInput').value = '';
    
    const rows = document.querySelectorAll('#usersTable tbody tr');
    rows.forEach(row => {
        row.style.display = '';
    });
}

function viewUser(userId) {
    const userType = document.body.getAttribute('data-user-type') || 'students';
    fetch('../admin/api/user-details.php?id=' + userId + '&type=' + userType)
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            if (data.success && data.html) {
                document.getElementById('userModalBody').innerHTML = data.html;
                new bootstrap.Modal(document.getElementById('userModal')).show();
            } else {
                alert('Error: ' + (data.message || 'Could not load user details'));
            }
        })
        .catch(error => {
            console.error('Error loading user details:', error);
            alert('Error loading user details: ' + error.message);
        });
}

function resetPassword(userId) {
    // Show reset password modal
    document.getElementById('resetPasswordUserId').value = userId;
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}

function submitResetPassword() {
    const userId = document.getElementById('resetPasswordUserId').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Use default password if empty
    const password = newPassword || 'ines@2003';
    const confirmPwd = confirmPassword || 'ines@2003';
    
    // Validate
    if (newPassword && newPassword.length < 6) {
        alert('Password must be at least 6 characters');
        return;
    }
    
    if (newPassword && password !== confirmPwd) {
        alert('Passwords do not match');
        return;
    }
    
    // Submit form
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '?action=reset_password_custom&id=' + userId;
    
    const inputPassword = document.createElement('input');
    inputPassword.type = 'hidden';
    inputPassword.name = 'new_password';
    inputPassword.value = password;
    
    const inputConfirm = document.createElement('input');
    inputConfirm.type = 'hidden';
    inputConfirm.name = 'confirm_password';
    inputConfirm.value = confirmPwd;
    
    form.appendChild(inputPassword);
    form.appendChild(inputConfirm);
    document.body.appendChild(form);
    form.submit();
}

function generateQR(userId) {
    if (confirm('Generate new QR code for this user?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '?action=generate_qr&id=' + userId + '&type=" . $userType . "';
        document.body.appendChild(form);
        form.submit();
    }
}

function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '?action=delete&id=' + userId + '&type=" . $userType . "';
        document.body.appendChild(form);
        form.submit();
    }
}

function assignStudent(studentId, studentName) {
    document.getElementById('assignStudentId').value = studentId;
    document.getElementById('assignStudentName').textContent = studentName;
    document.getElementById('assignFaculty').value = '';
    document.getElementById('assignDepartment').innerHTML = '<option value=\"\">Select Department</option>';
    document.getElementById('assignClass').innerHTML = '<option value=\"\">Select Class</option>';
    document.getElementById('assignYear').value = '';
    new bootstrap.Modal(document.getElementById('assignStudentModal')).show();
}

function loadAssignDepartments() {
    const facultyId = document.getElementById('assignFaculty').value;
    const departmentSelect = document.getElementById('assignDepartment');
    
    departmentSelect.innerHTML = '<option value=\"\">Select Department</option>';
    
    if (!facultyId) return;
    
    fetch('../api/get-departments.php?faculty_id=' + facultyId)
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

function loadAssignClasses() {
    const departmentId = document.getElementById('assignDepartment').value;
    const classSelect = document.getElementById('assignClass');
    
    classSelect.innerHTML = '<option value=\"\">Select Class</option>';
    
    if (!departmentId) return;
    
    fetch('../api/get-classes.php?department_id=' + departmentId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes) {
                data.classes.forEach(cls => {
                    const option = document.createElement('option');
                    option.value = cls.id;
                    option.textContent = cls.name;
                    classSelect.appendChild(option);
                });
            }
        })
        .catch(error => console.error('Error loading classes:', error));
}

function submitAssignStudent() {
    const studentId = document.getElementById('assignStudentId').value;
    const facultyId = document.getElementById('assignFaculty').value;
    const departmentId = document.getElementById('assignDepartment').value;
    const classId = document.getElementById('assignClass').value;
    const year = document.getElementById('assignYear').value;
    
    if (!facultyId || !departmentId || !classId || !year) {
        alert('Please select all required fields');
        return;
    }
    
    // Submit form
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '?action=assign_student&id=' + studentId;
    
    const inputFaculty = document.createElement('input');
    inputFaculty.type = 'hidden';
    inputFaculty.name = 'faculty_id';
    inputFaculty.value = facultyId;
    
    const inputDept = document.createElement('input');
    inputDept.type = 'hidden';
    inputDept.name = 'department_id';
    inputDept.value = departmentId;
    
    const inputClass = document.createElement('input');
    inputClass.type = 'hidden';
    inputClass.name = 'class_id';
    inputClass.value = classId;
    
    const inputYear = document.createElement('input');
    inputYear.type = 'hidden';
    inputYear.name = 'year_of_study';
    inputYear.value = year;
    
    form.appendChild(inputFaculty);
    form.appendChild(inputDept);
    form.appendChild(inputClass);
    form.appendChild(inputYear);
    document.body.appendChild(form);
    form.submit();
}
";

require_once 'includes/footer.php';
?>
