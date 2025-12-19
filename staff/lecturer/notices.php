<?php
$pageTitle = 'Notices';
$pageSubtitle = 'View and manage notices';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize security before using it
validateStaffAccess();
$security = new StaffSecurity();
$currentUser = $security->getCurrentUser();
$userRole = $currentUser['role'] ?? 'staff';
$scope = getStaffScope();
$db = $security->getDatabase();

// Get lecturer's department and faculty
$departmentId = $currentUser['department_id'] ?? null;
$facultyId = $currentUser['faculty_id'] ?? null;
$userId = $currentUser['id'];

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$noticeId = $_POST['id'] ?? $_GET['id'] ?? null;

// Handle view action first (before any other processing)
if ($action === 'view' && $noticeId) {
    try {
        // Suppress any error output that could corrupt JSON
        error_reporting(0);
        ini_set('display_errors', 0);
        
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        ob_clean(); // Clear any buffered output
        
        // Get notice details
        $notice = $db->fetchRow("
            SELECT n.*, 
                   CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
                   u.role as creator_role,
                   u.email as creator_email
            FROM notices n
            LEFT JOIN users u ON n.created_by = u.id
            WHERE n.id = ? AND n.id IN (
                SELECT DISTINCT notice_id FROM notice_targets 
                WHERE (target_type = 'department' AND target_id = ?)
                   OR (target_type = 'role' AND target_id IN (?, 'all'))
                   OR (target_type = 'faculty' AND target_id = ?)
                   OR (target_type = 'user' AND target_id = ?)
            )
        ", [$noticeId, $departmentId, $userRole, $facultyId, $userId]);
        
        if (!$notice) {
            echo json_encode(['success' => false, 'message' => 'Notice not found or access denied']);
            exit;
        }
        
        // Get notice targets
        $targets = $db->fetchAll("
            SELECT target_type, target_id 
            FROM notice_targets 
            WHERE notice_id = ?
        ", [$noticeId]);
        
        // Format targets for display
        $targetDescriptions = [];
        foreach ($targets as $target) {
            switch ($target['target_type']) {
                case 'department':
                    $dept = $db->fetchRow("SELECT name FROM departments WHERE id = ?", [$target['target_id']]);
                    $targetDescriptions[] = $dept ? "Department: {$dept['name']}" : "Department ID: {$target['target_id']}";
                    break;
                case 'faculty':
                    $fac = $db->fetchRow("SELECT name FROM faculties WHERE id = ?", [$target['target_id']]);
                    $targetDescriptions[] = $fac ? "Faculty: {$fac['name']}" : "Faculty ID: {$target['target_id']}";
                    break;
                case 'role':
                    $targetDescriptions[] = "Role: " . ucfirst($target['target_id']);
                    break;
                case 'class':
                    $class = $db->fetchRow("SELECT name FROM classes WHERE id = ?", [$target['target_id']]);
                    $targetDescriptions[] = $class ? "Class: {$class['name']}" : "Class ID: {$target['target_id']}";
                    break;
                case 'user':
                    $user = $db->fetchRow("SELECT CONCAT(first_name, ' ', last_name) as name FROM users WHERE id = ?", [$target['target_id']]);
                    $targetDescriptions[] = $user ? "User: {$user['name']}" : "User ID: {$target['target_id']}";
                    break;
            }
        }
        
        // Generate HTML content
        $html = '<div class="notice-details">';
        $html .= '<div class="row">';
        $html .= '<div class="col-md-6">';
        $html .= '<h6>Notice Information</h6>';
        $html .= '<p><strong>Title:</strong> ' . htmlspecialchars($notice['title']) . '</p>';
        $html .= '<p><strong>Created:</strong> ' . date('M j, Y H:i', strtotime($notice['created_at'])) . '</p>';
        $html .= '<p><strong>Created By:</strong> ' . htmlspecialchars($notice['created_by_name']) . ' (' . ucfirst($notice['creator_role']) . ')</p>';
        $html .= '</div>';
        $html .= '<div class="col-md-6">';
        $html .= '<h6>Audience</h6>';
        $html .= '<p>' . implode('<br>', $targetDescriptions) . '</p>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<hr>';
        $html .= '<h6>Message</h6>';
        $html .= '<div>' . nl2br(htmlspecialchars($notice['content'])) . '</div>';
        $html .= '</div>';
        
        echo json_encode(['success' => true, 'html' => $html]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    
    // Restore error reporting for the rest of the page
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $title = sanitize($_POST['title'] ?? '');
        $content = $_POST['body'] ?? '';
        $priority = sanitize($_POST['priority'] ?? 'normal');
        $recipientType = sanitize($_POST['recipient_type'] ?? 'all_students');
        $recipientIds = $_POST['recipient_ids'] ?? [];
        
        if (empty($title) || empty($content)) {
            $_SESSION['toast_message'] = 'Title and message are required';
            $_SESSION['toast_type'] = 'error';
            header('Location: notices.php?action=add');
            exit;
        }
        
        try {
            // Create notice
            $noticeId = $db->insert('notices', [
                'title' => $title,
                'content' => $content,
                'priority' => $priority,
                'created_by' => $userId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Add targets based on recipient type
            switch ($recipientType) {
                case 'all_students':
                    // Target all students in lecturer's department
                    $students = $db->fetchAll("
                        SELECT u.id 
                        FROM users u
                        JOIN students s ON s.user_id = u.id
                        JOIN classes c ON s.class_id = c.id
                        WHERE c.department_id = ?
                    ", [$departmentId]);
                    
                    foreach ($students as $student) {
                        $db->insert('notice_targets', [
                            'notice_id' => $noticeId,
                            'target_type' => 'user',
                            'target_id' => $student['id']
                        ]);
                    }
                    break;
                    
                case 'all_staff':
                    // Target all staff in lecturer's department
                    $staff = $db->fetchAll("
                        SELECT u.id 
                        FROM users u
                        WHERE u.department_id = ? AND u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'department_head', 'department_secretary')
                    ", [$departmentId]);
                    
                    foreach ($staff as $staffMember) {
                        $db->insert('notice_targets', [
                            'notice_id' => $noticeId,
                            'target_type' => 'user',
                            'target_id' => $staffMember['id']
                        ]);
                    }
                    break;
                    
                case 'class':
                    // Target specific classes
                    foreach ($recipientIds as $classId) {
                        $db->insert('notice_targets', [
                            'notice_id' => $noticeId,
                            'target_type' => 'class',
                            'target_id' => (int)$classId
                        ]);
                    }
                    break;
                    
                case 'student':
                    // Target specific students
                    foreach ($recipientIds as $studentId) {
                        $db->insert('notice_targets', [
                            'notice_id' => $noticeId,
                            'target_type' => 'user',
                            'target_id' => (int)$studentId
                        ]);
                    }
                    break;
                    
                case 'staff':
                    // Target specific staff
                    foreach ($recipientIds as $staffId) {
                        $db->insert('notice_targets', [
                            'notice_id' => $noticeId,
                            'target_type' => 'user',
                            'target_id' => (int)$staffId
                        ]);
                    }
                    break;
            }
            
            $_SESSION['toast_message'] = 'Notice created successfully';
            $_SESSION['toast_type'] = 'success';
            header('Location: notices.php');
            exit;
            
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error creating notice: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: notices.php?action=add');
            exit;
        }
    }
    
    if ($action === 'delete' && $noticeId) {
        // Validate notice belongs to user's scope
        $notice = $db->fetchRow("
            SELECT n.* FROM notices n
            JOIN notice_targets nt ON n.id = nt.notice_id
            WHERE n.id = ? AND (
                n.created_by = ? OR
                (nt.target_type = 'department' AND nt.target_id = ?) OR
                (nt.target_type = 'faculty' AND nt.target_id = ?) OR
                (nt.target_type = 'role' AND nt.target_id = ?) OR
                (nt.target_type = 'user' AND nt.target_id = ?)
            )
        ", [$noticeId, $userId, $departmentId, $facultyId, $userRole, $userId]);
        
        if (!$notice) {
            $_SESSION['toast_message'] = 'Notice not found or access denied';
            $_SESSION['toast_type'] = 'error';
            header('Location: notices.php');
            exit;
        }
        
        // Only allow deletion if user created the notice
        if ($notice['created_by'] != $userId) {
            $_SESSION['toast_message'] = 'You can only delete notices you created';
            $_SESSION['toast_type'] = 'error';
            header('Location: notices.php');
            exit;
        }
        
        try {
            // Delete notice targets first
            $db->delete('notice_targets', 'notice_id = ?', [$noticeId]);
            // Delete notice reads
            $db->delete('notice_reads', 'notice_id = ?', [$noticeId]);
            // Delete the notice
            $db->delete('notices', 'id = ?', [$noticeId]);
            
            $_SESSION['toast_message'] = 'Notice deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error deleting notice: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        
        header('Location: notices.php');
        exit;
    }
}

// Get notice settings from admin settings
$noticeEditDaysLimit = 3; // Default
$noticeDeleteDaysLimit = 3; // Default
try {
    $editSetting = $db->fetchRow("SELECT setting_value FROM settings WHERE setting_key = 'notice_edit_days_limit'");
    $deleteSetting = $db->fetchRow("SELECT setting_value FROM settings WHERE setting_key = 'notice_delete_days_limit'");
    $noticeEditDaysLimit = (int)($editSetting['setting_value'] ?? 3);
    $noticeDeleteDaysLimit = (int)($deleteSetting['setting_value'] ?? 3);
} catch (Exception $e) {
    // Use defaults if settings table doesn't exist
    error_log("Error fetching notice settings: " . $e->getMessage());
}

// Load notice data for edit form (if user created it)
$notice = null;
if ($action === 'edit' && $noticeId) {
    $notice = $db->fetchRow("
        SELECT n.* FROM notices n
        WHERE n.id = ? AND n.created_by = ?
    ", [$noticeId, $userId]);
}

$additionalJS = [];
$inlineJS = "
// Rich text editor functions
function formatText(command, value = null) {
    document.execCommand(command, false, value);
    document.getElementById('body').focus();
}

function changeFontSize(size) {
    if (size && size > 0) {
        document.execCommand('fontSize', false, '7');
        var fontElements = document.getElementsByTagName('font');
        for (var i = 0; i < fontElements.length; i++) {
            if (fontElements[i].size == '7') {
                fontElements[i].removeAttribute('size');
                fontElements[i].style.fontSize = size + 'px';
            }
        }
    }
    document.getElementById('body').focus();
}

function changeFontFamily(font) {
    if (font) {
        document.execCommand('fontName', false, font);
    }
    document.getElementById('body').focus();
}

function insertLink() {
    var url = prompt('Enter the URL:');
    if (url) {
        document.execCommand('createLink', false, url);
    }
    document.getElementById('body').focus();
}

function insertImage() {
    var url = prompt('Enter the image URL:');
    if (url) {
        var img = '<img src=\"' + url + '\" alt=\"Image\" style=\"max-width: 100%; height: auto;\" />';
        document.execCommand('insertHTML', false, img);
    }
    document.getElementById('body').focus();
}

function insertNonBreakingSpace() {
    document.execCommand('insertHTML', false, '&nbsp;');
    document.getElementById('body').focus();
}

function changeCase(caseType) {
    var selection = window.getSelection();
    if (selection.toString().length > 0) {
        var text = selection.toString();
        var newText = '';
        
        switch(caseType) {
            case 'uppercase':
                newText = text.toUpperCase();
                break;
            case 'lowercase':
                newText = text.toLowerCase();
                break;
            case 'capitalize':
                newText = text.replace(/\w\S*/g, function(txt) {
                    return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
                });
                break;
            case 'sentence':
                newText = text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
                break;
        }
        
        document.execCommand('insertText', false, newText);
    }
    document.getElementById('body').focus();
}

function toggleBorder() {
    var selection = window.getSelection();
    if (selection.rangeCount > 0) {
        var range = selection.getRangeAt(0);
        var selectedElement = range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE ? 
                            range.commonAncestorContainer : 
                            range.commonAncestorContainer.parentElement;
        
        if (selectedElement && selectedElement.style) {
            if (selectedElement.style.border) {
                selectedElement.style.border = '';
            } else {
                selectedElement.style.border = '1px solid #ccc';
                selectedElement.style.padding = '2px';
            }
        }
    }
    document.getElementById('body').focus();
}

function updateBodyTextarea() {
    var bodyElement = document.getElementById('body');
    if (bodyElement) {
        var content = bodyElement.innerHTML;
        var bodyHidden = document.getElementById('body_hidden');
        if (bodyHidden) {
            bodyHidden.value = content;
        }
    }
}

// Recipient field management
function updateRecipientFields() {
    var recipientTypeSelect = document.getElementById('recipient_type');
    if (!recipientTypeSelect) return;
    
    var recipientType = recipientTypeSelect.value;
    
    // Hide all recipient fields
    var classRecipients = document.getElementById('class_recipients');
    var studentRecipients = document.getElementById('student_recipients');
    var staffRecipients = document.getElementById('staff_recipients');
    
    if (classRecipients) classRecipients.style.display = 'none';
    if (studentRecipients) studentRecipients.style.display = 'none';
    if (staffRecipients) staffRecipients.style.display = 'none';
    
    // Show relevant field
    switch(recipientType) {
        case 'class':
            if (classRecipients) classRecipients.style.display = 'block';
            break;
        case 'student':
            if (studentRecipients) studentRecipients.style.display = 'block';
            break;
        case 'staff':
            if (staffRecipients) staffRecipients.style.display = 'block';
            break;
    }
}

function viewNotice(id) {
    fetch('notices.php?action=view&id=' + id, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.html) {
            document.getElementById('viewModalBody').innerHTML = data.html;
            new bootstrap.Modal(document.getElementById('viewModal')).show();
        } else {
            alert('Error: ' + (data.message || 'Could not load notice details'));
        }
    })
    .catch(error => {
        console.error('Error loading notice details:', error);
        alert('Error loading notice details: ' + error.message);
    });
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this notice? This action cannot be undone.')) {
        window.location.href = '?action=delete&id=' + id;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize rich text editor only if on add page
    var bodyElement = document.getElementById('body');
    if (bodyElement) {
        updateBodyTextarea();
    }
    
    // Set initial recipient field visibility only if on add page
    var recipientTypeSelect = document.getElementById('recipient_type');
    if (recipientTypeSelect) {
        updateRecipientFields();
    }
});
";

require_once '../includes/header.php';

// Get notices that are targeted to this lecturer
$notices = [];
$stats = [
    'total' => 0,
    'unread' => 0,
    'today' => 0,
    'by_source' => []
];

try {
    if ($action === 'list') {
        // Get notices that are targeted to this lecturer
        $notices = $db->fetchAll("
            SELECT n.*,
                   CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
                   u.role as creator_role,
                   nr.read_at,
                   CASE 
                       WHEN nr.read_at IS NOT NULL THEN 1
                       ELSE 0
                   END as is_read
            FROM notices n
            LEFT JOIN users u ON n.created_by = u.id
            LEFT JOIN notice_reads nr ON n.id = nr.notice_id AND nr.user_id = ?
            WHERE n.id IN (
                SELECT DISTINCT notice_id FROM notice_targets 
                WHERE (target_type = 'department' AND target_id = ?)
                   OR (target_type = 'faculty' AND target_id = ?)
                   OR (target_type = 'role' AND target_id IN (?, 'all'))
                   OR (target_type = 'user' AND target_id = ?)
            )
            ORDER BY n.created_at DESC
            LIMIT 50
        ", [$userId, $departmentId, $facultyId, $userRole, $userId]);
        
        // Mark notices as read
        $unreadNoticeIds = array_filter(array_map(function($notice) use ($userId) {
            return $notice['is_read'] == 0 ? $notice['id'] : null;
        }, $notices));
        
        if (!empty($unreadNoticeIds)) {
            $placeholders = implode(',', array_fill(0, count($unreadNoticeIds), '?'));
            $db->query("
                INSERT INTO notice_reads (notice_id, user_id, read_at) 
                VALUES " . implode(',', array_fill(0, count($unreadNoticeIds), '(?, ?, NOW())')) . "
                ON DUPLICATE KEY UPDATE read_at = NOW()
            ", array_merge(...array_map(function($noticeId) use ($userId) {
                return [$noticeId, $userId];
            }, $unreadNoticeIds)));
        }
        
        // Calculate statistics
        $totalNotices = count($notices);
        $unreadNotices = count(array_filter($notices, fn($n) => $n['is_read'] == 0));
        $todayNotices = count(array_filter($notices, fn($n) => date('Y-m-d', strtotime($n['created_at'])) == date('Y-m-d')));
        
        $noticesBySource = [
            'admin' => array_filter($notices, fn($n) => in_array($n['creator_role'], ['admin', 'super_admin'])),
            'dean' => array_filter($notices, fn($n) => $n['creator_role'] === 'dean'),
            'hod' => array_filter($notices, fn($n) => $n['creator_role'] === 'department_head'),
            'lecturer' => array_filter($notices, fn($n) => in_array($n['creator_role'], ['lecturer', 'senior_lecturer', 'head_lecturer'])),
            'other' => array_filter($notices, fn($n) => !in_array($n['creator_role'], ['admin', 'super_admin', 'dean', 'department_head', 'lecturer', 'senior_lecturer', 'head_lecturer']))
        ];
        
        $stats = [
            'total' => $totalNotices,
            'unread' => $unreadNotices,
            'today' => $todayNotices,
            'by_source' => array_map('count', $noticesBySource)
        ];
    }

} catch (Exception $e) {
    // Handle database errors gracefully
    $notices = [];
    $stats = [
        'total' => 0,
        'unread' => 0,
        'today' => 0,
        'by_source' => []
    ];
}
?>

<!-- Tab Navigation -->
<div class="row mb-4">
    <div class="col-12">
        <ul class="nav nav-tabs" id="noticesTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="received-tab" data-bs-toggle="tab" data-bs-target="#received" type="button" role="tab" aria-controls="received" aria-selected="true">
                    <i class="fas fa-inbox me-2"></i>Received Notices
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="sent-tab" data-bs-toggle="tab" data-bs-target="#sent" type="button" role="tab" aria-controls="sent" aria-selected="false">
                    <i class="fas fa-paper-plane me-2"></i>My Sent Notices
                </button>
            </li>
        </ul>
    </div>
</div>

<!-- Tab Content -->
<div class="tab-content" id="noticesTabsContent">
    <!-- Received Notices Tab -->
    <div class="tab-pane fade show active" id="received" role="tabpanel" aria-labelledby="received-tab">
        <!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title"><?php echo $stats['total']; ?></h4>
                        <p class="card-text">Total Notices</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-bullhorn fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title"><?php echo $stats['unread']; ?></h4>
                        <p class="card-text">Unread</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-envelope fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title"><?php echo $stats['today']; ?></h4>
                        <p class="card-text">Today's Notices</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-calendar-day fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title"><?php echo $stats['by_source']['admin'] ?? 0; ?></h4>
                        <p class="card-text">From Admin</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user-shield fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($action === 'add'): ?>
<!-- Create Notice Form -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-plus me-2"></i>Create New Notice
                </h5>
                <small class="opacity-75">Send a notice to your department or faculty</small>
            </div>
            <a href="?action=list" class="btn btn-light">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="?action=add">
            <div class="mb-3">
                <label for="title" class="form-label">Title *</label>
                <input type="text" class="form-control" id="title" name="title" required>
            </div>

            <div class="mb-3">
                <label for="body" class="form-label">Message *</label>
                <!-- Custom Toolbar -->
                <div class="editor-toolbar mb-2 p-2 bg-light border rounded" style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                    <!-- Undo/Redo -->
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('undo')" title="Undo">
                        <i class="fas fa-undo"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('redo')" title="Redo">
                        <i class="fas fa-redo"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Headers -->
                    <select class="form-select form-select-sm" onchange="formatText('formatBlock', this.value); this.value='';" style="width: auto;" title="Heading">
                        <option value="">Header</option>
                        <option value="h1">H1</option>
                        <option value="h2">H2</option>
                        <option value="h3">H3</option>
                        <option value="h4">H4</option>
                        <option value="h5">H5</option>
                        <option value="h6">H6</option>
                        <option value="p">Normal</option>
                    </select>
                    
                    <!-- Font Size -->
                    <select class="form-select form-select-sm" onchange="changeFontSize(parseInt(this.value)); this.value='';" style="width: auto;" title="Font Size">
                        <option value="">Size</option>
                        <option value="8">8px</option>
                        <option value="10">10px</option>
                        <option value="12">12px</option>
                        <option value="14">14px</option>
                        <option value="16">16px</option>
                        <option value="18">18px</option>
                        <option value="20">20px</option>
                        <option value="24">24px</option>
                        <option value="28">28px</option>
                        <option value="32">32px</option>
                        <option value="36">36px</option>
                        <option value="48">48px</option>
                    </select>
                    
                    <!-- Font Family -->
                    <select class="form-select form-select-sm" onchange="changeFontFamily(this.value); this.value='';" style="width: auto;" title="Font">
                        <option value="">Font</option>
                        <option value="Arial">Arial</option>
                        <option value="Times New Roman">Times</option>
                        <option value="Courier New">Courier</option>
                        <option value="Georgia">Georgia</option>
                        <option value="Verdana">Verdana</option>
                        <option value="Comic Sans MS">Comic Sans</option>
                    </select>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Text Formatting -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('bold')" title="Bold">
                        <i class="fas fa-bold"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('italic')" title="Italic">
                        <i class="fas fa-italic"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('underline')" title="Underline">
                        <i class="fas fa-underline"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('strikeThrough')" title="Strikethrough">
                        <i class="fas fa-strikethrough"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Superscript/Subscript -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('superscript')" title="Superscript">
                        X<sup>2</sup>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('subscript')" title="Subscript">
                        X<sub>2</sub>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Text Color -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Text Color">
                            <i class="fas fa-palette"></i>
                        </button>
                        <ul class="dropdown-menu p-2" style="min-width: 200px;">
                            <li class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm" style="background-color: #000000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#000000')" title="Black"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FF0000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF0000')" title="Red"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #00FF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FF00')" title="Green"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #0000FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#0000FF')" title="Blue"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FFFF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFFF00')" title="Yellow"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FF00FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF00FF')" title="Magenta"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #00FFFF; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FFFF')" title="Cyan"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FFA500; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFA500')" title="Orange"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #800080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#800080')" title="Purple"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FFC0CB; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFC0CB')" title="Pink"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #A52A2A; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#A52A2A')" title="Brown"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #808080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#808080')" title="Gray"></button>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Text Highlight -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-warning dropdown-toggle" data-bs-toggle="dropdown" title="Highlight Color">
                            <i class="fas fa-highlighter"></i>
                        </button>
                        <ul class="dropdown-menu p-2" style="min-width: 200px;">
                            <li class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm" style="background-color: #FFFF00; width: 30px; height: 30px;" onclick="formatText('backColor', '#FFFF00')" title="Yellow"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #00FF00; width: 30px; height: 30px;" onclick="formatText('backColor', '#00FF00')" title="Green"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #00FFFF; width: 30px; height: 30px;" onclick="formatText('backColor', '#00FFFF')" title="Cyan"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FF00FF; width: 30px; height: 30px;" onclick="formatText('backColor', '#FF00FF')" title="Magenta"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FFA500; width: 30px; height: 30px;" onclick="formatText('backColor', '#FFA500')" title="Orange"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #ADD8E6; width: 30px; height: 30px;" onclick="formatText('backColor', '#ADD8E6')" title="Light Blue"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FFB6C1; width: 30px; height: 30px;" onclick="formatText('backColor', '#FFB6C1')" title="Light Pink"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #98FB98; width: 30px; height: 30px;" onclick="formatText('backColor', '#98FB98')" title="Pale Green"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #F0E68C; width: 30px; height: 30px;" onclick="formatText('backColor', '#F0E68C')" title="Khaki"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #E6E6FA; width: 30px; height: 30px;" onclick="formatText('backColor', '#E6E6FA')" title="Lavender"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #FFE4B5; width: 30px; height: 30px;" onclick="formatText('backColor', '#FFE4B5')" title="Moccasin"></button>
                                <button type="button" class="btn btn-sm" style="background-color: #F5F5DC; width: 30px; height: 30px;" onclick="formatText('backColor', '#F5F5DC')" title="Beige"></button>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Alignment -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyLeft')" title="Align Left">
                        <i class="fas fa-align-left"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyCenter')" title="Align Center">
                        <i class="fas fa-align-center"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyRight')" title="Align Right">
                        <i class="fas fa-align-right"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyFull')" title="Justify">
                        <i class="fas fa-align-justify"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Lists -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('insertUnorderedList')" title="Bullet List">
                        <i class="fas fa-list-ul"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('insertOrderedList')" title="Numbered List">
                        <i class="fas fa-list-ol"></i>
                    </button>
                    
                    <!-- Indent -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('outdent')" title="Decrease Indent">
                        <i class="fas fa-outdent"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('indent')" title="Increase Indent">
                        <i class="fas fa-indent"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Insert Image -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertImage()" title="Insert Image">
                        <i class="fas fa-image"></i>
                    </button>
                    
                    <!-- Insert Horizontal Line -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('insertHorizontalRule')" title="Insert Horizontal Line">
                        <i class="fas fa-minus"></i>
                    </button>
                    
                    <!-- Insert Non-Breaking Space -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertNonBreakingSpace()" title="Insert Space">
                        <i class="fas fa-space"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Change Case -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Change Case">
                            <i class="fas fa-font"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="changeCase('uppercase'); return false;">UPPERCASE</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('lowercase'); return false;">lowercase</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('capitalize'); return false;">Capitalize Each Word</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('sentence'); return false;">Sentence case</a></li>
                        </ul>
                    </div>
                    
                    <!-- Toggle Border -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleBorder()" title="Toggle Border">
                        <i class="fas fa-border-style"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Links -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertLink()" title="Insert Link">
                        <i class="fas fa-link"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('unlink')" title="Remove Link">
                        <i class="fas fa-unlink"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Clear Formatting -->
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="formatText('removeFormat')" title="Clear Formatting">
                        <i class="fas fa-eraser"></i>
                    </button>
                </div>
                
                <!-- Content Editable Div -->
                <div id="body" contenteditable="true" style="min-height: 300px; border: 1px solid #ced4da; border-radius: 0.375rem; padding: 0.75rem; background-color: white;" onkeyup="updateBodyTextarea()"></div>
                <textarea id="body_hidden" name="body" style="display: none;" required></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="mb-3">
                        <label for="priority" class="form-label">Priority *</label>
                        <select class="form-control" id="priority" name="priority" required>
                            <option value="normal">Normal</option>
                            <option value="low">Low</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="recipient_type" class="form-label">Send To *</label>
                <select class="form-control" id="recipient_type" name="recipient_type" onchange="updateRecipientFields()" required>
                    <option value="all_students">All Students in Department</option>
                    <option value="all_staff">All Staff in Department</option>
                    <option value="class">Specific Classes</option>
                    <option value="student">Specific Students</option>
                    <option value="staff">Specific Staff</option>
                </select>
            </div>

            <div id="class_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Classes</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="5">
                        <?php 
                        // Get classes for lecturer's department
                        $classes = $db->fetchAll("SELECT id, name, code FROM classes WHERE department_id = ? ORDER BY name", [$departmentId]);
                        foreach ($classes as $class): 
                        ?>
                        <option value="<?php echo $class['id']; ?>">
                            <?php echo htmlspecialchars($class['name']); ?> (<?php echo htmlspecialchars($class['code']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>

            <div id="student_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Students</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="10">
                        <?php 
                        // Get students for lecturer's department
                        $students = $db->fetchAll("
                            SELECT u.id, u.first_name, u.last_name, s.registration_number, c.name as class_name
                            FROM users u
                            JOIN students s ON s.user_id = u.id
                            JOIN classes c ON s.class_id = c.id
                            WHERE c.department_id = ?
                            ORDER BY u.first_name, u.last_name
                        ", [$departmentId]);
                        foreach ($students as $student): 
                        ?>
                        <option value="<?php echo $student['id']; ?>">
                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                            (<?php echo htmlspecialchars($student['registration_number']); ?> - <?php echo htmlspecialchars($student['class_name']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>

            <div id="staff_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Staff</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="8">
                        <?php 
                        // Get staff for lecturer's department
                        $staff = $db->fetchAll("
                            SELECT u.id, u.first_name, u.last_name, u.role
                            FROM users u
                            WHERE u.department_id = ? AND u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'department_head', 'department_secretary')
                            ORDER BY u.first_name, u.last_name
                        ", [$departmentId]);
                        foreach ($staff as $staffMember): 
                        ?>
                        <option value="<?php echo $staffMember['id']; ?>">
                            <?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?> 
                            (<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $staffMember['role']))); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-paper-plane"></i> Send Notice
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Notices List -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-envelope me-2"></i>Notice History
                </h5>
                <small class="opacity-75">All notices targeted to you</small>
            </div>
            <div>
                <span class="badge bg-light text-dark me-2">
                    <?php echo count($notices); ?> Total
                </span>
                <?php if ($stats['unread'] > 0): ?>
                <span class="badge bg-danger">
                    <?php echo $stats['unread']; ?> Unread
                </span>
                <?php endif; ?>
                <a href="?action=add" class="btn btn-primary ms-2">
                    <i class="fas fa-plus"></i> New Notice
                </a>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($notices)): ?>
        <div class="text-center py-5">
            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No notices found</h5>
            <p class="text-muted">No notices have been sent to you yet.</p>
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Notice
            </a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="30%">Title</th>
                        <th width="15%">From</th>
                        <th width="15%">Priority</th>
                        <th width="10%">Status</th>
                        <th width="15%">Date</th>
                        <th width="10%">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notices as $index => $notice): ?>
                    <tr class="<?php echo $notice['is_read'] == 0 ? 'table-info' : ''; ?>">
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($notice['title']); ?></div>
                                    <?php if ($notice['is_read'] == 0): ?>
                                    <span class="badge bg-primary rounded-pill">New</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <small>
                                <div class="text-muted"><?php echo htmlspecialchars($notice['created_by_name']); ?></div>
                                <div class="text-muted"><?php echo ucfirst($notice['creator_role']); ?></div>
                            </small>
                        </td>
                        <td>
                            <?php
                            $priority = $notice['priority'] ?? 'normal';
                            $priorityColors = [
                                'low' => 'success',
                                'normal' => 'info', 
                                'high' => 'warning',
                                'urgent' => 'danger'
                            ];
                            ?>
                            <span class="badge bg-<?php echo $priorityColors[$priority] ?? 'info'; ?>">
                                <?php echo ucfirst($priority); ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $status = $notice['status'] ?? 'published';
                            $statusColors = [
                                'published' => 'success',
                                'draft' => 'secondary',
                                'archived' => 'dark'
                            ];
                            ?>
                            <span class="badge bg-<?php echo $statusColors[$status] ?? 'success'; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </td>
                        <td>
                            <small>
                                <?php
                                $date = new DateTime($notice['created_at']);
                                $now = new DateTime();
                                $diff = $now->diff($date);
                                
                                if ($diff->days == 0) {
                                    echo 'Today ' . $date->format('H:i');
                                } elseif ($diff->days == 1) {
                                    echo 'Yesterday ' . $date->format('H:i');
                                } elseif ($diff->days < 7) {
                                    echo $date->format('D H:i');
                                } else {
                                    echo $date->format('M j, Y');
                                }
                                ?>
                            </small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-info" onclick="viewNotice(<?php echo $notice['id']; ?>)" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php 
                                // Check if user created this notice and can delete it
                                $createdTime = strtotime($notice['created_at']);
                                $deleteDaysAgo = strtotime("-{$noticeDeleteDaysLimit} days");
                                $canDelete = $notice['created_by'] == $userId && $createdTime >= $deleteDaysAgo;
                                ?>
                                <?php if ($canDelete): ?>
                                    <button type="button" class="btn btn-outline-danger" onclick="confirmDelete(<?php echo $notice['id']; ?>)" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

    </div>
    <!-- End Received Notices Tab -->
    
    <!-- My Sent Notices Tab -->
    <div class="tab-pane fade" id="sent" role="tabpanel" aria-labelledby="sent-tab">
        <?php
        // Get notices created by this lecturer
        $sentNotices = $db->fetchAll("
            SELECT n.*,
                   COUNT(DISTINCT nt.target_id) as recipient_count
            FROM notices n
            LEFT JOIN notice_targets nt ON n.id = nt.notice_id
            WHERE n.created_by = ?
            GROUP BY n.id
            ORDER BY n.created_at DESC
        ", [$userId]);
        
        $sentStats = [
            'total' => count($sentNotices),
            'published' => count($sentNotices), // All notices are published by default
            'draft' => 0, // No draft functionality without status column
            'today' => count(array_filter($sentNotices, fn($n) => date('Y-m-d', strtotime($n['created_at'])) == date('Y-m-d')))
        ];
        ?>
        
        <!-- Sent Notices Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $sentStats['total']; ?></h4>
                                <p class="card-text">Total Sent</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-paper-plane fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $sentStats['published']; ?></h4>
                                <p class="card-text">Published</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $sentStats['draft']; ?></h4>
                                <p class="card-text">Drafts</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-edit fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $sentStats['today']; ?></h4>
                                <p class="card-text">Sent Today</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-calendar-day fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sent Notices List -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-paper-plane me-2"></i>My Sent Notices
                        </h5>
                        <small class="opacity-75">Notices you have created and sent</small>
                    </div>
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Notice
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($sentNotices)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-paper-plane fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No sent notices</h5>
                    <p class="text-muted">You haven't sent any notices yet.</p>
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Notice
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="30%">Title</th>
                                <th width="15%">Status</th>
                                <th width="15%">Priority</th>
                                <th width="15%">Recipients</th>
                                <th width="15%">Created</th>
                                <th width="5%">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sentNotices as $index => $notice): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($notice['title']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-success">
                                        Published
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $priorityColors = [
                                        'low' => 'info',
                                        'normal' => 'primary',
                                        'high' => 'warning',
                                        'urgent' => 'danger'
                                    ];
                                    $noticePriority = $notice['priority'] ?? 'normal';
                                    ?>
                                    <span class="badge bg-<?php echo $priorityColors[$noticePriority] ?? 'info'; ?>">
                                        <?php echo ucfirst($noticePriority); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $notice['recipient_count']; ?> recipient(s)
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('M j, Y H:i', strtotime($notice['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" onclick="viewNotice(<?php echo $notice['id']; ?>)" title="View">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" onclick="confirmDelete(<?php echo $notice['id']; ?>)" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- End My Sent Notices Tab -->
</div>
<!-- End Tab Content -->

<!-- View Notice Modal -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Notice Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <!-- Notice details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
<?php echo $inlineJS; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
