<?php
$pageTitle = 'Reports & Analytics';
$pageSubtitle = 'Generate department reports and analytics';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();

// Load header
require_once '../includes/header.php';

// Check if user has access to reports
$userRole = strtolower($currentUser['role'] ?? '');
if (in_array($userRole, ['director_academics', 'finance', 'finance_secretary', 'finance_assistant'])) {
    $departmentId = null; // Finance users can see all departments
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

$reportType = $_GET['type'] ?? 'students';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$classFilter = $_GET['class_id'] ?? '';

// Get classes for filter
$classes = [];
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

// Generate report data based on type
$reportData = [];
$reportTitle = '';
$reportColumns = [];
$reportStats = [];

try {
    switch ($reportType) {
        case 'attendance':
            $reportTitle = 'Attendance Report';
            $reportColumns = ['Date', 'Student', 'Reg. Number', 'Class', 'Module', 'Status', 'Check In'];
            
            // Note: attendance_logs table may not exist yet
            // For now, return empty data with a message
            $reportData = [];
            $reportStats = [
                'Note' => 'Attendance tracking not yet implemented',
                'Status' => 'Coming Soon'
            ];
            break;
            
        case 'students':
            $reportTitle = 'Students Report';
            $reportColumns = ['Reg. Number', 'Name', 'Class', 'Email', 'Phone', 'Status', 'Enrollment Date'];
            
            if ($departmentId === null) {
                // director_academics: get all students
                $whereClause = "1=1";
                $params = [];
            } else {
                $whereClause = "c.department_id = ?";
                $params = [$departmentId];
            }
            
            if ($classFilter) {
                $whereClause .= " AND s.class_id = ?";
                $params[] = (int)$classFilter;
            }
            
            $reportData = $db->fetchAll("
                SELECT s.registration_number,
                       CONCAT(u.first_name, ' ', u.last_name) as name,
                       c.name as class_name,
                       u.email,
                       u.phone,
                       u.status,
                       DATE(u.created_at) as enrollment_date
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE $whereClause
                ORDER BY u.first_name, u.last_name
            ", $params);
            
            $reportStats = [
                'Total Students' => count($reportData),
                'Active' => count(array_filter($reportData, fn($r) => $r['status'] === 'active')),
                'Inactive' => count(array_filter($reportData, fn($r) => $r['status'] === 'inactive'))
            ];
            break;
            
        case 'registrations':
            $reportTitle = 'Student Registrations Report';
            $reportColumns = ['ID', 'Name', 'Email', 'Program', 'Application Date', 'Status', 'Approved By', 'Approved Date'];
            
            if ($departmentId === null) {
                // director_academics: get all registrations
                $whereClause = "1=1";
                $params = [];
            } else {
                $whereClause = "sr.department_id = ?";
                $params = [$departmentId];
            }
            
            $reportData = $db->fetchAll("
                SELECT sr.id,
                       CONCAT(sr.first_name, ' ', sr.last_name) as name,
                       sr.email,
                       sr.program,
                       DATE(sr.created_at) as application_date,
                       sr.status,
                       approver.first_name as approved_by_name,
                       DATE(sr.approved_at) as approved_date
                FROM student_registrations sr
                LEFT JOIN users approver ON sr.approved_by = approver.id
                WHERE $whereClause
                ORDER BY sr.created_at DESC
            ", $params);
            
            $reportStats = [
                'Total Registrations' => count($reportData),
                'Pending' => count(array_filter($reportData, fn($r) => $r['status'] === 'pending')),
                'Approved' => count(array_filter($reportData, fn($r) => $r['status'] === 'approved')),
                'Rejected' => count(array_filter($reportData, fn($r) => $r['status'] === 'rejected'))
            ];
            break;
            
        case 'classes':
            $reportTitle = 'Classes Report';
            $reportColumns = ['Class Name', 'Code', 'Program Type', 'Semester', 'Students', 'Status', 'Academic Year'];
            
            if ($departmentId === null) {
                // director_academics: get all classes
                $reportData = $db->fetchAll("
                    SELECT c.name,
                           c.code,
                           c.program_type,
                           c.semester,
                           c.student_count,
                           c.status,
                           c.academic_year
                    FROM classes c
                    WHERE c.status = 'active'
                    ORDER BY c.name
                ");
            } else {
                // department_head: get classes from their department
                $reportData = $db->fetchAll("
                    SELECT c.name,
                           c.code,
                           c.program_type,
                           c.semester,
                           c.student_count,
                           c.status,
                           c.academic_year
                    FROM classes c
                    WHERE c.department_id = ? AND c.status = 'active'
                    ORDER BY c.name
                ", [$departmentId]);
            }
            
            $totalStudents = array_sum(array_column($reportData, 'student_count'));
            $activeClasses = count(array_filter($reportData, fn($r) => $r['status'] === 'active'));
            
            $reportStats = [
                'Total Classes' => count($reportData),
                'Active Classes' => $activeClasses,
                'Total Students' => $totalStudents,
                'Inactive Classes' => count($reportData) - $activeClasses
            ];
            break;

        case 'modules':
            $reportTitle = 'Modules Report';
            $reportColumns = ['Code', 'Name', 'Credits', 'Semester', 'Assignments', 'Status'];

            if ($departmentId === null) {
                // director_academics: get all modules
                $reportData = $db->fetchAll("
                    SELECT m.code,
                           m.name,
                           m.credits,
                           m.semester,
                           COUNT(ma.id) as assignment_count,
                           m.status
                    FROM modules m
                    LEFT JOIN module_assignments ma ON m.id = ma.module_id
                    WHERE m.status = 'active'
                    GROUP BY m.id
                    ORDER BY m.name
                ");
            } else {
                // department_head: get modules from their department
                $reportData = $db->fetchAll("
                    SELECT m.code,
                           m.name,
                           m.credits,
                           m.semester,
                           COUNT(ma.id) as assignment_count,
                           m.status
                    FROM modules m
                    LEFT JOIN module_assignments ma ON m.id = ma.module_id
                    WHERE m.department_id = ? AND m.status = 'active'
                    GROUP BY m.id
                    ORDER BY m.name
                ", [$departmentId]);
            }

            $reportStats = [
                'Total Modules' => count($reportData),
                'Active' => count(array_filter($reportData, fn($r) => $r['status'] === 'active')),
                'Assigned' => count(array_filter($reportData, fn($r) => $r['assignment_count'] > 0))
            ];
            break;

        case 'staff':
            $reportTitle = 'Staff Report';
            $reportColumns = ['Name', 'Employee ID', 'Email', 'Phone', 'Degree', 'Position', 'Status'];

            // Note: lecturers table may not exist yet, using users table for staff roles
            $reportData = $db->fetchAll("
                SELECT CONCAT(u.first_name, ' ', u.last_name) as name,
                       u.username as employee_id,
                       u.email,
                       u.phone,
                       'N/A' as degree,
                       u.role as position,
                       u.status
                FROM users u
                WHERE u.role IN ('lecturer', 'department_head', 'department_secretary', 'faculty_head', 'faculty_secretary')
                ORDER BY u.first_name, u.last_name
            ");

            $reportStats = [
                'Total Staff' => count($reportData),
                'Active' => count(array_filter($reportData, fn($r) => $r['status'] === 'active')),
                'Lecturers' => count(array_filter($reportData, fn($r) => $r['position'] === 'lecturer'))
            ];
            break;
    }
} catch (Exception $e) {
    $reportData = [];
    $reportStats = ['Error' => $e->getMessage()];
}

// Add print styles
echo '<style>
@media print {
    body { background: white; margin: 0; padding: 20px; font-family: Arial, sans-serif; font-size: 11pt; }
    .no-print { display: none !important; }
    .dataTables_wrapper { display: none !important; }
    .dataTables_paginate { display: none !important; }
    .dataTables_filter { display: none !important; }
    .dataTables_info { display: none !important; }
    .dataTables_length { display: none !important; }
    #reportTable_wrapper { display: block !important; }
    #reportTable { display: table !important; }
    #reportTable thead { display: table-header-group; }
    #reportTable tbody { display: table-row-group; }
    #reportTable tr { page-break-inside: avoid; }
    .card { page-break-inside: avoid; border: none; }
    .card-header { background: #f8f9fa; font-weight: bold; border-bottom: 2px solid #333; padding: 10px; margin-bottom: 10px; }
    .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .table th { background: #e9ecef; font-weight: bold; border: 1px solid #dee2e6; padding: 8px; text-align: left; }
    .table td { border: 1px solid #dee2e6; padding: 8px; }
    .table tbody tr:nth-child(even) { background: #f8f9fa; }
    .report-header { margin-bottom: 30px; border-bottom: 3px solid #333; padding-bottom: 15px; }
    .report-title { font-size: 18pt; font-weight: bold; }
    .report-subtitle { font-size: 10pt; color: #666; margin-top: 5px; }
    .stats-card { page-break-inside: avoid; margin-bottom: 10px; }
    .badge { border: 1px solid #333; padding: 3px 6px; }
}</style>';
?>

<!-- Report Header -->
<div class="card mb-4 no-print">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0"><?php echo $reportTitle; ?></h4>
                <p class="text-muted mb-0">
                    <?php echo $departmentData ? htmlspecialchars($departmentData['name']) : 'All Departments'; ?> |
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
            <div class="col-md-3">
                <label for="type" class="form-label">Report Type</label>
                <select class="form-control" id="type" name="type" onchange="this.form.submit()">
                    <option value="students" <?php echo $reportType === 'students' ? 'selected' : ''; ?>>Students</option>
                    <option value="registrations" <?php echo $reportType === 'registrations' ? 'selected' : ''; ?>>Registrations</option>
                </select>
            </div>
            <?php if ($reportType === 'students' || $reportType === 'registrations'): ?>
            <div class="col-md-3">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from"
                       value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to"
                       value="<?php echo htmlspecialchars($dateTo); ?>">
            </div>
            <?php endif; ?>
            <?php if ($reportType === 'students' || $reportType === 'registrations'): ?>
            <div class="col-md-3">
                <label for="class_id" class="form-label">Class</label>
                <select class="form-control" id="class_id" name="class_id">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>" <?php echo $classFilter == $class['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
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
<div class="stats-grid">
    <?php foreach ($reportStats as $label => $value): ?>
    <?php 
    $displayValue = is_numeric($value) ? number_format($value) : htmlspecialchars($value);
    // Determine icon based on label
    $icon = 'fas fa-chart-bar';
    if (strpos(strtolower($label), 'student') !== false) $icon = 'fas fa-user-graduate';
    elseif (strpos(strtolower($label), 'class') !== false) $icon = 'fas fa-users';
    elseif (strpos(strtolower($label), 'module') !== false) $icon = 'fas fa-book';
    elseif (strpos(strtolower($label), 'attendance') !== false) $icon = 'fas fa-calendar-check';
    elseif (strpos(strtolower($label), 'staff') !== false) $icon = 'fas fa-chalkboard-teacher';
    ?>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="<?php echo $icon; ?>"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $displayValue; ?></h3>
            <p><?php echo strtoupper($label); ?></p>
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

<script>
$(document).ready(function() {
    $('#reportTable').DataTable({
        pageLength: 50,
        dom: 'Bfrtip',
        buttons: []
    });
});

// Export to Excel with robust error handling
function exportToExcel() {
    // Load SheetJS library if not already loaded
    function loadXLSXLibrary(callback) {
        if (typeof XLSX !== 'undefined') {
            callback();
            return;
        }
        
        console.log('Loading XLSX library from CDN...');
        var script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js';
        script.onload = function() {
            console.log('XLSX library loaded successfully');
            callback();
        };
        script.onerror = function() {
            console.error('Failed to load XLSX from primary CDN, trying alternate...');
            var script2 = document.createElement('script');
            script2.src = 'https://unpkg.com/xlsx@0.18.5/dist/xlsx.full.min.js';
            script2.onload = callback;
            script2.onerror = function() {
                alert('Failed to load Excel library. Please try CSV export instead.');
                console.error('Failed to load XLSX from both CDNs');
            };
            document.head.appendChild(script2);
        };
        document.head.appendChild(script);
    }
    
    loadXLSXLibrary(exportToExcelNow);
}

function exportToExcelNow() {
    try {
        var table = document.getElementById('reportTable');
        if (!table) {
            alert('Report table not found!');
            return;
        }
        
        // Extract table data
        var ws_data = [];
        
        // Add title section
        ws_data.push(["<?php echo $reportTitle; ?>"]);
        ws_data.push(["Department", "<?php echo $departmentData ? htmlspecialchars($departmentData['name']) : 'All Departments'; ?>"]);
        ws_data.push(["Date Range", "<?php echo date('M d, Y', strtotime($dateFrom)); ?> - <?php echo date('M d, Y', strtotime($dateTo)); ?>"]);
        ws_data.push(["Generated", new Date().toLocaleString()]);
        ws_data.push([]); // Blank row
        
        // Get headers from table
        var headers = [];
        var headerCells = table.querySelectorAll('thead th');
        headerCells.forEach(function(cell) {
            headers.push(cell.textContent.trim());
        });
        ws_data.push(headers);
        
        // Get data rows
        var rows = table.querySelectorAll('tbody tr');
        rows.forEach(function(row) {
            var rowData = [];
            var cells = row.querySelectorAll('td');
            cells.forEach(function(cell) {
                rowData.push(cell.textContent.trim());
            });
            if (rowData.length > 0) {
                ws_data.push(rowData);
            }
        });
        
        if (ws_data.length < 2) {
            alert('No data to export!');
            return;
        }
        
        // Create worksheet with formatting
        var ws = XLSX.utils.aoa_to_sheet(ws_data);
        
        // Define border style
        var borderStyle = {
            top: { style: 'thin', color: { rgb: '000000' } },
            bottom: { style: 'thin', color: { rgb: '000000' } },
            left: { style: 'thin', color: { rgb: '000000' } },
            right: { style: 'thin', color: { rgb: '000000' } }
        };
        
        // Apply formatting
        ws['!cols'] = [];
        for (var i = 0; i < headers.length; i++) {
            ws['!cols'].push({wch: 18});
        }
        
        // Format title row (bold, larger font, bordered)
        if (ws['A1']) {
            ws['A1'].s = {
                font: { bold: true, sz: 14 },
                alignment: { horizontal: 'left', vertical: 'center' },
                border: borderStyle,
                fill: { fgColor: { rgb: 'D3D3D3' } }
            };
        }
        
        // Format subtitle rows (bordered)
        for (var row = 1; row <= 3; row++) {
            for (var col = 0; col < 2; col++) {
                var cellRef = XLSX.utils.encode_col(col) + row;
                if (ws[cellRef]) {
                    ws[cellRef].s = {
                        font: { bold: true },
                        border: borderStyle,
                        fill: { fgColor: { rgb: 'E8E8E8' } },
                        alignment: { horizontal: 'left', vertical: 'center' }
                    };
                }
            }
        }
        
        // Format header row (bold, background color, bordered)
        var headerRowIndex = ws_data.length - rows.length - 1;
        for (var col = 0; col < headers.length; col++) {
            var cellRef = XLSX.utils.encode_col(col) + (headerRowIndex + 1);
            if (ws[cellRef]) {
                ws[cellRef].s = {
                    font: { bold: true, color: { rgb: 'FFFFFF' } },
                    fill: { fgColor: { rgb: '366092' } },
                    alignment: { horizontal: 'center', vertical: 'center' },
                    border: borderStyle
                };
            }
        }
        
        // Format data rows (bordered)
        for (var row = headerRowIndex + 1; row < ws_data.length; row++) {
            for (var col = 0; col < headers.length; col++) {
                var cellRef = XLSX.utils.encode_col(col) + (row + 1);
                if (ws[cellRef]) {
                    if (!ws[cellRef].s) {
                        ws[cellRef].s = {};
                    }
                    ws[cellRef].s.border = borderStyle;
                }
            }
        }
        
        // Create workbook and add sheet
        var ws_name = "<?php echo substr(strtolower(str_replace(' ', '_', $reportTitle)), 0, 31); ?>";
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, ws_name);
        
        // Add metadata
        wb.Props = {
            Title: "<?php echo $reportTitle; ?>",
            Author: "INES System",
            CreatedDate: new Date()
        };
        
        // Generate filename with timestamp
        var fileName = '<?php echo strtolower(str_replace([' ', '/'], '_', $reportTitle)); ?>_' + 
                       new Date().toISOString().slice(0, 10) + '_' +
                       new Date().toTimeString().slice(0, 8).replace(/:/g, '') + '.xlsx';
        
        // Download file
        XLSX.writeFile(wb, fileName);
        console.log('Excel file exported successfully: ' + fileName);
        
    } catch(error) {
        console.error('Excel export error:', error);
        alert('Error exporting to Excel: ' + error.message + '\n\nPlease try CSV export instead.');
        exportToCSV();
    }
}

</script>

<!-- Load required libraries for export functionality -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<script>
// Preload check and fallback for XLSX library
window.addEventListener('load', function() {
    if (typeof XLSX === 'undefined') {
        console.warn('XLSX library failed to load from primary CDN. Using fallback...');
        var fallbackScript = document.createElement('script');
        fallbackScript.src = 'https://unpkg.com/xlsx@0.18.5/dist/xlsx.full.min.js';
        fallbackScript.onload = function() {
            console.log('XLSX library loaded from fallback CDN');
        };
        fallbackScript.onerror = function() {
            console.error('XLSX library failed to load from all CDNs');
            // Show user-friendly message
            var exportButtons = document.querySelectorAll('button[onclick*="exportToExcel"]');
            exportButtons.forEach(function(btn) {
                btn.disabled = true;
                btn.title = 'Excel export unavailable - library failed to load';
            });
        };
        document.head.appendChild(fallbackScript);
    } else {
        console.log('XLSX library loaded successfully');
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

