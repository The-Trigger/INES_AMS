<?php
session_start();
require_once '../config/config.php';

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

require_once '../classes/Database.php';
$db = new Database();

try {
    $lecturerId = (int)$_GET['lecturer_id'];
    
    if (!$lecturerId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Lecturer ID required']);
        exit;
    }
    
    // First, check what academic years exist for this lecturer
    $existingYears = $db->fetchAll("
        SELECT DISTINCT academic_year, semester, COUNT(*) as module_count
        FROM module_assignments ma
        WHERE ma.teacher_id = ? AND ma.status = 'active'
        GROUP BY academic_year, semester
        ORDER BY academic_year DESC, semester DESC
    ", [$lecturerId]);
    
    error_log("Lecturer ID: $lecturerId, Existing academic years: " . json_encode($existingYears));
    
    // Get current academic year and semester
    $currentYear = date('Y');
    $currentMonth = date('n');
    
    // Determine current academic year and semester
    if ($currentMonth >= 9) { // September to December
        $academicYear = $currentYear . '/' . ($currentYear + 1);
        $semester = 1;
    } elseif ($currentMonth >= 1 && $currentMonth <= 6) { // January to June
        $academicYear = ($currentYear - 1) . '/' . $currentYear;
        $semester = 2;
    } else { // July to August (between semesters)
        $academicYear = ($currentYear - 1) . '/' . $currentYear;
        $semester = 2; // Still in semester 2
    }
    
    // Try to get modules for calculated academic year/semester
    $modules = $db->fetchAll("
        SELECT DISTINCT m.code, m.name, c.name as class_name, c.code as class_code,
               ma.start_time, ma.end_time, ma.day_of_week, ma.academic_year, ma.semester
        FROM module_assignments ma
        JOIN modules m ON ma.module_id = m.id
        JOIN classes c ON ma.class_id = c.id
        WHERE ma.teacher_id = ? AND ma.status = 'active'
        AND ma.academic_year = ? AND ma.semester = ?
        ORDER BY ma.day_of_week, ma.start_time
        LIMIT 3
    ", [$lecturerId, $academicYear, $semester]);
    
    // If no modules found for calculated year, try the most recent one
    if (empty($modules) && !empty($existingYears)) {
        $mostRecent = $existingYears[0];
        $academicYear = $mostRecent['academic_year'];
        $semester = $mostRecent['semester'];
        
        $modules = $db->fetchAll("
            SELECT DISTINCT m.code, m.name, c.name as class_name, c.code as class_code,
                   ma.start_time, ma.end_time, ma.day_of_week, ma.academic_year, ma.semester
            FROM module_assignments ma
            JOIN modules m ON ma.module_id = m.id
            JOIN classes c ON ma.class_id = c.id
            WHERE ma.teacher_id = ? AND ma.status = 'active'
            AND ma.academic_year = ? AND ma.semester = ?
            ORDER BY ma.day_of_week, ma.start_time
            LIMIT 3
        ", [$lecturerId, $academicYear, $semester]);
    }
    
    // Debug: Log the results
    error_log("Lecturer ID: $lecturerId, Academic Year: $academicYear, Semester: $semester");
    error_log("Found modules: " . json_encode($modules));
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'modules' => $modules,
        'count' => count($modules),
        'max_allowed' => 3
    ]);
    
} catch (Exception $e) {
    error_log("Get Lecturer Modules Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
