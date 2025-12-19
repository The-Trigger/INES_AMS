<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Notifications';
$pageSubtitle = 'Manage system notifications';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$notificationId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    if ($action === 'add') {
        $notificationData = [
            'title' => sanitize($_POST['title'] ?? ''),
            'message' => sanitize($_POST['message'] ?? ''),
            'type' => sanitize($_POST['type'] ?? 'info'),
            'user_id' => !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null,
            'read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if ($db->insert('notifications', $notificationData)) {
            $message = 'Notification created successfully';
            $messageType = 'success';
            $action = 'list';
        } else {
            $message = 'Failed to create notification';
            $messageType = 'error';
        }
    } elseif ($action === 'edit' && $notificationId) {
        $notificationData = [
            'title' => sanitize($_POST['title'] ?? ''),
            'message' => sanitize($_POST['message'] ?? ''),
            'type' => sanitize($_POST['type'] ?? 'info'),
            'user_id' => !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null,
        ];
        
        if ($db->update('notifications', $notificationData, 'id = ?', [$notificationId])) {
            $message = 'Notification updated successfully';
            $messageType = 'success';
            $action = 'list';
        } else {
            $message = 'Failed to update notification';
            $messageType = 'error';
        }
    }
}

// Handle delete
if ($action === 'delete' && $notificationId) {
    if ($db->delete('notifications', 'id = ?', [$notificationId])) {
        $message = 'Notification deleted successfully';
        $messageType = 'success';
        $action = 'list';
    } else {
        $message = 'Failed to delete notification';
        $messageType = 'error';
    }
}

// Handle mark as read
if ($action === 'mark-read' && $notificationId) {
    if ($db->update('notifications', ['read' => 1, 'read_at' => date('Y-m-d H:i:s')], 'id = ?', [$notificationId])) {
        $message = 'Notification marked as read';
        $messageType = 'success';
        $action = 'list';
    }
}

// Handle mark all as read
if ($action === 'mark-all-read') {
    if ($db->update('notifications', ['read' => 1, 'read_at' => date('Y-m-d H:i:s')], '`read` = ?', [0])) {
        $message = 'All notifications marked as read';
        $messageType = 'success';
        $action = 'list';
    }
}

// Get notifications
$notifications = [];
$stats = [];
$editNotification = null;

