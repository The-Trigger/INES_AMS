<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();
$scope = getStaffScope();

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'examinations')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

$isAll = ($scope['type'] === 'all') || in_array($user['role'], ['admin','super_admin']);
$departmentId = $scope['type'] === 'department' ? (int)$scope['id'] : null;

try {
    switch ($action) {
        case 'get':
            $examId = (int)($_GET['id'] ?? 0);
            if ($examId <= 0) throw new Exception('Invalid exam id');
            
            $exam = $db->fetchRow("
                SELECT e.*,
                       m.name as module_name, m.code as module_code,
                       c.name as class_name, c.code as class_code,
                       CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                       r.name as room_name, r.number as room_number, r.capacity as room_capacity,
                       d.name as department_name,
                       f.name as faculty_name
                FROM exams e
                LEFT JOIN modules m ON e.module_id = m.id
                LEFT JOIN classes c ON m.class_id = c.id
                LEFT JOIN departments d ON c.department_id = d.id
                LEFT JOIN faculties f ON d.faculty_id = f.id
                LEFT JOIN users u ON m.assigned_lecturer_id = u.id
                LEFT JOIN rooms r ON e.room_id = r.id
                WHERE e.id = ?
            ", [$examId]);
            
            if (!$exam) throw new Exception('Exam not found');
            
            // Check if HoD is allowed to view this exam
            if (!$isAll && $departmentId && (int)($exam['department_id'] ?? 0) !== $departmentId) {
                throw new Exception('Not allowed to view this exam');
            }
            
            echo json_encode(['success' => true, 'data' => $exam]);
            break;
        
        case 'list':
        default:
            if ($isAll) {
                $rows = $db->fetchAll("
                    SELECT e.*,
                           m.name as module_name, m.code as module_code,
                           c.name as class_name
                    FROM exams e
                    LEFT JOIN modules m ON e.module_id = m.id
                    LEFT JOIN classes c ON m.class_id = c.id
                    ORDER BY e.exam_date DESC
                    LIMIT 500
                ");
            } else if ($departmentId) {
                $rows = $db->fetchAll("
                    SELECT e.*,
                           m.name as module_name, m.code as module_code,
                           c.name as class_name
                    FROM exams e
                    LEFT JOIN modules m ON e.module_id = m.id
                    LEFT JOIN classes c ON m.class_id = c.id
                    WHERE c.department_id = ?
                    ORDER BY e.exam_date DESC
                    LIMIT 500
                ", [$departmentId]);
            } else {
                $rows = [];
            }
            echo json_encode(['success' => true, 'data' => $rows]);
            break;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

