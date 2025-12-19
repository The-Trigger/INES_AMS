<?php
// Handle fetch_view AJAX before any output
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$classId = $_POST['id'] ?? $_GET['id'] ?? null;

if ($action === 'fetch_view' && $classId) {
    // Disable ALL error reporting and output
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 0);
    
    // Clean ALL output buffers
    while (ob_get_level()) ob_end_clean();
    
    // Set JSON header immediately
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        // Load config without any output
        $configPath = realpath(__DIR__ . '/../../config/config.php');
        if ($configPath && file_exists($configPath)) {
            require_once $configPath;
        }

        // Initialize session silently
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Not authenticated']);
            exit;
        }

        $db = new Database();
        $hodSecurity = new HoDSecurity();
        $departmentId = $hodSecurity->getDepartmentId();

        $class = $db->fetchRow("SELECT * FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
        if (!$class) {
            echo json_encode(['error' => 'Class not found']);
            exit;
        }
        
        $students = $db->fetchAll("SELECT id, student_id, name, email, gender FROM students WHERE class_id = ? AND status = 'active' ORDER BY name", [$classId]);
        $boys = array_filter($students, fn($s) => strtolower($s['gender']) === 'male');
        $girls = array_filter($students, fn($s) => strtolower($s['gender']) === 'female');
        $boyLeader = $boys[0] ?? null;
        $girlLeader = $girls[0] ?? null;
        
        echo json_encode([
            'class' => $class,
            'students' => $students,
            'boyLeader' => $boyLeader,
            'girlLeader' => $girlLeader
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
        
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Server error occurred']);
        exit;
    }
}

// Normal page initialization
$pageTitle = 'Class Management';
$pageSubtitle = 'Manage classes in your department';

require_once '../../config/config.php';

$db = new Database();
$message = '';
$messageType = '';

// Initialize before header to allow redirects
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$hodSecurity = new HoDSecurity();

// Handle form submissions (BEFORE header include to allow redirects)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $departmentId = $hodSecurity->getDepartmentId();
    
    try {
        if ($action === 'delete' && $classId) {
            // Validate class belongs to department
            if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
                $_SESSION['toast_message'] = 'Access denied: Class not in your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: classes.php');
                exit;
            }
            
            // Check if the class has students
            $studentCount = $db->count('students', 'class_id = ?', [$classId]);
            if ($studentCount > 0) {
                $_SESSION['toast_message'] = 'Cannot delete class because it has ' . $studentCount . ' students assigned';
                $_SESSION['toast_type'] = 'error';
                header('Location: classes.php');
                exit;
            }
            
            if ($db->delete('classes', 'id = ?', [$classId])) {
                $_SESSION['toast_message'] = 'Class deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete class';
                $_SESSION['toast_type'] = 'error';
            }
            header('Location: classes.php');
            exit;
            
        } elseif ($action === 'edit' && $classId) {
            // Validate class belongs to department
            if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
                $_SESSION['toast_message'] = 'Access denied: Class not in your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: classes.php');
                exit;
            }
            
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'code' => strtoupper(sanitize($_POST['code'] ?? '')),
                'student_count' => (int)($_POST['student_count'] ?? 0),
                'description' => sanitize($_POST['description'] ?? ''),
                'semester' => sanitize($_POST['semester'] ?? ''),
                'academic_year' => sanitize($_POST['academic_year'] ?? ''),
                'program' => sanitize($_POST['program'] ?? ''),
                'time_slot' => sanitize($_POST['time_slot'] ?? ''),
                'status' => sanitize($_POST['status'] ?? 'active'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->update('classes', $data, 'id = ?', [$classId])) {
                $_SESSION['toast_message'] = 'Class updated successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to update class';
                $_SESSION['toast_type'] = 'error';
            }
            header('Location: classes.php');
            exit;
            
        } elseif ($action === 'add') {
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'code' => strtoupper(sanitize($_POST['code'] ?? '')),
                'student_count' => (int)($_POST['student_count'] ?? 0),
                'description' => sanitize($_POST['description'] ?? ''),
                'faculty_id' => (int)($_POST['faculty_id'] ?? 0),
                'department_id' => $departmentId, // Locked to HoD's department
                'semester' => sanitize($_POST['semester'] ?? ''),
                'academic_year' => sanitize($_POST['academic_year'] ?? ''),
                'program' => sanitize($_POST['program'] ?? ''),
                'time_slot' => sanitize($_POST['time_slot'] ?? ''),
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('classes', $data)) {
                $_SESSION['toast_message'] = 'Class created successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to create class';
                $_SESSION['toast_type'] = 'error';
            }
            header('Location: classes.php');
            exit;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Now load header normally
