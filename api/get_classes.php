<?php
/**
 * Get Classes API Endpoint
 * Returns classes for a specific department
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
    
    $departmentId = $_GET['department_id'] ?? null;
    
    if (!$departmentId) {
        jsonResponse(['success' => false, 'message' => 'Department ID is required'], 400);
    }
    
    // Get classes for the specified department
    $classes = $db->fetchAll("
        SELECT id, name, code, semester, academic_year, student_count
        FROM classes
        WHERE department_id = ? AND status = 'active'
        ORDER BY name ASC
    ", [$departmentId]);
    
    $response = [
        'success' => true,
        'classes' => $classes
    ];
    
    jsonResponse($response);
    
} catch (Exception $e) {
    error_log('Get Classes API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}
?>
