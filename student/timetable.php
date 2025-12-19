<?php
$pageTitle = 'My Timetable';
$pageSubtitle = 'View your class schedule';

require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

$db = new Database();
$category = $_GET['category'] ?? 'day';
$academicYear = $_GET['academic_year'] ?? null;
$date = $_GET['date'] ?? null;

// Get student's class
$classId = $studentData['class_id'] ?? 0;

// Get available academic years for this class
$academicYears = $db->fetchAll("
    SELECT DISTINCT t.academic_year 
    FROM timetables t
    WHERE t.class_id = ? AND t.academic_year IS NOT NULL AND t.academic_year != ''
    ORDER BY t.academic_year DESC
", [$classId]);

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

// Build query conditions
$whereConditions = ["t.class_id = ?", "t.category = ?"];
$params = [$classId, $category];

if ($academicYear) {
    $whereConditions[] = "t.academic_year = ?";
    $params[] = $academicYear;
}

if ($date) {
    $whereConditions[] = "t.schedule_date = ?";
    $params[] = $date;
}

$whereClause = implode(' AND ', $whereConditions);

// Get timetable data
try {
    $timetableData = $db->fetchAll("
        SELECT t.*, 
               m.name as module_name, m.code as module_code,
               CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
               r.name as room_name, r.number as room_number
        FROM timetables t
        LEFT JOIN modules m ON t.module_id = m.id
        LEFT JOIN lecturers l ON t.lecturer_id = l.id
        LEFT JOIN users u ON l.user_id = u.id
        LEFT JOIN rooms r ON t.room_id = r.id
        WHERE $whereClause AND t.status = 'active'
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
    'total_sessions' => count($timetableData),
    'unique_modules' => count(array_unique(array_column($timetableData, 'module_id'))),
    'unique_lecturers' => count(array_unique(array_column($timetableData, 'lecturer_id')))
];
?>

<div class="card timetable-card shadow-sm border-0">
    <div class="card-header bg-white border-0 pb-0">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="card-title mb-1">
                    <i class="fas fa-calendar-week me-2 text-primary"></i>
                    My Class Timetable
                </h5>
                <small class="text-muted">
                    <?php echo htmlspecialchars($studentData['class_name'] ?? 'Your Class'); ?> · <?php echo ucfirst($category); ?> program view
                </small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                <button type="button" class="btn btn-success btn-sm no-print" onclick="exportToCSV()">
                    <i class="fas fa-download me-1"></i> CSV
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="card filter-card mb-4 no-print">
            <div class="card-body">
                <form id="timetableFilters" method="GET" class="row g-3">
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

                    <div class="col-md-3 col-sm-6">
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
                <?php if ($classId > 0): ?>
                    <br><small>Contact your academic advisor if you believe this is an error.</small>
                <?php endif; ?>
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
        
        <!-- Mobile Timetable View -->
        <div class="mobile-timetable" style="display: none;">
            <?php if (!empty($days) && is_array($days)): ?>
                <?php foreach ($days as $day): ?>
                    <div class="mobile-day-card">
                        <div class="mobile-day-header">
                            <?php echo $day; ?>
                        </div>
                        <div class="mobile-day-body">
                            <?php
                            $daySessions = [];
                            if (!empty($schedule[$day])) {
                                foreach ($schedule[$day] as $timeRange => $sessions) {
                                    if (!empty($sessions)) {
                                        $daySessions = array_merge($daySessions, $sessions);
                                    }
                                }
                            }
                            
                            // Sort sessions by time
                            usort($daySessions, function($a, $b) {
                                return strcmp($a['start_time'], $b['start_time']);
                            });
                            
                            if (!empty($daySessions)):
                                foreach ($daySessions as $session):
                                    $slot = $timeSlots[date('H:i', strtotime($session['start_time'])) . '-' . date('H:i', strtotime($session['end_time']))] ?? null;
                            ?>
                                <div class="mobile-session">
                                    <div class="mobile-time">
                                        <?php echo date('g:i A', strtotime($session['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($session['end_time'])); ?>
                                        <?php if ($slot): ?>
                                            <small>(<?php echo htmlspecialchars($slot['name']); ?>)</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mobile-module">
                                        <?php echo htmlspecialchars($session['module_name']); ?>
                                    </div>
                                    <div class="mobile-details">
                                        <?php if (!empty($session['lecturer_name'])): ?>
                                            <div><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($session['lecturer_name']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($session['room_name'])): ?>
                                            <div><i class="fas fa-door-open"></i> <?php echo htmlspecialchars($session['room_name'] . ' ' . ($session['room_number'] ?? '')); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                                <div class="mobile-no-classes">
                                    <i class="fas fa-calendar-times"></i><br>
                                    No classes scheduled
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Statistics -->
        <div class="row mt-4 no-print">
            <div class="col-md-4">
                <div class="card border-primary">
                    <div class="card-body text-center">
                        <h5 class="card-title text-primary"><?php echo $stats['total_sessions']; ?></h5>
                        <p class="card-text small text-muted">Total Sessions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-success">
                    <div class="card-body text-center">
                        <h5 class="card-title text-success"><?php echo $stats['unique_modules']; ?></h5>
                        <p class="card-text small text-muted">Different Modules</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-info">
                    <div class="card-body text-center">
                        <h5 class="card-title text-info"><?php echo $stats['unique_lecturers']; ?></h5>
                        <p class="card-text small text-muted">Different Lecturers</p>
                    </div>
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
    /* Enhanced Form Styles */
    .filter-card {
        border: 1px solid #edf0f7;
        border-radius: 16px;
        background: linear-gradient(135deg, #f8fbff 0%, #e8f4ff 100%);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }
    
    .filter-card .card-body {
        padding: 1.5rem;
    }
    
    .filter-card .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-card .form-select {
        background-color: white;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        font-weight: 500;
        color: #495057;
        transition: all 0.3s ease;
        cursor: pointer;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%230aa20c' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
        background-size: 1.25em;
        padding-right: 2.5rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
    }
    
    .filter-card .form-select:hover {
        border-color: #0aa20c;
        box-shadow: 0 4px 8px rgba(10, 162, 12, 0.15);
        transform: translateY(-1px);
    }
    
    .filter-card .form-select:focus {
        border-color: #0aa20c;
        box-shadow: 0 0 0 0.2rem rgba(10, 162, 12, 0.25);
        outline: none;
    }
    
    .filter-card .form-select:active {
        border-color: #0c9213;
        box-shadow: 0 0 0 0.2rem rgba(12, 146, 19, 0.25);
    }
    
    .filter-card .form-select option {
        padding: 0.75rem;
        background-color: white;
        color: #495057;
        font-weight: 500;
    }
    
    .filter-card .form-select option:hover {
        background-color: #f8fbff;
    }
    
    .filter-card .form-select option:checked {
        background-color: #0aa20c;
        color: white;
        font-weight: 600;
    }
    
    .filter-card .input-group {
        position: relative;
    }
    
    .filter-card .input-group .form-control {
        background-color: white;
        border: 2px solid #e9ecef;
        border-radius: 10px 0 0 10px;
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        font-weight: 500;
        color: #495057;
        transition: all 0.3s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
    }
    
    .filter-card .input-group .form-control:hover {
        border-color: #0aa20c;
        box-shadow: 0 4px 8px rgba(10, 162, 12, 0.15);
        transform: translateY(-1px);
    }
    
    .filter-card .input-group .form-control:focus {
        border-color: #0aa20c;
        box-shadow: 0 0 0 0.2rem rgba(10, 162, 12, 0.25);
        outline: none;
    }
    
    .filter-card .input-group .btn {
        background: linear-gradient(135deg, #0aa20c 0%, #0c9213 100%);
        border: none;
        border-radius: 0 10px 10px 0;
        padding: 0.75rem 1rem;
        color: white;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 2px 4px rgba(10, 162, 12, 0.3);
    }
    
    .filter-card .input-group .btn:hover {
        background: linear-gradient(135deg, #0c9213 0%, #0aa20c 100%);
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(10, 162, 12, 0.4);
    }
    
    .filter-card .input-group .btn:active {
        transform: translateY(0);
        box-shadow: 0 2px 4px rgba(10, 162, 12, 0.3);
    }
    
    .filter-card .input-group .btn i {
        font-size: 0.9rem;
    }
    
    /* Enhanced filter section title */
    .filter-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #0aa20c 0%, #0c9213 50%, #ae9e0f 100%);
        border-radius: 16px 16px 0 0;
    }
    
    .filter-card {
        position: relative;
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
    
    /* Responsive Styles */
    @media (max-width: 1200px) {
        .timetable-table tbody td {
            min-width: 120px;
            font-size: 0.85rem;
        }
        .session-item {
            padding: 0.4rem;
        }
        .class-name {
            font-size: 0.85rem;
        }
        .teacher, .room {
            font-size: 0.75rem;
        }
    }
    
    @media (max-width: 992px) {
        .timetable-table tbody td {
            min-width: 100px;
            font-size: 0.8rem;
        }
        .session-item {
            padding: 0.3rem;
        }
        .class-name {
            font-size: 0.8rem;
            margin-bottom: 0.25rem;
        }
        .teacher, .room {
            display: none;
        }
        .time-slot {
            font-size: 0.8rem;
        }
        .time-slot small {
            display: block;
        }
    }
    
    @media (max-width: 768px) {
        /* Hide desktop table on mobile */
        .table-responsive .timetable-table {
            display: none;
        }
        
        /* Mobile timetable view */
        .mobile-timetable {
            display: block !important;
        }
        
        .mobile-day-card {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .mobile-day-header {
            background: linear-gradient(135deg, #0aa20cd0, #0c9213ff);
            color: white;
            padding: 1rem;
            border-radius: 12px 12px 0 0;
            font-weight: 600;
            text-align: center;
        }
        
        .mobile-day-body {
            padding: 1rem;
        }
        
        .mobile-session {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
        }
        
        .mobile-session:last-child {
            margin-bottom: 0;
        }
        
        .mobile-time {
            font-weight: 600;
            color: #0aa20c;
            margin-bottom: 0.5rem;
        }
        
        .mobile-module {
            font-weight: 600;
            color: #ae9e0f;
            margin-bottom: 0.25rem;
        }
        
        .mobile-details {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .mobile-details div {
            margin-bottom: 0.25rem;
        }
        
        .mobile-no-classes {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 2rem;
        }
        
        /* Adjust filters for mobile */
        .filter-card .row {
            gap: 0.5rem;
        }
        
        .filter-card .col-md-3,
        .filter-card .col-md-4 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        
        /* Mobile form enhancements */
        @media (max-width: 768px) {
            .filter-card {
                margin-bottom: 1rem;
                border-radius: 12px;
            }
            
            .filter-card .card-body {
                padding: 1rem;
            }
            
            .filter-card .form-label {
                font-size: 0.8rem;
                margin-bottom: 0.4rem;
                letter-spacing: 0.3px;
            }
            
            .filter-card .form-select {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                padding-right: 2.5rem;
                border-radius: 8px;
                min-height: 48px; /* Touch-friendly height */
            }
            
            .filter-card .input-group .form-control {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                border-radius: 8px 0 0 8px;
                min-height: 48px; /* Touch-friendly height */
            }
            
            .filter-card .input-group .btn {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                border-radius: 0 8px 8px 0;
                min-height: 48px; /* Touch-friendly height */
            }
            
            /* Remove hover effects on mobile for better performance */
            .filter-card .form-select:hover,
            .filter-card .input-group .form-control:hover,
            .filter-card .input-group .btn:hover {
                transform: none;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
            }
            
            /* Active states for mobile */
            .filter-card .form-select:active,
            .filter-card .input-group .form-control:active,
            .filter-card .input-group .btn:active {
                transform: scale(0.98);
                transition: transform 0.1s ease;
            }
        }
        
        @media (max-width: 576px) {
            .filter-card {
                margin-bottom: 0.75rem;
                border-radius: 10px;
            }
            
            .filter-card .card-body {
                padding: 0.75rem;
            }
            
            .filter-card .form-label {
                font-size: 0.75rem;
                margin-bottom: 0.3rem;
                letter-spacing: 0.2px;
            }
            
            .filter-card .form-select {
                padding: 0.7rem 0.8rem;
                font-size: 0.85rem;
                padding-right: 2.2rem;
                border-radius: 6px;
                min-height: 44px; /* iOS touch target minimum */
            }
            
            .filter-card .input-group .form-control {
                padding: 0.7rem 0.8rem;
                font-size: 0.85rem;
                border-radius: 6px 0 0 6px;
                min-height: 44px; /* iOS touch target minimum */
            }
            
            .filter-card .input-group .btn {
                padding: 0.7rem 0.6rem;
                font-size: 0.85rem;
                border-radius: 0 6px 6px 0;
                min-height: 44px; /* iOS touch target minimum */
            }
            
            /* Better spacing for small screens */
            .filter-card .row.g-3 {
                gap: 0.75rem;
            }
            
            /* Make dropdown arrow larger on mobile */
            .filter-card .form-select {
                background-size: 1.4em;
                background-position: right 0.6rem center;
            }
        }
        
        /* Extra small screens (iPhone SE, etc.) */
        @media (max-width: 400px) {
            .filter-card .form-label {
                font-size: 0.7rem;
            }
            
            .filter-card .form-select {
                padding: 0.6rem 0.7rem;
                font-size: 0.8rem;
                min-height: 40px;
            }
            
            .filter-card .input-group .form-control {
                padding: 0.6rem 0.7rem;
                font-size: 0.8rem;
                min-height: 40px;
            }
            
            .filter-card .input-group .btn {
                padding: 0.6rem 0.5rem;
                font-size: 0.8rem;
                min-height: 40px;
            }
            
            .filter-card .card-body {
                padding: 0.5rem;
            }
        }
        
        /* Statistics cards on mobile */
        .row.mt-4 .col-md-4 {
            flex: 0 0 100%;
            max-width: 100%;
            margin-bottom: 1rem;
        }
    }
    
    @media (max-width: 576px) {
        .mobile-day-header {
            padding: 0.75rem;
            font-size: 0.9rem;
        }
        
        .mobile-session {
            padding: 0.5rem;
        }
        
        .mobile-time {
            font-size: 0.9rem;
        }
        
        .mobile-module {
            font-size: 0.85rem;
        }
        
        .mobile-details {
            font-size: 0.8rem;
        }
        
        .card-header .d-flex {
            flex-direction: column;
            align-items: flex-start !important;
        }
        
        .card-header .d-flex .btn-group {
            margin-top: 0.5rem;
            width: 100%;
        }
        
        .card-header .d-flex .btn-group .btn {
            flex: 1;
        }
    }
    
    /* Print styles */
    @media print {
        .no-print {
            display: none !important;
        }
        
        .timetable-table {
            font-size: 0.8rem;
        }
        
        .session-item {
            break-inside: avoid;
        }
        
        .card {
            box-shadow: none;
            border: 1px solid #000;
        }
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
    link.setAttribute('download', 'my_timetable_' + new Date().getTime() + '.csv');
    link.click();
}
</script>

<?php require_once 'includes/footer.php'; ?>
