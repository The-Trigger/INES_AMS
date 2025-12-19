<?php
$pageTitle = 'Notifications';
require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

// Get filter parameters
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? 'all';
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query conditions
$whereConditions = ["n.user_id = ?"];
$params = [$currentUser['id']];

if ($typeFilter) {
    $whereConditions[] = "n.type = ?";
    $params[] = $typeFilter;
}

if ($statusFilter === 'unread') {
    $whereConditions[] = "n.read_at IS NULL";
} elseif ($statusFilter === 'read') {
    $whereConditions[] = "n.read_at IS NOT NULL";
}

$whereClause = implode(' AND ', $whereConditions);

// Get notifications
try {
    $notifications = $security->getDatabase()->fetchAll(
        "SELECT n.*, 
                CASE 
                    WHEN n.read_at IS NULL THEN 'unread'
                    ELSE 'read'
                END as status
         FROM notifications n
         WHERE $whereClause
         ORDER BY n.created_at DESC
         LIMIT $limit OFFSET $offset",
        $params
    );
} catch (Exception $e) {
    $notifications = [];
}

// Get total count for pagination
try {
    $countResult = $security->getDatabase()->fetchOne(
        "SELECT COUNT(*) as count FROM notifications n WHERE $whereClause",
        $params
    );
    $totalNotifications = is_array($countResult) ? ($countResult['count'] ?? 0) : ($countResult ?? 0);
} catch (Exception $e) {
    $totalNotifications = 0;
}

// Get notification statistics
try {
    $notificationStats = $security->getDatabase()->fetchRow(
        "SELECT 
            COUNT(*) as total_notifications,
            SUM(CASE WHEN n.read_at IS NULL THEN 1 ELSE 0 END) as unread_notifications,
            SUM(CASE WHEN n.read_at IS NOT NULL THEN 1 ELSE 0 END) as read_notifications,
            SUM(CASE WHEN DATE(n.created_at) = CURDATE() THEN 1 ELSE 0 END) as today_notifications
         FROM notifications n
         WHERE n.user_id = ?",
        [$currentUser['id']]
    );
} catch (Exception $e) {
    $notificationStats = [
        'total_notifications' => 0,
        'unread_notifications' => 0,
        'read_notifications' => 0,
        'today_notifications' => 0
    ];
}

// Calculate pagination
$totalPages = ceil($totalNotifications / $limit);

// Helper functions
function getNotificationIcon($type) {
    switch ($type) {
        case 'assignment': return 'fas fa-tasks';
        case 'grade': return 'fas fa-star';
        case 'attendance': return 'fas fa-calendar-check';
        case 'announcement': return 'fas fa-bullhorn';
        case 'exam': return 'fas fa-clipboard-list';
        case 'payment': return 'fas fa-credit-card';
        case 'message': return 'fas fa-envelope';
        case 'system': return 'fas fa-cog';
        default: return 'fas fa-bell';
    }
}

function getNotificationColor($type) {
    switch ($type) {
        case 'assignment': return 'warning';
        case 'grade': return 'success';
        case 'attendance': return 'info';
        case 'announcement': return 'primary';
        case 'exam': return 'danger';
        case 'payment': return 'warning';
        case 'message': return 'info';
        case 'system': return 'secondary';
        default: return 'primary';
    }
}

?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Notifications</h1>
            <p class="text-muted">Stay updated with your academic activities</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="markAllAsRead()">
                <i class="fas fa-check-double"></i> Mark All Read
            </button>
            <button class="btn btn-outline-secondary" onclick="clearAllNotifications()">
                <i class="fas fa-trash"></i> Clear All
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $notificationStats['total_notifications']; ?></h3>
                    <p class="stat-label">Total Notifications</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $notificationStats['unread_notifications']; ?></h3>
                    <p class="stat-label">Unread Notifications</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $notificationStats['read_notifications']; ?></h3>
                    <p class="stat-label">Read Notifications</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $notificationStats['today_notifications']; ?></h3>
                    <p class="stat-label">Today's Notifications</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-filter text-primary me-2"></i>
                Filter Notifications
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="type" class="form-label">Type</label>
                    <select name="type" id="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="assignment" <?php echo $typeFilter === 'assignment' ? 'selected' : ''; ?>>Assignments</option>
                        <option value="grade" <?php echo $typeFilter === 'grade' ? 'selected' : ''; ?>>Grades</option>
                        <option value="attendance" <?php echo $typeFilter === 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                        <option value="announcement" <?php echo $typeFilter === 'announcement' ? 'selected' : ''; ?>>Announcements</option>
                        <option value="exam" <?php echo $typeFilter === 'exam' ? 'selected' : ''; ?>>Examinations</option>
                        <option value="payment" <?php echo $typeFilter === 'payment' ? 'selected' : ''; ?>>Payments</option>
                        <option value="message" <?php echo $typeFilter === 'message' ? 'selected' : ''; ?>>Messages</option>
                        <option value="system" <?php echo $typeFilter === 'system' ? 'selected' : ''; ?>>System</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="unread" <?php echo $statusFilter === 'unread' ? 'selected' : ''; ?>>Unread</option>
                        <option value="read" <?php echo $statusFilter === 'read' ? 'selected' : ''; ?>>Read</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="notifications.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Notifications List -->
    <?php if (!empty($notifications)): ?>
        <div class="notifications-list">
            <?php foreach ($notifications as $notification): ?>
                <div class="notification-item <?php echo $notification['status'] === 'unread' ? 'unread' : ''; ?>" 
                     data-id="<?php echo $notification['id']; ?>">
                    <div class="notification-icon">
                        <i class="<?php echo getNotificationIcon($notification['type']); ?> text-<?php echo getNotificationColor($notification['type']); ?>"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-header">
                            <h6 class="notification-title">
                                <?php echo htmlspecialchars($notification['title']); ?>
                                <?php if ($notification['status'] === 'unread'): ?>
                                    <span class="badge bg-primary ms-2">New</span>
                                <?php endif; ?>
                            </h6>
                            <small class="notification-time text-muted">
                                <?php echo timeAgo($notification['created_at']); ?>
                            </small>
                        </div>
                        <p class="notification-text">
                            <?php echo htmlspecialchars($notification['message']); ?>
                        </p>
                        <div class="notification-meta">
                            <span class="badge bg-<?php echo getNotificationColor($notification['type']); ?>">
                                <?php echo ucfirst($notification['type']); ?>
                            </span>
                            <?php if ($notification['action_url']): ?>
                                <a href="<?php echo htmlspecialchars($notification['action_url']); ?>" 
                                   class="btn btn-sm btn-outline-primary ms-2">
                                    View Details
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="notification-actions">
                        <?php if ($notification['status'] === 'unread'): ?>
                            <button class="btn btn-sm btn-outline-success" 
                                    onclick="markAsRead(<?php echo $notification['id']; ?>)"
                                    title="Mark as read">
                                <i class="fas fa-check"></i>
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-outline-danger" 
                                onclick="deleteNotification(<?php echo $notification['id']; ?>)"
                                title="Delete notification">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Notifications pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&type=<?php echo $typeFilter; ?>&status=<?php echo $statusFilter; ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&type=<?php echo $typeFilter; ?>&status=<?php echo $statusFilter; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&type=<?php echo $typeFilter; ?>&status=<?php echo $statusFilter; ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <!-- No Notifications Message -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Notifications Found</h5>
                <p class="text-muted">
                    <?php if ($typeFilter || $statusFilter !== 'all'): ?>
                        No notifications match your current filters. Try adjusting your filter criteria.
                    <?php else: ?>
                        You don't have any notifications yet. When you receive notifications, they will appear here.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.notifications-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.notification-item {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: flex-start;
    gap: 15px;
    transition: all 0.3s ease;
    position: relative;
}

