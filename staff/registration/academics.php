<?php
$pageTitle = 'Academics';
$pageSubtitle = 'Manage academic programs, modules, and schedules';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();

// Load header
require_once '../includes/header.php';

// Check if user is director_academics (has access to all departments)
$userRole = strtolower($currentUser['role'] ?? '');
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

// Get statistics
$stats = [];
$faculties = [];
$departments = [];
$classes = [];
$modules = [];

try {
    // Get faculties and departments
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    
    if ($departmentId === null) {
        // director_academics: get all departments and classes
        $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' ORDER BY name");
        $classes = $db->fetchAll("SELECT id, name, code, department_id FROM classes WHERE status = 'active' ORDER BY name");
        $modules = $db->fetchAll("SELECT id, name, code, department_id FROM modules WHERE status = 'active' ORDER BY name");
        
        $stats = [
            'faculties' => count($faculties),
            'departments' => count($departments),
            'classes' => count($classes),
            'modules' => count($modules),
            'students' => $db->count('students'),
            'lecturers' => $db->count('lecturers')
        ];
    } else {
        // department_head: get only their department
        $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE id = ? AND status = 'active'", [$departmentId]);
        $classes = $db->fetchAll("SELECT id, name, code, department_id FROM classes WHERE department_id = ? AND status = 'active' ORDER BY name", [$departmentId]);
        $modules = $db->fetchAll("SELECT id, name, code, department_id FROM modules WHERE department_id = ? AND status = 'active' ORDER BY name", [$departmentId]);
        
        $stats = [
            'departments' => 1,
            'classes' => count($classes),
            'modules' => count($modules),
            'students' => $db->count('students s JOIN classes c ON s.class_id = c.id', 'c.department_id = ?', [$departmentId]),
            'lecturers' => $db->count('lecturers', 'department_id = ?', [$departmentId])
        ];
    }
} catch (Exception $e) {
    $stats = ['faculties' => 0, 'departments' => 0, 'classes' => 0, 'modules' => 0, 'students' => 0, 'lecturers' => 0];
}
?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <?php if ($departmentId === null): ?>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-university"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['faculties']); ?></h3>
            <p>FACULTIES</p>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-building"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['departments']); ?></h3>
            <p>DEPARTMENTS</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-door-open"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['classes']); ?></h3>
            <p>CLASSES</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-book"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['modules']); ?></h3>
            <p>MODULES</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-user-graduate"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['students']); ?></h3>
            <p>STUDENTS</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-chalkboard-teacher"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['lecturers']); ?></h3>
            <p>LECTURERS</p>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-graduation-cap fa-3x text-primary mb-3"></i>
                <h5>Classes</h5>
                <p class="text-muted">Manage academic classes and programs</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-book fa-3x text-success mb-3"></i>
                <h5>Modules</h5>
                <p class="text-muted">Manage course modules and curriculum</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-calendar-alt fa-3x text-info mb-3"></i>
                <h5>Timetable</h5>
                <p class="text-muted">View and manage class schedules</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-chart-line fa-3x text-warning mb-3"></i>
                <h5>Reports</h5>
                <p class="text-muted">Generate academic reports</p>
            </div>
        </div>
    </div>
</div>

<!-- Recent Classes -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-chalkboard"></i> Recent Classes
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($classes)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No classes found.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Class Name</th>
                        <th>Code</th>
                        <?php if ($departmentId === null): ?>
                        <th>Department</th>
                        <?php endif; ?>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($classes, 0, 10) as $class): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($class['name']); ?></td>
                        <td><?php echo htmlspecialchars($class['code'] ?? 'N/A'); ?></td>
                        <?php if ($departmentId === null): ?>
                        <td>
                            <?php
                            $dept = array_filter($departments, fn($d) => $d['id'] == $class['department_id']);
                            $deptName = !empty($dept) ? reset($dept)['name'] : 'N/A';
                            echo htmlspecialchars($deptName);
                            ?>
                        </td>
                        <?php endif; ?>
                        <td><span class="badge bg-success">Active</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Modules -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-book"></i> Recent Modules
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($modules)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No modules found.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Module Name</th>
                        <th>Code</th>
                        <?php if ($departmentId === null): ?>
                        <th>Department</th>
                        <?php endif; ?>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($modules, 0, 10) as $module): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($module['name']); ?></td>
                        <td><?php echo htmlspecialchars($module['code'] ?? 'N/A'); ?></td>
                        <?php if ($departmentId === null): ?>
                        <td>
                            <?php
                            $dept = array_filter($departments, fn($d) => $d['id'] == $module['department_id']);
                            $deptName = !empty($dept) ? reset($dept)['name'] : 'N/A';
                            echo htmlspecialchars($deptName);
                            ?>
                        </td>
                        <?php endif; ?>
                        <td><span class="badge bg-success">Active</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
