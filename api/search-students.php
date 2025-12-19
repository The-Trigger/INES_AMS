<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

$db = new Database();
$search = $_GET['q'] ?? '';
$class_id = $_GET['class_id'] ?? null;
$limit = 10;

if (strlen($search) < 2) {
    jsonResponse(['success' => true, 'students' => []]);
}

try {
    $where = "u.role = 'student'";
    $params = [];
    
    // Search by name, registration number, or student ID
    $searchTerm = '%' . $search . '%';
    $where .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.registration_number LIKE ? OR u.id LIKE ?)";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    
    // Filter by class if provided
    if ($class_id) {
        $where .= " AND s.class_id = ?";
        $params[] = $class_id;
    }
    
    $query = "
        SELECT u.id, u.first_name, u.last_name, s.registration_number, 
               s.id as student_id, c.name as class_name, d.name as department_name
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN departments d ON s.department_id = d.id
        WHERE $where
        LIMIT $limit
    ";
    
    $students = $db->fetchAll($query, $params);
    
    $results = [];
    foreach ($students as $student) {
        $results[] = [
            'id' => $student['id'],
            'student_id' => $student['student_id'],
            'name' => $student['first_name'] . ' ' . $student['last_name'],
            'registration_number' => $student['registration_number'],
            'class_name' => $student['class_name'],
            'department_name' => $student['department_name'],
            'display' => $student['first_name'] . ' ' . $student['last_name'] . ' (' . ($student['registration_number'] ?? 'ID: ' . $student['id']) . ')'
        ];
    }
    
    jsonResponse(['success' => true, 'students' => $results]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
?>
