<?php
$pageTitle = 'Lecturers';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Lecturers', 'url' => 'lecturers.php']
];
require_once '../includes/header.php';

// Check access
if (!RoleAccess::hasAccess($currentUser['role'], 'lecturers')) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}

$db = new Database();
$scope = getStaffScope();
$roleKey = strtolower($currentUser['role'] ?? '');
$isDeptHead = ($roleKey === 'department_head');

// Load lecturers; for HoD, scope to department lecturers teaching in their department
if ($isDeptHead && $scope['type'] === 'department') {
    $rows = $db->fetchAll("
        SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.phone, u.role, u.status, u.last_login, u.created_at
        FROM users u
        JOIN modules m ON m.assigned_lecturer_id = u.id
        JOIN classes c ON m.class_id = c.id
        WHERE u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor') AND c.department_id = ?
        ORDER BY u.first_name
    ", [$scope['id']]);
} else {
    $rows = $db->fetchAll("SELECT id, first_name, last_name, email, phone, role, status, last_login, created_at FROM users WHERE role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor') ORDER BY first_name");
}
?>
<div class="dashboard-card">
    <div class="card-header">
		<h3><i class="fas fa-chalkboard-Lecturer"></i> Lecturers</h3>
    </div>
    <div class="card-content">
		<div class="border rounded p-3 mb-3">
			<h6 class="mb-2">Message Lecturers or Classes</h6>
			<form class="row g-2" method="post" action="../api/messages.php">
				<input type="hidden" name="action" value="send">
				<div class="col-md-3">
					<select class="form-select" name="recipient_type">
						<option value="role">Role</option>
						<option value="class">Class</option>
						<option value="user">User</option>
					</select>
				</div>
				<div class="col-md-4">
					<input type="text" name="recipient_id" class="form-control" placeholder="e.g., lecturer or class_id or user_id" required>
				</div>
				<div class="col-md-4">
					<input type="text" name="body" class="form-control" placeholder="Your message" required>
				</div>
				<div class="col-md-1 d-grid">
					<button class="btn btn-sm btn-primary" type="submit">Send</button>
				</div>
			</form>
		</div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
						<th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
						<?php if ($isDeptHead): ?>
						<th>Actions</th>
						<?php endif; ?>
                    </tr>
                </thead>
                <tbody>
					<?php if (empty($rows)): ?>
						<tr><td colspan="<?php echo $isDeptHead ? 7 : 6; ?>" class="text-center text-muted">No lecturers found</td></tr>
					<?php else:
						foreach ($rows as $t): ?>
                            <tr>
								<td><?php echo (int)$t['id']; ?></td>
                                <td><?php echo htmlspecialchars($t['first_name'].' '.$t['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($t['email']); ?></td>
                                <td><?php echo htmlspecialchars($t['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars(RoleAccess::getRoleDisplayName($t['role'])); ?></td>
                                <td>
									<span class="badge bg-<?php echo $t['status'] === 'active' ? 'success' : ($t['status'] === 'suspended' ? 'danger' : 'warning'); ?>">
										<?php echo htmlspecialchars(ucfirst($t['status'])); ?>
									</span>
								</td>
								<?php if ($isDeptHead): ?>
								<td>
									<button class="btn btn-sm btn-outline-info" onclick="openViewLecturer(<?php echo (int)$t['id']; ?>)" title="View Details">
										<i class="fas fa-eye"></i> View
									</button>
									<button class="btn btn-sm btn-outline-primary" onclick="openEditLecturer(<?php echo (int)$t['id']; ?>)" title="Edit">
										<i class="fas fa-edit"></i> Edit
									</button>
								</td>
								<?php endif; ?>
                            </tr>
                        <?php endforeach;
					endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isDeptHead): ?>
<!-- View Details Modal -->
<div class="modal fade" id="viewLecturerModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-xl">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Lecturer Details</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body" id="viewLecturerContent">
				<div class="text-center py-5">
					<div class="spinner-border text-primary" role="status">
						<span class="visually-hidden">Loading...</span>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				<button type="button" class="btn btn-primary" id="editFromViewBtn" onclick="editFromView()">Edit Lecturer</button>
			</div>
		</div>
	</div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editLecturerModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Edit Lecturer</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form method="post" action="../api/lecturers.php" id="editLecturerForm">
				<input type="hidden" name="action" value="update">
				<input type="hidden" name="id" id="edit_id">
				<div class="modal-body">
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label">First Name <span class="text-danger">*</span></label>
							<input type="text" class="form-control" name="first_name" id="edit_first_name" required>
						</div>
						<div class="col-md-6">
							<label class="form-label">Last Name <span class="text-danger">*</span></label>
							<input type="text" class="form-control" name="last_name" id="edit_last_name" required>
						</div>
						<div class="col-md-6">
							<label class="form-label">Email</label>
							<input type="email" class="form-control" name="email" id="edit_email">
						</div>
						<div class="col-md-6">
							<label class="form-label">Phone</label>
							<input type="text" class="form-control" name="phone" id="edit_phone">
						</div>
						<div class="col-md-6">
							<label class="form-label">Status</label>
							<select class="form-select" name="status" id="edit_status">
								<option value="active">Active</option>
								<option value="inactive">Inactive</option>
								<option value="suspended">Suspended</option>
							</select>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
					<button type="submit" class="btn btn-primary">Save changes</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
function openViewLecturer(id) {
	fetch('api/lecturers.php?action=get&id=' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}})
		.then(r => r.json())
		.then(res => {
			if (!res.success) { alert(res.message || 'Failed to load lecturer details'); return; }
			const d = res.data;
			const avatar = d.avatar ? '../uploads/profiles/' + d.avatar : '../assets/img/default-avatar.svg';
			let modulesHtml = '';
			if (d.modules && d.modules.length > 0) {
				modulesHtml = '<ul class="list-group list-group-flush">';
				d.modules.forEach(m => {
					modulesHtml += `<li class="list-group-item">
						<strong>${m.name}</strong> (${m.code || 'N/A'})<br>
						<small class="text-muted">Class: ${m.class_name || 'N/A'} | Department: ${m.department_name || 'N/A'}</small>
					</li>`;
				});
				modulesHtml += '</ul>';
			} else {
				modulesHtml = '<p class="text-muted">No modules assigned</p>';
			}
			
			let html = `
				<div class="row">
					<div class="col-md-4 text-center mb-4">
						<img src="${avatar}" class="rounded-circle mb-3" width="150" height="150" style="object-fit: cover; border: 3px solid #dee2e6;">
						<h4>${d.first_name} ${d.last_name}</h4>
						<p class="text-muted mb-0">${d.role ? d.role.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'Lecturer'}</p>
					</div>
					<div class="col-md-8">
						<h6 class="text-primary mb-3 border-bottom pb-2">Personal Information</h6>
						<table class="table table-sm table-borderless">
							<tr><td class="fw-bold" style="width: 40%;">Lecturer ID:</td><td>${d.id}</td></tr>
							<tr><td class="fw-bold">Full Name:</td><td>${d.first_name} ${d.last_name}</td></tr>
							<tr><td class="fw-bold">Email:</td><td>${d.email || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Phone:</td><td>${d.phone || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Username:</td><td>${d.username || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Role:</td><td>${d.role ? d.role.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'Lecturer'}</td></tr>
							<tr><td class="fw-bold">Status:</td><td><span class="badge bg-${d.status === 'active' ? 'success' : (d.status === 'suspended' ? 'danger' : 'warning')}">${d.status}</span></td></tr>
						</table>
						<h6 class="text-primary mb-3 mt-4 border-bottom pb-2">Teaching Information</h6>
						<table class="table table-sm table-borderless">
							<tr><td class="fw-bold" style="width: 40%;">Modules Assigned:</td><td>${d.module_count || 0}</td></tr>
							<tr><td class="fw-bold">Classes Teaching:</td><td>${d.class_count || 0}</td></tr>
							<tr><td class="fw-bold">Departments:</td><td>${d.departments_taught || 'N/A'}</td></tr>
						</table>
						<h6 class="text-primary mb-3 mt-4 border-bottom pb-2">Assigned Modules</h6>
						${modulesHtml}
						<h6 class="text-primary mb-3 mt-4 border-bottom pb-2">Account Information</h6>
						<table class="table table-sm table-borderless">
							<tr><td class="fw-bold" style="width: 40%;">Last Login:</td><td>${d.last_login ? new Date(d.last_login).toLocaleString() : 'Never'}</td></tr>
							<tr><td class="fw-bold">Created At:</td><td>${d.created_at ? new Date(d.created_at).toLocaleString() : 'N/A'}</td></tr>
							<tr><td class="fw-bold">Updated At:</td><td>${d.updated_at ? new Date(d.updated_at).toLocaleString() : 'N/A'}</td></tr>
						</table>
					</div>
				</div>
			`;
			document.getElementById('viewLecturerContent').innerHTML = html;
			document.getElementById('editFromViewBtn').setAttribute('data-lecturer-id', id);
			const modal = new bootstrap.Modal(document.getElementById('viewLecturerModal'));
			modal.show();
		})
		.catch(() => alert('Error loading lecturer details'));
}

function editFromView() {
	const lecturerId = document.getElementById('editFromViewBtn').getAttribute('data-lecturer-id');
	if (lecturerId) {
		const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewLecturerModal'));
		if (viewModal) viewModal.hide();
		openEditLecturer(lecturerId);
	}
}

function openEditLecturer(id) {
	fetch('api/lecturers.php?action=get&id=' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}})
		.then(r => r.json())
		.then(res => {
			if (!res.success) { alert(res.message || 'Failed'); return; }
			const d = res.data;
			document.getElementById('edit_id').value = d.id;
			document.getElementById('edit_first_name').value = d.first_name || '';
			document.getElementById('edit_last_name').value = d.last_name || '';
			document.getElementById('edit_email').value = d.email || '';
			document.getElementById('edit_phone').value = d.phone || '';
			document.getElementById('edit_status').value = d.status || 'active';
			const modal = new bootstrap.Modal(document.getElementById('editLecturerModal'));
			modal.show();
		})
		.catch(() => alert('Error loading lecturer'));
}

// Handle form submission
document.getElementById('editLecturerForm')?.addEventListener('submit', function(e) {
	e.preventDefault();
	const formData = new FormData(this);
	fetch('api/lecturers.php', {
		method: 'POST',
		body: formData,
		headers: {'X-Requested-With': 'XMLHttpRequest'}
	})
	.then(r => r.json())
	.then(res => {
		if (res.success) {
			alert('Lecturer updated successfully');
			location.reload();
		} else {
			alert(res.message || 'Failed to update lecturer');
		}
	})
	.catch(() => alert('Error updating lecturer'));
});
</script>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
