<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Timetable Management';
$pageSubtitle = 'View and manage class schedules';

require_once 'includes/header.php';

$db = new Database();
$view = $_GET['view'] ?? 'class';
$category = $_GET['category'] ?? 'day';
$facultyId = $_GET['faculty_id'] ?? null;
$departmentId = $_GET['department_id'] ?? null;
$classId = $_GET['class_id'] ?? null;
$lecturerId = $_GET['lecturer_id'] ?? null;

// Get filter options
$faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
$departments = [];
$classes = [];
$lecturers = [];

if ($facultyId) {
    $departments = $db->fetchAll("SELECT id, name FROM departments WHERE faculty_id = ? AND status = 'active' ORDER BY name", [$facultyId]);
}

if ($departmentId) {
    $classes = $db->fetchAll("SELECT id, name FROM classes WHERE department_id = ? AND status = 'active' ORDER BY name", [$departmentId]);
    $lecturers = $db->fetchAll("
        SELECT t.id, u.first_name, u.last_name 
        FROM lecturers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.department_id = ? AND t.status = 'active'
        ORDER BY u.first_name
    ", [$departmentId]);
}

// Get timetable data based on view and filters
$timetableData = [];
$timeSlots = [];

try {
    // Define time slots based on category
    if ($category === 'day') {
        $timeSlots = [
            '08:00-09:30', '09:30-11:00', '11:30-13:00', '13:00-14:30', '14:30-16:00', '16:00-17:30'
        ];
    } elseif ($category === 'evening') {
        $timeSlots = [
            '17:30-19:00', '19:00-20:30', '20:30-22:00'
        ];
    } else { // weekend
        $timeSlots = [
            '08:00-10:00', '10:30-12:30', '14:00-16:00', '16:30-18:30'
        ];
    }
    
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    if ($category === 'weekend') {
        $days = ['Saturday', 'Sunday'];
    }
    
    // Build query based on view type
    $whereConditions = ["t.category = ?"];
    $params = [$category];
    
    if ($view === 'class' && $classId) {
        $whereConditions[] = "t.class_id = ?";
        $params[] = $classId;
    } elseif ($view === 'Lecturer' && $lecturerId) {
        $whereConditions[] = "t.lecturer_id = ?";
        $params[] = $lecturerId;
    } elseif ($view === 'department' && $departmentId) {
        $whereConditions[] = "c.department_id = ?";
        $params[] = $departmentId;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $timetableData = $db->fetchAll("
        SELECT t.*, 
               c.name as class_name, c.code as class_code,
               m.name as module_name, m.code as module_code,
               CONCAT(te.first_name, ' ', te.last_name) as Lecturer_name,
               r.name as room_name, r.number as room_number,
               d.name as department_name,
               f.name as faculty_name
        FROM timetables t
        LEFT JOIN classes c ON t.class_id = c.id
        LEFT JOIN modules m ON t.module_id = m.id
        LEFT JOIN lecturers te ON t.lecturer_id = te.id
        LEFT JOIN rooms r ON t.room_id = r.id
        LEFT JOIN departments d ON c.department_id = d.id
        LEFT JOIN faculties f ON d.faculty_id = f.id
        WHERE $whereClause
        ORDER BY t.day_of_week, t.start_time
    ", $params);
    
} catch (Exception $e) {
    $timetableData = [];
}

// Organize data into grid format
$timetableGrid = [];
foreach ($days as $dayIndex => $day) {
    $timetableGrid[$day] = [];
    foreach ($timeSlots as $slot) {
        $timetableGrid[$day][$slot] = null;
    }
}

foreach ($timetableData as $entry) {
    $day = $days[$entry['day_of_week'] - 1] ?? null;
    $timeSlot = $entry['start_time'] . '-' . $entry['end_time'];
    
    if ($day && isset($timetableGrid[$day])) {
        // Find matching time slot
        foreach ($timeSlots as $slot) {
            if (strpos($slot, substr($entry['start_time'], 0, 5)) !== false) {
                $timetableGrid[$day][$slot] = $entry;
                break;
            }
        }
    }
}
?>

<!-- View and Category Selector -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="btn-group" role="group">
            <a href="?view=class&category=<?php echo $category; ?>" 
               class="btn btn-<?php echo $view === 'class' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-users"></i> By Class
            </a>
            <a href="?view=Lecturer&category=<?php echo $category; ?>" 
               class="btn btn-<?php echo $view === 'Lecturer' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-chalkboard-Lecturer"></i> By Lecturer
            </a>
            <a href="?view=department&category=<?php echo $category; ?>" 
               class="btn btn-<?php echo $view === 'department' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-sitemap"></i> By Department
            </a>
        </div>
    </div>
    <div class="col-md-6">
        <div class="btn-group float-end" role="group">
            <a href="?view=<?php echo $view; ?>&category=day" 
               class="btn btn-<?php echo $category === 'day' ? 'success' : 'outline-success'; ?>">
                <i class="fas fa-sun"></i> Day (8-17h)
            </a>
            <a href="?view=<?php echo $view; ?>&category=evening" 
               class="btn btn-<?php echo $category === 'evening' ? 'success' : 'outline-success'; ?>">
                <i class="fas fa-moon"></i> Evening (17-22h)
            </a>
            <a href="?view=<?php echo $view; ?>&category=weekend" 
               class="btn btn-<?php echo $category === 'weekend' ? 'success' : 'outline-success'; ?>">
                <i class="fas fa-calendar-weekend"></i> Weekend
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="view" value="<?php echo $view; ?>">
            <input type="hidden" name="category" value="<?php echo $category; ?>">
            
            <div class="col-md-3">
                <label class="form-label">Faculty</label>
                <select class="form-control" name="faculty_id" onchange="this.form.submit()">
                    <option value="">Select Faculty</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo $faculty['id']; ?>" 
                                <?php echo $facultyId == $faculty['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($faculty['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Department</label>
                <select class="form-control" name="department_id" onchange="this.form.submit()" 
                        <?php echo empty($departments) ? 'disabled' : ''; ?>>
                    <option value="">Select Department</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?php echo $department['id']; ?>" 
                                <?php echo $departmentId == $department['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($department['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <?php if ($view === 'class'): ?>
            <div class="col-md-3">
                <label class="form-label">Class</label>
                <select class="form-control" name="class_id" onchange="this.form.submit()" 
                        <?php echo empty($classes) ? 'disabled' : ''; ?>>
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" 
                                <?php echo $classId == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php elseif ($view === 'Lecturer'): ?>
            <div class="col-md-3">
                <label class="form-label">Lecturer</label>
                <select class="form-control" name="lecturer_id" onchange="this.form.submit()" 
                        <?php echo empty($lecturers) ? 'disabled' : ''; ?>>
                    <option value="">Select Lecturer</option>
                    <?php foreach ($lecturers as $lecturer): ?>
                        <option value="<?php echo $lecturer['id']; ?>" 
                                <?php echo $lecturerId == $lecturer['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="assigned.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add Schedule
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Timetable Grid -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-calendar-alt text-primary"></i>
            Timetable - <?php echo ucfirst($category); ?> Schedule
            <?php if ($view === 'class' && $classId): ?>
                <?php 
                $selectedClass = array_filter($classes, function($c) use ($classId) { return $c['id'] == $classId; });
                if ($selectedClass) {
                    $selectedClass = reset($selectedClass);
                    echo ' - ' . htmlspecialchars($selectedClass['name']);
                }
                ?>
            <?php elseif ($view === 'Lecturer' && $lecturerId): ?>
                <?php 
                $selectedLecturer = array_filter($lecturers, function($t) use ($lecturerId) { return $t['id'] == $lecturerId; });
                if ($selectedLecturer) {
                    $selectedLecturer = reset($selectedLecturer);
                    echo ' - ' . htmlspecialchars($selectedLecturer['first_name'] . ' ' . $selectedLecturer['last_name']);
                }
                ?>
            <?php elseif ($view === 'department' && $departmentId): ?>
                <?php 
                $selectedDept = array_filter($departments, function($d) use ($departmentId) { return $d['id'] == $departmentId; });
                if ($selectedDept) {
                    $selectedDept = reset($selectedDept);
                    echo ' - ' . htmlspecialchars($selectedDept['name']);
                }
                ?>
            <?php endif; ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($timetableData) && ($classId || $lecturerId || $departmentId)): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                <h5>No Schedule Found</h5>
                <p class="text-muted">No timetable entries found for the selected criteria.</p>
                <a href="assigned.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Create Schedule
                </a>
            </div>
        <?php elseif (!$classId && !$lecturerId && !$departmentId): ?>
            <div class="text-center py-5">
                <i class="fas fa-filter fa-3x text-muted mb-3"></i>
                <h5>Select Filters</h5>
                <p class="text-muted">Please select faculty, department, and specific criteria to view timetable.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered timetable-grid">
                    <thead class="table-light">
                        <tr>
                            <th class="time-column">Time</th>
                            <?php foreach ($days as $day): ?>
                                <th class="text-center"><?php echo $day; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($timeSlots as $slot): ?>
                        <tr>
                            <td class="time-slot">
                                <strong><?php echo $slot; ?></strong>
                            </td>
                            <?php foreach ($days as $day): ?>
                            <td class="schedule-cell">
                                <?php if ($timetableGrid[$day][$slot]): ?>
                                    <?php $entry = $timetableGrid[$day][$slot]; ?>
                                    <div class="schedule-entry">
                                        <div class="module-info">
                                            <strong><?php echo htmlspecialchars($entry['module_name']); ?></strong>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($entry['module_code']); ?></small>
                                        </div>
                                        <?php if ($view !== 'class'): ?>
                                            <div class="class-info">
                                                <small class="text-info">
                                                    <i class="fas fa-users"></i>
                                                    <?php echo htmlspecialchars($entry['class_name']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($view !== 'Lecturer'): ?>
                                            <div class="Lecturer-info">
                                                <small class="text-success">
                                                    <i class="fas fa-chalkboard-Lecturer"></i>
                                                    <?php echo htmlspecialchars($entry['Lecturer_name']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                        <div class="room-info">
                                            <small class="text-warning">
                                                <i class="fas fa-door-open"></i>
                                                <?php echo htmlspecialchars($entry['room_name'] . ' (' . $entry['room_number'] . ')'); ?>
                                            </small>
                                        </div>
                                        <div class="schedule-actions">
                                            <button class="btn btn-xs btn-outline-primary" onclick="editSchedule(<?php echo $entry['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-xs btn-outline-danger" onclick="deleteSchedule(<?php echo $entry['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-slot">
                                        <button class="btn btn-sm btn-outline-success btn-add-schedule" 
                                                onclick="addSchedule('<?php echo $day; ?>', '<?php echo $slot; ?>')">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.timetable-grid {
    font-size: 0.875rem;
}

.time-column {
    width: 120px;
    background: var(--light-gray);
}

.time-slot {
    background: var(--light-gray);
    font-weight: 600;
    text-align: center;
    vertical-align: middle;
}

.schedule-cell {
    height: 120px;
    vertical-align: top;
    position: relative;
    padding: 8px;
}

.schedule-entry {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border: 1px solid #2196f3;
    border-radius: 6px;
    padding: 8px;
    height: 100%;
    position: relative;
    overflow: hidden;
}

.schedule-entry .module-info {
    margin-bottom: 4px;
}

.schedule-entry .module-info strong {
    color: #1976d2;
    font-size: 0.8rem;
    line-height: 1.2;
}

.schedule-entry small {
    font-size: 0.7rem;
    line-height: 1.1;
    display: block;
    margin-bottom: 2px;
}

.schedule-actions {
    position: absolute;
    top: 4px;
    right: 4px;
    opacity: 0;
    transition: opacity 0.2s;
}

.schedule-entry:hover .schedule-actions {
    opacity: 1;
}

.btn-xs {
    padding: 2px 6px;
    font-size: 0.7rem;
    line-height: 1;
    border-radius: 3px;
}

.empty-slot {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-add-schedule {
    opacity: 0.3;
    transition: opacity 0.2s;
}

.schedule-cell:hover .btn-add-schedule {
    opacity: 1;
}

.table-bordered th,
.table-bordered td {
    border: 1px solid #dee2e6;
}

.table thead th {
    border-bottom: 2px solid #dee2e6;
    background: var(--light-gray);
    font-weight: 600;
}
</style>

<?php
$inlineJS = "
document.addEventListener('DOMContentLoaded', function() {
    initializeTimetable();
});

function initializeTimetable() {
    // Add hover effects and interactions
    const scheduleCells = document.querySelectorAll('.schedule-cell');
    if (scheduleCells && scheduleCells.length > 0) {
        scheduleCells.forEach(cell => {
            cell.addEventListener('mouseenter', function() {
                this.style.backgroundColor = 'rgba(40, 167, 69, 0.05)';
            });
            
            cell.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    }
}

function addSchedule(day, timeSlot) {
    const params = new URLSearchParams({
        action: 'add',
        day: day,
        time_slot: timeSlot,
        category: '" . $category . "',
        view: '" . $view . "'
    });
    
    if ('" . $classId . "') params.append('class_id', '" . $classId . "');
    if ('" . $lecturerId . "') params.append('lecturer_id', '" . $lecturerId . "');
    if ('" . $departmentId . "') params.append('department_id', '" . $departmentId . "');
    
    window.location.href = 'assigned.php?' + params.toString();
}

function editSchedule(scheduleId) {
    window.location.href = 'assigned.php?action=edit&id=' + scheduleId;
}

function deleteSchedule(scheduleId) {
    if (confirm('Are you sure you want to delete this schedule entry?')) {
        fetch('../api/delete-schedule.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({schedule_id: scheduleId})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting schedule: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error deleting schedule');
        });
    }
}
";

require_once 'includes/footer.php';
?>
