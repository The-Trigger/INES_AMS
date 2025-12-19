<?php
$pageTitle = 'Submissions';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Submissions', 'url' => 'submissions.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-paper-plane"></i> Submissions</h3>
        <a href="submissions.php?action=add" class="btn btn-sm btn-outline-primary">New Submission</a>
    </div>
    <div class="card-content">
        <div id="submissionsList" class="list-group"></div>
        <div class="empty-state" id="submissionsEmpty">
            <i class="fas fa-inbox"></i>
            <p>No submissions yet.</p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


