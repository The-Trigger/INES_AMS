<?php
// Disable error display for API endpoint
ini_set('display_errors', 0);
error_reporting(0);

// Set JSON header first
header('Content-Type: application/json');

require_once '../../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../../classes/Database.php';
require_once '../../../classes/HODSecurity.php';

try {
    // Initialize HoDSecurity - this will validate access
    $hodSecurity = new HoDSecurity();
    $db = $hodSecurity->getDatabase();

    // If we get here, the user is authenticated and is a HOD (handled in constructor)
    $departmentId = $hodSecurity->getDepartmentId();
    $date = $_GET['date'] ?? '';
    $classId = $_GET['class_id'] ?? '';

    // Build WHERE conditions
    $whereConditions = ["m.department_id = ?"];
    $params = [$departmentId];
    
    if ($date) {
        $whereConditions[] = "e.exam_date = ?";
        $params[] = $date;
    }
    
    if ($classId) {
        // Check if the class belongs to the HOD's department
        $classCheck = $db->fetchRow("SELECT department_id FROM classes WHERE id = ?", [(int)$classId]);
        if (!$classCheck || $classCheck['department_id'] != $departmentId) {
            echo json_encode(['success' => false, 'error' => 'Class does not belong to your department']);
            exit;
        }
        
        $whereConditions[] = "EXISTS (
            SELECT 1 FROM class_modules cm 
            WHERE cm.module_id = e.module_id AND cm.class_id = ?
        )";
        $params[] = (int)$classId;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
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
            ]
        ]);
        exit;
    }
    
    echo json_encode(['success' => true, 'exams' => $exams]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
} catch (Error $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'System error: ' . $e->getMessage()]);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unexpected error: ' . $e->getMessage()]);
    exit;
}
?>
