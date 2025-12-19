<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();

require_once __DIR__ . '/../../classes/RoleAccess.php';
if (!RoleAccess::hasAccess($user['role'], 'notices')) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
	switch ($action) {
		case 'create':
			$title = sanitize($_POST['title'] ?? '');
			$body = $_POST['body'] ?? '';
			$targets = $_POST['targets'] ?? [];
			
			if ($title === '' || $body === '') {
				throw new Exception('Title and body are required');
			}
			
			$db->beginTransaction();
			$noticeId = $db->insert('notices', [
				'title' => $title,
				'body' => $body,
				'created_by' => $user['id']
			]);
			
			if (!empty($targets) && is_array($targets)) {
				foreach ($targets as $t) {
					// expected format: type:id (e.g., role:lecturer or department:3)
					if (strpos($t, ':') !== false) {
						list($type, $id) = explode(':', $t, 2);
						$type = trim($type);
						$id = trim($id);
						if (in_array($type, ['faculty','department','class','role']) && $id !== '') {
							$db->insert('notice_targets', [
								'notice_id' => $noticeId,
								'target_type' => $type,
								'target_id' => $id
							]);
						}
					}
				}
			}
			
			$db->commit();
			echo json_encode(['success' => true]);
			break;
		
		case 'mark_read':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid notice id');
			$db->insert('notice_reads', [
				'notice_id' => $id,
				'user_id' => $user['id']
			]);
			echo json_encode(['success' => true]);
			break;
		
		case 'delete':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid notice id');
			// Allow delete for creator or admins
			if ($user['id'] !== (int)($db->fetchRow("SELECT created_by FROM notices WHERE id = ?", [$id])['created_by'] ?? 0)
				&& !in_array($user['role'], ['admin','super_admin'])) {
				throw new Exception('Not authorized to delete');
			}
			$db->delete('notices', 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'list':
		default:
			// Simple list, can be enhanced to filter by user scope/role
			$rows = $db->fetchAll("
				SELECT n.*, 
					(SELECT COUNT(*) FROM notice_reads nr WHERE nr.notice_id = n.id AND nr.user_id = ?) as is_read
				FROM notices n
				ORDER BY n.created_at DESC
				LIMIT 300
			", [$user['id']]);
			
			echo json_encode(['success' => true, 'data' => $rows]);
			break;
	}
} catch (Exception $e) {
	if ($db->inTransaction()) $db->rollback();
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


