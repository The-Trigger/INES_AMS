<?php
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

$db = new Database();

try {
    // Count online users (active sessions in last 15 minutes)
    $onlineCount = $db->count('user_sessions', 'last_activity >= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND status = ?', ['active']) ?? 0;
    
    // If user_sessions table doesn't exist, use a fallback method
    if ($onlineCount === null) {
        // Alternative: count unique users with recent activity
        $onlineCount = $db->count('users', 'last_login >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) AND status = ?', ['active']) ?? 0;
    }
    
    jsonResponse([
        'success' => true,
        'count' => $onlineCount,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Error fetching online users count',
        'count' => 0
    ]);
}
?>
