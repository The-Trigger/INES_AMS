<?php
require_once '../../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$hodSecurity = new HodSecurity($db);

$classId = $_GET['class_id'] ?? null;
$departmentId = $hodSecurity->getDepartmentId();

if (!$classId) {
    echo json_encode(['error' => 'Class ID required']);
    exit;
}

// Validate class belongs to department
if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

try {
    // First try to get lecturers assigned to this specific class
    $lecturers = $db->fetchAll("
        SELECT DISTINCT l.id, CONCAT(u.first_name, ' ', u.last_name) as name
        FROM lecturers l
        JOIN users u ON l.user_id = u.id
        JOIN class_modules cm ON l.id = cm.lecturer_id
        WHERE cm.class_id = ? AND u.status = 'active'
        ORDER BY u.first_name, u.last_name
    ", [$classId]);

    // If no lecturers found via class_modules, fall back to all active lecturers in the department
    if (empty($lecturers)) {
        $lecturers = $db->fetchAll("
            SELECT l.id, CONCAT(u.first_name, ' ', u.last_name) as name
            FROM lecturers l
            JOIN users u ON l.user_id = u.id
            WHERE l.department_id = ? AND u.status = 'active'
            ORDER BY u.first_name, u.last_name
        ", [$departmentId]);
    }

    echo json_encode($lecturers ?: []);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
