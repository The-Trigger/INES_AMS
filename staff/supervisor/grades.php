<?php
$pageTitle = 'Grades';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Grades', 'url' => 'grades.php']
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
            // ignore
        }
    }
    return null;
}

function resolveGradeOwnerColumn(Database $db): ?string {
    foreach (['graded_by', 'lecturer_id', 'teacher_id'] as $column) {
        try {
            if (!empty($db->fetchAll("SHOW COLUMNS FROM grades LIKE ?", [$column]))) {
                return $column;
            }
        } catch (Exception $e) {
            // ignore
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
    $gradeOwnerColumn = resolveGradeOwnerColumn($db);

    $modules = $lecturerSecurity->getAssignedModules(true);
    $classes = $lecturerSecurity->getAssignedClasses(true);
    $classById = [];
    foreach ($classes as $classRow) {
        $classById[(int)$classRow['id']] = $classRow;
    }

    $selectedModuleId = isset($_GET['module_id']) ? (int)$_GET['module_id'] : (isset($modules[0]['id']) ? (int)$modules[0]['id'] : 0);
    $assignments = [];
    if ($selectedModuleId) {
        if ($assignmentOwnerColumn) {
            $assignments = $db->fetchAll(
                "SELECT a.*, m.name as module_name, m.class_id
                 FROM assignments a
                 JOIN modules m ON m.id = a.module_id
                 WHERE a.module_id = ? AND a.{$assignmentOwnerColumn} = ?
                 ORDER BY a.created_at DESC",
                [$selectedModuleId, $lecturer['id']]
            );
        } else {
            // Fallback: show all assignments for the module (no ownership filtering)
            $assignments = $db->fetchAll(
                "SELECT a.*, m.name as module_name, m.class_id
                 FROM assignments a
                 JOIN modules m ON m.id = a.module_id
                 WHERE a.module_id = ?
                 ORDER BY a.created_at DESC",
                [$selectedModuleId]
            );
        }
    }

    $selectedAssignmentId = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : (isset($assignments[0]['id']) ? (int)$assignments[0]['id'] : 0);
    $selectedAssignment = null;
    foreach ($assignments as $assignment) {
        if ((int)$assignment['id'] === $selectedAssignmentId) {
            $selectedAssignment = $assignment;
            break;
        }
    }

    $students = [];
    $existingGrades = [];
    if ($selectedAssignment) {
        $classId = (int)($selectedAssignment['class_id'] ?? 0);
        if ($classId) {
            $students = $db->fetchAll(
                "SELECT u.id, u.first_name, u.last_name, u.email
                 FROM users u
                 JOIN students s ON s.user_id = u.id
                 WHERE s.class_id = ? AND u.role = 'student'
                 ORDER BY u.first_name, u.last_name",
                [$classId]
            );
        }

        if ($gradeOwnerColumn) {
            $existing = $db->fetchAll(
                "SELECT g.*, u.first_name, u.last_name
                 FROM grades g
                 JOIN users u ON u.id = g.student_id
                 WHERE g.assignment_id = ? AND g.{$gradeOwnerColumn} = ?",
                [$selectedAssignmentId, $lecturer['id']]
            );
        } else {
            // Fallback: show all grades for the assignment (no ownership filtering)
            $existing = $db->fetchAll(
                "SELECT g.*, u.first_name, u.last_name
                 FROM grades g
                 JOIN users u ON u.id = g.student_id
                 WHERE g.assignment_id = ?",
                [$selectedAssignmentId]
            );
        }
        foreach ($existing as $grade) {
            $existingGrades[(int)$grade['student_id']] = $grade;
        }
    }
} else {
    $db = new Database();
    $grades = $db->fetchAll(
        "SELECT g.*, a.title as assignment_title, u.first_name as student_first, u.last_name as student_last
         FROM grades g
         LEFT JOIN assignments a ON a.id = g.assignment_id
         LEFT JOIN users u ON u.id = g.student_id
         ORDER BY g.created_at DESC
         LIMIT 500"
    );
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-chart-line"></i> Grades</h3>
    </div>
    <div class="card-content">
        <?php if ($isLecturer): ?>
            <div class="border rounded p-3 mb-3 bg-light">
                <form class="row g-3 align-items-end" method="get">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold text-success">Module</label>
                        <select name="module_id" class="form-select" onchange="this.form.submit()">
                            <?php foreach ($modules as $module): ?>
                                <option value="<?php echo (int)$module['id']; ?>" <?php echo $selectedModuleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(($module['code'] ?? 'MOD') . ' • ' . ($module['name'] ?? 'Module')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold text-success">Assignment</label>
                        <select name="assignment_id" class="form-select" onchange="this.form.submit()">
                            <?php foreach ($assignments as $assignment): ?>
                                <option value="<?php echo (int)$assignment['id']; ?>" <?php echo $selectedAssignmentId === (int)$assignment['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($assignment['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 text-md-end">
                        <?php if ($selectedAssignment): ?>
                            <span class="badge bg-info">Class: <?php echo htmlspecialchars($classById[$selectedAssignment['class_id']]['name'] ?? 'N/A'); ?></span>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if (!$selectedAssignment): ?>
                <div class="empty-state py-5">
                    <i class="fas fa-clipboard-check"></i>
                    <p>Select a module and assignment to enter grades.</p>
                </div>
            <?php elseif (empty($students)): ?>
                <div class="empty-state py-5">
                    <i class="fas fa-user-graduate"></i>
                    <p>No students found for the linked class.</p>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-pen me-2 text-success"></i>Enter Grades for <?php echo htmlspecialchars($selectedAssignment['title']); ?></h5>
                    </div>
                    <div class="card-body">
                        <form id="gradeForm" class="table-responsive">
                            <input type="hidden" name="assignment_id" value="<?php echo (int)$selectedAssignmentId; ?>">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Email</th>
                                        <th>Score</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student):
                                        $gradeEntry = $existingGrades[(int)$student['id']] ?? null;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['email'] ?? ''); ?></td>
                                            <td style="max-width:120px;">
                                                <input type="number" class="form-control form-control-sm" name="grades[<?php echo (int)$student['id']; ?>][score]" min="0" step="0.01" value="<?php echo htmlspecialchars($gradeEntry['grade'] ?? ''); ?>">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm" name="grades[<?php echo (int)$student['id']; ?>][remarks]" value="<?php echo htmlspecialchars($gradeEntry['feedback'] ?? ''); ?>">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="text-end mt-3">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i>Submit Grades
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-list me-2 text-success"></i>Existing Grades</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($existingGrades)): ?>
                            <p class="text-muted mb-0">No grades recorded yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Score</th>
                                            <th>Feedback</th>
                                            <th>Graded At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($existingGrades as $grade): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(($grade['first_name'] ?? '') . ' ' . ($grade['last_name'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars($grade['grade']); ?> / <?php echo htmlspecialchars($grade['max_grade']); ?></td>
                                                <td><?php echo htmlspecialchars($grade['feedback'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($grade['graded_at'] ?? $grade['created_at']))); ?></td>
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
                            <th>Assignment</th>
                            <th>Student</th>
                            <th>Grade</th>
                            <th>Feedback</th>
                            <th>Graded At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($grades)): ?>
                            <tr><td colspan="6" class="text-center text-muted">No grades available.</td></tr>
                        <?php else: foreach ($grades as $grade): ?>
                            <tr>
                                <td><?php echo (int)$grade['id']; ?></td>
                                <td><?php echo htmlspecialchars($grade['assignment_title'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars(($grade['student_first'] ?? '') . ' ' . ($grade['student_last'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($grade['grade']); ?> / <?php echo htmlspecialchars($grade['max_grade']); ?></td>
                                <td><?php echo htmlspecialchars($grade['feedback'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($grade['graded_at'] ?? $grade['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isLecturer && $selectedAssignment): ?>
<script>
const gradeForm = document.getElementById('gradeForm');
if (gradeForm) {
    gradeForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(gradeForm);
        formData.append('action', 'submit');
        try {
            const response = await fetch('api/lecturer_grades.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to submit grades.');
            }
            window.location.reload();
        } catch (error) {
            alert(error.message);
        }
    });
}
</script>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>


