<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();

require_once __DIR__ . '/../../classes/RoleAccess.php';
// Messaging available to roles with 'notices' or 'reports' or 'students' features
$allowed = RoleAccess::hasAccess($user['role'], 'notices') || RoleAccess::hasAccess($user['role'], 'students') || RoleAccess::hasAccess($user['role'], 'reports');
if (!$allowed) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
	switch ($action) {
		case 'send':
			$recipientType = $_POST['recipient_type'] ?? '';
			$recipientId = $_POST['recipient_id'] ?? '';
			$body = trim($_POST['body'] ?? '');
			if (!in_array($recipientType, ['user','class','department','role']) || $recipientId === '' || $body === '') {
				throw new Exception('Invalid message');
			}
			$db->insert('messages', [
				'sender_id' => $user['id'],
				'recipient_type' => $recipientType,
				'recipient_id' => $recipientId,
				'body' => $body
			]);
			echo json_encode(['success' => true]);
			break;
		
		case 'list':
		default:
			$type = $_GET['recipient_type'] ?? 'role';
			$id = $_GET['recipient_id'] ?? ($user['role'] ?? 'lecturer');
			$rows = $db->fetchAll("
				SELECT m.*, u.first_name, u.last_name
				FROM messages m
				LEFT JOIN users u ON u.id = m.sender_id
				WHERE m.recipient_type = ? AND m.recipient_id = ?
				ORDER BY m.created_at DESC
				LIMIT 200
			", [$type, $id]);
			echo json_encode(['success' => true, 'data' => $rows]);
			break;
	}
} catch (Exception $e) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


