<?php
require_once '../../config/config.php';

$security = new StudentSecurity();
$security->validateAccess();
$db = $security->getDatabase();
$currentUser = $security->getCurrentUser();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function out($ok, $payload = [], $code = 200) {
	http_response_code($code);
	echo json_encode(array_merge(['success' => $ok], $payload));
	exit;
}

try {
	if ($action === 'submit_exam_appeal') {
		$security->validateCSRF();
		$examId = (int)($_POST['exam_id'] ?? 0);
		$reason = trim($_POST['reason'] ?? '');
		if ($examId <= 0 || $reason === '') {
			out(false, ['message' => 'Invalid appeal data'], 400);
		}

		// Prefer grade_appeals table if available; otherwise fall back to support tickets or notifications
		$ok = false;
		try {
			$ok = $db->insert('grade_appeals', [
				'student_id' => $currentUser['id'],
				'exam_id' => $examId,
				'assignment_id' => null,
				'reason' => $reason,
				'status' => 'submitted',
				'created_at' => date('Y-m-d H:i:s')
			]);
		} catch (Exception $e) {
			// Fallback: create a support notification to student_supporter
			$recipientId = $db->fetchOne("SELECT id FROM users WHERE role = 'student_supporter' AND status = 'active' ORDER BY id ASC LIMIT 1");
			if ($recipientId) {
				try {
					$ok = $db->insert('notifications', [
						'user_id' => $recipientId,
						'type' => 'message',
						'message' => '[Exam Appeal] Student #'.$currentUser['id'].' | Exam #'.$examId.' | '.$reason,
						'created_at' => date('Y-m-d H:i:s'),
						'read_at' => null
					]);
				} catch (Exception $e2) { $ok = false; }
			}
		}

		if ($ok) {
			$security->logActivity('exam_appeal_submitted', ['exam_id' => $examId]);
			out(true, ['message' => 'Appeal submitted']);
		}
		out(false, ['message' => 'Failed to submit appeal'], 500);
	}

	if ($action === 'submit_assignment_appeal') {
		$security->validateCSRF();
		$assignmentId = (int)($_POST['assignment_id'] ?? 0);
		$reason = trim($_POST['reason'] ?? '');
		if ($assignmentId <= 0 || $reason === '') {
			out(false, ['message' => 'Invalid appeal data'], 400);
		}

		$ok = false;
		try {
			$ok = $db->insert('grade_appeals', [
				'student_id' => $currentUser['id'],
				'exam_id' => null,
				'assignment_id' => $assignmentId,
				'reason' => $reason,
				'status' => 'submitted',
				'created_at' => date('Y-m-d H:i:s')
			]);
		} catch (Exception $e) {
			$recipientId = $db->fetchOne("SELECT id FROM users WHERE role = 'student_supporter' AND status = 'active' ORDER BY id ASC LIMIT 1");
			if ($recipientId) {
				try {
					$ok = $db->insert('notifications', [
						'user_id' => $recipientId,
						'type' => 'message',
						'message' => '[Assignment Appeal] Student #'.$currentUser['id'].' | Assignment #'.$assignmentId.' | '.$reason,
						'created_at' => date('Y-m-d H:i:s'),
						'read_at' => null
					]);
				} catch (Exception $e2) { $ok = false; }
			}
		}

		if ($ok) {
			$security->logActivity('assignment_appeal_submitted', ['assignment_id' => $assignmentId]);
			out(true, ['message' => 'Appeal submitted']);
		}
		out(false, ['message' => 'Failed to submit appeal'], 500);
	}

	out(false, ['message' => 'Invalid action'], 400);
} catch (Throwable $e) {
	out(false, ['message' => 'Server error'], 500);
}


