<?php
/**
 * API: Get lecturers who can teach a specific module for a class
 * Returns lecturers qualified to teach the module and their current load
 */

session_start();
require_once '../../config/config.php';
require_once '../../classes/Database.php';

header('Content-Type: application/json; charset=utf-8');

// Clean any output
while (ob_get_level()) ob_end_clean();
ob_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $db = new Database();
    
    // Get module ID and class ID
    $moduleId = $_GET['module_id'] ?? null;
    $classId = $_GET['class_id'] ?? null;
    
    if (!$moduleId || !$classId) {
        throw new Exception('Module ID and Class ID are required');
    }
    
    $moduleId = (int)$moduleId;
    $classId = (int)$classId;
    
    // Get department ID using HOD security
    require_once '../../classes/HODSecurity.php';
    $hodSecurity = new HODSecurity();
    $departmentId = $hodSecurity->getDepartmentId();
    
    if (!$departmentId) {
        throw new Exception('Department ID not found');
    }
    
    // Get current academic year and semester
    $currentMonth = (int)date('n');
    if ($currentMonth >= 9 && $currentMonth <= 12) {
        $academicYear = date('Y') . '/' . (date('Y') + 1);
        $semester = 1;
    } elseif ($currentMonth >= 1 && $currentMonth <= 6) {
        $academicYear = (date('Y') - 1) . '/' . date('Y');
        $semester = 2;
    } else {
        $academicYear = (date('Y') - 1) . '/' . date('Y');
        $semester = 2;
    }
    
    // Get lecturers in this department who can teach this module
    $lecturers = $db->fetchAll("
        SELECT 
            l.id,
            CONCAT(u.first_name, ' ', u.last_name) as name,
            u.email,
            u.status,
            COUNT(DISTINCT ma.id) as current_modules
        FROM lecturers l
        JOIN users u ON l.user_id = u.id
        LEFT JOIN module_assignments ma ON l.id = ma.teacher_id 
            AND ma.status = 'active' 
            AND ma.academic_year = ? 
            AND ma.semester = ?
        WHERE l.department_id = ? 
        AND (u.status = 'active' OR u.status IS NULL OR u.status = '')
        GROUP BY l.id, u.first_name, u.last_name, u.email, u.status
        ORDER BY u.first_name, u.last_name
    ", [$academicYear, $semester, $departmentId]);
    
    // Add current load information
    foreach ($lecturers as &$lecturer) {
        $lecturer['current_load'] = "({$lecturer['current_modules']}/3)";
        if ($lecturer['current_modules'] >= 3) {
            $lecturer['at_limit'] = true;
        } else {
            $lecturer['at_limit'] = false;
        }
    }
    
    echo json_encode([
        'success' => true,
        'lecturers' => $lecturers,
        'academic_year' => $academicYear,
        'semester' => $semester
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
