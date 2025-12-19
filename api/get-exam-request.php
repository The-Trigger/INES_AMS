<?php
require_once '../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get request ID
$requestId = $_GET['id'] ?? null;
if (!$requestId || !is_numeric($requestId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? '';

try {
    // Get user's department ID if they're a department head
    $departmentId = null;
    if (in_array(strtolower($userRole), ['department_head', 'department_secretary'])) {
        require_once '../classes/HODSecurity.php';
        $hodSecurity = new HODSecurity($db);
        $departmentId = $hodSecurity->getDepartmentId();
    }
    
    // Fetch exam request with validation
    $query = "
        SELECT er.*,
               m.name as module_name, m.code as module_code,
               c.name as class_name,
               CONCAT(u.first_name, ' ', u.last_name) as requested_by_name,
               CONCAT(lec_u.first_name, ' ', lec_u.last_name) as lecturer_name
        FROM exam_requests er
        JOIN modules m ON er.module_id = m.id
        JOIN classes c ON er.class_id = c.id
        JOIN users u ON er.requested_by = u.id
        LEFT JOIN lecturers lec ON er.lecturer_id = lec.id
        LEFT JOIN users lec_u ON lec.user_id = lec_u.id
        WHERE er.id = ?
    ";
    
    $params = [$requestId];
    
    // Add department validation for department heads
    if ($departmentId) {
        $query .= " AND er.department_id = ?";
        $params[] = $departmentId;
    }
    
    $request = $db->fetchRow($query, $params);
    
    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Request not found or access denied']);
        exit;
    }
    
    // Return request data
    echo json_encode([
        'success' => true,
        'request' => $request
    ]);
    
} catch (Exception $e) {
    error_log('Error fetching exam request: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
