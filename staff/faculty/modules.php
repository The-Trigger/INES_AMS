<?php
$pageTitle = 'Modules';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Modules', 'url' => 'modules.php']
];

// Check if user is Faculty Head BEFORE loading header
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../classes/RoleAccess.php';
// Get user role from session
$userRole = $_SESSION['user_role'] ?? $_SESSION['role'] ?? '';
$roleKey = strtolower($userRole);

$isFacultyHead = in_array($roleKey, ['faculty_head'], true);
$isLecturer = in_array($roleKey, ['lecturer', 'lecturer_supervisor'], true);
$isDeptHead = ($roleKey === 'department_head');

// Handle Faculty POST requests BEFORE header
if ($isFacultyHead && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();
    $db = $facultySecurity->getDatabase();
    $facultyId = $facultySecurity->getFacultyId();

    $action = $_GET['action'] ?? '';

    // Handle delete module
    if ($action === 'delete' && isset($_POST['module_id'])) {
        $moduleId = (int)$_POST['module_id'];
        $module = $db->fetchRow("SELECT * FROM modules WHERE id = ? AND faculty_id = ?", [$moduleId, $facultyId]);
        if (!$module) {
            $_SESSION['toast_message'] = 'Access denied';
            $_SESSION['toast_type'] = 'error';
            header('Location: modules.php');
            exit;
        }

        try {
            $assignmentCount = $db->count('module_assignments', 'module_id = ?', [$moduleId]);
            if ($assignmentCount > 0) {
                $_SESSION['toast_message'] = 'Cannot delete module with ' . $assignmentCount . ' assignments';
                $_SESSION['toast_type'] = 'error';
            } else {
                $db->delete('modules', 'id = ?', [$moduleId]);
                $_SESSION['toast_message'] = 'Module deleted successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php');
        exit;
    }

    // Handle add/edit module
    if (($action === 'add' || $action === 'edit') && isset($_POST['name'])) {
        try {
            $data = [
                'name' => sanitize($_POST['name']),
                'code' => strtoupper(sanitize($_POST['code'])),
                'description' => sanitize($_POST['description']),
                'credits' => (int)$_POST['credits'],
                'semester' => sanitize($_POST['semester']),
                'academic_year' => sanitize($_POST['academic_year']),
                'faculty_id' => $facultyId,
                'department_id' => (int)$_POST['department_id'],
                'status' => sanitize($_POST['status'])
            ];

            if (!$facultySecurity->canAccessDepartment($data['department_id'])) {
                $_SESSION['toast_message'] = 'Access denied: Department not in your faculty';
                $_SESSION['toast_type'] = 'error';
                header('Location: modules.php');
                exit;
            }

            if ($action === 'add') {
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->insert('modules', $data);
                $_SESSION['toast_message'] = 'Module created successfully';
                $_SESSION['toast_type'] = 'success';
            } elseif ($action === 'edit' && isset($_POST['module_id'])) {
                $moduleId = (int)$_POST['module_id'];
                $module = $db->fetchRow("SELECT * FROM modules WHERE id = ? AND faculty_id = ?", [$moduleId, $facultyId]);
                if (!$module) {
                    $_SESSION['toast_message'] = 'Access denied';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: modules.php');
                    exit;
                }
                $data['updated_at'] = date('Y-m-d H:i:s');
                $db->update('modules', $data, 'id = ?', [$moduleId]);
                $_SESSION['toast_message'] = 'Module updated successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php');
        exit;
    }

    // Handle delete assignment
    if ($action === 'delete_assignment' && isset($_POST['assignment_id'])) {
        $assignmentId = (int)$_POST['assignment_id'];
        try {
            $assignment = $db->fetchRow("
                SELECT ma.*, m.faculty_id
                FROM module_assignments ma
                JOIN modules m ON ma.module_id = m.id
                WHERE ma.id = ?
            ", [$assignmentId]);

            if (!$assignment || $assignment['faculty_id'] != $facultyId) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: modules.php?tab=assignments');
                exit;
            }

            // Delete from both tables
            $db->delete('module_assignments', 'id = ?', [$assignmentId]);
            $db->delete('timetables', 'module_id = ? AND class_id = ? AND lecturer_id = ?',
                [$assignment['module_id'], $assignment['class_id'], $assignment['teacher_id']]);

            $_SESSION['toast_message'] = 'Assignment deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php?tab=assignments');
        exit;
    }
}

require_once '../includes/header.php';

$db = new Database();
$scope = getStaffScope();

$lecturerSecurity = null;
$assignedModules = [];
$classDetailsById = [];

if ($isLecturer) {
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();
    $assignedModules = $lecturerSecurity->getAssignedModules(true);
    $assignedClasses = $lecturerSecurity->getAssignedClasses(true);
    foreach ($assignedClasses as $classRow) {
        $classDetailsById[(int)$classRow['id']] = $classRow;
    }
} else {
    $scopeType = $scope['type'] ?? 'limited';
    try {
        if ($isDeptHead && $scopeType === 'department') {
            $modules = $db->fetchAll(
                "SELECT m.id, m.name, m.class_id, m.assigned_lecturer_id, c.name as class_name,
                        CONCAT(u.first_name,' ',u.last_name) as lecturer_name
                 FROM modules m
                 JOIN classes c ON m.class_id = c.id
                 LEFT JOIN users u ON m.assigned_lecturer_id = u.id
                 WHERE c.department_id = ?
                 ORDER BY m.name",
                [$scope['id']]
            );
        } else {
            $modules = $db->fetchAll(
                "SELECT m.id, m.name, c.name as class_name, m.assigned_lecturer_id,
                        CONCAT(u.first_name,' ',u.last_name) as lecturer_name
                 FROM modules m
                 LEFT JOIN classes c ON m.class_id = c.id
                 LEFT JOIN users u ON m.assigned_lecturer_id = u.id
                 ORDER BY m.name
                 LIMIT 500"
            );
        }
    } catch (Exception $e) {
        $modules = [];
    }

    if ($scopeType === 'department') {
        $classes = $db->fetchAll("SELECT id, name FROM classes WHERE department_id = ? ORDER BY name", [$scope['id']]);
        $lecturers = $db->fetchAll(
            "SELECT DISTINCT u.id, CONCAT(u.first_name,' ',u.last_name) as name
             FROM users u
             JOIN modules m ON m.assigned_lecturer_id = u.id
             JOIN classes c ON m.class_id = c.id
             WHERE u.role IN ('lecturer', 'lecturer_supervisor') 
             AND c.department_id = ?
             ORDER BY name",
            [$scope['id']]
        );
        $rooms = $db->fetchAll("SELECT id, name, number FROM rooms WHERE status = 'active' ORDER BY name");
        
        // Get statistics
        $stats = [
            'total' => count($modules),
            'assigned' => count(array_filter($modules, function($m) { return !empty($m['assigned_lecturer_id']); })),
            'unassigned' => count(array_filter($modules, function($m) { return empty($m['assigned_lecturer_id']); }))
        ];
    } else {
        $classes = $db->fetchAll("SELECT id, name FROM classes ORDER BY name");
        $lecturers = $db->fetchAll(
            "SELECT id, CONCAT(first_name,' ',last_name) as name
             FROM users
             WHERE role IN ('lecturer', 'lecturer_supervisor')
             ORDER BY first_name"
        );
        $rooms = [];
        $stats = ['total' => 0, 'assigned' => 0, 'unassigned' => 0];
    }
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-book"></i> Modules</h3>
    </div>
    <div class="card-content">
        <?php if ($isLecturer): ?>
            <?php if (empty($assignedModules)): ?>
                <div class="empty-state py-5">
                    <i class="fas fa-book-open"></i>
                    <p>No modules have been assigned to you yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Credits</th>
                                <th>Class</th>
                                <th>Class Leaders</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignedModules as $module):
                                $classId = (int)($module['class_id'] ?? 0);
                                $classMeta = $classDetailsById[$classId] ?? [];
                                $boyLeader = $classMeta['boy_leader'] ?? $classMeta['class_leader'] ?? 'Not set';
                                $boyContact = $classMeta['boy_leader_contact'] ?? '';
                                $girlLeader = $classMeta['girl_leader'] ?? 'Not set';
                                $girlContact = $classMeta['girl_leader_contact'] ?? '';
                                $boyEmail = $classMeta['boy_leader_email'] ?? '';
                                $girlEmail = $classMeta['girl_leader_email'] ?? '';
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($module['name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($module['code'] ?? ''); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($module['credits'] ?? 'N/A'); ?></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($module['class_name'] ?? ($classMeta['name'] ?? 'Not assigned')); ?></div>
                                        <?php if (!empty($classMeta['code'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($classMeta['code']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="mb-2">
                                            <strong>Boy Leader:</strong> <?php echo htmlspecialchars($boyLeader); ?><br>
                                            <?php if ($boyContact): ?><small class="text-muted">Phone: <?php echo htmlspecialchars($boyContact); ?></small><br><?php endif; ?>
                                            <?php if ($boyEmail): ?><small class="text-muted">Email: <a href="mailto:<?php echo htmlspecialchars($boyEmail); ?>"><?php echo htmlspecialchars($boyEmail); ?></a></small><?php endif; ?>
                                        </div>
                                        <div>
                                            <strong>Girl Leader:</strong> <?php echo htmlspecialchars($girlLeader); ?><br>
                                            <?php if ($girlContact): ?><small class="text-muted">Phone: <?php echo htmlspecialchars($girlContact); ?></small><br><?php endif; ?>
                                            <?php if ($girlEmail): ?><small class="text-muted">Email: <a href="mailto:<?php echo htmlspecialchars($girlEmail); ?>"><?php echo htmlspecialchars($girlEmail); ?></a></small><?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php elseif ($isFacultyHead): ?>
            <?php
            // Faculty Head - Load data
            require_once __DIR__ . '/../../config/functions.php';
            $facultySecurity = new FacultySecurity();
            $facultySecurity->validateAccess();
            $db = $facultySecurity->getDatabase();
            $facultyId = $facultySecurity->getFacultyId();
            $facultyData = $facultySecurity->getFacultyData();

            $tab = $_GET['tab'] ?? 'modules';
            $action = $_GET['action'] ?? 'list';

            // Get departments
            $departments = $facultySecurity->getAssignedDepartments(true);

            // Get modules
            $modules = $db->fetchAll("
                SELECT m.*,
                       d.name as department_name,
                       COUNT(DISTINCT ma.id) as assignment_count
                FROM modules m
                LEFT JOIN departments d ON m.department_id = d.id
                LEFT JOIN module_assignments ma ON m.id = ma.module_id
                WHERE m.faculty_id = ?
                GROUP BY m.id
                ORDER BY m.name
            ", [$facultyId]);

            $stats = [
                'total' => count($modules),
                'active' => count(array_filter($modules, fn($m) => $m['status'] === 'active')),
                'inactive' => count(array_filter($modules, fn($m) => $m['status'] === 'inactive')),
                'assigned' => count(array_filter($modules, fn($m) => $m['assignment_count'] > 0))
            ];

            // Get edit data if needed
            $editModule = null;
            if ($action === 'edit' && isset($_GET['id'])) {
                $moduleId = (int)$_GET['id'];
                $editModule = $db->fetchRow("SELECT * FROM modules WHERE id = ? AND faculty_id = ?", [$moduleId, $facultyId]);
            }

            $currentYear = date('Y');
            $academicYears = [
                ($currentYear - 1) . '/' . $currentYear,
                $currentYear . '/' . ($currentYear + 1),
                ($currentYear + 1) . '/' . ($currentYear + 2)
            ];
            ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Total Modules</h6>
                                    <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                                </div>
                                <div class="stats-icon bg-primary">
                                    <i class="fas fa-book"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Active</h6>
                                    <h3 class="mb-0"><?php echo $stats['active']; ?></h3>
                                </div>
                                <div class="stats-icon bg-success">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Inactive</h6>
                                    <h3 class="mb-0"><?php echo $stats['inactive']; ?></h3>
                                </div>
                                <div class="stats-icon bg-secondary">
                                    <i class="fas fa-times-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Assigned</h6>
                                    <h3 class="mb-0"><?php echo $stats['assigned']; ?></h3>
                                </div>
                                <div class="stats-icon bg-info">
                                    <i class="fas fa-link"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo $tab === 'modules' ? 'active' : ''; ?>"
                       href="modules.php?tab=modules" role="tab">
                        <i class="fas fa-book"></i> Module Management
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo $tab === 'assignments' ? 'active' : ''; ?>"
                       href="modules.php?tab=assignments" role="tab">
                        <i class="fas fa-link"></i> Module Assignments
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- Modules Tab -->
                <div class="tab-pane fade <?php echo $tab === 'modules' ? 'show active' : ''; ?>" id="modules-tab">
                    <?php if ($action === 'list' || $action === 'delete'): ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-book"></i> Modules - <?php echo htmlspecialchars($facultyData['name']); ?>
                            </h5>
                            <a href="modules.php?action=add&tab=modules" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add New Module
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="facultyModulesTable">
                                    <thead>
                                        <tr>
                                            <th>Code</th>
                                            <th>Name</th>
                                            <th>Department</th>
                                            <th>Credits</th>
                                            <th>Semester</th>
                                            <th>Academic Year</th>
                                            <th>Assignments</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($modules as $module): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($module['code']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($module['name']); ?></td>
                                            <td><?php echo htmlspecialchars($module['department_name']); ?></td>
                                            <td><?php echo $module['credits']; ?></td>
                                            <td><?php echo htmlspecialchars($module['semester']); ?></td>
                                            <td><?php echo htmlspecialchars($module['academic_year']); ?></td>
                                            <td>
                                                <?php if ($module['assignment_count'] > 0): ?>
                                                <span class="badge bg-info"><?php echo $module['assignment_count']; ?> classes</span>
                                                <?php else: ?>
                                                <span class="badge bg-secondary">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($module['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="modules.php?action=edit&id=<?php echo $module['id']; ?>&tab=modules"
                                                   class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger"
                                                        onclick="confirmDeleteModule(<?php echo $module['id']; ?>, '<?php echo htmlspecialchars($module['name']); ?>')"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php elseif ($action === 'add' || ($action === 'edit' && $editModule)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?>"></i>
                                <?php echo $action === 'add' ? 'Add New Module' : 'Edit Module'; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="module_id" value="<?php echo $editModule['id']; ?>">
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="code" class="form-label">Module Code <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="code" name="code"
                                               value="<?php echo htmlspecialchars($editModule['code'] ?? ''); ?>"
                                               placeholder="e.g., CS101" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label">Module Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="<?php echo htmlspecialchars($editModule['name'] ?? ''); ?>"
                                               placeholder="e.g., Introduction to Programming" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($editModule['description'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                                        <select class="form-control" id="department_id" name="department_id" required>
                                            <option value="">-- Select Department --</option>
                                            <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>" <?php echo ($editModule['department_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($dept['name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="credits" class="form-label">Credits <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="credits" name="credits"
                                               value="<?php echo $editModule['credits'] ?? 3; ?>" min="1" max="10" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                        <select class="form-control" id="semester" name="semester" required>
                                            <option value="Semester 1" <?php echo ($editModule['semester'] ?? '') === 'Semester 1' ? 'selected' : ''; ?>>Semester 1</option>
                                            <option value="Semester 2" <?php echo ($editModule['semester'] ?? '') === 'Semester 2' ? 'selected' : ''; ?>>Semester 2</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="academic_year" class="form-label">Academic Year <span class="text-danger">*</span></label>
                                        <select class="form-control" id="academic_year" name="academic_year" required>
                                            <?php foreach ($academicYears as $year): ?>
                                            <option value="<?php echo $year; ?>" <?php echo ($editModule['academic_year'] ?? '') === $year ? 'selected' : ''; ?>>
                                                <?php echo $year; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                        <select class="form-control" id="status" name="status" required>
                                            <option value="active" <?php echo ($editModule['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo ($editModule['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between">
                                    <a href="modules.php?tab=modules" class="btn btn-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Module' : 'Update Module'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Assignments Tab - Will be added in next chunk -->
                <div class="tab-pane fade <?php echo $tab === 'assignments' ? 'show active' : ''; ?>" id="assignments-tab">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Module assignment functionality coming soon. For now, please use the HoD panel for module assignments.
                    </div>
                </div>
            </div>

            <!-- Delete Form -->
            <form id="deleteModuleForm" method="POST" style="display: none;">
                <input type="hidden" name="module_id" id="deleteModuleId">
            </form>

            <script>
            $(document).ready(function() {
                $('#facultyModulesTable').DataTable({
                    order: [[0, 'asc']],
                    pageLength: 25
                });
            });

            function confirmDeleteModule(moduleId, name) {
                if (confirm('Are you sure you want to delete module "' + name + '"? This action cannot be undone.')) {
                    document.getElementById('deleteModuleId').value = moduleId;
                    document.getElementById('deleteModuleForm').action = 'modules.php?action=delete&tab=modules';
                    document.getElementById('deleteModuleForm').submit();
                }
            }
            </script>
        <?php else: ?>
            <?php if ($isDeptHead && $scopeType === 'department'): ?>
                <?php
                // Get HoD tab
                $hodTab = $_GET['tab'] ?? 'modules';

                // Get module assignments for assignments tab
                $moduleAssignments = [];
                if ($hodTab === 'assignments') {
                    $moduleAssignments = $db->fetchAll("
                        SELECT ma.*,
                               m.name as module_name,
                               m.code as module_code,
                               c.name as class_name,
                               CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                        FROM module_assignments ma
                        JOIN modules m ON ma.module_id = m.id
                        JOIN classes c ON ma.class_id = c.id
                        LEFT JOIN users u ON ma.teacher_id = u.id
                        WHERE c.department_id = ?
                        ORDER BY m.name, c.name
                    ", [$scope['id']]);
                }
                ?>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="stats-card green">
                            <div class="stats-card-icon green"><i class="fas fa-book"></i></div>
                            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
                            <div class="stats-card-label">Total Modules</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="stats-card green">
                            <div class="stats-card-icon green"><i class="fas fa-check-circle"></i></div>
                            <div class="stats-card-number"><?php echo number_format($stats['assigned']); ?></div>
                            <div class="stats-card-label">Assigned</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="stats-card yellow">
                            <div class="stats-card-icon yellow"><i class="fas fa-pause-circle"></i></div>
                            <div class="stats-card-number"><?php echo number_format($stats['unassigned']); ?></div>
                            <div class="stats-card-label">Unassigned</div>
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link <?php echo $hodTab === 'modules' ? 'active' : ''; ?>"
                           href="modules.php?tab=modules" role="tab">
                            <i class="fas fa-book"></i> Module Management
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link <?php echo $hodTab === 'assignments' ? 'active' : ''; ?>"
                           href="modules.php?tab=assignments" role="tab">
                            <i class="fas fa-link"></i> Module Assignments
                        </a>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Module Management Tab -->
                    <div class="tab-pane fade <?php echo $hodTab === 'modules' ? 'show active' : ''; ?>">
                        <div class="border rounded p-3 mb-3">
                            <h6 class="mb-2">Add Module</h6>
                            <form method="post" action="../api/modules.php">
                                <input type="hidden" name="action" value="create">
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <input type="text" class="form-control" name="name" placeholder="Module name" required>
                                    </div>
                                    <div class="col-md-4">
                                        <select class="form-select" name="class_id" required>
                                            <option value="">Select class</option>
                                            <?php foreach ($classes as $c): ?>
                                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" name="assigned_lecturer_id">
                                            <option value="">Assign lecturer (optional)</option>
                                            <?php foreach ($lecturers as $lect): ?>
                                            <option value="<?php echo (int)$lect['id']; ?>"><?php echo htmlspecialchars($lect['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-1 d-grid">
                                        <button class="btn btn-primary btn-sm" type="submit">Add</button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Module Name</th>
                                        <th>Class</th>
                                        <th>Lecturer</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($modules)): ?>
                                    <tr><td colspan="5" class="text-center text-muted">No modules to display.</td></tr>
                                    <?php else: foreach ($modules as $m): ?>
                                    <tr>
                                        <td><?php echo (int)$m['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($m['name']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($m['class_name'] ?? '-'); ?></td>
                                        <td>
                                            <?php if (!empty($m['lecturer_name'])): ?>
                                                <span class="badge bg-success"><?php echo htmlspecialchars($m['lecturer_name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Unassigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-info" onclick="openAssignModule(<?php echo (int)$m['id']; ?>, '<?php echo htmlspecialchars($m['name'], ENT_QUOTES); ?>', <?php echo (int)($m['class_id'] ?? 0); ?>, <?php echo (int)($m['assigned_lecturer_id'] ?? 0); ?>)">
                                                    <i class="fas fa-calendar-plus"></i> Assign
                                                </button>
                                                <button class="btn btn-sm btn-outline-primary" onclick="openEditModule(<?php echo (int)$m['id']; ?>,'<?php echo htmlspecialchars($m['name'], ENT_QUOTES); ?>')">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <form action="../api/modules.php" method="post" class="d-inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete module?')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Module Assignments Tab -->
                    <div class="tab-pane fade <?php echo $hodTab === 'assignments' ? 'show active' : ''; ?>">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-link"></i> Module Assignments</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Module</th>
                                                <th>Class</th>
                                                <th>Lecturer</th>
                                                <th>Assigned Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($moduleAssignments)): ?>
                                            <tr><td colspan="5" class="text-center text-muted py-4">No module assignments found.</td></tr>
                                            <?php else: foreach ($moduleAssignments as $assignment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($assignment['module_name']); ?></strong>
                                                    <?php if (!empty($assignment['module_code'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($assignment['module_code']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($assignment['class_name']); ?></td>
                                                <td>
                                                    <?php if (!empty($assignment['lecturer_name'])): ?>
                                                    <span class="badge bg-success"><?php echo htmlspecialchars($assignment['lecturer_name']); ?></span>
                                                    <?php else: ?>
                                                    <span class="badge bg-warning">Unassigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo !empty($assignment['created_at']) ? date('M d, Y', strtotime($assignment['created_at'])) : '-'; ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                                            onclick="editAssignment(<?php echo $assignment['id']; ?>)">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                                    <form action="../api/modules.php" method="post" class="d-inline">
                                                        <input type="hidden" name="action" value="delete_assignment">
                                                        <input type="hidden" name="assignment_id" value="<?php echo $assignment['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                                onclick="return confirm('Delete this assignment?')">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Lecturer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($modules)): ?>
                            <tr><td colspan="4" class="text-center text-muted">No modules to display.</td></tr>
                            <?php else: foreach ($modules as $m): ?>
                            <tr>
                                <td><?php echo (int)$m['id']; ?></td>
                                <td><?php echo htmlspecialchars($m['name']); ?></td>
                                <td><?php echo htmlspecialchars($m['class_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($m['lecturer_name'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($isDeptHead && !$isLecturer && $scopeType === 'department'): ?>
<!-- Assign Module Modal -->
<div class="modal fade" id="assignModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Module to Timetable</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="assignModuleForm">
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="module_id" id="assign_module_id">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <strong id="assign_module_name"></strong> will be assigned to the timetable.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select class="form-select" name="class_id" id="assign_class_id" required>
                                <option value="">Select class</option>
                                <?php foreach ($classes as $c): ?>
                                <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lecturer</label>
                            <select class="form-select" name="lecturer_id" id="assign_lecturer_id">
                                <option value="">Select lecturer (optional)</option>
                                <?php foreach ($lecturers as $lect): ?>
                                <option value="<?php echo (int)$lect['id']; ?>"><?php echo htmlspecialchars($lect['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Room</label>
                            <select class="form-select" name="room_id" id="assign_room_id">
                                <option value="">Select room (optional)</option>
                                <?php foreach ($rooms as $r): ?>
                                <option value="<?php echo (int)$r['id']; ?>"><?php echo htmlspecialchars($r['name'] . ' (' . $r['number'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Day of Week <span class="text-danger">*</span></label>
                            <select class="form-select" name="day_of_week" id="assign_day_of_week" required>
                                <option value="1">Monday</option>
                                <option value="2">Tuesday</option>
                                <option value="3">Wednesday</option>
                                <option value="4">Thursday</option>
                                <option value="5">Friday</option>
                                <option value="6">Saturday</option>
                                <option value="7">Sunday</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Start Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" name="start_time" id="assign_start_time" value="08:00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" name="end_time" id="assign_end_time" value="09:30" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="start_date" id="assign_start_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="end_date" id="assign_end_date" value="<?php echo date('Y-m-d', strtotime('+3 months')); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Semester <span class="text-danger">*</span></label>
                            <select class="form-select" name="semester" id="assign_semester" required>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic Year <span class="text-danger">*</span></label>
                            <select class="form-select" name="academic_year" id="assign_academic_year" required>
                                <?php for ($year = date('Y'); $year <= date('Y') + 2; $year++): ?>
                                <option value="<?php echo $year . '-' . ($year + 1); ?>" <?php echo ($year == date('Y')) ? 'selected' : ''; ?>>
                                    <?php echo $year . '-' . ($year + 1); ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i> Assign to Timetable
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Module Modal -->
<div class="modal fade" id="editModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="../api/modules.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="mod_id">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" name="name" id="mod_name" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Class</label>
                        <select class="form-select" name="class_id" id="mod_class_id">
                            <?php foreach ($classes as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Lecturer</label>
                        <select class="form-select" name="assigned_lecturer_id" id="mod_lecturer_id">
                            <option value="">Unassigned</option>
                            <?php foreach ($lecturers as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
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
</style>

<script>
function openAssignModule(moduleId, moduleName, currentClassId, currentLecturerId) {
    document.getElementById('assign_module_id').value = moduleId;
    document.getElementById('assign_module_name').textContent = moduleName;
    if (currentClassId) {
        document.getElementById('assign_class_id').value = currentClassId;
    }
    if (currentLecturerId) {
        document.getElementById('assign_lecturer_id').value = currentLecturerId;
    }
    const modal = new bootstrap.Modal(document.getElementById('assignModuleModal'));
    modal.show();
}

function openEditModule(id, name) {
    document.getElementById('mod_id').value = id;
    document.getElementById('mod_name').value = name;
    const modal = new bootstrap.Modal(document.getElementById('editModuleModal'));
    modal.show();
}

// Handle assignment form submission
document.getElementById('assignModuleForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('api/modules.php', {
        method: 'POST',
        body: formData,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert(res.message || 'Module assigned and timetable updated successfully');
            location.reload();
        } else {
            alert(res.message || 'Failed to assign module');
        }
    })
    .catch(() => alert('Error assigning module'));
});
</script>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>


