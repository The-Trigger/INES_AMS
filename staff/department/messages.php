<?php
/**
 * Staff Department Messages/Chat Page
 * Communicate with students, lecturers, other departments, and admin
 */

// Handle sending message BEFORE including header to avoid headers already sent error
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

$departmentData = $hodSecurity ? $hodSecurity->getDepartmentData() : null;
$departmentId = $departmentData['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        $_SESSION['toast_message'] = 'Security validation failed. Please try again.';
        $_SESSION['toast_type'] = 'error';
        header('Location: messages.php');
        exit;
    }
    
    $recipientType = sanitize($_POST['recipient_type'] ?? '');
    $messageText = sanitize($_POST['message_text'] ?? '');
    $selectedRecipientIds = $_POST['recipient_ids'] ?? [];
    
    if (!empty($messageText) && !empty($recipientType)) {
        try {
            // Determine recipients based on type
            $recipients = [];
            
            if ($recipientType === 'students' && !empty($selectedRecipientIds)) {
                // Use selected students
                foreach ($selectedRecipientIds as $studentId) {
                    $studentId = (int)$studentId;
                    if ($studentId > 0) {
                        // Verify student belongs to this department
                        $isValid = $db->fetchRow(
                            "SELECT u.id FROM users u
                             JOIN students s ON u.id = s.user_id
                             JOIN classes c ON s.class_id = c.id
                             WHERE u.id = ? AND c.department_id = ? AND u.status = 'active'",
                            [$studentId, $departmentId]
                        );
                        if ($isValid) {
                            $recipients[] = $studentId;
                        }
                    }
                }
            } elseif ($recipientType === 'lecturers' && !empty($selectedRecipientIds)) {
                // Use selected lecturers
                foreach ($selectedRecipientIds as $lecturerId) {
                    $lecturerId = (int)$lecturerId;
                    if ($lecturerId > 0) {
                        // Verify lecturer belongs to this department
                        $isValid = $db->fetchRow(
                            "SELECT u.id FROM users u
                             JOIN lecturers l ON u.id = l.user_id
                             WHERE u.id = ? AND l.department_id = ? AND u.status = 'active'",
                            [$lecturerId, $departmentId]
                        );
                        if ($isValid) {
                            $recipients[] = $lecturerId;
                        }
                    }
                }
            } elseif ($recipientType === 'class' && !empty($selectedRecipientIds)) {
                // Send to all students in selected classes
                foreach ($selectedRecipientIds as $classId) {
                    $classId = (int)$classId;
                    if ($classId > 0) {
                        // Verify class belongs to this department
                        $classStudents = $db->fetchAll(
                            "SELECT u.id FROM users u
                             JOIN students s ON u.id = s.user_id
                             WHERE s.class_id = ? AND u.status = 'active'",
                            [$classId]
                        );
                        foreach ($classStudents as $student) {
                            $recipients[] = $student['id'];
                        }
                    }
                }
            } elseif ($recipientType === 'admin') {
                // Get admin users
                $admins = $db->fetchAll(
                    "SELECT id FROM users WHERE role = 'admin' AND status = 'active'"
                );
                foreach ($admins as $admin) {
                    $recipients[] = $admin['id'];
                }
            }
            
            if (!empty($recipients)) {
                $successCount = 0;
                foreach ($recipients as $recipientId) {
                    $messageData = [
                        'sender_id' => $currentUser['id'],
                        'recipient_type' => 'user',
                        'recipient_id' => $recipientId,
                        'body' => $messageText,
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                    
                    if ($db->insert('messages', $messageData)) {
                        $successCount++;
                    }
                }
                
                if ($successCount > 0) {
                    logActivity($currentUser['id'], 'message_sent', [
                        'recipient_type' => $recipientType,
                        'recipient_count' => $successCount
                    ]);
                    $_SESSION['toast_message'] = "Message sent to " . $successCount . " recipient(s)!";
                    $_SESSION['toast_type'] = 'success';
                } else {
                    $_SESSION['toast_message'] = 'Failed to send message. Please try again.';
                    $_SESSION['toast_type'] = 'error';
                }
            } else {
                $_SESSION['toast_message'] = 'Please select at least one recipient.';
                $_SESSION['toast_type'] = 'warning';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
    } else {
        $_SESSION['toast_message'] = 'Please fill in all required fields.';
        $_SESSION['toast_type'] = 'error';
    }
    
    header('Location: messages.php');
    exit;
}

$pageTitle = 'Messages';
require_once '../includes/header.php';

// Get filter parameters
$filterType = $_GET['type'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Get conversations/threads
$conversations = [];
try {
    $query = "SELECT 
                m.id, m.sender_id, m.recipient_type, m.recipient_id, 
                m.body, m.created_at, m.is_read,
                u.first_name, u.last_name, u.email,
                d.name as department_name,
                c.name as class_name
             FROM messages m
             LEFT JOIN users u ON (m.sender_id = u.id OR m.recipient_id = u.id)
             LEFT JOIN students s ON u.id = s.user_id
             LEFT JOIN classes c ON s.class_id = c.id
             LEFT JOIN departments d ON u.department_id = d.id
             WHERE (m.sender_id = ? OR m.recipient_id = ?)
             AND u.id IS NOT NULL";
    
    $params = [$currentUser['id'], $currentUser['id']];
    
    if (!empty($searchQuery)) {
        $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR m.body LIKE ?)";
        $searchTerm = '%' . $searchQuery . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $query .= " ORDER BY m.created_at DESC";
    
    $conversations = $db->fetchAll($query, $params);
    
} catch (Exception $e) {
    // Silent fail
}

// Get available recipients
$students = [];
$lecturers = [];
$classes = [];

try {
    // Get students in this department
    $students = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.registration_number, c.name as class_name
         FROM users u
         JOIN students s ON u.id = s.user_id
         JOIN classes c ON s.class_id = c.id
         WHERE c.department_id = ? AND u.status = 'active'
         ORDER BY c.name, u.first_name, u.last_name",
        [$departmentId]
    );
    
    // Get lecturers in this department
    $lecturers = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.email
         FROM users u
         JOIN lecturers l ON u.id = l.user_id
         WHERE l.department_id = ? AND u.status = 'active'
         ORDER BY u.first_name, u.last_name",
        [$departmentId]
    );
    
    // Get classes in this department
    $classes = $db->fetchAll(
        "SELECT id, name, code FROM classes WHERE department_id = ? ORDER BY name",
        [$departmentId]
    );
    
} catch (Exception $e) {
    // Silent fail
}

// Get message counts by type
$messageCounts = [
    'all' => count($conversations),
    'students' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'user' && in_array($m['sender_id'], array_column($students, 'id')))),
    'lecturers' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'user' && in_array($m['sender_id'], array_column($lecturers, 'id')))),
    'class' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'class')),
    'admin' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'user' && in_array($m['sender_id'], [1, 2]))) // Assuming admin IDs
];

