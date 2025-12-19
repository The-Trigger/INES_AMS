<?php
$pageTitle = 'Staff & Lecturers';
$pageSubtitle = 'Manage department staff members and lecturers';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;

// Handle POST before header
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start();
    require_once '../includes/header.php';
    // Check if user is director_academics (has access to all departments)
    if (strtolower($userRole) === 'director_academics') {
        $departmentId = null; // null means all departments
        $departmentData = null;
    } elseif (isset($hodSecurity) && $hodSecurity) {
        $departmentId = $hodSecurity->getDepartmentId();
        $departmentData = $hodSecurity->getDepartmentData();
    } else {
        $_SESSION['toast_message'] = 'Access denied. Invalid role or security context.';
        $_SESSION['toast_type'] = 'error';
        header('Location: index.php');
        exit;
    }
    ob_end_clean();
    
    // Handle add action - final submit
    if ($action === 'add' && isset($_POST['final_submit'])) {
        try {
            // Get core fields from multi-step form
            $email = sanitize($_SESSION['Staff_form']['school_email']);
            $username = sanitize($_SESSION['Staff_form']['username'] ?? '');
            $rawPassword = $_SESSION['Staff_form']['password'] ?? '';
            $confirmPassword = $_SESSION['Staff_form']['confirm_password'] ?? '';
            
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
                    header('Location: staffs.php?action=add&step=1');
                    exit;
                }
                
                if (strlen($rawPassword) < 6) {
                    $_SESSION['toast_message'] = 'Password must be at least 6 characters';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: staffs.php?action=add&step=1');
                    exit;
                }
                
                if ($rawPassword !== $confirmPassword) {
                    $_SESSION['toast_message'] = 'Password and Confirm Password do not match';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: staffs.php?action=add&step=1');
                    exit;
                }
            }
            
            // Check if email already exists
            $existingUser = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
            if ($existingUser) {
                $_SESSION['toast_message'] = 'Email address already exists in the system';
                $_SESSION['toast_type'] = 'error';
                header('Location: staffs.php?action=add&step=1');
                exit;
            }
            
            // Check if username already exists
            $existingUsername = $db->fetchRow("SELECT id FROM users WHERE username = ?", [$username]);
            if ($existingUsername) {
                $username = $username . rand(100, 999);
            }
            
            // Check if employee_id already exists
            $employeeId = sanitize($_SESSION['Staff_form']['badge_id']);
            $existingEmployee = $db->fetchRow("SELECT id FROM lecturers WHERE employee_id = ?", [$employeeId]);
            if ($existingEmployee) {
                $_SESSION['toast_message'] = 'Employee ID already exists in the system';
                $_SESSION['toast_type'] = 'error';
                header('Location: staffs.php?action=add&step=1');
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

            // Get department_id - for director_academics, get from form; for department_head, use their department
            $selectedDepartmentId = $departmentId;
            if ($departmentId === null && isset($_SESSION['Staff_form']['department_id'])) {
                $selectedDepartmentId = (int)$_SESSION['Staff_form']['department_id'];
            }
            
            // Get faculty_id from department
            $facultyId = null;
            if ($selectedDepartmentId) {
                $deptData = $db->fetchRow("SELECT faculty_id FROM departments WHERE id = ?", [$selectedDepartmentId]);
                $facultyId = $deptData['faculty_id'] ?? null;
            } elseif (isset($departmentData) && $departmentData) {
                $facultyId = $departmentData['faculty_id'];
            }

            // Create user account first
            $userData = [
                'username' => $username,
                'email' => $email,
                'password' => password_hash($rawPassword, PASSWORD_DEFAULT),
                'role' => 'lecturer',
                'first_name' => sanitize($_SESSION['Staff_form']['first_name']),
                'last_name' => sanitize($_SESSION['Staff_form']['last_name']),
                'phone' => sanitize($_SESSION['Staff_form']['phone']),
                'faculty_id' => $facultyId,
                'department_id' => $selectedDepartmentId,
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
                    'employee_id' => $employeeId,
                    'department_id' => $selectedDepartmentId,
                    'rfid_tag' => sanitize($_SESSION['Staff_form']['rfid_tag']),
                    'fingerprint_id' => sanitize($_SESSION['Staff_form']['fingerprint_id']),
                    'attendance_method' => sanitize($_SESSION['Staff_form']['attendance_method']),
                    'degree' => sanitize($_SESSION['Staff_form']['degree'] ?? ''),
                    'specialization' => sanitize($_SESSION['Staff_form']['specialization'] ?? ''),
                    'position' => sanitize($_SESSION['Staff_form']['position'] ?? ''),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if ($db->insert('lecturers', $data)) {
                    unset($_SESSION['Staff_form']);
                    $_SESSION['toast_message'] = 'Staff member created successfully';
                    $_SESSION['toast_type'] = 'success';
                    header('Location: staffs.php');
                    exit;
                }
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
    }

    // Handle add action - step navigation
    if ($action === 'add' && !isset($_POST['final_submit'])) {
        if (!isset($_SESSION['Staff_form'])) {
            $_SESSION['Staff_form'] = [];
        }

        foreach ($_POST as $key => $value) {
            $_SESSION['Staff_form'][$key] = $value;
        }

        // Redirect to next step
        if ($step < 3) {
            $nextStep = $step + 1;
            header('Location: staffs.php?action=add&step=' . $nextStep);
            exit;
        }
    }

    // Handle edit action
    if ($action === 'edit' && isset($_POST['lecturer_id'], $_POST['user_id'])) {
        try {
            $lecturerId = (int)$_POST['lecturer_id'];
            $userId = (int)$_POST['user_id'];

            // Validate department ownership (skip for director_academics)
            if (strtolower($userRole) !== 'director_academics' && isset($hodSecurity) && $hodSecurity) {
                if (!$hodSecurity->validateDepartmentResource('lecturer', $lecturerId)) {
                    $_SESSION['toast_message'] = 'Access denied: This staff member does not belong to your department';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: staffs.php');
                    exit;
                }
            }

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
                    $filename = 'staff_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                    $targetPath = $uploadDir . $filename;
                    if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                        $userData['avatar'] = 'uploads/profiles/' . $filename;
                    }
                }
            }

            $db->update('users', $userData, 'id = :id', [':id' => $userId]);

            // Update lecturer data
            $data = [
                'employee_id' => sanitize($_POST['badge_id']),
                'rfid_tag' => sanitize($_POST['rfid_tag']),
                'fingerprint_id' => sanitize($_POST['fingerprint_id']),
                'attendance_method' => sanitize($_POST['attendance_method']),
                'degree' => sanitize($_POST['degree'] ?? ''),
                'specialization' => sanitize($_POST['specialization'] ?? ''),
                'position' => sanitize($_POST['position'] ?? '')
            ];

            if ($db->update('lecturers', $data, 'id = :id', [':id' => $lecturerId])) {
                $_SESSION['toast_message'] = 'Staff member updated successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: staffs.php');
                exit;
            } else {
                $_SESSION['toast_message'] = 'Failed to update staff member';
                $_SESSION['toast_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: staffs.php');
        exit;
    }
}

