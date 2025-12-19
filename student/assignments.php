<?php
/**
 * Student Assignments Page
 * View, submit, and track assignments
 */

$pageTitle = 'My Assignments';
require_once 'includes/header.php';

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $security->validateCSRF();
    
    $assignmentId = (int)$_POST['assignment_id'];
    $comments = sanitize($_POST['comments'] ?? '');
    
    // Verify student can access this assignment
    if (!canAccessStudentResource('assignment', $assignmentId)) {
        setFlashMessage('Access denied to this assignment.', 'error');
        redirect('assignments.php');
    }
    
    // Handle file upload
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile($_FILES['submission_file'], '../uploads/assignments/');
        if ($uploadResult) {
            // Save submission to database
            $submissionData = [
                'assignment_id' => $assignmentId,
                'student_id' => $currentUser['id'],
                'file_path' => $uploadResult,
                'comments' => $comments,
                'submitted_at' => date('Y-m-d H:i:s'),
                'status' => 'submitted'
            ];
            
            $result = $security->getDatabase()->insert('assignment_submissions', $submissionData);
            
            if ($result) {
                $security->logActivity('assignment_submitted', ['assignment_id' => $assignmentId]);
                setFlashMessage('Assignment submitted successfully!', 'success');
            } else {
                setFlashMessage('Failed to submit assignment. Please try again.', 'error');
            }
        } else {
            setFlashMessage('Failed to upload file. Please check file size and format.', 'error');
        }
    } else {
        setFlashMessage('Please select a file to submit.', 'error');
    }
    
    redirect('assignments.php');
}

