<?php
$pageTitle = 'Reports & Analytics';
$pageSubtitle = 'Generate examination reports and analytics';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();

// Load header
require_once '../includes/header.php';

// Get department scope for department head
$scope = getStaffScope();
$roleKey = strtolower($currentUser['role'] ?? '');
$isDeptHead = ($roleKey === 'department_head');

if ($isDeptHead && $scope['type'] === 'department') {
    $departmentId = (int)$scope['id'];
    $departmentData = $db->fetchRow("SELECT * FROM departments WHERE id = ?", [$departmentId]);
} else {
    // Default to empty if not department head
    $departmentId = null;
    $departmentData = ['name' => 'Unknown Department'];
}

// Initialize report variables
$reportType = $_GET['type'] ?? 'examinations';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$classFilter = $_GET['class_id'] ?? '';

// Get classes for filter
$classes = [];
if ($departmentId) {
    try {
        $classes = $db->fetchAll("
            SELECT id, name, code
            FROM classes
            WHERE department_id = ?
            ORDER BY name
        ", [$departmentId]);
    } catch (Exception $e) {
        // Handle error
    }
}

// Generate report data based on type
$reportData = [];
$reportTitle = '';
$reportColumns = [];
$reportStats = [];

if ($departmentId) {
    try {
        switch ($reportType) {
            case 'examinations':
                $reportTitle = 'Examinations Report';
                $reportColumns = ['Exam Name', 'Module', 'Class', 'Department', 'Date', 'Time', 'Duration', 'Status', 'Students'];

                $reportData = $db->fetchAll("
                    SELECT e.name as exam_name,
                           m.name as module_name,
                           c.name as class_name,
                           d.name as department_name,
                           DATE(e.exam_date) as exam_date,
                           TIME(e.exam_date) as exam_time,
                           e.duration_minutes,
                           e.status,
                           COUNT(es.student_id) as student_count
                    FROM exams e
                    JOIN modules m ON e.module_id = m.id
                    JOIN classes c ON m.class_id = c.id
                    JOIN departments d ON c.department_id = d.id
                    LEFT JOIN exam_submissions es ON e.id = es.exam_id
                    GROUP BY e.id
                    ORDER BY e.exam_date DESC
                ");

                $totalExams = count($reportData);
                $upcomingExams = count(array_filter($reportData, fn($r) => strtotime($r['exam_date']) > time()));
                $completedExams = count(array_filter($reportData, fn($r) => $r['status'] === 'completed'));

                $reportStats = [
                    'Total Exams' => $totalExams,
                    'Upcoming' => $upcomingExams,
                    'Completed' => $completedExams,
                    'Active' => $totalExams - $completedExams
                ];
                break;
        }
    } catch (Exception $e) {
        $reportData = [];
        $reportStats = ['Error' => $e->getMessage()];
    }
}
?>

<!-- Report Header -->
<div class="card mb-4 no-print">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0"><?php echo $reportTitle; ?></h4>
                <p class="text-muted mb-0">
                    <?php echo htmlspecialchars($departmentData['name']); ?> |
                    <?php echo date('M d, Y', strtotime($dateFrom)); ?> - <?php echo date('M d, Y', strtotime($dateTo)); ?>
                </p>
            </div>
            <div class="col-md-6 text-end">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button onclick="exportToExcel()" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Export Excel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Report Filters -->
<div class="card mb-4 no-print">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-filter"></i> Report Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-12">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sync"></i> Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Report Statistics -->
<?php if (!empty($reportStats)): ?>
<div class="row g-3 mb-4">
    <?php foreach ($reportStats as $label => $value): ?>
    <?php $displayValue = is_numeric($value) ? number_format($value) : htmlspecialchars($value); ?>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo $displayValue; ?></h3>
                        <h6 class="mb-0"><?php echo strtoupper($label); ?></h6>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Report Data -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-table"></i> Report Data
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($reportData)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No data found for the selected filters.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="reportTable">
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
                        <?php if ($key === 'status'): ?>
                        <td>
                            <span class="badge bg-<?php echo $value === 'active' || $value === 'present' ? 'success' : ($value === 'late' ? 'warning' : 'secondary'); ?>">
                                <?php echo ucfirst($value); ?>
                            </span>
                        </td>
                        <?php else: ?>
                        <td><?php echo htmlspecialchars($value ?? 'N/A'); ?></td>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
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

.stats-card-icon.blue {
    background: #007bff;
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

@media print {
    .btn-group, .card-header .btn, nav, .sidebar, footer, .dropdown-menu {
        display: none !important;
    }
    .dashboard-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
    .card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        page-break-inside: avoid;
    }
    .table {
        page-break-inside: auto;
    }
    .table tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    .progress-bar {
        background: #f0f0f0 !important;
        color: #000 !important;
    }
    .badge {
        background: #f0f0f0 !important;
        color: #000 !important;
        border: 1px solid #ddd !important;
    }
    body {
        font-size: 12px;
    }
    h1, h2, h3, h4, h5 {
        color: #000 !important;
    }
    .text-success, .text-primary, .text-warning, .text-danger, .text-info {
        color: #000 !important;
    }
    .bg-success, .bg-primary, .bg-warning, .bg-danger, .bg-info {
        background: #f0f0f0 !important;
        color: #000 !important;
    }
}
</style>

<script>
function exportReportsToCSV() {
    <?php if ($isDeptHead): ?>
        // Examination export
        const data = <?php echo json_encode($reportData ?? []); ?>;

        // Prepare CSV content
        let csv = 'Examination Reports - <?php echo date('Y-m-d'); ?>\n\n';
        csv += 'Exam Name,Module,Class,Department,Date,Time,Duration,Status,Students\n';

        data.forEach(exam => {
            csv += `"${exam.exam_name}","${exam.module_name}","${exam.class_name}","${exam.department_name}","${exam.exam_date}","${exam.exam_time}",${exam.duration_minutes},"${exam.status}",${exam.student_count}\n`;
        });

        // Download CSV
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'examination_reports_' + new Date().toISOString().split('T')[0] + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    <?php endif; ?>
}

function exportReportsToExcel() {
    <?php if ($isDeptHead): ?>
        // Department Head Excel export
        const data = <?php echo json_encode($classReports ?? []); ?>;

        // Create worksheet content
        let worksheetContent = '<table>';

        // Header
        worksheetContent += '<tr><th colspan="4" style="font-size:16px; font-weight:bold; text-align:center;">Department Head Reports</th></tr>';
        worksheetContent += '<tr><td colspan="4">&nbsp;</td></tr>';

        // Data headers
        worksheetContent += '<tr><th>Class</th><th>Students</th><th>Modules</th><th>Examinations</th></tr>';

        data.forEach(report => {
            const cls = report.class;
            worksheetContent += `<tr>
                <td>${cls.name}</td>
                <td>${report.student_count}</td>
                <td>${report.module_count}</td>
                <td>${report.exam_count}</td>
            </tr>`;
        });

        worksheetContent += '</table>';

        // Create and download Excel file
        const blob = new Blob([worksheetContent], { type: 'application/vnd.ms-excel;charset=utf-8' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'department_reports_' + new Date().toISOString().split('T')[0] + '.xls');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    <?php endif; ?>
}

function printReports() {
    // Add print-specific styling
    const printTitle = document.createElement('div');
    printTitle.innerHTML = '<h1 style="text-align:center; margin-bottom:20px;">Reports - Generated on ' + new Date().toLocaleDateString() + '</h1>';
    printTitle.style.pageBreakAfter = 'always';

    const originalContent = document.body.innerHTML;
    document.body.innerHTML = printTitle.outerHTML + document.querySelector('.dashboard-card').innerHTML;

    window.print();

    // Restore original content
    document.body.innerHTML = originalContent;

    // Re-initialize any JavaScript that might be needed
    location.reload();
}
</script>

<?php include '../includes/footer.php'; ?>


