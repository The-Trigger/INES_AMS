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
    $modules = $db->fetchAll("
        SELECT DISTINCT m.id, m.name, m.code
        FROM modules m
        JOIN class_modules cm ON m.id = cm.module_id
        WHERE cm.class_id = ? AND m.status = 'active'
        ORDER BY m.code
    ", [$classId]);

    echo json_encode($modules ?: []);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
