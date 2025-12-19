<?php
require_once '../../config/config.php';
require_once '../../includes/file-upload.php';

header('Content-Type: application/json');

$security = new LecturerSecurity();
$security->validateAccess();
$db = $security->getDatabase();
$lecturer = $security->getCurrentUser();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

function resolveColumn(Database $db, string $table, array $candidates): ?string {
    foreach ($candidates as $column) {
        try {
            $exists = $db->fetchAll("SHOW COLUMNS FROM {$table} LIKE ?", [$column]);
            if (!empty($exists)) {
                return $column;
            }
        } catch (Exception $e) {
            // ignore
        }
    }
    return null;
}

$assignmentOwnerColumn = resolveColumn($db, 'assignments', ['lecturer_id', 'teacher_id', 'created_by']);
if (!$assignmentOwnerColumn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Assignment owner column not found.']);
    exit;
}

try {
    switch ($action) {
        case 'create':
            $title = sanitize($_POST['title'] ?? '');
            $moduleId = (int)($_POST['module_id'] ?? 0);
            $dueDate = $_POST['due_date'] ?? null;
            $maxMarks = (int)($_POST['max_marks'] ?? 100);
            $assignmentType = sanitize(strtolower($_POST['assignment_type'] ?? 'text'));
            $instructions = trim($_POST['instructions'] ?? '');
            $questionPayload = $_POST['question_payload'] ?? '';

            if ($title === '' || $moduleId <= 0) {
                throw new Exception('Title and module are required.');
            }
            if (!$security->canAccess('module', $moduleId)) {
                throw new Exception('Module not accessible.');
            }

            $moduleRow = $db->fetchRow("SELECT class_id FROM modules WHERE id = ?", [$moduleId]);
            if (!$moduleRow) {
                throw new Exception('Module not found.');
            }

            $meta = [
                'type' => $assignmentType,
                'instructions' => $instructions,
            ];

            if ($assignmentType === 'multiple_choice') {
                $payload = json_decode($questionPayload, true);
                if (json_last_error() !== JSON_ERROR_NONE || empty($payload['question']) || empty($payload['options'])) {
                    throw new Exception('Invalid multiple choice payload.');
                }
                $meta['question'] = sanitize($payload['question']);
                $meta['options'] = array_map('sanitize', $payload['options']);
                $meta['answer'] = $payload['answer'] ?? null;
            }

            $filePath = null;
            if ($assignmentType === 'file' && !empty($_FILES['assignment_file']['name'])) {
                $upload = handleFileUpload('assignment_file', 'documents/assignments');
                if (!$upload['success']) {
                    throw new Exception($upload['error'] ?? 'File upload failed');
                }
                $filePath = $upload['path'];
                $meta['file'] = $filePath;
            }

            $data = [
                'title' => $title,
                'module_id' => $moduleId,
                $assignmentOwnerColumn => $lecturer['id'],
                'due_date' => $dueDate,
                'max_marks' => $maxMarks,
                'status' => 'open',
                'description' => json_encode($meta),
                'created_at' => date('Y-m-d H:i:s'),
                'class_id' => $moduleRow['class_id'] ?? null,
                'file_path' => $filePath,
            ];

            $assignmentId = $db->insert('assignments', $data);
            echo json_encode(['success' => true, 'id' => $assignmentId]);
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid assignment id.');
            }

            $assignment = $db->fetchRow(
                "SELECT * FROM assignments WHERE id = ? AND {$assignmentOwnerColumn} = ?",
                [$id, $lecturer['id']]
            );
            if (!$assignment) {
                throw new Exception('Assignment not found.');
            }

            $assignmentType = strtolower($_POST['assignment_type'] ?? ($assignment['description'] ? (json_decode($assignment['description'], true)['type'] ?? 'text') : 'text'));
            $instructions = trim($_POST['instructions'] ?? '');
            $questionPayload = $_POST['question_payload'] ?? '';
            $maxMarks = isset($_POST['max_marks']) ? (int)$_POST['max_marks'] : (int)($assignment['max_marks'] ?? 100);
            $dueDate = $_POST['due_date'] ?? $assignment['due_date'];
            $title = sanitize($_POST['title'] ?? $assignment['title']);
            $status = $_POST['status'] ?? $assignment['status'];

            $meta = [
                'type' => $assignmentType,
                'instructions' => $instructions,
            ];

            if ($assignmentType === 'multiple_choice') {
                $payload = json_decode($questionPayload ?: ($assignment['description'] ?? ''), true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $payload = [];
                }
                if (!empty($payload['question']) && !empty($payload['options'])) {
                    $meta['question'] = sanitize($payload['question']);
                    $meta['options'] = array_map('sanitize', $payload['options']);
                    $meta['answer'] = $payload['answer'] ?? null;
                }
            }

            $filePath = $assignment['file_path'] ?? null;
            if (!empty($_FILES['assignment_file']['name'])) {
                $upload = handleFileUpload('assignment_file', 'documents/assignments');
                if (!$upload['success']) {
                    throw new Exception($upload['error'] ?? 'File upload failed');
                }
                $filePath = $upload['path'];
                $meta['file'] = $filePath;
            } elseif ($filePath) {
                $meta['file'] = $filePath;
            }

            $updateData = [
                'title' => $title,
                'due_date' => $dueDate,
                'max_marks' => $maxMarks,
                'status' => $status,
                'description' => json_encode($meta),
                'file_path' => $filePath
            ];

            $db->update('assignments', $updateData, 'id = ?', [$id]);
            echo json_encode(['success' => true]);
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid assignment id.');
            }
            $assignment = $db->fetchRow(
                "SELECT * FROM assignments WHERE id = ? AND {$assignmentOwnerColumn} = ?",
                [$id, $lecturer['id']]
            );
            if (!$assignment) {
                throw new Exception('Assignment not found.');
            }
            if (!empty($assignment['file_path']) && file_exists('../../' . $assignment['file_path'])) {
                @unlink('../../' . $assignment['file_path']);
            }
            $db->delete('assignments', 'id = ?', [$id]);
            echo json_encode(['success' => true]);
            break;

        case 'update_submission_comment':
            $submissionId = (int)($_POST['submission_id'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');
            if ($submissionId <= 0) {
                throw new Exception('Invalid submission id.');
            }
            $submission = $db->fetchRow(
                "SELECT s.*, a.module_id FROM assignment_submissions s
                 JOIN assignments a ON a.id = s.assignment_id
                 WHERE s.id = ? AND {$assignmentOwnerColumn} = ?",
                [$submissionId, $lecturer['id']]
            );
            if (!$submission || !$security->canAccess('module', (int)$submission['module_id'])) {
                throw new Exception('Submission not accessible.');
            }
            $db->update('assignment_submissions', ['comments' => $comment], 'id = ?', [$submissionId]);
            echo json_encode(['success' => true]);
            break;

        case 'list':
        default:
            $moduleFilter = isset($_GET['module_id']) ? (int)$_GET['module_id'] : 0;
            $params = [$lecturer['id']];
            $where = "a.{$assignmentOwnerColumn} = ?";
            if ($moduleFilter > 0) {
                $where .= ' AND a.module_id = ?';
                $params[] = $moduleFilter;
            }
            $rows = $db->fetchAll(
                "SELECT a.*, m.name as module_name
                 FROM assignments a
                 JOIN modules m ON a.module_id = m.id
                 WHERE {$where}
                 ORDER BY a.created_at DESC
                 LIMIT 500",
                $params
            );
            foreach ($rows as &$row) {
                $meta = json_decode($row['description'] ?? '', true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($meta)) {
                    $row['meta'] = $meta;
                } else {
                    $row['meta'] = ['type' => 'text', 'instructions' => $row['description']];
                }
            }
            echo json_encode(['success' => true, 'data' => $rows]);
            break;
    }
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollback();
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


