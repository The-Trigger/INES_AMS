<?php
$pageTitle = 'Assignments';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Assignments', 'url' => 'assignments.php']
];
require_once '../includes/header.php';

$roleKey = strtolower($currentUser['role'] ?? '');
$isLecturer = in_array($roleKey, ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'], true);

function resolveAssignmentOwnerColumn(Database $db): ?string {
    foreach (['lecturer_id', 'teacher_id', 'created_by'] as $column) {
        try {
            if (!empty($db->fetchAll("SHOW COLUMNS FROM assignments LIKE ?", [$column]))) {
                return $column;
            }
        } catch (Exception $e) {
            // ignore and continue
        }
    }
    return null;
}

if ($isLecturer) {
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();
    $db = $lecturerSecurity->getDatabase();
    $lecturer = $lecturerSecurity->getCurrentUser();

    $assignmentOwnerColumn = resolveAssignmentOwnerColumn($db);

    $modules = $lecturerSecurity->getAssignedModules(true);
    $classes = $lecturerSecurity->getAssignedClasses(true);
    $classDetailsById = [];
    foreach ($classes as $classRow) {
        $classDetailsById[(int)$classRow['id']] = $classRow;
    }

    $selectedModuleId = isset($_GET['module_id']) ? (int)$_GET['module_id'] : (isset($modules[0]['id']) ? (int)$modules[0]['id'] : 0);
    $assignments = [];
    if ($selectedModuleId) {
        if ($assignmentOwnerColumn) {
            $assignments = $db->fetchAll(
                "SELECT a.*, m.name as module_name, m.code as module_code, m.class_id
                 FROM assignments a
                 JOIN modules m ON a.module_id = m.id
                 WHERE a.module_id = ? AND a.{$assignmentOwnerColumn} = ?
                 ORDER BY a.created_at DESC",
                [$selectedModuleId, $lecturer['id']]
            );
        } else {
            // Fallback: show all assignments for the module (no ownership filtering)
            $assignments = $db->fetchAll(
                "SELECT a.*, m.name as module_name, m.code as module_code, m.class_id
                 FROM assignments a
                 JOIN modules m ON a.module_id = m.id
                 WHERE a.module_id = ?
                 ORDER BY a.created_at DESC",
                [$selectedModuleId]
            );
        }
    }

    $assignmentMeta = [];
    foreach ($assignments as &$assignment) {
        $decoded = json_decode($assignment['description'] ?? '', true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            $decoded = [
                'type' => 'text',
                'instructions' => $assignment['description'] ?? ''
            ];
        }
        $assignment['meta'] = $decoded;

        // Get submission statistics
        $assignmentId = (int)$assignment['id'];
        $classId = (int)$assignment['class_id'];

        // Total students in class
        $totalStudents = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM students WHERE class_id = ?",
            [$classId]
        )['total'];

        // Total submissions
        $totalSubmissions = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM assignment_submissions WHERE assignment_id = ?",
            [$assignmentId]
        )['total'];

        // Graded submissions
        $gradedSubmissions = (int)$db->fetchRow(
            "SELECT COUNT(*) as total FROM assignment_submissions
             WHERE assignment_id = ? AND status = 'graded'",
            [$assignmentId]
        )['total'];

        // Pending submissions
        $pendingSubmissions = $totalSubmissions - $gradedSubmissions;

        // Submission rate
        $submissionRate = $totalStudents > 0 ? round(($totalSubmissions / $totalStudents) * 100, 1) : 0;

        $assignment['stats'] = [
            'total_students' => $totalStudents,
            'total_submissions' => $totalSubmissions,
            'graded_submissions' => $gradedSubmissions,
            'pending_submissions' => $pendingSubmissions,
            'submission_rate' => $submissionRate
        ];

        $assignmentMeta[$assignment['id']] = $assignment;
    }
    unset($assignment);

    $selectedAssignmentId = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : (isset($assignments[0]['id']) ? (int)$assignments[0]['id'] : 0);
    $selectedAssignment = $selectedAssignmentId && isset($assignmentMeta[$selectedAssignmentId]) ? $assignmentMeta[$selectedAssignmentId] : null;

    $submissions = [];
    if ($selectedAssignment) {
        $submissions = $db->fetchAll(
            "SELECT s.*, u.first_name, u.last_name, u.email
             FROM assignment_submissions s
             JOIN users u ON u.id = s.student_id
             WHERE s.assignment_id = ?
             ORDER BY s.submitted_at DESC",
            [$selectedAssignmentId]
        );
    }
} else {
    $db = new Database();
    $scope = getStaffScope();
    $scopeType = $scope['type'] ?? 'limited';

    try {
        if ($scopeType === 'department') {
            $assignments = $db->fetchAll(
                "SELECT a.*, m.name as module_name, CONCAT(u.first_name,' ',u.last_name) as lecturer_name
                 FROM assignments a
                 JOIN modules m ON a.module_id = m.id
                 LEFT JOIN users u ON a.lecturer_id = u.id
                 JOIN classes c ON m.class_id = c.id
                 WHERE c.department_id = ?
                 ORDER BY a.created_at DESC",
                [$scope['id']]
            );
        } else {
            $assignments = $db->fetchAll(
                "SELECT a.*, m.name as module_name, CONCAT(u.first_name,' ',u.last_name) as lecturer_name
                 FROM assignments a
                 JOIN modules m ON a.module_id = m.id
                 LEFT JOIN users u ON a.lecturer_id = u.id
                 ORDER BY a.created_at DESC
                 LIMIT 500"
            );
        }
    } catch (Exception $e) {
        $assignments = [];
    }
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-tasks"></i> Assignments</h3>
    </div>
    <div class="card-content">
        <?php if ($isLecturer): ?>
            <div class="border rounded p-3 mb-3 bg-light">
                <form class="row g-3 align-items-end" method="get">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-success">Module</label>
                        <select name="module_id" class="form-select" onchange="this.form.submit()">
                            <?php foreach ($modules as $module): ?>
                                <option value="<?php echo (int)$module['id']; ?>" <?php echo $selectedModuleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(($module['code'] ?? 'MOD') . ' • ' . ($module['name'] ?? 'Module')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <button type="button" class="btn btn-success" onclick="openCreateAssignment()">
                            <i class="fas fa-plus me-1"></i> New Assignment
                        </button>
                    </div>
                </form>
            </div>

            <?php if (empty($assignments)): ?>
                <div class="empty-state py-5">
                    <i class="fas fa-clipboard"></i>
                    <p>No assignments have been created for this module yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive mb-4">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Due Date</th>
                                <th>Submissions</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $assignment):
                                $meta = $assignment['meta'];
                                $stats = $assignment['stats'];
                                $assignmentJson = htmlspecialchars(json_encode([
                                    'id' => (int)$assignment['id'],
                                    'title' => $assignment['title'],
                                    'module_id' => (int)$assignment['module_id'],
                                    'due_date' => $assignment['due_date'],
                                    'max_marks' => $assignment['max_marks'],
                                    'status' => $assignment['status'],
                                    'meta' => $meta,
                                    'file_path' => $assignment['file_path'] ?? null
                                ]), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($meta['type'] ?? 'text')); ?></td>
                                    <td><?php echo $assignment['due_date'] ? htmlspecialchars(date('Y-m-d', strtotime($assignment['due_date']))) : '<span class="text-muted">—</span>'; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-2" style="min-width: 100px;">
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-success" role="progressbar"
                                                         style="width: <?php echo $stats['submission_rate']; ?>%;"
                                                         aria-valuenow="<?php echo $stats['submission_rate']; ?>"
                                                         aria-valuemin="0" aria-valuemax="100">
                                                    </div>
                                                </div>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo $stats['total_submissions']; ?>/<?php echo $stats['total_students']; ?>
                                                (<?php echo $stats['submission_rate']; ?>%)
                                                <?php if ($stats['pending_submissions'] > 0): ?>
                                                    <br><span class="badge bg-warning text-dark"><?php echo $stats['pending_submissions']; ?> pending</span>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-<?php echo $assignment['status'] === 'open' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars(ucfirst($assignment['status'])); ?></span></td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="assignments.php?module_id=<?php echo (int)$selectedModuleId; ?>&assignment_id=<?php echo (int)$assignment['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-assignment="<?php echo $assignmentJson; ?>" onclick="openEditAssignment(this)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteAssignment(<?php echo (int)$assignment['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($selectedAssignment):
                $meta = $selectedAssignment['meta'];
                $classMeta = $classDetailsById[(int)($selectedAssignment['class_id'] ?? 0)] ?? [];
            ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-file-alt me-2 text-success"></i>
                            <?php echo htmlspecialchars($selectedAssignment['title']); ?>
                            <small class="text-muted ms-2">Module: <?php echo htmlspecialchars($selectedAssignment['module_name'] ?? ''); ?></small>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <strong>Assignment Type</strong>
                                <div><?php echo htmlspecialchars(ucfirst($meta['type'] ?? 'text')); ?></div>
                            </div>
                            <div class="col-md-3">
                                <strong>Due Date</strong>
                                <div><?php echo $selectedAssignment['due_date'] ? htmlspecialchars(date('Y-m-d', strtotime($selectedAssignment['due_date']))) : 'Not set'; ?></div>
                            </div>
                            <div class="col-md-3">
                                <strong>Max Marks</strong>
                                <div><?php echo htmlspecialchars($selectedAssignment['max_marks'] ?? 100); ?></div>
                            </div>
                            <div class="col-md-3">
                                <strong>Class</strong>
                                <div><?php echo htmlspecialchars($classMeta['name'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <strong>Instructions</strong>
                            <div class="border rounded p-3 bg-light">
                                <?php if (($meta['type'] ?? 'text') === 'multiple_choice'): ?>
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($meta['question'] ?? '')); ?></p>
                                    <ul class="mb-0">
                                        <?php foreach ($meta['options'] ?? [] as $index => $option): ?>
                                            <li>
                                                <?php echo htmlspecialchars($option); ?>
                                                <?php if (($meta['answer'] ?? null) == $index): ?>
                                                    <span class="badge bg-success ms-2">Correct</span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($meta['instructions'] ?? 'No instructions provided.')); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($meta['file']) || !empty($selectedAssignment['file_path'])): ?>
                            <div class="mb-3">
                                <strong>Attachment</strong>
                                <div>
                                    <a href="../<?php echo htmlspecialchars($meta['file'] ?? $selectedAssignment['file_path']); ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                                        <i class="fas fa-download me-1"></i>Download
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <strong>Class Leaders</strong>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="border rounded p-3 bg-light">
                                        <div class="fw-semibold">Boy Leader</div>
                                        <div><?php echo htmlspecialchars($classMeta['boy_leader'] ?? ($classMeta['class_leader'] ?? 'Not set')); ?></div>
                                        <?php if (!empty($classMeta['boy_leader_contact'])): ?><small class="text-muted">Phone: <?php echo htmlspecialchars($classMeta['boy_leader_contact']); ?></small><br><?php endif; ?>
                                        <?php if (!empty($classMeta['boy_leader_email'])): ?><small class="text-muted">Email: <a href="mailto:<?php echo htmlspecialchars($classMeta['boy_leader_email']); ?>"><?php echo htmlspecialchars($classMeta['boy_leader_email']); ?></a></small><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="border rounded p-3 bg-light">
                                        <div class="fw-semibold">Girl Leader</div>
                                        <div><?php echo htmlspecialchars($classMeta['girl_leader'] ?? 'Not set'); ?></div>
                                        <?php if (!empty($classMeta['girl_leader_contact'])): ?><small class="text-muted">Phone: <?php echo htmlspecialchars($classMeta['girl_leader_contact']); ?></small><br><?php endif; ?>
                                        <?php if (!empty($classMeta['girl_leader_email'])): ?><small class="text-muted">Email: <a href="mailto:<?php echo htmlspecialchars($classMeta['girl_leader_email']); ?>"><?php echo htmlspecialchars($classMeta['girl_leader_email']); ?></a></small><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-inbox me-2 text-success"></i>Student Submissions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($submissions)): ?>
                            <p class="text-muted mb-0">No submissions yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Status</th>
                                            <th>Submitted</th>
                                            <th>Comment</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($submissions as $submission): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?php echo htmlspecialchars($submission['first_name'] . ' ' . $submission['last_name']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($submission['email'] ?? ''); ?></small>
                                                </td>
                                                <td><span class="badge bg-<?php echo $submission['status'] === 'graded' ? 'success' : ($submission['status'] === 'late' ? 'warning' : 'primary'); ?>"><?php echo htmlspecialchars(ucfirst($submission['status'])); ?></span></td>
                                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($submission['submitted_at']))); ?></td>
                                                <td style="min-width:240px;">
                                                    <form class="submission-comment-form" data-submission-id="<?php echo (int)$submission['id']; ?>">
                                                        <div class="input-group">
                                                            <textarea class="form-control" name="comment" rows="1" placeholder="Add comment..."><?php echo htmlspecialchars($submission['comments'] ?? ''); ?></textarea>
                                                            <button class="btn btn-outline-success" type="submit"><i class="fas fa-save"></i></button>
                                                        </div>
                                                    </form>
                                                </td>
                                                <td>
                                                    <?php if (!empty($submission['file_path'])): ?>
                                                        <a href="../<?php echo htmlspecialchars($submission['file_path']); ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                                            <i class="fas fa-download"></i>
                                                        </a>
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
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Module</th>
                            <th>Lecturer</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assignments)): ?>
                            <tr><td colspan="6" class="text-center text-muted">No assignments available.</td></tr>
                        <?php else: foreach ($assignments as $assignment): ?>
                            <tr>
                                <td><?php echo (int)$assignment['id']; ?></td>
                                <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['module_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($assignment['lecturer_name'] ?? '-'); ?></td>
                                <td><?php echo $assignment['due_date'] ? htmlspecialchars(date('Y-m-d', strtotime($assignment['due_date']))) : '<span class="text-muted">—</span>'; ?></td>
                                <td><span class="badge bg-<?php echo $assignment['status'] === 'open' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars(ucfirst($assignment['status'])); ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isLecturer): ?>
<div class="modal fade" id="assignmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignmentModalTitle">New Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="assignmentForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="assignmentAction" value="create">
                <input type="hidden" name="id" id="assignmentId">
                <input type="hidden" name="question_payload" id="questionPayload">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" id="assignmentTitle" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Module</label>
                            <select class="form-select" name="module_id" id="assignmentModule" required>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo (int)$module['id']; ?>" <?php echo $selectedModuleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(($module['code'] ?? 'MOD') . ' • ' . ($module['name'] ?? 'Module')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="assignment_type" id="assignmentType" required>
                                <option value="text">Text Instructions</option>
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="file">File Upload</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Due Date</label>
                            <input type="date" class="form-control" name="due_date" id="assignmentDueDate">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Max Marks</label>
                            <input type="number" class="form-control" name="max_marks" id="assignmentMaxMarks" value="100" min="0">
                        </div>
                    </div>

                    <div class="mt-3" id="instructionsField">
                        <label class="form-label">Instructions</label>
                        <textarea class="form-control" name="instructions" id="assignmentInstructions" rows="4" placeholder="Enter assignment instructions"></textarea>
                    </div>

                    <div class="mt-3 d-none" id="multipleChoiceFields">
                        <label class="form-label">Multiple Choice Question</label>
                        <input type="text" class="form-control mb-3" id="mcQuestion" placeholder="Enter the question">
                        <div id="mcOptions" class="mb-2"></div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="addMcOption">
                            <i class="fas fa-plus"></i> Add Option
                        </button>
                    </div>

                    <div class="mt-3 d-none" id="fileField">
                        <label class="form-label">Upload File</label>
                        <input type="file" class="form-control" name="assignment_file" id="assignmentFile">
                        <small class="text-muted">Accepted formats: PDF, DOCX, PPTX, ZIP</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save me-1"></i>Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modal management variables
let assignmentModal = null;
const assignmentForm = document.getElementById('assignmentForm');
const assignmentActionInput = document.getElementById('assignmentAction');
const assignmentIdInput = document.getElementById('assignmentId');
const assignmentTitleInput = document.getElementById('assignmentTitle');
const assignmentModuleSelect = document.getElementById('assignmentModule');
const assignmentTypeSelect = document.getElementById('assignmentType');
const assignmentDueDateInput = document.getElementById('assignmentDueDate');
const assignmentMaxMarksInput = document.getElementById('assignmentMaxMarks');
const assignmentInstructionsInput = document.getElementById('assignmentInstructions');
const instructionsField = document.getElementById('instructionsField');
const multipleChoiceFields = document.getElementById('multipleChoiceFields');
const mcQuestionInput = document.getElementById('mcQuestion');
const mcOptionsContainer = document.getElementById('mcOptions');
const addMcOptionBtn = document.getElementById('addMcOption');
const fileField = document.getElementById('fileField');
const assignmentFileInput = document.getElementById('assignmentFile');
const questionPayloadInput = document.getElementById('questionPayload');
const assignmentModalTitle = document.getElementById('assignmentModalTitle');

// Initialize modal when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeModal();
});

