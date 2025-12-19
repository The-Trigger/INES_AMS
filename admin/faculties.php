<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Faculty Management';
$pageSubtitle = 'Manage academic faculties and their information';

require_once 'includes/header.php';

// Check permissions
if (!hasRole(['super_admin', 'admin'])) {
    redirect('dashboard.php');
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$facultyId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST && $action !== 'list') {
    try {
        $data = [
            'name' => sanitize($_POST['name']),
            'code' => strtoupper(sanitize($_POST['code'])),
            'description' => sanitize($_POST['description']),
            'dean_name' => sanitize($_POST['dean_name']),
            'dean_email' => sanitize($_POST['dean_email']),
            'dean_phone' => sanitize($_POST['dean_phone']),
            'location' => sanitize($_POST['location']),
            'status' => sanitize($_POST['status'])
        ];
        
        if ($action === 'add') {
            // Check if code already exists
            $existing = $db->fetchRow("SELECT id FROM faculties WHERE code = ?", [$data['code']]);
            if ($existing) {
                $message = 'Faculty code already exists';
                $messageType = 'error';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                if ($db->insert('faculties', $data)) {
                    $_SESSION['toast_message'] = 'Faculty created successfully';
                    $_SESSION['toast_type'] = 'success';
                    header('Location: faculties.php');
                    exit;
                }
            }
        } elseif ($action === 'edit' && $facultyId) {
            // Check if code already exists (excluding current faculty)
            $existing = $db->fetchRow("SELECT id FROM faculties WHERE code = ? AND id != ?", [$data['code'], $facultyId]);
            if ($existing) {
                $message = 'Faculty code already exists';
                $messageType = 'error';
            } else {
                $data['updated_at'] = date('Y-m-d H:i:s');
                if ($db->update('faculties', $data, 'id = ?', [$facultyId])) {
                    $_SESSION['toast_message'] = 'Faculty updated successfully';
                    $_SESSION['toast_type'] = 'success';
                    header('Location: faculties.php');
                    exit;
                }
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle delete action
if ($action === 'delete' && $facultyId) {
    try {
        // Check if faculty has departments
        $departmentCount = $db->count('departments', 'faculty_id = ?', [$facultyId]);
        if ($departmentCount > 0) {
            $_SESSION['toast_message'] = 'Cannot delete faculty with existing departments';
            $_SESSION['toast_type'] = 'error';
        } else {
            $faculty = $db->fetchRow('SELECT name FROM faculties WHERE id = ?', [$facultyId]);
            if ($db->delete('faculties', 'id = ?', [$facultyId])) {
                $_SESSION['toast_message'] = 'Faculty deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete faculty';
                $_SESSION['toast_type'] = 'error';
            }
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
    }
    header('Location: faculties.php');
    exit;
}

// Get faculty data for edit
$faculty = null;
if (($action === 'edit' || $action === 'view') && $facultyId) {
    $faculty = $db->fetchRow('SELECT * FROM faculties WHERE id = ?', [$facultyId]);
    if (!$faculty) {
        redirect('faculties.php', 'Faculty not found', 'error');
    }
}

// Get faculties list with statistics
$searchTerm = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$whereConditions = [];
$params = [];

if (!empty($searchTerm)) {
    $whereConditions[] = '(name LIKE ? OR code LIKE ? OR dean_name LIKE ?)';
    $params[] = "%{$searchTerm}%";
    $params[] = "%{$searchTerm}%";
    $params[] = "%{$searchTerm}%";
}

if (!empty($statusFilter)) {
    $whereConditions[] = 'status = ?';
    $params[] = $statusFilter;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$faculties = $db->fetchAll("
    SELECT f.*, 
           COUNT(d.id) as department_count
    FROM faculties f
    LEFT JOIN departments d ON f.id = d.faculty_id
    {$whereClause}
    GROUP BY f.id
    ORDER BY f.name ASC
", $params);

// Get statistics
$stats = [
    'total' => $db->count('faculties'),
    'active' => $db->count('faculties', 'status = ?', ['active']),
    'inactive' => $db->count('faculties', 'status = ?', ['inactive']),
    'total_departments' => $db->count('departments')
];

$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Faculty Management', 'url' => 'faculties.php']
];

if ($action === 'add') {
    $breadcrumbs[] = ['title' => 'Add Faculty', 'url' => ''];
} elseif ($action === 'edit') {
    $breadcrumbs[] = ['title' => 'Edit Faculty', 'url' => ''];
} elseif ($action === 'view') {
    $breadcrumbs[] = ['title' => 'View Faculty', 'url' => ''];
}

// Get toast message from session
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? '';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);
?>

<?php if ($toastMessage): ?>
<div id="toastNotification" class="toast-notification <?php echo $toastType; ?>">
    <i class="fas fa-<?php echo $toastType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
    <span><?php echo htmlspecialchars($toastMessage); ?></span>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-building"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Faculties</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['active']); ?></div>
            <div class="stats-card-label">Active</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-times-circle"></i>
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
            <div class="stats-card-number"><?php echo number_format($stats['total_departments']); ?></div>
            <div class="stats-card-label">Total Departments</div>
        </div>
    </div>
</div>

<!-- Faculty Management Card -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-building text-primary"></i>
            Faculty Management
        </h5>
        <a href="faculties.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add Faculty
        </a>
    </div>
    
    <div class="card-body">
        <!-- Search and Filter -->
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="form-group">
                    <input type="text" class="form-control search-input" placeholder="Search faculties..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" 
                           onchange="window.location.href='faculties.php?search=' + this.value + '&status=<?php echo $statusFilter; ?>'">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <select class="form-control" onchange="window.location.href='faculties.php?search=<?php echo $searchTerm; ?>&status=' + this.value">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='faculties.php'">
                    <i class="fas fa-refresh"></i>
                    Reset
                </button>
            </div>
        </div>
        
        <!-- Faculties Table -->
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>Faculty</th>
                        <th>Code</th>
                        <th>Dean</th>
                        <th>Departments</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faculties)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <i class="fas fa-building fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No faculties found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($faculties as $fac): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($fac['name']); ?></strong>
                                    <?php if ($fac['description']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($fac['description'], 0, 50)); ?>...</small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo htmlspecialchars($fac['code']); ?></span>
                            </td>
                            <td>
                                <?php if ($fac['dean_name']): ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($fac['dean_name']); ?></strong>
                                        <?php if ($fac['dean_email']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($fac['dean_email']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-secondary" style="color: #ffc107; font-weight: bold;"><?php echo $fac['department_count']; ?></span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $fac['status'] === 'active' ? 'success' : 'danger'; ?>">
                                    <?php echo ucfirst($fac['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="faculties.php?action=view&id=<?php echo $fac['id']; ?>" 
                                       class="btn btn-outline-info" data-tooltip="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="faculties.php?action=edit&id=<?php echo $fac['id']; ?>" 
                                       class="btn btn-outline-primary" data-tooltip="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="faculties.php?action=delete&id=<?php echo $fac['id']; ?>" 
                                       class="btn btn-outline-danger btn-delete" 
                                       data-message="Are you sure you want to delete this faculty?"
                                       data-tooltip="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Faculty Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> text-primary"></i>
            <?php echo $action === 'add' ? 'Add New Faculty' : 'Edit Faculty'; ?>
        </h5>
    </div>
    
    <form method="POST" class="ajax-form">
        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Faculty Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" 
                               value="<?php echo htmlspecialchars($faculty['name'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Faculty Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" 
                               value="<?php echo htmlspecialchars($faculty['code'] ?? ''); ?>" 
                               placeholder="e.g., FICT" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" 
                          placeholder="Brief description of the faculty"><?php echo htmlspecialchars($faculty['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Dean Name</label>
                        <input type="text" name="dean_name" class="form-control" 
                               value="<?php echo htmlspecialchars($faculty['dean_name'] ?? ''); ?>" 
                               placeholder="Dean's full name">
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Dean Email</label>
                        <input type="email" name="dean_email" class="form-control" 
                               value="<?php echo htmlspecialchars($faculty['dean_email'] ?? ''); ?>" 
                               placeholder="dean@example.com">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Dean Phone</label>
                        <input type="tel" name="dean_phone" class="form-control" 
                               value="<?php echo htmlspecialchars($faculty['dean_phone'] ?? ''); ?>" 
                               placeholder="+250 788 123 456">
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" 
                               value="<?php echo htmlspecialchars($faculty['location'] ?? ''); ?>" 
                               placeholder="Building/Floor/Room">
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control" required>
                    <option value="active" <?php echo ($faculty['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($faculty['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>
        
        <div class="card-footer">
            <div class="d-flex justify-content-between">
                <a href="faculties.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $action === 'add' ? 'Create Faculty' : 'Update Faculty'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<?php elseif ($action === 'view'): ?>
<!-- View Faculty Details -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-building text-primary"></i>
            Faculty Details
        </h5>
        <div>
            <a href="faculties.php?action=edit&id=<?php echo $faculty['id']; ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-edit"></i>
                Edit Faculty
            </a>
            <a href="faculties.php" class="btn btn-secondary btn-sm">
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
                        <th width="30%">Faculty Name:</th>
                        <td><?php echo htmlspecialchars($faculty['name']); ?></td>
                    </tr>
                    <tr>
                        <th>Faculty Code:</th>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($faculty['code']); ?></span></td>
                    </tr>
                    <tr>
                        <th>Status:</th>
                        <td>
                            <span class="badge badge-<?php echo $faculty['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($faculty['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Location:</th>
                        <td><?php echo htmlspecialchars($faculty['location'] ?: 'Not specified'); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">Dean Name:</th>
                        <td><?php echo htmlspecialchars($faculty['dean_name'] ?: 'Not assigned'); ?></td>
                    </tr>
                    <tr>
                        <th>Dean Email:</th>
                        <td><?php echo htmlspecialchars($faculty['dean_email'] ?: 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>Dean Phone:</th>
                        <td><?php echo htmlspecialchars($faculty['dean_phone'] ?: 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>Created:</th>
                        <td><?php echo formatDate($faculty['created_at']); ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <?php if ($faculty['description']): ?>
        <div class="mt-3">
            <h6>Description:</h6>
            <p class="text-muted"><?php echo nl2br(htmlspecialchars($faculty['description'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Departments in this Faculty -->
        <?php
        $departments = $db->fetchAll("
            SELECT * FROM departments 
            WHERE faculty_id = ? 
            ORDER BY name ASC
        ", [$faculty['id']]);
        ?>
        
        <div class="mt-4">
            <h6>Departments (<?php echo count($departments); ?>)</h6>
            <?php if (empty($departments)): ?>
                <p class="text-muted">No departments found in this faculty.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Department Name</th>
                                <th>Code</th>
                                <th>HOD</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($dept['name']); ?></td>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($dept['code']); ?></span></td>
                                <td><?php echo htmlspecialchars($dept['hod_name'] ?: 'Not assigned'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $dept['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($dept['status']); ?>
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
    
    .search-input {
        border-radius: var(--border-radius);
    }
    
    .data-table th {
        background: var(--light-gray);
        font-weight: 600;
        border-bottom: 2px solid var(--border-color);
    }
    
    .card-footer {
        background: var(--light-gray);
        border-top: 1px solid var(--border-color);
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

<?php require_once 'includes/footer.php'; ?>
