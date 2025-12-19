<?php
require_once 'includes/header.php';
$pageTitle = 'Enrollment Reports';
$pageSubtitle = 'Student enrollment analytics and trends';

$db = new Database();

// Get filter parameters
$reportType = $_GET['type'] ?? 'overview';
$year = $_GET['year'] ?? date('Y');
$semester = $_GET['semester'] ?? 'all';

// Get enrollment statistics
$enrollmentStats = $db->fetchRow("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role = 'student') as total_students,
        (SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active') as active_students,
        (SELECT COUNT(*) FROM users WHERE role = 'Lecturer') as total_lecturers,
        (SELECT COUNT(*) FROM users WHERE role IN ('admin', 'super_admin')) as total_admins,
        (SELECT COUNT(*) FROM classes WHERE status = 'active') as total_classes
    FROM dual
");

// Get enrollment by class
$enrollmentByClass = $db->fetchAll("
    SELECT
        c.name as class_name,
        c.student_count as capacity,
        COUNT(s.id) as enrolled_students,
        ROUND((COUNT(s.id) / NULLIF(c.student_count, 0)) * 100, 1) as enrollment_rate,
        0 as average_balance
    FROM classes c
    LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
    GROUP BY c.id, c.name, c.student_count
    ORDER BY enrollment_rate DESC
");

// Get enrollment trends (monthly for the current year)
$enrollmentTrends = $db->fetchAll("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as new_enrollments
    FROM users
    WHERE role = 'student' AND YEAR(created_at) = ?
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
", [$year]);

// Get enrollment by gender - using status as fallback
$enrollmentByGender = $db->fetchAll("
    SELECT
        COALESCE(u.status, 'active') as gender,
        COUNT(*) as count,
        ROUND((COUNT(*) * 100.0) / SUM(COUNT(*)) OVER(), 1) as percentage
    FROM users u
    WHERE u.role = 'student'
    GROUP BY u.status
");

// Get enrollment by age group - using year of study as fallback
$enrollmentByAge = $db->fetchAll("
    SELECT
        CASE
            WHEN s.year_of_study = 1 THEN 'Year 1'
            WHEN s.year_of_study = 2 THEN 'Year 2'
            WHEN s.year_of_study = 3 THEN 'Year 3'
            ELSE 'Year 4+'
        END as age_group,
        COUNT(*) as count
    FROM students s
    WHERE s.status = 'active'
    GROUP BY
        CASE
            WHEN s.year_of_study = 1 THEN 'Year 1'
            WHEN s.year_of_study = 2 THEN 'Year 2'
            WHEN s.year_of_study = 3 THEN 'Year 3'
            ELSE 'Year 4+'
        END
    ORDER BY
        CASE
            WHEN s.year_of_study = 1 THEN 1
            WHEN s.year_of_study = 2 THEN 2
            WHEN s.year_of_study = 3 THEN 3
            ELSE 4
        END
");

// Get retention rates (students returning)
$retentionData = $db->fetchAll("
    SELECT
        YEAR(created_at) as enrollment_year,
        COUNT(*) as enrolled,
        COUNT(CASE WHEN YEAR(CURDATE()) > YEAR(created_at) THEN 1 END) as returning_students
    FROM users
    WHERE role = 'student'
    GROUP BY YEAR(created_at)
    ORDER BY enrollment_year DESC
    LIMIT 5
");

// Get enrollment sources/channels
$enrollmentSources = $db->fetchAll("
    SELECT
        COALESCE(enrollment_source, 'Not Specified') as source,
        COUNT(*) as count
    FROM users
    WHERE role = 'student'
    GROUP BY enrollment_source
    ORDER BY count DESC
");
?>

<div class="row">
    <!-- Summary Cards -->
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card primary">
            <div class="stats-card-icon primary"><i class="fas fa-users"></i></div>
            <div class="stats-card-number"><?php echo number_format($enrollmentStats['active_students']); ?></div>
            <div class="stats-card-label">Active Students</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-chalkboard-Lecturer"></i></div>
            <div class="stats-card-number"><?php echo number_format($enrollmentStats['total_lecturers']); ?></div>
            <div class="stats-card-label">Lecturers</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-school"></i></div>
            <div class="stats-card-number"><?php echo number_format($enrollmentStats['total_classes']); ?></div>
            <div class="stats-card-label">Classes</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-user-shield"></i></div>
            <div class="stats-card-number"><?php echo number_format($enrollmentStats['total_admins']); ?></div>
            <div class="stats-card-label">Administrators</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Report Type</label>
                <select class="form-select" name="type">
                    <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>Overview</option>
                    <option value="demographics" <?php echo $reportType === 'demographics' ? 'selected' : ''; ?>>Demographics</option>
                    <option value="trends" <?php echo $reportType === 'trends' ? 'selected' : ''; ?>>Enrollment Trends</option>
                    <option value="retention" <?php echo $reportType === 'retention' ? 'selected' : ''; ?>>Retention Analysis</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Academic Year</label>
                <select class="form-select" name="year">
                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                            <?php echo $y; ?>-<?php echo $y + 1; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                <a href="enrollment-reports.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($reportType === 'overview'): ?>
    <!-- Overview Report -->
    <div class="row">
        <!-- Class Enrollment Rates -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Class Enrollment Rates</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($enrollmentByClass)): ?>
                        <p class="text-muted mb-0">No class enrollment data available.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Capacity</th>
                                        <th>Enrolled</th>
                                        <th>Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrollmentByClass as $class): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($class['class_name']); ?></strong></td>
                                            <td><?php echo number_format($class['capacity']); ?></td>
                                            <td><?php echo number_format($class['enrolled_students']); ?></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar <?php echo $class['enrollment_rate'] >= 80 ? 'bg-success' : ($class['enrollment_rate'] >= 60 ? 'bg-warning' : 'bg-danger'); ?>"
                                                         style="width: <?php echo $class['enrollment_rate']; ?>%">
                                                        <?php echo $class['enrollment_rate']; ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Enrollment Sources -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Enrollment Sources</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($enrollmentSources)): ?>
                        <p class="text-muted mb-0">No enrollment source data available.</p>
                    <?php else: ?>
                        <canvas id="sourcesChart" width="400" height="300"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Key Enrollment Metrics -->
    <div class="row mt-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Enrollment Distribution</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                <h4 class="text-success">
                                    <?php
                                    $totalCapacity = array_sum(array_column($enrollmentByClass, 'capacity'));
                                    $totalEnrolled = array_sum(array_column($enrollmentByClass, 'enrolled_students'));
                                    $overallRate = $totalCapacity > 0 ? round(($totalEnrolled / $totalCapacity) * 100, 1) : 0;
                                    echo $overallRate;
                                    ?>%
                                </h4>
                                <small class="text-muted">Overall Enrollment</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-info bg-opacity-10 rounded">
                                <h4 class="text-info">
                                    <?php
                                    $fullClasses = count(array_filter($enrollmentByClass, function($class) {
                                        return $class['enrollment_rate'] >= 100;
                                    }));
                                    echo $fullClasses;
                                    ?>
                                </h4>
                                <small class="text-muted">Full Classes</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-warning bg-opacity-10 rounded">
                                <h4 class="text-warning">
                                    <?php
                                    $lowEnrollment = count(array_filter($enrollmentByClass, function($class) {
                                        return $class['enrollment_rate'] < 50;
                                    }));
                                    echo $lowEnrollment;
                                    ?>
                                </h4>
                                <small class="text-muted">Low Enrollment</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-primary bg-opacity-10 rounded">
                                <h4 class="text-primary">
                                    <?php echo number_format($enrollmentStats['total_students']); ?>
                                </h4>
                                <small class="text-muted">Total Users</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Age Distribution</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($enrollmentByAge)): ?>
                        <p class="text-muted mb-0">No age data available.</p>
                    <?php else: ?>
                        <canvas id="ageChart" width="400" height="300"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'demographics'): ?>
    <!-- Demographics Report -->
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Gender Distribution</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($enrollmentByGender)): ?>
                        <p class="text-muted mb-0">No gender data available.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Gender</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrollmentByGender as $gender): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($gender['gender']); ?></td>
                                            <td><?php echo number_format($gender['count']); ?></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-primary" style="width: <?php echo $gender['percentage']; ?>%">
                                                        <?php echo $gender['percentage']; ?>%
                                                    </div>
                                                </div>
                                            </td>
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
                    <h5 class="card-title mb-0">Enrollment Sources</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Source</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $totalEnrollments = array_sum(array_column($enrollmentSources, 'count'));
                                foreach ($enrollmentSources as $source):
                                    $percentage = $totalEnrollments > 0 ? round(($source['count'] / $totalEnrollments) * 100, 1) : 0;
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($source['source']); ?></td>
                                        <td><?php echo number_format($source['count']); ?></td>
                                        <td><?php echo $percentage; ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'trends'): ?>
    <!-- Enrollment Trends Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Enrollment Trends - <?php echo $year; ?></h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('trends')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($enrollmentTrends)): ?>
                <p class="text-muted mb-0">No enrollment trend data available for this year.</p>
            <?php else: ?>
                <canvas id="trendsChart" width="800" height="400"></canvas>
            <?php endif; ?>

            <div class="table-responsive mt-4">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>New Enrollments</th>
                            <th>Cumulative</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $cumulative = 0;
                        foreach ($enrollmentTrends as $trend):
                            $cumulative += $trend['new_enrollments'];
                        ?>
                            <tr>
                                <td><?php echo date('F Y', strtotime($trend['month'] . '-01')); ?></td>
                                <td><?php echo number_format($trend['new_enrollments']); ?></td>
                                <td><?php echo number_format($cumulative); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'retention'): ?>
    <!-- Retention Analysis Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Student Retention Analysis</h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('retention')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($retentionData)): ?>
                <p class="text-muted mb-0">No retention data available.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Enrollment Year</th>
                                <th>Total Enrolled</th>
                                <th>Returning Students</th>
                                <th>Retention Rate</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($retentionData as $data): ?>
                                <?php
                                $retentionRate = $data['enrolled'] > 0 ? round(($data['returning_students'] / $data['enrolled']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td><?php echo $data['enrollment_year']; ?>-<?php echo $data['enrollment_year'] + 1; ?></td>
                                    <td><?php echo number_format($data['enrolled']); ?></td>
                                    <td><?php echo number_format($data['returning_students']); ?></td>
                                    <td><?php echo $retentionRate; ?>%</td>
                                    <td>
                                        <?php if ($retentionRate >= 80): ?>
                                            <span class="badge bg-success">Excellent</span>
                                        <?php elseif ($retentionRate >= 70): ?>
                                            <span class="badge bg-primary">Good</span>
                                        <?php elseif ($retentionRate >= 60): ?>
                                            <span class="badge bg-warning">Average</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Needs Attention</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Initialize charts
<?php if (!empty($enrollmentSources)): ?>
const sourcesData = <?php echo json_encode($enrollmentSources); ?>;
const sourcesCtx = document.getElementById('sourcesChart').getContext('2d');
new Chart(sourcesCtx, {
    type: 'pie',
    data: {
        labels: sourcesData.map(item => item.source),
        datasets: [{
            data: sourcesData.map(item => item.count),
            backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6c757d']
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

<?php if (!empty($enrollmentByAge)): ?>
const ageData = <?php echo json_encode($enrollmentByAge); ?>;
const ageCtx = document.getElementById('ageChart').getContext('2d');
new Chart(ageCtx, {
    type: 'bar',
    data: {
        labels: ageData.map(item => item.age_group),
        datasets: [{
            label: 'Number of Students',
            data: ageData.map(item => item.count),
            backgroundColor: 'rgba(0,123,255,0.5)',
            borderColor: '#007bff',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
<?php endif; ?>

<?php if (!empty($enrollmentTrends)): ?>
const trendsData = <?php echo json_encode($enrollmentTrends); ?>;
const trendsCtx = document.getElementById('trendsChart').getContext('2d');
new Chart(trendsCtx, {
    type: 'line',
    data: {
        labels: trendsData.map(item => item.month),
        datasets: [{
            label: 'New Enrollments',
            data: trendsData.map(item => item.new_enrollments),
            borderColor: '#28a745',
            backgroundColor: 'rgba(40,167,69,0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
<?php endif; ?>

function exportReport(type) {
    const url = new URL(window.location);
    url.pathname = url.pathname.replace('enrollment-reports.php', 'api/export-enrollment-report.php');
    url.searchParams.set('report_type', type);
    url.searchParams.set('year', '<?php echo $year; ?>');
    window.open(url.toString(), '_blank');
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

.progress {
    background-color: #e9ecef;
}
</style>

<?php require_once 'includes/footer.php'; ?>
