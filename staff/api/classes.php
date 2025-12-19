<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();
$scope = getStaffScope();

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'classes')) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$isAll = ($scope['type'] === 'all') || in_array($user['role'], ['admin','super_admin','faculty_head']);
$departmentId = $scope['type'] === 'department' ? (int)$scope['id'] : null;

try {
	switch ($action) {
		case 'create':
			$name = sanitize($_POST['name'] ?? '');
			$status = in_array($_POST['status'] ?? 'active', ['active','inactive']) ? $_POST['status'] : 'active';
			$deptId = $isAll ? (int)($_POST['department_id'] ?? 0) : $departmentId;
			if ($name === '' || !$deptId) throw new Exception('Name and department are required');
			$id = $db->insert('classes', [
				'name' => $name,
				'status' => $status,
				'department_id' => $deptId
			]);
			echo json_encode(['success' => true, 'id' => $id]);
			break;
		
		case 'update':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid id');
			$class = $db->fetchRow("SELECT * FROM classes WHERE id = ?", [$id]);
			if (!$class) throw new Exception('Class not found');
			if (!$isAll && $departmentId && (int)$class['department_id'] !== $departmentId) throw new Exception('Not allowed');
			
			$update = [];
			if (isset($_POST['name'])) $update['name'] = sanitize($_POST['name']);
			if (isset($_POST['status'])) $update['status'] = in_array($_POST['status'], ['active','inactive']) ? $_POST['status'] : $class['status'];
			if ($isAll && isset($_POST['department_id'])) $update['department_id'] = (int)$_POST['department_id'];
			if (empty($update)) throw new Exception('Nothing to update');
			$db->update('classes', $update, 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'delete':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid id');
			$class = $db->fetchRow("SELECT * FROM classes WHERE id = ?", [$id]);
			if (!$class) throw new Exception('Class not found');
			if (!$isAll && $departmentId && (int)$class['department_id'] !== $departmentId) throw new Exception('Not allowed');
			$db->delete('classes', 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'list':
		default:
			if ($isAll) {
				$rows = $db->fetchAll("
					SELECT c.*, d.name as department_name
					FROM classes c
					LEFT JOIN departments d ON c.department_id = d.id
					ORDER BY c.name
					LIMIT 500
				");
			} else {
				$rows = $db->fetchAll("
					SELECT c.*, d.name as department_name
					FROM classes c
					JOIN departments d ON c.department_id = d.id
					WHERE d.id = ?
					ORDER BY c.name
				", [$departmentId]);
			}
			echo json_encode(['success' => true, 'data' => $rows]);
			break;
	}
} catch (Exception $e) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


