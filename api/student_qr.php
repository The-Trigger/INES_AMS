<?php
/**
 * Student QR Code API Endpoint
 * Generates and validates QR codes for students
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';

try {
    $db = new Database();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // Generate QR code for student
        $studentId = $_GET['student_id'] ?? null;
        $registrationNumber = $_GET['registration_number'] ?? null;
        
        if (!$studentId && !$registrationNumber) {
            jsonResponse(['success' => false, 'message' => 'Student ID or registration number required'], 400);
        }
        
        // Find student
        $whereClause = $studentId ? 's.id = ?' : 's.registration_number = ?';
        $param = $studentId ?: $registrationNumber;
        
        $student = $db->fetchRow("
            SELECT s.*, u.first_name, u.last_name, u.email, u.status as user_status
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE {$whereClause} AND u.status = 'active' AND s.status = 'active'
        ", [$param]);
        
        if (!$student) {
            jsonResponse(['success' => false, 'message' => 'Student not found or inactive'], 404);
        }
        
        // Generate QR code data
        $qrData = generateStudentQR($student['id'], $student['registration_number']);
        
        // Update student's QR code in database
        $db->update('students', ['qr_code' => $qrData], 'id = ?', [$student['id']]);
        
        jsonResponse([
            'success' => true,
            'data' => [
                'student_id' => $student['id'],
                'registration_number' => $student['registration_number'],
                'student_name' => $student['first_name'] . ' ' . $student['last_name'],
                'qr_code' => $qrData,
                'qr_url' => 'data:image/png;base64,' . base64_encode(generateQRCodeImage($qrData)),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+24 hours'))
            ]
        ]);
        
    } elseif ($method === 'POST') {
        // Validate QR code
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (empty($input['qr_code'])) {
            jsonResponse(['success' => false, 'message' => 'QR code data required'], 400);
        }
        
        $qrCode = $input['qr_code'];
        
        // Validate QR code format and signature
        if (!validateQR($qrCode)) {
            jsonResponse(['success' => false, 'message' => 'Invalid QR code'], 400);
        }
        
        // Decode QR data
        $qrData = json_decode(base64_decode($qrCode), true);
        
        // Find student
        $student = $db->fetchRow("
            SELECT s.*, u.first_name, u.last_name, u.email, u.avatar,
                   f.name as faculty_name, d.name as department_name, c.name as class_name
            FROM students s
            JOIN users u ON s.user_id = u.id
            JOIN faculties f ON s.faculty_id = f.id
            JOIN departments d ON s.department_id = d.id
            JOIN classes c ON s.class_id = c.id
            WHERE s.id = ? AND s.registration_number = ? 
            AND u.status = 'active' AND s.status = 'active'
        ", [$qrData['id'], $qrData['reg']]);
        
        if (!$student) {
            jsonResponse(['success' => false, 'message' => 'Student not found or QR code mismatch'], 404);
        }
        
        // Check if QR code is not too old (24 hours)
        $qrTimestamp = $qrData['timestamp'];
        if ((time() - $qrTimestamp) > 86400) { // 24 hours
            jsonResponse(['success' => false, 'message' => 'QR code expired'], 400);
        }
        
        // Return student information
        jsonResponse([
            'success' => true,
            'data' => [
                'student_id' => $student['id'],
                'registration_number' => $student['registration_number'],
                'student_name' => $student['first_name'] . ' ' . $student['last_name'],
                'email' => $student['email'],
                'avatar' => $student['avatar'],
                'faculty' => $student['faculty_name'],
                'department' => $student['department_name'],
                'class' => $student['class_name'],
                'year_of_study' => $student['year_of_study'],
                'finance_support' => $student['finance_support'],
                'finance_verified' => (bool)$student['finance_verified'],
                'attendance_method' => $student['attendance_method'],
                'admission_date' => $student['admission_date'],
                'status' => $student['status'],
                'qr_validated_at' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } else {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Student QR API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}

/**
 * Generate QR code image (requires QR code library)
 * This is a placeholder - you would need to install a QR code library like endroid/qr-code
 */
function generateQRCodeImage($data) {
    // Placeholder implementation
    // In a real implementation, you would use a QR code library to generate the image
    return base64_encode('QR_CODE_IMAGE_DATA_PLACEHOLDER');
}
?>
