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

try {
    $rooms = $db->fetchAll("SELECT id, name, capacity FROM rooms WHERE status = 'active' ORDER BY name");
    
    echo json_encode([
        'success' => true,
        'rooms' => $rooms,
        'count' => count($rooms)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
