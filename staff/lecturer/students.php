<?php
$pageTitle = 'Students';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Students', 'url' => 'students.php']
];
require_once '../includes/header.php';

// Scope and role
$scope = getStaffScope();
$db = new Database();

$roleKey = strtolower($currentUser['role'] ?? '');
$lecturerRoles = ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'];
$isLecturer = in_array($roleKey, $lecturerRoles, true);
$isDeptHead = ($roleKey === 'department_head');

$students = [];
$assignedClasses = [];
$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$selectedClass = null;
$lecturerSecurity = null;

if ($isLecturer) {
	$lecturerSecurity = new LecturerSecurity();
	$lecturerSecurity->validateAccess();

	$assignedClasses = $lecturerSecurity->getAssignedClasses(true);
	if (!$selectedClassId && !empty($assignedClasses)) {
		$selectedClassId = (int)$assignedClasses[0]['id'];
	}

	if ($selectedClassId && !$lecturerSecurity->canAccess('class', $selectedClassId)) {
		$selectedClassId = 0;
	}

	if ($selectedClassId) {
		$students = $lecturerSecurity->getAssignedStudents($selectedClassId);
		foreach ($assignedClasses as $classMeta) {
			if ((int)$classMeta['id'] === $selectedClassId) {
				$selectedClass = $classMeta;
				break;
			}
		}
	}
} else {
	// Load students with department scoping for HoD
	if ($isDeptHead && $scope['type'] === 'department') {
		$students = $db->fetchAll("
			SELECT 
				s.id, s.first_name, s.last_name, s.email, s.phone, s.status, 
				COALESCE(st.registration_number, s.username) as registration_number,
				c.name as class_name
			FROM users s
			JOIN students st ON st.user_id = s.id
			JOIN classes c ON st.class_id = c.id
			WHERE s.role='student' AND c.department_id = ?
			ORDER BY s.first_name
		", [$scope['id']]);
	} else {
		$students = $db->fetchAll("
			SELECT 
				s.id, s.first_name, s.last_name, s.email, s.phone, s.status, 
				COALESCE(st.registration_number, s.username) as registration_number,
				c.name as class_name
			FROM users s
			LEFT JOIN students st ON st.user_id = s.id
			LEFT JOIN classes c ON st.class_id = c.id
			WHERE s.role='student'
			ORDER BY s.first_name
			LIMIT 500
		");
	}
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-user-graduate"></i> Students</h3>
    </div>
    <div class="card-content">
		<?php if ($isLecturer): ?>
			<div class="border rounded p-3 mb-3 bg-light">
				<form class="row g-3 align-items-end" method="get">
					<div class="col-md-4">
						<label class="form-label fw-semibold text-success">Select Class</label>
						<select name="class_id" class="form-select" onchange="this.form.submit()">
							<?php foreach ($assignedClasses as $classMeta): ?>
								<option value="<?php echo (int)$classMeta['id']; ?>" <?php echo $selectedClassId === (int)$classMeta['id'] ? 'selected' : ''; ?>>
									<?php echo htmlspecialchars($classMeta['name'] ?? ('Class #' . $classMeta['id'])); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-8">
						<?php if ($selectedClass): ?>
							<div class="row g-3">
								<div class="col-md-6 col-lg-4">
									<div class="small text-muted text-uppercase">Boy Leader</div>
									<div class="fw-semibold"><?php echo htmlspecialchars($selectedClass['boy_leader'] ?? 'Not set'); ?></div>
									<div class="text-muted"><?php echo htmlspecialchars($selectedClass['boy_leader_contact'] ?? 'No phone'); ?></div>
									<?php if (!empty($selectedClass['boy_leader_email'])): ?>
										<div><a href="mailto:<?php echo htmlspecialchars($selectedClass['boy_leader_email']); ?>"><?php echo htmlspecialchars($selectedClass['boy_leader_email']); ?></a></div>
									<?php endif; ?>
								</div>
								<div class="col-md-6 col-lg-4">
									<div class="small text-muted text-uppercase">Girl Leader</div>
									<div class="fw-semibold"><?php echo htmlspecialchars($selectedClass['girl_leader'] ?? 'Not set'); ?></div>
									<div class="text-muted"><?php echo htmlspecialchars($selectedClass['girl_leader_contact'] ?? 'No phone'); ?></div>
									<?php if (!empty($selectedClass['girl_leader_email'])): ?>
										<div><a href="mailto:<?php echo htmlspecialchars($selectedClass['girl_leader_email']); ?>"><?php echo htmlspecialchars($selectedClass['girl_leader_email']); ?></a></div>
									<?php endif; ?>
								</div>
								<div class="col-md-12 col-lg-4">
									<div class="small text-muted text-uppercase">Class Details</div>
									<div>Code: <strong><?php echo htmlspecialchars($selectedClass['code'] ?? 'N/A'); ?></strong></div>
									<div>Semester: <strong><?php echo htmlspecialchars($selectedClass['semester'] ?? 'N/A'); ?></strong></div>
									<div>Student Count: <strong><?php echo htmlspecialchars($selectedClass['student_count'] ?? 'N/A'); ?></strong></div>
								</div>
							</div>
						<?php else: ?>
							<p class="text-muted mb-0">Select one of your assigned classes to view student information.</p>
						<?php endif; ?>
					</div>
				</form>
			</div>

			<div class="table-responsive">
				<table class="table table-hover align-middle">
					<thead class="table-light">
						<tr>
							<th>Photo</th>
							<th>Name</th>
							<th>Student ID</th>
							<th>Email</th>
							<th>Phone</th>
							<th>Status</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php if ($selectedClassId === 0): ?>
							<tr>
								<td colspan="7" class="text-center text-muted py-4">
									Assign classes to start viewing students.
								</td>
							</tr>
						<?php elseif (empty($students)): ?>
							<tr>
								<td colspan="7" class="text-center text-muted py-4">
									No students found for this class.
								</td>
							</tr>
						<?php else: ?>
							<?php foreach ($students as $student):
								$avatar = getUserAvatar($student['id'], $student['email'] ?? null);
								$avatarUrl = (strpos($avatar, 'http') === 0) ? $avatar : '../' . ltrim($avatar, '/');
								$fullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
							?>
								<tr>
									<td>
										<img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Student photo" class="rounded-circle" width="48" height="48" style="object-fit: cover;">
									</td>
									<td>
										<strong><?php echo htmlspecialchars($fullName ?: 'Student #' . $student['id']); ?></strong><br>
										<small class="text-muted">ID: <?php echo (int)$student['id']; ?></small>
									</td>
									<td><?php echo htmlspecialchars($student['student_identifier'] ?? 'N/A'); ?></td>
									<td>
										<?php if (!empty($student['email'])): ?>
											<a href="mailto:<?php echo htmlspecialchars($student['email']); ?>"><?php echo htmlspecialchars($student['email']); ?></a>
										<?php else: ?>
											<span class="text-muted">No email</span>
										<?php endif; ?>
									</td>
									<td><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></td>
									<td>
										<span class="badge bg-<?php echo ($student['academic_status'] ?? 'active') === 'active' ? 'success' : 'warning'; ?>">
											<?php echo htmlspecialchars(ucfirst($student['academic_status'] ?? 'active')); ?>
										</span>
									</td>
									<td>
										<button class="btn btn-sm btn-primary" onclick="viewStudentDetails(<?php echo (int)$student['id']; ?>)">
											<i class="fas fa-eye"></i> View Details
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table">
					<thead>
						<tr>
							<th>#</th>
							<th>Name</th>
							<th>Class</th>
							<th>Email</th>
							<th>Phone</th>
							<th>Status</th>
						<?php if ($isDeptHead): ?>
						<th>Actions</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($students)): ?>
						<tr><td colspan="<?php echo $isDeptHead ? 7 : 6; ?>" class="text-center text-muted">No students found</td></tr>
					<?php else: foreach ($students as $s): ?>
						<tr>
							<td><?php echo (int)$s['id']; ?></td>
							<td><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></td>
							<td><?php echo htmlspecialchars($s['class_name'] ?? '-'); ?></td>
							<td><?php echo htmlspecialchars($s['email']); ?></td>
							<td><?php echo htmlspecialchars($s['phone'] ?? '-'); ?></td>
							<td>
								<span class="badge bg-<?php echo $s['status'] === 'active' ? 'success' : ($s['status'] === 'suspended' ? 'danger' : 'warning'); ?>">
									<?php echo htmlspecialchars(ucfirst($s['status'])); ?>
								</span>
							</td>
							<?php if ($isDeptHead): ?>
							<td>
								<button class="btn btn-sm btn-outline-info" onclick="openViewStudent(<?php echo (int)$s['id']; ?>)" title="View Details">
									<i class="fas fa-eye"></i> View
								</button>
								<button class="btn btn-sm btn-outline-primary" onclick="openEditStudent(<?php echo (int)$s['id']; ?>)" title="Edit">
									<i class="fas fa-edit"></i> Edit
								</button>
							</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; endif; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
    </div>
</div>

<?php if ($isDeptHead && !$isLecturer): ?>
<!-- View Details Modal -->
<div class="modal fade" id="viewStudentModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-xl">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Student Details</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body" id="viewStudentContent">
				<div class="text-center py-5">
					<div class="spinner-border text-primary" role="status">
						<span class="visually-hidden">Loading...</span>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				<button type="button" class="btn btn-primary" id="editFromViewBtn" onclick="editFromView()">Edit Student</button>
			</div>
		</div>
	</div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Edit Student</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form method="post" action="../api/students.php" id="editStudentForm">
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
						<div class="col-md-6">
							<label class="form-label">Class</label>
							<?php
							if ($scope['type'] === 'department') {
								$classes = $db->fetchAll("SELECT id, name FROM classes WHERE department_id = ? ORDER BY name", [$scope['id']]);
							} else {
								$classes = $db->fetchAll("SELECT id, name FROM classes ORDER BY name");
							}
							?>
							<select class="form-select" name="class_id" id="edit_class_id">
								<option value="">-- Keep current --</option>
								<?php foreach ($classes as $c): ?>
									<option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
								<?php endforeach; ?>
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
let currentStudentId = null;

function openViewStudent(id) {
	currentStudentId = id;
	fetch('../api/students.php?action=get&id=' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}})
		.then(r => r.json())
		.then(res => {
			if (!res.success) { alert(res.message || 'Failed to load student details'); return; }
			const d = res.data;
			const avatar = d.profile_picture ? '../uploads/profiles/' + d.profile_picture : '../assets/img/default-avatar.svg';
			let html = `
				<div class="row">
					<div class="col-md-4 text-center mb-4">
						<img src="${avatar}" class="rounded-circle mb-3" width="150" height="150" style="object-fit: cover; border: 3px solid #dee2e6;">
						<h4>${d.first_name} ${d.last_name}</h4>
						<p class="text-muted mb-0">${d.registration_number || 'N/A'}</p>
					</div>
					<div class="col-md-8">
						<h6 class="text-primary mb-3 border-bottom pb-2">Personal Information</h6>
						<table class="table table-sm table-borderless">
							<tr><td class="fw-bold" style="width: 40%;">Student ID:</td><td>${d.id}</td></tr>
							<tr><td class="fw-bold">Registration Number:</td><td>${d.registration_number || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Full Name:</td><td>${d.first_name} ${d.last_name}</td></tr>
							<tr><td class="fw-bold">Email:</td><td>${d.email || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Phone:</td><td>${d.phone || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Username:</td><td>${d.username || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Status:</td><td><span class="badge bg-${d.status === 'active' ? 'success' : (d.status === 'suspended' ? 'danger' : 'warning')}">${d.status}</span></td></tr>
						</table>
						<h6 class="text-primary mb-3 mt-4 border-bottom pb-2">Academic Information</h6>
						<table class="table table-sm table-borderless">
							<tr><td class="fw-bold" style="width: 40%;">Class:</td><td>${d.class_name || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Department:</td><td>${d.department_name || 'N/A'}</td></tr>
							<tr><td class="fw-bold">Faculty:</td><td>${d.faculty_name || 'N/A'}</td></tr>
						</table>
						<h6 class="text-primary mb-3 mt-4 border-bottom pb-2">Account Information</h6>
						<table class="table table-sm table-borderless">
							<tr><td class="fw-bold" style="width: 40%;">Last Login:</td><td>${d.last_login ? new Date(d.last_login).toLocaleString() : 'Never'}</td></tr>
							<tr><td class="fw-bold">Created At:</td><td>${d.created_at ? new Date(d.created_at).toLocaleString() : 'N/A'}</td></tr>
							<tr><td class="fw-bold">Updated At:</td><td>${d.updated_at ? new Date(d.updated_at).toLocaleString() : 'N/A'}</td></tr>
						</table>
					</div>
				</div>
			`;
			document.getElementById('viewStudentContent').innerHTML = html;
			document.getElementById('editFromViewBtn').setAttribute('data-student-id', id);
			const modal = new bootstrap.Modal(document.getElementById('viewStudentModal'));
			modal.show();
		})
		.catch(() => alert('Error loading student details'));
}

