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
    $examId = (int)($_POST['exam_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $checkInTime = $_POST['check_in_time'] ?? '';
    $checkOutTime = $_POST['check_out_time'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $method = $_POST['method'] ?? 'manual';
    
    if (!$studentId || !$examId || !$status) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }
    
    // Validate exam belongs to HOD's department
    $exam = $db->fetchRow("
        SELECT e.*, m.department_id, c.id as class_id
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        LEFT JOIN class_modules cm ON e.module_id = cm.module_id
        LEFT JOIN classes c ON cm.class_id = c.id
        WHERE e.id = ?
        LIMIT 1
    ", [$examId]);
    
    if (!$exam || $exam['department_id'] != $hodSecurity->getDepartmentId()) {
        echo json_encode(['success' => false, 'error' => 'Exam not found or access denied']);
        exit;
    }
    
    // Check if attendance record already exists
    $existingRecord = $db->fetchRow("
        SELECT id FROM attendance_logs 
        WHERE user_id = ? AND exam_id = ? AND attendance_type = 'exam'
    ", [$studentId, $examId]);
    
    if ($existingRecord) {
        // Update existing record
        $updateData = [
            'status' => $status,
            'notes' => $notes,
            'method' => $method
        ];
        
        if ($checkInTime) {
            $updateData['check_in_time'] = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $checkInTime));
        }
        
        if ($checkOutTime) {
            $updateData['check_out_time'] = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $checkOutTime));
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
            'attendance_type' => 'exam',
            'exam_id' => $examId,
            'module_id' => $exam['module_id'],
            'class_id' => $exam['class_id'],
            'room_id' => $exam['room_id'],
            'status' => $status,
            'notes' => $notes,
            'method' => $method
        ];
        
        if ($checkInTime) {
            $insertData['check_in_time'] = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $checkInTime));
        }
        
        if ($checkOutTime) {
            $insertData['check_out_time'] = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $checkOutTime));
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
