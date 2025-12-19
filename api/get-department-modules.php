<?php
/**
 * API: Get department modules filtered by class
 * Returns modules that can be assigned to a specific class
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
    error_log("API Debug: No user_id in session. Session data: " . print_r($_SESSION, true));
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

error_log("API Debug: User authenticated. User ID: " . $_SESSION['user_id']);

try {
    $db = new Database();
    
    // Get class ID
    $classId = $_GET['class_id'] ?? null;
    if (!$classId) {
        throw new Exception('Class ID is required');
    }
    
    $classId = (int)$classId;
    
    // Get department ID using HOD security
    try {
        require_once '../../classes/HODSecurity.php';
        $hodSecurity = new HODSecurity();
        $departmentId = $hodSecurity->getDepartmentId();
        error_log("API Debug: HODSecurity returned department ID: $departmentId");
    } catch (Exception $e) {
        error_log("API Debug: HODSecurity error: " . $e->getMessage());
        throw new Exception('Failed to get department access: ' . $e->getMessage());
    }
    
    if (!$departmentId) {
        error_log("API Debug: Department ID is null/empty");
        throw new Exception('Department ID not found - You may not have HOD access');
    }
    
    // Get class details to verify it belongs to department
    $class = $db->fetchRow("
        SELECT c.id, c.name, c.department_id, f.id as faculty_id
        FROM classes c
        JOIN departments d ON c.department_id = d.id
        JOIN faculties f ON d.faculty_id = f.id
        WHERE c.id = ? AND c.department_id = ?
    ", [$classId, $departmentId]);
    
    if (!$class) {
        throw new Exception('Class not found or access denied');
    }
    
    // Get modules for this department that can be assigned to this class
    $modules = $db->fetchAll("
        SELECT m.id, m.code, m.name, m.credits, m.semester
        FROM modules m
        WHERE m.department_id = ? 
        AND (m.status = 'active' OR m.status IS NULL OR m.status = '')
        ORDER BY m.code, m.name
    ", [$departmentId]);
    
    echo json_encode([
        'success' => true,
        'modules' => $modules,
        'class' => $class
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
