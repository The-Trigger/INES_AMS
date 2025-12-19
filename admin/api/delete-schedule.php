<?php
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

$db = new Database();
$input = json_decode(file_get_contents('php://input'), true);
$scheduleId = $input['schedule_id'] ?? null;

if (!$scheduleId) {
    jsonResponse(['success' => false, 'message' => 'Schedule ID is required'], 400);
}

try {
    $schedule = $db->fetchRow("SELECT * FROM timetables WHERE id = ?", [$scheduleId]);
    if (!$schedule) {
        jsonResponse(['success' => false, 'message' => 'Schedule not found'], 404);
    }

    if ($db->delete('timetables', 'id = ?', [$scheduleId])) {
        // Optional: log action if system_logs exists
        if (method_exists($db, 'insert')) {
            $db->insert('system_logs', [
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => 'delete_schedule',
                'table_name' => 'timetables',
                'record_id' => $scheduleId,
                'old_values' => json_encode($schedule),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        }
        jsonResponse(['success' => true, 'message' => 'Schedule deleted successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to delete schedule'], 500);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
?>


