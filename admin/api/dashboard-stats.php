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
    // Get dashboard statistics
    $stats = [
        'total_students' => $db->count('students', 'status = ?', ['active']) ?? 0,
        'total_lecturers' => $db->count('lecturers', 'status = ?', ['active']) ?? 0,
        'total_faculties' => $db->count('faculties', 'status = ?', ['active']) ?? 0,
        'total_departments' => $db->count('departments', 'status = ?', ['active']) ?? 0,
        'total_classes' => $db->count('classes', 'status = ?', ['active']) ?? 0,
        'total_modules' => $db->count('modules', 'status = ?', ['active']) ?? 0
    ];

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching dashboard statistics',
        'error' => $e->getMessage()
    ]);
}