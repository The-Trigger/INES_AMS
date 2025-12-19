<?php
$pageTitle = 'Timetable';
$pageSubtitle = 'View department class schedules';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();

$db = new Database();
$view = $_GET['view'] ?? 'department';
$category = $_GET['category'] ?? 'day';
$classId = $_GET['class_id'] ?? null;
$lecturerId = $_GET['lecturer_id'] ?? null;
$academicYear = $_GET['academic_year'] ?? null;
$date = $_GET['date'] ?? null;

// Get filter options (department-scoped)
$classes = $db->fetchAll("
    SELECT id, name, code 
    FROM classes 
    WHERE department_id = ? AND status = 'active' 
    ORDER BY name
", [$departmentId]);

$lecturers = $db->fetchAll("
    SELECT l.id, u.first_name, u.last_name 
    FROM lecturers l
    JOIN users u ON l.user_id = u.id 
    WHERE l.department_id = ? AND l.status = 'active'
    ORDER BY u.first_name
", [$departmentId]);

// Get available academic years
$academicYears = $db->fetchAll("
    SELECT DISTINCT t.academic_year 
    FROM timetables t
    LEFT JOIN classes c ON t.class_id = c.id
    WHERE t.category = ? AND c.department_id = ? AND t.academic_year IS NOT NULL AND t.academic_year != ''
    ORDER BY t.academic_year DESC
", [$category, $departmentId]);

// Define days based on category
if ($category === 'day' || $category === 'evening') {
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
} elseif ($category === 'weekend') {
    $days = ['Saturday', 'Sunday'];
} else {
    // Default to weekday if category is invalid
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
}

// Get time slots from database based on category
$timeSlotsData = $db->fetchAll("
    SELECT id, name, start_time, end_time, program_type
    FROM timetable_slots
    WHERE program_type = ? AND status = 'active'
    ORDER BY start_time
", [$category]);

// Organize time slots by their time range for display
$timeSlots = [];
if ($timeSlotsData) {
    foreach ($timeSlotsData as $slot) {
        $timeRange = date('H:i', strtotime($slot['start_time'])) . '-' . date('H:i', strtotime($slot['end_time']));
        $timeSlots[$timeRange] = $slot;
    }
}

// Build query based on view type
$whereConditions = ["t.category = ?", "c.department_id = ?"];
$params = [$category, $departmentId];

if ($academicYear) {
    $whereConditions[] = "t.academic_year = ?";
    $params[] = $academicYear;
}

if ($date) {
    $whereConditions[] = "t.schedule_date = ?";
    $params[] = $date;
}

if ($view === 'class' && $classId) {
    // Validate class belongs to department
    if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
        $_SESSION['toast_message'] = 'Access denied: Class not in your department';
        $_SESSION['toast_type'] = 'error';
        header('Location: timetable.php');
        exit;
    }
    $whereConditions[] = "t.class_id = ?";
    $params[] = $classId;
} elseif ($view === 'lecturer' && $lecturerId) {
    // Validate lecturer belongs to department
    if (!$hodSecurity->validateDepartmentResource('lecturer', $lecturerId)) {
        $_SESSION['toast_message'] = 'Access denied: Lecturer not in your department';
        $_SESSION['toast_type'] = 'error';
        header('Location: timetable.php');
        exit;
    }
    $whereConditions[] = "t.lecturer_id = ?";
    $params[] = $lecturerId;
}

$whereClause = implode(' AND ', $whereConditions);

// Get timetable data
try {
    $timetableData = $db->fetchAll("
        SELECT t.*, 
               c.name as class_name, c.code as class_code,
               m.name as module_name, m.code as module_code,
               CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
               r.name as room_name, r.number as room_number
        FROM timetables t
        LEFT JOIN classes c ON t.class_id = c.id
        LEFT JOIN modules m ON t.module_id = m.id
        LEFT JOIN lecturers l ON t.lecturer_id = l.id
        LEFT JOIN users u ON l.user_id = u.id
        LEFT JOIN rooms r ON t.room_id = r.id
        WHERE $whereClause
        ORDER BY t.day_of_week, t.start_time
    ", $params);
    
    // Map numeric day_of_week to day names
    $dayMap = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
    
    // Organize data by day and time
    $schedule = [];
    if (!empty($days) && is_array($days)) {
        foreach ($days as $day) {
            $schedule[$day] = [];
            if (!empty($timeSlots)) {
                foreach ($timeSlots as $timeRange => $slotData) {
                    $schedule[$day][$timeRange] = [];
                }
            }
        }
    }

    foreach ($timetableData as $entry) {
        // Convert numeric day_of_week to day name
        $dayNum = (int)$entry['day_of_week'];
        $day = $dayMap[$dayNum] ?? null;

        if ($day) {
            $timeSlot = date('H:i', strtotime($entry['start_time'])) . '-' . date('H:i', strtotime($entry['end_time']));
            if (isset($schedule[$day])) {
                $schedule[$day][$timeSlot][] = $entry;
            }
        }
    }
    
} catch (Exception $e) {
    $timetableData = [];
    $schedule = [];
    $_SESSION['toast_message'] = 'Error loading timetable: ' . $e->getMessage();
    $_SESSION['toast_type'] = 'error';
}

// Get statistics
$stats = [
    'total_classes' => count($classes),
    'total_lecturers' => count($lecturers),
    'total_sessions' => count($timetableData),
    'unique_modules' => count(array_unique(array_column($timetableData, 'module_id')))
];
?>

<div class="card timetable-card shadow-sm border-0">
    <div class="card-header bg-white border-0 pb-0">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="card-title mb-1">
                    <i class="fas fa-calendar-week me-2 text-primary"></i>
                    Department Timetable
                </h5>
                <small class="text-muted">
                    <?php echo htmlspecialchars($departmentData['name']); ?> · <?php echo ucfirst($category); ?> program view
                </small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                <button type="button" class="btn btn-success btn-sm" onclick="exportToCSV()">
                    <i class="fas fa-download me-1"></i> CSV
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="card filter-card mb-4">
            <div class="card-body">
                <form id="timetableFilters" method="GET" class="row g-3">
                    <div class="col-md-2 col-sm-6">
                        <label for="view" class="form-label">View By</label>
                        <select class="form-select" id="view" name="view" onchange="this.form.submit()">
                            <option value="department" <?php echo $view === 'department' ? 'selected' : ''; ?>>Entire Department</option>
                            <option value="class" <?php echo $view === 'class' ? 'selected' : ''; ?>>Specific Class</option>
                            <option value="lecturer" <?php echo $view === 'lecturer' ? 'selected' : ''; ?>>Specific Lecturer</option>
                        </select>
                    </div>

                    <?php if ($view === 'class'): ?>
                    <div class="col-md-3 col-sm-6">
                        <label for="class_id" class="form-label">Select Class</label>
                        <select class="form-select" id="class_id" name="class_id" onchange="this.form.submit()">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo $classId == $class['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['name']); ?> (<?php echo htmlspecialchars($class['code']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php elseif ($view === 'lecturer'): ?>
                    <div class="col-md-3 col-sm-6">
                        <label for="lecturer_id" class="form-label">Select Lecturer</label>
                        <select class="form-select" id="lecturer_id" name="lecturer_id" onchange="this.form.submit()">
                            <option value="">-- Select Lecturer --</option>
                            <?php foreach ($lecturers as $lecturer): ?>
                            <option value="<?php echo $lecturer['id']; ?>" <?php echo $lecturerId == $lecturer['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-3 col-sm-6">
                        <label for="academic_year" class="form-label">Academic Year</label>
                        <select class="form-select" id="academic_year" name="academic_year" onchange="this.form.submit()">
                            <option value="">-- All Years --</option>
                            <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo htmlspecialchars($year['academic_year']); ?>" <?php echo $academicYear === $year['academic_year'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year['academic_year']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label for="date" class="form-label">Specific Date</label>
                        <div class="input-group">
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($date ?? ''); ?>" onchange="this.form.submit()">
                            <button type="button" class="btn btn-outline-secondary" onclick="setToday()" title="Use today">
                                <i class="fas fa-calendar-day"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category" onchange="this.form.submit()">
                            <option value="day" <?php echo $category === 'day' ? 'selected' : ''; ?>>Day Program</option>
                            <option value="evening" <?php echo $category === 'evening' ? 'selected' : ''; ?>>Evening Program</option>
                            <option value="weekend" <?php echo $category === 'weekend' ? 'selected' : ''; ?>>Weekend Program</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($timetableData)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No timetable entries found for the selected filters.
            </div>
        <?php else: ?>
        <div class="card table-card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered timetable-table align-middle text-center mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Time</th>
                                <?php if (!empty($days) && is_array($days)): ?>
                                <?php foreach ($days as $day): ?>
                                <th scope="col"><?php echo $day; ?></th>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($timeSlots)): ?>
                            <?php foreach ($timeSlots as $timeRange => $slotData): ?>
                            <tr>
                                <td class="time-slot fw-semibold text-start">
                                    <div><?php echo htmlspecialchars($slotData['name']); ?></div>
                                    <small class="text-muted"><?php echo $timeRange; ?></small>
                                </td>
                                <?php if (!empty($days) && is_array($days)): ?>
                                    <?php foreach ($days as $day): ?>
                                    <td class="class-cell">
                                        <?php if (isset($schedule[$day][$timeRange]) && !empty($schedule[$day][$timeRange])):
                                            $sessions = $schedule[$day][$timeRange];
                                            foreach ($sessions as $session):
                                        ?>
                                        <div class="session-item">
                                            <div class="class-name"><?php echo htmlspecialchars($session['module_name']); ?></div>
                                            <div class="teacher text-muted small">
                                                <i class="fas fa-chalkboard-teacher me-1"></i><?php echo htmlspecialchars($session['lecturer_name']); ?>
                                            </div>
                                            <div class="room text-muted small">
                                                <i class="fas fa-door-open me-1"></i><?php echo htmlspecialchars(($session['room_name'] ?? 'Room') . ' ' . ($session['room_number'] ?? '')); ?>
                                            </div>
                                            <?php if ($view !== 'class'): ?>
                                            <div class="room text-muted small">
                                                <i class="fas fa-users me-1"></i><?php echo htmlspecialchars($session['class_name']); ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php else: ?>
                                        <span class="free-time">Free</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tr>
                            <?php if ($category === 'day' && strpos($timeRange, '11:30-13:00') !== false): ?>
                            <tr>
                                <td class="break" colspan="<?php echo (!empty($days) ? count($days) + 1 : 2); ?>">
                                    LUNCH BREAK (12:30 PM - 2:00 PM)
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo (!empty($days) ? count($days) + 1 : 2); ?>" class="text-muted">
                                    <i class="fas fa-info-circle"></i> No time slots configured for the selected category.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .timetable-card .card-header {
        border-bottom: none;
    }
    .filter-card {
        border: 1px solid #edf0f7;
        border-radius: 16px;
        background: #f8fbff;
    }
    .timetable-table thead th {
        background: linear-gradient(135deg, #0aa20cd0, #0c9213ff);
        color: #fff;
        text-transform: uppercase;
        font-size: 0.85rem;
        border: none;
    }
    .timetable-table tbody td {
        min-width: 140px;
    }
    .time-slot {
        background: #eef3ff;
    }
    .class-cell {
        background: #fff;
        min-height: 130px;
        position: relative;
        vertical-align: top;
        padding: 0.25rem !important;
    }
    .session-item {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        margin-bottom: 0.25rem;
        padding: 0.5rem;
    }
    .session-item:last-child {
        margin-bottom: 0;
    }
    .class-name {
        font-weight: 600;
        color: #ae9e0fff;
    }
    .break {
        background: #e3b00bff;
        font-style: italic;
        text-align: center;
        font-weight: 600;
    }
    .free-time {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 999px;
        background: #eef3ff;
        color: #64748b;
        font-size: 0.85rem;
        font-weight: 500;
    }
</style>

<script>
function setToday() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('date').value = today;
    document.querySelector('form').submit();
}

function exportToCSV() {
    const table = document.querySelector('table');
    let csv = [];
    const rows = table.querySelectorAll('tr');

    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        let csvRow = [];
        cols.forEach(col => {
            // Get text content, excluding HTML elements
            let text = col.textContent || col.innerText || '';
            // Clean up extra whitespace and newlines
            text = text.replace(/\s+/g, ' ').trim();
            csvRow.push('"' + text.replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });

    const csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
    const link = document.createElement('a');
    link.setAttribute('href', encodeURI(csvContent));
    link.setAttribute('download', 'timetable_' + new Date().getTime() + '.csv');
    link.click();
}
</script>

<?php require_once '../includes/footer.php'; ?>
