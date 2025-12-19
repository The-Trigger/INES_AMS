<?php
require_once '../../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../../classes/Database.php';
require_once '../../../classes/HODSecurity.php';

// Disable error display for API endpoint
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

try {
    $db = new Database();
    $hodSecurity = new HoDSecurity($db);
    
    // Get attendance settings
    $settings = [];
    $settingTypes = ['exam', 'class', 'event'];
    foreach ($settingTypes as $type) {
        $setting = $db->fetchRow("SELECT * FROM attendance_settings WHERE setting_type = ?", [$type]);
        $settings[$type] = $setting ?: [
            'present_before_minutes' => ($type === 'exam' ? 30 : ($type === 'class' ? 15 : 45)),
            'present_after_minutes' => ($type === 'exam' ? 10 : ($type === 'class' ? 5 : 15)),
            'late_start_minutes' => ($type === 'exam' ? 11 : ($type === 'class' ? 6 : 16))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'settings' => $settings
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
