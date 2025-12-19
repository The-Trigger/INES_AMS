<?php
$pageTitle = 'Users';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Users', 'url' => 'users.php']
];
require_once '../includes/header.php';

// Check access
if (!RoleAccess::hasAccess($currentUser['role'], 'users')) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-users"></i> Users</h3>
    </div>
    <div class="card-content">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rows = (new Database())->fetchAll("SELECT first_name,last_name,email,role,status FROM users ORDER BY first_name");
                    if (empty($rows)): ?>
                        <tr><td colspan="4" class="text-center text-muted">No users found</td></tr>
                    <?php else:
                        foreach ($rows as $u): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['first_name'].' '.$u['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo htmlspecialchars(RoleAccess::getRoleDisplayName($u['role'])); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($u['status'])); ?></td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
