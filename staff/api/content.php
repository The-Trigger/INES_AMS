<?php
require_once '../../config/config.php';
validateStaffAccess();

header('Content-Type: application/json');

$security = new StaffSecurity();
$db = $security->getDatabase();
$user = $security->getCurrentUser();

$type = $_GET['type'] ?? $_POST['type'] ?? '';
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

// Map content types to tables and allowed roles/features
$map = [
	'blog' => ['table' => 'blog_posts', 'feature' => 'blog'],
	'news' => ['table' => 'news_posts', 'feature' => 'news'],
	'gallery' => ['table' => 'gallery_items', 'feature' => 'gallery']
];

if (!isset($map[$type])) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => 'Invalid content type']);
	exit;
}

require_once __DIR__ . '/../../classes/RoleAccess.php';
$feature = $map[$type]['feature'];
if (!RoleAccess::hasAccess($user['role'], $feature)) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Access denied']);
	exit;
}

$table = $map[$type]['table'];

try {
	switch ($action) {
		case 'create':
			$title = sanitize($_POST['title'] ?? '');
			$summary = sanitize($_POST['summary'] ?? '');
			$body = $_POST['body'] ?? '';
			$status = in_array($_POST['status'] ?? 'draft', ['draft','published']) ? $_POST['status'] : 'draft';
			
			if ($type === 'gallery') {
				$filePath = null;
				$fileType = 'image';
				if (!empty($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
					$uploaded = uploadFile($_FILES['image'], 'uploads/gallery/');
					if ($uploaded === false) {
						throw new Exception('Image upload failed');
					}
					$filePath = 'uploads/gallery/' . $uploaded;
					// Determine file type based on extension
					$ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
					$videoExts = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm'];
					if (in_array($ext, $videoExts)) {
						$fileType = 'video';
					}
				} else {
					throw new Exception('Image is required');
				}
				$newId = $db->insert($table, [
					'title' => $title,
					'file_path' => $filePath,
					'type' => $fileType,
					'created_by' => $user['id']
				]);
			} else {
				$slug = generateSlug($title) . '-' . substr(md5(uniqid('', true)), 0, 6);
				$data = [
					'title' => $title,
					'slug' => $slug,
					'body' => $body,
					'status' => $status,
					'created_by' => $user['id']
				];
				if ($type === 'news' && !empty($summary)) {
					$data['summary'] = $summary;
				}
				$newId = $db->insert($table, $data);
			}
			
			echo json_encode(['success' => true, 'id' => $newId ?? null]);
			break;
		
		case 'update':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid ID');
			
			$update = [];
			if ($type === 'gallery') {
				if (isset($_POST['title'])) $update['title'] = sanitize($_POST['title']);
				if (!empty($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
					$uploaded = uploadFile($_FILES['image'], 'uploads/gallery/');
					if ($uploaded === false) {
						throw new Exception('Image upload failed');
					}
					$update['file_path'] = 'uploads/gallery/' . $uploaded;
					// Determine file type based on extension
					$ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
					$videoExts = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm'];
					$update['type'] = in_array($ext, $videoExts) ? 'video' : 'image';
				}
			} else {
				if (isset($_POST['title'])) $update['title'] = sanitize($_POST['title']);
				if (isset($_POST['body'])) $update['body'] = $_POST['body'];
				if ($type === 'news' && isset($_POST['summary'])) $update['summary'] = sanitize($_POST['summary']);
				if (isset($_POST['status'])) $update['status'] = in_array($_POST['status'], ['draft','published']) ? $_POST['status'] : 'draft';
			}
			
			if (empty($update)) throw new Exception('Nothing to update');
			
			$db->update($table, $update, 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'get':
			$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid ID');
			
			$post = $db->fetchRow("SELECT * FROM {$table} WHERE id = ?", [$id]);
			if (!$post) {
				throw new Exception('Post not found');
			}
			
			echo json_encode(['success' => true, 'post' => $post]);
			break;
		
		case 'delete':
			$id = (int)($_POST['id'] ?? 0);
			if ($id <= 0) throw new Exception('Invalid ID');
			$db->delete($table, 'id = ?', [$id]);
			echo json_encode(['success' => true]);
			break;
		
		case 'list':
		default:
			$rows = $db->fetchAll("SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 500");
			echo json_encode(['success' => true, 'data' => $rows]);
			break;
	}
} catch (Exception $e) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


