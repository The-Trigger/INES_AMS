<?php
$pageTitle = 'Systems';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Systems', 'url' => 'systems.php']
];
require_once '../includes/header.php';

// Check access
if (!RoleAccess::hasAccess($currentUser['role'], 'systems')) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-server"></i> Systems</h3>
    </div>
    <div class="card-content">
        <div class="systems-grid">
            <div class="system-card">
                <div class="system-icon">
                    <i class="fas fa-server text-primary"></i>
                </div>
                <div class="system-info">
                    <h4>Database Server</h4>
                    <p>Status: <span class="status-online">Online</span></p>
                    <p>Version: MySQL 8.0</p>
                </div>
            </div>
            <div class="system-card">
                <div class="system-icon">
                    <i class="fas fa-globe text-success"></i>
                </div>
                <div class="system-info">
                    <h4>Web Server</h4>
                    <p>Status: <span class="status-online">Online</span></p>
                    <p>Apache 2.4</p>
                </div>
            </div>
            <div class="system-card">
                <div class="system-icon">
                    <i class="fas fa-envelope text-info"></i>
                </div>
                <div class="system-info">
                    <h4>Email System</h4>
                    <p>Status: <span class="status-online">Online</span></p>
                    <p>SMTP Ready</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.systems-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.system-card {
    display: flex;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.system-icon {
    font-size: 3rem;
    margin-right: 20px;
}

.system-info h4 {
    margin: 0 0 10px 0;
    color: #2c3e50;
}

.system-info p {
    margin: 5px 0;
    color: #6c757d;
}

.status-online {
    color: #28a745;
    font-weight: bold;
}
</style>

<?php include '../includes/footer.php'; ?>
