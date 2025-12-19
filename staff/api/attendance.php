<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();
$scope = getStaffScope();

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'attendance')) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$isAll = ($scope['type'] === 'all') || in_array($user['role'], ['admin','super_admin','faculty_head']);
$departmentId = $scope['type'] === 'department' ? (int)$scope['id'] : null;

try {
	switch ($action) {
		case 'create_manual':
			$type = $_POST['attendance_type'] ?? 'class'; // class or lecturer
			$status = $_POST['status'] ?? 'present';
			$studentId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
			$classId = isset($_POST['class_id']) ? (int)$_POST['class_id'] : null;
			$moduleId = isset($_POST['module_id']) ? (int)$_POST['module_id'] : null;
			
			if ($studentId <= 0 || !in_array($status, ['present','late','partial','absent'])) {
				throw new Exception('Invalid data');
			}
			
			// Scope check: ensure student in department if HoD
			if (!$isAll && $departmentId) {
				$ok = $db->fetchRow("
					SELECT s.id FROM users s
					JOIN classes c ON s.class_id = c.id
					WHERE s.id = ? AND s.role='student' AND c.department_id = ?
				", [$studentId, $departmentId]);
				if (!$ok) throw new Exception('Student not in your department');
			}
			
			$db->insert('attendance_logs', [
				'user_id' => $studentId,
				'user_type' => 'student',
				'attendance_type' => $type,
				'module_id' => $moduleId,
				'class_id' => $classId,
				'method' => 'manual',
				'device_id' => null,
				'status' => $status,
				'check_in_time' => date('Y-m-d H:i:s'),
				'created_at' => date('Y-m-d H:i:s')
			]);
			
			echo json_encode(['success' => true]);
			break;
		
		case 'list':
		default:
			$params = [];
			$where = ['1=1'];
			
			if (!$isAll && $departmentId) {
				$where[] = "EXISTS (SELECT 1 FROM users su JOIN classes sc ON su.class_id = sc.id WHERE su.id = al.user_id AND sc.department_id = ?)";
				$params[] = $departmentId;
			}
			
			if (!empty($_GET['class_id'])) {
				$where[] = 'al.class_id = ?';
				$params[] = (int)$_GET['class_id'];
			}
			if (!empty($_GET['module_id'])) {
				$where[] = 'al.module_id = ?';
				$params[] = (int)$_GET['module_id'];
			}
			if (!empty($_GET['date'])) {
				$where[] = 'DATE(al.created_at) = ?';
				$params[] = $_GET['date'];
			} else {
				$where[] = 'DATE(al.created_at) = CURDATE()';
			}
			
			$whereSql = implode(' AND ', $where);
			$rows = $db->fetchAll("
				SELECT al.*, u.first_name, u.last_name, c.name as class_name, m.name as module_name
				FROM attendance_logs al
				LEFT JOIN users u ON u.id = al.user_id
				LEFT JOIN classes c ON c.id = al.class_id
				LEFT JOIN modules m ON m.id = al.module_id
				WHERE {$whereSql}
				ORDER BY al.created_at DESC
				LIMIT 500
			", $params);
			
			echo json_encode(['success' => true, 'data' => $rows]);
			break;
	}
} catch (Exception $e) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


