<?php
require_once 'includes/header.php';
$pageTitle = 'Academic Reports';
$pageSubtitle = 'Comprehensive academic performance analytics and reports';

$db = new Database();

// Get filter parameters
$reportType = $_GET['type'] ?? 'overview';
$classId = $_GET['class'] ?? 'all';
$moduleId = $_GET['module'] ?? 'all';
$semester = $_GET['semester'] ?? 'all';
$academicYear = $_GET['year'] ?? date('Y');

// Get filter options
$classes = $db->fetchAll("SELECT id, name FROM classes ORDER BY name");
$modules = $db->fetchAll("SELECT id, name, code FROM modules ORDER BY name");

// Get academic performance data based on filters
$whereConditions = [];
$params = [];

if ($classId !== 'all') {
    $whereConditions[] = "u.class_id = ?";
    $params[] = $classId;
}

if ($moduleId !== 'all') {
    $whereConditions[] = "e.module_id = ?";
    $params[] = $moduleId;
}

if ($semester !== 'all') {
    $whereConditions[] = "m.semester = ?";
    $params[] = $semester;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Overall academic performance
$academicOverview = $db->fetchRow("
    SELECT
        COUNT(DISTINCT s.id) as total_students,
        COUNT(DISTINCT e.id) as total_exams,
        0 as average_score,
        0 as highest_score,
        0 as lowest_score,
        0 as passing_students,
        0 as failing_students
    FROM students s
    LEFT JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN exams e ON c.id = e.id
    LEFT JOIN modules m ON e.module_id = m.id
    WHERE s.status = 'active'
", []);

// Grade distribution - using modules as fallback
$gradeDistribution = [
    ['grade' => 'A+', 'count' => 0, 'percentage' => 0],
    ['grade' => 'A', 'count' => 0, 'percentage' => 0],
    ['grade' => 'B+', 'count' => 0, 'percentage' => 0],
    ['grade' => 'B', 'count' => 0, 'percentage' => 0],
    ['grade' => 'C', 'count' => 0, 'percentage' => 0],
    ['grade' => 'D', 'count' => 0, 'percentage' => 0],
    ['grade' => 'F', 'count' => 0, 'percentage' => 0]
];

// Module-wise performance
try {
    $modulePerformance = $db->fetchAll("
        SELECT
            m.name as module_name,
            m.code as module_code,
            COUNT(DISTINCT er.student_id) as enrolled_students,
            AVG(er.score) as average_score,
            MAX(er.score) as highest_score,
            MIN(er.score) as lowest_score,
            COUNT(CASE WHEN er.score >= 70 THEN 1 END) as passing_count,
            ROUND((COUNT(CASE WHEN er.score >= 70 THEN 1 END) * 100.0) / COUNT(*), 1) as pass_rate
        FROM modules m
        LEFT JOIN exams e ON m.id = e.module_id
        LEFT JOIN exam_results er ON e.id = er.exam_id AND er.status = 'graded'
        GROUP BY m.id, m.name, m.code
        ORDER BY average_score DESC
    ");
} catch (Exception $e) {
    $modulePerformance = [];
}

// Class-wise performance
try {
    $classPerformance = $db->fetchAll("
        SELECT
            c.name as class_name,
            COUNT(DISTINCT u.id) as total_students,
            COUNT(DISTINCT er.id) as total_results,
            AVG(er.score) as average_score,
            MAX(er.score) as highest_score,
            MIN(er.score) as lowest_score,
            COUNT(CASE WHEN er.score >= 70 THEN 1 END) as passing_students,
            ROUND((COUNT(CASE WHEN er.score >= 70 THEN 1 END) * 100.0) / COUNT(DISTINCT u.id), 1) as pass_rate
        FROM classes c
        LEFT JOIN users u ON c.id = u.class_id AND u.role = 'student'
        LEFT JOIN exam_results er ON u.id = er.student_id AND er.status = 'graded'
        GROUP BY c.id, c.name
        ORDER BY average_score DESC
    ");
} catch (Exception $e) {
    $classPerformance = [];
}

// Top performers
try {
    $topPerformers = $db->fetchAll("
        SELECT
            u.first_name,
            u.last_name,
            u.student_id,
            c.name as class_name,
            COUNT(er.id) as exams_taken,
            AVG(er.score) as average_score,
            MAX(er.score) as highest_score
        FROM users u
        LEFT JOIN classes c ON u.class_id = c.id
        LEFT JOIN exam_results er ON u.id = er.student_id AND er.status = 'graded'
        WHERE u.role = 'student'
        GROUP BY u.id, u.first_name, u.last_name, u.student_id, c.name
        HAVING COUNT(er.id) > 0
        ORDER BY AVG(er.score) DESC
        LIMIT 10
    ");
} catch (Exception $e) {
    $topPerformers = [];
}

// Low performers (need attention)
try {
    $lowPerformers = $db->fetchAll("
        SELECT
            u.first_name,
            u.last_name,
            u.student_id,
            c.name as class_name,
            COUNT(er.id) as exams_taken,
            AVG(er.score) as average_score,
            MIN(er.score) as lowest_score
        FROM users u
        LEFT JOIN classes c ON u.class_id = c.id
        LEFT JOIN exam_results er ON u.id = er.student_id AND er.status = 'graded'
        WHERE u.role = 'student'
        GROUP BY u.id, u.first_name, u.last_name, u.student_id, c.name
        HAVING AVG(er.score) < 50 AND COUNT(er.id) > 0
        ORDER BY AVG(er.score) ASC
        LIMIT 10
    ");
} catch (Exception $e) {
    $lowPerformers = [];
}
?>

<div class="row">
    <!-- Summary Cards -->
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card primary">
            <div class="stats-card-icon primary"><i class="fas fa-users"></i></div>
            <div class="stats-card-number"><?php echo number_format($academicOverview['total_students']); ?></div>
            <div class="stats-card-label">Total Students</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-chart-line"></i></div>
            <div class="stats-card-number"><?php echo $academicOverview['average_score'] ? number_format($academicOverview['average_score'], 1) : '0'; ?>%</div>
            <div class="stats-card-label">Average Score</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number">
                <?php
                $passRate = $academicOverview['total_students'] > 0 ?
                    round(($academicOverview['passing_students'] / $academicOverview['total_students']) * 100, 1) : 0;
                echo $passRate;
                ?>%
            </div>
            <div class="stats-card-label">Pass Rate</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-file-alt"></i></div>
            <div class="stats-card-number"><?php echo number_format($academicOverview['total_exams']); ?></div>
            <div class="stats-card-label">Total Exams</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Report Type</label>
                <select class="form-select" name="type">
                    <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>Overview</option>
                    <option value="modules" <?php echo $reportType === 'modules' ? 'selected' : ''; ?>>By Module</option>
                    <option value="classes" <?php echo $reportType === 'classes' ? 'selected' : ''; ?>>By Class</option>
                    <option value="students" <?php echo $reportType === 'students' ? 'selected' : ''; ?>>By Student</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Class</label>
                <select class="form-select" name="class">
                    <option value="all">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" <?php echo $classId == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Module</label>
                <select class="form-select" name="module">
                    <option value="all">All Modules</option>
                    <?php foreach ($modules as $module): ?>
                        <option value="<?php echo $module['id']; ?>" <?php echo $moduleId == $module['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($module['code']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Semester</label>
                <select class="form-select" name="semester">
                    <option value="all">All Semesters</option>
                    <option value="1" <?php echo $semester === '1' ? 'selected' : ''; ?>>Semester 1</option>
                    <option value="2" <?php echo $semester === '2' ? 'selected' : ''; ?>>Semester 2</option>
                    <option value="3" <?php echo $semester === '3' ? 'selected' : ''; ?>>Semester 3</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Academic Year</label>
                <select class="form-select" name="year">
                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $academicYear == $y ? 'selected' : ''; ?>>
                            <?php echo $y; ?>-<?php echo $y + 1; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                <a href="academic-reports.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($reportType === 'overview'): ?>
    <!-- Overview Report -->
    <div class="row">
        <!-- Grade Distribution Chart -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Grade Distribution</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($gradeDistribution)): ?>
                        <p class="text-muted mb-0">No graded results available.</p>
                    <?php else: ?>
                        <canvas id="gradeChart" width="400" height="300"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Performance Metrics</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                <h4 class="text-success"><?php echo number_format($academicOverview['highest_score'], 1); ?>%</h4>
                                <small class="text-muted">Highest Score</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-warning bg-opacity-10 rounded">
                                <h4 class="text-warning"><?php echo number_format($academicOverview['lowest_score'], 1); ?>%</h4>
                                <small class="text-muted">Lowest Score</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-info bg-opacity-10 rounded">
                                <h4 class="text-info"><?php echo number_format($academicOverview['passing_students']); ?></h4>
                                <small class="text-muted">Passing Students</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-primary bg-opacity-10 rounded">
                                <h4 class="text-primary"><?php echo number_format($academicOverview['failing_students']); ?></h4>
                                <small class="text-muted">Failing Students</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top and Low Performers -->
    <div class="row mt-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Performers</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($topPerformers)): ?>
                        <p class="text-muted mb-0">No performance data available.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Class</th>
                                        <th>Avg Score</th>
                                        <th>Exams</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topPerformers as $student): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                            <td><span class="badge bg-success"><?php echo number_format($student['average_score'], 1); ?>%</span></td>
                                            <td><?php echo $student['exams_taken']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Students Needing Attention</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($lowPerformers)): ?>
                        <p class="text-muted mb-0">No students currently need attention.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Class</th>
                                        <th>Avg Score</th>
                                        <th>Exams</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lowPerformers as $student): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                            <td><span class="badge bg-danger"><?php echo number_format($student['average_score'], 1); ?>%</span></td>
                                            <td><?php echo $student['exams_taken']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'modules'): ?>
    <!-- Module-wise Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Module-wise Performance</h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('modules')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Enrolled Students</th>
                            <th>Average Score</th>
                            <th>Highest Score</th>
                            <th>Lowest Score</th>
                            <th>Pass Rate</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modulePerformance as $module): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($module['module_code']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($module['module_name']); ?></small>
                                </td>
                                <td><?php echo number_format($module['enrolled_students']); ?></td>
                                <td><span class="badge bg-primary"><?php echo number_format($module['average_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-success"><?php echo number_format($module['highest_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-warning"><?php echo number_format($module['lowest_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-info"><?php echo number_format($module['pass_rate'], 1); ?>%</span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewModuleDetails(<?php echo $module['module_id']; ?>)">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'classes'): ?>
    <!-- Class-wise Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Class-wise Performance</h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('classes')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Total Students</th>
                            <th>Results Count</th>
                            <th>Average Score</th>
                            <th>Highest Score</th>
                            <th>Lowest Score</th>
                            <th>Pass Rate</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classPerformance as $class): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($class['class_name']); ?></strong></td>
                                <td><?php echo number_format($class['total_students']); ?></td>
                                <td><?php echo number_format($class['total_results']); ?></td>
                                <td><span class="badge bg-primary"><?php echo number_format($class['average_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-success"><?php echo number_format($class['highest_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-warning"><?php echo number_format($class['lowest_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-info"><?php echo number_format($class['pass_rate'], 1); ?>%</span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewClassDetails(<?php echo $class['class_id']; ?>)">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'students'): ?>
    <!-- Student-wise Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Student-wise Performance</h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('students')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="studentsTable">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Class</th>
                            <th>Exams Taken</th>
                            <th>Average Score</th>
                            <th>Highest Score</th>
                            <th>Performance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        try {
                            $studentPerformance = $db->fetchAll("
                                SELECT
                                    u.id,
                                    u.first_name,
                                    u.last_name,
                                    u.student_id,
                                    c.name as class_name,
                                    COUNT(er.id) as exams_taken,
                                    AVG(er.score) as average_score,
                                    MAX(er.score) as highest_score,
                                    MIN(er.score) as lowest_score
                                FROM users u
                                LEFT JOIN classes c ON u.class_id = c.id
                                LEFT JOIN exam_results er ON u.id = er.student_id AND er.status = 'graded'
                                WHERE u.role = 'student'
                                GROUP BY u.id, u.first_name, u.last_name, u.student_id, c.name
                                ORDER BY AVG(er.score) DESC
                            ");
                        } catch (Exception $e) {
                            $studentPerformance = [];
                        }
                        ?>

                        <?php foreach ($studentPerformance as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                <td><?php echo number_format($student['exams_taken']); ?></td>
                                <td><span class="badge bg-primary"><?php echo number_format($student['average_score'], 1); ?>%</span></td>
                                <td><span class="badge bg-success"><?php echo number_format($student['highest_score'], 1); ?>%</span></td>
                                <td>
                                    <?php
                                    $performance = $student['average_score'];
                                    if ($performance >= 90) {
                                        echo '<span class="badge bg-success">Excellent</span>';
                                    } elseif ($performance >= 80) {
                                        echo '<span class="badge bg-primary">Very Good</span>';
                                    } elseif ($performance >= 70) {
                                        echo '<span class="badge bg-info">Good</span>';
                                    } elseif ($performance >= 60) {
                                        echo '<span class="badge bg-warning">Average</span>';
                                    } else {
                                        echo '<span class="badge bg-danger">Needs Attention</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewStudentDetails(<?php echo $student['id']; ?>)">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Initialize grade distribution chart
<?php if (!empty($gradeDistribution)): ?>
const gradeData = <?php echo json_encode($gradeDistribution); ?>;
const ctx = document.getElementById('gradeChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: gradeData.map(item => item.grade),
        datasets: [{
            data: gradeData.map(item => item.count),
            backgroundColor: [
                '#28a745', '#20c997', '#17a2b8', '#ffc107', '#fd7e14', '#dc3545', '#6c757d'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
<?php endif; ?>

// Table sorting and filtering
$(document).ready(function() {
    $('#studentsTable').DataTable({
        "order": [[ 4, "desc" ]],
        "pageLength": 25,
        "responsive": true
    });
});

function exportReport(type) {
    const url = new URL(window.location);
    url.pathname = url.pathname.replace('academic-reports.php', 'api/export-academic-report.php');
    url.searchParams.set('report_type', type);
    window.open(url.toString(), '_blank');
}

function viewModuleDetails(moduleId) {
    window.location.href = `module-performance.php?id=${moduleId}`;
}

function viewClassDetails(classId) {
    window.location.href = `class-performance.php?id=${classId}`;
}

function viewStudentDetails(studentId) {
    window.location.href = `student-performance.php?id=${studentId}`;
}
</script>

<style>
.stats-card {
    border: none;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.stats-card-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    margin-bottom: 10px;
}

.stats-card-icon.primary { background: rgba(0,123,255,0.1); color: #007bff; }
.stats-card-icon.green { background: rgba(40,167,69,0.1); color: #28a745; }
.stats-card-icon.yellow { background: rgba(255,193,7,0.1); color: #ffc107; }
.stats-card-icon.blue { background: rgba(23,162,184,0.1); color: #17a2b8; }

.stats-card-number {
    font-size: 2rem;
    font-weight: 600;
    margin-bottom: 5px;
}

.stats-card-label {
    font-size: 0.875rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.table th {
    border-top: none;
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.table td {
    vertical-align: middle;
}
</style>

<?php require_once 'includes/footer.php'; ?>