function initializeModal() {
    const modalElement = document.getElementById('assignmentModal');
    if (modalElement && typeof bootstrap !== 'undefined') {
        // Dispose of existing modal instance if it exists
        if (assignmentModal) {
            assignmentModal.dispose();
        }

        // Create new modal instance
        assignmentModal = new bootstrap.Modal(modalElement, {
            backdrop: 'static', // Prevent closing by clicking backdrop
            keyboard: true,     // Allow closing with ESC key
            focus: true         // Focus management
        });

        // Handle modal events
        modalElement.addEventListener('hidden.bs.modal', function() {
            // Reset form and clear any lingering state
            resetModalState();
            // Remove any modal-related classes from body
            document.body.classList.remove('modal-open');
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
        });

        modalElement.addEventListener('show.bs.modal', function() {
            // Ensure modal is properly positioned
            setTimeout(() => {
                modalElement.style.display = 'block';
                modalElement.classList.add('show');
            }, 10);
        });
    }
}

function toggleAssignmentTypeFields(type) {
    instructionsField.classList.toggle('d-none', type === 'multiple_choice');
    multipleChoiceFields.classList.toggle('d-none', type !== 'multiple_choice');
    fileField.classList.toggle('d-none', type !== 'file');
}

function resetMultipleChoiceOptions() {
    mcOptionsContainer.innerHTML = '';
    for (let i = 0; i < 4; i++) {
        addMultipleChoiceOption();
    }
}

