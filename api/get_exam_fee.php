<?php
session_start();
require_once '../config/config.php';
require_once '../classes/Database.php';

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get exam request ID
$examRequestId = (int)($_GET['exam_request_id'] ?? 0);

if ($examRequestId <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid exam request ID']);
    exit;
}

try {
    $db = new Database();
    
    // Fetch exam fee data
    $feeData = $db->fetchRow("
        SELECT 
            ef.id,
            ef.exam_request_id,
            ef.amount,
            ef.fee_status,
            ef.created_at,
            ef.updated_at,
            CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
            CONCAT(u2.first_name, ' ', u2.last_name) as updated_by_name
        FROM exam_fees ef
        LEFT JOIN users u ON ef.created_by = u.id
        LEFT JOIN users u2 ON ef.updated_by = u2.id
        WHERE ef.exam_request_id = ?
    ", [$examRequestId]);
    
    if ($feeData) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => $feeData
        ]);
    } else {
        // No fee record exists
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'No fee record found for this exam'
        ]);
    }
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
