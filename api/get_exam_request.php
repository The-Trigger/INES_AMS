<?php
session_start();
require_once '../config/config.php';
require_once '../classes/Database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$db = new Database();

// Get request ID
$requestId = $_GET['id'] ?? null;

if (!$requestId || !is_numeric($requestId)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit;
}

try {
    // Get exam request with all related data
    $request = $db->fetchRow("
        SELECT 
            er.*,
            m.name as module_name,
            m.code as module_code,
            c.name as class_name,
            CONCAT(u1.first_name, ' ', u1.last_name) as requested_by_name,
            CONCAT(u2.first_name, ' ', u2.last_name) as approved_by_name,
            d.name as department_name,
            r.name as room_name,
            r.capacity as room_capacity,
            ef.amount as exam_fee,
            ef.fee_status
        FROM exam_requests er
        LEFT JOIN modules m ON er.module_id = m.id
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN users u1 ON er.requested_by = u1.id
        LEFT JOIN users u2 ON er.approved_by = u2.id
        LEFT JOIN departments d ON er.department_id = d.id
        LEFT JOIN rooms r ON er.room_id = r.id
        LEFT JOIN exam_fees ef ON er.id = ef.exam_request_id
        WHERE er.id = ?
    ", [$requestId]);

    if ($request) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $request]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Exam request not found']);
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
