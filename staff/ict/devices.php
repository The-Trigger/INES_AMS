<?php
$pageTitle = 'Devices';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Devices', 'url' => 'devices.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-microchip"></i> Devices</h3>
    </div>
    <div class="card-content">
        <div class="empty-state">
            <i class="fas fa-microchip"></i>
            <p>No devices registered.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


