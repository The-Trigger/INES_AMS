<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Examination Management';
$pageSubtitle = 'Manage exams, schedules, and results';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'exams';
$examId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'add_exam') {
            $data = [
                'title' => sanitize($_POST['title']),
                'description' => sanitize($_POST['description']),
                'module_id' => (int)$_POST['module_id'],
                'class_id' => (int)$_POST['class_id'],
                'lecturer_id' => (int)$_POST['lecturer_id'],
                'exam_type' => sanitize($_POST['exam_type']),
                'exam_date' => sanitize($_POST['exam_date']),
                'start_time' => sanitize($_POST['start_time']),
                'end_time' => sanitize($_POST['end_time']),
                'room_id' => (int)$_POST['room_id'],
                'total_marks' => (int)$_POST['total_marks'],
                'passing_marks' => (int)$_POST['passing_marks'],
                'instructions' => sanitize($_POST['instructions']),
                'status' => 'scheduled',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('exams', $data)) {
                $message = 'Exam created successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'add_result') {
            $data = [
                'exam_id' => (int)$_POST['exam_id'],
                'student_id' => (int)$_POST['student_id'],
                'marks_obtained' => (float)$_POST['marks_obtained'],
                'grade' => sanitize($_POST['grade']),
                'remarks' => sanitize($_POST['remarks']),
                'status' => 'published',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('exam_results', $data)) {
                $message = 'Result added successfully';
                $messageType = 'success';
                $action = 'list';
                $tab = 'results';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$exams = [];
$results = [];
$schedules = [];
$stats = [];
$modules = [];
$classes = [];
$lecturers = [];
$rooms = [];
$students = [];

try {
    $modules = $db->fetchAll("SELECT id, name, code FROM modules WHERE status = 'active' ORDER BY name");
    $classes = $db->fetchAll("SELECT id, name FROM classes WHERE status = 'active' ORDER BY name");
    $rooms = $db->fetchAll("SELECT id, name FROM rooms WHERE status = 'active' ORDER BY name");
    $lecturers = $db->fetchAll("
        SELECT t.id, CONCAT(t.first_name, ' ', t.last_name) as name 
        FROM lecturers t 
        JOIN users u ON t.user_id = u.id 
        WHERE u.status = 'active' 
        ORDER BY t.first_name
    ");
    $students = $db->fetchAll("
        SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) as name, s.student_id
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE u.status = 'active' 
        ORDER BY s.first_name
    ");
    
    if ($tab === 'exams') {
        $exams = $db->fetchAll("
            SELECT e.*, 
                   m.name as module_name, m.code as module_code,
                   c.name as class_name,
                   CONCAT(t.first_name, ' ', t.last_name) as Lecturer_name,
                   r.name as room_name
            FROM exams e
            LEFT JOIN modules m ON e.module_id = m.id
            LEFT JOIN classes c ON e.class_id = c.id
            LEFT JOIN lecturers t ON e.lecturer_id = t.id
            LEFT JOIN rooms r ON e.room_id = r.id
            ORDER BY e.exam_date DESC, e.start_time DESC
        ");
    } elseif ($tab === 'results') {
        $results = $db->fetchAll("
            SELECT er.*, 
                   e.title as exam_title, e.total_marks,
                   CONCAT(s.first_name, ' ', s.last_name) as student_name,
                   s.student_id,
                   m.name as module_name
            FROM exam_results er
            JOIN exams e ON er.exam_id = e.id
            JOIN students s ON er.student_id = s.id
            LEFT JOIN modules m ON e.module_id = m.id
            ORDER BY er.created_at DESC
        ");
    } else {
        $schedules = $db->fetchAll("
            SELECT e.*, 
                   m.name as module_name, m.code as module_code,
                   c.name as class_name,
                   CONCAT(t.first_name, ' ', t.last_name) as Lecturer_name,
                   r.name as room_name
            FROM exams e
            LEFT JOIN modules m ON e.module_id = m.id
            LEFT JOIN classes c ON e.class_id = c.id
            LEFT JOIN lecturers t ON e.lecturer_id = t.id
            LEFT JOIN rooms r ON e.room_id = r.id
            WHERE e.exam_date >= CURDATE()
            ORDER BY e.exam_date ASC, e.start_time ASC
        ");
    }
    
    $stats = [
        'total_exams' => $db->count('exams'),
        'upcoming_exams' => $db->count('exams', 'exam_date >= CURDATE()'),
        'completed_exams' => $db->count('exams', 'exam_date < CURDATE()'),
        'total_results' => $db->count('exam_results')
    ];
} catch (Exception $e) {
    $stats = ['total_exams' => 0, 'upcoming_exams' => 0, 'completed_exams' => 0, 'total_results' => 0];
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Tab Navigation -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?tab=exams" class="btn btn-<?php echo $tab === 'exams' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-clipboard-list"></i> Exams
            </a>
            <a href="?tab=schedule" class="btn btn-<?php echo $tab === 'schedule' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-calendar-alt"></i> Schedule
            </a>
            <a href="?tab=results" class="btn btn-<?php echo $tab === 'results' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-chart-bar"></i> Results
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total_exams']); ?></div>
            <div class="stats-card-label">Total Exams</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['upcoming_exams']); ?></div>
            <div class="stats-card-label">Upcoming</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['completed_exams']); ?></div>
            <div class="stats-card-label">Completed</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-chart-bar"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total_results']); ?></div>
            <div class="stats-card-label">Results</div>
        </div>
    </div>
</div>

<?php if ($action === 'list'): ?>
<?php if ($tab === 'exams'): ?>
<!-- Exams Tab -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-clipboard-list text-primary"></i> Exam Management
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" id="filterType" style="width: 150px;">
                <option value="">All Types</option>
                <option value="midterm">Midterm</option>
                <option value="final">Final</option>
                <option value="quiz">Quiz</option>
                <option value="assignment">Assignment</option>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search exams..." style="width: 300px;">
            <a href="?action=add_exam" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Exam
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="examsTable">
                <thead>
                    <tr>
                        <th>Exam Details</th>
                        <th>Module & Class</th>
                        <th>Schedule</th>
                        <th>Marks</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $exam): ?>
                    <tr data-type="<?php echo $exam['exam_type']; ?>">
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($exam['title']); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($exam['description']); ?></small><br>
                            <span class="badge badge-info"><?php echo ucfirst($exam['exam_type']); ?></span>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($exam['module_name'] ?? 'N/A'); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($exam['module_code'] ?? ''); ?></small><br>
                            <span class="badge badge-secondary"><?php echo htmlspecialchars($exam['class_name'] ?? 'N/A'); ?></span>
                        </td>
                        <td>
                            <strong><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></strong><br>
                            <small class="text-muted">
                                <?php echo date('g:i A', strtotime($exam['start_time'])); ?> - 
                                <?php echo date('g:i A', strtotime($exam['end_time'])); ?>
                            </small><br>
                            <small class="text-info"><?php echo htmlspecialchars($exam['room_name'] ?? 'TBA'); ?></small>
                        </td>
                        <td>
                            <strong>Total: <?php echo $exam['total_marks']; ?></strong><br>
                            <small class="text-muted">Pass: <?php echo $exam['passing_marks']; ?></small>
                        </td>
                        <td>
                            <?php
                            $statusClass = 'secondary';
                            if ($exam['status'] === 'scheduled') $statusClass = 'primary';
                            elseif ($exam['status'] === 'ongoing') $statusClass = 'warning';
                            elseif ($exam['status'] === 'completed') $statusClass = 'success';
                            elseif ($exam['status'] === 'cancelled') $statusClass = 'danger';
                            ?>
                            <span class="badge badge-<?php echo $statusClass; ?>">
                                <?php echo ucfirst($exam['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=view&id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?action=edit&id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($tab === 'schedule'): ?>
<!-- Schedule Tab -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-calendar-alt text-primary"></i> Exam Schedule
        </h5>
    </div>
    <div class="card-body">
        <div class="exam-schedule">
            <?php foreach ($schedules as $exam): ?>
            <div class="schedule-item mb-3 p-3 border rounded">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <h6 class="mb-1"><?php echo htmlspecialchars($exam['title']); ?></h6>
                        <span class="badge badge-info"><?php echo ucfirst($exam['exam_type']); ?></span>
                    </div>
                    <div class="col-md-3">
                        <strong><?php echo htmlspecialchars($exam['module_name']); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($exam['class_name']); ?></small>
                    </div>
                    <div class="col-md-3">
                        <strong><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></strong><br>
                        <small class="text-muted">
                            <?php echo date('g:i A', strtotime($exam['start_time'])); ?> - 
                            <?php echo date('g:i A', strtotime($exam['end_time'])); ?>
                        </small>
                    </div>
                    <div class="col-md-3 text-end">
                        <small class="text-info"><?php echo htmlspecialchars($exam['room_name'] ?? 'TBA'); ?></small><br>
                        <small class="text-muted">Lecturer: <?php echo htmlspecialchars($exam['Lecturer_name'] ?? 'TBA'); ?></small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Results Tab -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-chart-bar text-primary"></i> Exam Results
        </h5>
        <div class="d-flex gap-2">
            <input type="text" class="form-control" id="searchInput" placeholder="Search results..." style="width: 300px;">
            <a href="?action=add_result" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Result
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="resultsTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Exam</th>
                        <th>Module</th>
                        <th>Marks</th>
                        <th>Grade</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $result): ?>
                    <tr>
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($result['student_name']); ?></h6>
                            <small class="text-muted">ID: <?php echo htmlspecialchars($result['student_id']); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($result['exam_title']); ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($result['module_name'] ?? 'N/A'); ?>
                        </td>
                        <td>
                            <strong><?php echo $result['marks_obtained']; ?> / <?php echo $result['total_marks']; ?></strong><br>
                            <small class="text-muted">
                                <?php echo round(($result['marks_obtained'] / $result['total_marks']) * 100, 1); ?>%
                            </small>
                        </td>
                        <td>
                            <?php
                            $gradeClass = 'secondary';
                            if ($result['grade'] === 'A' || $result['grade'] === 'A+') $gradeClass = 'success';
                            elseif ($result['grade'] === 'B' || $result['grade'] === 'B+') $gradeClass = 'info';
                            elseif ($result['grade'] === 'C' || $result['grade'] === 'C+') $gradeClass = 'warning';
                            elseif ($result['grade'] === 'D' || $result['grade'] === 'F') $gradeClass = 'danger';
                            ?>
                            <span class="badge badge-<?php echo $gradeClass; ?>"><?php echo $result['grade']; ?></span>
                        </td>
                        <td>
                            <span class="badge badge-success"><?php echo ucfirst($result['status']); ?></span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=edit_result&id=<?php echo $result['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php elseif ($action === 'add_exam'): ?>
<!-- Add Exam Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-plus text-primary"></i> Add New Exam
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Exam Title *</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Module *</label>
                        <select class="form-control" name="module_id" required>
                            <option value="">Select Module</option>
                            <?php foreach ($modules as $module): ?>
                                <option value="<?php echo $module['id']; ?>">
                                    <?php echo htmlspecialchars($module['name'] . ' (' . $module['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Lecturer *</label>
                        <select class="form-control" name="lecturer_id" required>
                            <option value="">Select Lecturer</option>
                            <?php foreach ($lecturers as $lecturer): ?>
                                <option value="<?php echo $lecturer['id']; ?>">
                                    <?php echo htmlspecialchars($lecturer['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Exam Type *</label>
                        <select class="form-control" name="exam_type" required>
                            <option value="">Select Type</option>
                            <option value="quiz">Quiz</option>
                            <option value="midterm">Midterm</option>
                            <option value="final">Final</option>
                            <option value="assignment">Assignment</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Exam Date *</label>
                        <input type="date" class="form-control" name="exam_date" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Start Time *</label>
                                <input type="time" class="form-control" name="start_time" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">End Time *</label>
                                <input type="time" class="form-control" name="end_time" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Room</label>
                        <select class="form-control" name="room_id">
                            <option value="">Select Room</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['id']; ?>">
                                    <?php echo htmlspecialchars($room['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Total Marks *</label>
                                <input type="number" class="form-control" name="total_marks" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Passing Marks *</label>
                                <input type="number" class="form-control" name="passing_marks" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Instructions</label>
                        <textarea class="form-control" name="instructions" rows="3"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list&tab=exams" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Exam
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'add_result'): ?>
<!-- Add Result Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-plus text-primary"></i> Add Exam Result
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Exam *</label>
                        <select class="form-control" name="exam_id" required>
                            <option value="">Select Exam</option>
                            <?php foreach ($exams as $exam): ?>
                                <option value="<?php echo $exam['id']; ?>">
                                    <?php echo htmlspecialchars($exam['title'] . ' - ' . $exam['module_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Student *</label>
                        <select class="form-control" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Marks Obtained *</label>
                        <input type="number" step="0.01" class="form-control" name="marks_obtained" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Grade *</label>
                        <select class="form-control" name="grade" required>
                            <option value="">Select Grade</option>
                            <option value="A+">A+</option>
                            <option value="A">A</option>
                            <option value="B+">B+</option>
                            <option value="B">B</option>
                            <option value="C+">C+</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="F">F</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea class="form-control" name="remarks" rows="3"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list&tab=results" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Add Result
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$inlineJS = "
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const tableId = document.querySelector('.table').id;
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

document.getElementById('filterType')?.addEventListener('change', function() {
    const type = this.value;
    const rows = document.querySelectorAll('#examsTable tbody tr');
    rows.forEach(row => {
        if (!type || row.dataset.type === type) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
";

require_once 'includes/footer.php';
?>
