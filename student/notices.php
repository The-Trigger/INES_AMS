<?php
/**
 * Student Notices Page
 * Create, view, edit, and manage student notices with custom rich text editor
 */

$pageTitle = 'My Notices';
require_once 'includes/header.php';

// StudentSecurity already initialized in header
$db = $security->getDatabase();
$studentData = $security->getStudentData();
$studentId = $security->getStudentId();
$classId = $security->getClassId();
$departmentId = $security->getDepartmentId();
$currentUser = $security->getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $title = trim($_POST['title'] ?? '');
            $body = $_POST['body'] ?? '';
            $sendTo = $_POST['send_to'] ?? 'my_class';
            $recipients = $_POST['recipients'] ?? [];
            
            if (!empty($title) && !empty($body)) {
                try {
                    $db->query(
                        "INSERT INTO student_notices (title, body, created_by, student_id, class_id, department_id, send_to, recipients, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                        [$title, $body, $currentUser['id'], $studentId, $classId, $departmentId, $sendTo, json_encode($recipients)]
                    );
                    $_SESSION['toast_message'] = 'Notice created successfully!';
                    $_SESSION['toast_type'] = 'success';
                    header('Location: notices.php');
                    exit;
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error creating notice: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                }
            }
        } elseif ($_POST['action'] === 'update') {
            $noticeId = (int)$_POST['notice_id'];
            $title = trim($_POST['title'] ?? '');
            $body = $_POST['body'] ?? '';
            
            // Check if notice exists and belongs to student
            $notice = $db->fetchRow(
                "SELECT *, DATEDIFF(NOW(), created_at) as days_old FROM student_notices WHERE id = ? AND student_id = ?",
                [$noticeId, $studentId]
            );
            
            if ($notice && $notice['days_old'] <= 3) {
                try {
                    $db->query(
                        "UPDATE student_notices SET title = ?, body = ?, updated_at = NOW() WHERE id = ? AND student_id = ?",
                        [$title, $body, $noticeId, $studentId]
                    );
                    $_SESSION['toast_message'] = 'Notice updated successfully!';
                    $_SESSION['toast_type'] = 'success';
                    header('Location: notices.php');
                    exit;
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error updating notice: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                }
            } else {
                $_SESSION['toast_message'] = 'Cannot edit notice older than 3 days!';
                $_SESSION['toast_type'] = 'error';
            }
        } elseif ($_POST['action'] === 'delete') {
            $noticeId = (int)$_POST['notice_id'];
            
            try {
                $db->query(
                    "DELETE FROM student_notices WHERE id = ? AND student_id = ?",
                    [$noticeId, $studentId]
                );
                $_SESSION['toast_message'] = 'Notice deleted successfully!';
                $_SESSION['toast_type'] = 'success';
                header('Location: notices.php');
                exit;
            } catch (Exception $e) {
                $_SESSION['toast_message'] = 'Error deleting notice: ' . $e->getMessage();
                $_SESSION['toast_type'] = 'error';
            }
        }
    }
}

// Get selected notice for editing
$selectedNotice = null;
$canEdit = false;
if (isset($_GET['edit'])) {
    $noticeId = (int)$_GET['edit'];
    $selectedNotice = $db->fetchRow(
        "SELECT *, DATEDIFF(NOW(), created_at) as days_old FROM student_notices WHERE id = ? AND student_id = ?",
        [$noticeId, $studentId]
    );
    
    if ($selectedNotice) {
        $canEdit = $selectedNotice['days_old'] <= 3;
    }
}

// Get all notices created by this student
$myNotices = $db->fetchAll(
    "SELECT *, DATEDIFF(NOW(), created_at) as days_old FROM student_notices 
     WHERE student_id = ? 
     ORDER BY created_at DESC",
    [$studentId]
);

// Get classmates for recipient selection
$classmates = $security->getClassmates(true);

// Get lecturers for recipient selection
$lecturers = $security->getClassLecturers();
?>

