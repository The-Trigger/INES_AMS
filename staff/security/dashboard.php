<?php
$pageTitle = 'Security';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Security', 'url' => 'security.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-shield-alt"></i> Security</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-shield-alt"></i>
            <p>No security incidents.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