require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();

// Get data
$classes = [];
$stats = [];
$faculties = [];

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    
    if ($action === 'list') {
        // Get classes for this department only
        $classes = $db->fetchAll("
            SELECT c.*, f.name as faculty_name, d.name as department_name,
                   COUNT(DISTINCT s.id) as student_count_actual
            FROM classes c
            LEFT JOIN faculties f ON c.faculty_id = f.id
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
            WHERE c.department_id = ?
            GROUP BY c.id
            ORDER BY c.name
        ", [$departmentId]);

        $stats = [
            'total' => $db->count('classes', 'department_id = ?', [$departmentId]),
            'active' => $db->count('classes', 'status = ? AND department_id = ?', ['active', $departmentId]),
            'inactive' => $db->count('classes', 'status = ? AND department_id = ?', ['inactive', $departmentId]),
            'students' => $db->count('students', 'class_id IN (SELECT id FROM classes WHERE department_id = ?)', [$departmentId])
        ];
    } elseif ($action === 'edit' && $classId) {
        $class = $db->fetchRow("SELECT * FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
        if (!$class) {
            $_SESSION['toast_message'] = 'Class not found or access denied';
            $_SESSION['toast_type'] = 'error';
            header('Location: classes.php');
            exit;
        }
    }

} catch (Exception $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'error';
    $classes = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'students' => 0];
}

