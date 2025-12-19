<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

require_once '../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

ob_end_clean();

$db = new Database();

try {
    // Get user statistics
    $stats = [
        'total_users' => $db->count('users') ?? 0,
        'active_users' => $db->count('users', 'status = ?', ['active']) ?? 0,
        'inactive_users' => $db->count('users', 'status = ?', ['inactive']) ?? 0,
        'suspended_users' => $db->count('users', 'status = ?', ['suspended']) ?? 0
    ];

    // Get users by role
    $usersByRole = $db->fetchAll("
        SELECT role, COUNT(*) as count
        FROM users
        GROUP BY role
        ORDER BY role
    ");

    // Get recent logins
    $recentLogins = $db->fetchAll("
        SELECT id, first_name, last_name, email, role, last_login
        FROM users
        WHERE last_login IS NOT NULL
        ORDER BY last_login DESC
        LIMIT 10
    ");

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'by_role' => $usersByRole ?? [],
        'recent_logins' => $recentLogins ?? [],
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching user statistics',
        'error' => $e->getMessage()
    ]);
}