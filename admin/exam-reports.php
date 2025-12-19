<?php
define('ADMIN_ACCESS', true);
require_once 'includes/header.php';
$pageTitle = 'Exam Reports';
$pageSubtitle = 'Examination performance analytics and reports';

$db = new Database();

// Get filter parameters
$reportType = $_GET['type'] ?? 'overview';
$classId = $_GET['class'] ?? 'all';
$examId = $_GET['exam'] ?? 'all';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

try {
    // Get filter data
    $classes = $db->query("SELECT id, name FROM classes ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $exams = $db->query("SELECT id, title FROM exams ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

    $examStats = [];

    if ($reportType === 'overview') {
        // Get overall exam statistics
        $examStats = $db->query("
            SELECT
                e.title as exam_title,
                e.total_marks,
                COUNT(er.id) as total_students,
                AVG(er.marks_obtained) as avg_marks,
                MAX(er.marks_obtained) as highest_marks,
                MIN(er.marks_obtained) as lowest_marks,
                SUM(CASE WHEN er.marks_obtained >= (e.total_marks * 0.6) THEN 1 ELSE 0 END) as passed_count
            FROM exams e
            LEFT JOIN exam_results er ON e.id = er.exam_id
            WHERE e.created_at BETWEEN ? AND ?
            GROUP BY e.id, e.title, e.total_marks
            ORDER BY e.created_at DESC
        ", [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    $message = 'Error loading exam reports: ' . $e->getMessage();
    $messageType = 'error';
}
?>

<div class="row">
    <div class="col-12">
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Report Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Report Type</label>
                        <select name="type" class="form-select">
                            <option value="overview" <?= $reportType === 'overview' ? 'selected' : '' ?>>Overview</option>
                            <option value="detailed" <?= $reportType === 'detailed' ? 'selected' : '' ?>>Detailed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Class</label>
                        <select name="class" class="form-select">
                            <option value="all">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $classId == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">From Date</label>
                        <input type="date" name="date_from" class="form-control" value="<?= $dateFrom ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">To Date</label>
                        <input type="date" name="date_to" class="form-control" value="<?= $dateTo ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Exam Statistics Overview -->
        <?php if ($reportType === 'overview' && !empty($examStats)): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Exam Performance Overview</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Exam Title</th>
                                    <th>Total Marks</th>
                                    <th>Students</th>
                                    <th>Average</th>
                                    <th>Highest</th>
                                    <th>Lowest</th>
                                    <th>Pass Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($examStats as $stat): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($stat['exam_title']) ?></td>
                                        <td><?= $stat['total_marks'] ?></td>
                                        <td><?= $stat['total_students'] ?: 0 ?></td>
                                        <td>
                                            <?php if ($stat['total_students'] > 0): ?>
                                                <?= number_format($stat['avg_marks'], 1) ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($stat['total_students'] > 0): ?>
                                                <?= $stat['highest_marks'] ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($stat['total_students'] > 0): ?>
                                                <?= $stat['lowest_marks'] ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($stat['total_students'] > 0): ?>
                                                <?= round(($stat['passed_count'] / $stat['total_students']) * 100, 1) ?>%
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($reportType === 'overview'): ?>
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Exam Data Found</h5>
                    <p class="text-muted">No exams found for the selected date range.</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Export Options -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Export Options</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <button class="btn btn-success w-100" onclick="exportReport('pdf')">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-success w-100" onclick="exportReport('excel')">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-info w-100" onclick="exportReport('csv')">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100" onclick="printReport()">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportReport(format) {
    const url = new URL(window.location);
    url.searchParams.set('export', format);
    window.open(url.toString(), '_blank');
}

function printReport() {
    window.print();
}
</script>

<?php require_once 'includes/footer.php'; ?>
