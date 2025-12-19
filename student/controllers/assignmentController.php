<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once '../../config/config.php';
require_once '../../classes/Database.php';

// Set content type
header('Content-Type: application/json');

// Initialize database
$db = new Database();

// Get action
$action = $_GET['action'] ?? '';

try {
    // Check if user is logged in
    $userId = $_SESSION['user_id'] ?? 0;
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User not logged in']);
        exit;
    }
    
    switch ($action) {
        case 'checkUpdates':
            // Check for assignment updates for current user
            // Get student's class
            $student = $db->fetchRow("
                SELECT class_id FROM students WHERE user_id = ?
            ", [$userId]);
            
            if (!$student) {
                echo json_encode(['success' => true, 'hasUpdates' => false]);
                exit;
            }
            
            // Check for new assignments in last 24 hours
            $newAssignments = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM assignments 
                WHERE class_id = ? 
                AND status = 'published'
                AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ", [$student['class_id']]);
            
            // Check for updated assignments in last 24 hours
            $updatedAssignments = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM assignments 
                WHERE class_id = ? 
                AND status = 'published'
                AND updated_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                AND updated_at != created_at
            ", [$student['class_id']]);
            
            $hasUpdates = ($newAssignments['count'] > 0 || $updatedAssignments['count'] > 0);
            
            echo json_encode([
                'success' => true,
                'hasUpdates' => $hasUpdates,
                'newAssignments' => $newAssignments['count'],
                'updatedAssignments' => $updatedAssignments['count']
            ]);
            break;
            
        case 'getAssignments':
            // Get assignments for student
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 10;
            $status = $_GET['status'] ?? 'all';
            
            // Get student's class
            $student = $db->fetchRow("
                SELECT class_id FROM students WHERE user_id = ?
            ", [$userId]);
            
            if (!$student) {
                echo json_encode(['success' => false, 'message' => 'Student not found']);
                exit;
            }
            
            $offset = ($page - 1) * $limit;
            
            // Build query
            $whereConditions = ["a.class_id = ?", "a.status = 'published'"];
            $params = [$student['class_id']];
            
            if ($status !== 'all') {
                if ($status === 'pending') {
                    $whereConditions[] = "a.due_date >= NOW()";
                } elseif ($status === 'overdue') {
                    $whereConditions[] = "a.due_date < NOW()";
                }
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // Get assignments
            $assignments = $db->fetchAll("
                SELECT a.*, m.name as module_name, m.code as module_code,
                       u.first_name, u.last_name,
                       CASE 
                           WHEN a.due_date < NOW() THEN 'overdue'
                           WHEN a.due_date <= DATE_ADD(NOW(), INTERVAL 3 DAY) THEN 'due_soon'
                           ELSE 'pending'
                       END as status
                FROM assignments a
                LEFT JOIN modules m ON a.module_id = m.id
                LEFT JOIN users u ON a.lecturer_id = u.id
                WHERE $whereClause
                ORDER BY a.due_date ASC
                LIMIT ? OFFSET ?
            ", array_merge($params, [$limit, $offset]));
            
            // Get total count
            $total = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM assignments a 
                WHERE $whereClause
            ", $params);
            
            echo json_encode([
                'success' => true,
                'assignments' => $assignments,
                'total' => $total['count'],
                'page' => $page,
                'limit' => $limit
            ]);
            break;
            
        case 'submitAssignment':
            // Handle assignment submission
            $assignmentId = $_POST['assignment_id'] ?? 0;
            
            if (!$assignmentId) {
                echo json_encode(['success' => false, 'message' => 'Invalid request']);
                exit;
            }
            
            // Check if already submitted
            $existing = $db->fetchRow("
                SELECT id FROM assignment_submissions 
                WHERE assignment_id = ? AND student_id = ?
            ", [$assignmentId, $userId]);
            
            if ($existing) {
                echo json_encode(['success' => false, 'message' => 'Assignment already submitted']);
                exit;
            }
            
            // Handle file upload
            $filePath = null;
            if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../../uploads/assignments/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $fileName = time() . '_' . basename($_FILES['file']['name']);
                $filePath = $uploadDir . $fileName;
                
                if (!move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
                    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
                    exit;
                }
            }
            
            // Submit assignment
            $result = $db->insert('assignment_submissions', [
                'assignment_id' => $assignmentId,
                'student_id' => $userId,
                'file_path' => $filePath,
                'submitted_at' => date('Y-m-d H:i:s'),
                'status' => 'submitted'
            ]);
            
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Assignment submitted successfully' : 'Failed to submit assignment'
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
