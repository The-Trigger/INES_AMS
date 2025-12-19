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
$userId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$requestedType = strtolower($_GET['type'] ?? '');

if (!$userId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

try {
    $baseUser = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
    if (!$baseUser) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Determine user type
    $userType = 'staff';
    if ($requestedType === 'students' || $baseUser['role'] === 'student') {
        $userType = 'students';
    } elseif ($requestedType === 'lecturers' || in_array($baseUser['role'], ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'], true)) {
        $userType = 'lecturers';
    }

    $html = '';
    
    if ($userType === 'students') {
        $user = $db->fetchRow("
            SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.role, u.status as user_status
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE u.id = ?
        ", [$userId]);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit;
        }
        
        $html = '<div class="user-details"><h5>' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</h5>';
        $html .= '<p>Email: ' . htmlspecialchars($user['email']) . '</p>';
        $html .= '<p>Phone: ' . htmlspecialchars($user['phone'] ?? 'Not provided') . '</p></div>';
        
    } elseif ($userType === 'lecturers') {
        $user = $db->fetchRow("
            SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.role, u.status as user_status
            FROM lecturers t
            JOIN users u ON t.user_id = u.id
            WHERE u.id = ?
        ", [$userId]);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Lecturer not found']);
            exit;
        }
        
        $html = '<div class="user-details"><h5>' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</h5>';
        $html .= '<p>Email: ' . htmlspecialchars($user['email']) . '</p>';
        $html .= '<p>Position: ' . htmlspecialchars($user['position'] ?? 'Not specified') . '</p></div>';
        
    } else {
        // Staff/Admin
        $user = $db->fetchRow("
            SELECT u.* FROM users u WHERE u.id = ?
        ", [$userId]);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Staff member not found']);
            exit;
        }
        
        $html = '<div class="user-details"><h5>' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</h5>';
        $html .= '<p>Email: ' . htmlspecialchars($user['email']) . '</p>';
        $html .= '<p>Role: ' . htmlspecialchars($user['role']) . '</p></div>';
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'html' => $html,
        'user' => [
            'id' => (int)$baseUser['id'],
            'first_name' => $baseUser['first_name'],
            'last_name' => $baseUser['last_name'],
            'email' => $baseUser['email'],
            'role' => $baseUser['role']
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error loading user details',
        'error' => $e->getMessage()
    ]);
}