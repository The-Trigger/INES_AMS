<?php
$pageTitle = 'Laboratories';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Laboratories', 'url' => 'laboratories.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-flask"></i> Laboratories</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-flask"></i>
            <p>No labs configured.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


