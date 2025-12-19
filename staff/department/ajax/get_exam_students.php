<?php
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../classes/Database.php';
require_once '../../classes/HODSecurity.php';

$db = new Database();
$hodSecurity = new HODSecurity($db);

// Check if user is authenticated and is HOD
if (!$hodSecurity->isAuthenticated() || !$hodSecurity->isHOD()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

$examId = (int)($_GET['exam_id'] ?? 0);

if (!$examId) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Exam ID is required']);
    exit;
}

try {
    // First get exam details and validate department access
    $exam = $db->fetchRow("
        SELECT e.*, m.department_id
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        WHERE e.id = ?
    ", [$examId]);
    
    if (!$exam || $exam['department_id'] != $hodSecurity->getDepartmentId()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Exam not found or access denied']);
        exit;
    }
    
    // Get students for this exam's module/class
    $students = $db->fetchAll("
        SELECT s.user_id, CONCAT(u.first_name, ' ', u.last_name) as name,
               s.registration_number, al.status as current_status,
               al.check_in_time, al.notes
        FROM students s
        JOIN users u ON s.user_id = u.id
        JOIN class_modules cm ON s.class_id = cm.class_id
        LEFT JOIN attendance_logs al ON s.user_id = al.user_id 
            AND al.exam_id = ? AND al.attendance_type = 'exam'
        WHERE cm.module_id = ? AND u.status = 'active'
        ORDER BY u.first_name, u.last_name
    ", [$examId, $exam['module_id']]);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'students' => $students]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
