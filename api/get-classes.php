<?php
require_once '../config/config.php';

header('Content-Type: application/json');

$db = new Database();
$departmentId = $_GET['department_id'] ?? null;

if (!$departmentId) {
    jsonResponse(['success' => false, 'message' => 'Department ID is required'], 400);
}

try {
    $classes = $db->fetchAll(
        "SELECT id, name FROM classes WHERE department_id = ? AND status = 'active' ORDER BY name",
        [$departmentId]
    );
    
    jsonResponse([
        'success' => true,
        'classes' => $classes
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
?>
