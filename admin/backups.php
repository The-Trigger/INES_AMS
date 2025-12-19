<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Database Backups';
$pageSubtitle = 'Manage system backups and restore points';

require_once 'includes/header.php';

// Check super admin access
if (!hasRole(['super_admin'])) {
    redirect('dashboard.php');
}

$db = new Database();
$message = '';
$messageType = '';
$backups = [];

// Handle backup creation
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'create_backup') {
    try {
        $backupDir = UPLOAD_PATH . 'backups/';
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backupFile = $backupDir . 'backup_' . $timestamp . '.sql';
        
        // Create backup using mysqldump
        $command = sprintf(
            'mysqldump --user=%s --password=%s %s > %s',
            escapeshellarg(DB_USER),
            escapeshellarg(DB_PASS),
            escapeshellarg(DB_NAME),
            escapeshellarg($backupFile)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($backupFile)) {
            // Log the backup
            $db->query(
                "INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())",
                [$_SESSION['user_id'], 'backup_created', 'Database backup created: ' . basename($backupFile)]
            );
            
            $message = 'Backup created successfully: ' . basename($backupFile);
            $messageType = 'success';
        } else {
            $message = 'Failed to create backup';
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'Error creating backup: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle backup deletion
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_backup') {
    try {
        $backupFile = UPLOAD_PATH . 'backups/' . basename($_POST['backup_file']);
        
        if (file_exists($backupFile) && unlink($backupFile)) {
            $db->query(
                "INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())",
                [$_SESSION['user_id'], 'backup_deleted', 'Database backup deleted: ' . basename($backupFile)]
            );
            
            $message = 'Backup deleted successfully';
            $messageType = 'success';
        } else {
            $message = 'Failed to delete backup';
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'Error deleting backup: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get list of backups
try {
    $backupDir = UPLOAD_PATH . 'backups/';
    if (file_exists($backupDir)) {
        $files = array_diff(scandir($backupDir, SCANDIR_SORT_DESCENDING), ['.', '..']);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
                $filePath = $backupDir . $file;
                $backups[] = [
                    'name' => $file,
                    'size' => filesize($filePath),
                    'created' => filemtime($filePath),
                    'path' => $filePath
                ];
            }
        }
    }
} catch (Exception $e) {
    $backups = [];
}

// Get database size
$dbSize = 0;
try {
    $result = $db->fetchRow("
        SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size
        FROM information_schema.tables
        WHERE table_schema = ?
    ", [DB_NAME]);
    $dbSize = $result['size'] ?? 0;
} catch (Exception $e) {
    $dbSize = 0;
}

// Get server info
$serverInfo = [
    'php_version' => phpversion(),
    'mysql_version' => $db->fetchRow("SELECT VERSION() as version")['version'] ?? 'Unknown',
    'disk_free' => disk_free_space('/') / 1024 / 1024 / 1024,
    'disk_total' => disk_total_space('/') / 1024 / 1024 / 1024
];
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
    <div class="row">
        <!-- Statistics Cards -->
        <div class="col-md-3 mb-4">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-database"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($dbSize, 2); ?> MB</h3>
                    <p>Database Size</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-save"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($backups); ?></h3>
                    <p>Total Backups</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-hdd"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($serverInfo['disk_free'], 2); ?> GB</h3>
                    <p>Disk Free Space</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-server"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($serverInfo['disk_total'], 2); ?> GB</h3>
                    <p>Total Disk Space</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history"></i> Backup History
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($backups)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc;"></i>
                            <p class="mt-3 text-muted">No backups found. Create your first backup now.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Backup File</th>
                                        <th>Size</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-file-archive"></i>
                                            <?php echo htmlspecialchars($backup['name']); ?>
                                        </td>
                                        <td><?php echo number_format($backup['size'] / 1024 / 1024, 2); ?> MB</td>
                                        <td><?php echo date('M d, Y H:i', $backup['created']); ?></td>
                                        <td>
                                            <a href="<?php echo UPLOAD_URL . 'backups/' . $backup['name']; ?>" 
                                               class="btn btn-sm btn-primary" download>
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Delete this backup?');">
                                                <input type="hidden" name="action" value="delete_backup">
                                                <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['name']); ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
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

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-plus-circle"></i> Create Backup
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="create_backup">
                        <div class="mb-3">
                            <p class="text-muted small">
                                <i class="fas fa-info-circle"></i> 
                                Creating a backup will save the entire database to a file. 
                                This may take a few moments depending on database size.
                            </p>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus"></i> Create Backup Now
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-server"></i> Server Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">PHP Version</small>
                        <p class="mb-0"><?php echo htmlspecialchars($serverInfo['php_version']); ?></p>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted">MySQL Version</small>
                        <p class="mb-0"><?php echo htmlspecialchars($serverInfo['mysql_version']); ?></p>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted">Disk Usage</small>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo (($serverInfo['disk_total'] - $serverInfo['disk_free']) / $serverInfo['disk_total']) * 100; ?>%">
                            </div>
                        </div>
                        <small class="text-muted">
                            <?php echo number_format($serverInfo['disk_total'] - $serverInfo['disk_free'], 2); ?> GB / 
                            <?php echo number_format($serverInfo['disk_total'], 2); ?> GB
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
