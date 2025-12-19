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
    $query = $_GET['q'] ?? '';

    if (strlen($query) < 2) {
        echo json_encode(['success' => true, 'results' => []]);
        exit;
    }

    $searchTerm = '%' . $query . '%';
    $results = [];

    // Search students
    $students = $db->fetchAll("
        SELECT s.id, s.registration_number, u.first_name, u.last_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR s.registration_number LIKE ?
        LIMIT 5
    ", [$searchTerm, $searchTerm, $searchTerm]);

    foreach ($students as $student) {
        $results[] = [
            'type' => 'student',
            'title' => $student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['registration_number'] . ')',
            'icon' => 'fas fa-user-graduate'
        ];
    }

    // Search lecturers
    $lecturers = $db->fetchAll("
        SELECT t.id, t.employee_id, u.first_name, u.last_name
        FROM lecturers t
        JOIN users u ON t.user_id = u.id
        WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR t.employee_id LIKE ?
        LIMIT 5
    ", [$searchTerm, $searchTerm, $searchTerm]);

    foreach ($lecturers as $lecturer) {
        $results[] = [
            'type' => 'lecturer',
            'title' => $lecturer['first_name'] . ' ' . $lecturer['last_name'] . ' (' . $lecturer['employee_id'] . ')',
            'icon' => 'fas fa-chalkboard-user'
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'query' => $query,
        'results' => $results,
        'count' => count($results),
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error performing search',
        'error' => $e->getMessage()
    ]);
}