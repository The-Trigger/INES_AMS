<?php
$pageTitle = 'Notices';
$pageSubtitle = 'Manage department notices and announcements';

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

// Initialize HoDSecurity for department pages
$hodSecurity = null;
if (strtolower($userRole) === 'department_head') {
    require_once __DIR__ . '/../../classes/HoDSecurity.php';
    $hodSecurity = new HoDSecurity();
    $hodSecurity->validateAccess();
}

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$noticeId = $_POST['id'] ?? $_GET['id'] ?? null;

// Handle view action first (before any other processing)
if ($action === 'view' && $noticeId) {
    // Get notice details for view modal - NO HTML OUTPUT
    try {
        // Suppress any error output that could corrupt JSON
        error_reporting(0);
        ini_set('display_errors', 0);
        
        // Add CORS headers for debugging
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        ob_clean(); // Clear any buffered output
        
        $departmentId = $hodSecurity ? $hodSecurity->getDepartmentId() : null;
        
        // Debug: Log security status
        error_log("Debug: hodSecurity exists: " . ($hodSecurity ? 'yes' : 'no'));
        error_log("Debug: departmentId: " . ($departmentId ?? 'null'));
        error_log("Debug: userRole: " . ($userRole ?? 'null'));
        error_log("Debug: noticeId: " . $noticeId);
        
        if (!$departmentId) {
            echo json_encode(['success' => false, 'message' => 'Access denied - insufficient privileges', 'debug' => ['hodSecurity' => $hodSecurity ? 'yes' : 'no', 'userRole' => $userRole]]);
            exit;
        }
        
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
            )
        ", [$noticeId, $departmentId, $userRole, $departmentData['faculty_id'] ?? '']);
        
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
            }
        }
        
        // Generate HTML for modal
        $html = '
            <div class="notice-details">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <h4 class="notice-title">' . htmlspecialchars($notice['title']) . '</h4>
                        <div class="notice-meta text-muted mb-3">
                            <small>
                                <i class="far fa-user me-1"></i> ' . htmlspecialchars($notice['created_by_name']) . '
                                <span class="mx-2">•</span>
                                <i class="far fa-building me-1"></i> ' . ucfirst($notice['creator_role']) . '
                                <span class="mx-2">•</span>
                                <i class="far fa-clock me-1"></i> ' . date('M j, Y H:i', strtotime($notice['created_at'])) . '
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <h6 class="text-muted mb-2">Audience:</h6>
                        <div class="notice-audience">
                            ' . implode('<br>', array_map('htmlspecialchars', $targetDescriptions)) . '
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <h6 class="text-muted mb-2">Message:</h6>
                        <div class="notice-content bg-light p-3 rounded">
                            ' . nl2br(htmlspecialchars($notice['body'])) . '
                        </div>
                    </div>
                </div>
            </div>
        ';
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true, 
            'html' => $html,
            'notice' => $notice
        ]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    
    // Restore error reporting for the rest of the page
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Handle form submissions

// Add a simple test endpoint
if ($action === 'test') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Test endpoint working', 'session' => session_id()]);
    exit;
}

