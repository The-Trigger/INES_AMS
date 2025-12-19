<?php
// Global Search API for Staff Panel
// Set JSON response header first
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Disable output buffering issues
ob_clean();

// Custom error handler to prevent HTML output
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Don't output HTML, just log
    error_log("Search API Error [$errno]: $errstr in $errfile:$errline");
    return true; // Suppress default handler
});

// Custom exception handler
set_exception_handler(function($e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search error: ' . $e->getMessage()
    ]);
    exit;
});

// Global Search API for Staff Panel
try {
    require_once __DIR__ . '/../../config/config.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Configuration error: ' . $e->getMessage()
    ]);
    exit;
}

try {
    require_once __DIR__ . '/../../classes/Database.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database class error: ' . $e->getMessage()
    ]);
    exit;
}

// Validate access
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get database connection
$db = new Database();

// Get search term
$data = json_decode(file_get_contents('php://input'), true);
$searchTerm = trim($data['search'] ?? '');

if (strlen($searchTerm) < 3) {
    echo json_encode(['success' => false, 'message' => 'Search term must be at least 3 characters']);
    exit;
}

try {
    // Get user role and scope
    $userRole = $_SESSION['role'];
    $scope = $_SESSION['scope'] ?? [];

    $results = [];
    $limit = 10; // Limit results per category
    
    // Debug logging
    error_log("Search initiated for term: '$searchTerm' by user: " . ($_SESSION['user_id'] ?? 'unknown'));

    // Search Students (if user has access)
    if (hasSearchAccess('students')) {
        try {
            $sql = "SELECT u.first_name, u.last_name, u.email, s.registration_number, s.id as student_id,
                           c.name as class_name, d.name as department_name, f.name as faculty_name
                    FROM students s
                    JOIN users u ON s.user_id = u.id
                    LEFT JOIN classes c ON s.class_id = c.id
                    LEFT JOIN departments d ON s.department_id = d.id
                    LEFT JOIN faculties f ON s.faculty_id = f.id
                    WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR 
                           CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
                           s.registration_number LIKE ? OR u.email LIKE ?)
                    AND u.status = 'active'
                    LIMIT ?";
            
            $searchPattern = "%$searchTerm%";
            $students = $db->fetchAll($sql, [
                $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit
            ]);
            
            error_log("Student search returned: " . count($students) . " results");
            
            foreach ($students as $student) {
                $results[] = [
                'title' => $student['first_name'] . ' ' . $student['last_name'],
                'subtitle' => $student['registration_number'],
                'description' => $student['class_name'] . ' • ' . ($student['department_name'] ?? 'No Department'),
                'type' => 'Student',
                'icon' => 'user-graduate',
                'url' => getRoleUrl('students.php') . '?search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Student search error: " . $e->getMessage());
    }
}

// Search Staff/Lecturers (if user has access)
if (hasSearchAccess('lecturers')) {
    try {
        $sql = "SELECT u.first_name, u.last_name, u.email, e.employee_id, e.id as staff_id,
                       d.name as department_name, f.name as faculty_name, e.role
                FROM staff e
                JOIN users u ON e.user_id = u.id
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN faculties f ON e.faculty_id = f.id
                WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR 
                       CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
                       e.employee_id LIKE ? OR u.email LIKE ?)
                AND u.status = 'active'
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $staff = $db->fetchAll($sql, [
            $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit
        ]);
        
        foreach ($staff as $member) {
            $results[] = [
                'title' => $member['first_name'] . ' ' . $member['last_name'],
                'subtitle' => $member['employee_id'] ?? 'N/A',
                'description' => ucfirst($member['role']) . ' • ' . ($member['department_name'] ?? 'No Department'),
                'type' => ucfirst($member['role']),
                'icon' => 'chalkboard-teacher',
                'url' => getRoleUrl('staffs.php') . '?search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Staff search error: " . $e->getMessage());
    }
}

// Search Classes (if user has access)
if (hasSearchAccess('classes')) {
    try {
        $sql = "SELECT c.id, c.name, c.code, d.name as department_name, f.name as faculty_name
                FROM classes c
                LEFT JOIN departments d ON c.department_id = d.id
                LEFT JOIN faculties f ON d.faculty_id = f.id
                WHERE (c.name LIKE ? OR c.code LIKE ?)
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $classes = $db->fetchAll($sql, [$searchPattern, $searchPattern, $limit]);
        
        foreach ($classes as $class) {
            $results[] = [
                'title' => $class['name'],
                'subtitle' => $class['code'],
                'description' => ($class['department_name'] ?? 'No Department'),
                'type' => 'Class',
                'icon' => 'door-open',
                'url' => getRoleUrl('classes.php') . '?search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Class search error: " . $e->getMessage());
    }
}

// Search Modules (if user has access)
if (hasSearchAccess('modules')) {
    try {
        $sql = "SELECT m.id, m.name, m.code, m.credits, d.name as department_name
                FROM modules m
                LEFT JOIN departments d ON m.department_id = d.id
                WHERE (m.name LIKE ? OR m.code LIKE ?)
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $modules = $db->fetchAll($sql, [$searchPattern, $searchPattern, $limit]);
        
        foreach ($modules as $module) {
            $results[] = [
                'title' => $module['name'],
                'subtitle' => $module['code'],
                'description' => $module['credits'] . ' credits • ' . ($module['department_name'] ?? 'No Department'),
                'type' => 'Module',
                'icon' => 'book',
                'url' => getRoleUrl('modules.php') . '?search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Module search error: " . $e->getMessage());
    }
}

// Search Examinations (if user has access)
if (hasSearchAccess('examinations')) {
    try {
        $sql = "SELECT e.id, e.title, e.exam_type, e.exam_date, e.duration_minutes,
                       m.name as module_name, m.code as module_code, c.name as class_name
                FROM examinations e
                LEFT JOIN modules m ON e.module_id = m.id
                LEFT JOIN classes c ON e.class_id = c.id
                WHERE (e.title LIKE ? OR m.name LIKE ? OR m.code LIKE ? OR c.name LIKE ?)
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $exams = $db->fetchAll($sql, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit]);
        
        foreach ($exams as $exam) {
            $results[] = [
                'title' => $exam['title'],
                'subtitle' => $exam['exam_type'],
                'description' => ($exam['module_name'] ?? 'N/A') . ' • ' . ($exam['class_name'] ?? 'N/A') . ' • ' . date('M j, Y', strtotime($exam['exam_date'])),
                'type' => 'Exam',
                'icon' => 'clipboard-list',
                'url' => getRoleUrl('examinations.php') . '?search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Exam search error: " . $e->getMessage());
    }
}

// Search Exam Requests (if user has access)
if (hasSearchAccess('examinations')) {
    try {
        $sql = "SELECT er.id, er.exam_type, er.preferred_date, er.status,
                       m.name as module_name, m.code as module_code, c.name as class_name,
                       u.first_name, u.last_name
                FROM exam_requests er
                LEFT JOIN modules m ON er.module_id = m.id
                LEFT JOIN classes c ON er.class_id = c.id
                LEFT JOIN users u ON er.created_by = u.id
                WHERE (m.name LIKE ? OR m.code LIKE ? OR c.name LIKE ? OR 
                       CONCAT(u.first_name, ' ', u.last_name) LIKE ?)
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $requests = $db->fetchAll($sql, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit]);
        
        foreach ($requests as $request) {
            $results[] = [
                'title' => 'Exam Request',
                'subtitle' => ucfirst($request['status']),
                'description' => ($request['module_name'] ?? 'N/A') . ' • ' . ($request['class_name'] ?? 'N/A') . ' • ' . date('M j, Y', strtotime($request['preferred_date'])),
                'type' => 'Request',
                'icon' => 'clipboard-check',
                'url' => getRoleUrl('examinations.php') . '?tab=requests&search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Exam request search error: " . $e->getMessage());
    }
}

// Search Assignments (if user has access)
if (hasSearchAccess('assignments')) {
    try {
        $sql = "SELECT a.id, a.title, a.due_date, a.assignment_type,
                       m.name as module_name, m.code as module_code, c.name as class_name
                FROM assignments a
                LEFT JOIN modules m ON a.module_id = m.id
                LEFT JOIN classes c ON a.class_id = c.id
                WHERE (a.title LIKE ? OR m.name LIKE ? OR m.code LIKE ? OR c.name LIKE ?)
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $assignments = $db->fetchAll($sql, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit]);
        
        foreach ($assignments as $assignment) {
            $results[] = [
                'title' => $assignment['title'],
                'subtitle' => $assignment['assignment_type'],
                'description' => ($assignment['module_name'] ?? 'N/A') . ' • ' . ($assignment['class_name'] ?? 'N/A') . ' • Due: ' . date('M j, Y', strtotime($assignment['due_date'])),
                'type' => 'Assignment',
                'icon' => 'tasks',
                'url' => getRoleUrl('assignments.php') . '?search=' . urlencode($searchTerm)
            ];
        }
    } catch (Exception $e) {
        error_log("Assignment search error: " . $e->getMessage());
    }
}

// Search Lecturers (if user has access)
if (hasSearchAccess('lecturers')) {
    try {
        $sql = "SELECT u.id, u.first_name, u.last_name, u.email, l.employee_id,
                       d.name as department_name, f.name as faculty_name
                FROM lecturers l
                JOIN users u ON l.user_id = u.id
                LEFT JOIN departments d ON l.department_id = d.id
                LEFT JOIN faculties f ON d.faculty_id = f.id
                WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR 
                       CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
                       l.employee_id LIKE ? OR u.email LIKE ?)
                AND u.status = 'active'
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $lecturers = $db->fetchAll($sql, [
            $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit
        ]);
        
        error_log("Lecturer search returned: " . count($lecturers) . " results");
        
        foreach ($lecturers as $lecturer) {
            $results[] = [
                'title' => $lecturer['first_name'] . ' ' . $lecturer['last_name'],
                'subtitle' => $lecturer['employee_id'] ?? 'N/A',
                'description' => ($lecturer['department_name'] ?? 'No Department') . ' • ' . ($lecturer['faculty_name'] ?? 'No Faculty'),
                'type' => 'Lecturer',
                'icon' => 'chalkboard-teacher',
                'url' => getRoleUrl('lecturers.php') . '?search=' . urlencode($searchTerm) . '&id=' . $lecturer['id']
            ];
        }
    } catch (Exception $e) {
        error_log("Lecturer search error: " . $e->getMessage());
    }
}

// Search Rooms (if user has access)
if (hasSearchAccess('rooms')) {
    try {
        $sql = "SELECT r.id, r.name, r.number, r.floor, r.capacity, r.category
                FROM rooms r
                WHERE (r.name LIKE ? OR r.number LIKE ? OR r.floor LIKE ?)
                AND r.status = 'active'
                LIMIT ?";
        
        $searchPattern = "%$searchTerm%";
        $rooms = $db->fetchAll($sql, [
            $searchPattern, $searchPattern, $searchPattern, $limit
        ]);
        
        error_log("Room search returned: " . count($rooms) . " results");
        
        foreach ($rooms as $room) {
            $categoryDisplay = ucfirst(str_replace('_', ' ', $room['category']));
            $results[] = [
                'title' => $room['name'],
                'subtitle' => $room['number'],
                'description' => 'Floor: ' . ($room['floor'] ?? 'N/A') . ' • Capacity: ' . ($room['capacity'] ?? 'N/A') . ' • ' . $categoryDisplay,
                'type' => 'Room',
                'icon' => 'door-open',
                'url' => getRoleUrl('rooms.php') . '?search=' . urlencode($searchTerm) . '&id=' . $room['id']
            ];
        }
    } catch (Exception $e) {
        error_log("Room search error: " . $e->getMessage());
    }
}

// Sort results by relevance (exact matches first)
usort($results, function($a, $b) use ($searchTerm) {
    $aExact = (stripos($a['title'], $searchTerm) === 0) ? 1 : 0;
    $bExact = (stripos($b['title'], $searchTerm) === 0) ? 1 : 0;
    return $bExact - $aExact;
});

// Limit total results
$results = array_slice($results, 0, 20);

echo json_encode([
    'success' => true,
    'results' => $results,
    'total' => count($results)
]);
exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search error: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ]);
    exit;
}

// Helper functions
function hasSearchAccess($feature) {
    // Allow search for all authenticated users
    // Access control will be enforced on the individual pages
    // Supported features: students, lecturers, classes, modules, examinations, assignments, rooms
    return true;
}

function getRoleUrl($page) {
    $userRole = strtolower($_SESSION['role']);
    $roleDirectory = 'general';
    
    $roleDirectoryMap = [
        'department_head' => 'department',
        'department_secretary' => 'department',
        'ict_director' => 'ict',
        'examinator' => 'examination',
        'finance' => 'finance',
        'finance_secretary' => 'finance',
        'finance_assistant' => 'finance',
        'faculty_head' => 'faculty',
        'faculty_secretary' => 'faculty',
        'dean' => 'faculty',
        'director_laboratories' => 'laboratory',
        'lecturer' => 'lecturer',
        'senior_lecturer' => 'lecturer',
        'head_lecturer' => 'lecturer',
        'director_academics' => 'registration',
        'student_supporter' => 'student-support',
        'lecturer_supervisor' => 'supervisor',
        'blog_manager' => 'blog',
        'internal_security_officer' => 'security',
        'staff' => 'general'
    ];
    
    $roleDirectory = $roleDirectoryMap[$userRole] ?? 'general';
    return "../{$roleDirectory}/{$page}";
}
?>
