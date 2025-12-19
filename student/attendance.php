<?php
/**
 * Student Attendance Page
 * View attendance records and statistics
 */

$pageTitle = 'My Attendance';
require_once 'includes/header.php';

// Get date range filter
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month
$moduleFilter = $_GET['module_id'] ?? '';

// Build query conditions
$whereConditions = ["al.user_id = ?"];
$params = [$currentUser['id']];

if ($startDate) {
    $whereConditions[] = "DATE(al.created_at) >= ?";
    $params[] = $startDate;
}

if ($endDate) {
    $whereConditions[] = "DATE(al.created_at) <= ?";
    $params[] = $endDate;
}

if ($moduleFilter) {
    $whereConditions[] = "al.module_id = ?";
    $params[] = $moduleFilter;
}

$whereClause = implode(' AND ', $whereConditions);

// Get attendance records with error handling
try {
    $attendanceRecords = $security->getDatabase()->fetchAll(
        "SELECT al.*, 
                COALESCE(m.name, 'Unknown Module') as module_name, 
                COALESCE(m.code, 'N/A') as module_code,
                COALESCE(u.first_name, '') as lecturer_first_name, 
                COALESCE(u.last_name, '') as lecturer_last_name
         FROM attendance_logs al
         LEFT JOIN modules m ON al.module_id = m.id
         LEFT JOIN users u ON u.id = (
             SELECT assigned_lecturer_id FROM modules WHERE id = al.module_id LIMIT 1
         )
         WHERE $whereClause
         ORDER BY al.created_at DESC",
        $params
    );
} catch (Exception $e) {
    // Fallback query if modules table structure is different
    $attendanceRecords = $security->getDatabase()->fetchAll(
        "SELECT al.*, 
                'Unknown Module' as module_name, 
                'N/A' as module_code,
                '' as lecturer_first_name, 
                '' as lecturer_last_name
         FROM attendance_logs al
         WHERE $whereClause
         ORDER BY al.created_at DESC",
        $params
    );
}

// Get attendance statistics
$attendanceStats = $security->getDatabase()->fetchRow(
    "SELECT 
        COUNT(*) as total_sessions,
        SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN al.status = 'late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN al.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        ROUND((SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as attendance_percentage
     FROM attendance_logs al
     WHERE $whereClause",
    $params
);