function addMultipleChoiceOption(value = '', isCorrect = false) {
    const optionIndex = mcOptionsContainer.children.length;
    const wrapper = document.createElement('div');
    wrapper.className = 'input-group mb-2';
    wrapper.innerHTML = `
        <div class="input-group-text">
            <input class="form-check-input mt-0" type="radio" name="mcCorrect" value="${optionIndex}" ${isCorrect ? 'checked' : ''}>
        </div>
        <input type="text" class="form-control" placeholder="Option ${optionIndex + 1}" value="${value.replace(/"/g, '&quot;')}">
        <button type="button" class="btn btn-outline-danger" title="Remove option"><i class="fas fa-times"></i></button>
    `;
    wrapper.querySelector('button').addEventListener('click', () => {
        wrapper.remove();
        renumberMultipleChoiceOptions();
    });
    mcOptionsContainer.appendChild(wrapper);
}

function renumberMultipleChoiceOptions() {
    Array.from(mcOptionsContainer.children).forEach((row, index) => {
        row.querySelector('.form-check-input').value = index;
        row.querySelector('.form-control').placeholder = `Option ${index + 1}`;
    });
}

function collectMultipleChoicePayload() {
    const question = mcQuestionInput.value.trim();
    const options = Array.from(mcOptionsContainer.querySelectorAll('.form-control')).map(input => input.value.trim()).filter(Boolean);
    const correctRadio = mcOptionsContainer.querySelector('.form-check-input:checked');
    const answerIndex = correctRadio ? parseInt(correctRadio.value, 10) : null;
    return JSON.stringify({ question, options, answer: answerIndex });
}

