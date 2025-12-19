<?php
require_once 'includes/header.php';
$pageTitle = 'Exam Schedule';
$pageSubtitle = 'Manage examination schedules and timetables';

$db = new Database();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_exam'])) {
        try {
            $examData = [
                'title' => sanitize($_POST['title']),
                'module_id' => $_POST['module_id'],
                'exam_date' => $_POST['exam_date'] . ' ' . $_POST['exam_time'],
                'duration' => $_POST['duration'],
                'total_marks' => $_POST['total_marks'],
                'venue' => sanitize($_POST['venue']),
                'instructions' => sanitize($_POST['instructions']),
                'exam_type' => $_POST['exam_type'],
                'status' => 'scheduled',
                'created_by' => $currentUser['id'],
                'created_at' => date('Y-m-d H:i:s')
            ];

            $examId = $db->insert('exams', $examData);

            // Assign to selected classes
            if (!empty($_POST['class_ids'])) {
                foreach ($_POST['class_ids'] as $classId) {
                    $students = $db->fetchAll("SELECT id FROM users WHERE class_id = ? AND role = 'student'", [$classId]);
                    foreach ($students as $student) {
                        $db->insert('exam_results', [
                            'exam_id' => $examId,
                            'student_id' => $student['id'],
                            'status' => 'pending',
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }

            setFlashMessage('Exam scheduled successfully!', 'success');
            redirect('exam-schedule.php');
        } catch (Exception $e) {
            setFlashMessage('Error scheduling exam: ' . $e->getMessage(), 'error');
        }
    }

    if (isset($_POST['update_exam'])) {
        try {
            $examId = $_POST['exam_id'];
            $examData = [
                'title' => sanitize($_POST['title']),
                'exam_date' => $_POST['exam_date'] . ' ' . $_POST['exam_time'],
                'duration' => $_POST['duration'],
                'total_marks' => $_POST['total_marks'],
                'venue' => sanitize($_POST['venue']),
                'instructions' => sanitize($_POST['instructions']),
                'exam_type' => $_POST['exam_type'],
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $db->update('exams', $examData, 'id = ?', [$examId]);

            setFlashMessage('Exam updated successfully!', 'success');
            redirect('exam-schedule.php');
        } catch (Exception $e) {
            setFlashMessage('Error updating exam: ' . $e->getMessage(), 'error');
        }
    }
}

// Get filter parameters
$month = $_GET['month'] ?? date('Y-m');
$view = $_GET['view'] ?? 'calendar'; // calendar or list
$status = $_GET['status'] ?? 'all';

// Get exams for the selected month
$startDate = $month . '-01';
$endDate = date('Y-m-t', strtotime($startDate));

$query = "SELECT e.*, m.name as module_name, m.code as module_code,
          0 as registered_students
          FROM exams e
          LEFT JOIN modules m ON e.module_id = m.id
          WHERE DATE(e.exam_date) BETWEEN ? AND ?
          ORDER BY e.exam_date ASC";

$exams = $db->fetchAll($query, [$startDate, $endDate]);

// Get upcoming exams (next 30 days)
try {
    $upcomingExams = $db->fetchAll("
        SELECT e.*, m.name as module_name, m.code as module_code,
               COUNT(er.id) as registered_students
        FROM exams e
        LEFT JOIN modules m ON e.module_id = m.id
        LEFT JOIN exam_results er ON e.id = er.exam_id
        WHERE e.exam_date >= CURDATE() AND e.exam_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        GROUP BY e.id
        ORDER BY e.exam_date ASC
        LIMIT 5
    ");
} catch (Exception $e) {
    // Fallback query if exam_results table doesn't exist
    $upcomingExams = $db->fetchAll("
        SELECT e.*, m.name as module_name, m.code as module_code,
               0 as registered_students
        FROM exams e
        LEFT JOIN modules m ON e.module_id = m.id
        WHERE e.exam_date >= CURDATE() AND e.exam_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY e.exam_date ASC
        LIMIT 5
    ");
}

// Get modules and classes for forms
$modules = $db->fetchAll("SELECT id, name, code FROM modules ORDER BY name");
$classes = $db->fetchAll("SELECT id, name FROM classes ORDER BY name");

// Statistics
$stats = $db->fetchRow("
    SELECT
        COUNT(*) as total_exams,
        COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_exams,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_exams,
        COUNT(CASE WHEN exam_date >= CURDATE() THEN 1 END) as upcoming_exams
    FROM exams
    WHERE DATE_FORMAT(exam_date, '%Y-%m') = ?
", [$month]);
?>

<div class="row">
    <!-- Statistics Cards -->
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card primary">
            <div class="stats-card-icon primary"><i class="fas fa-calendar-alt"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total_exams']); ?></div>
            <div class="stats-card-label">Total Exams</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-clock"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['scheduled_exams']); ?></div>
            <div class="stats-card-label">Scheduled</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['completed_exams']); ?></div>
            <div class="stats-card-label">Completed</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-calendar-check"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['upcoming_exams']); ?></div>
            <div class="stats-card-label">Upcoming</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Main Content -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Exam Schedule - <?php echo date('F Y', strtotime($month)); ?></h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createExamModal">
                            <i class="fas fa-plus"></i> Schedule Exam
                        </button>
                        <div class="btn-group">
                            <a href="?month=<?php echo date('Y-m', strtotime($month . ' -1 month')); ?>" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <a href="?month=<?php echo date('Y-m'); ?>" class="btn btn-outline-secondary btn-sm">Today</a>
                            <a href="?month=<?php echo date('Y-m', strtotime($month . ' +1 month')); ?>" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if ($view === 'calendar'): ?>
                    <!-- Calendar View -->
                    <div class="calendar-container">
                        <?php echo generateCalendar($month, $exams); ?>
                    </div>
                <?php else: ?>
                    <!-- List View -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Exam</th>
                                    <th>Date & Time</th>
                                    <th>Duration</th>
                                    <th>Venue</th>
                                    <th>Students</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($exams)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No exams scheduled for this month.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($exams as $exam): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($exam['title'] ?? ''); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars(($exam['module_code'] ?? '') . ' - ' . ($exam['module_name'] ?? '')); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></strong>
                                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($exam['exam_date'])); ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo $exam['duration']; ?> mins</td>
                                            <td><?php echo htmlspecialchars($exam['venue'] ?? ''); ?></td>
                                            <td><?php echo number_format($exam['registered_students']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo getExamStatusColor($exam['status']); ?>">
                                                    <?php echo ucfirst($exam['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-primary" onclick="viewExam(<?php echo $exam['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-warning" onclick="editExam(<?php echo $exam['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteExam(<?php echo $exam['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Upcoming Exams -->
        <div class="card mb-3">
            <div class="card-header">
                <h6 class="card-title mb-0">Upcoming Exams</h6>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingExams)): ?>
                    <p class="text-muted mb-0">No upcoming exams.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingExams as $exam): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($exam['title'] ?? ''); ?></h6>
                                        <p class="mb-1 text-sm">
                                            <strong><?php echo htmlspecialchars($exam['module_code'] ?? ''); ?></strong> -
                                            <?php echo date('M j, Y g:i A', strtotime($exam['exam_date'])); ?>
                                        </p>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($exam['venue'] ?? ''); ?> •
                                            <?php echo number_format($exam['registered_students']); ?> students
                                        </small>
                                    </div>
                                    <span class="badge bg-<?php echo getExamStatusColor($exam['status']); ?>">
                                        <?php echo ucfirst($exam['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary btn-sm" onclick="window.location.href='?view=list'">
                        <i class="fas fa-list"></i> List View
                    </button>
                    <button class="btn btn-outline-primary btn-sm" onclick="window.location.href='?view=calendar'">
                        <i class="fas fa-calendar"></i> Calendar View
                    </button>
                    <button class="btn btn-outline-success btn-sm" onclick="exportSchedule()">
                        <i class="fas fa-download"></i> Export Schedule
                    </button>
                    <button class="btn btn-outline-warning btn-sm" onclick="sendReminders()">
                        <i class="fas fa-bell"></i> Send Reminders
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Exam Modal -->
<div class="modal fade" id="createExamModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Schedule New Exam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Exam Title *</label>
                                        <input type="text" class="form-control" name="title" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Module *</label>
                                        <select class="form-select" name="module_id" required>
                                            <option value="">Select Module</option>
                                            <?php foreach ($modules as $module): ?>
                                                <option value="<?php echo $module['id']; ?>">
                                                    <?php echo htmlspecialchars($module['code'] . ' - ' . $module['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Exam Date *</label>
                                        <input type="date" class="form-control" name="exam_date" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" name="exam_time" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Duration (minutes) *</label>
                                        <input type="number" class="form-control" name="duration" min="30" max="480" value="120" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Venue *</label>
                                        <input type="text" class="form-control" name="venue" placeholder="Room/Hall name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Total Marks *</label>
                                        <input type="number" class="form-control" name="total_marks" min="1" value="100" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Exam Type</label>
                                <select class="form-select" name="exam_type">
                                    <option value="written">Written Exam</option>
                                    <option value="practical">Practical Exam</option>
                                    <option value="oral">Oral Exam</option>
                                    <option value="assignment">Assignment/Project</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Instructions</label>
                                <textarea class="form-control" name="instructions" rows="4" placeholder="Special instructions for students..."></textarea>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Assign to Classes</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <select class="form-select" name="class_ids[]" multiple size="8">
                                            <?php foreach ($classes as $class): ?>
                                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple classes</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_exam" class="btn btn-primary">Schedule Exam</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
function generateCalendar($month, $exams) {
    $firstDay = strtotime($month . '-01');
    $lastDay = strtotime(date('Y-m-t', $firstDay));
    $startDate = strtotime('last sunday', $firstDay);
    $endDate = strtotime('next saturday', $lastDay);

    $html = '<div class="calendar">';
    $html .= '<div class="calendar-header">';
    $html .= '<div class="calendar-day-header">Sun</div>';
    $html .= '<div class="calendar-day-header">Mon</div>';
    $html .= '<div class="calendar-day-header">Tue</div>';
    $html .= '<div class="calendar-day-header">Wed</div>';
    $html .= '<div class="calendar-day-header">Thu</div>';
    $html .= '<div class="calendar-day-header">Fri</div>';
    $html .= '<div class="calendar-day-header">Sat</div>';
    $html .= '</div>';

    $html .= '<div class="calendar-body">';

    // Group exams by date
    $examsByDate = [];
    foreach ($exams as $exam) {
        $date = date('Y-m-d', strtotime($exam['exam_date']));
        if (!isset($examsByDate[$date])) {
            $examsByDate[$date] = [];
        }
        $examsByDate[$date][] = $exam;
    }

    for ($date = $startDate; $date <= $endDate; $date = strtotime('+1 day', $date)) {
        $dayClass = 'calendar-day';
        if (date('m', $date) != date('m', $firstDay)) {
            $dayClass .= ' calendar-day-other-month';
        }
        if (date('Y-m-d', $date) == date('Y-m-d')) {
            $dayClass .= ' calendar-day-today';
        }

        $html .= '<div class="' . $dayClass . '">';
        $html .= '<div class="calendar-day-number">' . date('j', $date) . '</div>';

        $dateStr = date('Y-m-d', $date);
        if (isset($examsByDate[$dateStr])) {
            $html .= '<div class="calendar-events">';
            foreach ($examsByDate[$dateStr] as $exam) {
                $html .= '<div class="calendar-event" onclick="viewExam(' . $exam['id'] . ')">';
                $html .= '<small>' . htmlspecialchars($exam['title'] ?? $exam['name'] ?? 'Exam') . '</small>';
                $html .= '<br><small class="text-muted">' . date('g:i A', strtotime($exam['exam_date'])) . '</small>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';
    }

    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

function getExamStatusColor($status) {
    $colors = [
        'scheduled' => 'primary',
        'ongoing' => 'warning',
        'completed' => 'success',
        'cancelled' => 'danger'
    ];
    return $colors[$status] ?? 'secondary';
}
?>

<script>
function viewExam(examId) {
    window.open(`exam-details.php?id=${examId}`, '_blank');
}

function editExam(examId) {
    window.location.href = `exam-edit.php?id=${examId}`;
}

function deleteExam(examId) {
    if (confirm('Are you sure you want to delete this exam? This action cannot be undone.')) {
        fetch(`api/delete-exam.php?id=${examId}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting exam: ' + data.message);
            }
        });
    }
}

function exportSchedule() {
    const month = '<?php echo $month; ?>';
    window.open(`api/export-exam-schedule.php?month=${month}`, '_blank');
}

function sendReminders() {
    if (confirm('Send exam reminders to all registered students?')) {
        fetch('api/send-exam-reminders.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ month: '<?php echo $month; ?>' })
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        });
    }
}
</script>

<style>
.stats-card {
    border: none;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.stats-card-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    margin-bottom: 10px;
}

.stats-card-icon.primary { background: rgba(0,123,255,0.1); color: #007bff; }
.stats-card-icon.green { background: rgba(40,167,69,0.1); color: #28a745; }
.stats-card-icon.yellow { background: rgba(255,193,7,0.1); color: #ffc107; }
.stats-card-icon.blue { background: rgba(23,162,184,0.1); color: #17a2b8; }

.stats-card-number {
    font-size: 2rem;
    font-weight: 600;
    margin-bottom: 5px;
}

.stats-card-label {
    font-size: 0.875rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Calendar Styles */
.calendar {
    width: 100%;
}

.calendar-header {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: #f8f9fa;
}

.calendar-day-header {
    padding: 10px;
    text-align: center;
    font-weight: 600;
    font-size: 0.875rem;
    color: #495057;
    background: #e9ecef;
}

.calendar-body {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: #dee2e6;
}

.calendar-day {
    background: white;
    min-height: 120px;
    padding: 5px;
    position: relative;
}

.calendar-day-other-month {
    background: #f8f9fa;
    color: #6c757d;
}

.calendar-day-today {
    background: #e3f2fd;
}

.calendar-day-number {
    font-weight: 600;
    margin-bottom: 5px;
}

.calendar-events {
    margin-top: 5px;
}

.calendar-event {
    background: #007bff;
    color: white;
    padding: 2px 4px;
    margin-bottom: 2px;
    border-radius: 3px;
    font-size: 0.75rem;
    cursor: pointer;
    transition: background-color 0.2s;
}

.calendar-event:hover {
    background: #0056b3;
}

.list-group-item {
    border: none;
    border-bottom: 1px solid #e9ecef;
}

.list-group-item:last-child {
    border-bottom: none;
}
</style>

<?php require_once 'includes/footer.php'; ?>
