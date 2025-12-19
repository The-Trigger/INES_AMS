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
    
    $studentId = (int)($_POST['student_id'] ?? 0);
    $classId = (int)($_POST['class_id'] ?? 0);
    $moduleId = (int)($_POST['module_id'] ?? 0);
    $attendanceDate = $_POST['attendance_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $checkInTime = $_POST['check_in_time'] ?? '';
    $checkOutTime = $_POST['check_out_time'] ?? '';
    $method = $_POST['method'] ?? 'manual';
    
    if (!$studentId || !$classId || !$attendanceDate || !$status) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }
    
    // Validate class belongs to HOD's department
    $class = $db->fetchRow("
        SELECT c.*, d.id as department_id
        FROM classes c
        JOIN departments d ON c.department_id = d.id
        WHERE c.id = ?
    ", [$classId]);
    
    if (!$class || $class['department_id'] != $hodSecurity->getDepartmentId()) {
        echo json_encode(['success' => false, 'error' => 'Class not found or access denied']);
        exit;
    }
    
    // Check if attendance record already exists for this date
    $existingRecord = $db->fetchRow("
        SELECT id FROM attendance_logs 
        WHERE user_id = ? AND class_id = ? AND DATE(check_in_time) = ? AND attendance_type = 'class'
    ", [$studentId, $classId, $attendanceDate]);
    
    if ($existingRecord) {
        // Update existing record
        $updateData = [
            'status' => $status,
            'method' => $method
        ];
        
        if ($checkInTime) {
            $updateData['check_in_time'] = date('Y-m-d H:i:s', strtotime($attendanceDate . ' ' . $checkInTime));
        }
        
        if ($checkOutTime) {
            $updateData['check_out_time'] = date('Y-m-d H:i:s', strtotime($attendanceDate . ' ' . $checkOutTime));
        }
        
        $result = $db->update('attendance_logs', $updateData, 'id = ?', [$existingRecord['id']]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Attendance updated successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update attendance']);
        }
    } else {
        // Insert new record
        $insertData = [
            'user_id' => $studentId,
            'user_type' => 'student',
            'attendance_type' => 'class',
            'class_id' => $classId,
            'module_id' => $moduleId ?: null,
            'status' => $status,
            'method' => $method
        ];
        
        if ($checkInTime) {
            $insertData['check_in_time'] = date('Y-m-d H:i:s', strtotime($attendanceDate . ' ' . $checkInTime));
        }
        
        if ($checkOutTime) {
            $insertData['check_out_time'] = date('Y-m-d H:i:s', strtotime($attendanceDate . ' ' . $checkOutTime));
        }
        
        $result = $db->insert('attendance_logs', $insertData);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Attendance recorded successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to record attendance']);
        }
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