<div class="notices-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">My Notices</h2>
                <p class="text-muted mb-0">Create and manage your notices</p>
            </div>
            <div class="col-md-4 text-end">
                <button onclick="window.location.href='notices.php'" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> New Notice
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Sidebar - Recent Notices -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>My Notices</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" style="max-height: 600px; overflow-y: auto;">
                        <?php if (!empty($myNotices)): ?>
                            <?php foreach ($myNotices as $notice): ?>
                                <a href="?edit=<?php echo $notice['id']; ?>"
                                   class="list-group-item list-group-item-action <?php echo isset($_GET['edit']) && $_GET['edit'] == $notice['id'] ? 'active' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars(substr($notice['title'], 0, 30)) . (strlen($notice['title']) > 30 ? '...' : ''); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('M j, Y', strtotime($notice['created_at'])); ?>
                                            </small>
                                        </div>
                                        <?php if ($notice['days_old'] > 3): ?>
                                            <i class="fas fa-lock text-muted ms-2" title="Cannot edit (older than 3 days)"></i>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-3 text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                <p class="mb-0 small">No notices yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content - Notice Editor -->
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2"></i>
                        <?php echo $selectedNotice ? 'Edit Notice' : 'Create New Notice'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($selectedNotice && !$canEdit): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-lock me-2"></i>
                            <strong>Notice Locked:</strong> This notice is older than 3 days and cannot be edited.
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="noticeForm">
                        <input type="hidden" name="action" value="<?php echo $selectedNotice ? 'update' : 'create'; ?>">
                        <?php if ($selectedNotice): ?>
                            <input type="hidden" name="notice_id" value="<?php echo $selectedNotice['id']; ?>">
                        <?php endif; ?>

                        <!-- Title -->
                        <div class="mb-3">
                            <label for="noticeTitle" class="form-label">Notice Title</label>
                            <input type="text" class="form-control" id="noticeTitle" name="title"
                                   value="<?php echo htmlspecialchars($selectedNotice['title'] ?? ''); ?>"
                                   <?php echo ($selectedNotice && !$canEdit) ? 'readonly' : 'required'; ?>>
                        </div>

                        <!-- Send To Options (only for new notices) -->
                        <?php if (!$selectedNotice): ?>
                        <div class="mb-3">
                            <label class="form-label">Send To</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="send_to" id="sendToClass" value="my_class" checked>
                                        <label class="form-check-label" for="sendToClass">
                                            <i class="fas fa-users me-1"></i> My Class
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="send_to" id="sendToClassmates" value="classmates">
                                        <label class="form-check-label" for="sendToClassmates">
                                            <i class="fas fa-user-friends me-1"></i> Specific Classmates
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="send_to" id="sendToLecturers" value="lecturers">
                                        <label class="form-check-label" for="sendToLecturers">
                                            <i class="fas fa-chalkboard-teacher me-1"></i> Lecturers
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="send_to" id="sendToDepartment" value="department">
                                        <label class="form-check-label" for="sendToDepartment">
                                            <i class="fas fa-building me-1"></i> Department
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recipient Selection (shown based on send_to choice) -->
                        <div class="mb-3" id="classmatesSelection" style="display: none;">
                            <label class="form-label">Select Classmates</label>
                            <select class="form-select" name="recipients[]" multiple size="5">
                                <?php foreach ($classmates as $classmate): ?>
                                    <option value="<?php echo $classmate['id']; ?>">
                                        <?php echo htmlspecialchars($classmate['first_name'] . ' ' . $classmate['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3" id="lecturersSelection" style="display: none;">
                            <label class="form-label">Select Lecturers</label>
                            <select class="form-select" name="recipients[]" multiple size="5">
                                <?php foreach ($lecturers as $lecturer): ?>
                                    <option value="<?php echo $lecturer['id']; ?>">
                                        <?php echo htmlspecialchars($lecturer['lecturer_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Rich Text Editor -->
                        <div class="mb-3">
                            <label class="form-label">Notice Content</label>

                            <!-- Custom Rich Editor Toolbar -->
                            <div class="btn-toolbar mb-2 border-bottom pb-2" id="richEditorToolbar" role="toolbar">
                                <div class="btn-group me-2" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="bold" title="Bold">
                                        <i class="fas fa-bold"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="italic" title="Italic">
                                        <i class="fas fa-italic"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="underline" title="Underline">
                                        <i class="fas fa-underline"></i>
                                    </button>
                                </div>
                                <div class="btn-group me-2" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="insertUnorderedList" title="Bullet List">
                                        <i class="fas fa-list-ul"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="insertOrderedList" title="Numbered List">
                                        <i class="fas fa-list-ol"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Contenteditable Editor -->
                            <div id="richEditor" class="form-control" contenteditable="<?php echo ($selectedNotice && !$canEdit) ? 'false' : 'true'; ?>"
                                 style="min-height: 300px; max-height: 500px; overflow-y: auto;">
                                <?php echo $selectedNotice['body'] ?? ''; ?>
                            </div>

                            <!-- Hidden input to store HTML content -->
                            <input type="hidden" name="body" id="noticeBody">
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-between">
                            <div>
                                <?php if ($selectedNotice && $canEdit): ?>
                                    <button type="button" class="btn btn-danger" onclick="deleteNotice(<?php echo $selectedNotice['id']; ?>)">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div>
                                <a href="notices.php" class="btn btn-secondary me-2">
                                    <i class="fas fa-times me-1"></i> Cancel
                                </a>
                                <?php if (!$selectedNotice || $canEdit): ?>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save me-1"></i> <?php echo $selectedNotice ? 'Update' : 'Create'; ?> Notice
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
#richEditor {
    background-color: #fff;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    padding: 0.75rem;
}

#richEditor:focus {
    outline: none;
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

#richEditor[contenteditable="false"] {
    background-color: #e9ecef;
    cursor: not-allowed;
}

#richEditorToolbar button {
    transition: all 0.2s;
}

#richEditorToolbar button:hover {
    background-color: #0d6efd;
    color: white;
    border-color: #0d6efd;
}

.list-group-item.active {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

.list-group-item.active h6,
.list-group-item.active small {
    color: white !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const richEditor = document.getElementById('richEditor');
    const noticeBody = document.getElementById('noticeBody');
    const noticeForm = document.getElementById('noticeForm');

    // Rich Editor Toolbar Buttons
    document.querySelectorAll('#richEditorToolbar button[data-command]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const command = this.getAttribute('data-command');
            document.execCommand(command, false, null);
            richEditor.focus();
        });
    });

    // Send To Radio Buttons
    const sendToRadios = document.querySelectorAll('input[name="send_to"]');
    const classmatesSelection = document.getElementById('classmatesSelection');
    const lecturersSelection = document.getElementById('lecturersSelection');

    sendToRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            classmatesSelection.style.display = 'none';
            lecturersSelection.style.display = 'none';

            if (this.value === 'classmates') {
                classmatesSelection.style.display = 'block';
            } else if (this.value === 'lecturers') {
                lecturersSelection.style.display = 'block';
            }
        });
    });

    // Form Submission - Copy editor content to hidden input
    noticeForm.addEventListener('submit', function(e) {
        noticeBody.value = richEditor.innerHTML;

        // Validate content
        if (richEditor.textContent.trim() === '') {
            e.preventDefault();
            alert('Please enter notice content');
            return false;
        }
    });
});

function deleteNotice(noticeId) {
    if (confirm('Are you sure you want to delete this notice? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="notice_id" value="${noticeId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>