function resetModalState() {
    assignmentModalTitle.textContent = 'New Assignment';
    assignmentActionInput.value = 'create';
    assignmentIdInput.value = '';
    assignmentTitleInput.value = '';
    assignmentModuleSelect.value = '<?php echo (int)$selectedModuleId; ?>';
    assignmentTypeSelect.value = 'text';
    assignmentDueDateInput.value = '';
    assignmentMaxMarksInput.value = '100';
    assignmentInstructionsInput.value = '';
    mcQuestionInput.value = '';
    resetMultipleChoiceOptions();
    assignmentFileInput.value = '';
    toggleAssignmentTypeFields('text');
}

function openCreateAssignment() {
    assignmentModalTitle.textContent = 'New Assignment';
    assignmentActionInput.value = 'create';
    assignmentIdInput.value = '';
    assignmentTitleInput.value = '';
    assignmentModuleSelect.value = '<?php echo (int)$selectedModuleId; ?>';
    assignmentTypeSelect.value = 'text';
    assignmentDueDateInput.value = '';
    assignmentMaxMarksInput.value = '100';
    assignmentInstructionsInput.value = '';
    mcQuestionInput.value = '';
    resetMultipleChoiceOptions();
    assignmentFileInput.value = '';
    toggleAssignmentTypeFields('text');
    assignmentModal.show();
}