.notification-item:hover {
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.notification-item.unread {
    border-left: 4px solid #007bff;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
}

.notification-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.notification-content {
    flex: 1;
}

.notification-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 8px;
}

.notification-title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #2c3e50;
}

.notification-text {
    color: #495057;
    margin-bottom: 12px;
    line-height: 1.5;
}

.notification-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.notification-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex-shrink: 0;
}

.notification-time {
    font-size: 12px;
    white-space: nowrap;
}

@media (max-width: 768px) {
    .notification-item {
        flex-direction: column;
        gap: 12px;
    }
    
    .notification-header {
        flex-direction: column;
        gap: 8px;
        align-items: flex-start;
    }
    
    .notification-actions {
        flex-direction: row;
        align-self: flex-end;
    }
}

/* Animation for new notifications */
@keyframes slideInNotification {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.notification-item.new {
    animation: slideInNotification 0.3s ease-out;
}
</style>

<script>
function markAsRead(notificationId) {
    fetch('api/notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken
        },
        body: JSON.stringify({
            action: 'mark_read',
            notification_id: notificationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notificationElement = document.querySelector(`[data-id="${notificationId}"]`);
            notificationElement.classList.remove('unread');
            notificationElement.querySelector('.badge').remove();
            notificationElement.querySelector('.notification-actions .btn-outline-success').remove();
            StudentPortal.showToast('Notification marked as read', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        StudentPortal.showToast('Failed to mark as read', 'error');
    });
}

function markAllAsRead() {
    if (confirm('Mark all notifications as read?')) {
        fetch('api/notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken
            },
            body: JSON.stringify({
                action: 'mark_all_read'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                    const badge = item.querySelector('.badge');
                    if (badge) badge.remove();
                    const readBtn = item.querySelector('.btn-outline-success');
                    if (readBtn) readBtn.remove();
                });
                StudentPortal.showToast('All notifications marked as read', 'success');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            StudentPortal.showToast('Failed to mark all as read', 'error');
        });
    }
}

function deleteNotification(notificationId) {
    if (confirm('Delete this notification?')) {
        fetch('api/notifications.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken
            },
            body: JSON.stringify({
                notification_id: notificationId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const notificationElement = document.querySelector(`[data-id="${notificationId}"]`);
                notificationElement.style.opacity = '0';
                notificationElement.style.transform = 'translateX(-100%)';
                setTimeout(() => {
                    notificationElement.remove();
                }, 300);
                StudentPortal.showToast('Notification deleted', 'success');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            StudentPortal.showToast('Failed to delete notification', 'error');
        });
    }
}

function clearAllNotifications() {
    if (confirm('Delete all notifications? This action cannot be undone.')) {
        fetch('api/notifications.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken
            },
            body: JSON.stringify({
                action: 'clear_all'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(-100%)';
                });
                setTimeout(() => {
                    location.reload();
                }, 300);
                StudentPortal.showToast('All notifications cleared', 'success');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            StudentPortal.showToast('Failed to clear notifications', 'error');
        });
    }
}

// Auto-refresh notifications every 30 seconds
setInterval(() => {
    // Check for new notifications
    fetch('api/notifications.php?action=check_new')
        .then(response => response.json())
        .then(data => {
            if (data.new_count > 0) {
                // Update notification badge in header
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    badge.textContent = data.new_count;
                    badge.style.display = 'inline';
                }
            }
        })
        .catch(error => console.error('Error checking notifications:', error));
}, 30000);
</script>

<?php require_once 'includes/footer.php'; ?>
