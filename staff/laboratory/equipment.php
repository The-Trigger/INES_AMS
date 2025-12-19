<?php
$pageTitle = 'Equipment';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Equipment', 'url' => 'equipment.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-tools"></i> Equipment</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-tools"></i>
            <p>No equipment data.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


