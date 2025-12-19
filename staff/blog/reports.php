<?php
$pageTitle = 'Blog Reports & Analytics';
$pageSubtitle = 'Generate content reports and analytics';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();

// Load header
require_once '../includes/header.php';

$reportType = $_GET['type'] ?? 'blog_posts';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$statusFilter = $_GET['status'] ?? '';

// Generate report data based on type
$reportData = [];
$reportTitle = '';
$reportColumns = [];
$reportStats = [];

try {
    switch ($reportType) {
        case 'blog_posts':
            $reportTitle = 'Blog Posts Report';
            $reportColumns = ['ID', 'Title', 'Author', 'Status', 'Created Date', 'Updated Date'];
            
            $whereClause = "1=1";
            $params = [];
            
            if ($statusFilter) {
                $whereClause .= " AND bp.status = ?";
                $params[] = $statusFilter;
            }
            
            $whereClause .= " AND DATE(bp.created_at) BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
            
            $reportData = $db->fetchAll("
                SELECT bp.id,
                       bp.title,
                       CONCAT(u.first_name, ' ', u.last_name) as author,
                       bp.status,
                       DATE(bp.created_at) as created_date,
                       DATE(bp.updated_at) as updated_date
                FROM blog_posts bp
                LEFT JOIN users u ON bp.author_id = u.id
                WHERE $whereClause
                ORDER BY bp.created_at DESC
            ", $params);
            
            $reportStats = [
                'Total Posts' => count($reportData),
                'Published' => count(array_filter($reportData, fn($r) => $r['status'] === 'published')),
                'Draft' => count(array_filter($reportData, fn($r) => $r['status'] === 'draft')),
                'Archived' => count(array_filter($reportData, fn($r) => $r['status'] === 'archived'))
            ];
            break;
            
        case 'news':
            $reportTitle = 'News Articles Report';
            $reportColumns = ['ID', 'Title', 'Author', 'Category', 'Status', 'Created Date', 'Published Date'];
            
            $whereClause = "1=1";
            $params = [];
            
            if ($statusFilter) {
                $whereClause .= " AND n.status = ?";
                $params[] = $statusFilter;
            }
            
            $whereClause .= " AND DATE(n.created_at) BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
            
            $reportData = $db->fetchAll("
                SELECT n.id,
                       n.title,
                       CONCAT(u.first_name, ' ', u.last_name) as author,
                       n.category,
                       n.status,
                       DATE(n.created_at) as created_date,
                       DATE(n.published_at) as published_date
                FROM news n
                LEFT JOIN users u ON n.author_id = u.id
                WHERE $whereClause
                ORDER BY n.created_at DESC
            ", $params);
            
            $reportStats = [
                'Total Articles' => count($reportData),
                'Published' => count(array_filter($reportData, fn($r) => $r['status'] === 'published')),
                'Draft' => count(array_filter($reportData, fn($r) => $r['status'] === 'draft')),
                'Featured' => count(array_filter($reportData, fn($r) => isset($r['featured']) && $r['featured'] == 1))
            ];
            break;
            
        case 'events':
            $reportTitle = 'Events Report';
            $reportColumns = ['ID', 'Title', 'Start Date', 'End Date', 'Location', 'Category', 'Status', 'Created Date'];
            
            $whereClause = "1=1";
            $params = [];
            
            if ($statusFilter) {
                $whereClause .= " AND e.status = ?";
                $params[] = $statusFilter;
            }
            
            $whereClause .= " AND DATE(e.start_date) BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
            
            $reportData = $db->fetchAll("
                SELECT e.id,
                       e.title,
                       DATE(e.start_date) as start_date,
                       DATE(e.end_date) as end_date,
                       e.location,
                       e.category,
                       e.status,
                       DATE(e.created_at) as created_date
                FROM events e
                WHERE $whereClause
                ORDER BY e.start_date DESC
            ", $params);
            
            $reportStats = [
                'Total Events' => count($reportData),
                'Scheduled' => count(array_filter($reportData, fn($r) => $r['status'] === 'scheduled')),
                'Ongoing' => count(array_filter($reportData, fn($r) => $r['status'] === 'ongoing')),
                'Completed' => count(array_filter($reportData, fn($r) => $r['status'] === 'completed'))
            ];
            break;
            
        case 'gallery':
            $reportTitle = 'Gallery Report';
            $reportColumns = ['Album Name', 'Category', 'Media Count', 'Created By', 'Created Date', 'Status'];
            
            $whereClause = "1=1";
            $params = [];
            
            if ($statusFilter) {
                $whereClause .= " AND ga.status = ?";
                $params[] = $statusFilter;
            }
            
            $whereClause .= " AND DATE(ga.created_at) BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
            
            $reportData = $db->fetchAll("
                SELECT ga.name as album_name,
                       ga.category,
                       COUNT(gm.id) as media_count,
                       CONCAT(u.first_name, ' ', u.last_name) as created_by,
                       DATE(ga.created_at) as created_date,
                       ga.status
                FROM gallery_albums ga
                LEFT JOIN gallery_media gm ON ga.id = gm.album_id
                LEFT JOIN users u ON ga.created_by = u.id
                WHERE $whereClause
                GROUP BY ga.id
                ORDER BY ga.created_at DESC
            ", $params);
            
            $totalMedia = array_sum(array_column($reportData, 'media_count'));
            $reportStats = [
                'Total Albums' => count($reportData),
                'Active Albums' => count(array_filter($reportData, fn($r) => $r['status'] === 'active')),
                'Total Media Items' => $totalMedia
            ];
            break;
            
        case 'content_summary':
            $reportTitle = 'Content Summary Report';
            $reportColumns = ['Content Type', 'Total', 'Published', 'Draft', 'Archived'];
            
            // Get blog posts stats
            $blogStats = $db->fetchRow("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived
                FROM blog_posts
                WHERE DATE(created_at) BETWEEN ? AND ?
            ", [$dateFrom, $dateTo]);
            
            // Get news stats
            $newsStats = $db->fetchRow("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived
                FROM news
                WHERE DATE(created_at) BETWEEN ? AND ?
            ", [$dateFrom, $dateTo]);
            
            // Get events stats
            $eventsStats = $db->fetchRow("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as published,
                    SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as archived
                FROM events
                WHERE DATE(start_date) BETWEEN ? AND ?
            ", [$dateFrom, $dateTo]);
            
            // Get gallery stats
            $galleryStats = $db->fetchRow("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as published,
                    0 as draft,
                    0 as archived
                FROM gallery_albums
                WHERE DATE(created_at) BETWEEN ? AND ?
            ", [$dateFrom, $dateTo]);
            
            $reportData = [
                ['content_type' => 'Blog Posts', 'total' => $blogStats['total'] ?? 0, 'published' => $blogStats['published'] ?? 0, 'draft' => $blogStats['draft'] ?? 0, 'archived' => $blogStats['archived'] ?? 0],
                ['content_type' => 'News Articles', 'total' => $newsStats['total'] ?? 0, 'published' => $newsStats['published'] ?? 0, 'draft' => $newsStats['draft'] ?? 0, 'archived' => $newsStats['archived'] ?? 0],
                ['content_type' => 'Events', 'total' => $eventsStats['total'] ?? 0, 'published' => $eventsStats['published'] ?? 0, 'draft' => $eventsStats['draft'] ?? 0, 'archived' => $eventsStats['archived'] ?? 0],
                ['content_type' => 'Gallery Albums', 'total' => $galleryStats['total'] ?? 0, 'published' => $galleryStats['published'] ?? 0, 'draft' => $galleryStats['draft'] ?? 0, 'archived' => $galleryStats['archived'] ?? 0]
            ];
            
            $totalContent = array_sum(array_column($reportData, 'total'));
            $reportStats = [
                'Total Content Items' => $totalContent,
                'Total Published' => array_sum(array_column($reportData, 'published')),
                'Total Drafts' => array_sum(array_column($reportData, 'draft'))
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
}
</style>';
?>

<!-- Report Header -->
<div class="card mb-4 no-print">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0"><?php echo $reportTitle; ?></h4>
                <p class="text-muted mb-0">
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
                    <option value="blog_posts" <?php echo $reportType === 'blog_posts' ? 'selected' : ''; ?>>Blog Posts</option>
                    <option value="news" <?php echo $reportType === 'news' ? 'selected' : ''; ?>>News Articles</option>
                    <option value="events" <?php echo $reportType === 'events' ? 'selected' : ''; ?>>Events</option>
                    <option value="gallery" <?php echo $reportType === 'gallery' ? 'selected' : ''; ?>>Gallery</option>
                    <option value="content_summary" <?php echo $reportType === 'content_summary' ? 'selected' : ''; ?>>Content Summary</option>
                </select>
            </div>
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
            <?php if ($reportType !== 'content_summary'): ?>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="">All Status</option>
                    <?php if ($reportType === 'blog_posts' || $reportType === 'news'): ?>
                        <option value="published" <?php echo $statusFilter === 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="archived" <?php echo $statusFilter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                    <?php elseif ($reportType === 'events'): ?>
                        <option value="scheduled" <?php echo $statusFilter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                        <option value="ongoing" <?php echo $statusFilter === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                        <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <?php elseif ($reportType === 'gallery'): ?>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <?php endif; ?>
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
    if (strpos(strtolower($label), 'blog') !== false || strpos(strtolower($label), 'post') !== false) $icon = 'fas fa-blog';
    elseif (strpos(strtolower($label), 'news') !== false || strpos(strtolower($label), 'article') !== false) $icon = 'fas fa-newspaper';
    elseif (strpos(strtolower($label), 'event') !== false) $icon = 'fas fa-calendar-alt';
    elseif (strpos(strtolower($label), 'gallery') !== false || strpos(strtolower($label), 'album') !== false) $icon = 'fas fa-images';
    elseif (strpos(strtolower($label), 'content') !== false) $icon = 'fas fa-file-alt';
    elseif (strpos(strtolower($label), 'published') !== false) $icon = 'fas fa-check-circle';
    elseif (strpos(strtolower($label), 'draft') !== false) $icon = 'fas fa-edit';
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
                            <span class="badge bg-<?php 
                                echo $value === 'active' || $value === 'published' || $value === 'scheduled' ? 'success' : 
                                    ($value === 'draft' || $value === 'ongoing' ? 'warning' : 
                                    ($value === 'completed' ? 'info' : 'secondary')); 
                            ?>">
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
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    border-left: 4px solid #28a745;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #a73728ff, #f7fd52ff);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.stat-content {
    flex-grow: 1;
}

.stat-content h3 {
    margin: 0;
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
}

.stat-content p {
    margin: 5px 0 0 0;
    font-size: 0.85rem;
    color: #6c757d;
    font-weight: 600;
    letter-spacing: 0.5px;
}
</style>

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
        
        // Create worksheet
        var ws = XLSX.utils.aoa_to_sheet(ws_data);
        
        // Set column widths
        ws['!cols'] = [];
        for (var i = 0; i < headers.length; i++) {
            ws['!cols'].push({wch: 18});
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
        alert('Error exporting to Excel: ' + error.message);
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

