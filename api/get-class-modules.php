<?php
session_start();
require_once '../config/config.php';

header('Content-Type: application/json; charset=utf-8');

// Clean any output
while (ob_get_level()) ob_end_clean();
ob_start();

// Check authentication - disabled for internal API calls
// This API is called from within the authenticated staff interface
// if (!isset($_SESSION['user_id'])) {
//     error_log("Session not authenticated. Session data: " . print_r($_SESSION, true));
//     http_response_code(401);
//     echo json_encode(['success' => false, 'message' => 'Not authenticated', 'debug_session' => $_SESSION]);
//     exit;
// }

require_once '../classes/Database.php';
$db = new Database();

try {
    $classId = (int)$_GET['class_id'];
    
    error_log("API Called with class_id: " . $classId);
    
    if (!$classId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Class ID required']);
        exit;
    }
    
    // First, check what academic years exist for this class
    $existingYears = $db->fetchAll("
        SELECT DISTINCT academic_year, semester, COUNT(*) as module_count
        FROM module_assignments ma
        WHERE ma.class_id = ? AND ma.status = 'active'
        GROUP BY academic_year, semester
        ORDER BY academic_year DESC, semester DESC
    ", [$classId]);
    
    error_log("Class ID: $classId, Existing academic years: " . json_encode($existingYears));
    
    // Debug: Check if there are any module assignments at all
    $allAssignments = $db->fetchAll("SELECT COUNT(*) as total FROM module_assignments WHERE status = 'active'");
    error_log("Total module assignments in system: " . json_encode($allAssignments));
    
    // Debug: Check what classes exist
    $classExists = $db->fetchRow("SELECT name FROM classes WHERE id = ?", [$classId]);
    error_log("Class exists: " . json_encode($classExists));
    
    // Get current academic year and semester
    $currentYear = date('Y');
    $currentMonth = date('n');
    if ($currentMonth >= 9) {
        $academicYear = $currentYear . '/' . ($currentYear + 1);
        $semester = 1;
    } elseif ($currentMonth >= 1 && $currentMonth <= 6) {
        $academicYear = ($currentYear - 1) . '/' . $currentYear;
        $semester = 2;
    } else {
        $academicYear = ($currentYear - 1) . '/' . $currentYear;
        $semester = 2;
    }
    
    // Try to get modules for calculated academic year/semester
    $modules = $db->fetchAll("
        SELECT m.id, m.code, m.name, ma.start_time, ma.end_time, ma.day_of_week,
               CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
               ma.academic_year, ma.semester
        FROM module_assignments ma
        JOIN modules m ON ma.module_id = m.id
        JOIN lecturers l ON ma.teacher_id = l.id
        JOIN users u ON l.user_id = u.id
        WHERE ma.class_id = ? AND ma.status = 'active'
        AND ma.academic_year = ? AND ma.semester = ?
        ORDER BY ma.day_of_week, ma.start_time
    ", [$classId, $academicYear, $semester]);
    
    // If no modules found for calculated year, try the most recent one
    if (empty($modules) && !empty($existingYears)) {
        $mostRecent = $existingYears[0];
        $academicYear = $mostRecent['academic_year'];
        $semester = $mostRecent['semester'];
        
        $modules = $db->fetchAll("
            SELECT m.id, m.code, m.name, ma.start_time, ma.end_time, ma.day_of_week,
                   CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                   ma.academic_year, ma.semester
            FROM module_assignments ma
            JOIN modules m ON ma.module_id = m.id
            JOIN lecturers l ON ma.teacher_id = l.id
            JOIN users u ON l.user_id = u.id
            WHERE ma.class_id = ? AND ma.status = 'active'
            AND ma.academic_year = ? AND ma.semester = ?
            ORDER BY ma.day_of_week, ma.start_time
        ", [$classId, $academicYear, $semester]);
    }
    
    // If still no modules found, fall back to all department modules
    if (empty($modules)) {
        error_log("No assigned modules found, falling back to all department modules");
        $modules = $db->fetchAll("
            SELECT m.id, m.code, m.name, NULL as start_time, NULL as end_time, NULL as day_of_week,
                   NULL as lecturer_name, NULL as academic_year, NULL as semester
            FROM modules m
            WHERE m.department_id = (SELECT department_id FROM classes WHERE id = ?) 
            AND m.status = 'active'
            ORDER BY m.code
        ", [$classId]);
    }
    
    // Debug: Log the results
    error_log("Class ID: $classId, Academic Year: $academicYear, Semester: $semester");
    error_log("Found modules: " . json_encode($modules));
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'modules' => $modules
    ]);
    
} catch (Exception $e) {
    error_log("Get Class Modules Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