// Get filter parameters
$moduleFilter = $_GET['module_id'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Build query conditions
$whereConditions = ["cm.class_id = ?"];
$params = [$studentData['class_id']];

if ($moduleFilter) {
    $whereConditions[] = "a.module_id = ?";
    $params[] = $moduleFilter;
}

if ($statusFilter) {
    switch ($statusFilter) {
        case 'pending':
            $whereConditions[] = "s.id IS NULL AND a.due_date >= NOW()";
            break;
        case 'submitted':
            $whereConditions[] = "s.id IS NOT NULL";
            break;
        case 'overdue':
            $whereConditions[] = "s.id IS NULL AND a.due_date < NOW()";
            break;
        case 'graded':
            $whereConditions[] = "g.id IS NOT NULL";
            break;
    }
}

$whereClause = implode(' AND ', $whereConditions);

// Get assignments
$assignments = $security->getDatabase()->fetchAll(
    "SELECT a.*, m.name as module_name, m.code as module_code,
            s.id as submission_id, s.submitted_at, s.file_path as submission_file, s.comments as submission_comments,
            g.grade, g.feedback, g.graded_at,
            CASE 
                WHEN g.id IS NOT NULL THEN 'graded'
                WHEN s.id IS NOT NULL THEN 'submitted'
                WHEN a.due_date < NOW() THEN 'overdue'
                ELSE 'pending'
            END as status
     FROM assignments a
     JOIN modules m ON a.module_id = m.id
     JOIN class_modules cm ON m.id = cm.module_id
     LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = ?
     LEFT JOIN grades g ON g.assignment_id = a.id AND g.student_id = ?
     WHERE $whereClause
     ORDER BY a.due_date ASC",
    array_merge([$currentUser['id'], $currentUser['id']], $params)
);

// Get modules for filter dropdown
$modules = $security->getDatabase()->fetchAll(
    "SELECT m.id, m.name, m.code 
     FROM modules m
     JOIN class_modules cm ON m.id = cm.module_id
     WHERE cm.class_id = ? 
     ORDER BY m.name",
    [$studentData['class_id']]
);

// Get assignment details if viewing specific assignment
$viewingAssignment = null;
if (isset($_GET['id'])) {
    $assignmentId = (int)$_GET['id'];
    if (canAccessStudentResource('assignment', $assignmentId)) {
        $viewingAssignment = array_filter($assignments, function($a) use ($assignmentId) {
            return $a['id'] == $assignmentId;
        });
        $viewingAssignment = reset($viewingAssignment);
    }
}
?>

<div class="assignments-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="mb-2">My Assignments</h2>
                <p class="text-muted mb-0">Track and submit your assignments</p>
            </div>
        </div>
    </div>

    <!-- Assignment Statistics Cards -->
    <div class="row mb-4">
        <?php
        $pendingCount = count(array_filter($assignments, fn($a) => $a['status'] === 'pending'));
        $submittedCount = count(array_filter($assignments, fn($a) => $a['status'] === 'submitted'));
        $overdueCount = count(array_filter($assignments, fn($a) => $a['status'] === 'overdue'));
        $gradedCount = count(array_filter($assignments, fn($a) => $a['status'] === 'graded'));
        ?>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $pendingCount; ?></h3>
                    <p class="stat-label">Pending</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $submittedCount; ?></h3>
                    <p class="stat-label">Submitted</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-danger">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $overdueCount; ?></h3>
                    <p class="stat-label">Overdue</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $gradedCount; ?></h3>
                    <p class="stat-label">Graded</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-filter text-primary me-2"></i>
                Filter Assignments
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="module_id" class="form-label">Filter by Module</label>
                    <select class="form-select" id="module_id" name="module_id">
                        <option value="">All Modules</option>
                        <?php foreach ($modules as $module): ?>
                            <option value="<?php echo $module['id']; ?>" <?php echo $moduleFilter == $module['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($module['name'] . ' (' . $module['code'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Filter by Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="submitted" <?php echo $statusFilter === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                        <option value="overdue" <?php echo $statusFilter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        <option value="graded" <?php echo $statusFilter === 'graded' ? 'selected' : ''; ?>>Graded</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-1"></i>Filter
                        </button>
                        <a href="assignments.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($assignments)): ?>
        <!-- No Assignments -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-tasks fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Assignments Found</h4>
                <p class="text-muted">No assignments match your current filters.</p>
            </div>
        </div>
    <?php else: ?>
        <!-- Assignments List -->
        <div class="assignments-list">
            <?php foreach ($assignments as $assignment): ?>
                <div class="assignment-card <?php echo $assignment['status']; ?>">
                    <div class="assignment-header">
                        <div class="assignment-info">
                            <h5 class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></h5>
                            <div class="assignment-module">
                                <i class="fas fa-book me-1"></i>
                                <?php echo htmlspecialchars($assignment['module_name'] . ' (' . $assignment['module_code'] . ')'); ?>
                            </div>
                        </div>
                        <span class="assignment-status status-<?php echo $assignment['status']; ?>">
                            <?php echo ucfirst($assignment['status']); ?>
                        </span>
                    </div>
                    
                    <div class="assignment-meta">
                        <div class="meta-item">
                            <i class="fas fa-calendar-alt text-primary"></i>
                            <span>Due: <?php echo formatDate($assignment['due_date'], 'M j, Y g:i A'); ?></span>
                        </div>
                        <?php if ($assignment['grade']): ?>
                            <div class="meta-item">
                                <i class="fas fa-star text-warning"></i>
                                <span>Grade: <?php echo $assignment['grade']; ?>%</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($assignment['submitted_at']): ?>
                            <div class="meta-item">
                                <i class="fas fa-check text-success"></i>
                                <span>Submitted: <?php echo formatDate($assignment['submitted_at'], 'M j, Y g:i A'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="assignment-description">
                        <p><?php echo htmlspecialchars(substr($assignment['description'], 0, 200)) . '...'; ?></p>
                    </div>
                    
                    <div class="assignment-actions">
                        <a href="?id=<?php echo $assignment['id']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye me-1"></i>View Details
                        </a>
                        
                        <?php if ($assignment['status'] === 'pending' || $assignment['status'] === 'overdue'): ?>
                            <!-- Only show submit button if not yet submitted -->
                            <?php if (!$assignment['submission_id']): ?>
                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#submitModal<?php echo $assignment['id']; ?>">
                                    <i class="fas fa-upload me-1"></i>Submit
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($assignment['submission_id']): ?>
                            <!-- After submission: View only, no edit/delete -->
                            <a href="../uploads/assignments/<?php echo htmlspecialchars($assignment['submission_file']); ?>" 
                               class="btn btn-outline-success btn-sm" target="_blank" title="View your submitted file">
                                <i class="fas fa-file-check me-1"></i>View Submission
                            </a>
                            <span class="badge bg-success ms-2">
                                <i class="fas fa-check-circle me-1"></i>Submitted
                            </span>
                        <?php endif; ?>
                        
                        <?php if ($assignment['file_path']): ?>
                            <a href="../uploads/assignments/<?php echo htmlspecialchars($assignment['file_path']); ?>" 
                               class="btn btn-outline-secondary btn-sm" target="_blank">
                                <i class="fas fa-file-download me-1"></i>Download Brief
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($assignment['grade']): ?>
                            <button type="button" class="btn btn-outline-warning btn-sm" onclick="openAssignmentAppeal(<?php echo (int)$assignment['id']; ?>, '<?php echo htmlspecialchars($assignment['module_code']); ?>')">
                                <i class="fas fa-flag me-1"></i> Appeal Grade
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Submission Modal -->
                <?php if ($assignment['status'] === 'pending'): ?>
                    <div class="modal fade" id="submitModal<?php echo $assignment['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Submit Assignment</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" enctype="multipart/form-data">
                                    <?php echo CSRFProtection::field(); ?>
                                    <input type="hidden" name="assignment_id" value="<?php echo $assignment['id']; ?>">
                                    <input type="hidden" name="submit_assignment" value="1">
                                    
                                    <div class="modal-body">
                                        <div class="assignment-info mb-3">
                                            <h6><?php echo htmlspecialchars($assignment['title']); ?></h6>
                                            <p class="text-muted"><?php echo htmlspecialchars($assignment['module_name']); ?></p>
                                            <p><strong>Due:</strong> <?php echo formatDate($assignment['due_date'], 'M j, Y g:i A'); ?></p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="submission_file<?php echo $assignment['id']; ?>" class="form-label">
                                                Upload File <span class="text-danger">*</span>
                                            </label>
                                            <input type="file" class="form-control" id="submission_file<?php echo $assignment['id']; ?>" 
                                                   name="submission_file" required>
                                            <div class="form-text">
                                                Supported formats: PDF, DOC, DOCX, ZIP. Max size: 10MB
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="comments<?php echo $assignment['id']; ?>" class="form-label">Comments (Optional)</label>
                                            <textarea class="form-control" id="comments<?php echo $assignment['id']; ?>" 
                                                      name="comments" rows="3" placeholder="Add any comments about your submission..."></textarea>
                                        </div>
                                    </div>
                                    
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-upload me-1"></i>Submit Assignment
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <!-- Assignment Details Modal -->
    <?php if ($viewingAssignment): ?>
        <div class="modal fade show" id="assignmentDetailsModal" tabindex="-1" style="display: block;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo htmlspecialchars($viewingAssignment['title']); ?></h5>
                        <a href="assignments.php" class="btn-close"></a>
                    </div>
                    <div class="modal-body">
                        <div class="assignment-details">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Module:</strong> <?php echo htmlspecialchars($viewingAssignment['module_name']); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Due Date:</strong> <?php echo formatDate($viewingAssignment['due_date'], 'M j, Y g:i A'); ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Description:</strong>
                                <p class="mt-2"><?php echo nl2br(htmlspecialchars($viewingAssignment['description'])); ?></p>
                            </div>
                            
                            <?php if ($viewingAssignment['submission_id']): ?>
                                <div class="submission-details mt-4">
                                    <h6 class="mb-3">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        Your Submission (View Only)
                                    </h6>
                                    <div class="card border-success">
                                        <div class="card-body">
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <p class="mb-2">
                                                        <strong><i class="fas fa-calendar text-primary me-2"></i>Submitted:</strong> 
                                                        <?php echo formatDate($viewingAssignment['submitted_at'], 'M j, Y g:i A'); ?>
                                                    </p>
                                                    <?php if ($viewingAssignment['submission_file']): ?>
                                                        <p class="mb-2">
                                                            <strong><i class="fas fa-file text-info me-2"></i>File:</strong>
                                                            <a href="../uploads/assignments/<?php echo htmlspecialchars($viewingAssignment['submission_file']); ?>" 
                                                               target="_blank" class="text-decoration-none">
                                                                <i class="fas fa-download me-1"></i>Download Submission
                                                            </a>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <?php if ($viewingAssignment['submission_comments']): ?>
                                                        <p class="mb-2">
                                                            <strong><i class="fas fa-comment text-warning me-2"></i>Your Comments:</strong>
                                                        </p>
                                                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($viewingAssignment['submission_comments'])); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <?php if ($viewingAssignment['grade']): ?>
                                                <div class="alert alert-success mb-0">
                                                    <div class="row align-items-center">
                                                        <div class="col-md-6">
                                                            <h6 class="mb-2">
                                                                <i class="fas fa-star text-warning me-2"></i>
                                                                Grade Received
                                                            </h6>
                                                            <div class="grade-display">
                                                                <span class="grade-value"><?php echo $viewingAssignment['grade']; ?>%</span>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <?php if ($viewingAssignment['feedback']): ?>
                                                                <h6 class="mb-2">
                                                                    <i class="fas fa-comments text-primary me-2"></i>
                                                                    Lecturer Feedback
                                                                </h6>
                                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($viewingAssignment['feedback'])); ?></p>
                                                            <?php else: ?>
                                                                <p class="text-muted mb-0">No feedback provided yet.</p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-info mb-0">
                                                    <i class="fas fa-clock me-2"></i>
                                                    Your submission is being reviewed. Grade and feedback will be available soon.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="assignments.php" class="btn btn-secondary">Close</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    <?php endif; ?>
    <!-- Assignment Appeal Modal -->
    <div class="modal fade" id="assignmentAppealModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Appeal Assignment Grade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="assignmentAppealForm" class="needs-validation" novalidate>
                        <?php echo CSRFProtection::field(); ?>
                        <input type="hidden" name="assignment_id" id="appeal_assignment_id">
                        <div class="mb-3">
                            <label class="form-label">Module</label>
                            <input type="text" id="appeal_assignment_module" class="form-control" disabled>
                        </div>
                        <div class="mb-3">
                            <label for="assignment_appeal_reason" class="form-label">Reason for Appeal <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="assignment_appeal_reason" name="reason" rows="4" required placeholder="Provide a clear reason..."></textarea>
                            <div class="invalid-feedback">Please provide your reason.</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitAssignmentAppeal()">
                        <i class="fas fa-paper-plane me-1"></i>Submit Appeal
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function openAssignmentAppeal(assignmentId, moduleCode) {
    document.getElementById('appeal_assignment_id').value = assignmentId;
    document.getElementById('appeal_assignment_module').value = moduleCode;
    const modal = new bootstrap.Modal(document.getElementById('assignmentAppealModal'));
    modal.show();
}

function submitAssignmentAppeal() {
    const form = document.getElementById('assignmentAppealForm');
    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
    }
    const formData = new FormData(form);
    formData.append('action', 'submit_assignment_appeal');
    fetch('controllers/appealController.php', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': window.csrfToken },
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            StudentPortal?.showToast?.('Appeal submitted', 'success');
            bootstrap.Modal.getInstance(document.getElementById('assignmentAppealModal'))?.hide();
        } else {
            StudentPortal?.showToast?.(data.message || 'Failed to submit appeal', 'error');
        }
    })
    .catch(() => {
        StudentPortal?.showToast?.('Error submitting appeal', 'error');
    });
}
</script>

<style>
.assignment-stats {
    display: flex;
    gap: 2rem;
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
}

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
}

.assignment-card {
    border: 1px solid #e9ecef;
    border-radius: 10px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.assignment-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.assignment-card.pending { border-left-color: var(--yellow-accent); }
.assignment-card.submitted { border-left-color: var(--primary-color); }
.assignment-card.graded { border-left-color: var(--success-color); }
.assignment-card.overdue { border-left-color: var(--danger-color); }

.grade-display {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.grade-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--success-color);
}

.assignment-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.assignment-title {
    margin: 0 0 0.5rem 0;
    font-weight: 600;
    color: var(--student-dark);
}

.assignment-module {
    color: #6c757d;
    font-size: 0.9rem;
}

.assignment-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-bottom: 1rem;
    font-size: 0.9rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.assignment-description {
    margin-bottom: 1rem;
    color: #495057;
}

.assignment-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

@media (max-width: 768px) {
    .assignment-stats {
        gap: 1rem;
    }
    
    .assignment-header {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .assignment-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .assignment-actions {
        justify-content: center;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
