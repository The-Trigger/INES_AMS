<?php
/**
 * API: Get module information
 * Returns detailed information about a specific module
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
    
    // Get module ID
    $moduleId = $_GET['module_id'] ?? null;
    if (!$moduleId) {
        throw new Exception('Module ID is required');
    }
    
    $moduleId = (int)$moduleId;
    
    // Get department ID using HOD security
    require_once '../../classes/HODSecurity.php';
    $hodSecurity = new HODSecurity();
    $departmentId = $hodSecurity->getDepartmentId();
    
    if (!$departmentId) {
        throw new Exception('Department ID not found');
    }
    
    // Get module details
    $module = $db->fetchRow("
        SELECT m.id, m.code, m.name, m.credits, m.semester, m.description,
               m.department_id, d.name as department_name
        FROM modules m
        JOIN departments d ON m.department_id = d.id
        WHERE m.id = ? AND m.department_id = ?
    ", [$moduleId, $departmentId]);
    
    if (!$module) {
        throw new Exception('Module not found or access denied');
    }
    
    echo json_encode([
        'success' => true,
        'module' => $module
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
