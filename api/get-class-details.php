<?php
session_start();
require_once '../config/config.php';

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

require_once '../classes/Database.php';
$db = new Database();

$action = $_GET['action'] ?? '';
$classId = (int)($_GET['id'] ?? 0);

if ($action === 'get-class-details' && $classId > 0) {
    try {
        $class = $db->fetchRow("
            SELECT 
                c.*,
                d.name as department_name,
                f.name as faculty_name
            FROM classes c
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN faculties f ON c.faculty_id = f.id
            WHERE c.id = ? AND c.status != 'deleted'
        ", [$classId]);
        
        if ($class) {
            echo json_encode([
                'success' => true,
                'data' => $class
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Class not found'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}
?>
