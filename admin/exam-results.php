<?php
require_once 'includes/header.php';
$pageTitle = 'Exam Results';
$pageSubtitle = 'View and manage examination results';

$db = new Database();

// Handle grading
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_exam'])) {
    try {
        $resultId = $_POST['result_id'];
        $score = $_POST['score'];
        $grade = $_POST['grade'];
        $feedback = sanitize($_POST['feedback']);

        $db->update('exam_results', [
            'score' => $score,
            'grade' => $grade,
            'feedback' => $feedback,
            'graded_by' => $currentUser['id'],
            'graded_at' => date('Y-m-d H:i:s'),
            'status' => 'graded'
        ], 'id = ?', [$resultId]);

        setFlashMessage('Exam result graded successfully!', 'success');
        redirect('exam-results.php');
    } catch (Exception $e) {
        setFlashMessage('Error grading exam: ' . $e->getMessage(), 'error');
    }
}

// Get filter parameters
$examId = $_GET['exam'] ?? 'all';
$studentId = $_GET['student'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query for exam results
$query = "SELECT er.*, e.title as exam_title, e.total_marks, e.exam_date,
          u.first_name, u.last_name, u.student_id, u.email,
          c.name as class_name, m.name as module_name,
          g.first_name as grader_first_name, g.last_name as grader_last_name
          FROM exam_results er
          LEFT JOIN exams e ON er.exam_id = e.id
          LEFT JOIN users u ON er.student_id = u.id
          LEFT JOIN classes c ON u.class_id = c.id
          LEFT JOIN modules m ON e.module_id = m.id
          LEFT JOIN users g ON er.graded_by = g.id";

$conditions = [];
$params = [];

if ($examId !== 'all') {
    $conditions[] = "er.exam_id = ?";
    $params[] = $examId;
}

if ($studentId !== 'all') {
    $conditions[] = "er.student_id = ?";
    $params[] = $studentId;
}

if ($status !== 'all') {
    $conditions[] = "er.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.student_id LIKE ? OR e.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY e.exam_date DESC, u.last_name, u.first_name";

$results = $db->fetchAll($query, $params);

// Get filter options
$exams = $db->fetchAll("SELECT id, title, exam_date FROM exams ORDER BY exam_date DESC");
$students = $db->fetchAll("SELECT id, first_name, last_name, student_id FROM users WHERE role = 'student' ORDER BY last_name, first_name");

// Statistics
$stats = $db->fetchRow("
    SELECT
        COUNT(*) as total_results,
        COUNT(CASE WHEN status = 'graded' THEN 1 END) as graded_results,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_results,
        AVG(CASE WHEN status = 'graded' THEN score END) as average_score,
        MAX(CASE WHEN status = 'graded' THEN score END) as highest_score,
        MIN(CASE WHEN status = 'graded' THEN score END) as lowest_score
    FROM exam_results
");

// Grade distribution
$gradeDistribution = $db->fetchAll("
    SELECT
        CASE
            WHEN score >= 90 THEN 'A+'
            WHEN score >= 80 THEN 'A'
            WHEN score >= 70 THEN 'B+'
            WHEN score >= 60 THEN 'B'
            WHEN score >= 50 THEN 'C'
            WHEN score >= 40 THEN 'D'
            ELSE 'F'
        END as grade,
        COUNT(*) as count,
        ROUND((COUNT(*) * 100.0) / SUM(COUNT(*)) OVER(), 1) as percentage
    FROM exam_results
    WHERE status = 'graded'
    GROUP BY
        CASE
            WHEN score >= 90 THEN 'A+'
            WHEN score >= 80 THEN 'A'
            WHEN score >= 70 THEN 'B+'
            WHEN score >= 60 THEN 'B'
            WHEN score >= 50 THEN 'C'
            WHEN score >= 40 THEN 'D'
            ELSE 'F'
        END
    ORDER BY
        CASE
            WHEN score >= 90 THEN 1
            WHEN score >= 80 THEN 2
            WHEN score >= 70 THEN 3
            WHEN score >= 60 THEN 4
            WHEN score >= 50 THEN 5
            WHEN score >= 40 THEN 6
            ELSE 7
        END
");
?>

<div class="row">
    <!-- Summary Cards -->
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card primary">
            <div class="stats-card-icon primary"><i class="fas fa-file-alt"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total_results']); ?></div>
            <div class="stats-card-label">Total Results</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-chart-line"></i></div>
            <div class="stats-card-number"><?php echo $stats['average_score'] ? number_format($stats['average_score'], 1) : '0'; ?>%</div>
            <div class="stats-card-label">Average Score</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['graded_results']); ?></div>
            <div class="stats-card-label">Graded Results</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['pending_results']); ?></div>
            <div class="stats-card-label">Pending Grading</div>
        </div>
    </div>
</div>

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

    <!-- Score Statistics -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Score Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6 mb-3">
                        <div class="p-3 bg-success bg-opacity-10 rounded">
                            <h4 class="text-success"><?php echo number_format($stats['highest_score'], 1); ?>%</h4>
                            <small class="text-muted">Highest Score</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="p-3 bg-warning bg-opacity-10 rounded">
                            <h4 class="text-warning"><?php echo number_format($stats['lowest_score'], 1); ?>%</h4>
                            <small class="text-muted">Lowest Score</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-info bg-opacity-10 rounded">
                            <h4 class="text-info"><?php echo number_format($stats['graded_results']); ?></h4>
                            <small class="text-muted">Graded Results</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-primary bg-opacity-10 rounded">
                            <h4 class="text-primary"><?php echo number_format($stats['pending_results']); ?></h4>
                            <small class="text-muted">Pending Results</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Results Table -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Exam Results</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="exportResults()">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button class="btn btn-outline-success btn-sm" onclick="bulkGrade()">
                            <i class="fas fa-check-double"></i> Bulk Grade
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <div class="row mb-3">
                    <div class="col-md-2">
                        <select class="form-select form-select-sm" id="examFilter">
                            <option value="all">All Exams</option>
                            <?php foreach ($exams as $exam): ?>
                                <option value="<?php echo $exam['id']; ?>" <?php echo $examId == $exam['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($exam['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select form-select-sm" id="studentFilter">
                            <option value="all">All Students</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" <?php echo $studentId == $student['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select form-select-sm" id="statusFilter">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="graded" <?php echo $status === 'graded' ? 'selected' : ''; ?>>Graded</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="text" class="form-control form-control-sm" id="searchInput" placeholder="Search by student name, ID, or exam..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>

                <!-- Results Table -->
                <div class="table-responsive">
                    <table class="table table-hover" id="resultsTable">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAll"></th>
                                <th>Student</th>
                                <th>Exam</th>
                                <th>Class</th>
                                <th>Score</th>
                                <th>Grade</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($results)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No exam results found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($results as $result): ?>
                                    <tr>
                                        <td><input type="checkbox" class="result-checkbox" value="<?php echo $result['id']; ?>"></td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($result['first_name'] . ' ' . $result['last_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($result['student_id']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($result['exam_title']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($result['module_name']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($result['class_name']); ?></td>
                                        <td>
                                            <?php if ($result['status'] === 'graded'): ?>
                                                <span class="badge bg-success"><?php echo number_format($result['score'], 1); ?>%</span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($result['status'] === 'graded'): ?>
                                                <span class="badge bg-<?php echo getGradeColor($result['grade']); ?>">
                                                    <?php echo htmlspecialchars($result['grade']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $result['status'] === 'graded' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($result['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewResult(<?php echo $result['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($result['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-outline-success" onclick="gradeResult(<?php echo $result['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grade Result Modal -->
<div class="modal fade" id="gradeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Grade Exam Result</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div id="resultDetails"></div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Score (%) *</label>
                                <input type="number" class="form-control" name="score" min="0" max="100" step="0.1" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Grade *</label>
                                <select class="form-select" name="grade" required>
                                    <option value="">Select Grade</option>
                                    <option value="A+">A+ (90-100%)</option>
                                    <option value="A">A (80-89%)</option>
                                    <option value="B+">B+ (70-79%)</option>
                                    <option value="B">B (60-69%)</option>
                                    <option value="C">C (50-59%)</option>
                                    <option value="D">D (40-49%)</option>
                                    <option value="F">F (Below 40%)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Feedback</label>
                        <textarea class="form-control" name="feedback" rows="4" placeholder="Provide constructive feedback..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="result_id" id="resultIdInput">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="grade_exam" class="btn btn-success">Submit Grade</button>
                </div>
            </form>
        </div>
    </div>
</div>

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

// Filter functionality
document.getElementById('examFilter').addEventListener('change', filterResults);
document.getElementById('studentFilter').addEventListener('change', filterResults);
document.getElementById('statusFilter').addEventListener('change', filterResults);
document.getElementById('searchInput').addEventListener('input', debounce(filterResults, 300));

// Select all checkbox
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.result-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

function filterResults() {
    const exam = document.getElementById('examFilter').value;
    const student = document.getElementById('studentFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;

    const url = new URL(window.location);
    url.searchParams.set('exam', exam);
    url.searchParams.set('student', student);
    url.searchParams.set('status', status);
    url.searchParams.set('search', search);

    window.location.href = url.toString();
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function viewResult(resultId) {
    window.open(`exam-result-details.php?id=${resultId}`, '_blank');
}

function gradeResult(resultId) {
    // Load result details via AJAX
    fetch(`api/get-exam-result.php?id=${resultId}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('resultDetails').innerHTML = `
                <div class="alert alert-info">
                    <strong>Student:</strong> ${data.student_name} (${data.student_id})<br>
                    <strong>Exam:</strong> ${data.exam_title}<br>
                    <strong>Module:</strong> ${data.module_name}<br>
                    <strong>Class:</strong> ${data.class_name}<br>
                    <strong>Exam Date:</strong> ${new Date(data.exam_date).toLocaleDateString()}
                </div>
                ${data.answers ? `<div class="mb-3"><strong>Answers:</strong><br><pre>${data.answers}</pre></div>` : ''}
            `;
            document.getElementById('resultIdInput').value = resultId;
            new bootstrap.Modal(document.getElementById('gradeModal')).show();
        })
        .catch(error => {
            alert('Error loading result details: ' + error.message);
        });
}

function exportResults() {
    const url = new URL(window.location);
    url.pathname = url.pathname.replace('exam-results.php', 'api/export-exam-results.php');
    window.open(url.toString(), '_blank');
}

function bulkGrade() {
    const selected = document.querySelectorAll('.result-checkbox:checked');
    if (selected.length === 0) {
        alert('Please select results to grade.');
        return;
    }

    const ids = Array.from(selected).map(cb => cb.value);
    window.location.href = `bulk-grade.php?ids=${ids.join(',')}`;
}

function getGradeColor(grade) {
    const colors = {
        'A+': 'success', 'A': 'success',
        'B+': 'primary', 'B': 'primary',
        'C': 'warning',
        'D': 'warning',
        'F': 'danger'
    };
    return colors[grade] || 'secondary';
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
