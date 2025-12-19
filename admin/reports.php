<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Reports & Analytics';
$pageSubtitle = 'Generate comprehensive reports and analytics';

require_once 'includes/header.php';

$db = new Database();
$reportType = $_GET['type'] ?? 'attendance';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$format = $_GET['format'] ?? 'view';

// Get filter data
$faculties = [];
$departments = [];
$classes = [];
$lecturers = [];

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    $departments = $db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
    $classes = $db->fetchAll("SELECT id, name FROM classes WHERE status = 'active' ORDER BY name");
    $lecturers = $db->fetchAll("
        SELECT t.id, CONCAT(t.first_name, ' ', t.last_name) as name 
        FROM lecturers t 
        JOIN users u ON t.user_id = u.id 
        WHERE u.status = 'active' 
        ORDER BY t.first_name
    ");
} catch (Exception $e) {
    // Handle error
}

// Generate report data based on type
$reportData = [];
$reportTitle = '';
$reportColumns = [];

try {
    switch ($reportType) {
        case 'attendance':
            $reportTitle = 'Attendance Report';
            $reportColumns = ['Date', 'Student/Lecturer', 'Class/Department', 'Status', 'Time'];
            $reportData = $db->fetchAll("
                SELECT a.date, a.time_in, a.status,
                       CONCAT(s.first_name, ' ', s.last_name) as name,
                       c.name as class_name, 'Student' as type
                FROM attendance a
                JOIN students s ON a.student_id = s.id
                LEFT JOIN classes c ON s.class_id = c.id
                WHERE a.date BETWEEN ? AND ?
                UNION ALL
                SELECT a.date, a.time_in, a.status,
                       CONCAT(t.first_name, ' ', t.last_name) as name,
                       d.name as department_name, 'Lecturer' as type
                FROM Lecturer_attendance a
                JOIN lecturers t ON a.lecturer_id = t.id
                LEFT JOIN departments d ON t.department_id = d.id
                WHERE a.date BETWEEN ? AND ?
                ORDER BY date DESC, time_in DESC
                LIMIT 100
            ", [$dateFrom, $dateTo, $dateFrom, $dateTo]);
            break;
            
        case 'academic':
            $reportTitle = 'Academic Performance Report';
            $reportColumns = ['Student', 'Class', 'Module', 'Exam', 'Marks', 'Grade'];
            $reportData = $db->fetchAll("
                SELECT CONCAT(s.first_name, ' ', s.last_name) as student_name,
                       c.name as class_name,
                       m.name as module_name,
                       e.title as exam_title,
                       er.marks_obtained,
                       er.grade
                FROM exam_results er
                JOIN students s ON er.student_id = s.id
                JOIN exams e ON er.exam_id = e.id
                LEFT JOIN classes c ON s.class_id = c.id
                LEFT JOIN modules m ON e.module_id = m.id
                WHERE e.exam_date BETWEEN ? AND ?
                ORDER BY s.first_name, s.last_name
                LIMIT 100
            ", [$dateFrom, $dateTo]);
            break;
            
        case 'financial':
            $reportTitle = 'Financial Report';
            $reportColumns = ['Date', 'Student', 'Fee Type', 'Amount', 'Payment Method', 'Status'];
            $reportData = $db->fetchAll("
                SELECT p.payment_date,
                       CONCAT(s.first_name, ' ', s.last_name) as student_name,
                       p.fee_type,
                       p.amount,
                       p.payment_method,
                       p.status
                FROM payments p
                JOIN students s ON p.student_id = s.id
                WHERE p.payment_date BETWEEN ? AND ?
                ORDER BY p.payment_date DESC
                LIMIT 100
            ", [$dateFrom, $dateTo]);
            break;
            
        case 'enrollment':
            $reportTitle = 'Enrollment Report';
            $reportColumns = ['Faculty', 'Department', 'Class', 'Total Students', 'Active', 'Inactive'];
            $reportData = $db->fetchAll("
                SELECT f.name as faculty_name,
                       d.name as department_name,
                       c.name as class_name,
                       COUNT(s.id) as total_students,
                       SUM(CASE WHEN u.status = 'active' THEN 1 ELSE 0 END) as active_students,
                       SUM(CASE WHEN u.status = 'inactive' THEN 1 ELSE 0 END) as inactive_students
                FROM classes c
                LEFT JOIN departments d ON c.department_id = d.id
                LEFT JOIN faculties f ON d.faculty_id = f.id
                LEFT JOIN students s ON c.id = s.class_id
                LEFT JOIN users u ON s.user_id = u.id
                GROUP BY c.id, d.id, f.id
                ORDER BY f.name, d.name, c.name
            ");
            break;
            
        case 'timetable':
            $reportTitle = 'Timetable Report';
            $reportColumns = ['Day', 'Time', 'Class', 'Module', 'Lecturer', 'Room'];
            $reportData = $db->fetchAll("
                SELECT t.day_of_week,
                       CONCAT(t.start_time, ' - ', t.end_time) as time_slot,
                       c.name as class_name,
                       m.name as module_name,
                       CONCAT(te.first_name, ' ', te.last_name) as Lecturer_name,
                       r.name as room_name
                FROM timetable t
                LEFT JOIN classes c ON t.class_id = c.id
                LEFT JOIN modules m ON t.module_id = m.id
                LEFT JOIN lecturers te ON t.lecturer_id = te.id
                LEFT JOIN rooms r ON t.room_id = r.id
                ORDER BY 
                    CASE t.day_of_week 
                        WHEN 'Monday' THEN 1
                        WHEN 'Tuesday' THEN 2
                        WHEN 'Wednesday' THEN 3
                        WHEN 'Thursday' THEN 4
                        WHEN 'Friday' THEN 5
                        WHEN 'Saturday' THEN 6
                        WHEN 'Sunday' THEN 7
                    END,
                    t.start_time
                LIMIT 100
            ");
            break;
    }
} catch (Exception $e) {
    $reportData = [];
}

// Handle export
if ($format === 'csv' && !empty($reportData)) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . strtolower(str_replace(' ', '_', $reportTitle)) . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, $reportColumns);
    
    foreach ($reportData as $row) {
        fputcsv($output, array_values($row));
    }
    
    fclose($output);
    exit;
}
?>

<!-- Report Type Selector -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?type=attendance" class="btn btn-<?php echo $reportType === 'attendance' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-clipboard-check"></i> Attendance
            </a>
            <a href="?type=academic" class="btn btn-<?php echo $reportType === 'academic' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-graduation-cap"></i> Academic
            </a>
            <a href="?type=financial" class="btn btn-<?php echo $reportType === 'financial' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-dollar-sign"></i> Financial
            </a>
            <a href="?type=enrollment" class="btn btn-<?php echo $reportType === 'enrollment' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-users"></i> Enrollment
            </a>
            <a href="?type=timetable" class="btn btn-<?php echo $reportType === 'timetable' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-calendar"></i> Timetable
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
            
            <?php if ($reportType === 'attendance' || $reportType === 'academic'): ?>
            <div class="col-md-2">
                <label class="form-label">Faculty</label>
                <select class="form-control" name="faculty_id">
                    <option value="">All Faculties</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo $faculty['id']; ?>"><?php echo htmlspecialchars($faculty['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Class</label>
                <select class="form-control" name="class_id">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-md-2">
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

<!-- Report Results -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-chart-bar text-primary"></i> <?php echo $reportTitle; ?>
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
                <p class="text-muted">No records found for the selected criteria and date range.</p>
            </div>
        <?php else: ?>
            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card green">
                        <div class="stats-card-icon green">
                            <i class="fas fa-list"></i>
                        </div>
                        <div class="stats-card-number"><?php echo number_format(count($reportData)); ?></div>
                        <div class="stats-card-label">Total Records</div>
                    </div>
                </div>
                
                <?php if ($reportType === 'attendance'): ?>
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card green">
                        <div class="stats-card-icon green"><i class="fas fa-check"></i></div>
                        <div class="stats-card-number">
                            <?php echo number_format(array_sum(array_map(function($row) { return $row['status'] === 'present' ? 1 : 0; }, $reportData))); ?>
                        </div>
                        <div class="stats-card-label">Present</div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card red">
                        <div class="stats-card-icon red"><i class="fas fa-times"></i></div>
                        <div class="stats-card-number">
                            <?php echo number_format(array_sum(array_map(function($row) { return $row['status'] === 'absent' ? 1 : 0; }, $reportData))); ?>
                        </div>
                        <div class="stats-card-label">Absent</div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card yellow">
                        <div class="stats-card-icon yellow"><i class="fas fa-clock"></i></div>
                        <div class="stats-card-number">
                            <?php echo number_format(array_sum(array_map(function($row) { return $row['status'] === 'late' ? 1 : 0; }, $reportData))); ?>
                        </div>
                        <div class="stats-card-label">Late</div>
                    </div>
                </div>
                <?php elseif ($reportType === 'financial'): ?>
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card green">
                        <div class="stats-card-icon green"><i class="fas fa-dollar-sign"></i></div>
                        <div class="stats-card-number">
                            $<?php echo number_format(array_sum(array_column($reportData, 'amount')), 2); ?>
                        </div>
                        <div class="stats-card-label">Total Amount</div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card yellow">
                        <div class="stats-card-icon yellow"><i class="fas fa-credit-card"></i></div>
                        <div class="stats-card-number">
                            $<?php echo number_format(array_sum(array_map(function($row) { return $row['payment_method'] === 'card' ? $row['amount'] : 0; }, $reportData)), 2); ?>
                        </div>
                        <div class="stats-card-label">Card Payments</div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
                    <div class="stats-card green">
                        <div class="stats-card-icon green"><i class="fas fa-money-bill"></i></div>
                        <div class="stats-card-number">
                            $<?php echo number_format(array_sum(array_map(function($row) { return $row['payment_method'] === 'cash' ? $row['amount'] : 0; }, $reportData)), 2); ?>
                        </div>
                        <div class="stats-card-label">Cash Payments</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Data Table -->
            <div class="table-responsive">
                <table class="table table-hover" id="reportTable">
                    <thead>
                        <tr>
                            <?php foreach ($reportColumns as $column): ?>
                                <th><?php echo $column; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $row): ?>
                        <tr>
                            <?php foreach ($row as $key => $value): ?>
                                <td>
                                    <?php if ($key === 'status'): ?>
                                        <span class="badge badge-<?php echo $value === 'present' ? 'success' : ($value === 'absent' ? 'danger' : 'warning'); ?>">
                                            <?php echo ucfirst($value); ?>
                                        </span>
                                    <?php elseif ($key === 'amount'): ?>
                                        $<?php echo number_format($value, 2); ?>
                                    <?php elseif ($key === 'grade'): ?>
                                        <span class="badge badge-<?php echo $value === 'A' || $value === 'A+' ? 'success' : ($value === 'F' ? 'danger' : 'info'); ?>">
                                            <?php echo $value; ?>
                                        </span>
                                    <?php elseif (strpos($key, 'date') !== false): ?>
                                        <?php echo date('M j, Y', strtotime($value)); ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($value ?? 'N/A'); ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if (count($reportData) >= 100): ?>
            <div class="d-flex justify-content-center mt-4">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Showing first 100 records. Use filters to narrow down results or export to CSV for complete data.
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.stats-card.red .stats-card-icon {
    background: #dc3545;
}
</style>

<?php
$inlineJS = "
// Initialize DataTable for better sorting and searching
if (document.getElementById('reportTable')) {
    // Add search functionality
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'form-control mb-3';
    searchInput.placeholder = 'Search in report...';
    searchInput.style.width = '300px';
    
    const tableContainer = document.querySelector('.table-responsive');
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

// Print functionality
function printReport() {
    window.print();
}

// Add print button
const cardHeader = document.querySelector('.card-header');
if (cardHeader && document.getElementById('reportTable')) {
    const printBtn = document.createElement('button');
    printBtn.className = 'btn btn-outline-secondary btn-sm';
    printBtn.innerHTML = '<i class=\"fas fa-print\"></i> Print';
    printBtn.onclick = printReport;
    cardHeader.appendChild(printBtn);
}
";

require_once 'includes/footer.php';
?>
