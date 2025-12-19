<?php
$pageTitle = 'Exams & Results';
require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

// Get filter parameters
$semesterFilter = $_GET['semester'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Build query conditions for exams
$whereConditions = ["e.class_id = ?"];
$params = [$studentData['class_id'] ?? 0];

if ($semesterFilter) {
    $whereConditions[] = "e.semester = ?";
    $params[] = $semesterFilter;
}

if ($statusFilter) {
    $whereConditions[] = "e.status = ?";
    $params[] = $statusFilter;
}

$whereClause = implode(' AND ', $whereConditions);

// Get upcoming exams
try {
    $upcomingExams = $security->getDatabase()->fetchAll(
        "SELECT e.*, 
                COALESCE(m.name, 'Unknown Module') as module_name,
                COALESCE(m.code, 'N/A') as module_code,
                COALESCE(r.name, 'TBA') as room_name,
                COALESCE(r.location, '') as room_location
         FROM exams e
         LEFT JOIN modules m ON e.module_id = m.id
         LEFT JOIN rooms r ON e.room_id = r.id
         WHERE $whereClause AND e.exam_date >= CURDATE()
         ORDER BY e.exam_date ASC, e.start_time ASC",
        $params
    );
} catch (Exception $e) {
    $upcomingExams = [];
}

// Get past exams with results
try {
    $pastExams = $security->getDatabase()->fetchAll(
        "SELECT e.*, 
                COALESCE(m.name, 'Unknown Module') as module_name,
                COALESCE(m.code, 'N/A') as module_code,
                COALESCE(r.name, 'TBA') as room_name,
                COALESCE(g.grade, NULL) as grade,
                COALESCE(g.percentage, NULL) as percentage,
                COALESCE(g.remarks, '') as remarks
         FROM exams e
         LEFT JOIN modules m ON e.module_id = m.id
         LEFT JOIN rooms r ON e.room_id = r.id
         LEFT JOIN grades g ON g.exam_id = e.id AND g.student_id = ?
         WHERE $whereClause AND e.exam_date < CURDATE()
         ORDER BY e.exam_date DESC",
        array_merge($params, [$currentUser['id']])
    );
} catch (Exception $e) {
    $pastExams = [];
}

// Get exam statistics
try {
    $examStats = $security->getDatabase()->fetchRow(
        "SELECT 
            COUNT(*) as total_exams,
            SUM(CASE WHEN e.exam_date >= CURDATE() THEN 1 ELSE 0 END) as upcoming_exams,
            SUM(CASE WHEN e.exam_date < CURDATE() THEN 1 ELSE 0 END) as completed_exams,
            AVG(CASE WHEN g.percentage IS NOT NULL THEN g.percentage ELSE NULL END) as average_grade
         FROM exams e
         LEFT JOIN grades g ON g.exam_id = e.id AND g.student_id = ?
         WHERE e.class_id = ?",
        [$currentUser['id'], $studentData['class_id'] ?? 0]
    );
} catch (Exception $e) {
    $examStats = [
        'total_exams' => 0,
        'upcoming_exams' => 0,
        'completed_exams' => 0,
        'average_grade' => 0
    ];
}

?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Exams & Results</h1>
            <p class="text-muted">View your examination schedule and results</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-warning" onclick="window.print()">
                <i class="fas fa-print"></i> Print Schedule
            </button>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $examStats['total_exams']; ?></h3>
                    <p class="stat-label">Total Exams</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $examStats['upcoming_exams']; ?></h3>
                    <p class="stat-label">Upcoming Exams</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $examStats['completed_exams']; ?></h3>
                    <p class="stat-label">Completed Exams</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo number_format($examStats['average_grade'] ?? 0, 1); ?>%</h3>
                    <p class="stat-label">Average Grade</p>
                </div>
            </div>
        </div>
    </div>
    
    <?php
    $attendancePct = $studentData['attendance']['attendance_percentage'] ?? 0;
    $balance = $studentData['fees']['balance'] ?? 0;
    $eligible = ($attendancePct >= 75) && ($balance <= 0);
    ?>
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="alert alert-<?php echo $eligible ? 'success' : 'warning'; ?> d-flex align-items-center" role="alert">
                <i class="fas fa-ticket-alt me-2"></i>
                <div>
                    <?php if ($eligible): ?>
                        You are eligible to sit for examinations. Attendance: <?php echo number_format($attendancePct, 1); ?>%, Balance: <?php echo formatCurrency($balance); ?>
                    <?php else: ?>
                        Eligibility requirements not met.
                        Attendance: <?php echo number_format($attendancePct, 1); ?>% (min 75%), Balance: <?php echo formatCurrency($balance); ?> (must be cleared)
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-filter text-primary me-2"></i>
                Filter Exams
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="semester" class="form-label">Semester</label>
                    <select name="semester" id="semester" class="form-select">
                        <option value="">All Semesters</option>
                        <option value="1" <?php echo $semesterFilter === '1' ? 'selected' : ''; ?>>Semester 1</option>
                        <option value="2" <?php echo $semesterFilter === '2' ? 'selected' : ''; ?>>Semester 2</option>
                        <option value="3" <?php echo $semesterFilter === '3' ? 'selected' : ''; ?>>Semester 3</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="scheduled" <?php echo $statusFilter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                        <option value="ongoing" <?php echo $statusFilter === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                        <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="exams.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Upcoming Exams -->
    <?php if (!empty($upcomingExams)): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-calendar-plus text-warning"></i>
                Upcoming Exams
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($upcomingExams as $exam): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card border-warning h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="card-title text-warning mb-0">
                                        <?php echo htmlspecialchars($exam['module_code']); ?>
                                    </h6>
                                    <span class="badge bg-warning text-dark">
                                        <?php echo ucfirst($exam['exam_type'] ?? 'Exam'); ?>
                                    </span>
                                </div>
                                <p class="card-text small mb-2">
                                    <?php echo htmlspecialchars($exam['module_name']); ?>
                                </p>
                                <div class="exam-details">
                                    <div class="mb-2">
                                        <i class="fas fa-calendar text-muted"></i>
                                        <strong><?php echo date('F j, Y', strtotime($exam['exam_date'])); ?></strong>
                                    </div>
                                    <div class="mb-2">
                                        <i class="fas fa-clock text-muted"></i>
                                        <?php echo date('g:i A', strtotime($exam['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($exam['end_time'])); ?>
                                    </div>
                                    <div class="mb-2">
                                        <i class="fas fa-map-marker-alt text-muted"></i>
                                        <?php echo htmlspecialchars($exam['room_name']); ?>
                                    </div>
                                    <?php if (!empty($exam['duration'])): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-hourglass-half text-muted"></i>
                                        <?php echo $exam['duration']; ?> minutes
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php
                                $daysUntil = ceil((strtotime($exam['exam_date']) - time()) / (60 * 60 * 24));
                                ?>
                                <div class="mt-3">
                                    <?php if ($daysUntil <= 7): ?>
                                        <div class="alert alert-warning py-2 mb-0">
                                            <small><strong>Exam in <?php echo $daysUntil; ?> day(s)!</strong></small>
                                        </div>
                                    <?php else: ?>
                                        <small class="text-muted"><?php echo $daysUntil; ?> days remaining</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Past Exams & Results -->
    <?php if (!empty($pastExams)): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-history text-success"></i>
                Exam Results
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Exam Type</th>
                            <th>Date</th>
                            <th>Duration</th>
                            <th>Room</th>
                            <th>Grade</th>
                            <th>Percentage</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pastExams as $exam): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($exam['module_code']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($exam['module_name']); ?></small>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo ucfirst($exam['exam_type'] ?? 'Exam'); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></td>
                            <td><?php echo $exam['duration'] ?? 'N/A'; ?> min</td>
                            <td><?php echo htmlspecialchars($exam['room_name']); ?></td>
                            <td>
                                <?php if ($exam['grade']): ?>
                                    <span class="badge bg-<?php echo getGradeColor($exam['percentage']); ?>">
                                        <?php echo htmlspecialchars($exam['grade']); ?>
                                    </span>
                                    <button class="btn btn-link btn-sm ps-2" onclick="openExamAppeal(<?php echo (int)$exam['id']; ?>, '<?php echo htmlspecialchars($exam['module_code']); ?>')">
                                        <i class="fas fa-flag"></i> Appeal
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($exam['percentage']): ?>
                                    <div class="d-flex align-items-center">
                                        <span class="me-2"><?php echo number_format($exam['percentage'], 1); ?>%</span>
                                        <div class="progress" style="width: 60px; height: 8px;">
                                            <div class="progress-bar bg-<?php echo getGradeColor($exam['percentage']); ?>" 
                                                 style="width: <?php echo $exam['percentage']; ?>%"></div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($exam['grade']): ?>
                                    <span class="badge bg-success">Graded</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- No Exams Message -->
    <?php if (empty($upcomingExams) && empty($pastExams)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No Exams Found</h5>
            <p class="text-muted">No examination schedule is available at the moment. Check back later or contact your academic advisor.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.exam-details i {
    width: 16px;
    margin-right: 8px;
}

.progress {
    background-color: #e9ecef;
}

@media print {
    .btn, .card-header, .filters {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

<!-- Exam Appeal Modal -->
<div class="modal fade" id="examAppealModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Appeal Exam Grade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="examAppealForm" class="needs-validation" novalidate>
                    <?php echo CSRFProtection::field(); ?>
                    <input type="hidden" name="exam_id" id="appeal_exam_id">
                    <div class="mb-3">
                        <label class="form-label">Module</label>
                        <input type="text" id="appeal_module_code" class="form-control" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="appeal_reason" class="form-label">Reason for Appeal <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="appeal_reason" name="reason" rows="4" required placeholder="Provide a clear reason..."></textarea>
                        <div class="invalid-feedback">Please provide your reason.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="submitExamAppeal()">
                    <i class="fas fa-paper-plane me-1"></i>Submit Appeal
                </button>
            </div>
        </div>
    </div>
    </div>

<script>
function openExamAppeal(examId, moduleCode) {
    document.getElementById('appeal_exam_id').value = examId;
    document.getElementById('appeal_module_code').value = moduleCode;
    const modal = new bootstrap.Modal(document.getElementById('examAppealModal'));
    modal.show();
}

function submitExamAppeal() {
    const form = document.getElementById('examAppealForm');
    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
    }
    const formData = new FormData(form);
    formData.append('action', 'submit_exam_appeal');
    fetch('controllers/appealController.php', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': window.csrfToken },
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            StudentPortal?.showToast?.('Appeal submitted', 'success');
            bootstrap.Modal.getInstance(document.getElementById('examAppealModal'))?.hide();
        } else {
            StudentPortal?.showToast?.(data.message || 'Failed to submit appeal', 'error');
        }
    })
    .catch(() => {
        StudentPortal?.showToast?.('Error submitting appeal', 'error');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