// Load header normally
require_once '../includes/header.php';

// Check if user is director_academics (has access to all departments)
if (strtolower($userRole) === 'director_academics') {
    $departmentId = null; // null means all departments
    $departmentData = null;
} elseif (isset($hodSecurity) && $hodSecurity) {
    $departmentId = $hodSecurity->getDepartmentId();
    $departmentData = $hodSecurity->getDepartmentData();
} else {
    // Use JavaScript redirect since headers may have already been sent
    $_SESSION['toast_message'] = 'Access denied. Invalid role or security context.';
    $_SESSION['toast_type'] = 'error';
    echo '<script>window.location.href = "index.php";</script>';
    exit;
}

// Get department staff
$lecturers = [];
$stats = [];

try {
    if ($departmentId === null) {
        // director_academics: get all staff from all departments
        $lecturers = $db->fetchAll("
            SELECT l.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.avatar,
                   d.name AS department_name
            FROM lecturers l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN departments d ON l.department_id = d.id
            ORDER BY d.name, u.first_name, u.last_name
        ");
    } else {
        // department_head: get staff from specific department
        $lecturers = $db->fetchAll("
            SELECT l.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.avatar,
                   d.name AS department_name
            FROM lecturers l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN departments d ON l.department_id = d.id
            WHERE l.department_id = ?
            ORDER BY u.first_name, u.last_name
        ", [$departmentId]);
    }

    $stats = [
        'total' => count($lecturers),
        'active' => count(array_filter($lecturers, fn($l) => $l['user_status'] === 'active')),
        'inactive' => count(array_filter($lecturers, fn($l) => $l['user_status'] === 'inactive')),
        'professors' => count(array_filter($lecturers, fn($l) => stripos($l['degree'] ?? '', 'PhD') !== false || stripos($l['degree'] ?? '', 'Professor') !== false))
    ];
} catch (Exception $e) {
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'professors' => 0];
}

// Get lecturer for edit mode
$lecturerToEdit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $lecturerId = (int)$_GET['id'];

    // Validate department ownership (skip for director_academics)
    if (strtolower($userRole) !== 'director_academics' && isset($hodSecurity) && $hodSecurity) {
        if (!$hodSecurity->validateDepartmentResource('lecturer', $lecturerId)) {
            $_SESSION['toast_message'] = 'Access denied: This staff member does not belong to your department';
            $_SESSION['toast_type'] = 'error';
            header('Location: staffs.php');
            exit;
        }
    }

    // Build query based on role
    if ($departmentId === null) {
        // director_academics: can edit any staff member
        $lecturerToEdit = $db->fetchRow(
            "SELECT l.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.avatar, u.id as user_id\n"
            . "FROM lecturers l\n"
            . "JOIN users u ON l.user_id = u.id\n"
            . "WHERE l.id = ?",
            [$lecturerId]
        );
    } else {
        // department_head: only staff from their department
        $lecturerToEdit = $db->fetchRow(
            "SELECT l.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.avatar, u.id as user_id\n"
            . "FROM lecturers l\n"
            . "JOIN users u ON l.user_id = u.id\n"
            . "WHERE l.id = ? AND l.department_id = ?",
            [$lecturerId, $departmentId]
        );
    }
}
?>

