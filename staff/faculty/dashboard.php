<?php
$pageTitle = 'Faculty';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Faculty', 'url' => 'faculty.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-university"></i> Faculty</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-university"></i>
            <p>Faculty section not configured.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


