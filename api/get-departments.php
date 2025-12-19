<?php
header('Content-Type: application/json');

require_once '../config/config.php';
require_once '../classes/Database.php';

$db = new Database();
$facultyId = $_GET['faculty_id'] ?? null;

if (!$facultyId) {
    echo json_encode(['success' => false, 'message' => 'Faculty ID is required']);
    exit;
}

try {
    $departments = $db->fetchAll(
        "SELECT id, name FROM departments WHERE faculty_id = ? ORDER BY name",
        [$facultyId]
    );
    
    echo json_encode([
        'success' => true,
        'departments' => $departments
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading departments: ' . $e->getMessage()
    ]);
}
?>
