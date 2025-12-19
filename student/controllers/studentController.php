<?php
/**
 * Student Controller
 * Handles AJAX requests and API endpoints for student operations
 */

require_once '../../config/config.php';

// Validate student access
$security = new StudentSecurity();
$security->validateAccess();
$security->validateCSRF();

$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

// Get action from request
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'getDashboardData':
            getDashboardData();
            break;
            
        case 'getNotifications':
            getNotifications();
            break;
            
        case 'markNotificationRead':
            markNotificationRead();
            break;
            
        case 'getAttendanceSummary':
            getAttendanceSummary();
            break;
            
        case 'getUpcomingAssignments':
            getUpcomingAssignments();
            break;
            
        case 'updateProfile':
            updateProfile();
            break;
            
        case 'uploadProfilePicture':
            uploadProfilePicture();
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    error_log('Student Controller Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}

/**
 * Get dashboard data for student
 */
function getDashboardData() {
    global $security, $currentUser, $studentData;
    
    $db = $security->getDatabase();
    
    // Get attendance summary
    $attendance = $db->fetchRow(
        "SELECT 
            COUNT(*) as total_sessions,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_sessions,
            ROUND((SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
         FROM attendance_logs 
         WHERE user_id = ?",
        [$currentUser['id']]
    );
    
    // Get upcoming assignments
    $assignments = $db->fetchAll(
        "SELECT a.*, m.name as module_name
         FROM assignments a
         JOIN modules m ON a.module_id = m.id
         WHERE m.class_id = ? AND a.due_date >= CURDATE()
         ORDER BY a.due_date ASC
         LIMIT 5",
        [$studentData['class_id']]
    );
    
    // Get recent grades
    $grades = $db->fetchAll(
        "SELECT g.*, m.name as module_name, a.title as assignment_title
         FROM grades g
         LEFT JOIN modules m ON g.module_id = m.id
         LEFT JOIN assignments a ON g.assignment_id = a.id
         WHERE g.student_id = ?
         ORDER BY g.created_at DESC
         LIMIT 5",
        [$currentUser['id']]
    );
    
    // Get fee balance
    $feeBalance = $db->fetchRow(
        "SELECT 
            COALESCE(SUM(sf.amount), 0) as total_fees,
            COALESCE(SUM(t.amount), 0) as total_paid,
            COALESCE(SUM(sf.amount), 0) - COALESCE(SUM(t.amount), 0) as balance
         FROM student_fees sf
         LEFT JOIN transactions t ON t.student_id = sf.student_id AND t.type = 'payment'
         WHERE sf.student_id = ?",
        [$currentUser['id']]
    );
    
    jsonResponse([
        'success' => true,
        'data' => [
            'attendance' => $attendance,
            'assignments' => $assignments,
            'grades' => $grades,
            'feeBalance' => $feeBalance,
            'student' => $studentData
        ]
    ]);
}

/**
 * Get notifications for student
 */
function getNotifications() {
    global $security, $currentUser;
    
    $db = $security->getDatabase();
    $limit = (int)($_GET['limit'] ?? 10);
    $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
    
    $whereClause = "n.user_id = ?";
    $params = [$currentUser['id']];
    
    if ($unreadOnly) {
        $whereClause .= " AND n.read_at IS NULL";
    }
    
    $notifications = $db->fetchAll(
        "SELECT n.*, 
                CASE 
                    WHEN n.read_at IS NULL THEN 'unread'
                    ELSE 'read'
                END as status
         FROM notifications n
         WHERE $whereClause
         ORDER BY n.created_at DESC
         LIMIT ?",
        array_merge($params, [$limit])
    );
    
    $unreadCount = $db->fetchOne(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
        [$currentUser['id']]
    );
    
    jsonResponse([
        'success' => true,
        'notifications' => $notifications,
        'unreadCount' => (int)$unreadCount
    ]);
}

/**
 * Mark notification as read
 */
function markNotificationRead() {
    global $security, $currentUser;
    
    $notificationId = (int)($_POST['notification_id'] ?? 0);
    
    if (!$notificationId) {
        jsonResponse(['success' => false, 'message' => 'Invalid notification ID'], 400);
    }
    
    $db = $security->getDatabase();
    
    $result = $db->update(
        'notifications',
        ['read_at' => date('Y-m-d H:i:s')],
        'id = ? AND user_id = ?',
        [$notificationId, $currentUser['id']]
    );
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Notification marked as read']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to update notification'], 500);
    }
}

/**
 * Get attendance summary
 */
