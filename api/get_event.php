<?php
/**
 * Get Event API Endpoint
 * Returns detailed event information
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';

try {
    $db = new Database();
    
    // Only allow GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
    $eventId = $_GET['id'] ?? null;
    
    if (!$eventId) {
        jsonResponse(['success' => false, 'message' => 'Event ID is required'], 400);
    }
    
    // Get event with creator information
    $event = $db->fetchRow("
        SELECT e.*, u.first_name, u.last_name
        FROM events e
        LEFT JOIN users u ON e.created_by = u.id
        WHERE e.id = ? AND e.status = 'scheduled'
    ", [$eventId]);
    
    if (!$event) {
        jsonResponse(['success' => false, 'message' => 'Event not found'], 404);
    }
    
    // Format the response
    $response = [
        'success' => true,
        'event' => [
            'id' => $event['id'],
            'title' => $event['title'],
            'description' => $event['description'],
            'start_date' => $event['start_date'],
            'end_date' => $event['end_date'],
            'start_time' => $event['start_time'],
            'end_time' => $event['end_time'],
            'location' => $event['location'],
            'category' => $event['category'],
            'status' => $event['status'],
            'created_at' => $event['created_at'],
            'creator_name' => $event['first_name'] ? $event['first_name'] . ' ' . $event['last_name'] : null
        ]
    ];
    
    jsonResponse($response);
    
} catch (Exception $e) {
    error_log('Get Event API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}
?>