try {
    // Get statistics
    $stats = [
        'total' => $db->count('notifications') ?? 0,
        'unread' => $db->count('notifications', '`read` = ?', [0]) ?? 0,
        'info' => $db->count('notifications', 'type = ?', ['info']) ?? 0,
        'warning' => $db->count('notifications', 'type = ?', ['warning']) ?? 0,
        'error' => $db->count('notifications', 'type = ?', ['error']) ?? 0,
        'success' => $db->count('notifications', 'type = ?', ['success']) ?? 0,
    ];
    
    // Get all notifications
    $notifications = $db->fetchAll("
        SELECT n.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
        FROM notifications n
        LEFT JOIN users u ON n.user_id = u.id
        ORDER BY n.created_at DESC
        LIMIT 1000
    ");
    
    // Get notification for editing
    if ($action === 'edit' && $notificationId) {
        $editNotification = $db->fetchRow("
            SELECT * FROM notifications WHERE id = ?
        ", [$notificationId]);
    }
} catch (Exception $e) {
    $message = 'Error loading notifications: ' . $e->getMessage();
    $messageType = 'error';
}

// Get users for dropdown
$users = [];
try {
    $users = $db->fetchAll("
        SELECT id, CONCAT(first_name, ' ', last_name) as name, email FROM users 
        WHERE status = 'active'
        ORDER BY first_name ASC, last_name ASC
        LIMIT 100
    ");
} catch (Exception $e) {
    $users = [];
}
?>

<div class="page-content">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <h1 class="page-title">
                <i class="fas fa-bell"></i> Notifications
            </h1>
            <p class="page-subtitle"><?php echo $pageSubtitle; ?></p>
        </div>
        <div class="page-header-actions">
            <?php if ($action === 'list'): ?>
                <button class="btn btn-primary" onclick="location.href='?action=add'">
                    <i class="fas fa-plus"></i> New Notification
                </button>
                <?php if ($stats['unread'] > 0): ?>
                    <button class="btn btn-secondary" onclick="location.href='?action=mark-all-read'">
                        <i class="fas fa-check-double"></i> Mark All Read
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <button class="btn btn-secondary" onclick="location.href='?action=list'">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($action === 'list'): ?>
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Notifications</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['unread']; ?></h3>
                        <p>Unread</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-info">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['info']; ?></h3>
                        <p>Info</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-danger">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['error']; ?></h3>
                        <p>Errors</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifications Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> All Notifications
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($notifications)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Recipient</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notifications as $notif): ?>
                                    <tr class="<?php echo !$notif['read'] ? 'table-active' : ''; ?>">
                                        <td>
                                            <?php if (!$notif['read']): ?>
                                                <span class="badge bg-warning">Unread</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Read</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr($notif['message'], 0, 50)); ?>...</small>
                                        </td>
                                        <td>
                                            <?php
                                            $typeClass = [
                                                'info' => 'info',
                                                'warning' => 'warning',
                                                'error' => 'danger',
                                                'success' => 'success'
                                            ][$notif['type']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $typeClass; ?>">
                                                <?php echo ucfirst($notif['type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $notif['user_name'] ? htmlspecialchars($notif['user_name']) : '<em class="text-muted">All Users</em>'; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="?action=edit&id=<?php echo $notif['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if (!$notif['read']): ?>
                                                    <a href="?action=mark-read&id=<?php echo $notif['id']; ?>" class="btn btn-outline-warning" title="Mark as Read">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="?action=delete&id=<?php echo $notif['id']; ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Are you sure?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No notifications found.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Notification Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?>"></i>
                    <?php echo $action === 'add' ? 'Create New Notification' : 'Edit Notification'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" class="form-horizontal">
                    <div class="row">
                        <div class="col-md-8">
                            <!-- Title -->
                            <div class="mb-3">
                                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" 
                                    value="<?php echo $editNotification ? htmlspecialchars($editNotification['title']) : ''; ?>"
                                    placeholder="Notification title" required>
                            </div>

                            <!-- Message -->
                            <div class="mb-3">
                                <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="message" name="message" rows="6"
                                    placeholder="Notification message" required><?php echo $editNotification ? htmlspecialchars($editNotification['message']) : ''; ?></textarea>
                            </div>

                            <!-- Type -->
                            <div class="mb-3">
                                <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="type" name="type" required>
                                    <option value="info" <?php echo ($editNotification && $editNotification['type'] === 'info') ? 'selected' : ''; ?>>Info</option>
                                    <option value="success" <?php echo ($editNotification && $editNotification['type'] === 'success') ? 'selected' : ''; ?>>Success</option>
                                    <option value="warning" <?php echo ($editNotification && $editNotification['type'] === 'warning') ? 'selected' : ''; ?>>Warning</option>
                                    <option value="error" <?php echo ($editNotification && $editNotification['type'] === 'error') ? 'selected' : ''; ?>>Error</option>
                                </select>
                            </div>

                            <!-- Recipient -->
                            <div class="mb-3">
                                <label for="user_id" class="form-label">Send To</label>
                                <select class="form-select" id="user_id" name="user_id">
                                    <option value="">All Users</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" 
                                            <?php echo ($editNotification && $editNotification['user_id'] == $user['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Leave empty to send to all users</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <!-- Preview -->
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">Preview</h6>
                                </div>
                                <div class="card-body">
                                    <div class="notification-preview">
                                        <div class="alert alert-info mb-0">
                                            <h6 id="preview-title">Notification Title</h6>
                                            <p id="preview-message" class="mb-0">Notification message will appear here</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create' : 'Update'; ?> Notification
                        </button>
                        <a href="?action=list" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.stat-card {
    display: flex;
    align-items: center;
    padding: 1.5rem;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    margin-right: 1rem;
    flex-shrink: 0;
}

.stat-content h3 {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 600;
}

.stat-content p {
    margin: 0.25rem 0 0 0;
    color: #6c757d;
    font-size: 0.875rem;
}

.notification-preview {
    padding: 1rem;
    background: white;
    border-radius: 4px;
}

.table-active {
    background-color: #fff3cd !important;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.page-header-content h1 {
    margin: 0;
    font-size: 1.75rem;
}

.page-header-content p {
    margin: 0.5rem 0 0 0;
    color: #6c757d;
}

.page-header-actions {
    display: flex;
    gap: 0.5rem;
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .page-header-actions {
        width: 100%;
        margin-top: 1rem;
    }
}
</style>

<script>
// Live preview
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    const messageInput = document.getElementById('message');
    const typeSelect = document.getElementById('type');
    const previewTitle = document.getElementById('preview-title');
    const previewMessage = document.getElementById('preview-message');
    const previewAlert = document.querySelector('.notification-preview .alert');

    if (titleInput) {
        titleInput.addEventListener('input', function() {
            previewTitle.textContent = this.value || 'Notification Title';
        });
    }

    if (messageInput) {
        messageInput.addEventListener('input', function() {
            previewMessage.textContent = this.value || 'Notification message will appear here';
        });
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', function() {
            const alertClasses = ['alert-info', 'alert-success', 'alert-warning', 'alert-danger'];
            alertClasses.forEach(cls => previewAlert.classList.remove(cls));
            
            const typeMap = {
                'info': 'alert-info',
                'success': 'alert-success',
                'warning': 'alert-warning',
                'error': 'alert-danger'
            };
            
            previewAlert.classList.add(typeMap[this.value] || 'alert-info');
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
