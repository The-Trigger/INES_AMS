<?php
/**
 * Get students in a class with their modules and photos
 * Used for bulk attendance marking
 */

// Start output buffering immediately
ob_start();

// Set JSON header first, before ANY output
header('Content-Type: application/json; charset=utf-8');

// Clean any buffered output
while (ob_get_level() > 1) {
    ob_end_clean();
}

// Suppress all error output to prevent JSON corruption
ini_set('display_errors', 0);
error_reporting(0);

// Capture any errors in a variable instead of outputting them
$errors = [];
set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$errors) {
    $errors[] = $errstr;
    return true;
});

try {
    // Ensure errors are suppressed before loading config
    ini_set('display_errors', 0);
    error_reporting(0);
    
    // Load database config
    $configPath = realpath(__DIR__ . '/../../../config/config.php');
    if (!$configPath || !file_exists($configPath)) {
        throw new Exception('Config file not found');
    }
    
    @require_once $configPath;
    
    // Re-suppress after config loads (in case config.php changed them)
    ini_set('display_errors', 0);
    error_reporting(0);
    
    // Initialize session quietly
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    
    // Ensure Database class exists
    if (!class_exists('Database')) {
        throw new Exception('Database class not found');
    }
    
    $db = new Database();
    
    // Get class ID from request
    $classId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
    $moduleId = isset($_GET['module_id']) ? (int)$_GET['module_id'] : null;
    $attendanceDate = isset($_GET['attendance_date']) ? $_GET['attendance_date'] : date('Y-m-d');
    
    if (!$classId) {
        ob_end_clean();
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'students' => [],
            'error' => 'Class ID is required'
        ]);
        exit;
    }
    
    // Fetch students in the class with their attendance status
    $query = "
        SELECT 
            s.id,
            s.user_id,
            s.registration_number,
            CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as name,
            COALESCE(u.avatar, '') as photo,
            COALESCE(u.email, '') as email,
            al.status as attendance_status,
            DATE_FORMAT(al.check_in_time, '%H:%i:%s') as check_in_time,
            DATE_FORMAT(al.check_out_time, '%H:%i:%s') as check_out_time
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN attendance_logs al ON s.user_id = al.user_id 
            AND al.class_id = ? 
            AND al.attendance_type = 'class'
            AND DATE(al.check_in_time) = ?
        WHERE s.class_id = ?
        ORDER BY u.first_name, u.last_name
    ";
    
    $students = $db->fetchAll($query, [$classId, $attendanceDate, $classId]);
    
    if (!is_array($students)) {
        $students = [];
    }
    
    // For each student, fetch their assigned modules
    foreach ($students as &$student) {
        try {
            // Get all modules for this class
            $allModules = $db->fetchAll("
                SELECT 
                    m.id,
                    m.code,
                    m.name
                FROM modules m
                INNER JOIN module_assignments ma ON m.id = ma.module_id
                WHERE ma.class_id = ?
                ORDER BY m.code
            ", [$classId]);
            
            $student['modules'] = is_array($allModules) ? $allModules : [];
            
            // If a specific module is selected, filter to only that module
            if ($moduleId && !empty($student['modules'])) {
                $filtered = array_filter($student['modules'], function($m) use ($moduleId) {
                    return (int)$m['id'] === (int)$moduleId;
                });
                $student['modules'] = array_values($filtered);
            }
        } catch (Exception $moduleError) {
            // If modules query fails, just set empty array
            $student['modules'] = [];
        }
    }
    
    // Return success response
    ob_end_clean();
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'students' => $students,
        'count' => count($students)
    ]);
    exit;
    
} catch (Exception $e) {
    // Return error response with any captured errors
    ob_end_clean();
    http_response_code(200);
    $errorMsg = $e->getMessage();
    if (!empty($errors)) {
        $errorMsg = implode('; ', array_slice($errors, 0, 2));
    }
    echo json_encode([
        'success' => false,
        'students' => [],
        'error' => $errorMsg
    ]);
    exit;
}
