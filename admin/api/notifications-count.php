<?php
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

$db = new Database();
$auth = new Auth();

if (!$auth->isAuthenticated()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

try {
    $userId = $_SESSION['user_id'];
    
    // Get unread notifications count
    $unreadCount = $db->count('notifications', 'recipient_id = ? AND read_status = ?', [$userId, 0]);
    
    // Get total notifications count
    $totalCount = $db->count('notifications', 'recipient_id = ?', [$userId]);
    
    // Get notifications by type
    $notificationsByType = $db->fetchAll("
        SELECT type, COUNT(*) as count
        FROM notifications
        WHERE recipient_id = ? AND read_status = 0
        GROUP BY type
    ", [$userId]);
    
    jsonResponse([
        'success' => true,
        'unread_count' => $unreadCount ?? 0,
        'total_count' => $totalCount ?? 0,
        'by_type' => $notificationsByType ?? [],
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Error fetching notifications',
        'error' => $e->getMessage()
    ], 500);
}
?>