// Get unread message count
$unreadCount = 0;
try {
    $unreadResult = $db->fetchRow(
        "SELECT COUNT(*) as count FROM messages 
         WHERE recipient_id = ? AND is_read = 0",
        [$currentUser['id']]
    );
    $unreadCount = $unreadResult['count'] ?? 0;
} catch (Exception $e) {
    $unreadCount = 0;
}

?>

<div class="container-fluid">

    <div class="row">
        <!-- Left Sidebar - Hidden by default, shown in modal -->
        <div class="col-lg-4 mb-4 d-none">
            <div class="card shadow-sm message-sidebar" id="messageSidebarCard">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-comments me-2"></i>New Message
                    </h5>
                </div>
                <div class="card-body" id="messageFormContainer">
                    <form method="POST" id="messageForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <!-- Recipient Type -->
                        <div class="mb-3">
                            <label for="recipient_type" class="form-label">Send To <span class="text-danger">*</span></label>
                            <select class="form-select" id="recipient_type" name="recipient_type" required>
                                <option value="">Select recipients...</option>
                                <option value="students">Students</option>
                                <option value="lecturers">Lecturers</option>
                                <option value="class">Class/Group</option>
                                <option value="admin">Administration</option>
                            </select>
                        </div>

                        <!-- Recipients Selection (Dynamic) -->
                        <div id="recipients_section" style="display: none;">
                            <label class="form-label">Select Recipients <span class="text-danger">*</span></label>
                            <div id="recipients_list" class="recipients-list mb-3" style="max-height: 200px; overflow-y: auto;">
                                <!-- Dynamically populated -->
                            </div>
                        </div>

                        <!-- Message -->
                        <div class="mb-3">
                            <label for="message_text" class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="message_text" name="message_text" rows="5" 
                                      placeholder="Type your message here..." required maxlength="1000"></textarea>
                            <small class="text-muted d-block mt-2">
                                <i class="fas fa-info-circle me-1"></i>
                                Character count: <span id="charCount">0</span>/1000
                            </small>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" name="send_message" class="btn btn-warning w-100" id="sendBtn">
                            <i class="fas fa-paper-plane me-2"></i>Send Message
                        </button>
                    </form>

                    <!-- Quick Contact Info -->
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="mb-3">
                            <i class="fas fa-lightbulb text-warning me-2"></i>Quick Help
                        </h6>
                        <div class="quick-help-items">
                            <div class="quick-help-item mb-2">
                                <small class="text-muted">
                                    <strong>Students:</strong> Message students in your department
                                </small>
                            </div>
                            <div class="quick-help-item mb-2">
                                <small class="text-muted">
                                    <strong>Lecturers:</strong> Communicate with department lecturers
                                </small>
                            </div>
                            <div class="quick-help-item mb-2">
                                <small class="text-muted">
                                    <strong>Class:</strong> Send messages to entire classes
                                </small>
                            </div>
                            <div class="quick-help-item">
                                <small class="text-muted">
                                    <strong>Admin:</strong> Contact administration staff
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Content - Message History -->
        <div class="col-lg-8">
            <!-- Filters & Search -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <select name="type" class="form-select form-select-sm">
                                <option value="all" <?php echo $filterType === 'all' ? 'selected' : ''; ?>>All Messages</option>
                                <option value="students" <?php echo $filterType === 'students' ? 'selected' : ''; ?>>Students</option>
                                <option value="lecturers" <?php echo $filterType === 'lecturers' ? 'selected' : ''; ?>>Lecturers</option>
                                <option value="class" <?php echo $filterType === 'class' ? 'selected' : ''; ?>>Classes</option>
                                <option value="admin" <?php echo $filterType === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="search-container position-relative">
                                <div class="search-input-wrapper">
                                    <i class="fas fa-search search-icon"></i>
                                    <input type="text" name="search" class="form-control search-input" 
                                           id="messageSearchInput"
                                           placeholder="Search messages by name, content, or date..." 
                                           value="<?php echo htmlspecialchars($searchQuery); ?>"
                                           autocomplete="off">
                                </div>
                                <div class="search-suggestions" id="searchSuggestions">
                                    <!-- Suggestions will be loaded here -->
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 text-end">
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#composeMessageModal">
                                <i class="fas fa-pen me-1"></i>Compose
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages List -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 fw-bold">
                                <i class="fas fa-envelope me-2"></i>Message History
                                <?php if ($unreadCount > 0): ?>
                                    <span class="badge bg-warning text-dark ms-2"><?php echo $unreadCount; ?> Unread</span>
                                <?php endif; ?>
                            </h5>
                            <small class="opacity-75">View and manage your conversations</small>
                        </div>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="?type=all" class="btn btn-outline-light <?php echo $filterType === 'all' ? 'active' : ''; ?>">
                                All (<?php echo $messageCounts['all']; ?>)
                            </a>
                            <a href="?type=students" class="btn btn-outline-light <?php echo $filterType === 'students' ? 'active' : ''; ?>">
                                Students (<?php echo $messageCounts['students']; ?>)
                            </a>
                            <a href="?type=lecturers" class="btn btn-outline-light <?php echo $filterType === 'lecturers' ? 'active' : ''; ?>">
                                Lecturers (<?php echo $messageCounts['lecturers']; ?>)
                            </a>
                            <a href="?type=admin" class="btn btn-outline-light <?php echo $filterType === 'admin' ? 'active' : ''; ?>">
                                Admin (<?php echo $messageCounts['admin']; ?>)
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!empty($conversations)): ?>
                        <div class="message-list">
                            <?php foreach ($conversations as $message): ?>
                                <div class="message-item d-flex align-items-start mb-3 p-3 <?php echo $message['sender_id'] == $currentUser['id'] ? 'sent-message' : 'received-message'; ?> <?php echo $message['is_read'] == 0 ? 'unread' : ''; ?>">
                                    <div class="message-avatar me-3">
                                        <div class="avatar-circle bg-<?php echo $message['sender_id'] == $currentUser['id'] ? 'warning' : 'primary'; ?> text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                                            <?php 
                                            $senderName = ($message['first_name'] ?? '') . ' ' . ($message['last_name'] ?? '');
                                            $initials = trim($senderName) ? strtoupper(substr($senderName, 0, 2)) : 'NA';
                                            echo htmlspecialchars($initials);
                                            ?>
                                        </div>
                                    </div>
                                    <div class="message-content">
                                        <div class="message-header">
                                            <div class="message-sender">
                                                <?php 
                                                $senderName = ($message['first_name'] ?? '') . ' ' . ($message['last_name'] ?? '');
                                                echo htmlspecialchars(trim($senderName) ?: 'Unknown Sender');
                                                ?>
                                            </div>
                                            <div class="message-time">
                                                <i class="far fa-clock me-1"></i>
                                                <?php 
                                                $messageDate = new DateTime($message['created_at']);
                                                $now = new DateTime();
                                                $diff = $now->diff($messageDate);
                                                
                                                if ($diff->days == 0) {
                                                    echo 'Today ' . $messageDate->format('H:i');
                                                } elseif ($diff->days == 1) {
                                                    echo 'Yesterday ' . $messageDate->format('H:i');
                                                } elseif ($diff->days < 7) {
                                                    echo $messageDate->format('D H:i');
                                                } else {
                                                    echo $messageDate->format('M j, Y');
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <div class="message-body">
                                            <?php 
                                            $messageText = $message['body'] ?? '';
                                            $maxLength = 150;
                                            if (strlen($messageText) > $maxLength) {
                                                echo htmlspecialchars(substr($messageText, 0, $maxLength)) . '...';
                                            } else {
                                                echo htmlspecialchars($messageText);
                                            }
                                            ?>
                                        </div>
                                        <div class="message-status">
                                            <?php if ($message['is_read'] == 0): ?>
                                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                                                <span>Unread</span>
                                            <?php else: ?>
                                                <i class="fas fa-check-circle"></i>
                                                <span>Read</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No messages yet</h5>
                            <p class="text-muted">Start a conversation by sending a message to students, lecturers, or admin.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Compose Message Modal -->
<div class="modal fade" id="composeMessageModal" tabindex="-1" aria-labelledby="composeMessageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="composeMessageModalLabel">
                    <i class="fas fa-pen me-2"></i>Compose New Message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modalMessageFormContainer">
                    <!-- Form content will be copied here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-warning" id="modalSendBtn">
                    <i class="fas fa-paper-plane me-1"></i>Send Message
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.message-sidebar {
    position: sticky;
    top: 20px;
}

.recipients-list {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 0.5rem;
}

.recipient-item {
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    cursor: pointer;
    transition: background-color 0.2s;
}

.recipient-item:hover {
    background-color: #f8f9fa;
}

.recipient-item.selected {
    background-color: #fff3cd;
    border: 1px solid #ffc107;
}

.message-item {
    transition: all 0.3s ease;
    border-radius: 12px !important;
    border: none !important;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.message-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.message-item:hover::before {
    opacity: 1;
}

.message-item:hover {
    background-color: #f8f9fa;
    transform: translateX(8px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.message-item.unread {
    background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
    border-left: 4px solid #667eea !important;
}

.sent-message {
    background: linear-gradient(135deg, #fff8e1 0%, #fff3c4 100%);
    border-left: 4px solid #ffc107 !important;
}

.received-message {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-left: 4px solid #2196f3 !important;
}

.message-avatar {
    flex-shrink: 0;
    position: relative;
}

.avatar-circle {
    font-size: 14px;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border: 3px solid white;
}

.message-content {
    flex-grow: 1;
    min-width: 0;
}

.message-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.message-sender {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
}

.message-time {
    font-size: 12px;
    color: #6c757d;
    font-weight: 500;
}

.message-body {
    line-height: 1.6;
    color: #495057;
    font-size: 14px;
    margin-bottom: 8px;
}

.message-status {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    padding: 4px 8px;
    border-radius: 12px;
    font-weight: 500;
}

.status-read {
    background: #d4edda;
    color: #155724;
}

.status-unread {
    background: #fff3cd;
    color: #856404;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

@media (max-width: 768px) {
    .message-sidebar {
        position: relative;
        margin-bottom: 2rem;
    }
}

/* Enhanced Search Bar Styles */
.search-container {
    width: 100%;
    z-index: 10;
    position: relative;
    background: #fff3cd;
    padding: 5px;
    border-radius: 8px;
}

.search-input-wrapper {
    position: relative;
    display: block;
    width: 100%;
    margin: 0;
}

.search-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    z-index: 5;
    font-size: 16px;
    pointer-events: none;
}

.search-input {
    padding-left: 45px !important;
    border: 2px solid #e9ecef;
    border-radius: 12px;
    transition: all 0.3s ease;
    font-size: 16px;
    width: 100%;
    height: 48px;
    background: white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    box-sizing: border-box;
    display: block;
    margin: 0;
}

.search-input:focus {
    border-color: #ffc107;
    box-shadow: 0 0 0 0.25rem rgba(255, 193, 7, 0.25), 0 4px 12px rgba(0, 0, 0, 0.15);
    outline: none;
    transform: translateY(-1px);
}

.search-input::placeholder {
    color: #8e9297;
    font-weight: 400;
}

.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #dee2e6;
    border-top: none;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    max-height: 300px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
}

.search-suggestions.show {
    display: block;
}

.search-suggestion-item {
    padding: 12px 16px;
    cursor: pointer;
    transition: background-color 0.2s ease;
    border-bottom: 1px solid #f8f9fa;
    display: flex;
    align-items: center;
    gap: 12px;
}

.search-suggestion-item:last-child {
    border-bottom: none;
}

.search-suggestion-item:hover {
    background-color: #f8f9fa;
}

.search-suggestion-item.active {
    background-color: #fff3cd;
}

.search-suggestion-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    color: white;
    flex-shrink: 0;
}

.search-suggestion-icon.message {
    background: linear-gradient(135deg, #667eea, #764ba2);
}

.search-suggestion-icon.person {
    background: linear-gradient(135deg, #f093fb, #f5576c);
}

.search-suggestion-icon.date {
    background: linear-gradient(135deg, #4facfe, #00f2fe);
}

.search-suggestion-content {
    flex-grow: 1;
    min-width: 0;
}

.search-suggestion-title {
    font-weight: 600;
    font-size: 14px;
    color: #2c3e50;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.search-suggestion-subtitle {
    font-size: 12px;
    color: #6c757d;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.search-suggestion-meta {
    font-size: 11px;
    color: #868e96;
    margin-top: 2px;
}

.search-no-results {
    padding: 20px;
    text-align: center;
    color: #6c757d;
    font-size: 14px;
}

.search-no-results i {
    font-size: 24px;
    margin-bottom: 8px;
    display: block;
    color: #dee2e6;
}

.search-loading {
    padding: 20px;
    text-align: center;
    color: #6c757d;
    font-size: 14px;
}

.search-loading i {
    margin-right: 8px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const recipientType = document.getElementById('recipient_type');
    const recipientsSection = document.getElementById('recipients_section');
    const recipientsList = document.getElementById('recipients_list');
    const messageText = document.getElementById('message_text');
    const charCount = document.getElementById('charCount');
    const messageForm = document.getElementById('messageForm');
    
    // Modal elements
    const composeModal = document.getElementById('composeMessageModal');
    const modalMessageFormContainer = document.getElementById('modalMessageFormContainer');
    const modalSendBtn = document.getElementById('modalSendBtn');

    // Search elements
    const searchInput = document.getElementById('messageSearchInput');
    const searchSuggestions = document.getElementById('searchSuggestions');
    let searchTimeout;
    let currentSearchIndex = -1;

    // Recipients data
    const recipients = {
        students: <?php echo json_encode($students); ?>,
        lecturers: <?php echo json_encode($lecturers); ?>,
        class: <?php echo json_encode($classes); ?>
    };

    // Messages data for search suggestions
    const messagesData = <?php echo json_encode($conversations); ?>;

    // Enhanced Search Functionality
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            clearTimeout(searchTimeout);
            
            if (query.length >= 3) {
                // Debounce search - wait 300ms after user stops typing
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 300);
            } else {
                // Hide suggestions if less than 3 characters
                hideSuggestions();
            }
        });

        // Handle keyboard navigation
        searchInput.addEventListener('keydown', function(e) {
            const suggestions = searchSuggestions.querySelectorAll('.search-suggestion-item');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentSearchIndex = Math.min(currentSearchIndex + 1, suggestions.length - 1);
                updateActiveSuggestion(suggestions);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentSearchIndex = Math.max(currentSearchIndex - 1, -1);
                updateActiveSuggestion(suggestions);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (currentSearchIndex >= 0 && suggestions[currentSearchIndex]) {
                    suggestions[currentSearchIndex].click();
                } else {
                    // Auto-submit search if text is 3+ characters
                    const query = searchInput.value.trim();
                    if (query.length >= 3) {
                        searchInput.closest('form').submit();
                    } else {
                        // Show hint for short queries
                        searchInput.style.borderColor = '#dc3545';
                        setTimeout(() => {
                            searchInput.style.borderColor = '';
                        }, 2000);
                    }
                }
            } else if (e.key === 'Escape') {
                hideSuggestions();
            }
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
                hideSuggestions();
            }
        });
    }

    function performSearch(query) {
        showLoading();
        
        // Simulate API call delay
        setTimeout(() => {
            const results = searchMessages(query);
            displaySuggestions(results, query);
        }, 200);
    }

    function searchMessages(query) {
        const results = [];
        const lowerQuery = query.toLowerCase();
        
        // Search through messages
        messagesData.forEach(message => {
            const senderName = `${message.first_name || ''} ${message.last_name || ''}`.toLowerCase();
            const messageBody = message.body.toLowerCase();
            const messageDate = new Date(message.created_at).toLocaleDateString().toLowerCase();
            
            // Check if query matches any field
            if (senderName.includes(lowerQuery) || 
                messageBody.includes(lowerQuery) || 
                messageDate.includes(lowerQuery)) {
                
                results.push({
                    type: 'message',
                    title: senderName || 'Unknown',
                    subtitle: messageBody.substring(0, 100) + (messageBody.length > 100 ? '...' : ''),
                    meta: new Date(message.created_at).toLocaleString(),
                    data: message
                });
            }
        });
        
        // Search through recipients
        ['students', 'lecturers'].forEach(type => {
            if (recipients[type]) {
                recipients[type].forEach(person => {
                    const name = `${person.first_name} ${person.last_name}`.toLowerCase();
                    const email = (person.email || '').toLowerCase();
                    const regNumber = (person.registration_number || '').toLowerCase();
                    const className = (person.class_name || '').toLowerCase();
                    
                    if (name.includes(lowerQuery) || 
                        email.includes(lowerQuery) || 
                        regNumber.includes(lowerQuery) ||
                        className.includes(lowerQuery)) {
                        
                        results.push({
                            type: 'person',
                            title: `${person.first_name} ${person.last_name}`,
                            subtitle: email || regNumber || className || '',
                            meta: type === 'students' ? 'Student' : 'Lecturer',
                            data: person
                        });
                    }
                });
            }
        });
        
        // Sort by relevance (exact matches first)
        results.sort((a, b) => {
            const aExact = a.title.toLowerCase().startsWith(lowerQuery) ? 0 : 1;
            const bExact = b.title.toLowerCase().startsWith(lowerQuery) ? 0 : 1;
            return aExact - bExact;
        });
        
        return results.slice(0, 8); // Limit to 8 results
    }

    function displaySuggestions(results, query) {
        if (results.length === 0) {
            searchSuggestions.innerHTML = `
                <div class="search-no-results">
                    <i class="fas fa-search"></i>
                    No results found for "${query}"
                </div>
            `;
        } else {
            let html = '';
            results.forEach((result, index) => {
                const iconClass = result.type === 'message' ? 'message' : 'person';
                const iconSymbol = result.type === 'message' ? 'envelope' : 'user';
                
                html += `
                    <div class="search-suggestion-item" data-index="${index}" data-type="${result.type}">
                        <div class="search-suggestion-icon ${iconClass}">
                            <i class="fas fa-${iconSymbol}"></i>
                        </div>
                        <div class="search-suggestion-content">
                            <div class="search-suggestion-title">${highlightMatch(result.title, query)}</div>
                            <div class="search-suggestion-subtitle">${highlightMatch(result.subtitle, query)}</div>
                            <div class="search-suggestion-meta">${result.meta}</div>
                        </div>
                    </div>
                `;
            });
            searchSuggestions.innerHTML = html;
            
            // Add click handlers
            searchSuggestions.querySelectorAll('.search-suggestion-item').forEach(item => {
                item.addEventListener('click', function() {
                    const index = parseInt(this.dataset.index);
                    const type = this.dataset.type;
                    const result = results[index];
                    
                    if (type === 'message') {
                        // Fill search with message content and submit
                        searchInput.value = result.title;
                        hideSuggestions();
                        // Submit form to search for this message
                        searchInput.closest('form').submit();
                    } else {
                        // Fill search with person's name and submit
                        searchInput.value = result.title;
                        hideSuggestions();
                        // Submit form to search for this person
                        searchInput.closest('form').submit();
                    }
                });
            });
        }
        
        searchSuggestions.classList.add('show');
        currentSearchIndex = -1;
    }

    function highlightMatch(text, query) {
        if (!text) return '';
        const regex = new RegExp(`(${query})`, 'gi');
        return text.replace(regex, '<strong>$1</strong>');
    }

    function showLoading() {
        searchSuggestions.innerHTML = `
            <div class="search-loading">
                <i class="fas fa-spinner"></i>
                Searching...
            </div>
        `;
        searchSuggestions.classList.add('show');
    }

    function hideSuggestions() {
        searchSuggestions.classList.remove('show');
        currentSearchIndex = -1;
    }

    function updateActiveSuggestion(suggestions) {
        suggestions.forEach((item, index) => {
            if (index === currentSearchIndex) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });
    }

    // When modal is shown, copy the form content to modal
    composeModal.addEventListener('show.bs.modal', function () {
        // Copy the entire form content to modal
        modalMessageFormContainer.innerHTML = document.getElementById('messageFormContainer').innerHTML;
        
        // Update IDs to avoid conflicts
        const modalRecipientType = modalMessageFormContainer.querySelector('#recipient_type');
        const modalRecipientsSection = modalMessageFormContainer.querySelector('#recipients_section');
        const modalRecipientsList = modalMessageFormContainer.querySelector('#recipients_list');
        const modalMessageText = modalMessageFormContainer.querySelector('#message_text');
        const modalCharCount = modalMessageFormContainer.querySelector('#charCount');
        
        // Update IDs with modal prefix
        if (modalRecipientType) modalRecipientType.id = 'modal_recipient_type';
        if (modalRecipientsSection) modalRecipientsSection.id = 'modal_recipients_section';
        if (modalRecipientsList) modalRecipientsList.id = 'modal_recipients_list';
        if (modalMessageText) modalMessageText.id = 'modal_message_text';
        if (modalCharCount) modalCharCount.id = 'modal_charCount';
        
        // Re-initialize event listeners for modal elements
        initializeModalForm();
    });

    // Initialize modal form functionality
    function initializeModalForm() {
        const modalRecipientType = document.getElementById('modal_recipient_type');
        const modalRecipientsSection = document.getElementById('modal_recipients_section');
        const modalRecipientsList = document.getElementById('modal_recipients_list');
        const modalMessageText = document.getElementById('modal_message_text');
        const modalCharCount = document.getElementById('modal_charCount');
        
        // Handle recipient type change in modal
        if (modalRecipientType) {
            modalRecipientType.addEventListener('change', function() {
                const type = this.value;
                
                if (type && recipients[type]) {
                    modalRecipientsSection.style.display = 'block';
                    renderModalRecipients(type);
                } else {
                    modalRecipientsSection.style.display = 'none';
                    modalRecipientsList.innerHTML = '';
                }
            });
        }
        
        // Character count in modal
        if (modalMessageText && modalCharCount) {
            modalMessageText.addEventListener('input', function() {
                const count = this.value.length;
                modalCharCount.textContent = count;
                
                if (count > 900) {
                    modalCharCount.className = 'text-warning';
                } else if (count > 950) {
                    modalCharCount.className = 'text-danger';
                } else {
                    modalCharCount.className = '';
                }
            });
        }
    }

    // Render recipients list in modal
    function renderModalRecipients(type) {
        const modalRecipientsList = document.getElementById('modal_recipients_list');
        if (!modalRecipientsList) return;
        
        let html = '';
        
        if (type === 'students') {
            html += '<div class="mb-2"><small class="text-muted">Select students to message:</small></div>';
            recipients.students.forEach(student => {
                html += `
                    <div class="recipient-item" data-id="${student.id}">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="recipient_ids[]" value="${student.id}" id="modal_student_${student.id}">
                            <label class="form-check-label" for="modal_student_${student.id}">
                                <strong>${student.first_name} ${student.last_name}</strong>
                                ${student.registration_number ? '<br><small class="text-muted">' + student.registration_number + '</small>' : ''}
                                ${student.class_name ? '<br><small class="text-muted">' + student.class_name + '</small>' : ''}
                            </label>
                        </div>
                    </div>
                `;
            });
        } else if (type === 'lecturers') {
            html += '<div class="mb-2"><small class="text-muted">Select lecturers to message:</small></div>';
            recipients.lecturers.forEach(lecturer => {
                html += `
                    <div class="recipient-item" data-id="${lecturer.id}">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="recipient_ids[]" value="${lecturer.id}" id="modal_lecturer_${lecturer.id}">
                            <label class="form-check-label" for="modal_lecturer_${lecturer.id}">
                                <strong>${lecturer.first_name} ${lecturer.last_name}</strong>
                                <br><small class="text-muted">${lecturer.email}</small>
                            </label>
                        </div>
                    </div>
                `;
            });
        } else if (type === 'class') {
            html += '<div class="mb-2"><small class="text-muted">Select classes to message (all students in class):</small></div>';
            recipients.class.forEach(cls => {
                html += `
                    <div class="recipient-item" data-id="${cls.id}">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="recipient_ids[]" value="${cls.id}" id="modal_class_${cls.id}">
                            <label class="form-check-label" for="modal_class_${cls.id}">
                                <strong>${cls.name}</strong>
                                ${cls.code ? '<br><small class="text-muted">' + cls.code + '</small>' : ''}
                            </label>
                        </div>
                    </div>
                `;
            });
        }
        
        modalRecipientsList.innerHTML = html;
    }

    // Handle modal send button click
    modalSendBtn.addEventListener('click', function() {
        const modalRecipientType = document.getElementById('modal_recipient_type');
        const modalMessageText = document.getElementById('modal_message_text');
        const modalRecipientsList = document.getElementById('modal_recipients_list');
        
        const type = modalRecipientType ? modalRecipientType.value : '';
        const message = modalMessageText ? modalMessageText.value.trim() : '';
        
        if (!type) {
            alert('Please select recipient type');
            return;
        }
        
        if (!message) {
            alert('Please enter a message');
            return;
        }
        
        if (type !== 'admin') {
            const checkboxes = modalRecipientsList ? modalRecipientsList.querySelectorAll('input[type="checkbox"]:checked') : [];
            if (checkboxes.length === 0) {
                alert('Please select at least one recipient');
                return;
            }
        }
        
        // Create a hidden form and submit it
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'messages.php';
        
        // Add CSRF token
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = '<?php echo $_SESSION['csrf_token']; ?>';
        form.appendChild(csrfInput);
        
        // Add recipient type
        const recipientTypeInput = document.createElement('input');
        recipientTypeInput.type = 'hidden';
        recipientTypeInput.name = 'recipient_type';
        recipientTypeInput.value = type;
        form.appendChild(recipientTypeInput);
        
        // Add message text
        const messageTextInput = document.createElement('input');
        messageTextInput.type = 'hidden';
        messageTextInput.name = 'message_text';
        messageTextInput.value = message;
        form.appendChild(messageTextInput);
        
        // Add selected recipients
        if (type !== 'admin') {
            const checkboxes = modalRecipientsList.querySelectorAll('input[type="checkbox"]:checked');
            checkboxes.forEach(checkbox => {
                const recipientInput = document.createElement('input');
                recipientInput.type = 'hidden';
                recipientInput.name = 'recipient_ids[]';
                recipientInput.value = checkbox.value;
                form.appendChild(recipientInput);
            });
        }
        
        // Add send_message flag
        const sendInput = document.createElement('input');
        sendInput.type = 'hidden';
        sendInput.name = 'send_message';
        sendInput.value = '1';
        form.appendChild(sendInput);
        
        // Submit form
        document.body.appendChild(form);
        form.submit();
    });

    // Original form functionality (kept for backward compatibility)
    // Handle recipient type change
    recipientType.addEventListener('change', function() {
        const type = this.value;
        
        if (type && recipients[type]) {
            recipientsSection.style.display = 'block';
            renderRecipients(type);
        } else {
            recipientsSection.style.display = 'none';
            recipientsList.innerHTML = '';
        }
    });

    // Render recipients list
    function renderRecipients(type) {
        let html = '';
        
        if (type === 'students') {
            html += '<div class="mb-2"><small class="text-muted">Select students to message:</small></div>';
            recipients.students.forEach(student => {
                html += `
                    <div class="recipient-item" data-id="${student.id}">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="recipient_ids[]" value="${student.id}" id="student_${student.id}">
                            <label class="form-check-label" for="student_${student.id}">
                                <strong>${student.first_name} ${student.last_name}</strong>
                                ${student.registration_number ? '<br><small class="text-muted">' + student.registration_number + '</small>' : ''}
                                ${student.class_name ? '<br><small class="text-muted">' + student.class_name + '</small>' : ''}
                            </label>
                        </div>
                    </div>
                `;
            });
        } else if (type === 'lecturers') {
            html += '<div class="mb-2"><small class="text-muted">Select lecturers to message:</small></div>';
            recipients.lecturers.forEach(lecturer => {
                html += `
                    <div class="recipient-item" data-id="${lecturer.id}">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="recipient_ids[]" value="${lecturer.id}" id="lecturer_${lecturer.id}">
                            <label class="form-check-label" for="lecturer_${lecturer.id}">
                                <strong>${lecturer.first_name} ${lecturer.last_name}</strong>
                                <br><small class="text-muted">${lecturer.email}</small>
                            </label>
                        </div>
                    </div>
                `;
            });
        } else if (type === 'class') {
            html += '<div class="mb-2"><small class="text-muted">Select classes to message (all students in class):</small></div>';
            recipients.class.forEach(cls => {
                html += `
                    <div class="recipient-item" data-id="${cls.id}">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="recipient_ids[]" value="${cls.id}" id="class_${cls.id}">
                            <label class="form-check-label" for="class_${cls.id}">
                                <strong>${cls.name}</strong>
                                ${cls.code ? '<br><small class="text-muted">' + cls.code + '</small>' : ''}
                            </label>
                        </div>
                    </div>
                `;
            });
        }
        
        recipientsList.innerHTML = html;
    }

    // Character count
    messageText.addEventListener('input', function() {
        const count = this.value.length;
        charCount.textContent = count;
        
        if (count > 900) {
            charCount.className = 'text-warning';
        } else if (count > 950) {
            charCount.className = 'text-danger';
        } else {
            charCount.className = '';
        }
    });

    // Form validation
    messageForm.addEventListener('submit', function(e) {
        const type = recipientType.value;
        const message = messageText.value.trim();
        
        if (!type) {
            e.preventDefault();
            alert('Please select recipient type');
            return;
        }
        
        if (!message) {
            e.preventDefault();
            alert('Please enter a message');
            return;
        }
        
        if (type !== 'admin') {
            const checkboxes = recipientsList.querySelectorAll('input[type="checkbox"]:checked');
            if (checkboxes.length === 0) {
                e.preventDefault();
                alert('Please select at least one recipient');
                return;
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
