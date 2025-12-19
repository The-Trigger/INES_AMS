<?php
$pageTitle = 'Examinations Dashboard';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php']
];
require_once '../includes/header.php';
?>
<div class='dashboard-card'>
    <div class='card-header'>
        <h3><i class='fas fa-clipboard-list'></i> Examinations Dashboard</h3>
    </div>
    <div class='card-content'>
        <div class='row'>
            <div class='col-md-4 mb-3'>
                <div class='p-3 border rounded'>
                    <h5>Manage Examinations</h5>
                    <a href='examinations.php' class='btn btn-sm btn-outline-primary'>Open</a>
                </div>
            </div>
            <div class='col-md-4 mb-3'>
                <div class='p-3 border rounded'>
                    <h5>Exam Requests</h5>
                    <a href='exam-requests.php' class='btn btn-sm btn-outline-warning'>Open</a>
                </div>
            </div>
            <div class='col-md-4 mb-3'>
                <div class='p-3 border rounded'>
                    <h5>Manage Grades</h5>
                    <a href='grades.php' class='btn btn-sm btn-outline-success'>Open</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
