<?php
/**
 * Departments Management - Faculty (Dean) Role
 * List departments, CRUD operations, and lecturer management
 */

$pageTitle = 'Departments';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Departments', 'url' => 'departments.php']
];
require_once '../includes/header.php';

// Check access
if (!RoleAccess::hasAccess($currentUser['role'], 'departments')) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}

// Check if user is Faculty Head/Dean
$isFacultyHead = in_array(strtolower($currentUser['role']), ['faculty_head', 'dean', 'faculty_secretary'], true);

if (!$isFacultyHead) {
    $_SESSION['toast_message'] = 'Access denied. Faculty role required.';
    $_SESSION['toast_type'] = 'error';
    header('Location: dashboard.php');
    exit;
}

// Initialize FacultySecurity
require_once __DIR__ . '/../../config/functions.php';
$facultySecurity = new FacultySecurity();
$facultySecurity->validateAccess();

$db = $facultySecurity->getDatabase();
$facultyId = $facultySecurity->getFacultyId();
$facultyData = $facultySecurity->getFacultyData();

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_department') {
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $hod_name = trim($_POST['hod_name'] ?? '');
        $hod_email = trim($_POST['hod_email'] ?? '');
        $hod_phone = trim($_POST['hod_phone'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($name && $code) {
            $data = [
                'faculty_id' => $facultyId,
                'name' => $name,
                'code' => $code,
                'description' => $description,
                'hod_name' => $hod_name,
                'hod_email' => $hod_email,
                'hod_phone' => $hod_phone,
                'location' => $location,
                'status' => $status
            ];

            $db->insert('departments', $data);
            $_SESSION['toast_message'] = 'Department created successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Name and code are required';
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: departments.php');
        exit;
    }

    elseif ($action === 'update_department') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0 && $facultySecurity->canAccessDepartment($id)) {
            $update = [
                'name' => trim($_POST['name'] ?? ''),
                'code' => trim($_POST['code'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'hod_name' => trim($_POST['hod_name'] ?? ''),
                'hod_email' => trim($_POST['hod_email'] ?? ''),
                'hod_phone' => trim($_POST['hod_phone'] ?? ''),
                'location' => trim($_POST['location'] ?? ''),
                'status' => in_array($_POST['status'] ?? 'active', ['active', 'inactive']) ? $_POST['status'] : 'active'
            ];

            $db->update('departments', $update, 'id = ?', [$id]);
            $_SESSION['toast_message'] = 'Department updated successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Invalid department or access denied';
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: departments.php');
        exit;
    }

    elseif ($action === 'delete_department') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0 && $facultySecurity->canAccessDepartment($id)) {
            $db->delete('departments', 'id = ?', [$id]);
            $_SESSION['toast_message'] = 'Department deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Invalid department or access denied';
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: departments.php');
        exit;
    }

    elseif ($action === 'assign_lecturer') {
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $lecturerId = (int)($_POST['lecturer_id'] ?? 0);

        if ($departmentId > 0 && $lecturerId > 0 && $facultySecurity->canAccessDepartment($departmentId)) {
            // Update lecturer's department
            $db->update('lecturers', ['department_id' => $departmentId], 'id = ?', [$lecturerId]);

            // Also update user's faculty_id and department_id
            $lecturer = $db->fetchRow("SELECT user_id FROM lecturers WHERE id = ?", [$lecturerId]);
            if ($lecturer) {
                $db->update('users', [
                    'faculty_id' => $facultyId,
                    'department_id' => $departmentId
                ], 'id = ?', [$lecturer['user_id']]);
            }

            $_SESSION['toast_message'] = 'Lecturer assigned successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Invalid data or access denied';
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: departments.php?dept_id=' . $departmentId);
        exit;
    }

    elseif ($action === 'remove_lecturer') {
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $lecturerId = (int)($_POST['lecturer_id'] ?? 0);

        if ($departmentId > 0 && $lecturerId > 0 && $facultySecurity->canAccessDepartment($departmentId)) {
            // Remove lecturer's department assignment
            $db->update('lecturers', ['department_id' => null], 'id = ?', [$lecturerId]);

            // Also update user's department_id
            $lecturer = $db->fetchRow("SELECT user_id FROM lecturers WHERE id = ?", [$lecturerId]);
            if ($lecturer) {
                $db->update('users', ['department_id' => null], 'id = ?', [$lecturer['user_id']]);
            }

            $_SESSION['toast_message'] = 'Lecturer removed successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Invalid data or access denied';
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: departments.php?dept_id=' . $departmentId);
        exit;
    }
}

// Get selected department ID
$selectedDeptId = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;
$selectedDept = null;

// Get all departments in faculty
$departments = $facultySecurity->getAssignedDepartments(true);

// If a department is selected, get its details
if ($selectedDeptId && $facultySecurity->canAccessDepartment($selectedDeptId)) {
    $selectedDept = $db->fetchRow(
        "SELECT d.*,
                COUNT(DISTINCT c.id) as class_count,
                COUNT(DISTINCT s.id) as student_count,
                COUNT(DISTINCT m.id) as module_count
         FROM departments d
         LEFT JOIN classes c ON c.department_id = d.id AND c.status = 'active'
         LEFT JOIN students s ON s.department_id = d.id AND s.status = 'active'
         LEFT JOIN modules m ON m.department_id = d.id AND m.status = 'active'
         WHERE d.id = ?
         GROUP BY d.id",
        [$selectedDeptId]
    );

    // Get lecturers in this department
    if ($selectedDept) {
        $departmentLecturers = $db->fetchAll(
            "SELECT l.*, u.first_name, u.last_name, u.email, u.phone
             FROM lecturers l
             JOIN users u ON l.user_id = u.id
             WHERE l.department_id = ? AND l.status = 'active'
             ORDER BY u.last_name, u.first_name",
            [$selectedDeptId]
        );
    }

    // Get available lecturers (not assigned to any department in this faculty)
    $availableLecturers = $db->fetchAll(
        "SELECT l.*, u.first_name, u.last_name, u.email
         FROM lecturers l
         JOIN users u ON l.user_id = u.id
         WHERE (l.department_id IS NULL OR l.department_id NOT IN (
             SELECT id FROM departments WHERE faculty_id = ?
         ))
         AND l.status = 'active'
         ORDER BY u.last_name, u.first_name",
        [$facultyId]
    );
}
?>

<div class="container-fluid">
    <div class="row">
        <!-- Left Sidebar - Department List -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-building"></i> Departments</h5>
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($departments)): ?>
                            <div class="list-group-item text-center text-muted">
                                <i class="fas fa-inbox"></i><br>
                                No departments found
                            </div>
                        <?php else: ?>
                            <?php foreach ($departments as $dept): ?>
                                <a href="?dept_id=<?php echo $dept['id']; ?>"
                                   class="list-group-item list-group-item-action <?php echo ($selectedDeptId == $dept['id']) ? 'active' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($dept['name']); ?></h6>
                                            <small class="<?php echo ($selectedDeptId == $dept['id']) ? 'text-white-50' : 'text-muted'; ?>">
                                                <?php echo htmlspecialchars($dept['code']); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo $dept['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo $dept['student_count']; ?> students
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Content - Department Details -->
        <div class="col-md-9">
            <?php if ($selectedDept): ?>
                <!-- Department Details Card -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-building text-primary"></i>
                            <?php echo htmlspecialchars($selectedDept['name']); ?>
                            <span class="badge bg-<?php echo $selectedDept['status'] === 'active' ? 'success' : 'secondary'; ?> ms-2">
                                <?php echo ucfirst($selectedDept['status']); ?>
                            </span>
                        </h4>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary" onclick="openEditDepartment(<?php echo $selectedDept['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteDepartment(<?php echo $selectedDept['id']; ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">Department Information</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="text-muted" width="120">Code:</td>
                                        <td><strong><?php echo htmlspecialchars($selectedDept['code']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Description:</td>
                                        <td><?php echo htmlspecialchars($selectedDept['description'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Location:</td>
                                        <td><?php echo htmlspecialchars($selectedDept['location'] ?: 'N/A'); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">Head of Department</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="text-muted" width="120">Name:</td>
                                        <td><?php echo htmlspecialchars($selectedDept['hod_name'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Email:</td>
                                        <td><?php echo htmlspecialchars($selectedDept['hod_email'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Phone:</td>
                                        <td><?php echo htmlspecialchars($selectedDept['hod_phone'] ?: 'N/A'); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Statistics -->
                        <div class="row g-3 mt-2">
                            <div class="col-md-4">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?php echo $selectedDept['student_count']; ?></h3>
                                        <small>Students</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?php echo $selectedDept['class_count']; ?></h3>
                                        <small>Classes</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?php echo $selectedDept['module_count']; ?></h3>
                                        <small>Modules</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lecturers Management Card -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-chalkboard-teacher"></i> Lecturers</h5>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignLecturerModal">
                            <i class="fas fa-user-plus"></i> Assign Lecturer
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($departmentLecturers)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-users fa-3x mb-3"></i>
                                <p>No lecturers assigned to this department</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Employee ID</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($departmentLecturers as $lecturer): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($lecturer['email']); ?></td>
                                                <td><?php echo htmlspecialchars($lecturer['phone'] ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($lecturer['employee_id'] ?: 'N/A'); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-danger"
                                                            onclick="confirmRemoveLecturer(<?php echo $selectedDeptId; ?>, <?php echo $lecturer['id']; ?>, '<?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name'], ENT_QUOTES); ?>')">
                                                        <i class="fas fa-user-minus"></i> Remove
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

            <?php else: ?>
                <!-- No Department Selected -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-building fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">Select a department to view details</h4>
                        <p class="text-muted">Click on a department from the list on the left to view and manage its details</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>


<!-- Add Department Modal -->
<div class="modal fade" id="addDepartmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_department">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Department Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="code" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HoD Name</label>
                            <input type="text" class="form-control" name="hod_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HoD Email</label>
                            <input type="email" class="form-control" name="hod_email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HoD Phone</label>
                            <input type="text" class="form-control" name="hod_phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Department Modal -->
<div class="modal fade" id="editDepartmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editDepartmentForm">
                <input type="hidden" name="action" value="update_department">
                <input type="hidden" name="id" id="edit_dept_id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Department Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="edit_dept_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="code" id="edit_dept_code" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_dept_description" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HoD Name</label>
                            <input type="text" class="form-control" name="hod_name" id="edit_dept_hod_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HoD Email</label>
                            <input type="email" class="form-control" name="hod_email" id="edit_dept_hod_email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HoD Phone</label>
                            <input type="text" class="form-control" name="hod_phone" id="edit_dept_hod_phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" id="edit_dept_location">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_dept_status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Lecturer Modal -->
<?php if ($selectedDept && !empty($availableLecturers)): ?>
<div class="modal fade" id="assignLecturerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Assign Lecturer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="assign_lecturer">
                <input type="hidden" name="department_id" value="<?php echo $selectedDeptId; ?>">
                <div class="modal-body">
                    <label class="form-label">Select Lecturer</label>
                    <select class="form-select" name="lecturer_id" required>
                        <option value="">-- Select Lecturer --</option>
                        <?php foreach ($availableLecturers as $lecturer): ?>
                            <option value="<?php echo $lecturer['id']; ?>">
                                <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name'] . ' (' . $lecturer['email'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php elseif ($selectedDept): ?>
<div class="modal fade" id="assignLecturerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Assign Lecturer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No available lecturers to assign. All lecturers are already assigned to departments.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete Confirmation Form -->
<form method="POST" id="deleteDepartmentForm" style="display: none;">
    <input type="hidden" name="action" value="delete_department">
    <input type="hidden" name="id" id="delete_dept_id">
</form>

<!-- Remove Lecturer Form -->
<form method="POST" id="removeLecturerForm" style="display: none;">
    <input type="hidden" name="action" value="remove_lecturer">
    <input type="hidden" name="department_id" id="remove_dept_id">
    <input type="hidden" name="lecturer_id" id="remove_lecturer_id">
</form>

<script>
function openEditDepartment(deptId) {
    // Fetch department data via AJAX or use PHP data
    <?php if ($selectedDept): ?>
    if (deptId === <?php echo $selectedDept['id']; ?>) {
        document.getElementById('edit_dept_id').value = <?php echo $selectedDept['id']; ?>;
        document.getElementById('edit_dept_name').value = <?php echo json_encode($selectedDept['name']); ?>;
        document.getElementById('edit_dept_code').value = <?php echo json_encode($selectedDept['code']); ?>;
        document.getElementById('edit_dept_description').value = <?php echo json_encode($selectedDept['description'] ?? ''); ?>;
        document.getElementById('edit_dept_hod_name').value = <?php echo json_encode($selectedDept['hod_name'] ?? ''); ?>;
        document.getElementById('edit_dept_hod_email').value = <?php echo json_encode($selectedDept['hod_email'] ?? ''); ?>;
        document.getElementById('edit_dept_hod_phone').value = <?php echo json_encode($selectedDept['hod_phone'] ?? ''); ?>;
        document.getElementById('edit_dept_location').value = <?php echo json_encode($selectedDept['location'] ?? ''); ?>;
        document.getElementById('edit_dept_status').value = <?php echo json_encode($selectedDept['status']); ?>;

        const modal = new bootstrap.Modal(document.getElementById('editDepartmentModal'));
        modal.show();
    }
    <?php endif; ?>
}

function confirmDeleteDepartment(deptId) {
    if (confirm('Are you sure you want to delete this department? This action cannot be undone.')) {
        document.getElementById('delete_dept_id').value = deptId;
        document.getElementById('deleteDepartmentForm').submit();
    }
}

function confirmRemoveLecturer(deptId, lecturerId, lecturerName) {
    if (confirm('Are you sure you want to remove ' + lecturerName + ' from this department?')) {
        document.getElementById('remove_dept_id').value = deptId;
        document.getElementById('remove_lecturer_id').value = lecturerId;
        document.getElementById('removeLecturerForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>