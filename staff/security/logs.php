<?php
$pageTitle = 'System Logs';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'System Logs', 'url' => 'logs.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-file-alt"></i> System Logs</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-file-alt"></i>
            <p>No logs found.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