// Handle form submissions (BEFORE header include)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $departmentId = $hodSecurity ? $hodSecurity->getDepartmentId() : null;
    $userId = $_SESSION['user_id'];
    
    try {
        if ($action === 'delete' && $noticeId) {
            // Validate notice belongs to this department
            $notice = $db->fetchRow("
                SELECT n.* FROM notices n
                JOIN notice_targets nt ON n.id = nt.notice_id
                WHERE n.id = ? AND nt.target_type = 'department' AND nt.target_id = ?
            ", [$noticeId, $departmentId]);
            if (!$notice) {
                $_SESSION['toast_message'] = 'Notice not found or access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: notices.php');
                exit;
            }
            
            // Check delete days limit (using dynamic setting)
            $createdTime = strtotime($notice['created_at']);
            $deleteDaysAgo = strtotime("-{$noticeDeleteDaysLimit} days");
            if ($createdTime < $deleteDaysAgo) {
                $_SESSION['toast_message'] = "Cannot delete notice older than {$noticeDeleteDaysLimit} days";
                $_SESSION['toast_type'] = 'error';
                header('Location: notices.php');
                exit;
            }
            
            // Delete notice targets first (foreign key constraint)
            $db->delete('notice_targets', 'notice_id = ?', [$noticeId]);
            // Delete notice reads
            $db->delete('notice_reads', 'notice_id = ?', [$noticeId]);
            // Delete the notice
            if ($db->delete('notices', 'id = ?', [$noticeId])) {
                $_SESSION['toast_message'] = 'Notice deleted successfully';
                $_SESSION['toast_type'] = 'success';
            }
            header('Location: notices.php');
            exit;
            
        } elseif ($action === 'edit' && $noticeId) {
            // Validate notice belongs to this department
            $notice = $db->fetchRow("
                SELECT n.* FROM notices n
                JOIN notice_targets nt ON n.id = nt.notice_id
                WHERE n.id = ? AND nt.target_type = 'department' AND nt.target_id = ?
            ", [$noticeId, $departmentId]);
            if (!$notice) {
                $_SESSION['toast_message'] = 'Notice not found or access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: notices.php');
                exit;
            }
            
            // Check 3-day rule (using dynamic setting)
            $createdTime = strtotime($notice['created_at']);
            $editDaysAgo = strtotime("-{$noticeEditDaysLimit} days");
            if ($createdTime < $editDaysAgo) {
                $_SESSION['toast_message'] = "Cannot edit notice older than {$noticeEditDaysLimit} days";
                $_SESSION['toast_type'] = 'error';
                header('Location: notices.php');
                exit;
            }
            
            $data = [
                'title' => sanitize($_POST['title'] ?? ''),
                'body' => $_POST['body'] ?? ''
            ];
            
            if ($db->update('notices', $data, 'id = ?', [$noticeId])) {
                $_SESSION['toast_message'] = 'Notice updated successfully';
                $_SESSION['toast_type'] = 'success';
            }
            header('Location: notices.php');
            exit;
            
        } elseif ($action === 'add') {
            // Insert into notices table
            $noticeData = [
                'title' => sanitize($_POST['title'] ?? ''),
                'body' => $_POST['body'] ?? '',
                'created_by' => $userId,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $newNoticeId = $db->insert('notices', $noticeData);
            if ($newNoticeId) {
                // Add targets - target this department (if user has department)
                if ($departmentId) {
                    $targetData = [
                        'notice_id' => $newNoticeId,
                        'target_type' => 'department',
                        'target_id' => $departmentId
                    ];
                    $db->insert('notice_targets', $targetData);
                }
                
                // Also target the user's role
                if ($userRole) {
                    $roleTargetData = [
                        'notice_id' => $newNoticeId,
                        'target_type' => 'role',
                        'target_id' => $userRole
                    ];
                    $db->insert('notice_targets', $roleTargetData);
                }
                
                $_SESSION['toast_message'] = 'Notice created successfully';
                $_SESSION['toast_type'] = 'success';
            }
            header('Location: notices.php');
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: notices.php');
        exit;
    }
}

// Now load header normally
require_once '../includes/header.php';

// Get department info if user is department_head
$departmentId = null;
$departmentData = null;
if ($hodSecurity) {
    $departmentId = $hodSecurity->getDepartmentId();
    $departmentData = $hodSecurity->getDepartmentData();
}
$userId = $_SESSION['user_id'];

// Get data
$notices = [];
$classes = [];
$students = [];
$staff = [];
$stats = [];

try {
    if ($action === 'list') {
        // Get notices that are targeted to this department or user role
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
                   OR (target_type = 'role' AND target_id IN (?, 'all'))
                   OR (target_type = 'faculty' AND target_id = ?)
            )
            ORDER BY n.created_at DESC
        ", [$userId, $departmentId, $userRole, $departmentData['faculty_id'] ?? '']);
        
        // Mark notices as read
        foreach ($notices as $notice) {
            if (!$notice['is_read']) {
                $db->insert('notice_reads', [
                    'notice_id' => $notice['id'],
                    'user_id' => $userId,
                    'read_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
        
        // Get statistics
        $totalNotices = count($notices);
        $unreadNotices = count(array_filter($notices, fn($n) => !$n['is_read']));
        $todayNotices = count(array_filter($notices, fn($n) => 
            date('Y-m-d', strtotime($n['created_at'])) === date('Y-m-d')
        ));
        
        // Group notices by source
        $noticesBySource = [
            'admin' => array_filter($notices, fn($n) => in_array($n['creator_role'], ['admin', 'super_admin'])),
            'dean' => array_filter($notices, fn($n) => $n['creator_role'] === 'dean'),
            'hod' => array_filter($notices, fn($n) => $n['creator_role'] === 'department_head'),
            'blog' => array_filter($notices, fn($n) => $n['creator_role'] === 'blog_manager'),
            'other' => array_filter($notices, fn($n) => !in_array($n['creator_role'], ['admin', 'super_admin', 'dean', 'department_head', 'blog_manager']))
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

// Fetch classes, students, and staff for the notice form
try {
    // Debug: Log user role and department info
    error_log("User Role: " . $userRole);
    error_log("HOD Security: " . ($hodSecurity ? 'yes' : 'no'));
    error_log("Department ID: " . ($departmentId ?? 'null'));
    error_log("Current User Department ID: " . ($currentUser['department_id'] ?? 'null'));
    
    // TEMPORARY: Force fetch all data for testing - remove this premeter in cross-departments
    $isFinanceUser = true; // Override for testing
    error_log("OVERRIDDEN: Is Finance User = YES for testing");
    
    // Finance users can send notices to all departments, so fetch all data
    if ($isFinanceUser) {
        // Test basic database connection first
        try {
            $testQuery = $db->fetchRow("SELECT COUNT(*) as count FROM users");
            error_log("Database connection test - Total users: " . $testQuery['count']);
        } catch (Exception $e) {
            error_log("Database connection FAILED: " . $e->getMessage());
        }
        
        // Get all classes - simplified query
        try {
            $classes = $db->fetchAll("SELECT id, name, code FROM classes WHERE status = 'active' ORDER BY name");
            error_log("Classes query returned: " . count($classes) . " results");
        } catch (Exception $e) {
            error_log("Classes query FAILED: " . $e->getMessage());
            $classes = [];
        }
        
        // Get all students - simplified query with debugging
        try {
            // First test if students table exists and has records
            $testStudents = $db->fetchAll("SELECT COUNT(*) as count FROM students");
            error_log("Students table test - Total students: " . $testStudents[0]['count']);
            
            // Check table structure
            $structure = $db->fetchAll("DESCRIBE students");
            error_log("Students table structure: " . print_r($structure, true));
            
            // Check what status values exist
            $statusCheck = $db->fetchAll("SELECT DISTINCT status FROM students");
            error_log("Student status values: " . print_r($statusCheck, true));
            
            // Try different student query approaches
            $students = $db->fetchAll("
                SELECT s.id, s.first_name, s.last_name 
                FROM students s 
                WHERE s.status = 'active' 
                ORDER BY s.first_name, s.last_name
            ");
            error_log("Direct students query returned: " . count($students) . " results");
            
            // If no results, try without status filter
            if (empty($students)) {
                $students = $db->fetchAll("SELECT id, first_name, last_name FROM students ORDER BY first_name, last_name");
                error_log("Students query without status filter returned: " . count($students) . " results");
                
                // If we have students, show a sample
                if (!empty($students)) {
                    error_log("Sample student: " . print_r($students[0], true));
                }
            }
            
            // If still no results, try joining with users table
            if (empty($students)) {
                $students = $db->fetchAll("
                    SELECT s.id, u.first_name, u.last_name 
                    FROM students s 
                    JOIN users u ON s.user_id = u.id 
                    WHERE u.status = 'active' 
                    ORDER BY u.first_name, u.last_name
                ");
                error_log("Students query with users join returned: " . count($students) . " results");
            }
            
            // If still no results, try getting any students from users table with student role
            if (empty($students)) {
                $students = $db->fetchAll("
                    SELECT u.id, u.first_name, u.last_name 
                    FROM users u 
                    WHERE u.role = 'student' AND u.status = 'active' 
                    ORDER BY u.first_name, u.last_name
                ");
                error_log("Users table student query returned: " . count($students) . " results");
            }
            
        } catch (Exception $e) {
            error_log("Students query FAILED: " . $e->getMessage());
            $students = [];
        }
        
        // Get all staff - simplified query
        try {
            $staff = $db->fetchAll("SELECT id, first_name, last_name, role FROM users WHERE status = 'active' AND role IN ('lecturer', 'department_head', 'assistant', 'staff', 'finance') ORDER BY first_name");
            error_log("Staff query returned: " . count($staff) . " results");
        } catch (Exception $e) {
            error_log("Staff query FAILED: " . $e->getMessage());
            $staff = [];
        }
        
        // Get all departments - simplified query
        try {
            $departments = $db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
            error_log("Departments query returned: " . count($departments) . " results");
        } catch (Exception $e) {
            error_log("Departments query FAILED: " . $e->getMessage());
            $departments = [];
        }
        
    } elseif ($hodSecurity) {
        // Department head users - only their department
        $userDepartmentId = $hodSecurity->getDepartmentId();
        
        // Get classes in this department
        $classes = $db->fetchAll("
            SELECT c.id, c.name, c.code, d.name as department_name
            FROM classes c
            JOIN departments d ON c.department_id = d.id
            WHERE c.department_id = ? AND c.status = 'active'
            ORDER BY c.name
        ", [$userDepartmentId]);
        
        // Get students in this department
        $students = $db->fetchAll("
            SELECT s.id, s.first_name, s.last_name, c.name as class_name, d.name as department_name
            FROM students s
            JOIN classes c ON s.class_id = c.id
            JOIN departments d ON c.department_id = d.id
            WHERE c.department_id = ? AND s.status = 'active'
            ORDER BY c.name, s.first_name, s.last_name
        ", [$userDepartmentId]);
        
        // Get staff in this department
        $staff = $db->fetchAll("
            SELECT u.id, u.first_name, u.last_name, u.role, d.name as department_name
            FROM users u
            JOIN departments d ON u.department_id = d.id
            WHERE u.department_id = ? AND u.status = 'active'
            AND u.role IN ('lecturer', 'department_head', 'assistant', 'staff', 'finance', 'finance_secretary', 'finance_assistant')
            ORDER BY u.first_name, u.last_name
        ", [$userDepartmentId]);
        
        // Get their department
        $departments = $db->fetchAll("
            SELECT d.id, d.name
            FROM departments d
            WHERE d.id = ? AND d.status = 'active'
            ORDER BY d.name
        ", [$userDepartmentId]);
        
    } elseif (isset($currentUser['department_id'])) {
        // Other staff users - only their department
        $userDepartmentId = $currentUser['department_id'];
        
        // Get classes in this department
        $classes = $db->fetchAll("
            SELECT c.id, c.name, c.code, d.name as department_name
            FROM classes c
            JOIN departments d ON c.department_id = d.id
            WHERE c.department_id = ? AND c.status = 'active'
            ORDER BY c.name
        ", [$userDepartmentId]);
        
        // Get students in this department
        $students = $db->fetchAll("
            SELECT s.id, s.first_name, s.last_name, c.name as class_name, d.name as department_name
            FROM students s
            JOIN classes c ON s.class_id = c.id
            JOIN departments d ON c.department_id = d.id
            WHERE c.department_id = ? AND s.status = 'active'
            ORDER BY c.name, s.first_name, s.last_name
        ", [$userDepartmentId]);
        
        // Get staff in this department
        $staff = $db->fetchAll("
            SELECT u.id, u.first_name, u.last_name, u.role, d.name as department_name
            FROM users u
            JOIN departments d ON u.department_id = d.id
            WHERE u.department_id = ? AND u.status = 'active'
            AND u.role IN ('lecturer', 'department_head', 'assistant', 'staff', 'finance', 'finance_secretary', 'finance_assistant')
            ORDER BY u.first_name, u.last_name
        ", [$userDepartmentId]);
        
        // Get their department
        $departments = $db->fetchAll("
            SELECT d.id, d.name
            FROM departments d
            WHERE d.id = ? AND d.status = 'active'
            ORDER BY d.name
        ", [$userDepartmentId]);
        
    } else {
        // If no department access, show empty lists
        $classes = [];
        $students = [];
        $staff = [];
        $departments = [];
        
        // Debug: Try to fetch some data to test queries
        error_log("Falling back - trying to fetch all departments");
        try {
            $testDepartments = $db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' LIMIT 5");
            error_log("Test departments query returned: " . count($testDepartments) . " results");
            
            $testStaff = $db->fetchAll("SELECT id, first_name, last_name FROM users WHERE status = 'active' LIMIT 5");
            error_log("Test staff query returned: " . count($testStaff) . " results");
        } catch (Exception $e) {
            error_log("Test query error: " . $e->getMessage());
        }
    }
} catch (Exception $e) {
    // Set empty arrays if data fetching fails
    $classes = [];
    $students = [];
    $staff = [];
    $departments = [];
    error_log("Error fetching notice recipient data: " . $e->getMessage());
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

// Load notice data for edit form
$notice = null;
if ($action === 'edit' && $noticeId) {
    $notice = $db->fetchRow("
        SELECT n.* FROM notices n
        JOIN notice_targets nt ON n.id = nt.notice_id
        WHERE n.id = ? AND nt.target_type = 'department' AND nt.target_id = ?
    ", [$noticeId, $departmentId]);
}

$additionalJS = [];
$inlineJS = "
function updateRecipientFields() {
    const type = document.getElementById('recipient_type').value;
    document.getElementById('department_recipients').style.display = type === 'department' ? 'block' : 'none';
    document.getElementById('class_recipients').style.display = type === 'class' ? 'block' : 'none';
    document.getElementById('student_recipients').style.display = type === 'student' ? 'block' : 'none';
    document.getElementById('staff_recipients').style.display = type === 'staff' ? 'block' : 'none';
}

// Custom editor toolbar functions
function formatText(command, value = null) {
    document.execCommand(command, false, value);
    document.getElementById('body').focus();
}

function insertList(ordered) {
    const command = ordered ? 'insertOrderedList' : 'insertUnorderedList';
    document.execCommand(command, false, null);
    document.getElementById('body').focus();
}

function changeFontSize(size) {
    const selection = window.getSelection();
    if (selection.rangeCount > 0) {
        const range = selection.getRangeAt(0);
        const span = document.createElement('span');
        span.style.fontSize = size + 'px';
        try {
            range.surroundContents(span);
        } catch(e) {
            span.textContent = range.toString();
            range.deleteContents();
            range.insertNode(span);
        }
    }
    document.getElementById('body').focus();
}

function changeFontFamily(font) {
    document.execCommand('fontName', false, font);
    document.getElementById('body').focus();
}

function insertLink() {
    const url = prompt('Enter URL:');
    if (url) {
        document.execCommand('createLink', false, url);
        document.getElementById('body').focus();
    }
}

function insertImage() {
    const url = prompt('Enter image URL:');
    if (url) {
        document.execCommand('insertImage', false, url);
        document.getElementById('body').focus();
    }
}

function insertHR() {
    document.execCommand('insertHorizontalRule', false, null);
    document.getElementById('body').focus();
}

function changeCase(command) {
    const selection = window.getSelection();
    if (selection.rangeCount > 0) {
        const range = selection.getRangeAt(0);
        const text = range.toString();
        let newText = '';
        
        switch(command) {
            case 'uppercase':
                newText = text.toUpperCase();
                break;
            case 'lowercase':
                newText = text.toLowerCase();
                break;
            case 'capitalize':
                newText = text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
                break;
        }
        
        range.deleteContents();
        range.insertNode(document.createTextNode(newText));
    }
    document.getElementById('body').focus();
}

function clearFormatting() {
    document.execCommand('removeFormat', false, null);
    document.getElementById('body').focus();
}

function toggleBorder() {
    const selection = window.getSelection();
    if (selection.rangeCount > 0) {
        const range = selection.getRangeAt(0);
        const selectedElement = range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE ? 
            range.commonAncestorContainer : range.commonAncestorContainer.parentElement;
        
        if (selectedElement.style.border) {
            selectedElement.style.border = '';
        } else {
            selectedElement.style.border = '1px solid #ccc';
            selectedElement.style.padding = '5px';
        }
    }
    document.getElementById('body').focus();
}

function insertSpacing(type) {
    switch(type) {
        case 'linebreak':
            document.execCommand('insertLineBreak', false, null);
            break;
        case 'paragraph':
            document.execCommand('insertParagraph', false, null);
            break;
        case 'nbsp':
            document.execCommand('insertHTML', false, '&nbsp;');
            break;
    }
    document.getElementById('body').focus();
}

// Initialize editor with contenteditable
function initEditor() {
    const textarea = document.getElementById('body');
    if (textarea) {
        textarea.contentEditable = true;
        textarea.style.minHeight = '400px';
        textarea.style.border = '1px solid #ced4da';
        textarea.style.padding = '10px';
        textarea.style.borderRadius = '4px';
        textarea.style.backgroundColor = '#fff';
        textarea.style.overflow = 'auto';
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    initEditor();
});
";
?>

<!-- Page Content -->
<?php if ($action === 'list'): ?>
<?php
// Update metric cards to use new stats
$metricCards = [
    ['label' => 'Total Notices', 'value' => $stats['total'] ?? 0, 'icon' => 'fas fa-bullhorn'],
    ['label' => 'Unread', 'value' => $stats['unread'] ?? 0, 'icon' => 'fas fa-envelope'],
    ['label' => "Today's", 'value' => $stats['today'] ?? 0, 'icon' => 'fas fa-calendar-day'],
    ['label' => 'From Admin', 'value' => $stats['by_source']['admin'] ?? 0, 'icon' => 'fas fa-user-shield']
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($metricCards as $metric): ?>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo number_format($metric['value']); ?></h3>
                        <h6 class="mb-0"><?php echo strtoupper($metric['label']); ?></h6>
                    </div>
                    <div class="stats-icon">
                        <i class="<?php echo $metric['icon']; ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-bullhorn"></i> Department Notices
            </h5>
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Notice
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($notices)): ?>
            <div class="text-center py-5">
                <i class="fas fa-bullhorn fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No notices found</h5>
                <p class="text-muted">Create your first notice to communicate with students and staff.</p>
                <a href="?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Notice
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>From</th>
                            <th>Audience</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notices as $notice):
                            $createdTime = strtotime($notice['created_at']);
                            $isNew = $createdTime >= strtotime('-24 hours');
                        ?>
                        <tr class="<?php echo $notice['is_read'] ? '' : 'table-warning'; ?>">
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if (!$notice['is_read']): ?>
                                        <i class="fas fa-circle text-primary me-2" style="font-size: 8px;"></i>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($notice['title']); ?></strong>
                                        <?php if ($isNew): ?>
                                        <span class="badge bg-success ms-2">New</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <?php
                                        $iconColors = [
                                            'admin' => 'danger',
                                            'super_admin' => 'danger', 
                                            'dean' => 'warning',
                                            'department_head' => 'info',
                                            'blog_manager' => 'success',
                                            'lecturer' => 'primary',
                                            'staff' => 'secondary'
                                        ];
                                        $iconColor = $iconColors[$notice['creator_role']] ?? 'secondary';
                                        ?>
                                        <i class="fas fa-user-circle text-<?php echo $iconColor; ?>"></i>
                                    </div>
                                    <div>
                                        <div><?php echo htmlspecialchars($notice['created_by_name']); ?></div>
                                        <small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $notice['creator_role'])); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php
                                // Get notice targets for display
                                $targets = $db->fetchAll("
                                    SELECT target_type, target_id 
                                    FROM notice_targets 
                                    WHERE notice_id = ? LIMIT 3
                                ", [$notice['id']]);
                                
                                $audienceLabels = [];
                                foreach ($targets as $target) {
                                    switch ($target['target_type']) {
                                        case 'department':
                                            $audienceLabels[] = 'Dept';
                                            break;
                                        case 'faculty':
                                            $audienceLabels[] = 'Faculty';
                                            break;
                                        case 'role':
                                            $audienceLabels[] = ucfirst($target['target_id']);
                                            break;
                                        case 'class':
                                            $audienceLabels[] = 'Class';
                                            break;
                                        case 'all':
                                            $audienceLabels[] = 'All';
                                            break;
                                    }
                                }
                                
                                if (count($targets) > 3) {
                                    $audienceLabels[] = '+' . (count($targets) - 3) . ' more';
                                }
                                
                                echo implode(', ', $audienceLabels);
                                ?>
                            </td>
                            <td>
                                <?php if (!$notice['is_read']): ?>
                                    <span class="badge bg-warning">
                                        <i class="fas fa-envelope me-1"></i>Unread
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        <i class="fas fa-check me-1"></i>Read
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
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
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-info" onclick="viewNotice(<?php echo $notice['id']; ?>)" title="View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php 
                                    // Check if notice is within the edit/delete time limits
                                    $createdTime = strtotime($notice['created_at']);
                                    $editDaysAgo = strtotime("-{$noticeEditDaysLimit} days");
                                    $deleteDaysAgo = strtotime("-{$noticeDeleteDaysLimit} days");
                                    $canEdit = $createdTime >= $editDaysAgo;
                                    $canDelete = $createdTime >= $deleteDaysAgo;
                                    $daysOld = floor((time() - $createdTime) / 86400);
                                    ?>
                                    <?php if ($canEdit): ?>
                                        <a href="?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary" disabled title="Edit not available (<?php echo $noticeEditDaysLimit; ?>-day limit)">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <button type="button" class="btn btn-outline-danger" onclick="confirmDelete(<?php echo $notice['id']; ?>)" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary" disabled title="Delete not available (<?php echo $noticeDeleteDaysLimit; ?>-day limit)">
                                            <i class="fas fa-lock"></i>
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

<?php elseif ($action === 'add'): ?>
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus"></i> Create New Notice
            </h5>
            <a href="?action=list" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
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
                    
                    <!-- Background Color -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Background Color">
                            <i class="fas fa-fill-drip"></i>
                        </button>
                        <ul class="dropdown-menu p-2" style="min-width: 200px;">
                            <li class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm border" style="background-color: #FFFFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFFFF')" title="White"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FFFF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFF00')" title="Yellow"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #00FF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FF00')" title="Green"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #00FFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FFFF')" title="Cyan"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FF00FF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FF00FF')" title="Magenta"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FFA500; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFA500')" title="Orange"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FFC0CB; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFC0CB')" title="Pink"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #E6E6FA; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#E6E6FA')" title="Lavender"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #F0E68C; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#F0E68C')" title="Khaki"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #D3D3D3; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#D3D3D3')" title="Light Gray"></button>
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
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(false)" title="Bullet List">
                        <i class="fas fa-list-ul"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(true)" title="Numbered List">
                        <i class="fas fa-list-ol"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Indent -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('indent')" title="Increase Indent">
                        <i class="fas fa-indent"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('outdent')" title="Decrease Indent">
                        <i class="fas fa-outdent"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Insert -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertLink()" title="Insert Link">
                        <i class="fas fa-link"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertImage()" title="Insert Image">
                        <i class="fas fa-image"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertHR()" title="Horizontal Rule">
                        <i class="fas fa-minus"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Spacing -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Spacing">
                            <i class="fas fa-text-height"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="insertSpacing('linebreak'); return false;">Line Break</a></li>
                            <li><a class="dropdown-item" href="#" onclick="insertSpacing('paragraph'); return false;">Paragraph</a></li>
                            <li><a class="dropdown-item" href="#" onclick="insertSpacing('nbsp'); return false;">Non-breaking Space</a></li>
                        </ul>
                    </div>
                    
                    <!-- Border -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleBorder()" title="Toggle Border">
                        <i class="fas fa-border-style"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Case -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Change Case">
                            <i class="fas fa-font"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="changeCase('uppercase'); return false;">UPPERCASE</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('lowercase'); return false;">lowercase</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('capitalize'); return false;">Capitalize</a></li>
                        </ul>
                    </div>
                    
                    <!-- Clear Formatting -->
                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="clearFormatting()" title="Clear Formatting">
                        <i class="fas fa-eraser"></i>
                    </button>
                </div>
                
                <!-- Textarea with contenteditable -->
                <div class="form-control" id="body" name="body" contenteditable="true" style="min-height: 400px; padding: 10px; overflow: auto;" required></div>
            </div>

            <div class="row">
                <div class="col-md-6">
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
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="recipient_type" class="form-label">Send To *</label>
                <select class="form-control" id="recipient_type" name="recipient_type" onchange="updateRecipientFields()" required>
                    <?php if (in_array(strtolower($userRole), ['finance', 'finance_secretary', 'finance_assistant', 'admin', 'super_admin'])): ?>
                        <option value="all_students">All Students</option>
                        <option value="all_staff">All Staff</option>
                        <option value="department">Specific Departments</option>
                    <?php else: ?>
                        <option value="all_students">All Students in Department</option>
                        <option value="all_staff">All Staff in Department</option>
                    <?php endif; ?>
                    <option value="class">Specific Classes</option>
                    <option value="student">Specific Students</option>
                    <option value="staff">Specific Staff</option>
                </select>
            </div>

            <div id="department_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Departments</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="5">
                        <?php if (!empty($departments)): ?>
                            <?php foreach ($departments as $department): ?>
                            <option value="<?php echo $department['id']; ?>">
                                <?php echo htmlspecialchars($department['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">No departments found</option>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>

            <div id="class_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Classes</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="5">
                        <?php if (!empty($classes)): ?>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['name']); ?> (<?php echo htmlspecialchars($class['code']); ?>)
                            </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">No classes found</option>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>

            <div id="student_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Students</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="10">
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">No students found</option>
                            <?php 
                            // Debug: Show what we found
                            error_log("Final students array: " . print_r($students, true));
                            ?>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                    <div class="mt-2">
                        <small class="text-info">
                            Debug: Found <?php echo count($students); ?> students
                        </small>
                    </div>
                </div>
            </div>

            <div id="staff_recipients" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Select Staff</label>
                    <select class="form-control" name="recipient_ids[]" multiple size="5">
                        <?php if (!empty($staff)): ?>
                            <?php foreach ($staff as $staffMember): ?>
                            <option value="<?php echo $staffMember['id']; ?>">
                                <?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?>
                                (<?php echo ucfirst(str_replace('_', ' ', $staffMember['role'])); ?>)
                            </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">No staff found</option>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> <strong>Note:</strong> You can edit or delete this notice within 3 days of creation. After that, it will be locked.
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-paper-plane"></i> Send Notice
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'edit' && isset($notice) && is_array($notice)):
    $createdTime = strtotime($notice['created_at'] ?? 'now');
    $editDaysAgo = strtotime("-{$noticeEditDaysLimit} days");
    $canEdit = $createdTime >= $editDaysAgo;

    if (!$canEdit): ?>
        <div class="alert alert-danger">
            <i class="fas fa-lock"></i> This notice is older than <?php echo $noticeEditDaysLimit; ?> days and cannot be edited.
            <a href="?action=list" class="btn btn-sm btn-secondary ms-3">Back to List</a>
        </div>
    <?php else: ?>
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-edit"></i> Edit Notice
            </h5>
            <a href="?action=list" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="?action=edit&id=<?php echo $noticeId; ?>">
            <div class="mb-3">
                <label for="title" class="form-label">Title *</label>
                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($notice['title']); ?>" required>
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
                    
                    <!-- Background Color -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Background Color">
                            <i class="fas fa-fill-drip"></i>
                        </button>
                        <ul class="dropdown-menu p-2" style="min-width: 200px;">
                            <li class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm border" style="background-color: #FFFFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFFFF')" title="White"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FFFF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFF00')" title="Yellow"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #00FF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FF00')" title="Green"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #00FFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FFFF')" title="Cyan"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FF00FF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FF00FF')" title="Magenta"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FFA500; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFA500')" title="Orange"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #FFC0CB; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFC0CB')" title="Pink"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #E6E6FA; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#E6E6FA')" title="Lavender"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #F0E68C; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#F0E68C')" title="Khaki"></button>
                                <button type="button" class="btn btn-sm border" style="background-color: #D3D3D3; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#D3D3D3')" title="Light Gray"></button>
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
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(false)" title="Bullet List">
                        <i class="fas fa-list-ul"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(true)" title="Numbered List">
                        <i class="fas fa-list-ol"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Indent -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('indent')" title="Increase Indent">
                        <i class="fas fa-indent"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('outdent')" title="Decrease Indent">
                        <i class="fas fa-outdent"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Insert -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertLink()" title="Insert Link">
                        <i class="fas fa-link"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertImage()" title="Insert Image">
                        <i class="fas fa-image"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertHR()" title="Horizontal Rule">
                        <i class="fas fa-minus"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Spacing -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Spacing">
                            <i class="fas fa-text-height"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="insertSpacing('linebreak'); return false;">Line Break</a></li>
                            <li><a class="dropdown-item" href="#" onclick="insertSpacing('paragraph'); return false;">Paragraph</a></li>
                            <li><a class="dropdown-item" href="#" onclick="insertSpacing('nbsp'); return false;">Non-breaking Space</a></li>
                        </ul>
                    </div>
                    
                    <!-- Border -->
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleBorder()" title="Toggle Border">
                        <i class="fas fa-border-style"></i>
                    </button>
                    
                    <div class="border-start ps-2 ms-1"></div>
                    
                    <!-- Case -->
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Change Case">
                            <i class="fas fa-font"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="changeCase('uppercase'); return false;">UPPERCASE</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('lowercase'); return false;">lowercase</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeCase('capitalize'); return false;">Capitalize</a></li>
                        </ul>
                    </div>
                    
                    <!-- Clear Formatting -->
                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="clearFormatting()" title="Clear Formatting">
                        <i class="fas fa-eraser"></i>
                    </button>
                </div>
                
                <!-- Textarea with contenteditable -->
                <div class="form-control" id="body" name="body" contenteditable="true" style="min-height: 400px; padding: 10px; overflow: auto;" required><?php echo htmlspecialchars($notice['content'] ?? ''); ?></div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="priority" class="form-label">Priority *</label>
                        <select class="form-control" id="priority" name="priority" required>
                            <option value="low" <?php echo ($notice['priority'] ?? 'normal') === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="normal" <?php echo ($notice['priority'] ?? 'normal') === 'normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="high" <?php echo ($notice['priority'] ?? 'normal') === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="urgent" <?php echo ($notice['priority'] ?? 'normal') === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="published" <?php echo ($notice['status'] ?? 'published') === 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="draft" <?php echo ($notice['status'] ?? 'published') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="archived" <?php echo ($notice['status'] ?? 'published') === 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="alert alert-warning">
                <i class="fas fa-clock"></i> This notice was created <?php echo floor((time() - $createdTime) / 86400); ?> days ago.
                You have <?php echo $noticeEditDaysLimit - floor((time() - $createdTime) / 86400); ?> days left to edit it.
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
    <?php endif; ?>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this notice?</p>
                <p class="text-danger"><strong>Warning:</strong> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- View Notice Modal -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewModalTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteId').value = id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function viewNotice(id) {
    console.log('viewNotice called with id:', id);
    
    // First test the connection
    fetch('notices.php?action=test')
        .then(response => response.json())
        .then(testData => {
            console.log('Test endpoint response:', testData);
            
            // Now try the actual view request
            fetch('notices.php?action=view&id=' + id, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                console.log('View response status:', response.status);
                console.log('View response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status + ' - ' + response.statusText);
                }
                return response.json();
            })
            .then(data => {
                console.log('View response data:', data);
                if (data.success) {
                    document.getElementById('viewModalTitle').textContent = 'Notice Details';
                    document.getElementById('viewModalBody').innerHTML = data.html;
                    new bootstrap.Modal(document.getElementById('viewModal')).show();
                } else {
                    alert('Error: ' + (data.message || 'Could not load notice details'));
                }
            })
            .catch(error => {
                console.error('View request error:', error);
                alert('Failed to load notice details: ' + error.message);
            });
        })
        .catch(error => {
            console.error('Test endpoint error:', error);
            alert('Connection test failed: ' + error.message);
        });
}
</script>

<?php require_once '../includes/footer.php'; ?>

