<?php
$pageTitle = 'Classes';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Classes', 'url' => 'classes.php']
];
require_once '../includes/header.php';

$db = new Database();
$scope = getStaffScope();
$roleKey = strtolower($currentUser['role'] ?? '');
$isDeptHead = ($roleKey === 'department_head');
$isFacultyHead = in_array($roleKey, ['faculty_head', 'dean', 'faculty_secretary'], true);

// Initialize variables
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$classId = $_POST['id'] ?? $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Faculty Head - View classes for all departments in faculty
if ($isFacultyHead) {
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();

    $facultyId = $facultySecurity->getFacultyId();
    $departments = $facultySecurity->getAssignedDepartments(true);

    // Get selected department from query string
    $selectedDepartmentId = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;

    // Build WHERE clause
    if ($selectedDepartmentId && $facultySecurity->canAccessDepartment($selectedDepartmentId)) {
        $whereClause = "c.department_id = ?";
        $params = [$selectedDepartmentId];
    } else {
        $whereClause = "c.faculty_id = ?";
        $params = [$facultyId];
    }

    // Get classes with details
    $classes = $db->fetchAll("
        SELECT c.*,
               d.name as department_name, d.code as department_code,
               f.name as faculty_name,
               COUNT(DISTINCT s.id) as student_count,
               COUNT(DISTINCT m.id) as module_count,
               c.boy_class_leader_name, c.boy_class_leader_phone,
               c.girl_class_leader_name, c.girl_class_leader_phone
        FROM classes c
        LEFT JOIN departments d ON c.department_id = d.id
        LEFT JOIN faculties f ON c.faculty_id = f.id
        LEFT JOIN students s ON s.class_id = c.id AND s.status = 'active'
        LEFT JOIN modules m ON m.class_id = c.id AND m.status = 'active'
        WHERE $whereClause
        GROUP BY c.id
        ORDER BY d.name, c.name
    ", $params);
    ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-chalkboard"></i> Classes</h3>
        </div>
        <div class="card-content">
            <!-- Department Filter -->
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-filter"></i> Filter by Department</label>
                <select class="form-select" onchange="window.location.href='?dept_id=' + this.value">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo ($selectedDepartmentId == $dept['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?> (<?php echo htmlspecialchars($dept['code']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (empty($classes)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-chalkboard fa-3x mb-3"></i>
                    <p>No classes found</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Class Name</th>
                                <th>Code</th>
                                <th>Department</th>
                                <th>Semester</th>
                                <th>Academic Year</th>
                                <th>Students</th>
                                <th>Modules</th>
                                <th>Class Leaders</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($class['name']); ?></strong></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($class['code']); ?></span></td>
                                    <td><?php echo htmlspecialchars($class['department_name']); ?></td>
                                    <td><?php echo htmlspecialchars($class['semester'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($class['academic_year'] ?: 'N/A'); ?></td>
                                    <td><span class="badge bg-info"><?php echo $class['student_count']; ?></span></td>
                                    <td><span class="badge bg-success"><?php echo $class['module_count']; ?></span></td>
                                    <td>
                                        <?php if ($class['boy_class_leader_name'] || $class['girl_class_leader_name']): ?>
                                            <small>
                                                <?php if ($class['boy_class_leader_name']): ?>
                                                    <strong>Boy:</strong> <?php echo htmlspecialchars($class['boy_class_leader_name']); ?>
                                                    <?php if ($class['boy_class_leader_phone']): ?>
                                                        (<?php echo htmlspecialchars($class['boy_class_leader_phone']); ?>)
                                                    <?php endif; ?>
                                                    <br>
                                                <?php endif; ?>
                                                <?php if ($class['girl_class_leader_name']): ?>
                                                    <strong>Girl:</strong> <?php echo htmlspecialchars($class['girl_class_leader_name']); ?>
                                                    <?php if ($class['girl_class_leader_phone']): ?>
                                                        (<?php echo htmlspecialchars($class['girl_class_leader_phone']); ?>)
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $class['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($class['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php include '../includes/footer.php'; exit; ?>
<?php }

// Only allow HoD to manage classes
if (!$isDeptHead || $scope['type'] !== 'department') {
    // For non-HoD, just show read-only view
    $classes = $db->fetchAll("SELECT id, name, status, created_at FROM classes ORDER BY name LIMIT 500");
    ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-chalkboard"></i> Classes</h3>
        </div>
        <div class="card-content">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Class Name</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($classes)): ?>
                            <tr><td colspan="4" class="text-center text-muted">No classes found</td></tr>
                        <?php else:
                            foreach ($classes as $c): ?>
                                <tr>
                                    <td><?php echo (int)$c['id']; ?></td>
                                    <td><?php echo htmlspecialchars($c['name']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($c['status'])); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($c['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; exit; ?>
<?php }

// HoD: Full class management
$departmentId = (int)$scope['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'delete' && $classId) {
            // Verify class belongs to department
            $class = $db->fetchRow("SELECT id FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
            if (!$class) {
                throw new Exception('Class not found or access denied.');
            }
            
            // Check if the class has students
            $studentCount = $db->count('students', 'class_id = ?', [$classId]);
            if ($studentCount > 0) {
                throw new Exception('Cannot delete class because it has students assigned to it.');
            }
            
            if ($db->delete('classes', 'id = ?', [$classId])) {
                setFlashMessage('Class deleted successfully', 'success');
                header('Location: classes.php');
                exit;
            }
        } elseif ($action === 'edit' && $classId) {
            // Verify class belongs to department
            $class = $db->fetchRow("SELECT id FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
            if (!$class) {
                throw new Exception('Class not found or access denied.');
            }
            
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'code' => strtoupper(sanitize($_POST['code'] ?? '')),
                'student_count' => (int)($_POST['student_count'] ?? 0),
                'description' => sanitize($_POST['description'] ?? ''),
                'faculty_id' => (int)($_POST['faculty_id'] ?? 0),
                'department_id' => $departmentId, // Force to HoD's department
                'semester' => sanitize($_POST['semester'] ?? ''),
                'academic_year' => sanitize($_POST['academic_year'] ?? ''),
                'program' => sanitize($_POST['program'] ?? ''),
                'time_slot' => sanitize($_POST['time_slot'] ?? ''),
                'boy_leader' => sanitize($_POST['boy_leader'] ?? ''),
                'boy_leader_contact' => sanitize($_POST['boy_leader_contact'] ?? ''),
                'boy_leader_email' => sanitize($_POST['boy_leader_email'] ?? ''),
                'girl_leader' => sanitize($_POST['girl_leader'] ?? ''),
                'girl_leader_contact' => sanitize($_POST['girl_leader_contact'] ?? ''),
                'girl_leader_email' => sanitize($_POST['girl_leader_email'] ?? ''),
                'status' => sanitize($_POST['status'] ?? 'active'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->update('classes', $data, 'id = ?', [$classId])) {
                setFlashMessage('Class updated successfully', 'success');
                header('Location: classes.php');
                exit;
            }
        } elseif ($action === 'add' && isset($_POST['final_submit'])) {
            if (!isset($_SESSION['class_form'])) {
                $message = 'Session expired. Please start the class creation process again.';
                $messageType = 'error';
            } else {
                $data = [
                    'name' => sanitize($_SESSION['class_form']['name'] ?? ''),
                    'code' => strtoupper(sanitize($_SESSION['class_form']['code'] ?? '')),
                    'student_count' => (int)($_SESSION['class_form']['student_count'] ?? 0),
                    'description' => sanitize($_SESSION['class_form']['description'] ?? ''),
                    'faculty_id' => (int)($_SESSION['class_form']['faculty_id'] ?? 0),
                    'department_id' => $departmentId, // Force to HoD's department
                    'semester' => sanitize($_SESSION['class_form']['semester'] ?? ''),
                    'academic_year' => sanitize($_SESSION['class_form']['academic_year'] ?? ''),
                    'program' => sanitize($_SESSION['class_form']['program'] ?? ''),
                    'time_slot' => sanitize($_SESSION['class_form']['time_slot'] ?? ''),
                    'boy_leader' => sanitize($_SESSION['class_form']['boy_leader'] ?? ''),
                    'boy_leader_contact' => sanitize($_SESSION['class_form']['boy_leader_contact'] ?? ''),
                    'boy_leader_email' => sanitize($_SESSION['class_form']['boy_leader_email'] ?? ''),
                    'girl_leader' => sanitize($_SESSION['class_form']['girl_leader'] ?? ''),
                    'girl_leader_contact' => sanitize($_SESSION['class_form']['girl_leader_contact'] ?? ''),
                    'girl_leader_email' => sanitize($_SESSION['class_form']['girl_leader_email'] ?? ''),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($db->insert('classes', $data)) {
                    unset($_SESSION['class_form']);
                    setFlashMessage('Class created successfully', 'success');
                    header('Location: classes.php');
                    exit;
                } else {
                    $message = 'Failed to create class. Please check your data and try again.';
                    $messageType = 'error';
                }
            }
        } else {
            // Store form data in session
            if (!isset($_SESSION['class_form'])) {
                $_SESSION['class_form'] = [];
            }
            
            foreach ($_POST as $key => $value) {
                $_SESSION['class_form'][$key] = $value;
            }
            
            if ($step < 3) {
                $step++;
                header('Location: classes.php?action=add&step=' . $step);
                exit;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$classes = [];
$stats = [];
$faculties = [];
$departments = [];

try {
    // Get faculty for this department
    $deptInfo = $db->fetchRow("SELECT faculty_id FROM departments WHERE id = ?", [$departmentId]);
    $facultyId = $deptInfo['faculty_id'] ?? 0;
    
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    
    if ($action === 'list') {
        $classes = $db->fetchAll("
            SELECT c.*, f.name as faculty_name, d.name as department_name,
                   COUNT(DISTINCT s.id) as student_count_actual
            FROM classes c
            LEFT JOIN faculties f ON c.faculty_id = f.id
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN students s ON c.id = s.class_id
            WHERE c.department_id = ?
            GROUP BY c.id
            ORDER BY c.name
        ", [$departmentId]);
    
        $stats = [
            'total' => $db->count('classes', 'department_id = ?', [$departmentId]),
            'active' => $db->count('classes', 'department_id = ? AND status = ?', [$departmentId, 'active']),
            'inactive' => $db->count('classes', 'department_id = ? AND status = ?', [$departmentId, 'inactive']),
            'students' => $db->count('students s JOIN classes c ON s.class_id = c.id', 'c.department_id = ?', [$departmentId])
        ];
    }
} catch (Exception $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'error';
    $classes = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'students' => 0];
}

// Get all departments for the form (used in step 2)
try {
    $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' AND id = ? ORDER BY name", [$departmentId]);
} catch (Exception $e) {
    $departments = [];
}

// Convert departments to JSON for JavaScript
$departmentsJson = json_encode($departments);
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php 
if ($action === 'list') {
    // Statistics
    ?>
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card green">
                <div class="stats-card-icon green"><i class="fas fa-users"></i></div>
                <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
                <div class="stats-card-label">Total Classes</div>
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
                <div class="stats-card-icon yellow"><i class="fas fa-user-graduate"></i></div>
                <div class="stats-card-number"><?php echo number_format($stats['students']); ?></div>
                <div class="stats-card-label">Total Students</div>
            </div>
        </div>
    </div>

    <!-- Class Management -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-users text-primary"></i> Class Management
            </h5>
            <div class="d-flex gap-2">
                <input type="text" class="form-control" id="searchInput" placeholder="Search classes..." style="width: 300px;">
                <a href="?action=add&step=1" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Class
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="classesTable">
                    <thead>
                        <tr>
                            <th>Class Info</th>
                            <th>Faculty/Department</th>
                            <th>Leaders</th>
                            <th>Program</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                        <tr>
                            <td>
                                <h6 class="mb-1"><?php echo htmlspecialchars($class['name']); ?></h6>
                                <small class="text-muted">Code: <strong><?php echo htmlspecialchars($class['code'] ?? 'N/A'); ?></strong></small>
                                <?php if (!empty($class['description'] ?? '')): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($class['description'], 0, 50)); ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-primary" style="color: #000; font-weight: bold;"><?php echo htmlspecialchars($class['faculty_name'] ?? 'N/A'); ?></span><br>
                                <span class="badge badge-info"><?php echo htmlspecialchars($class['department_name'] ?? 'N/A'); ?></span>
                            </td>
                            <td>
                                <?php if (!empty($class['boy_leader'] ?? '')): ?>
                                    <small><strong>Boy:</strong> <?php echo htmlspecialchars($class['boy_leader']); ?></small><br>
                                <?php endif; ?>
                                <?php if (!empty($class['girl_leader'] ?? '')): ?>
                                    <small><strong>Girl:</strong> <?php echo htmlspecialchars($class['girl_leader']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $program = $class['program'] ?? 'regular';
                                $badge_class = match($program) {
                                    'day' => 'success',
                                    'evening' => 'warning',
                                    default => 'info'
                                };
                                ?>
                                <span class="badge badge-<?php echo $badge_class; ?>">
                                    <?php echo ucfirst($program); ?>
                                </span>
                                <?php if (!empty($class['time_slot'] ?? '')): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($class['time_slot']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-success"><?php echo $class['student_count_actual'] ?? 0; ?> / <?php echo $class['student_count'] ?? 0; ?></span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $class['status'] === 'active' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($class['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="?action=edit&id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="students.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-user-graduate"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $class['id']; ?>)">
                                        <i class="fas fa-trash"></i>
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
    <?php
} else if ($action === 'add') {
    require_once 'views/classes/add.php';
} else if ($action === 'edit' && $classId) {
    // Get class details for edit form
    $class = $db->fetchRow("SELECT * FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
    if (!$class) {
        header('Location: classes.php');
        exit;
    }
    require_once 'views/classes/edit.php';
}
?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger">
                    <i class="fas fa-exclamation-triangle"></i> Confirm Delete
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this class? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteForm" method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteItemId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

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

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
}

.badge-primary {
    background: #007bff;
    color: white;
}

.badge-info {
    background: #17a2b8;
    color: white;
}

.badge-success {
    background: #28a745;
    color: white;
}

.badge-warning {
    background: #ffc107;
    color: #000;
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

// Search functionality
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#classesTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Pre-loaded departments from PHP
const allDepartments = <?php echo $departmentsJson; ?>;

function confirmDelete(id) {
    if (!id) return;
    const modal = document.getElementById('deleteConfirmModal');
    if (!modal) return;
    
    document.getElementById('deleteItemId').value = id;
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

function loadDepartments(facultyId, selectedDeptId = null) {
    if (!facultyId) return;
    
    const departmentSelect = document.getElementById('departmentSelect');
    if (!departmentSelect) return;
    
    // Use pre-loaded departments (faster and more reliable)
    const filteredDepartments = allDepartments.filter(dept => dept.faculty_id == facultyId);
    
    // Clear existing options
    departmentSelect.innerHTML = '';
    
    // Add default option
    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Select Department';
    departmentSelect.appendChild(defaultOption);
    
    // Add department options
    if (filteredDepartments && filteredDepartments.length > 0) {
        filteredDepartments.forEach(dept => {
            const option = document.createElement('option');
            option.value = dept.id;
            option.textContent = dept.name;
            if (selectedDeptId && dept.id == selectedDeptId) {
                option.selected = true;
            }
            departmentSelect.appendChild(option);
        });
    } else {
        const noDeptOption = document.createElement('option');
        noDeptOption.value = '';
        noDeptOption.textContent = 'No departments available';
        noDeptOption.disabled = true;
        departmentSelect.appendChild(noDeptOption);
    }
}

function addTimeSlotOption(text, value) {
    const timeSlotSelect = document.getElementById('timeSlotSelect');
    if (!timeSlotSelect) return;
    const option = document.createElement('option');
    option.value = value;
    option.textContent = text;
    timeSlotSelect.appendChild(option);
}

function toggleTimeSlot(program) {
    const timeSlotSelect = document.getElementById('timeSlotSelect');
    if (!timeSlotSelect) return;
    
    // Clear existing options
    while (timeSlotSelect.firstChild) {
        timeSlotSelect.removeChild(timeSlotSelect.firstChild);
    }
    
    // Add default option
    addTimeSlotOption('Select Time Slot', '');
    
    if (program === 'day') {
        addTimeSlotOption('8:00 - 13:00', '8:00-13:00');
        addTimeSlotOption('12:00 - 17:00', '12:00-17:00');
    } else if (program === 'evening') {
        addTimeSlotOption('17:30 - 22:00', '17:30-22:00');
    } else if (program === 'weekend') {
        addTimeSlotOption('8:00 - 12:00', '8:00-12:00');
        addTimeSlotOption('14:00 - 18:00', '14:00-18:00');
    }
}

// Initialize after DOM load
document.addEventListener('DOMContentLoaded', function() {
    const facultySelect = document.querySelector('select[name="faculty_id"]');
    if (facultySelect) {
        const selectedDept = <?php echo ($action === 'edit' && isset($class['department_id'])) ? $class['department_id'] : (isset($_SESSION['class_form']['department_id']) ? $_SESSION['class_form']['department_id'] : 'null'); ?>;
        if (facultySelect.value) {
            loadDepartments(facultySelect.value, selectedDept);
        }
        
        facultySelect.addEventListener('change', function() {
            if (this.value) {
                loadDepartments(this.value);
            } else {
                const departmentSelect = document.getElementById('departmentSelect');
                if (departmentSelect) {
                    departmentSelect.innerHTML = '<option value="">Select Department</option>';
                }
            }
        });
    }
    
    const programSelect = document.querySelector('select[name="program"]');
    const timeSlotSelect = document.getElementById('timeSlotSelect');
    if (programSelect && timeSlotSelect) {
        if (programSelect.value) {
            toggleTimeSlot(programSelect.value);
            const currentTimeSlot = <?php echo json_encode(isset($class) ? ($class['time_slot'] ?? '') : ''); ?>;
            if (currentTimeSlot) {
                setTimeout(() => {
                    timeSlotSelect.value = currentTimeSlot;
                }, 10);
            }
        }
        
        programSelect.addEventListener('change', function() {
            toggleTimeSlot(this.value);
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>
