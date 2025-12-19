<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Attendance Reports';
$pageSubtitle = 'Generate detailed attendance reports and analytics';

require_once 'includes/header.php';

$db = new Database();
$reportType = $_GET['type'] ?? 'student';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$classId = $_GET['class_id'] ?? null;
$format = $_GET['format'] ?? 'view';

// Get filter data
$classes = [];
$departments = [];

try {
    $classes = $db->fetchAll("SELECT id, name FROM classes WHERE status = 'active' ORDER BY name");
    $departments = $db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
} catch (Exception $e) {
    $classes = [];
    $departments = [];
}

// Generate report data
$reportData = [];
$stats = [];

try {
    if ($reportType === 'student') {
        $query = "
            SELECT s.student_id, CONCAT(s.first_name, ' ', s.last_name) as name,
                   c.name as class_name,
                   COUNT(a.id) as total_days,
                   SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
                   SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_days,
                   SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                   ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2) as attendance_rate
            FROM students s
            LEFT JOIN attendance a ON s.id = a.student_id AND a.date BETWEEN ? AND ?
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE 1=1
        ";
        
        $params = [$dateFrom, $dateTo];
        
        if ($classId) {
            $query .= " AND s.class_id = ?";
            $params[] = $classId;
        }
        
        $query .= " GROUP BY s.id ORDER BY s.first_name, s.last_name";
        
        $reportData = $db->fetchAll($query, $params);
        
        $stats = [
            'total_students' => count($reportData),
            'avg_attendance' => round(array_sum(array_column($reportData, 'attendance_rate')) / max(count($reportData), 1), 2),
            'perfect_attendance' => count(array_filter($reportData, function($r) { return $r['attendance_rate'] == 100; })),
            'low_attendance' => count(array_filter($reportData, function($r) { return $r['attendance_rate'] < 75; }))
        ];
        
    } else {
        $query = "
            SELECT CONCAT(t.first_name, ' ', t.last_name) as name,
                   t.badge_id, d.name as department_name,
                   COUNT(ta.id) as total_days,
                   SUM(CASE WHEN ta.status = 'present' THEN 1 ELSE 0 END) as present_days,
                   SUM(CASE WHEN ta.status = 'late' THEN 1 ELSE 0 END) as late_days,
                   SUM(CASE WHEN ta.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                   ROUND((SUM(CASE WHEN ta.status = 'present' THEN 1 ELSE 0 END) / COUNT(ta.id)) * 100, 2) as attendance_rate
            FROM lecturers t
            LEFT JOIN Lecturer_attendance ta ON t.id = ta.lecturer_id AND ta.date BETWEEN ? AND ?
            LEFT JOIN departments d ON t.department_id = d.id
            GROUP BY t.id
            ORDER BY t.first_name, t.last_name
        ";
        
        $reportData = $db->fetchAll($query, [$dateFrom, $dateTo]);
        
        $stats = [
            'total_lecturers' => count($reportData),
            'avg_attendance' => round(array_sum(array_column($reportData, 'attendance_rate')) / max(count($reportData), 1), 2),
            'perfect_attendance' => count(array_filter($reportData, function($r) { return $r['attendance_rate'] == 100; })),
            'low_attendance' => count(array_filter($reportData, function($r) { return $r['attendance_rate'] < 75; }))
        ];
    }
} catch (Exception $e) {
    $reportData = [];
    $stats = ['total_students' => 0, 'total_lecturers' => 0, 'avg_attendance' => 0, 'perfect_attendance' => 0, 'low_attendance' => 0];
}

// Handle CSV export
if ($format === 'csv' && !empty($reportData)) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if ($reportType === 'student') {
        fputcsv($output, ['Student ID', 'Name', 'Class', 'Total Days', 'Present', 'Late', 'Absent', 'Attendance Rate']);
        foreach ($reportData as $row) {
            fputcsv($output, [$row['student_id'], $row['name'], $row['class_name'], $row['total_days'], 
                           $row['present_days'], $row['late_days'], $row['absent_days'], $row['attendance_rate'] . '%']);
        }
    } else {
        fputcsv($output, ['Name', 'Badge ID', 'Department', 'Total Days', 'Present', 'Late', 'Absent', 'Attendance Rate']);
        foreach ($reportData as $row) {
            fputcsv($output, [$row['name'], $row['badge_id'], $row['department_name'], $row['total_days'], 
                           $row['present_days'], $row['late_days'], $row['absent_days'], $row['attendance_rate'] . '%']);
        }
    }
    
    fclose($output);
    exit;
}
?>