function getAttendanceSummary() {
    global $security, $currentUser, $studentData;
    
    $db = $security->getDatabase();
    $moduleId = $_GET['module_id'] ?? null;
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');
    
    $whereClause = "al.user_id = ? AND DATE(al.date) BETWEEN ? AND ?";
    $params = [$currentUser['id'], $startDate, $endDate];
    
    if ($moduleId) {
        $whereClause .= " AND al.module_id = ?";
        $params[] = $moduleId;
    }
    
    // Overall attendance
    $overall = $db->fetchRow(
        "SELECT 
            COUNT(*) as total_sessions,
            SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN al.status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN al.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            ROUND((SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
         FROM attendance_logs al
         WHERE $whereClause",
        $params
    );
    
    // Module-wise attendance
    $moduleAttendance = $db->fetchAll(
        "SELECT m.name as module_name, m.code as module_code,
                COUNT(*) as total_sessions,
                SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) as present_count,
                ROUND((SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
         FROM attendance_logs al
         JOIN modules m ON al.module_id = m.id
         WHERE al.user_id = ? AND m.class_id = ?
         GROUP BY m.id, m.name, m.code
         ORDER BY m.name",
        [$currentUser['id'], $studentData['class_id']]
    );
    
    jsonResponse([
        'success' => true,
        'overall' => $overall,
        'moduleAttendance' => $moduleAttendance
    ]);
}

/**
 * Get upcoming assignments
 */
function getUpcomingAssignments() {
    global $security, $currentUser, $studentData;
    
    $db = $security->getDatabase();
    $limit = (int)($_GET['limit'] ?? 10);
    $moduleId = $_GET['module_id'] ?? null;
    
    $whereClause = "m.class_id = ? AND a.due_date >= NOW()";
    $params = [$studentData['class_id']];
    
    if ($moduleId) {
        $whereClause .= " AND a.module_id = ?";
        $params[] = $moduleId;
    }
    
    $assignments = $db->fetchAll(
        "SELECT a.*, m.name as module_name, m.code as module_code,
                s.id as submission_id,
                CASE 
                    WHEN s.id IS NOT NULL THEN 'submitted'
                    WHEN a.due_date < NOW() THEN 'overdue'
                    ELSE 'pending'
                END as status
         FROM assignments a
         JOIN modules m ON a.module_id = m.id
         LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = ?
         WHERE $whereClause
         ORDER BY a.due_date ASC
         LIMIT ?",
        array_merge([$currentUser['id']], $params, [$limit])
    );
    
    jsonResponse([
        'success' => true,
        'assignments' => $assignments
    ]);
}

/**
 * Update student profile
 */
function updateProfile() {
    global $security, $currentUser;
    
    $db = $security->getDatabase();
    
    $updateData = [
        'phone' => sanitize($_POST['phone'] ?? ''),
        'address' => sanitize($_POST['address'] ?? ''),
        'emergency_contact_name' => sanitize($_POST['emergency_contact_name'] ?? ''),
        'emergency_contact_phone' => sanitize($_POST['emergency_contact_phone'] ?? ''),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    // Validate email if provided
    if (!empty($_POST['email'])) {
        $email = sanitize($_POST['email']);
        if (!isValidEmail($email)) {
            jsonResponse(['success' => false, 'message' => 'Invalid email address'], 400);
        }
        $updateData['email'] = $email;
    }
    
    $result = $db->update(
        'users',
        $updateData,
        'id = ?',
        [$currentUser['id']]
    );
    
    if ($result) {
        $security->logActivity('profile_updated', $updateData);
        jsonResponse(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to update profile'], 500);
    }
}

/**
 * Upload profile picture
 */
function uploadProfilePicture() {
    global $security, $currentUser;
    
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'message' => 'No file uploaded or upload error'], 400);
    }
    
    $file = $_FILES['profile_picture'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    // Validate file type
    if (!in_array($file['type'], $allowedTypes)) {
        jsonResponse(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.'], 400);
    }
    
    // Validate file size
    if ($file['size'] > $maxSize) {
        jsonResponse(['success' => false, 'message' => 'File size too large. Maximum 2MB allowed.'], 400);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'student_' . $currentUser['id'] . '_' . time() . '.' . $extension;
    $uploadPath = '../../uploads/profiles/' . $filename;
    
    // Create directory if it doesn't exist
    $uploadDir = dirname($uploadPath);
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        // Update database
        $db = $security->getDatabase();
        $result = $db->update(
            'users',
            ['profile_picture' => $filename, 'updated_at' => date('Y-m-d H:i:s')],
            'id = ?',
            [$currentUser['id']]
        );
        
        if ($result) {
            $security->logActivity('profile_picture_updated', ['filename' => $filename]);
            jsonResponse([
                'success' => true,
                'message' => 'Profile picture updated successfully',
                'filename' => $filename,
                'url' => '../uploads/profiles/' . $filename
            ]);
        } else {
            // Remove uploaded file if database update fails
            unlink($uploadPath);
            jsonResponse(['success' => false, 'message' => 'Failed to update database'], 500);
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to upload file'], 500);
    }
}
?>
