<?php
$pageTitle = 'Finance';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Finance', 'url' => 'finance.php']
];
require_once '../includes/header.php';
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-money-bill-wave"></i> Finance</h3>
    </div>
    <div class="card-content">
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="p-3 border rounded">
                    <h5>Record Payment</h5>
                    <a href="payments.php?action=add" class="btn btn-sm btn-outline-success">Open</a>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="p-3 border rounded">
                    <h5>Invoices</h5>
                    <a href="invoices.php" class="btn btn-sm btn-outline-primary">Open</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>


