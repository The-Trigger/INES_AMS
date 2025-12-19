<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'System Logs';
$pageSubtitle = 'Monitor system activities and user actions';

require_once 'includes/header.php';

// Check super admin access
if (!hasRole(['super_admin'])) {
    redirect('dashboard.php');
}

$db = new Database();
$page = (int)($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$message = '';
$messageType = '';

// Handle log deletion
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'clear_logs') {
    try {
        if ($db->query("DELETE FROM activity_logs")) {
            $message = 'All logs cleared successfully';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error clearing logs: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Build query
$whereClause = '1=1';
$params = [];

if ($filter !== 'all') {
    $whereClause .= ' AND action = ?';
    $params[] = $filter;
}

if (!empty($search)) {
    $whereClause .= ' AND (details LIKE ? OR user_id IN (SELECT id FROM users WHERE CONCAT(first_name, " ", last_name) LIKE ?))';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Get total count
$totalResult = $db->fetchRow(
    "SELECT COUNT(*) as total FROM activity_logs WHERE $whereClause",
    $params
);
$total = $totalResult['total'] ?? 0;
$totalPages = ceil($total / $limit);

// Get logs
$logs = [];
try {
    $logs = $db->fetchAll(
        "SELECT al.*, u.first_name, u.last_name, u.email
         FROM activity_logs al
         LEFT JOIN users u ON al.user_id = u.id
         WHERE $whereClause
         ORDER BY al.created_at DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$limit, $offset])
    );
} catch (Exception $e) {
    $logs = [];
}

// Get statistics
$stats = [];
try {
    $stats = [
        'total_logs' => $db->count('activity_logs'),
        'today_logs' => $db->count('activity_logs', 'DATE(created_at) = CURDATE()'),
        'login_logs' => $db->count('activity_logs', 'action = ?', ['login']),
        'error_logs' => $db->count('activity_logs', 'action LIKE ?', ['%error%'])
    ];
} catch (Exception $e) {
    $stats = ['total_logs' => 0, 'today_logs' => 0, 'login_logs' => 0, 'error_logs' => 0];
}

// Get action types for filter
$actionTypes = [];
try {
    $actionTypes = $db->fetchAll(
        "SELECT DISTINCT action FROM activity_logs ORDER BY action ASC"
    );
} catch (Exception $e) {
    $actionTypes = [];
}

// Get action color
function getActionColor($action) {
    $colors = [
        'login' => 'success',
        'logout' => 'info',
        'create' => 'primary',
        'update' => 'warning',
        'delete' => 'danger',
        'backup' => 'secondary',
        'error' => 'danger'
    ];
    
    foreach ($colors as $key => $color) {
        if (strpos($action, $key) !== false) {
            return $color;
        }
    }
    return 'secondary';
}

// Get action icon
function getActionIcon($action) {
    $icons = [
        'login' => 'fa-sign-in-alt',
        'logout' => 'fa-sign-out-alt',
        'create' => 'fa-plus-circle',
        'update' => 'fa-edit',
        'delete' => 'fa-trash',
        'backup' => 'fa-save',
        'error' => 'fa-exclamation-circle'
    ];
    
    foreach ($icons as $key => $icon) {
        if (strpos($action, $key) !== false) {
            return $icon;
        }
    }
    return 'fa-info-circle';
}
?>

<div class="page-header">
    <div class="header-content">
        <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
        <p class="subtitle"><?php echo htmlspecialchars($pageSubtitle); ?></p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-list"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['total_logs']); ?></h3>
                    <p>Total Logs</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-calendar-today"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['today_logs']); ?></h3>
                    <p>Today's Logs</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['login_logs']); ?></h3>
                    <p>Login Attempts</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['error_logs']); ?></h3>
                    <p>Error Logs</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search logs..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <select name="filter" class="form-select">
                        <option value="all">All Actions</option>
                        <?php foreach ($actionTypes as $type): ?>
                        <option value="<?php echo htmlspecialchars($type['action']); ?>" 
                                <?php echo $filter === $type['action'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(ucfirst($type['action'])); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-history"></i> Activity Logs
            </h5>
            <form method="POST" style="display: inline;" onsubmit="return confirm('Clear all logs? This cannot be undone.');">
                <input type="hidden" name="action" value="clear_logs">
                <button type="submit" class="btn btn-sm btn-danger">
                    <i class="fas fa-trash"></i> Clear All
                </button>
            </form>
        </div>
        <div class="card-body">
            <?php if (empty($logs)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc;"></i>
                    <p class="mt-3 text-muted">No logs found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <?php if ($log['first_name']): ?>
                                        <span class="badge bg-info">
                                            <?php echo htmlspecialchars($log['first_name'] . ' ' . $log['last_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">System</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo getActionColor($log['action']); ?>">
                                        <i class="fas <?php echo getActionIcon($log['action']); ?>"></i>
                                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $log['action']))); ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars(substr($log['details'], 0, 50)); ?></small>
                                    <?php if (strlen($log['details']) > 50): ?>
                                        <br><small class="text-muted">...</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($log['ip_address']); ?></code>
                                </td>
                                <td>
                                    <small><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $filter !== 'all' ? '&filter=' . urlencode($filter) : ''; ?>">First</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $filter !== 'all' ? '&filter=' . urlencode($filter) : ''; ?>">Previous</a>
                        </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $filter !== 'all' ? '&filter=' . urlencode($filter) : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $filter !== 'all' ? '&filter=' . urlencode($filter) : ''; ?>">Next</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $totalPages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $filter !== 'all' ? '&filter=' . urlencode($filter) : ''; ?>">Last</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
