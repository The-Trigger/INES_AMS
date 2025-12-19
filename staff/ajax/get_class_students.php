<?php
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'department_head') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../includes/HoDSecurity.php';
$db = new Database();
$hodSecurity = new HoDSecurity($db);
$departmentId = $hodSecurity->getDepartmentId();

$classId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if (!$classId) {
    echo json_encode(['success' => false, 'message' => 'Class ID required']);
    exit;
}

// Validate class belongs to department
if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

try {
    $students = $db->fetchAll("
        SELECT s.id, 
               CONCAT(u.first_name, ' ', u.last_name) as name,
               s.registration_number
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND u.status = 'active'
        ORDER BY u.first_name, u.last_name
    ", [$classId]);
    
    echo json_encode([
        'success' => true,
        'students' => $students
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error loading students: ' . $e->getMessage()
    ]);
}

