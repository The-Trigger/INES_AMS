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
    
    $examId = (int)($_GET['exam_id'] ?? 0);
    
    if (!$examId) {
        echo json_encode(['success' => false, 'error' => 'Exam ID is required']);
        exit;
    }
    
    // Get exam details and validate department access
    $exam = $db->fetchRow("
        SELECT e.*, m.name as module_name, m.code as module_code, m.department_id
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        WHERE e.id = ?
    ", [$examId]);
    
    if (!$exam || $exam['department_id'] != $hodSecurity->getDepartmentId()) {
        echo json_encode(['success' => false, 'error' => 'Exam not found or access denied']);
        exit;
    }
    
    // Get attendance settings
    $settings = [];
    $settingTypes = ['exam', 'class', 'event'];
    foreach ($settingTypes as $type) {
        $setting = $db->fetchRow("SELECT * FROM attendance_settings WHERE setting_type = ?", [$type]);
        $settings[$type] = $setting ?: [
            'present_before_minutes' => 30,
            'present_after_minutes' => 10,
            'late_start_minutes' => 11
        ];
    }
    
    echo json_encode([
        'success' => true,
        'exam' => $exam,
        'settings' => $settings
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
