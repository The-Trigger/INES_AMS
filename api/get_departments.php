<?php
/**
 * Get Departments API Endpoint
 * Returns departments for a specific faculty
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
    
    $facultyId = $_GET['faculty_id'] ?? null;
    
    if (!$facultyId) {
        jsonResponse(['success' => false, 'message' => 'Faculty ID is required'], 400);
    }
    
    // Get departments for the specified faculty
    $departments = $db->fetchAll("
        SELECT id, name, code, hod_name
        FROM departments
        WHERE faculty_id = ? AND status = 'active'
        ORDER BY name ASC
    ", [$facultyId]);
    
    $response = [
        'success' => true,
        'departments' => $departments
    ];
    
    jsonResponse($response);
    
} catch (Exception $e) {
    error_log('Get Departments API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}
?>