// Get module-wise attendance
$moduleAttendance = $security->getDatabase()->fetchAll(
    "SELECT m.name as module_name, m.code as module_code,
            COUNT(*) as total_sessions,
            SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN al.status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN al.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            ROUND((SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as attendance_percentage
     FROM attendance_logs al
     JOIN modules m ON al.module_id = m.id
     JOIN class_modules cm ON m.id = cm.module_id
     WHERE al.user_id = ? AND cm.class_id = ?
     GROUP BY m.id, m.name, m.code
     ORDER BY m.name",
    [$currentUser['id'], $studentData['class_id']]
);

// Get modules for filter
$modules = $security->getDatabase()->fetchAll(
    "SELECT m.id, m.name, m.code 
     FROM modules m
     JOIN class_modules cm ON m.id = cm.module_id
     WHERE cm.class_id = ? 
     ORDER BY m.name",
    [$studentData['class_id']]
);

// Calculate attendance status
$attendancePercentage = $attendanceStats['attendance_percentage'] ?? 0;
$attendanceStatus = 'danger';
if ($attendancePercentage >= 90) $attendanceStatus = 'success';
elseif ($attendancePercentage >= 75) $attendanceStatus = 'info';
elseif ($attendancePercentage >= 60) $attendanceStatus = 'warning';
?>

<div class="attendance-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="mb-2">My Attendance</h2>
                <p class="text-muted mb-0">Track your attendance across all modules</p>
            </div>
            <div class="col-auto">
                <div class="attendance-overview">
                    <div class="attendance-circle">
                        <div class="circle-progress" data-percentage="<?php echo $attendancePercentage; ?>">
                            <span class="percentage"><?php echo number_format($attendancePercentage, 1); ?>%</span>
                        </div>
                        <div class="circle-label">Overall Attendance</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $attendanceStats['total_sessions'] ?? 0; ?></h3>
                    <p class="stat-label">Total Sessions</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $attendanceStats['present_count'] ?? 0; ?></h3>
                    <p class="stat-label">Present</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $attendanceStats['late_count'] ?? 0; ?></h3>
                    <p class="stat-label">Late</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-danger">
                    <i class="fas fa-times"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $attendanceStats['absent_count'] ?? 0; ?></h3>
                    <p class="stat-label">Absent</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Module Attendance -->
    <div class="row">
        <div class="col-lg-8">
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter text-primary me-2"></i>
                        Filter Attendance Records
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo htmlspecialchars($startDate); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo htmlspecialchars($endDate); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="module_id" class="form-label">Module</label>
                            <select class="form-select" id="module_id" name="module_id">
                                <option value="">All Modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo $module['id']; ?>" <?php echo $moduleFilter == $module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($module['name'] . ' (' . $module['code'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attendance Records -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list text-info me-2"></i>
                        Attendance Records
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($attendanceRecords)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Module</th>
                                        <th>Lecturer</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendanceRecords as $record): ?>
                                        <tr>
                                            <td><?php echo formatDate($record['created_at'], 'M j, Y'); ?></td>
                                            <td><?php echo formatDate($record['created_at'], 'g:i A'); ?></td>
                                            <td>
                                                <div class="module-info">
                                                    <div class="module-name"><?php echo htmlspecialchars($record['module_name'] ?? 'N/A'); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($record['module_code'] ?? ''); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($record['lecturer_first_name']): ?>
                                                    <?php echo htmlspecialchars($record['lecturer_first_name'] . ' ' . $record['lecturer_last_name']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo getAttendanceStatusColor($record['status']); ?>">
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($record['remarks'])): ?>
                                                    <span class="text-muted" title="<?php echo htmlspecialchars($record['remarks']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['remarks'], 0, 30)) . '...'; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Attendance Records</h5>
                            <p class="text-muted">No attendance records found for the selected period.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Module-wise Attendance -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie text-success me-2"></i>
                        Module-wise Attendance
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($moduleAttendance)): ?>
                        <?php foreach ($moduleAttendance as $module): ?>
                            <div class="module-attendance-item mb-3">
                                <div class="module-header">
                                    <h6 class="module-name"><?php echo htmlspecialchars($module['module_name']); ?></h6>
                                    <span class="module-code"><?php echo htmlspecialchars($module['module_code']); ?></span>
                                </div>
                                
                                <div class="attendance-progress">
                                    <div class="progress mb-2">
                                        <div class="progress-bar bg-<?php echo getAttendanceStatusColor($module['attendance_percentage'] >= 75 ? 'present' : 'absent'); ?>" 
                                             style="width: <?php echo $module['attendance_percentage']; ?>%"></div>
                                    </div>
                                    <div class="attendance-stats">
                                        <span class="percentage"><?php echo number_format($module['attendance_percentage'], 1); ?>%</span>
                                        <span class="sessions"><?php echo $module['present_count']; ?>/<?php echo $module['total_sessions']; ?> sessions</span>
                                    </div>
                                </div>
                                
                                <div class="attendance-breakdown">
                                    <div class="breakdown-item">
                                        <span class="badge bg-success"><?php echo $module['present_count']; ?></span>
                                        <small>Present</small>
                                    </div>
                                    <div class="breakdown-item">
                                        <span class="badge bg-warning"><?php echo $module['late_count']; ?></span>
                                        <small>Late</small>
                                    </div>
                                    <div class="breakdown-item">
                                        <span class="badge bg-danger"><?php echo $module['absent_count']; ?></span>
                                        <small>Absent</small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No module attendance data available.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attendance Alert -->
            <?php if ($attendancePercentage < 75): ?>
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Attendance Warning
                            </h6>
                            <p class="mb-0">
                                Your attendance is below 75%. Please ensure regular attendance to avoid academic penalties.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.attendance-overview {
    text-align: center;
}

.attendance-circle {
    position: relative;
    display: inline-block;
}

.circle-progress {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: conic-gradient(var(--student-success) 0deg, var(--student-success) calc(var(--percentage) * 3.6deg), #e9ecef calc(var(--percentage) * 3.6deg));
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.circle-progress::before {
    content: '';
    position: absolute;
    width: 70px;
    height: 70px;
    border-radius: 50%;
    background: white;
}

.percentage {
    position: relative;
    z-index: 1;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--student-dark);
}

.circle-label {
    margin-top: 0.5rem;
    font-size: 0.9rem;
    color: #6c757d;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    border: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
    margin-right: 1rem;
}

.stat-info {
    flex: 1;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
    color: var(--student-dark);
}

.stat-label {
    color: #6c757d;
    margin: 0;
    font-size: 0.9rem;
}

.module-attendance-item {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    background: #f8f9fa;
}

.module-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
}

.module-name {
    margin: 0;
    font-size: 0.95rem;
    font-weight: 600;
}

.module-code {
    background: var(--student-primary);
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
}

.attendance-progress {
    margin-bottom: 0.75rem;
}

.attendance-stats {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.85rem;
}

.percentage {
    font-weight: 600;
    color: var(--student-dark);
}

.sessions {
    color: #6c757d;
}

.attendance-breakdown {
    display: flex;
    justify-content: space-between;
    gap: 0.5rem;
}

.breakdown-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.25rem;
}

.breakdown-item small {
    color: #6c757d;
    font-size: 0.7rem;
}

.module-info {
    line-height: 1.2;
}

.module-name {
    font-weight: 500;
}

@media (max-width: 768px) {
    .attendance-overview {
        margin-top: 1rem;
    }
    
    .stat-card {
        margin-bottom: 1rem;
    }
    
    .attendance-breakdown {
        flex-wrap: wrap;
    }
}
</style>

<script>
// Set CSS custom property for circle progress
document.addEventListener('DOMContentLoaded', function() {
    const circleProgress = document.querySelector('.circle-progress');
    if (circleProgress) {
        const percentage = circleProgress.dataset.percentage;
        circleProgress.style.setProperty('--percentage', percentage);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
