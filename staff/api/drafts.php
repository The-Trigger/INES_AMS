<?php
/**
 * Staff API - Drafts Management
 * Handles AJAX requests for draft operations
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

require_once 'functions.php';

// Validate access
validateStaffAccess();

$security = new StaffSecurity();
$currentUser = $security->getCurrentUser();
$db = $security->getDatabase();

// Validate CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            handleListDrafts($db, $currentUser);
            break;
            
        case 'view':
            handleViewDraft($db, $currentUser);
            break;
            
        case 'create':
            handleCreateDraft($db, $currentUser, $security);
            break;
            
        case 'update':
            handleUpdateDraft($db, $currentUser, $security);
            break;
            
        case 'submit':
            handleSubmitDraft($db, $currentUser, $security);
            break;
            
        case 'delete':
            handleDeleteDraft($db, $currentUser, $security);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log('Staff Drafts API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}

function handleListDrafts($db, $currentUser) {
    $page = (int)($_GET['page'] ?? 1);
    $perPage = (int)($_GET['per_page'] ?? 20);
    $search = $_GET['search'] ?? '';
    $type = $_GET['type'] ?? '';
    $status = $_GET['status'] ?? '';
    
    $offset = ($page - 1) * $perPage;
    
    $whereConditions = ['user_id = ?'];
    $params = [$currentUser['id']];
    
    if (!empty($search)) {
        $whereConditions[] = '(title LIKE ? OR content LIKE ?)';
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    
    if (!empty($type)) {
        $whereConditions[] = 'type = ?';
        $params[] = $type;
    }
    
    if (!empty($status)) {
        $whereConditions[] = 'status = ?';
        $params[] = $status;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count
    $totalCount = $db->count('staff_drafts', $whereClause, $params);
    
    // Get drafts
    $drafts = $db->fetchAll(
        "SELECT * FROM staff_drafts 
         WHERE {$whereClause} 
         ORDER BY updated_at DESC
         LIMIT {$offset}, {$perPage}",
        $params
    );
    
    echo json_encode([
        'success' => true,
        'data' => $drafts,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $totalCount,
            'total_pages' => ceil($totalCount / $perPage)
        ]
    ]);
}

function handleViewDraft($db, $currentUser) {
    $draftId = (int)($_GET['id'] ?? 0);
    
    if (!$draftId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Draft ID required']);
        return;
    }
    
    $draft = $db->fetchRow(
        "SELECT * FROM staff_drafts WHERE id = ? AND user_id = ?",
        [$draftId, $currentUser['id']]
    );
    
    if (!$draft) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Draft not found']);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'draft' => $draft
    ]);
}

function handleCreateDraft($db, $currentUser, $security) {
    $requiredFields = ['title', 'content', 'type'];
    $errors = [];
    
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
        return;
    }
    
    $draftData = [
        'user_id' => $currentUser['id'],
        'title' => sanitizeInput($_POST['title']),
        'content' => sanitizeInput($_POST['content']),
        'type' => sanitizeInput($_POST['type']),
        'status' => 'draft',
        'scope_type' => $security->getAssignedScope()['type'],
        'scope_id' => $security->getAssignedScope()['id'],
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $draftId = $db->insert('staff_drafts', $draftData);
    
    if ($draftId) {
        $security->logActivity('draft_created', [
            'draft_id' => $draftId,
            'title' => $draftData['title'],
            'type' => $draftData['type']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Draft created successfully',
            'draft_id' => $draftId
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create draft']);
    }
}

function handleUpdateDraft($db, $currentUser, $security) {
    $draftId = (int)($_POST['draft_id'] ?? 0);
    
    if (!$draftId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Draft ID required']);
        return;
    }
    
    // Verify draft belongs to user
    $draft = $db->fetchRow(
        "SELECT * FROM staff_drafts WHERE id = ? AND user_id = ? AND status = 'draft'",
        [$draftId, $currentUser['id']]
    );
    
    if (!$draft) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Draft not found or cannot be edited']);
        return;
    }
    
    $updateData = [
        'title' => sanitizeInput($_POST['title']),
        'content' => sanitizeInput($_POST['content']),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $updated = $db->update('staff_drafts', $updateData, 'id = ?', [$draftId]);
    
    if ($updated) {
        $security->logActivity('draft_updated', [
            'draft_id' => $draftId,
            'title' => $updateData['title']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Draft updated successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update draft']);
    }
}

function handleSubmitDraft($db, $currentUser, $security) {
    $draftId = (int)($_POST['draft_id'] ?? 0);
    
    if (!$draftId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Draft ID required']);
        return;
    }
    
    // Verify draft belongs to user and is in draft status
    $draft = $db->fetchRow(
        "SELECT * FROM staff_drafts WHERE id = ? AND user_id = ? AND status = 'draft'",
        [$draftId, $currentUser['id']]
    );
    
    if (!$draft) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Draft not found or cannot be submitted']);
        return;
    }
    
    $updated = $db->update('staff_drafts', 
        ['status' => 'pending', 'submitted_at' => date('Y-m-d H:i:s')], 
        'id = ?', 
        [$draftId]
    );
    
    if ($updated) {
        $security->logActivity('draft_submitted', [
            'draft_id' => $draftId,
            'title' => $draft['title']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Draft submitted for approval'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to submit draft']);
    }
}

function handleDeleteDraft($db, $currentUser, $security) {
    $draftId = (int)($_POST['draft_id'] ?? 0);
    
    if (!$draftId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Draft ID required']);
        return;
    }
    
    // Verify draft belongs to user and is in draft status
    $draft = $db->fetchRow(
        "SELECT * FROM staff_drafts WHERE id = ? AND user_id = ? AND status = 'draft'",
        [$draftId, $currentUser['id']]
    );
    
    if (!$draft) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Draft not found or cannot be deleted']);
        return;
    }
    
    $deleted = $db->delete('staff_drafts', 'id = ?', [$draftId]);
    
    if ($deleted) {
        $security->logActivity('draft_deleted', [
            'draft_id' => $draftId,
            'title' => $draft['title']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Draft deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to delete draft']);
    }
}
?>