<!-- Report Type Selector -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?type=student" class="btn btn-<?php echo $reportType === 'student' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-user-graduate"></i> Student Reports
            </a>
            <a href="?type=Lecturer" class="btn btn-<?php echo $reportType === 'Lecturer' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-chalkboard-Lecturer"></i> Lecturer Reports
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-filter text-primary"></i> Report Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="type" value="<?php echo $reportType; ?>">
            
            <div class="col-md-3">
                <label class="form-label">Date From</label>
                <input type="date" class="form-control" name="date_from" value="<?php echo $dateFrom; ?>">
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Date To</label>
                <input type="date" class="form-control" name="date_to" value="<?php echo $dateTo; ?>">
            </div>
            
            <?php if ($reportType === 'student'): ?>
            <div class="col-md-3">
                <label class="form-label">Class</label>
                <select class="form-control" name="class_id">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" <?php echo $classId == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Generate
                    </button>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['format' => 'csv'])); ?>" class="btn btn-success">
                        <i class="fas fa-download"></i> CSV
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-<?php echo $reportType === 'student' ? 'user-graduate' : 'chalkboard-Lecturer'; ?>"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total_' . $reportType . 's'] ?? 0); ?></div>
            <div class="stats-card-label">Total <?php echo ucfirst($reportType); ?>s</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-percentage"></i></div>
            <div class="stats-card-number"><?php echo $stats['avg_attendance']; ?>%</div>
            <div class="stats-card-label">Average Attendance</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-star"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['perfect_attendance']); ?></div>
            <div class="stats-card-label">Perfect Attendance</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card red">
            <div class="stats-card-icon red"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['low_attendance']); ?></div>
            <div class="stats-card-label">Low Attendance (&lt;75%)</div>
        </div>
    </div>
</div>

<!-- Report Results -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-chart-bar text-primary"></i> 
            <?php echo ucfirst($reportType); ?> Attendance Report
        </h5>
        <div class="text-muted">
            <small>Period: <?php echo date('M j, Y', strtotime($dateFrom)); ?> - <?php echo date('M j, Y', strtotime($dateTo)); ?></small>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($reportData)): ?>
            <div class="text-center py-5">
                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Data Available</h5>
                <p class="text-muted">No attendance records found for the selected criteria and date range.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="reportTable">
                    <thead>
                        <tr>
                            <?php if ($reportType === 'student'): ?>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Class</th>
                            <?php else: ?>
                                <th>Name</th>
                                <th>Badge ID</th>
                                <th>Department</th>
                            <?php endif; ?>
                            <th>Total Days</th>
                            <th>Present</th>
                            <th>Late</th>
                            <th>Absent</th>
                            <th>Attendance Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $row): ?>
                        <tr>
                            <?php if ($reportType === 'student'): ?>
                                <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                            <?php else: ?>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['badge_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['department_name'] ?? 'N/A'); ?></td>
                            <?php endif; ?>
                            <td><?php echo number_format($row['total_days']); ?></td>
                            <td><span class="badge badge-success"><?php echo number_format($row['present_days']); ?></span></td>
                            <td><span class="badge badge-warning"><?php echo number_format($row['late_days']); ?></span></td>
                            <td><span class="badge badge-danger"><?php echo number_format($row['absent_days']); ?></span></td>
                            <td>
                                <?php 
                                $rate = $row['attendance_rate'];
                                $badgeClass = $rate >= 90 ? 'success' : ($rate >= 75 ? 'warning' : 'danger');
                                ?>
                                <span class="badge badge-<?php echo $badgeClass; ?>"><?php echo $rate; ?>%</span>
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
.stats-card.blue .stats-card-icon {
    background: #007cba;
}

.stats-card.red .stats-card-icon {
    background: #dc3545;
}
</style>

<?php
$inlineJS = "
// Add search functionality
const searchInput = document.createElement('input');
searchInput.type = 'text';
searchInput.className = 'form-control mb-3';
searchInput.placeholder = 'Search in report...';
searchInput.style.width = '300px';

const tableContainer = document.querySelector('.table-responsive');
if (tableContainer) {
    tableContainer.parentNode.insertBefore(searchInput, tableContainer);
    
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('#reportTable tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
}
";

require_once 'includes/footer.php';
?>
