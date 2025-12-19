<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();
$scope = getStaffScope();

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'modules')) {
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
			$classId = (int)($_POST['class_id'] ?? 0);
			$lecturerId = (int)($_POST['assigned_lecturer_id'] ?? 0);
			$roomId = isset($_POST['room_id']) ? (int)$_POST['room_id'] : null;
			if ($name === '' || $classId <= 0) throw new Exception('Name and class are required');
			
			// Ensure class in dept scope
			if (!$isAll && $departmentId) {
				$ok = $db->fetchRow("SELECT id FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
				if (!$ok) throw new Exception('Class not in your department');
			}
			
			$moduleId = $db->insert('modules', [
				'name' => $name,
				'class_id' => $classId,
				'assigned_lecturer_id' => $lecturerId ?: null,
				'room_id' => $roomId
			]);
			
			echo json_encode(['success' => true, 'id' => $moduleId]);
			break;
		
		case 'update':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid id');
			
			$module = $db->fetchRow("SELECT m.*, c.department_id FROM modules m LEFT JOIN classes c ON m.class_id=c.id WHERE m.id = ?", [$id]);
			if (!$module) throw new Exception('Module not found');
			if (!$isAll && $departmentId && (int)($module['department_id'] ?? 0) !== $departmentId) {
				throw new Exception('Not allowed');
			}
			
			$update = [];
			foreach (['name'] as $f) if (isset($_POST[$f])) $update[$f] = sanitize($_POST[$f]);
			if (isset($_POST['class_id'])) {
				$newClass = (int)$_POST['class_id'];
				if ($newClass > 0) {
					if ($isAll) $update['class_id'] = $newClass;
					else {
						$ok = $db->fetchRow("SELECT id FROM classes WHERE id=? AND department_id=?", [$newClass, $departmentId]);
						if ($ok) $update['class_id'] = $newClass; else throw new Exception('Class not in your department');
					}
				}
			}
			if (array_key_exists('assigned_lecturer_id', $_POST)) {
				$update['assigned_lecturer_id'] = $_POST['assigned_lecturer_id'] !== '' ? (int)$_POST['assigned_lecturer_id'] : null;
			}
			if (array_key_exists('room_id', $_POST)) {
				$update['room_id'] = $_POST['room_id'] !== '' ? (int)$_POST['room_id'] : null;
			}
			if (empty($update)) throw new Exception('Nothing to update');
			
			$db->update('modules', $update, 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'assign':
			$moduleId = (int)($_POST['module_id'] ?? 0);
			$classId = (int)($_POST['class_id'] ?? 0);
			$lecturerId = (int)($_POST['lecturer_id'] ?? 0);
			$roomId = isset($_POST['room_id']) && $_POST['room_id'] !== '' ? (int)$_POST['room_id'] : null;
			$dayOfWeek = (int)($_POST['day_of_week'] ?? 1);
			$startTime = sanitize($_POST['start_time'] ?? '08:00');
			$endTime = sanitize($_POST['end_time'] ?? '09:30');
			$startDate = sanitize($_POST['start_date'] ?? date('Y-m-d'));
			$endDate = sanitize($_POST['end_date'] ?? date('Y-m-d', strtotime('+3 months')));
			$academicYear = sanitize($_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1));
			$semester = sanitize($_POST['semester'] ?? '1');
			
			if ($moduleId <= 0 || $classId <= 0) {
				throw new Exception('Module and class are required');
			}
			
			// Verify module and class belong to department
			if (!$isAll && $departmentId) {
				$module = $db->fetchRow("SELECT m.*, c.department_id FROM modules m LEFT JOIN classes c ON m.class_id=c.id WHERE m.id = ?", [$moduleId]);
				if (!$module || (int)($module['department_id'] ?? 0) !== $departmentId) {
					throw new Exception('Module not in your department');
				}
				$class = $db->fetchRow("SELECT id FROM classes WHERE id = ? AND department_id = ?", [$classId, $departmentId]);
				if (!$class) {
					throw new Exception('Class not in your department');
				}
			}
			
			// Update module assignment
			$db->update('modules', [
				'class_id' => $classId,
				'assigned_lecturer_id' => $lecturerId ?: null,
				'room_id' => $roomId
			], 'id = ?', [$moduleId]);
			
			// Insert into timetable
			$timetableData = [
				'class_id' => $classId,
				'module_id' => $moduleId,
				'teacher_id' => $lecturerId ?: 0,
				'day_of_week' => $dayOfWeek,
				'start_time' => $startTime,
				'end_time' => $endTime,
				'room_id' => $roomId,
				'start_date' => $startDate,
				'end_date' => $endDate,
				'academic_year' => $academicYear,
				'semester' => $semester,
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s')
			];
			
			// Try to insert into timetables table first, fallback to timetable
			try {
				$db->insert('timetables', [
					'class_id' => $classId,
					'module_id' => $moduleId,
					'lecturer_id' => $lecturerId ?: 0,
					'room_id' => $roomId,
					'day_of_week' => $dayOfWeek,
					'start_time' => $startTime,
					'end_time' => $endTime,
					'academic_year' => $academicYear,
					'semester' => (int)$semester,
					'status' => 'active',
					'created_at' => date('Y-m-d H:i:s')
				]);
			} catch (Exception $e) {
				// Fallback to timetable table
				$db->insert('timetable', $timetableData);
			}
			
			echo json_encode(['success' => true, 'message' => 'Module assigned and timetable updated successfully']);
			break;
		
		case 'delete':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid id');
			$module = $db->fetchRow("SELECT m.id, c.department_id FROM modules m LEFT JOIN classes c ON m.class_id=c.id WHERE m.id = ?", [$id]);
			if (!$module) throw new Exception('Module not found');
			if (!$isAll && $departmentId && (int)($module['department_id'] ?? 0) !== $departmentId) {
				throw new Exception('Not allowed');
			}
			$db->delete('modules', 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'list':
		default:
			if ($isAll) {
				$rows = $db->fetchAll("
					SELECT m.id, m.name, m.class_id, m.assigned_lecturer_id, m.room_id,
						c.name as class_name,
						CONCAT(u.first_name,' ',u.last_name) as lecturer_name
					FROM modules m
					LEFT JOIN classes c ON m.class_id = c.id
					LEFT JOIN users u ON m.assigned_lecturer_id = u.id
					ORDER BY m.name
					LIMIT 500
				");
			} else {
				$rows = $db->fetchAll("
					SELECT m.id, m.name, m.class_id, m.assigned_lecturer_id, m.room_id,
						c.name as class_name,
						CONCAT(u.first_name,' ',u.last_name) as lecturer_name
					FROM modules m
					JOIN classes c ON m.class_id = c.id
					LEFT JOIN users u ON m.assigned_lecturer_id = u.id
					WHERE c.department_id = ?
					ORDER BY m.name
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


