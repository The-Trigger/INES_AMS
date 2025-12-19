<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set JSON header first
header('Content-Type: application/json');

echo json_encode(['debug' => 'Starting script']);

require_once '../../../config/config.php';
echo json_encode(['debug' => 'Config loaded']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo json_encode(['debug' => 'Session started']);

require_once '../../../classes/Database.php';
echo json_encode(['debug' => 'Database class loaded']);

require_once '../../../classes/HODSecurity.php';
echo json_encode(['debug' => 'HODSecurity class loaded']);

try {
    $db = new Database();
    echo json_encode(['debug' => 'Database instantiated']);

    $hodSecurity = new HODSecurity($db);
    echo json_encode(['debug' => 'HODSecurity instantiated']);

    // Check if user is authenticated and is HOD
    $isAuth = $hodSecurity->isAuthenticated();
    $isHOD = $hodSecurity->isHOD();
    echo json_encode(['debug' => 'Auth check: isAuth=' . $isAuth . ', isHOD=' . $isHOD]);

    if (!$isAuth || !$isHOD) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized access', 'debug' => 'Auth failed']);
        exit;
    }

    $departmentId = $hodSecurity->getDepartmentId();
    echo json_encode(['debug' => 'Department ID: ' . $departmentId]);

    $date = $_GET['date'] ?? '';
    $classId = $_GET['class_id'] ?? '';
    echo json_encode(['debug' => 'Params: date=' . $date . ', classId=' . $classId]);

    // Build WHERE conditions
    $whereConditions = ["m.department_id = ?"];
    $params = [$departmentId];
    
    if ($date) {
        $whereConditions[] = "e.exam_date = ?";
        $params[] = $date;
    }
    
    if ($classId) {
        $whereConditions[] = "EXISTS (
            SELECT 1 FROM class_modules cm 
            WHERE cm.module_id = e.module_id AND cm.class_id = ?
        )";
        $params[] = (int)$classId;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    echo json_encode(['debug' => 'Query built: ' . $whereClause]);

    $exams = $db->fetchAll("
        SELECT e.id, e.name, e.exam_date, e.start_time, e.duration,
               m.name as module_name, m.code as module_code,
               c.name as class_name, r.name as room_name
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        LEFT JOIN classes c ON e.module_id IN (SELECT module_id FROM class_modules WHERE class_id = c.id)
        LEFT JOIN rooms r ON e.room_id = r.id
        WHERE $whereClause
        ORDER BY e.exam_date, e.start_time
    ", $params);
    
    echo json_encode(['debug' => 'Query executed, found ' . count($exams) . ' exams']);

    // If no exams found, check if there are exams in other departments for debugging
    if (empty($exams)) {
        $allDeptExams = $db->fetchAll("
            SELECT e.id, e.name, e.exam_date, e.start_time,
                   m.name as module_name, m.code as module_code,
                   m.department_id as module_department_id,
                   d.name as department_name
            FROM exams e
            JOIN modules m ON e.module_id = m.id
            LEFT JOIN departments d ON m.department_id = d.id
            ORDER BY e.exam_date, e.start_time
            LIMIT 5
        ");
        
        echo json_encode([
            'success' => true, 
            'exams' => [],
            'debug_info' => [
                'message' => 'No exams found for your department',
                'your_department_id' => $departmentId,
                'sample_exams' => $allDeptExams
            ],
            'debug' => 'No exams found, returning debug info'
        ]);
        exit;
    }
    
    echo json_encode(['success' => true, 'exams' => $exams, 'debug' => 'Returning exams']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'debug' => 'Exception caught: ' . $e->getTraceAsString()]);
} catch (Error $e) {
    echo json_encode(['success' => false, 'error' => 'System error: ' . $e->getMessage(), 'debug' => 'Error caught: ' . $e->getTraceAsString()]);
}
?>