function editFromView() {
	const studentId = document.getElementById('editFromViewBtn').getAttribute('data-student-id');
	if (studentId) {
		const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewStudentModal'));
		if (viewModal) viewModal.hide();
		openEditStudent(studentId);
	}
}

function openEditStudent(id) {
	fetch('../api/students.php?action=get&id=' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}})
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
			// Set class if available
			if (d.class_id) {
				document.getElementById('edit_class_id').value = d.class_id;
			}
			const modal = new bootstrap.Modal(document.getElementById('editStudentModal'));
			modal.show();
		})
		.catch(() => alert('Error loading student'));
}

// Handle form submission
document.getElementById('editStudentForm')?.addEventListener('submit', function(e) {
	e.preventDefault();
	const formData = new FormData(this);
	fetch('../api/students.php', {
		method: 'POST',
		body: formData,
		headers: {'X-Requested-With': 'XMLHttpRequest'}
	})
	.then(r => r.json())
	.then(res => {
		if (res.success) {
			alert('Student updated successfully');
			location.reload();
		} else {
			alert(res.message || 'Failed to update student');
		}
	})
	.catch(() => alert('Error updating student'));
});

// Lecturer script lives outside of this block
</script>

<?php endif; ?>

<?php if ($isLecturer): ?>
<script>
function viewStudentDetails(studentId) {
	fetch(`../api/students.php?action=get&id=${studentId}`, {
		headers: {'X-Requested-With': 'XMLHttpRequest'}
	})
		.then(r => r.json())
		.then(d => {
			if (!d.success || !d.data) {
				alert('Error loading student details');
				return;
			}
			const s = d.data;
			const avatar = s.avatar ? '../uploads/profiles/' + s.avatar : '../assets/images/default-avatar.png';
			const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim();
			const regNumber = s.registration_number || s.student_identifier || 'N/A';
			const className = s.class_name || 'N/A';
			const email = s.email || 'N/A';
			const phone = s.phone || 'N/A';
			const status = s.status || s.academic_status || 'active';

			const modalContent = `
				<div class="row">
					<div class="col-md-4 text-center">
						<img src="${avatar}" alt="Student Photo" class="img-fluid rounded-circle mb-3" style="max-width: 200px; height: 200px; object-fit: cover;">
					</div>
					<div class="col-md-8">
						<table class="table table-borderless">
							<tr>
								<th width="40%">Full Name:</th>
								<td>${fullName}</td>
							</tr>
							<tr>
								<th>Student ID / Registration Number:</th>
								<td>${regNumber}</td>
							</tr>
							<tr>
								<th>Class Name:</th>
								<td>${className}</td>
							</tr>
							<tr>
								<th>Email:</th>
								<td><a href="mailto:${email}">${email}</a></td>
							</tr>
							<tr>
								<th>Phone Number:</th>
								<td>${phone}</td>
							</tr>
							<tr>
								<th>Status:</th>
								<td><span class="badge bg-${status === 'active' ? 'success' : 'warning'}">${status.charAt(0).toUpperCase() + status.slice(1)}</span></td>
							</tr>
						</table>
					</div>
				</div>
			`;

			document.getElementById('lecturerStudentDetailsContent').innerHTML = modalContent;
			const modal = new bootstrap.Modal(document.getElementById('lecturerStudentDetailsModal'));
			modal.show();
		})
		.catch(() => alert('Error loading student details'));
}
</script>

<!-- Lecturer Student Details Modal -->
<div class="modal fade" id="lecturerStudentDetailsModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title"><i class="fas fa-user-graduate"></i> Student Details</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body" id="lecturerStudentDetailsContent">
				<div class="text-center py-5">
					<div class="spinner-border text-primary" role="status">
						<span class="visually-hidden">Loading...</span>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
