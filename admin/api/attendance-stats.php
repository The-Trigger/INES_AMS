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
    $date = $_GET['date'] ?? date('Y-m-d');
    
    // Get today's attendance summary
    $attendanceSummary = $db->fetchRow("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial
        FROM attendance_logs 
        WHERE DATE(check_in_time) = ?
    ", [$date]) ?? ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'partial' => 0];
    
    // Get attendance by user type
    $attendanceByType = $db->fetchAll("
        SELECT 
            user_type,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
        FROM attendance_logs
        WHERE DATE(check_in_time) = ?
        GROUP BY user_type
    ", [$date]);
    
    // Get attendance by method
    $attendanceByMethod = $db->fetchAll("
        SELECT 
            method,
            COUNT(*) as count,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late
        FROM attendance_logs
        WHERE DATE(check_in_time) = ?
        GROUP BY method
    ", [$date]);
    
    // Get last 10 attendance records
    $recentAttendance = $db->fetchAll("
        SELECT al.*, u.first_name, u.last_name, u.role
        FROM attendance_logs al
        JOIN users u ON al.user_id = u.id
        WHERE DATE(al.check_in_time) = ?
        ORDER BY al.check_in_time DESC
        LIMIT 10
    ", [$date]);
    
    jsonResponse([
        'success' => true,
        'date' => $date,
        'summary' => $attendanceSummary,
        'by_type' => $attendanceByType ?? [],
        'by_method' => $attendanceByMethod ?? [],
        'recent' => $recentAttendance ?? [],
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Error fetching attendance statistics',
        'error' => $e->getMessage()
    ], 500);
}
?>
