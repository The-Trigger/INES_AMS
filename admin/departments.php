<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Department Management';
$pageSubtitle = 'Manage academic departments';

// Load config and Database class FIRST
require_once '../config/config.php';

// Initialize database and variables BEFORE including header
$db = new Database();
$action = $_GET['action'] ?? 'list';
$departmentId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions BEFORE header output
if ($_POST && $action !== 'list') {
    try {
        $data = [
            'name' => sanitize($_POST['name']),
            'code' => strtoupper(sanitize($_POST['code'])),
            'description' => sanitize($_POST['description']),
            'faculty_id' => (int)$_POST['faculty_id'],
            'hod_name' => sanitize($_POST['hod_name']),
            'hod_email' => sanitize($_POST['hod_email']),
            'hod_phone' => sanitize($_POST['hod_phone']),
            'location' => sanitize($_POST['location']),
            'status' => sanitize($_POST['status'])
        ];
        
        if ($action === 'add') {
            $data['created_at'] = date('Y-m-d H:i:s');
            if ($db->insert('departments', $data)) {
                $_SESSION['toast_message'] = 'Department created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: departments.php');
                exit;
            } else {
                $message = 'Failed to create department';
                $messageType = 'error';
            }
        } elseif ($action === 'edit' && $departmentId) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $result = $db->update('departments', $data, 'id = :dept_id', [':dept_id' => $departmentId]);
            if ($result) {
                $_SESSION['toast_message'] = 'Department updated successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: departments.php');
                exit;
            } else {
                $message = 'Failed to update department. Please check your data and try again.';
                $messageType = 'error';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle delete action
if ($action === 'delete' && $departmentId) {
    try {
        // Check if department has classes
        $classCount = $db->count('classes', 'department_id = ?', [$departmentId]);
        if ($classCount > 0) {
            $_SESSION['toast_message'] = 'Cannot delete department with existing classes';
            $_SESSION['toast_type'] = 'error';
        } else {
            $department = $db->fetchRow('SELECT name FROM departments WHERE id = ?', [$departmentId]);
            if ($db->delete('departments', 'id = ?', [$departmentId])) {
                $_SESSION['toast_message'] = 'Department deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete department';
                $_SESSION['toast_type'] = 'error';
            }
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
    }
    header('Location: departments.php');
    exit;
}

// Get data
$departments = [];
$stats = [];
$faculties = [];

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    
    $departments = $db->fetchAll("
        SELECT d.*, f.name as faculty_name,
               COUNT(DISTINCT c.id) as class_count,
               COUNT(DISTINCT s.id) as student_count
        FROM departments d
        LEFT JOIN faculties f ON d.faculty_id = f.id
        LEFT JOIN classes c ON d.id = c.department_id
        LEFT JOIN students s ON d.id = s.department_id
        GROUP BY d.id
        ORDER BY f.name, d.name
    ");
    
    $stats = [
        'total' => $db->count('departments'),
        'active' => $db->count('departments', 'status = ?', ['active']),
        'inactive' => $db->count('departments', 'status = ?', ['inactive']),
        'classes' => $db->count('classes')
    ];
} catch (Exception $e) {
    $departments = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'classes' => 0];
}

// Get department for editing or viewing
$department = null;
if (($action === 'edit' || $action === 'view') && $departmentId) {
    $department = $db->fetchRow("SELECT * FROM departments WHERE id = ?", [$departmentId]);
    if (!$department) {
        $_SESSION['toast_message'] = 'Department not found';
        $_SESSION['toast_type'] = 'error';
        header('Location: departments.php');
        exit;
    }
}

// Get toast message from session
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? '';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);

// NOW include header after all processing is done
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
    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-sitemap"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Departments</div>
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
            <div class="stats-card-label">Total Classes</div>
        </div>
    </div>
</div>

