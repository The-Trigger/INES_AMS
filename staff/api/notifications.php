<?php
/**
 * Staff API - Notifications
 * Handles AJAX requests for notification operations
 */

// Suppress errors to keep JSON clean
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

// Start output buffering to catch any output from includes
ob_start();

// Suppress output from config loading
@require_once '../../config/config.php';

// Clear any buffered output from config
ob_end_clean();

// Re-enforce error suppression after config loads
ini_set('display_errors', 0);
error_reporting(0);

// Validate access
validateStaffAccess();

$security = new StaffSecurity();
$currentUser = $security->getCurrentUser();
$db = $security->getDatabase();

// Validate CSRF token for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            handleListNotifications($db, $currentUser);
            break;
            
        case 'mark_read':
            handleMarkAsRead($db, $currentUser);
            break;
            
        case 'mark_all_read':
            handleMarkAllAsRead($db, $currentUser);
            break;
            
        case 'count':
            handleNotificationCount($db, $currentUser);
            break;
            
        default:
            handleNotificationCount($db, $currentUser);
    }
} catch (Exception $e) {
    error_log('Staff Notifications API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}

function handleListNotifications($db, $currentUser) {
    $limit = (int)($_GET['limit'] ?? 10);
    
    $notifications = $db->fetchAll(
        "SELECT * FROM staff_notifications 
         WHERE user_id = ? 
         ORDER BY created_at DESC 
         LIMIT ?",
        [$currentUser['id'], $limit]
    );
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications ?? []
    ]);
}

function handleMarkAsRead($db, $currentUser) {
    $notificationId = (int)($_POST['notification_id'] ?? 0);
    
    if (!$notificationId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        return;
    }
    
    $updated = $db->update('staff_notifications', 
        ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')], 
        'id = ? AND user_id = ?', 
        [$notificationId, $currentUser['id']]
    );
    
    if ($updated) {
        echo json_encode([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
    }
}

function handleMarkAllAsRead($db, $currentUser) {
    $updated = $db->update('staff_notifications', 
        ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')], 
        'user_id = ? AND is_read = 0', 
        [$currentUser['id']]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'All notifications marked as read',
        'updated_count' => $updated
    ]);
}

function handleNotificationCount($db, $currentUser) {
    $count = $db->count('staff_notifications', 
        'user_id = ? AND is_read = 0', 
        [$currentUser['id']]
    );
    
    echo json_encode([
        'success' => true,
        'count' => $count
    ]);
}