$additionalJS = ['https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js', 'https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js'];
?>
<?php if ($action === 'list'): ?>
<?php
$metricCards = [
    ['label' => 'Total Classes', 'value' => $stats['total'], 'icon' => 'fas fa-school'],
    ['label' => 'Active Classes', 'value' => $stats['active'], 'icon' => 'fas fa-check-circle'],
    ['label' => 'Inactive Classes', 'value' => $stats['inactive'], 'icon' => 'fas fa-pause-circle'],
    ['label' => 'Total Students', 'value' => $stats['students'], 'icon' => 'fas fa-user-graduate']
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

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-school"></i> Classes in <?php echo htmlspecialchars($departmentData['name']); ?>
            </h5>
            <a href="?action=add" class="btn btn-success btn-lg">
                <i class="fas fa-plus"></i> Add New Class
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($classes)): ?>
            <div class="text-center py-5">
                <i class="fas fa-school fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No classes found</h5>
                <p class="text-muted">Get started by adding your first class.</p>
                <a href="?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Class
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="classesTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Program</th>
                            <th>Semester</th>
                            <th>Academic Year</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($class['name']); ?></strong>
                                <?php if (isset($class['description']) && $class['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($class['description']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><code><?php echo htmlspecialchars($class['code']); ?></code></td>
                            <td><?php echo ucfirst(htmlspecialchars($class['program'] ?? 'N/A')); ?></td>
                            <td>Semester <?php echo htmlspecialchars($class['semester'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($class['academic_year'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge bg-success">
                                    <?php echo $class['student_count_actual']; ?>/<?php echo $class['student_count']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($class['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-pill-group">
                                    <button type="button" class="action-pill action-pill-view" title="View details"
                                            onclick="viewClass(<?php echo $class['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-students" title="View students"
                                            onclick="location.href='students.php?class_id=<?php echo $class['id']; ?>'">
                                        <i class="fas fa-user-graduate"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-edit" title="Edit"
                                            onclick="location.href='?action=edit&id=<?php echo $class['id']; ?>'">
                                        <i class="fas fa-pencil-alt"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-delete" title="Delete"
                                            onclick="confirmDelete(<?php echo $class['id']; ?>)">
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
    .action-pill-students {
        background-color: #28a745;
        color: #fff;
    }
    .action-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
    }
</style>

<?php elseif ($action === 'add'): ?>
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus"></i> Add New Class
            </h5>
            <a href="?action=list" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="?action=add">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="name" class="form-label">Class Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                        <small class="text-muted">e.g., Year 1 Computer Science A</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="code" class="form-label">Class Code *</label>
                        <input type="text" class="form-control" id="code" name="code" required>
                        <small class="text-muted">e.g., CS1A</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="faculty_id" class="form-label">Faculty *</label>
                        <select class="form-control" id="faculty_id" name="faculty_id" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" <?php echo $faculty['id'] == $departmentData['faculty_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="department" class="form-label">Department *</label>
                        <input type="text" class="form-control" id="department" value="<?php echo htmlspecialchars($departmentData['name']); ?>" readonly>
                        <small class="text-muted">Locked to your department</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="program" class="form-label">Program *</label>
                        <select class="form-control" id="program" name="program" required>
                            <option value="">Select Program</option>
                            <option value="bachelor">Bachelor's Degree</option>
                            <option value="diploma">Diploma</option>
                            <option value="certificate">Certificate</option>
                            <option value="masters">Master's Degree</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="semester" class="form-label">Semester *</label>
                        <select class="form-control" id="semester" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="academic_year" class="form-label">Academic Year *</label>
                        <input type="text" class="form-control" id="academic_year" name="academic_year" placeholder="e.g., 2024-2025" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="student_count" class="form-label">Maximum Students *</label>
                        <input type="number" class="form-control" id="student_count" name="student_count" min="1" value="50" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="time_slot" class="form-label">Time Slot</label>
                        <select class="form-control" id="time_slot" name="time_slot">
                            <option value="">Select Time Slot</option>
                            <option value="morning">Morning (8:00 AM - 12:00 PM)</option>
                            <option value="afternoon">Afternoon (12:00 PM - 5:00 PM)</option>
                            <option value="evening">Evening (5:00 PM - 9:00 PM)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Class
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'edit' && isset($class)): ?>
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-edit"></i> Edit Class
            </h5>
            <a href="?action=list" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="?action=edit&id=<?php echo $classId; ?>">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="name" class="form-label">Class Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($class['name']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="code" class="form-label">Class Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?php echo htmlspecialchars($class['code']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="program" class="form-label">Program *</label>
                        <select class="form-control" id="program" name="program" required>
                            <option value="bachelor" <?php echo $class['program'] === 'bachelor' ? 'selected' : ''; ?>>Bachelor's Degree</option>
                            <option value="diploma" <?php echo $class['program'] === 'diploma' ? 'selected' : ''; ?>>Diploma</option>
                            <option value="certificate" <?php echo $class['program'] === 'certificate' ? 'selected' : ''; ?>>Certificate</option>
                            <option value="masters" <?php echo $class['program'] === 'masters' ? 'selected' : ''; ?>>Master's Degree</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="semester" class="form-label">Semester *</label>
                        <select class="form-control" id="semester" name="semester" required>
                            <option value="1" <?php echo $class['semester'] === '1' ? 'selected' : ''; ?>>Semester 1</option>
                            <option value="2" <?php echo $class['semester'] === '2' ? 'selected' : ''; ?>>Semester 2</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="academic_year" class="form-label">Academic Year *</label>
                        <input type="text" class="form-control" id="academic_year" name="academic_year" value="<?php echo htmlspecialchars($class['academic_year']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="student_count" class="form-label">Maximum Students *</label>
                        <input type="number" class="form-control" id="student_count" name="student_count" min="1" value="<?php echo $class['student_count']; ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="time_slot" class="form-label">Time Slot</label>
                        <select class="form-control" id="time_slot" name="time_slot">
                            <option value="">Select Time Slot</option>
                            <option value="morning" <?php echo $class['time_slot'] === 'morning' ? 'selected' : ''; ?>>Morning (8:00 AM - 12:00 PM)</option>
                            <option value="afternoon" <?php echo $class['time_slot'] === 'afternoon' ? 'selected' : ''; ?>>Afternoon (12:00 PM - 5:00 PM)</option>
                            <option value="evening" <?php echo $class['time_slot'] === 'evening' ? 'selected' : ''; ?>>Evening (5:00 PM - 9:00 PM)</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="active" <?php echo $class['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $class['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($class['description'] ?? ''); ?></textarea>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
<?php endif; ?>

<!-- View Class Modal -->
<div class="modal fade" id="viewClassModal" tabindex="-1" aria-labelledby="viewClassModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewClassModalLabel">View Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewClassContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this class?</p>
                <p class="text-danger"><strong>Warning:</strong> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteId').value = id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function viewClass(id) {
    fetch('?action=fetch_view&id=' + id, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Cache-Control': 'no-cache'
        }
    })
    .then(response => {
        // Check if response is actually JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server returned non-JSON response');
        }
        return response.json();
    })
    .then(data => {
        if (data.error) {
            alert(data.error);
            return;
        }
            let content = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label><strong>Class Name:</strong></label>
                            <p>${data.class.name || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label><strong>Class Code:</strong></label>
                            <p>${data.class.code || 'N/A'}</p>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label><strong>Program:</strong></label>
                            <p>${(data.class.program || 'N/A').charAt(0).toUpperCase() + (data.class.program || 'N/A').slice(1)} Degree</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label><strong>Semester:</strong></label>
                            <p>Semester ${data.class.semester || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label><strong>Academic Year:</strong></label>
                            <p>${data.class.academic_year || 'N/A'}</p>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label><strong>Maximum Students:</strong></label>
                            <p>${data.class.student_count || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label><strong>Time Slot:</strong></label>
                            <p>${data.class.time_slot || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label><strong>Status:</strong></label>
                            <p>${(data.class.status || 'N/A').charAt(0).toUpperCase() + (data.class.status || 'N/A').slice(1)}</p>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label><strong>Description:</strong></label>
                    <p>${data.class.description || 'No description'}</p>
                </div>
                <div class="mb-3">
                    <label><strong>Boy Leader:</strong></label>
                    <p>${data.boyLeader ? `${data.boyLeader.name} (${data.boyLeader.student_id})` : 'No boy leader assigned'}</p>
                </div>
                <div class="mb-3">
                    <label><strong>Girl Leader:</strong></label>
                    <p>${data.girlLeader ? `${data.girlLeader.name} (${data.girlLeader.student_id})` : 'No girl leader assigned'}</p>
                </div>
                <div class="mb-3">
                    <label><strong>Enrolled Students (${data.students.length}):</strong></label>
                    ${data.students.length > 0 ? `
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Gender</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.students.map(s => `
                                    <tr>
                                        <td>${s.student_id}</td>
                                        <td>${s.name}</td>
                                        <td>${s.email}</td>
                                        <td>${(s.gender || 'N/A').charAt(0).toUpperCase() + (s.gender || 'N/A').slice(1)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                    ` : '<p>No students enrolled yet.</p>'}
                </div>
            `;
            document.getElementById('viewClassContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('viewClassModal')).show();
        })
        .catch(error => {
            console.error('Fetch Error:', error);
            console.error('Error details:', error.message);
            alert('Failed to load class details. Please check the console for more information.');
        });
}

// Initialize DataTable
$(document).ready(function() {
    $('#classesTable').DataTable({
        order: [[0, 'asc']],
        pageLength: 25,
        language: {
            search: "Search classes:",
            lengthMenu: "Show _MENU_ classes per page",
            info: "Showing _START_ to _END_ of _TOTAL_ classes",
            infoEmpty: "No classes found",
            infoFiltered: "(filtered from _MAX_ total classes)"
        }
    });
});
</script>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

<?php require_once '../includes/footer.php'; ?>

