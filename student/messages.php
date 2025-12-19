<?php
/**
 * Student Messages/Chat Page
 * Communicate with department, lecturers, class, and student support
 */

// Handle sending message BEFORE including header to avoid headers already sent error
require_once '../config/config.php';
$security = new StudentSecurity();
$security->validateAccess();

$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $security->validateCSRF();
    
    $recipientType = sanitize($_POST['recipient_type'] ?? '');
    $messageText = sanitize($_POST['message_text'] ?? '');
    $selectedRecipientIds = $_POST['recipient_ids'] ?? [];
    
    if (!empty($messageText) && !empty($recipientType)) {
        try {
            // Get student's department from class
            $classInfo = $security->getDatabase()->fetchRow(
                "SELECT department_id FROM classes WHERE id = ?",
                [$studentData['class_id']]
            );
            $studentDepartmentId = $classInfo['department_id'] ?? null;
            
            // Determine recipients based on type
            $recipients = [];
            
            if ($recipientType === 'hod' && $studentDepartmentId) {
                // Get HoD of student's department
                $hod = $security->getDatabase()->fetchRow(
                    "SELECT head_of_department_id FROM departments WHERE id = ?",
                    [$studentDepartmentId]
                );
                if ($hod) {
                    $recipients[] = $hod['head_of_department_id'];
                }
            } elseif ($recipientType === 'lecturer' && !empty($selectedRecipientIds)) {
                // Use selected lecturers
                foreach ($selectedRecipientIds as $lecturerId) {
                    $lecturerId = (int)$lecturerId;
                    if ($lecturerId > 0) {
                        // Verify lecturer belongs to this department and teaches this class
                        $isValid = $security->getDatabase()->fetchRow(
                            "SELECT u.id FROM users u
                             JOIN class_lecturers cl ON u.id = cl.lecturer_id
                             WHERE u.id = ? AND cl.class_id = ? AND u.department_id = ? AND u.status = 'active'",
                            [$lecturerId, $studentData['class_id'], $studentDepartmentId]
                        );
                        if ($isValid) {
                            $recipients[] = $lecturerId;
                        }
                    }
                }
            } elseif ($recipientType === 'classmate' && !empty($selectedRecipientIds)) {
                // Use selected classmates
                foreach ($selectedRecipientIds as $classmateId) {
                    $classmateId = (int)$classmateId;
                    if ($classmateId > 0 && $classmateId != $currentUser['id']) {
                        // Verify classmate is in same class
                        $isValid = $security->getDatabase()->fetchRow(
                            "SELECT u.id FROM users u
                             WHERE u.id = ? AND u.class_id = ? AND u.role = 'student' AND u.status = 'active'",
                            [$classmateId, $studentData['class_id']]
                        );
                        if ($isValid) {
                            $recipients[] = $classmateId;
                        }
                    }
                }
            } elseif ($recipientType === 'support') {
                // Get all support staff
                $support = $security->getDatabase()->fetchAll(
                    "SELECT id FROM users WHERE role = 'support_staff' AND status = 'active'"
                );
                foreach ($support as $staff) {
                    $recipients[] = $staff['id'];
                }
            }
            
            // Insert message for each recipient
            if (!empty($recipients)) {
                $successCount = 0;
                foreach ($recipients as $recipientId) {
                    $messageData = [
                        'sender_id' => $currentUser['id'],
                        'sender_type' => 'student',
                        'recipient_id' => $recipientId,
                        'recipient_type' => $recipientType,
                        'message' => $messageText,
                        'created_at' => date('Y-m-d H:i:s'),
                        'is_read' => 0
                    ];
                    
                    if ($security->getDatabase()->insert('messages', $messageData)) {
                        $successCount++;
                    }
                }
                
                if ($successCount > 0) {
                    $security->logActivity('message_sent', [
                        'recipient_type' => $recipientType,
                        'recipient_count' => $successCount
                    ]);
                    $_SESSION['flash_message'] = "Message sent to " . $successCount . " recipient(s)!";
                    $_SESSION['flash_type'] = 'success';
                } else {
                    $_SESSION['flash_message'] = 'Failed to send message. Please try again.';
                    $_SESSION['flash_type'] = 'error';
                }
            } else {
                $_SESSION['flash_message'] = 'Please select at least one recipient.';
                $_SESSION['flash_type'] = 'warning';
            }
        } catch (Exception $e) {
            $_SESSION['flash_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'error';
        }
    } else {
        $_SESSION['flash_message'] = 'Please fill in all required fields.';
        $_SESSION['flash_type'] = 'error';
    }
    
    header('Location: messages.php');
    exit;
}

