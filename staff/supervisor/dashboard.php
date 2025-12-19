<?php
$pageTitle = 'Lecturer Supervisor Dashboard';
$breadcrumbs = [['title' => 'Dashboard', 'url' => 'dashboard.php']];
require_once '../includes/header.php';
?>
<div class='dashboard-card'>
    <div class='card-header'><h3><i class='fas fa-user-tie'></i> Lecturer Supervisor Dashboard</h3></div>
    <div class='card-content'>
        <div class='row'>
            <div class='col-md-4 mb-3'><div class='p-3 border rounded'><h5>Lecturers</h5><a href='lecturers.php' class='btn btn-sm btn-outline-primary'>Open</a></div></div>
            <div class='col-md-4 mb-3'><div class='p-3 border rounded'><h5>Assignments</h5><a href='assignments.php' class='btn btn-sm btn-outline-success'>Open</a></div></div>
            <div class='col-md-4 mb-3'><div class='p-3 border rounded'><h5>Grades</h5><a href='grades.php' class='btn btn-sm btn-outline-info'>Open</a></div></div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
