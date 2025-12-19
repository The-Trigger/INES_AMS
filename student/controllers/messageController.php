<?php
require_once '../../config/config.php';

$security = new StudentSecurity();
$security->validateAccess();
$db = $security->getDatabase();
$currentUser = $security->getCurrentUser();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function jsonOut($ok, $payload = [], $code = 200) {
	http_response_code($code);
	echo json_encode(array_merge(['success' => $ok], $payload));
	exit;
}

try {
	switch ($action) {
		case 'list':
			// Fetch recent messages related to the student
			// Attempt to support a common messages schema. Fallback to empty list.
			try {
				// Include direct messages and group targets relevant to the student (class, department, support, finance)
				$messages = $db->fetchAll(
					"SELECT m.*,
					        CONCAT(us.first_name, ' ', us.last_name) AS sender_name,
					        CONCAT(ur.first_name, ' ', ur.last_name) AS recipient_name
					 FROM messages m
					 LEFT JOIN users us ON us.id = m.sender_id
					 LEFT JOIN users ur ON ur.id = m.recipient_id
					 WHERE 
					       (m.sender_id = :uid OR m.recipient_id = :uid)
					   OR  (m.recipient_type = 'class' AND m.recipient_ref_id = :class_id)
					   OR  (m.recipient_type = 'department' AND m.recipient_ref_id = :dept_id)
					   OR  (m.recipient_type = 'support')
					   OR  (m.recipient_type = 'finance')
					 ORDER BY m.created_at DESC
					 LIMIT 200",
					[
						':uid' => $currentUser['id'],
						':class_id' => $security->getStudentData()['class_id'] ?? 0,
						':dept_id' => $security->getStudentData()['department_id'] ?? 0
					]
				);
			} catch (Exception $e) {
				$messages = [];
			}

			// Add derived fields
			foreach ($messages as &$m) {
				$m['created_at_human'] = isset($m['created_at']) ? timeAgo($m['created_at']) : null;
				$m['target_label'] = $m['recipient_name'] ?? null;
				$m['body'] = $m['content'] ?? ($m['message'] ?? ($m['body'] ?? ''));
				if (empty($m['target_label'])) {
					switch ($m['recipient_type'] ?? '') {
						case 'class':
							$m['target_label'] = 'My Class';
							break;
						case 'department':
							$m['target_label'] = 'Department';
							break;
						case 'support':
							$m['target_label'] = 'Student Support';
							break;
						case 'finance':
							$m['target_label'] = 'Finance';
							break;
					}
				}
			}
			jsonOut(true, ['messages' => $messages]);
			break;

		case 'send':
			$security->validateCSRF();
			$targetType = $_POST['target_type'] ?? '';
			$body = trim($_POST['message_body'] ?? '');

			if ($body === '' || $targetType === '') {
				jsonOut(false, ['message' => 'Recipient and message are required'], 400);
			}

			$insertData = [
				'sender_id' => $currentUser['id'],
				'content' => $body,
				'created_at' => date('Y-m-d H:i:s'),
				'read_at' => null
			];

			// Resolve recipient by target type
			switch ($targetType) {
				case 'department':
					$departmentId = (int)($_POST['department_id'] ?? 0);
					if ($departmentId <= 0) {
						jsonOut(false, ['message' => 'Select a department'], 400);
					}
					// Choose department head or generic inbox user for department
					$recipientId = $db->fetchOne(
						"SELECT u.id
						 FROM users u
						 JOIN departments d ON d.head_user_id = u.id
						 WHERE d.id = ?
						 LIMIT 1",
						[$departmentId]
					);
					$insertData['recipient_id'] = $recipientId ?: null;
					$insertData['recipient_type'] = 'department';
					$insertData['recipient_ref_id'] = $departmentId;
					break;

				case 'lecturer':
					$lecturerId = (int)($_POST['lecturer_id'] ?? 0);
					if ($lecturerId <= 0) {
						jsonOut(false, ['message' => 'Select a lecturer'], 400);
					}
					$recipientUser = $db->fetchOne("SELECT user_id FROM lecturers WHERE id = ?", [$lecturerId]);
					$insertData['recipient_id'] = $recipientUser ?: null;
					$insertData['recipient_type'] = 'lecturer';
					$insertData['recipient_ref_id'] = $lecturerId;
					break;

				case 'class':
					$classId = (int)($_POST['class_id'] ?? 0);
					if ($classId <= 0) {
						jsonOut(false, ['message' => 'Invalid class target'], 400);
					}
					// Route to class tutor/lecturer if exists
					$recipientId = $db->fetchOne(
						"SELECT u.id
						 FROM classes c
						 LEFT JOIN users u ON u.id = c.tutor_user_id
						 WHERE c.id = ?
						 LIMIT 1",
						[$classId]
					);
					$insertData['recipient_id'] = $recipientId ?: null;
					$insertData['recipient_type'] = 'class';
					$insertData['recipient_ref_id'] = $classId;
					break;

				case 'support':
					// Route to any active student_supporter
					$recipientId = $db->fetchOne(
						"SELECT id FROM users WHERE role = 'student_supporter' AND status = 'active' ORDER BY id ASC LIMIT 1"
					);
					$insertData['recipient_id'] = $recipientId ?: null;
					$insertData['recipient_type'] = 'support';
					$insertData['recipient_ref_id'] = null;
					break;
				case 'finance':
					// Route to finance team
					$recipientId = $db->fetchOne(
						"SELECT id FROM users 
						 WHERE role IN ('finance','finance_assistant','finance_secretary') 
						   AND status = 'active' 
						 ORDER BY id ASC LIMIT 1"
					);
					$insertData['recipient_id'] = $recipientId ?: null;
					$insertData['recipient_type'] = 'finance';
					$insertData['recipient_ref_id'] = null;
					break;

				default:
					jsonOut(false, ['message' => 'Unknown recipient type'], 400);
			}

			// Attempt insert into messages table with common columns; fall back to notifications if needed
			$inserted = false;
			try {
				$inserted = $db->insert('messages', $insertData);
			} catch (Exception $e) {
				// Fallback: save as notification to recipient
				if (!empty($insertData['recipient_id'])) {
					try {
						$inserted = $db->insert('notifications', [
							'user_id' => $insertData['recipient_id'],
							'type' => 'message',
							'message' => $body,
							'created_at' => date('Y-m-d H:i:s'),
							'read_at' => null
						]);
					} catch (Exception $e2) {
						$inserted = false;
					}
				}
			}

			if ($inserted) {
				$security->logActivity('student_message_sent', [
					'target_type' => $targetType,
					'recipient_id' => $insertData['recipient_id'] ?? null
				]);
				jsonOut(true, ['message' => 'Message sent']);
			}
			jsonOut(false, ['message' => 'Failed to send message'], 500);
			break;

		case 'checkNew':
			$count = 0;
			try {
				$count = (int)($db->fetchOne(
					"SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND read_at IS NULL",
					[$currentUser['id']]
				) ?? 0);
			} catch (Exception $e) {
				$count = 0;
			}
			jsonOut(true, ['hasNew' => $count > 0, 'count' => $count]);
			break;

		default:
			jsonOut(false, ['message' => 'Invalid action'], 400);
	}
} catch (Throwable $e) {
	jsonOut(false, ['message' => 'Server error'], 500);
}


