<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new LecturerSecurity();
$db = $security->getDatabase();
$lecturer = $security->getCurrentUser();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

function resolveColumn(Database $db, string $table, array $candidates): ?string {
    foreach ($candidates as $column) {
        try {
            if (!empty($db->fetchAll("SHOW COLUMNS FROM {$table} LIKE ?", [$column]))) {
                return $column;
            }
        } catch (Exception $e) {
            // ignore and continue
        }
    }
    return null;
}

$assignmentOwnerColumn = resolveColumn($db, 'assignments', ['lecturer_id', 'teacher_id', 'created_by']);
$gradeOwnerColumn = resolveColumn($db, 'grades', ['graded_by', 'lecturer_id', 'teacher_id']);
if (!$assignmentOwnerColumn || !$gradeOwnerColumn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to resolve ownership columns for grades.']);
    exit;
}

try {
    switch ($action) {
        case 'submit':
            $assignmentId = (int)($_POST['assignment_id'] ?? 0);
            if ($assignmentId <= 0) {
                throw new Exception('Invalid assignment.');
            }
            $assignment = $db->fetchRow(
                "SELECT a.*, m.class_id, m.id as module_id, m.name as module_name, m.code as module_code, m.credits
                 FROM assignments a
                 JOIN modules m ON m.id = a.module_id
                 WHERE a.id = ? AND a.{$assignmentOwnerColumn} = ?",
                [$assignmentId, $lecturer['id']]
            );
            if (!$assignment) {
                throw new Exception('Assignment not accessible.');
            }
            if (!$security->canAccess('module', (int)$assignment['module_id'])) {
                throw new Exception('Module not accessible.');
            }

            $grades = $_POST['grades'] ?? [];
            if (!is_array($grades) || empty($grades)) {
                throw new Exception('No grade data provided.');
            }

            $db->beginTransaction();
            foreach ($grades as $studentId => $gradeData) {
                $studentId = (int)$studentId;
                if (!$security->canAccess('student', $studentId)) {
                    continue;
                }
                $score = isset($gradeData['score']) ? (float)$gradeData['score'] : null;
                $remarks = trim($gradeData['remarks'] ?? '');
                if ($score === null || $score < 0) {
                    continue;
                }

                $record = [
                    'assignment_id' => $assignmentId,
                    'module_id' => $assignment['module_id'],
                    'student_id' => $studentId,
                    'grade' => $score,
                    'max_grade' => $assignment['max_marks'] ?? 100,
                    'feedback' => $remarks,
                    $gradeOwnerColumn => $lecturer['id'],
                    'graded_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                $existing = $db->fetchRow(
                    "SELECT id FROM grades WHERE assignment_id = ? AND student_id = ?",
                    [$assignmentId, $studentId]
                );

                if ($existing) {
                    $db->update('grades', $record, 'id = ?', [$existing['id']]);
                } else {
                    $record['created_at'] = date('Y-m-d H:i:s');
                    $db->insert('grades', $record);
                }
            }
            $db->update('assignments', ['status' => 'graded', 'graded_at' => date('Y-m-d H:i:s')], 'id = ?', [$assignmentId]);
            $db->commit();
            echo json_encode(['success' => true]);
            break;

        case 'list':
        default:
            $assignmentId = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0;
            $where = "g.{$gradeOwnerColumn} = ?";
            $params = [$lecturer['id']];
            if ($assignmentId > 0) {
                $where .= ' AND g.assignment_id = ?';
                $params[] = $assignmentId;
            }
            $rows = $db->fetchAll(
                "SELECT g.*, u.first_name, u.last_name, a.title as assignment_title
                 FROM grades g
                 JOIN assignments a ON a.id = g.assignment_id
                 JOIN users u ON u.id = g.student_id
                 WHERE {$where}
                 ORDER BY g.graded_at DESC
                 LIMIT 500",
                $params
            );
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


