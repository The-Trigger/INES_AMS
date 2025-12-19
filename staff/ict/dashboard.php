<?php
$pageTitle = 'ICT Management';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'ICT Management', 'url' => 'ict.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-server"></i> ICT Management</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-server"></i>
            <p>No ICT items configured.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


