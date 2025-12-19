<?php
require_once '../../config/config.php';

// Check if user is staff or lecturer
$user = Auth::getCurrentUser();
$isLecturer = in_array($user['role'], ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor']);

if ($isLecturer) {
    // Use lecturer security for lecturers
    require_once '../../config/functions.php';
    $security = new LecturerSecurity();
    $security->validateAccess();
    $db = $security->getDatabase();
    $lecturerScope = true;
} else {
    // Use staff security for other staff
    validateStaffAccess();
    $security = new StaffSecurity();
    $db = $security->getDatabase();
    $scope = getStaffScope();
    $lecturerScope = false;
}

header('Content-Type: application/json');

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'students')) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

// Allow view/edit only within department scope for HoD; admins/full access bypass
if (!$lecturerScope) {
    $isAll = ($scope['type'] === 'all') || in_array($user['role'], ['admin','super_admin']);
    $departmentId = $scope['type'] === 'department' ? (int)$scope['id'] : null;
}

try {
	switch ($action) {
		case 'update':
			$studentId = (int)($_POST['id'] ?? 0);
			if ($studentId <= 0) throw new Exception('Invalid student id');
			
			if (!$isAll && $departmentId) {
				$allowed = $db->fetchRow("
					SELECT s.id FROM users s
					JOIN students st ON st.user_id = s.id
					JOIN classes c ON st.class_id = c.id
					WHERE s.id = ? AND s.role = 'student' AND c.department_id = ?
				", [$studentId, $departmentId]);
				if (!$allowed) {
					throw new Exception('Not allowed to edit this student');
				}
			}
			
			$update = [];
			foreach (['first_name','last_name','email','phone','status'] as $field) {
				if (isset($_POST[$field])) {
					$update[$field] = sanitize($_POST[$field]);
				}
			}
			$classUpdateId = null;
			if (isset($_POST['class_id'])) {
				// Ensure class belongs to same department when moving
				$newClassId = (int)$_POST['class_id'];
				if ($newClassId > 0) {
					if ($isAll) {
						$classUpdateId = $newClassId;
					} else {
						$ok = $db->fetchRow("SELECT id FROM classes WHERE id = ? AND department_id = ?", [$newClassId, $departmentId]);
						if ($ok) $classUpdateId = $newClassId;
						else throw new Exception('Class not in your department');
					}
				}
			}
			
			if (empty($update) && empty($classUpdateId)) throw new Exception('Nothing to update');
			if (!empty($update)) {
				$db->update('users', $update, 'id = ? AND role = "student"', [$studentId]);
			}
			if (!empty($classUpdateId)) {
				$db->update('students', ['class_id' => $classUpdateId], 'user_id = :uid', [':uid' => $studentId]);
			}
			echo json_encode(['success' => true]);
			break;
		
		case 'get':
			$studentId = (int)($_GET['id'] ?? 0);
			if ($studentId <= 0) throw new Exception('Invalid student id');
			$row = $db->fetchRow("
				SELECT s.*,
				       st.registration_number,
				       st.class_id,
				       st.year_of_study,
				       st.admission_date,
				       st.status as academic_status,
				       COALESCE(st.registration_number, s.username) as student_identifier,
				       c.name as class_name,
				       c.code as class_code,
				       d.name as department_name,
				       d.id as department_id,
				       f.name as faculty_name,
				       f.id as faculty_id
				FROM users s
				LEFT JOIN students st ON st.user_id = s.id
				LEFT JOIN classes c ON st.class_id = c.id
				LEFT JOIN departments d ON c.department_id = d.id
				LEFT JOIN faculties f ON d.faculty_id = f.id
				WHERE s.id = ? AND s.role = 'student'
			", [$studentId]);

			if (!$row) throw new Exception('Student not found');

			// Check access control
			if ($lecturerScope) {
				// For lecturers, check if they can access this student
				if (!$security->canAccess('student', $studentId)) {
					throw new Exception('Not allowed to view this student');
				}
			} else {
				// For staff, check department scope
				if (!$isAll && $departmentId && (int)($row['department_id'] ?? 0) !== $departmentId) {
					throw new Exception('Not allowed');
				}
			}

			echo json_encode(['success' => true, 'data' => $row]);
			break;
		
		case 'list':
		default:
			if ($isAll) {
				$rows = $db->fetchAll("
					SELECT s.id, s.first_name, s.last_name, s.email, s.phone, s.status, c.name as class_name, d.name as department_name
					FROM users s
					LEFT JOIN students st ON st.user_id = s.id
					LEFT JOIN classes c ON st.class_id = c.id
					LEFT JOIN departments d ON c.department_id = d.id
					WHERE s.role='student'
					ORDER BY s.first_name
					LIMIT 500
				");
			} else {
				$rows = $db->fetchAll("
					SELECT s.id, s.first_name, s.last_name, s.email, s.phone, s.status, c.name as class_name, d.name as department_name
					FROM users s
					JOIN students st ON st.user_id = s.id
					JOIN classes c ON st.class_id = c.id
					JOIN departments d ON c.department_id = d.id
					WHERE s.role='student' AND d.id = ?
					ORDER BY s.first_name
					LIMIT 500
				", [$departmentId]);
			}
			echo json_encode(['success' => true, 'data' => $rows]);
			break;
	}
} catch (Exception $e) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


