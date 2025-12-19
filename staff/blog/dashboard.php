<?php
$pageTitle = 'Blog Manager Dashboard';
$breadcrumbs = [['title' => 'Dashboard', 'url' => 'dashboard.php']];
require_once '../includes/header.php';
?>
<div class='dashboard-card'>
    <div class='card-header'><h3><i class='fas fa-blog'></i> Blog Manager Dashboard</h3></div>
    <div class='card-content'>
        <div class='row'>
            <div class='col-md-3 mb-3'><div class='p-3 border rounded'><h5>Blog</h5><a href='blog.php' class='btn btn-sm btn-outline-primary'>Open</a></div></div>
            <div class='col-md-3 mb-3'><div class='p-3 border rounded'><h5>News</h5><a href='news.php' class='btn btn-sm btn-outline-success'>Open</a></div></div>
            <div class='col-md-3 mb-3'><div class='p-3 border rounded'><h5>Events</h5><a href='events.php' class='btn btn-sm btn-outline-info'>Open</a></div></div>
            <div class='col-md-3 mb-3'><div class='p-3 border rounded'><h5>Gallery</h5><a href='gallery.php' class='btn btn-sm btn-outline-warning'>Open</a></div></div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
