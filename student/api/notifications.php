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
        case 'get':
            // Get notifications for current user
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 10;
            $type = $_GET['type'] ?? 'all';
            
            $offset = ($page - 1) * $limit;
            
            // Build query
            $whereConditions = ["user_id = ?"];
            $params = [$userId];
            
            if ($type !== 'all') {
                $whereConditions[] = "type = ?";
                $params[] = $type;
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // Get notifications
            $notifications = $db->fetchAll("
                SELECT id, title, message, type, `read`, read_at, created_at 
                FROM notifications 
                WHERE $whereClause
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ", array_merge($params, [$limit, $offset]));
            
            // Get total count
            $total = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE $whereClause
            ", $params);
            
            echo json_encode([
                'success' => true,
                'notifications' => $notifications,
                'total' => $total['count'],
                'page' => $page,
                'limit' => $limit
            ]);
            break;
            
        case 'mark_read':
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
            
        case 'mark_all_read':
            // Mark all notifications as read
            $result = $db->update('notifications', [
                'read' => 1,
                'read_at' => date('Y-m-d H:i:s')
            ], 'user_id = ? AND `read` = 0', [$userId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);
            break;
            
        case 'delete':
            // Delete notification
            $notificationId = $_POST['notification_id'] ?? 0;
            
            if (!$notificationId) {
                echo json_encode(['success' => false, 'message' => 'Invalid request']);
                exit;
            }
            
            $result = $db->delete('notifications', 'id = ? AND user_id = ?', [$notificationId, $userId]);
            
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Notification deleted' : 'Failed to delete notification'
            ]);
            break;
            
        case 'check_new':
            // Check for new notifications
            $lastCheck = $_GET['last_check'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));
            
            $newCount = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE user_id = ? AND `read` = 0 
                AND created_at > ?
            ", [$userId, $lastCheck]);
            
            echo json_encode([
                'success' => true,
                'new_count' => $newCount['count'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'get_unread_count':
            // Get unread notifications count
            $count = $db->fetchRow("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE user_id = ? AND `read` = 0
            ", [$userId]);
            
            echo json_encode([
                'success' => true,
                'count' => $count['count']
            ]);
            break;
            
        default:
            // Default to getting notifications
            $notifications = $db->fetchAll("
                SELECT id, title, message, type, `read`, read_at, created_at 
                FROM notifications 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT 50
            ", [$userId]);
            
            echo json_encode([
                'success' => true,
                'notifications' => $notifications
            ]);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