<!-- Department Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-sitemap text-primary"></i> Department Management
        </h5>
        <div class="d-flex gap-2">
            <input type="text" class="form-control" id="searchInput" placeholder="Search departments..." style="width: 300px;">
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Department
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="departmentsTable">
                <thead>
                    <tr>
                        <th>Department Info</th>
                        <th>Faculty</th>
                        <th>Head of Department</th>
                        <th>Contact</th>
                        <th>Statistics</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departments as $dept): ?>
                    <tr>
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($dept['name']); ?></h6>
                            <small class="text-muted">Code: <strong><?php echo htmlspecialchars($dept['code']); ?></strong></small>
                            <?php if ($dept['location']): ?>
                                <br><small class="text-info"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dept['location']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-primary" style="color: #000; font-weight: bold;"><?php echo htmlspecialchars($dept['faculty_name']); ?></span></td>
                        <td><?php echo htmlspecialchars($dept['hod_name'] ?? 'Not assigned'); ?></td>
                        <td>
                            <?php if (!empty($dept['hod_email'] ?? '')): ?>
                                <small><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($dept['hod_email']); ?></small><br>
                            <?php endif; ?>
                            <?php if (!empty($dept['hod_phone'] ?? '')): ?>
                                <small><i class="fas fa-phone"></i> <?php echo htmlspecialchars($dept['hod_phone']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo $dept['class_count']; ?> Classes</span><br>
                            <span class="badge badge-success"><?php echo $dept['student_count']; ?> Students</span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $dept['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($dept['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?action=view&id=<?php echo $dept['id']; ?>" 
                                   class="btn btn-outline-info" data-tooltip="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?action=edit&id=<?php echo $dept['id']; ?>" 
                                   class="btn btn-outline-primary" data-tooltip="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $dept['id']; ?>" 
                                   class="btn btn-outline-danger btn-delete" 
                                   data-message="Are you sure you want to delete this department?"
                                   data-tooltip="Delete"
                                   onclick="return confirm('Are you sure you want to delete this department?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> text-primary"></i>
            <?php echo $action === 'add' ? 'Add New Department' : 'Edit Department'; ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $departmentId ?? ''; ?>">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">Department Information</h6>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($department['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department Code *</label>
                        <input type="text" class="form-control" name="code" 
                               value="<?php echo htmlspecialchars($department['code'] ?? ''); ?>" 
                               style="text-transform: uppercase;" maxlength="10" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo ($department['faculty_id'] ?? '') == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="4"><?php echo htmlspecialchars($department['description'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">Contact & Details</h6>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Head of Department</label>
                        <input type="text" class="form-control" name="hod_name" 
                               value="<?php echo htmlspecialchars($department['hod_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">HOD Email</label>
                        <input type="email" class="form-control" name="hod_email" 
                               value="<?php echo htmlspecialchars($department['hod_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">HOD Phone</label>
                        <input type="tel" class="form-control" name="hod_phone" 
                               value="<?php echo htmlspecialchars($department['hod_phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" class="form-control" name="location" 
                               value="<?php echo htmlspecialchars($department['location'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo ($department['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($department['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Department' : 'Update Department'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'view' && $department): ?>
<!-- View Department Details -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h5 class="card-title mb-0">
            <i class="fas fa-sitemap text-primary"></i>
            Department Details
        </h5>
        <div class="mt-2 mt-md-0">
            <a href="?action=edit&id=<?php echo $department['id']; ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-edit"></i>
                Edit Department
            </a>
            <a href="?action=list" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>
                Back to List
            </a>
        </div>
    </div>
    
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">Department Name:</th>
                        <td><?php echo htmlspecialchars($department['name']); ?></td>
                    </tr>
                    <tr>
                        <th>Department Code:</th>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($department['code']); ?></span></td>
                    </tr>
                    <tr>
                        <th>Faculty:</th>
                        <td>
                            <?php 
                            $faculty = $db->fetchRow('SELECT name FROM faculties WHERE id = ?', [$department['faculty_id']]);
                            echo htmlspecialchars($faculty['name'] ?? 'N/A');
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Status:</th>
                        <td>
                            <span class="badge badge-<?php echo $department['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($department['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Location:</th>
                        <td><?php echo htmlspecialchars($department['location'] ?: 'Not specified'); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">HOD Name:</th>
                        <td><?php echo htmlspecialchars($department['hod_name'] ?: 'Not assigned'); ?></td>
                    </tr>
                    <tr>
                        <th>HOD Email:</th>
                        <td><?php echo htmlspecialchars($department['hod_email'] ?: 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>HOD Phone:</th>
                        <td><?php echo htmlspecialchars($department['hod_phone'] ?: 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>Created:</th>
                        <td><?php echo date('M d, Y', strtotime($department['created_at'])); ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <?php if ($department['description']): ?>
        <div class="mt-3">
            <h6>Description:</h6>
            <p class="text-muted"><?php echo nl2br(htmlspecialchars($department['description'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Classes in this Department -->
        <?php
        $classes = $db->fetchAll("
            SELECT * FROM classes 
            WHERE department_id = ? 
            ORDER BY name ASC
        ", [$department['id']]);
        ?>
        
        <div class="mt-4">
            <h6>Classes (<?php echo count($classes); ?>)</h6>
            <?php if (empty($classes)): ?>
                <p class="text-muted">No classes found in this department.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Class Name</th>
                                <th>Code</th>
                                <th>Program</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['name']); ?></td>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($class['code']); ?></span></td>
                                <td><?php echo ucfirst($class['program'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $class['status'] === 'active' ? 'success' : 'danger'; ?>">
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
</div>
<?php endif; ?>

<style>
    .btn-group-sm > .btn, .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    .table-borderless th,
    .table-borderless td {
        border: none;
        padding: 0.5rem 0;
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
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .card-header .d-flex {
            flex-direction: column;
            align-items: flex-start !important;
        }
        
        .card-header .btn-group {
            margin-top: 10px;
        }
        
        .table-responsive {
            font-size: 0.85rem;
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
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#departmentsTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});
";

require_once 'includes/footer.php';
?>
