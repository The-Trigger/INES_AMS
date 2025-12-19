<?php
// Start session and include required files
session_start();
require_once '../../config/config.php';
require_once '../../classes/Database.php';
require_once '../../config/functions.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

// Get current user
$currentUser = [
    'id' => $_SESSION['user_id'],
    'role' => $_SESSION['user_role'] ?? 'staff',
    'name' => $_SESSION['user_name'] ?? 'User'
];

// Check access
require_once '../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($currentUser['role'], 'classes')) {
    $_SESSION['error'] = 'You do not have permission to access this page.';
    header('Location: dashboard.php');
    exit;
}

// Page setup
$pageTitle = 'Class Management';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Classes', 'url' => 'classes.php']
];

// Initialize database
$db = new Database();



// Get all classes with related data
$classes = $db->fetchAll("
    SELECT 
        c.*,
        d.name as department_name,
        f.name as faculty_name,
        COUNT(s.id) as student_count,
        COUNT(DISTINCT ma.id) as module_count,
        COUNT(DISTINCT t.id) as timetable_count
    FROM classes c
    LEFT JOIN departments d ON c.department_id = d.id
    LEFT JOIN faculties f ON c.faculty_id = f.id
    LEFT JOIN students s ON c.id = s.class_id AND s.status != 'deleted'
    LEFT JOIN module_assignments ma ON c.id = ma.class_id AND ma.status = 'active'
    LEFT JOIN timetables t ON c.id = t.class_id
    WHERE c.status != 'deleted'
    GROUP BY c.id
    ORDER BY c.name
");



// Add CSS for responsive design
$inlineCSS = "
    .badge-active { background-color: #28a745; }
    .badge-inactive { background-color: #6c757d; }
    .badge-full { background-color: #dc3545; }
    .badge-available { background-color: #28a745; }
    .badge-warning { background-color: #ffc107; color: #000; }
    
    .stats-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .class-card {
        border-left: 4px solid #007bff;
        transition: all 0.3s ease;
    }
    
    .class-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .btn-view-details {
        background-color: #00BCD4;
        color: black !important;
        border-radius: 8px;
        padding: 5px 10px;
        border: none;
    }
    .btn-view-details:hover {
        background-color: #00acc1;
    }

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
    .action-pill-students {
        background-color: #28a745;
        color: #fff;
    }
    .action-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
    }
    
    @media (max-width: 768px) {
        .table-responsive {
            font-size: 0.85rem;
        }
        
        .stats-card {
            margin-bottom: 15px;
        }
    }
";

// Include header
require_once '../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo count($classes); ?></h3>
                        <h6 class="mb-0">TOTAL CLASSES</h6>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-school"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo array_sum(array_column($classes, 'student_count')); ?></h3>
                        <h6 class="mb-0">TOTAL STUDENTS</h6>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo array_sum(array_column($classes, 'module_count')); ?></h3>
                        <h6 class="mb-0">TOTAL MODULES</h6>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo count(array_filter($classes, fn($c) => $c['status'] === 'active')); ?></h3>
                        <h6 class="mb-0">ACTIVE CLASSES</h6>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-school"></i> Classes
            </h5>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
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
                        </td>
                        <td><code><?php echo htmlspecialchars($class['code']); ?></code></td>
                        <td><?php echo ucfirst(htmlspecialchars('N/A')); ?></td>
                        <td>Semester <?php echo htmlspecialchars($class['semester'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($class['academic_year'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="badge bg-success">
                                <?php echo $class['student_count']; ?>/<?php echo $class['student_count']; ?>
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
                                <a href="class-details.php?id=<?php echo $class['id']; ?>" class="action-pill action-pill-view" title="View details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button" class="action-pill action-pill-students" title="View students" onclick="window.location.href='students.php?id=<?php echo $class['id']; ?>'">
                                    <i class="fas fa-user-graduate"></i>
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

<script>
function viewClass(id) {
    fetch('../../api/get-class-details.php?id=' + id, {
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
        if (data.error || !data.data) {
            alert(data.error || 'Class data not found');
            return;
        }
        const classData = data.data;
            let content = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Name:</strong>
                            <p>${classData.name}</p>
                        </div>
                        <div class="mb-3">
                            <strong>Code:</strong>
                            <p><code>${classData.code}</code></p>
                        </div>
                        <div class="mb-3">
                            <strong>Department:</strong>
                            <p>${classData.department_name}</p>
                        </div>
                        <div class="mb-3">
                            <strong>Faculty:</strong>
                            <p>${classData.faculty_name}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Academic Year:</strong>
                            <p>${classData.academic_year}</p>
                        </div>
                        <div class="mb-3">
                            <strong>Semester:</strong>
                            <p>${classData.semester}</p>
                        </div>
                        <div class="mb-3">
                            <strong>Status:</strong>
                            <p><span class="badge bg-${classData.status === 'active' ? 'success' : 'secondary'}">${classData.status}</span></p>
                        </div>
                        <div class="mb-3">
                            <strong>Students:</strong>
                            <p>${classData.student_count}</p>
                        </div>
                    </div>
                </div>
            `;
        document.getElementById('viewClassContent').innerHTML = content;
        const modal = new bootstrap.Modal(document.getElementById('viewClassModal'));
        modal.show();
    })
    .catch(error => {
        console.error('Error fetching class details:', error);
        alert('An error occurred while fetching class details.');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
