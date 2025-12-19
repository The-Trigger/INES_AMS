<?php
/**
 * Test API to verify session and authentication
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

// Clean any output
while (ob_get_level()) ob_end_clean();
ob_start();

// Debug: Log session contents
error_log("Test API - Session contents: " . print_r($_SESSION, true));

// Check authentication
if (!isset($_SESSION['user_id'])) {
    error_log("Test API - No user_id in session");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated', 'session' => $_SESSION]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Authenticated',
    'user_id' => $_SESSION['user_id'],
    'session_keys' => array_keys($_SESSION)
]);
?>