function openEditAssignment(button) {
    const data = JSON.parse(button.dataset.assignment);
    assignmentModalTitle.textContent = 'Edit Assignment';
    assignmentActionInput.value = 'update';
    assignmentIdInput.value = data.id;
    assignmentTitleInput.value = data.title || '';
    assignmentModuleSelect.value = data.module_id || '<?php echo (int)$selectedModuleId; ?>';
    assignmentTypeSelect.value = data.meta?.type || 'text';
    assignmentDueDateInput.value = data.due_date || '';
    assignmentMaxMarksInput.value = data.max_marks || '100';
    assignmentInstructionsInput.value = data.meta?.instructions || '';
    mcQuestionInput.value = data.meta?.question || '';
    mcOptionsContainer.innerHTML = '';
    (data.meta?.options || []).forEach((option, index) => addMultipleChoiceOption(option, (data.meta?.answer ?? null) === index));
    if ((data.meta?.options || []).length === 0) {
        resetMultipleChoiceOptions();
    }
    assignmentFileInput.value = '';
    toggleAssignmentTypeFields(assignmentTypeSelect.value);
    assignmentModal.show();
}

function buildFormData() {
    const formData = new FormData(assignmentForm);
    const type = assignmentTypeSelect.value;
    if (type === 'multiple_choice') {
        formData.set('question_payload', collectMultipleChoicePayload());
    }
    return formData;
}

