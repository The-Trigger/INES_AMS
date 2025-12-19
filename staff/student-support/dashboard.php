<?php
$pageTitle = 'Student Support Dashboard';
$breadcrumbs = [['title' => 'Dashboard', 'url' => 'dashboard.php']];
require_once '../includes/header.php';
?>
<div class='dashboard-card'>
    <div class='card-header'><h3><i class='fas fa-user-friends'></i> Student Support Dashboard</h3></div>
    <div class='card-content'>
        <div class='row'>
            <div class='col-md-6 mb-3'><div class='p-3 border rounded'><h5>Students</h5><a href='students.php' class='btn btn-sm btn-outline-primary'>Open</a></div></div>
            <div class='col-md-6 mb-3'><div class='p-3 border rounded'><h5>Attendance</h5><a href='attendance.php' class='btn btn-sm btn-outline-success'>Open</a></div></div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
