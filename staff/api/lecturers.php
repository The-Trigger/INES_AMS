<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();
$scope = getStaffScope();

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'lecturers')) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

// Allow view/edit only within department scope for HoD; admins/full access bypass
$isAll = ($scope['type'] === 'all') || in_array($user['role'], ['admin','super_admin']);
$departmentId = $scope['type'] === 'department' ? (int)$scope['id'] : null;

try {
	switch ($action) {
		case 'update':
			$lecturerId = (int)($_POST['id'] ?? 0);
			if ($lecturerId <= 0) throw new Exception('Invalid lecturer id');
			
			if (!$isAll && $departmentId) {
				$allowed = $db->fetchRow("
					SELECT DISTINCT u.id FROM users u
					JOIN modules m ON m.assigned_lecturer_id = u.id
					JOIN classes c ON m.class_id = c.id
					WHERE u.id = ? AND u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor') AND c.department_id = ?
				", [$lecturerId, $departmentId]);
				if (!$allowed) {
					throw new Exception('Not allowed to edit this lecturer');
				}
			}
			
			$update = [];
			foreach (['first_name','last_name','email','phone','status'] as $field) {
				if (isset($_POST[$field])) {
					$update[$field] = sanitize($_POST[$field]);
				}
			}
			
			if (empty($update)) throw new Exception('Nothing to update');
			$db->update('users', $update, 'id = ? AND role IN ("lecturer", "senior_lecturer", "head_lecturer", "lecturer_supervisor")', [$lecturerId]);
			echo json_encode(['success' => true]);
			break;
		
		case 'get':
			$lecturerId = (int)($_GET['id'] ?? 0);
			if ($lecturerId <= 0) throw new Exception('Invalid lecturer id');
			
			// Get lecturer details with module and class information
			$row = $db->fetchRow("
				SELECT u.*,
				       COUNT(DISTINCT m.id) as module_count,
				       COUNT(DISTINCT c.id) as class_count,
				       GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as classes_taught,
				       GROUP_CONCAT(DISTINCT d.name SEPARATOR ', ') as departments_taught
				FROM users u
				LEFT JOIN modules m ON m.assigned_lecturer_id = u.id
				LEFT JOIN classes c ON m.class_id = c.id
				LEFT JOIN departments d ON c.department_id = d.id
				WHERE u.id = ? AND u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor')
				GROUP BY u.id
			", [$lecturerId]);
			
			if (!$row) throw new Exception('Lecturer not found');
			
			// Check department access
			if (!$isAll && $departmentId) {
				$hasAccess = $db->fetchRow("
					SELECT DISTINCT u.id FROM users u
					JOIN modules m ON m.assigned_lecturer_id = u.id
					JOIN classes c ON m.class_id = c.id
					WHERE u.id = ? AND c.department_id = ?
				", [$lecturerId, $departmentId]);
				if (!$hasAccess) {
					throw new Exception('Not allowed');
				}
			}
			
			// Get modules assigned to this lecturer
			$modules = $db->fetchAll("
				SELECT m.id, m.name, m.code, c.name as class_name, d.name as department_name
				FROM modules m
				JOIN classes c ON m.class_id = c.id
				LEFT JOIN departments d ON c.department_id = d.id
				WHERE m.assigned_lecturer_id = ?
				ORDER BY m.name
			", [$lecturerId]);
			$row['modules'] = $modules;
			
			echo json_encode(['success' => true, 'data' => $row]);
			break;
		
		case 'list':
		default:
			if ($isAll) {
				$rows = $db->fetchAll("
					SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status, u.role, u.last_login, u.created_at
					FROM users u
					WHERE u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor')
					ORDER BY u.first_name
					LIMIT 500
				");
			} else {
				$rows = $db->fetchAll("
					SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.phone, u.status, u.role, u.last_login, u.created_at
					FROM users u
					JOIN modules m ON m.assigned_lecturer_id = u.id
					JOIN classes c ON m.class_id = c.id
					WHERE u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor') AND c.department_id = ?
					ORDER BY u.first_name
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