assignmentTypeSelect.addEventListener('change', () => toggleAssignmentTypeFields(assignmentTypeSelect.value));
addMcOptionBtn.addEventListener('click', () => addMultipleChoiceOption());
resetMultipleChoiceOptions();

assignmentForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const formData = buildFormData();
    try {
        const response = await fetch('../api/lecturer_assignments.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to save assignment.');
        }
        // Close modal properly before redirect
        if (assignmentModal) {
            assignmentModal.hide();
        }
        // Small delay to ensure modal closes before redirect
        setTimeout(() => {
            window.location.href = `assignments.php?module_id=${assignmentModuleSelect.value}${assignmentIdInput.value ? `&assignment_id=${assignmentIdInput.value}` : ''}`;
        }, 300);
    } catch (error) {
        alert(error.message);
    }
});

async function deleteAssignment(id) {
    if (!confirm('Delete this assignment?')) {
        return;
    }
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    try {
        const response = await fetch('api/lecturer_assignments.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to delete assignment.');
        }
        window.location.href = `assignments.php?module_id=${<?php echo (int)$selectedModuleId; ?>}`;
    } catch (error) {
        alert(error.message);
    }
}

Array.from(document.querySelectorAll('.submission-comment-form')).forEach(form => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData();
        formData.append('action', 'update_submission_comment');
        formData.append('submission_id', form.dataset.submissionId);
        formData.append('comment', form.querySelector('textarea').value.trim());
        try {
            const response = await fetch('api/lecturer_assignments.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to update comment.');
            }
            const badge = document.createElement('span');
            badge.className = 'badge bg-success ms-2';
            badge.textContent = 'Saved';
            form.querySelector('.btn').appendChild(badge);
            setTimeout(() => badge.remove(), 2000);
        } catch (error) {
            alert(error.message);
        }
    });
});
</script>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>