$pageTitle = 'Messages';
require_once 'includes/header.php';

// Get filter parameters
$filterType = $_GET['type'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Get conversations/threads
$conversations = [];
try {
    $query = "SELECT 
                m.id, m.sender_id, m.recipient_type, m.recipient_id, 
                m.message, m.created_at, m.is_read,
                u.first_name, u.last_name, u.email,
                d.name as department_name,
                c.name as class_name
             FROM messages m
             LEFT JOIN users u ON (m.sender_id = u.id AND m.sender_type = 'admin')
             LEFT JOIN departments d ON (m.recipient_type = 'department' AND m.recipient_id = d.id)
             LEFT JOIN classes c ON (m.recipient_type = 'class' AND m.recipient_id = c.id)
             WHERE m.sender_id = ? AND m.sender_type = 'student'";
    
    $params = [$currentUser['id']];
    
    if ($filterType !== 'all') {
        $query .= " AND m.recipient_type = ?";
        $params[] = $filterType;
    }
    
    if (!empty($searchQuery)) {
        $query .= " AND m.message LIKE ?";
        $params[] = "%$searchQuery%";
    }
    
    $query .= " ORDER BY m.created_at DESC LIMIT 100";
    
    $conversations = $security->getDatabase()->fetchAll($query, $params);
} catch (Exception $e) {
    $conversations = [];
}

// Get available recipients for each category
$hodInfo = [];
$lecturers = [];
$classInfo = [];
$classmates = [];
$supportTeam = [];
$studentDepartmentId = null;

try {
    // First, get class information to determine department
    $classInfo = $security->getDatabase()->fetchRow(
        "SELECT id, name, code, department_id FROM classes WHERE id = ?",
        [$studentData['class_id']]
    );
    
    $studentDepartmentId = $classInfo['department_id'] ?? null;
    
    // Get lecturers from student's department only (for selection)
    if ($studentDepartmentId) {
        $lecturers = $security->getDatabase()->fetchAll(
            "SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, m.name as module_name
             FROM users u
             JOIN class_lecturers cl ON u.id = cl.lecturer_id
             JOIN modules m ON cl.module_id = m.id
             WHERE cl.class_id = ? AND u.department_id = ? AND u.status = 'active'
             ORDER BY u.first_name, u.last_name",
            [$studentData['class_id'], $studentDepartmentId]
        );
    }
    
    // Get classmates (for selection)
    $classmates = $security->getDatabase()->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.registration_number
         FROM users u
         WHERE u.class_id = ? AND u.id != ? AND u.role = 'student' AND u.status = 'active'
         ORDER BY u.first_name, u.last_name",
        [$studentData['class_id'], $currentUser['id']]
    );
    
} catch (Exception $e) {
    // Silent fail
}

// Get message counts by type
$messageCounts = [
    'all' => count($conversations),
    'hod' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'hod')),
    'lecturer' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'lecturer')),
    'classmate' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'classmate')),
    'support' => count(array_filter($conversations, fn($m) => $m['recipient_type'] === 'support'))
];

// Get unread message count
$unreadCount = 0;
try {
    $unreadResult = $security->getDatabase()->fetchRow(
        "SELECT COUNT(*) as count FROM messages 
         WHERE recipient_id = ? AND sender_type = 'admin' AND is_read = 0",
        [$currentUser['id']]
    );
    $unreadCount = $unreadResult['count'] ?? 0;
} catch (Exception $e) {
    $unreadCount = 0;
}

?>

