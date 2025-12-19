<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once '../../config/config.php';
require_once '../../classes/Database.php';

// Set content type
header('Content-Type: application/json');

// Initialize database
$db = new Database();

// Get action
$action = $_GET['action'] ?? '';

try {
    // Check if user is logged in
    $userId = $_SESSION['user_id'] ?? 0;
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User not logged in']);
        exit;
    }
    
    switch ($action) {
        case 'getUnread':
            // Get unread notifications for current user
            $count = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE user_id = ? AND `read` = 0 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ", [$userId]);
            
            // Get recent notifications
            $notifications = $db->fetchAll("
                SELECT id, title, message, type, created_at 
                FROM notifications 
                WHERE user_id = ? 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                ORDER BY created_at DESC 
                LIMIT 10
            ", [$userId]);
            
            echo json_encode([
                'success' => true,
                'count' => $count['count'] ?? 0,
                'notifications' => $notifications
            ]);
            break;
            
        case 'markAsRead':
            // Mark notification as read
            $notificationId = $_POST['notification_id'] ?? 0;
            
            if (!$notificationId) {
                echo json_encode(['success' => false, 'message' => 'Invalid request']);
                exit;
            }
            
            $result = $db->update('notifications', [
                'read' => 1,
                'read_at' => date('Y-m-d H:i:s')
            ], 'id = ? AND user_id = ?', [$notificationId, $userId]);
            
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Notification marked as read' : 'Failed to mark as read'
            ]);
            break;
            
        case 'markAllAsRead':
            // Mark all notifications as read for user
            $result = $db->update('notifications', [
                'read' => 1,
                'read_at' => date('Y-m-d H:i:s')
            ], 'user_id = ? AND `read` = 0', [$userId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
