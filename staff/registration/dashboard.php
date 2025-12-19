<?php
$pageTitle = 'Registration Dashboard';
$pageSubtitle = 'Overview of student registrations and department statistics';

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

// Get dashboard statistics
$stats = [];
$recentRegistrations = [];
$registrationTrends = [];
$departmentStats = [];

try {
    // Registration statistics
    if ($departmentId === null) {
        // director_academics: get all statistics
        $stats = [
            'total' => $db->count('student_registrations'),
            'pending' => $db->count('student_registrations', 'status = ?', ['pending']),
            'approved' => $db->count('student_registrations', 'status = ?', ['approved']),
            'rejected' => $db->count('student_registrations', 'status = ?', ['rejected']),
            'today' => $db->count('student_registrations', 'DATE(created_at) = CURDATE()'),
            'this_week' => $db->count('student_registrations', 'WEEK(created_at) = WEEK(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())'),
            'today_pending' => $db->count('student_registrations', 'status = ? AND DATE(created_at) = CURDATE()', ['pending']),
        ];
        
        // Recent registrations (last 10)
        $recentRegistrations = $db->fetchAll("
            SELECT sr.*, u.first_name as approver_first_name, u.last_name as approver_last_name
            FROM student_registrations sr
            LEFT JOIN users u ON sr.approved_by = u.id
            ORDER BY sr.created_at DESC
            LIMIT 10
        ");
        
        // Registration trends (last 30 days)
        $registrationTrends = $db->fetchAll("
            SELECT DATE(created_at) as date, COUNT(*) as count, status
            FROM student_registrations 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at), status
            ORDER BY date DESC
        ");
        
        // Department statistics
        $departmentStats = $db->fetchAll("
            SELECT d.name as department_name, d.id,
                   COUNT(sr.id) as total_registrations,
                   SUM(CASE WHEN sr.status = 'pending' THEN 1 ELSE 0 END) as pending,
                   SUM(CASE WHEN sr.status = 'approved' THEN 1 ELSE 0 END) as approved,
                   SUM(CASE WHEN sr.status = 'rejected' THEN 1 ELSE 0 END) as rejected
            FROM departments d
            LEFT JOIN student_registrations sr ON d.id = sr.department_id
            GROUP BY d.id, d.name
            ORDER BY total_registrations DESC
        ");
    } else {
        // department_head: get only their department statistics
        $stats = [
            'total' => $db->count('student_registrations', 'department_id = ?', [$departmentId]),
            'pending' => $db->count('student_registrations', 'department_id = ? AND status = ?', [$departmentId, 'pending']),
            'approved' => $db->count('student_registrations', 'department_id = ? AND status = ?', [$departmentId, 'approved']),
            'rejected' => $db->count('student_registrations', 'department_id = ? AND status = ?', [$departmentId, 'rejected']),
            'today' => $db->count('student_registrations', 'department_id = ? AND DATE(created_at) = CURDATE()', [$departmentId]),
            'this_week' => $db->count('student_registrations', 'department_id = ? AND WEEK(created_at) = WEEK(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())', [$departmentId]),
            'today_pending' => $db->count('student_registrations', 'department_id = ? AND status = ? AND DATE(created_at) = CURDATE()', [$departmentId, 'pending']),
        ];
        
        // Recent registrations for this department
        $recentRegistrations = $db->fetchAll("
            SELECT sr.*, u.first_name as approver_first_name, u.last_name as approver_last_name
            FROM student_registrations sr
            LEFT JOIN users u ON sr.approved_by = u.id
            WHERE sr.department_id = ?
            ORDER BY sr.created_at DESC
            LIMIT 10
        ", [$departmentId]);
        
        // Registration trends for this department
        $registrationTrends = $db->fetchAll("
            SELECT DATE(created_at) as date, COUNT(*) as count, status
            FROM student_registrations 
            WHERE department_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at), status
            ORDER BY date DESC
        ", [$departmentId]);
    }
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'today' => 0, 'this_week' => 0, 'today_pending' => 0];
    $recentRegistrations = [];
    $registrationTrends = [];
    $departmentStats = [];
}
?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['total']); ?></h3>
            <p>Total Registrations</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['pending']); ?></h3>
            <p>Pending</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['approved']); ?></h3>
            <p>Approved</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['rejected']); ?></h3>
            <p>Rejected</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-day"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['today']); ?></h3>
            <p>Today</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-week"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['this_week']); ?></h3>
            <p>This Week</p>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-list fa-3x text-primary mb-3"></i>
                <h5>View Registrations</h5>
                <p class="text-muted">Manage student registrations</p>
                <a href="registrations.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-arrow-right"></i> Go to Registrations
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-user-graduate fa-3x text-success mb-3"></i>
                <h5>Manage Students</h5>
                <p class="text-muted">View and manage students</p>
                <a href="students.php" class="btn btn-success btn-sm">
                    <i class="fas fa-arrow-right"></i> Go to Students
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-chalkboard-teacher fa-3x text-info mb-3"></i>
                <h5>Manage Staff</h5>
                <p class="text-muted">View and manage staff</p>
                <a href="staffs.php" class="btn btn-info btn-sm">
                    <i class="fas fa-arrow-right"></i> Go to Staff
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-chart-bar fa-3x text-warning mb-3"></i>
                <h5>View Reports</h5>
                <p class="text-muted">Generate reports</p>
                <a href="reports.php" class="btn btn-warning btn-sm">
                    <i class="fas fa-arrow-right"></i> Go to Reports
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity & Charts -->
<div class="row">
    <!-- Recent Registrations -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history"></i> Recent Registrations
                </h5>
                <a href="registrations.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentRegistrations)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No recent registrations found.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentRegistrations as $registration): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($registration['email']); ?></td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'pending' => 'bg-warning',
                                        'approved' => 'bg-success',
                                        'rejected' => 'bg-danger'
                                    ][$registration['status']] ?? 'bg-secondary';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($registration['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($registration['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Registration Status Chart -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-pie"></i> Registration Status
                </h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Department Statistics (for Director Academics) -->
<?php if ($departmentId === null && !empty($departmentStats)): ?>
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-building"></i> Department Statistics
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Total</th>
                        <th>Pending</th>
                        <th>Approved</th>
                        <th>Rejected</th>
                        <th>Approval Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departmentStats as $dept): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($dept['department_name']); ?></td>
                        <td><?php echo number_format($dept['total_registrations']); ?></td>
                        <td>
                            <?php if ($dept['pending'] > 0): ?>
                                <span class="badge bg-warning"><?php echo $dept['pending']; ?></span>
                            <?php else: ?>
                                <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($dept['approved'] > 0): ?>
                                <span class="badge bg-success"><?php echo $dept['approved']; ?></span>
                            <?php else: ?>
                                <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($dept['rejected'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $dept['rejected']; ?></span>
                            <?php else: ?>
                                <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $approvalRate = $dept['total_registrations'] > 0 ? 
                                round(($dept['approved'] / $dept['total_registrations']) * 100, 1) : 0;
                            ?>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $approvalRate; ?>%">
                                    <?php echo $approvalRate; ?>%
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Alert for pending registrations -->
<?php if ($stats['today_pending'] > 0): ?>
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle"></i>
    <strong><?php echo $stats['today_pending']; ?></strong> new registration(s) pending review today.
    <a href="registrations.php" class="alert-link">Review now</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Registration Status Chart
const ctx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Approved', 'Rejected'],
        datasets: [{
            data: [<?php echo $stats['pending']; ?>, <?php echo $stats['approved']; ?>, <?php echo $stats['rejected']; ?>],
            backgroundColor: [
                '#ffc107',
                '#28a745',
                '#dc3545'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Auto-refresh dashboard every 5 minutes
setInterval(function() {
    if (!document.hidden) {
        window.location.reload();
    }
}, 300000);
</script>

<?php require_once '../includes/footer.php'; ?>