<div class="container-fluid">

    <div class="row">
        <!-- Left Sidebar - Chat Selection -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm message-sidebar">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-comments me-2"></i>New Message
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="messageForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <!-- Recipient Type Selection -->
                        <div class="mb-3">
                            <label for="recipientType" class="form-label fw-bold">
                                <i class="fas fa-user-circle me-2"></i>Send To
                            </label>
                            <select id="recipientType" name="recipient_type" class="form-select" required>
                                <option value="">-- Select Category --</option>
                                <option value="hod">
                                    <i class="fas fa-user-tie"></i> Head of Department
                                </option>
                                <option value="lecturer">
                                    <i class="fas fa-chalkboard-user"></i> Lecturer(s)
                                </option>
                                <option value="classmate">
                                    <i class="fas fa-user-friends"></i> Classmate(s)
                                </option>
                                <option value="support">
                                    <i class="fas fa-headset"></i> Student Support
                                </option>
                            </select>
                        </div>

                        <!-- Dynamic Recipient Selection (Dropdown for Lecturers and Classmates) -->
                        <div class="mb-3" id="recipientSelectionDiv" style="display: none;">
                            <label for="recipientIds" class="form-label fw-bold">
                                <i class="fas fa-hand-pointer me-2"></i><span id="recipientLabel">Select Recipients</span>
                            </label>
                            <select id="recipientIds" name="recipient_ids[]" class="form-select" multiple required style="min-height: 120px;">
                                <option value="">Loading...</option>
                            </select>
                            <small class="text-muted d-block mt-2">
                                <i class="fas fa-info-circle me-1"></i>
                                Hold Ctrl (or Cmd on Mac) to select multiple recipients
                            </small>
                        </div>

                        <!-- Message Input -->
                        <div class="mb-3">
                            <label for="messageText" class="form-label fw-bold">
                                <i class="fas fa-edit me-2"></i>Message
                            </label>
                            <textarea id="messageText" name="message_text" class="form-control" 
                                      rows="6" placeholder="Type your message here..." required
                                      style="resize: vertical; border: 2px solid #e0e0e0; border-radius: 8px;"></textarea>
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
                                    <strong>HoD:</strong> Message your Head of Department
                                </small>
                            </div>
                            <div class="quick-help-item mb-2">
                                <small class="text-muted">
                                    <strong>Lecturer:</strong> Message lecturers from your department
                                </small>
                            </div>
                            <div class="quick-help-item mb-2">
                                <small class="text-muted">
                                    <strong>Classmate:</strong> Chat with students in your class
                                </small>
                            </div>
                            <div class="quick-help-item">
                                <small class="text-muted">
                                    <strong>Support:</strong> Get help from student support team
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
                    <form method="GET" class="row g-2">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search messages..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="type">
                                <option value="all" <?php echo $filterType === 'all' ? 'selected' : ''; ?>>
                                    All Messages
                                </option>
                                <option value="hod" <?php echo $filterType === 'hod' ? 'selected' : ''; ?>>
                                    Head of Department
                                </option>
                                <option value="lecturer" <?php echo $filterType === 'lecturer' ? 'selected' : ''; ?>>
                                    Lecturers
                                </option>
                                <option value="classmate" <?php echo $filterType === 'classmate' ? 'selected' : ''; ?>>
                                    Classmates
                                </option>
                                <option value="support" <?php echo $filterType === 'support' ? 'selected' : ''; ?>>
                                    Support
                                </option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-warning w-100">
                                <i class="fas fa-search me-1"></i>Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Messages List -->
            <div class="messages-container">
                <?php if (empty($conversations)): ?>
                    <div class="empty-state text-center py-5">
                        <div class="empty-icon mb-3">
                            <i class="fas fa-inbox fa-3x text-muted"></i>
                        </div>
                        <h5 class="text-muted mb-2">No Messages Yet</h5>
                        <p class="text-muted mb-3">
                            Start a conversation by selecting a recipient on the left and sending a message.
                        </p>
                        <small class="text-muted d-block">
                            <i class="fas fa-arrow-left me-1"></i>Use the form on the left to send messages
                        </small>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($conversations as $message): ?>
                            <div class="col-12 mb-3">
                                <div class="message-card">
                                    <div class="message-header">
                                        <div class="message-recipient">
                                            <?php
                                            $icon = '';
                                            $recipientName = '';
                                            switch ($message['recipient_type']) {
                                                case 'hod':
                                                    $icon = 'fas fa-user-tie';
                                                    $recipientName = 'Prof. ' . $message['first_name'] . ' ' . $message['last_name'] . ' (HoD)';
                                                    break;
                                                case 'lecturer':
                                                    $icon = 'fas fa-chalkboard-user';
                                                    $recipientName = $message['first_name'] . ' ' . $message['last_name'];
                                                    break;
                                                case 'classmate':
                                                    $icon = 'fas fa-user-friends';
                                                    $recipientName = $message['first_name'] . ' ' . $message['last_name'];
                                                    break;
                                                case 'support':
                                                    $icon = 'fas fa-headset';
                                                    $recipientName = $message['first_name'] . ' ' . $message['last_name'] . ' (Support)';
                                                    break;
                                            }
                                            ?>
                                            <i class="<?php echo $icon; ?> me-2 text-primary"></i>
                                            <strong><?php echo htmlspecialchars($recipientName); ?></strong>
                                        </div>
                                        <div class="message-time">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('M d, Y H:i', strtotime($message['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="message-body">
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    </div>
                                    <div class="message-footer">
                                        <small class="text-muted">
                                            <span class="badge bg-light text-dark">
                                                <i class="fas fa-tag me-1"></i>
                                                <?php echo ucfirst($message['recipient_type']); ?>
                                            </span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    .message-sidebar {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }

    .message-card {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 1rem;
        background: #fff;
        transition: all 0.3s ease;
    }

    .message-card:hover {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border-color: #28a745;
    }

    .message-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #f0f0f0;
    }

    .message-recipient {
        display: flex;
        align-items: center;
        font-size: 0.95rem;
    }

    .message-time {
        font-size: 0.85rem;
    }

    .message-body {
        margin: 0.75rem 0;
        color: #333;
        line-height: 1.6;
    }

    .message-footer {
        margin-top: 0.75rem;
        padding-top: 0.75rem;
        border-top: 1px solid #f0f0f0;
    }

    .empty-state {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 3rem 2rem;
    }

    .empty-icon {
        opacity: 0.5;
    }

    .quick-help-items {
        background: #f8f9fa;
        border-left: 3px solid #28a745;
        padding: 0.75rem;
        border-radius: 4px;
    }

    .quick-help-item {
        padding: 0.5rem 0;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #28a745;
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.15);
    }

    .student-stat-card {
        background: white;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
    }

    .student-stat-card:hover {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        color: white;
        font-size: 1.5rem;
    }

    .student-stat-value {
        font-size: 1.75rem;
        font-weight: bold;
        color: #333;
    }

    .student-stat-label {
        font-size: 0.875rem;
        color: #666;
        margin-top: 0.5rem;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const recipientTypeSelect = document.getElementById('recipientType');
    const recipientSelectionDiv = document.getElementById('recipientSelectionDiv');
    const recipientIds = document.getElementById('recipientIds');
    const recipientLabel = document.getElementById('recipientLabel');
    const messageText = document.getElementById('messageText');
    const charCount = document.getElementById('charCount');

    // Recipient data
    const lecturers = <?php echo json_encode($lecturers); ?>;
    const classmates = <?php echo json_encode($classmates); ?>;

    // Update recipient dropdown based on type
    recipientTypeSelect.addEventListener('change', function() {
        const type = this.value;
        
        if (type === 'lecturer' && lecturers.length > 0) {
            recipientSelectionDiv.style.display = 'block';
            recipientLabel.textContent = 'Select Lecturer(s) from your department';
            recipientIds.innerHTML = '';
            
            lecturers.forEach((lecturer) => {
                const option = document.createElement('option');
                option.value = lecturer.id;
                option.textContent = lecturer.first_name + ' ' + lecturer.last_name + ' (' + lecturer.module_name + ')';
                recipientIds.appendChild(option);
            });
            
            recipientIds.removeAttribute('disabled');
            
        } else if (type === 'classmate' && classmates.length > 0) {
            recipientSelectionDiv.style.display = 'block';
            recipientLabel.textContent = 'Select Classmate(s) from your class';
            recipientIds.innerHTML = '';
            
            classmates.forEach((classmate) => {
                const option = document.createElement('option');
                option.value = classmate.id;
                option.textContent = classmate.first_name + ' ' + classmate.last_name + ' (' + classmate.registration_number + ')';
                recipientIds.appendChild(option);
            });
            
            recipientIds.removeAttribute('disabled');
            
        } else if ((type === 'lecturer' || type === 'classmate') && (lecturers.length === 0 && classmates.length === 0)) {
            recipientSelectionDiv.style.display = 'block';
            recipientIds.innerHTML = '<option value="">No recipients available in this category</option>';
            recipientIds.setAttribute('disabled', 'disabled');
            
        } else {
            recipientSelectionDiv.style.display = 'none';
            recipientIds.innerHTML = '';
        }
    });

    // Character counter
    messageText.addEventListener('input', function() {
        const count = this.value.length;
        charCount.textContent = count;
        
        if (count > 1000) {
            this.value = this.value.substring(0, 1000);
            charCount.textContent = '1000';
        }
    });

    // Form validation
    document.getElementById('messageForm').addEventListener('submit', function(e) {
        const recipientType = recipientTypeSelect.value;
        const message = messageText.value.trim();
        
        if (!recipientType || !message) {
            e.preventDefault();
            alert('Please fill in all required fields');
            return false;
        }
        
        // For lecturers and classmates, check if at least one is selected
        if ((recipientType === 'lecturer' || recipientType === 'classmate') && recipientSelectionDiv.style.display !== 'none') {
            const selected = recipientIds.selectedOptions.length;
            if (selected === 0) {
                e.preventDefault();
                alert('Please select at least one recipient');
                return false;
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
