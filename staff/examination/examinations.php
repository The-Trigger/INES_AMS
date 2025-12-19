<?php
$pageTitle = 'Examinations';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Examinations', 'url' => 'examinations.php']
];
require_once '../includes/header.php';

$db = new Database();
$scope = getStaffScope();
$roleKey = strtolower($currentUser['role'] ?? '');
$isDeptHead = ($roleKey === 'department_head');
$isFacultyHead = in_array($roleKey, ['faculty_head', 'dean', 'faculty_secretary'], true);
$isExaminator = ($roleKey === 'examinator');

$examinations = [];
$stats = [];
$selectedDepartmentId = null;
$departments = [];

if ($isFacultyHead) {
    // Faculty Head - View examinations for all departments in faculty
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();

    $facultyId = $facultySecurity->getFacultyId();
    $departments = $facultySecurity->getAssignedDepartments(true);

    // Get selected department from query string
    $selectedDepartmentId = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;

    // Build WHERE clause
    if ($selectedDepartmentId && $facultySecurity->canAccessDepartment($selectedDepartmentId)) {
        $whereClause = "m.department_id = ?";
        $params = [$selectedDepartmentId];
    } else {
        $whereClause = "d.faculty_id = ?";
        $params = [$facultyId];
    }

    // Get examinations
    $examinations = $db->fetchAll("
        SELECT DISTINCT e.*,
               m.name as module_name, m.code as module_code,
               COALESCE(c.name, 'TBA') as class_name,
               r.name as room_name,
               CONCAT(l_u.first_name, ' ', l_u.last_name) as lecturer_name,
               d.name as department_name,
               f.name as faculty_name,
               'exam' as exam_type
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        LEFT JOIN exam_requests er ON e.module_id = er.module_id AND er.status = 'published' AND er.class_id IS NOT NULL
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN departments d ON m.department_id = d.id
        LEFT JOIN faculties f ON d.faculty_id = f.id
        LEFT JOIN rooms r ON e.room_id = r.id
        LEFT JOIN lecturers l ON e.lecturer_id = l.user_id
        LEFT JOIN users l_u ON l.user_id = l_u.id
        WHERE $whereClause
        ORDER BY e.exam_date DESC, e.start_time DESC
    ", $params);

    // Get statistics
    $stats = [
        'total' => count($examinations),
        'scheduled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'scheduled'; })),
        'ongoing' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'ongoing'; })),
        'completed' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'completed'; })),
        'cancelled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'cancelled'; }))
    ];

} elseif ($isExaminator) {
    // Examinator - Show all exams (limited scope)
    try {
        $examinations = $db->fetchAll("
            SELECT DISTINCT e.*,
                   m.name as module_name, m.code as module_code,
                   COALESCE(c.name, 'TBA') as class_name,
                   r.name as room_name,
                   CONCAT(l_u.first_name, ' ', l_u.last_name) as lecturer_name,
                   d.name as department_name,
                   f.name as faculty_name,
                   'exam' as exam_type
            FROM exams e
            JOIN modules m ON e.module_id = m.id
            LEFT JOIN exam_requests er ON e.module_id = er.module_id AND er.status = 'published' AND er.class_id IS NOT NULL
            LEFT JOIN classes c ON er.class_id = c.id
            LEFT JOIN departments d ON m.department_id = d.id
            LEFT JOIN faculties f ON d.faculty_id = f.id
            LEFT JOIN rooms r ON e.room_id = r.id
            LEFT JOIN lecturers l ON e.lecturer_id = l.user_id
            LEFT JOIN users l_u ON l.user_id = l_u.id
            ORDER BY e.exam_date DESC, e.start_time DESC
            LIMIT 50
        ");
    } catch (Exception $e) {
        $examinations = [];
    }
    
    $stats = [
        'total' => count($examinations),
        'scheduled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'scheduled'; })),
        'ongoing' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'ongoing'; })),
        'completed' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'completed'; })),
        'cancelled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'cancelled'; }))
    ];

} elseif ($isDeptHead && $scope['type'] === 'department') {
    $departmentId = (int)$scope['id'];

    // Get examinations for department
    $examinations = $db->fetchAll("
        SELECT DISTINCT e.*,
               m.name as module_name, m.code as module_code,
               COALESCE(c.name, 'TBA') as class_name,
               r.name as room_name,
               CONCAT(l_u.first_name, ' ', l_u.last_name) as lecturer_name,
               d.name as department_name,
               f.name as faculty_name,
               'exam' as exam_type
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        LEFT JOIN exam_requests er ON e.module_id = er.module_id AND er.status = 'published' AND er.class_id IS NOT NULL
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN departments d ON m.department_id = d.id
        LEFT JOIN faculties f ON d.faculty_id = f.id
        LEFT JOIN rooms r ON e.room_id = r.id
        LEFT JOIN lecturers l ON e.lecturer_id = l.user_id
        LEFT JOIN users l_u ON l.user_id = l_u.id
        WHERE m.department_id = ?
        ORDER BY e.exam_date DESC, e.start_time DESC
    ", [$departmentId]);

    // Get statistics
    $stats = [
        'total' => count($examinations),
        'scheduled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'scheduled'; })),
        'ongoing' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'ongoing'; })),
        'completed' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'completed'; })),
        'cancelled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'cancelled'; }))
    ];
} else {
    // Debug: Let's see what's happening
    error_log("Staff Examinations Debug - Role: " . ($roleKey ?? 'null'));
    error_log("Staff Examinations Debug - Scope: " . print_r($scope, true));
    error_log("Staff Examinations Debug - isDeptHead: " . ($isDeptHead ? 'true' : 'false'));
    error_log("Staff Examinations Debug - isFacultyHead: " . ($isFacultyHead ? 'true' : 'false'));
    
    // Fallback: Try to get some exams anyway
    try {
        $examinations = $db->fetchAll("
            SELECT DISTINCT e.*,
                   m.name as module_name, m.code as module_code,
                   COALESCE(c.name, 'TBA') as class_name,
                   r.name as room_name,
                   CONCAT(l_u.first_name, ' ', l_u.last_name) as lecturer_name,
                   'exam' as exam_type
            FROM exams e
            JOIN modules m ON e.module_id = m.id
            LEFT JOIN exam_requests er ON e.module_id = er.module_id AND er.status = 'published' AND er.class_id IS NOT NULL
            LEFT JOIN classes c ON er.class_id = c.id
            LEFT JOIN rooms r ON e.room_id = r.id
            LEFT JOIN lecturers l ON e.lecturer_id = l.user_id
            LEFT JOIN users l_u ON l.user_id = l_u.id
            ORDER BY e.exam_date DESC, e.start_time DESC
            LIMIT 10
        ");
    } catch (Exception $e) {
        $examinations = [];
    }
    
    $stats = [
        'total' => count($examinations),
        'scheduled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'scheduled'; })),
        'ongoing' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'ongoing'; })),
        'completed' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'completed'; })),
        'cancelled' => count(array_filter($examinations, function($e) { return ($e['status'] ?? '') === 'cancelled'; }))
    ];
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-clipboard-list"></i> Examinations</h3>
    </div>
    <div class="card-content">
        <?php if ($isFacultyHead): ?>
            <!-- Department Filter for Faculty -->
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-filter"></i> Filter by Department</label>
                <select class="form-select" onchange="window.location.href='?dept_id=' + this.value">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo ($selectedDepartmentId == $dept['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?> (<?php echo htmlspecialchars($dept['code']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <?php if ($isDeptHead && $scope['type'] === 'department' || $isFacultyHead): ?>
            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card green">
                        <div class="stats-card-icon green"><i class="fas fa-clipboard-list"></i></div>
                        <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
                        <div class="stats-card-label">Total Exams</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card blue">
                        <div class="stats-card-icon blue"><i class="fas fa-calendar-check"></i></div>
                        <div class="stats-card-number"><?php echo number_format($stats['scheduled']); ?></div>
                        <div class="stats-card-label">Scheduled</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card yellow">
                        <div class="stats-card-icon yellow"><i class="fas fa-clock"></i></div>
                        <div class="stats-card-number"><?php echo number_format($stats['ongoing']); ?></div>
                        <div class="stats-card-label">Ongoing</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card green">
                        <div class="stats-card-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stats-card-number"><?php echo number_format($stats['completed']); ?></div>
                        <div class="stats-card-label">Completed</div>
                    </div>
                </div>
            </div>
            
            <?php if (empty($examinations)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <p>No examinations scheduled for your department.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Exam Details</th>
                                <th>Module/Class</th>
                                <th>Schedule</th>
                                <th>Venue</th>
                                <th>Marks</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($examinations as $exam): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($exam['name'] ?? 'N/A'); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($exam['module_name'] ?? 'N/A'); ?>
                                            <?php if (!empty($exam['module_code'])): ?>
                                                (<?php echo htmlspecialchars($exam['module_code']); ?>)
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>Class:</strong> <?php echo htmlspecialchars($exam['class_name'] ?? 'N/A'); ?><br>
                                            <?php if (!empty($exam['class_code'])): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($exam['class_code']); ?></small><br>
                                            <?php endif; ?>
                                            <strong>Lecturer:</strong> <?php echo htmlspecialchars($exam['lecturer_name'] ?? 'N/A'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>Date:</strong> <?php echo htmlspecialchars(date('M d, Y', strtotime($exam['exam_date']))); ?><br>
                                            <strong>Time:</strong> <?php echo htmlspecialchars(date('g:i A', strtotime($exam['start_time']))); ?><br>
                                            <strong>Duration:</strong> <?php echo (int)($exam['duration'] ?? 0); ?> minutes
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($exam['room_name'] ?? 'TBA'); ?></strong><br>
                                            <?php if (!empty($exam['room_number'])): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($exam['room_number']); ?></small><br>
                                            <?php endif; ?>
                                            <?php if (!empty($exam['room_capacity'])): ?>
                                                <small class="text-muted">Capacity: <?php echo (int)$exam['room_capacity']; ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>Total:</strong> <?php echo (int)($exam['total_marks'] ?? 0); ?><br>
                                            <?php if (!empty($exam['attendance_threshold'])): ?>
                                                <small class="text-muted">Threshold: <?php echo number_format((float)$exam['attendance_threshold'], 1); ?>%</small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $status = $exam['status'] ?? 'scheduled';
                                        $badgeClass = match($status) {
                                            'scheduled' => 'primary',
                                            'ongoing' => 'warning',
                                            'completed' => 'success',
                                            'cancelled' => 'danger',
                                            default => 'secondary'
                                        };
                                        ?>
                                        <span class="badge bg-<?php echo $badgeClass; ?>">
                                            <?php echo htmlspecialchars(ucfirst($status)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewExamDetails(<?php echo (int)$exam['id']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <p>No examinations scheduled.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Exam Details Modal -->
<div class="modal fade" id="examDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Examination Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="examDetailsContent">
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

<style>
.stats-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stats-card-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
}

.stats-card-icon.green {
    background: #28a745;
}

.stats-card-icon.blue {
    background: #007bff;
}

.stats-card-icon.yellow {
    background: #ffc107;
}

.stats-card-number {
    font-size: 32px;
    font-weight: bold;
    color: #333;
}

.stats-card-label {
    font-size: 14px;
    color: #666;
    margin-top: 5px;
}
</style>

<script>
function viewExamDetails(examId) {
    fetch('api/examinations.php?action=get&id=' + examId, {headers:{'X-Requested-With':'XMLHttpRequest'}})
        .then(r => r.json())
        .then(res => {
            if (!res.success) { 
                alert(res.message || 'Failed to load exam details'); 
                return; 
            }
            const d = res.data;
            const statusBadge = d.status ? `<span class="badge bg-${d.status === 'scheduled' ? 'primary' : (d.status === 'ongoing' ? 'warning' : (d.status === 'completed' ? 'success' : 'danger'))}">${d.status}</span>` : '';
            
            let html = `
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3 border-bottom pb-2">Examination Information</h6>
                        <table class="table table-sm table-borderless">
                            <tr><td class="fw-bold" style="width: 40%;">Exam Name:</td><td>${d.name || 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Module:</td><td>${d.module_name || 'N/A'} ${d.module_code ? '(' + d.module_code + ')' : ''}</td></tr>
                            <tr><td class="fw-bold">Class:</td><td>${d.class_name || 'N/A'} ${d.class_code ? '(' + d.class_code + ')' : ''}</td></tr>
                            <tr><td class="fw-bold">Department:</td><td>${d.department_name || 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Faculty:</td><td>${d.faculty_name || 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Lecturer:</td><td>${d.lecturer_name || 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Status:</td><td>${statusBadge}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3 border-bottom pb-2">Schedule & Venue</h6>
                        <table class="table table-sm table-borderless">
                            <tr><td class="fw-bold" style="width: 40%;">Exam Date:</td><td>${d.exam_date ? new Date(d.exam_date).toLocaleDateString() : 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Start Time:</td><td>${d.start_time ? new Date('2000-01-01 ' + d.start_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Duration:</td><td>${d.duration || 0} minutes</td></tr>
                            <tr><td class="fw-bold">Room:</td><td>${d.room_name || 'TBA'} ${d.room_number ? '(' + d.room_number + ')' : ''}</td></tr>
                            ${d.room_capacity ? `<tr><td class="fw-bold">Capacity:</td><td>${d.room_capacity} seats</td></tr>` : ''}
                        </table>
                        <h6 class="text-primary mb-3 mt-4 border-bottom pb-2">Academic Details</h6>
                        <table class="table table-sm table-borderless">
                            <tr><td class="fw-bold" style="width: 40%;">Academic Year:</td><td>${d.academic_year || 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Semester:</td><td>${d.semester || 'N/A'}</td></tr>
                            <tr><td class="fw-bold">Total Marks:</td><td>${d.total_marks || 0}</td></tr>
                            ${d.attendance_threshold ? `<tr><td class="fw-bold">Attendance Threshold:</td><td>${d.attendance_threshold}%</td></tr>` : ''}
                            ${d.required_amount ? `<tr><td class="fw-bold">Required Amount:</td><td>${d.required_amount}</td></tr>` : ''}
                        </table>
                    </div>
                </div>
            `;
            document.getElementById('examDetailsContent').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('examDetailsModal'));
            modal.show();
        })
        .catch(() => alert('Error loading exam details'));
}
</script>

<?php include '../includes/footer.php'; ?>