<?php if ($action === 'list'): ?>

<?php
$metricCards = [
    ['label' => 'Total Staff', 'value' => $stats['total'], 'icon' => 'fas fa-chalkboard-teacher'],
    ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'fas fa-user-check'],
    ['label' => 'Inactive', 'value' => $stats['inactive'], 'icon' => 'fas fa-user-times'],
    ['label' => 'Professors', 'value' => $stats['professors'], 'icon' => 'fas fa-user-graduate']
];
?>
<div class="stats-grid">
    <?php foreach ($metricCards as $metric): ?>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="<?php echo $metric['icon']; ?>"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($metric['value']); ?></h3>
            <p><?php echo strtoupper($metric['label']); ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-chalkboard-teacher"></i> Staff & Lecturers<?php echo $departmentData ? ' - ' . htmlspecialchars($departmentData['name']) : ''; ?>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="staffTable">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Employee ID</th>
                        <th>Phone</th>
                        <th>Degree</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lecturers as $lecturer): ?>
                    <tr>
                        <td>
                            <?php if ($lecturer['avatar']): ?>
                            <img src="../<?php echo htmlspecialchars($lecturer['avatar']); ?>"
                                 alt="Avatar" class="rounded-circle" width="40" height="40">
                            <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($lecturer['first_name'], 0, 1) . substr($lecturer['last_name'], 0, 1)); ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['email']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['employee_id']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['phone']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['degree'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['position'] ?? 'Lecturer'); ?></td>
                        <td>
                            <?php if ($lecturer['user_status'] === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end actions-cell">
                            <div class="action-pill-group">
                                <button type="button" class="action-pill action-pill-view staff-view-btn" title="View"
                                        data-lecturer-name="<?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>"
                                        data-lecturer-email="<?php echo htmlspecialchars($lecturer['email']); ?>"
                                        data-lecturer-id="<?php echo htmlspecialchars($lecturer['employee_id']); ?>"
                                        data-lecturer-phone="<?php echo htmlspecialchars($lecturer['phone']); ?>"
                                        data-lecturer-position="<?php echo htmlspecialchars($lecturer['position'] ?? 'Lecturer'); ?>"
                                        data-lecturer-status="<?php echo htmlspecialchars($lecturer['user_status']); ?>"
                                        data-lecturer-attendance="<?php echo htmlspecialchars($lecturer['attendance_method'] ?? 'RFID'); ?>"
                                        data-lecturer-department="<?php echo htmlspecialchars($lecturer['department_name']); ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="action-pill action-pill-edit" title="Edit"
                                        onclick="location.href='staffs.php?action=edit&id=<?php echo $lecturer['id']; ?>'">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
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
</style>


<script>
if (typeof $ !== 'undefined') {
    $(document).ready(function() {
        if ($.fn.DataTable) {
            $('#staffTable').DataTable({
                order: [[1, 'asc']],
                pageLength: 25
            });
        }

        const staffModalEl = document.getElementById('staffViewModal');
        let staffModalInstance = null;
        if (staffModalEl && typeof bootstrap !== 'undefined') {
            staffModalInstance = new bootstrap.Modal(staffModalEl);
        }

        $('#staffTable').on('click', '.staff-view-btn', function () {
            const btn = this;
            document.getElementById('staffViewName').textContent = btn.dataset.lecturerName || '';
            document.getElementById('staffViewEmail').textContent = btn.dataset.lecturerEmail || '';
            document.getElementById('staffViewEmployee').textContent = btn.dataset.lecturerId || '';
            document.getElementById('staffViewPhone').textContent = btn.dataset.lecturerPhone || '';
            document.getElementById('staffViewPosition').textContent = btn.dataset.lecturerPosition || '';
            document.getElementById('staffViewStatus').textContent = btn.dataset.lecturerStatus || '';
            document.getElementById('staffViewAttendance').textContent = btn.dataset.lecturerAttendance || '';
            document.getElementById('staffViewDepartment').textContent = btn.dataset.lecturerDepartment || '';
            if (staffModalInstance) {
                staffModalInstance.show();
            }
        });
    });
}
</script>

<!-- Staff View Modal -->
<div class="modal fade" id="staffViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staffViewName"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p><strong>Email:</strong> <span id="staffViewEmail"></span></p>
                <p><strong>Employee ID:</strong> <span id="staffViewEmployee"></span></p>
                <p><strong>Phone:</strong> <span id="staffViewPhone"></span></p>
                <p><strong>Position:</strong> <span id="staffViewPosition"></span></p>
                <p><strong>Status:</strong> <span id="staffViewStatus"></span></p>
                <p><strong>Attendance Method:</strong> <span id="staffViewAttendance"></span></p>
                <p><strong>Department:</strong> <span id="staffViewDepartment"></span></p>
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
</style>

<?php elseif ($action === 'add'): ?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-user-plus"></i> Add New Staff Member - Step <?php echo $step; ?> of 3
        </h5>
    </div>
    <div class="card-body">
        <!-- Progress Steps -->
        <div class="mb-4">
            <div class="d-flex justify-content-between">
                <div class="text-center flex-fill">
                    <div class="step-circle <?php echo $step >= 1 ? 'active' : ''; ?>">1</div>
                    <small>Personal Info</small>
                </div>
                <div class="text-center flex-fill">
                    <div class="step-circle <?php echo $step >= 2 ? 'active' : ''; ?>">2</div>
                    <small>Professional Info</small>
                </div>
                <div class="text-center flex-fill">
                    <div class="step-circle <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
                    <small>Attendance & Review</small>
                </div>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <?php if ($step == 1): ?>
            <!-- Step 1: Personal Information -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="first_name" name="first_name"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['first_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="last_name" name="last_name"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['last_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="school_email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="school_email" name="school_email"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['school_email'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['phone'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="badge_id" class="form-label">Employee ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="badge_id" name="badge_id"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['badge_id'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['username'] ?? ''); ?>"
                           placeholder="Leave blank to auto-generate">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Leave blank for default (ines@2003)">
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                           placeholder="Leave blank for default">
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <a href="staffs.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Next <i class="fas fa-arrow-right"></i></button>
            </div>

            <?php elseif ($step == 2): ?>
            <!-- Step 2: Professional Information -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="degree" class="form-label">Degree/Qualification</label>
                    <input type="text" class="form-control" id="degree" name="degree"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['degree'] ?? ''); ?>"
                           placeholder="e.g., PhD, Master's, Bachelor's">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="specialization" class="form-label">Specialization</label>
                    <input type="text" class="form-control" id="specialization" name="specialization"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['specialization'] ?? ''); ?>"
                           placeholder="e.g., Computer Science, Mathematics">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="position" class="form-label">Position</label>
                    <select class="form-control" id="position" name="position">
                        <option value="Lecturer" <?php echo ($_SESSION['Staff_form']['position'] ?? '') === 'Lecturer' ? 'selected' : ''; ?>>Lecturer</option>
                        <option value="Senior Lecturer" <?php echo ($_SESSION['Staff_form']['position'] ?? '') === 'Senior Lecturer' ? 'selected' : ''; ?>>Senior Lecturer</option>
                        <option value="Assistant Professor" <?php echo ($_SESSION['Staff_form']['position'] ?? '') === 'Assistant Professor' ? 'selected' : ''; ?>>Assistant Professor</option>
                        <option value="Associate Professor" <?php echo ($_SESSION['Staff_form']['position'] ?? '') === 'Associate Professor' ? 'selected' : ''; ?>>Associate Professor</option>
                        <option value="Professor" <?php echo ($_SESSION['Staff_form']['position'] ?? '') === 'Professor' ? 'selected' : ''; ?>>Professor</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="avatar" class="form-label">Profile Photo</label>
                    <input type="file" class="form-control" id="avatar" name="avatar" accept="image/*">
                    <small class="text-muted">Optional - JPG, PNG, GIF (Max 2MB)</small>
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <a href="staffs.php?action=add&step=1" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous
                </a>
                <button type="submit" class="btn btn-primary">Next <i class="fas fa-arrow-right"></i></button>
            </div>

            <?php elseif ($step == 3): ?>
            <!-- Step 3: Attendance & Review -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="attendance_method" class="form-label">Attendance Method <span class="text-danger">*</span></label>
                    <select class="form-control" id="attendance_method" name="attendance_method" required>
                        <option value="RFID" <?php echo ($_SESSION['Staff_form']['attendance_method'] ?? 'RFID') === 'RFID' ? 'selected' : ''; ?>>RFID Card</option>
                        <option value="Fingerprint" <?php echo ($_SESSION['Staff_form']['attendance_method'] ?? '') === 'Fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                        <option value="QR" <?php echo ($_SESSION['Staff_form']['attendance_method'] ?? '') === 'QR' ? 'selected' : ''; ?>>QR Code</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="rfid_tag" class="form-label">RFID Tag</label>
                    <input type="text" class="form-control" id="rfid_tag" name="rfid_tag"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['rfid_tag'] ?? ''); ?>"
                           placeholder="Optional">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="fingerprint_id" class="form-label">Fingerprint ID</label>
                    <input type="text" class="form-control" id="fingerprint_id" name="fingerprint_id"
                           value="<?php echo htmlspecialchars($_SESSION['Staff_form']['fingerprint_id'] ?? ''); ?>"
                           placeholder="Optional">
                </div>
            </div>

            <hr>
            <h6>Review Information</h6>
            <div class="alert alert-info">
                <strong>Name:</strong> <?php echo htmlspecialchars(($_SESSION['Staff_form']['first_name'] ?? '') . ' ' . ($_SESSION['Staff_form']['last_name'] ?? '')); ?><br>
                <strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['Staff_form']['school_email'] ?? ''); ?><br>
                <strong>Employee ID:</strong> <?php echo htmlspecialchars($_SESSION['Staff_form']['badge_id'] ?? ''); ?><br>
                <strong>Position:</strong> <?php echo htmlspecialchars($_SESSION['Staff_form']['position'] ?? 'Lecturer'); ?><br>
                <strong>Department:</strong> <?php 
                    $displayDeptName = 'N/A';
                    if ($departmentData && isset($departmentData['name'])) {
                        $displayDeptName = $departmentData['name'];
                    } elseif (isset($_SESSION['Staff_form']['department_id']) && $_SESSION['Staff_form']['department_id']) {
                        $deptInfo = $db->fetchRow("SELECT name FROM departments WHERE id = ?", [(int)$_SESSION['Staff_form']['department_id']]);
                        $displayDeptName = $deptInfo['name'] ?? 'N/A';
                    }
                    echo htmlspecialchars($displayDeptName);
                ?>
            </div>

            <div class="d-flex justify-content-between">
                <a href="staffs.php?action=add&step=2" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous
                </a>
                <button type="submit" name="final_submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Staff Member
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<style>
.step-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e9ecef;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-bottom: 5px;
}
.step-circle.active {
    background: #667eea;
    color: white;
}
.avatar-placeholder {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #667eea;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}
</style>

<?php elseif ($action === 'edit' && $lecturerToEdit): ?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit"></i> Edit Staff Member
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="lecturer_id" value="<?php echo $lecturerToEdit['id']; ?>">
            <input type="hidden" name="user_id" value="<?php echo $lecturerToEdit['user_id']; ?>">

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="first_name" name="first_name"
                           value="<?php echo htmlspecialchars($lecturerToEdit['first_name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="last_name" name="last_name"
                           value="<?php echo htmlspecialchars($lecturerToEdit['last_name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="school_email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="school_email" name="school_email"
                           value="<?php echo htmlspecialchars($lecturerToEdit['email']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($lecturerToEdit['phone']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="badge_id" class="form-label">Employee ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="badge_id" name="badge_id"
                           value="<?php echo htmlspecialchars($lecturerToEdit['employee_id']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="active" <?php echo $lecturerToEdit['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $lecturerToEdit['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="degree" class="form-label">Degree/Qualification</label>
                    <input type="text" class="form-control" id="degree" name="degree"
                           value="<?php echo htmlspecialchars($lecturerToEdit['degree'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="specialization" class="form-label">Specialization</label>
                    <input type="text" class="form-control" id="specialization" name="specialization"
                           value="<?php echo htmlspecialchars($lecturerToEdit['specialization'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="position" class="form-label">Position</label>
                    <select class="form-control" id="position" name="position">
                        <option value="Lecturer" <?php echo ($lecturerToEdit['position'] ?? '') === 'Lecturer' ? 'selected' : ''; ?>>Lecturer</option>
                        <option value="Senior Lecturer" <?php echo ($lecturerToEdit['position'] ?? '') === 'Senior Lecturer' ? 'selected' : ''; ?>>Senior Lecturer</option>
                        <option value="Assistant Professor" <?php echo ($lecturerToEdit['position'] ?? '') === 'Assistant Professor' ? 'selected' : ''; ?>>Assistant Professor</option>
                        <option value="Associate Professor" <?php echo ($lecturerToEdit['position'] ?? '') === 'Associate Professor' ? 'selected' : ''; ?>>Associate Professor</option>
                        <option value="Professor" <?php echo ($lecturerToEdit['position'] ?? '') === 'Professor' ? 'selected' : ''; ?>>Professor</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="attendance_method" class="form-label">Attendance Method <span class="text-danger">*</span></label>
                    <select class="form-control" id="attendance_method" name="attendance_method" required>
                        <option value="RFID" <?php echo ($lecturerToEdit['attendance_method'] ?? 'RFID') === 'RFID' ? 'selected' : ''; ?>>RFID Card</option>
                        <option value="Fingerprint" <?php echo ($lecturerToEdit['attendance_method'] ?? '') === 'Fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                        <option value="QR" <?php echo ($lecturerToEdit['attendance_method'] ?? '') === 'QR' ? 'selected' : ''; ?>>QR Code</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="rfid_tag" class="form-label">RFID Tag</label>
                    <input type="text" class="form-control" id="rfid_tag" name="rfid_tag"
                           value="<?php echo htmlspecialchars($lecturerToEdit['rfid_tag'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="fingerprint_id" class="form-label">Fingerprint ID</label>
                    <input type="text" class="form-control" id="fingerprint_id" name="fingerprint_id"
                           value="<?php echo htmlspecialchars($lecturerToEdit['fingerprint_id'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="avatar" class="form-label">Profile Photo</label>
                    <input type="file" class="form-control" id="avatar" name="avatar" accept="image/*">
                    <small class="text-muted">Leave blank to keep current photo</small>
                    <?php if ($lecturerToEdit['avatar']): ?>
                    <div class="mt-2">
                        <img src="../<?php echo htmlspecialchars($lecturerToEdit['avatar']); ?>"
                             alt="Current Avatar" class="rounded-circle" width="60" height="60">
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="staffs.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Staff Member
                </button>
            </div>
        </form>
    </div>
</div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
