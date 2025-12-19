<?php
header('Content-Type: application/json');
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(0);

require '../../config/config.php';
require '../../classes/Database.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception('Request ID required');
    }
    
    $db = new Database();
    $requestId = (int)$_GET['id'];
    
    $request = $db->fetchRow("
        SELECT 
            er.*,
            m.name as module_name,
            m.code as module_code,
            c.name as class_name,
            CONCAT(u1.first_name, ' ', u1.last_name) as requested_by_name,
            CONCAT(u2.first_name, ' ', u2.last_name) as approved_by_name,
            d.name as department_name,
            r.name as room_name
        FROM exam_requests er
        LEFT JOIN modules m ON er.module_id = m.id
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN users u1 ON er.requested_by = u1.id
        LEFT JOIN users u2 ON er.approved_by = u2.id
        LEFT JOIN departments d ON er.department_id = d.id
        LEFT JOIN rooms r ON er.room_id = r.id
        WHERE er.id = ?
    ", [$requestId]);
    
    if ($request) {
        echo json_encode([
            'success' => true,
            'data' => $request
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Request not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
exit;
