<?php
$pageTitle = 'My Timetable';
require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

// Get current week dates
$currentWeek = $_GET['week'] ?? date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week', strtotime($currentWeek)));
$weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($currentWeek)));

// Get timetable data with slots
try {
    $timetableData = $security->getDatabase()->fetchAll(
        "SELECT t.*,
                ts.name as slot_name,
                ts.start_time as slot_start_time,
                ts.end_time as slot_end_time,
                COALESCE(m.name, 'Unknown Module') as module_name,
                COALESCE(m.code, 'N/A') as module_code,
                COALESCE(r.name, 'TBA') as room_name,
                COALESCE(r.location, '') as room_location,
                COALESCE(u.first_name, '') as lecturer_first_name,
                COALESCE(u.last_name, '') as lecturer_last_name
         FROM timetables t
         LEFT JOIN timetable_slots ts ON (
             t.start_time = ts.start_time AND 
             t.end_time = ts.end_time AND 
             t.category = ts.program_type
         )
         LEFT JOIN modules m ON t.module_id = m.id
         LEFT JOIN rooms r ON t.room_id = r.id
         LEFT JOIN lecturers l ON t.lecturer_id = l.id
         LEFT JOIN users u ON l.user_id = u.id
         WHERE t.class_id = ? AND t.status = 'active'
         ORDER BY CASE 
             WHEN t.day_of_week = 0 THEN 8 
             ELSE t.day_of_week 
         END, t.start_time",
        [$studentData['class_id'] ?? 0]
    );
    
    // Get all time slots for grid layout
    $timeSlots = $security->getDatabase()->fetchAll(
        "SELECT * FROM timetable_slots 
         WHERE status = 'active' 
         ORDER BY start_time"
    );
} catch (Exception $e) {
    $timetableData = [];
    $timeSlots = [];
}

// Organize timetable by day
$weekDays = [
    1 => 'Monday',
    2 => 'Tuesday', 
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$timetableByDay = [];
foreach ($weekDays as $dayNum => $dayName) {
    $timetableByDay[$dayNum] = array_filter($timetableData, function($item) use ($dayNum) {
        return $item['day_of_week'] == $dayNum;
    });
}

// Handle day_of_week = 0 (unscheduled/special classes)
$unscheduledClasses = array_filter($timetableData, function($item) {
    return $item['day_of_week'] == 0;
});
?>

<div class="timetable-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">My Class Timetable</h2>
                <p class="text-muted mb-0">View your weekly class schedule for <?php echo htmlspecialchars($studentData['class_name'] ?? 'your class'); ?></p>
            </div>
            <div class="col-md-4 text-end">
                <div class="btn-group" role="group">
                    <a href="?week=<?php echo date('Y-m-d', strtotime('-1 week', strtotime($weekStart))); ?>" 
                       class="btn btn-outline-primary">
                        <i class="fas fa-chevron-left me-1"></i> Previous
                    </a>
                    <a href="?week=<?php echo date('Y-m-d'); ?>" 
                       class="btn btn-success">
                        <i class="fas fa-calendar-day me-1"></i> Today
                    </a>
                    <a href="?week=<?php echo date('Y-m-d', strtotime('+1 week', strtotime($weekStart))); ?>" 
                       class="btn btn-outline-primary">
                        Next <i class="fas fa-chevron-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Week Navigation -->
    <div class="card mb-4 border-success">
        <div class="card-body bg-light">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-0 text-dark">
                        <i class="fas fa-calendar-alt text-success me-2"></i>
                        Week of <strong><?php echo date('F j, Y', strtotime($weekStart)); ?></strong> - 
                        <strong><?php echo date('F j, Y', strtotime($weekEnd)); ?></strong>
                    </h5>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-success">
                        <i class="fas fa-users me-1"></i>
                        <?php echo htmlspecialchars($studentData['class_name'] ?? 'Class'); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Timetable Grid - Desktop View -->
    <div class="card border-0 shadow-sm d-none d-lg-block">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="fas fa-calendar-alt me-2"></i>
                Weekly Schedule
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 timetable-table">
                    <thead>
                        <tr>
                            <th class="time-header">Time</th>
                            <?php foreach ($weekDays as $dayNum => $dayName): ?>
                                <th class="day-header text-center">
                                    <div class="day-name"><?php echo $dayName; ?></div>
                                    <div class="day-date">
                                        <?php echo date('M j', strtotime($weekStart . " +".($dayNum-1)." days")); ?>
                                    </div>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Use actual time slots from database
                        foreach ($timeSlots as $slot):
                        ?>
                        <tr>
                            <td class="time-cell fw-bold text-center align-middle">
                                <?php echo htmlspecialchars($slot['name']); ?><br>
                                <small><?php echo date('g:i A', strtotime($slot['start_time'])); ?> - <?php echo date('g:i A', strtotime($slot['end_time'])); ?></small>
                            </td>
                            <?php foreach ($weekDays as $dayNum => $dayName): ?>
                                <td class="schedule-cell">
                                    <?php
                                    // Find classes for this time slot and day
                                    $dayClasses = array_filter($timetableByDay[$dayNum], function($class) use ($slot) {
                                        // Check if class time matches this slot
                                        return $class['start_time'] == $slot['start_time'] && 
                                               $class['end_time'] == $slot['end_time'] &&
                                               $class['category'] == $slot['program_type'];
                                    });
                                    
                                    foreach ($dayClasses as $class):
                                    ?>
                                        <div class="timetable-class">
                                            <div class="class-code"><?php echo htmlspecialchars($class['module_code']); ?></div>
                                            <div class="class-name"><?php echo htmlspecialchars($class['module_name']); ?></div>
                                            <div class="class-details">
                                                <i class="fas fa-map-marker-alt"></i> 
                                                <?php echo htmlspecialchars($class['room_name']); ?>
                                            </div>
                                            <?php if (!empty($class['lecturer_first_name'])): ?>
                                            <div class="class-lecturer">
                                                <i class="fas fa-user"></i> 
                                                <?php echo htmlspecialchars($class['lecturer_first_name'] . ' ' . $class['lecturer_last_name']); ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Timetable Grid - Mobile View (Card-based) -->
    <div class="d-lg-none">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Weekly Schedule
                </h5>
            </div>
            <div class="card-body">
                <div class="weekly-schedule-mobile">
                    <?php foreach ($weekDays as $dayNum => $dayName): ?>
                        <div class="day-schedule-card mb-4">
                            <div class="day-schedule-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-calendar-day me-2"></i>
                                    <?php echo $dayName; ?> - <?php echo date('M j', strtotime($weekStart . " +".($dayNum-1)." days")); ?>
                                </h6>
                            </div>
                            <?php if (!empty($timetableByDay[$dayNum])): ?>
                                <div class="day-schedule-body">
                                    <?php foreach ($timetableByDay[$dayNum] as $class): ?>
                                        <div class="mobile-class-item">
                                            <div class="class-time-badge">
                                                <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                                <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                            </div>
                                            <div class="class-details-mobile">
                                                <div class="class-code-mobile"><?php echo htmlspecialchars($class['module_code']); ?></div>
                                                <div class="class-name-mobile"><?php echo htmlspecialchars($class['module_name']); ?></div>
                                                <div class="class-room-mobile">
                                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($class['room_name']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="day-schedule-body">
                                    <p class="text-muted text-center py-3">No classes scheduled</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Classes -->
    <?php
    $today = date('N'); // 1 = Monday, 7 = Sunday
    $todayClasses = $timetableByDay[$today] ?? [];
    if (!empty($todayClasses)):
    ?>
    <div class="card mt-4 border-warning">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">
                <i class="fas fa-clock me-2"></i>
                Today's Classes (<?php echo date('l, F j'); ?>)
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($todayClasses as $class): ?>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="today-class-card">
                            <div class="class-header">
                                <h6 class="class-title">
                                    <?php echo htmlspecialchars($class['module_code']); ?>
                                </h6>
                                <p class="class-subtitle">
                                    <?php echo htmlspecialchars($class['module_name']); ?>
                                </p>
                            </div>
                            <div class="class-info">
                                <?php if (!empty($class['slot_name'])): ?>
                                <div class="info-item">
                                    <i class="fas fa-calendar-alt text-info"></i>
                                    <span><?php echo htmlspecialchars($class['slot_name']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <i class="fas fa-clock text-success"></i>
                                    <span>
                                        <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt text-primary"></i>
                                    <span><?php echo htmlspecialchars($class['room_name']); ?></span>
                                </div>
                                <?php if (!empty($class['lecturer_first_name'])): ?>
                                    <div class="info-item">
                                        <i class="fas fa-user text-warning"></i>
                                        <span><?php echo htmlspecialchars($class['lecturer_first_name'] . ' ' . $class['lecturer_last_name']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Unscheduled/Special Classes -->
    <?php if (!empty($unscheduledClasses)): ?>
    <div class="card mt-4 border-info">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">
                <i class="fas fa-calendar-star me-2"></i>
                Special / Unscheduled Classes
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($unscheduledClasses as $class): ?>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="special-class-card">
                            <div class="class-header">
                                <h6 class="class-title">
                                    <?php echo htmlspecialchars($class['module_code']); ?>
                                </h6>
                                <p class="class-subtitle">
                                    <?php echo htmlspecialchars($class['module_name']); ?>
                                </p>
                            </div>
                            <div class="class-info">
                                <?php if (!empty($class['slot_name'])): ?>
                                <div class="info-item">
                                    <i class="fas fa-calendar-alt text-info"></i>
                                    <span><?php echo htmlspecialchars($class['slot_name']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($class['schedule_date']) && $class['schedule_date'] !== '0000-00-00'): ?>
                                    <div class="info-item">
                                        <i class="fas fa-calendar-day text-info"></i>
                                        <span><?php echo date('M j, Y', strtotime($class['schedule_date'])); ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($class['start_time']) && $class['start_time'] !== '00:00:00'): ?>
                                    <div class="info-item">
                                        <i class="fas fa-clock text-success"></i>
                                        <span>
                                            <?php echo date('g:i A', strtotime($class['start_time'])); ?> 
                                            <?php if (!empty($class['end_time']) && $class['end_time'] !== '00:00:00'): ?>
                                                - <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt text-primary"></i>
                                    <span><?php echo htmlspecialchars($class['room_name']); ?></span>
                                </div>
                                <?php if (!empty($class['lecturer_first_name'])): ?>
                                    <div class="info-item">
                                        <i class="fas fa-user text-warning"></i>
                                        <span><?php echo htmlspecialchars($class['lecturer_first_name'] . ' ' . $class['lecturer_last_name']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- No Classes Message -->
    <?php if (empty($timetableData)): ?>
    <div class="card mt-4">
        <div class="card-body text-center py-5">
            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No Timetable Available</h5>
            <p class="text-muted">Your class timetable has not been set up yet. Please contact your academic advisor.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.timetable-container {
    padding: 0;
}

.page-header {
    background: linear-gradient(135deg, var(--success-color) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
}

.page-header h2 {
    color: white;
    font-weight: 700;
}

.page-header .text-muted {
    color: rgba(255, 255, 255, 0.9) !important;
}

.timetable-table {
    border-collapse: separate;
    border-spacing: 0;
}

.timetable-table thead th {
    background: var(--dark-color);
    color: white;
    font-weight: 600;
    padding: 1rem;
    border: 1px solid #dee2e6;
}

.time-header {
    background: var(--dark-color) !important;
    color: white !important;
    width: 120px;
}

.day-header {
    min-width: 150px;
}

.day-name {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.day-date {
    font-size: 0.85rem;
    opacity: 0.9;
}

.time-cell {
    background: #f8f9fa;
    color: var(--dark-color);
    font-size: 0.9rem;
    padding: 0.75rem;
    border: 1px solid #dee2e6;
    width: 120px;
}

.schedule-cell {
    vertical-align: top;
    padding: 0.5rem;
    border: 1px solid #dee2e6;
    min-height: 60px;
    background: white;
    position: relative;
}

.timetable-class {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 0.75rem;
    border-radius: 8px;
    margin-bottom: 0.5rem;
    font-size: 0.85rem;
    transition: all 0.3s ease;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.timetable-class:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.class-code {
    font-weight: 700;
    font-size: 0.95rem;
    margin-bottom: 0.25rem;
}

.class-name {
    font-size: 0.8rem;
    opacity: 0.95;
    margin-bottom: 0.5rem;
    line-height: 1.3;
}

.class-details,
.class-time,
.class-lecturer {
    font-size: 0.75rem;
    opacity: 0.9;
    margin-top: 0.25rem;
}

.class-details i,
.class-time i,
.class-lecturer i {
    margin-right: 0.25rem;
}

.today-class-card {
    background: white;
    border: 2px solid var(--yellow-accent);
    border-radius: 12px;
    padding: 1.25rem;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.today-class-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
    border-color: var(--primary-color);
}

.special-class-card {
    background: white;
    border: 2px solid #17a2b8;
    border-radius: 12px;
    padding: 1.25rem;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.special-class-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
    border-color: var(--primary-color);
}

.class-header {
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid #f0f0f0;
}

.class-title {
    color: var(--primary-dark);
    font-weight: 700;
    font-size: 1.1rem;
    margin-bottom: 0.25rem;
}

.class-subtitle {
    color: #6c757d;
    font-size: 0.9rem;
    margin-bottom: 0;
}

.class-info {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: var(--dark-color);
}

.info-item i {
    width: 20px;
    text-align: center;
}

/* Mobile Weekly Schedule Styles */
.weekly-schedule-mobile {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.day-schedule-card {
    background: #f8f9fa;
    border-radius: 10px;
    overflow: hidden;
    border-left: 4px solid var(--primary-color);
}

.day-schedule-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
}

.day-schedule-header h6 {
    color: white;
    font-weight: 600;
}

.day-schedule-body {
    padding: 0.75rem;
}

.mobile-class-item {
    background: white;
    border-radius: 8px;
    padding: 0.75rem;
    margin-bottom: 0.75rem;
    display: flex;
    gap: 0.75rem;
    border-left: 3px solid var(--primary-color);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.mobile-class-item:last-child {
    margin-bottom: 0;
}

.class-time-badge {
    background: var(--primary-color);
    color: white;
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    white-space: nowrap;
    min-width: 90px;
    text-align: center;
}

.class-details-mobile {
    flex: 1;
}

.class-code-mobile {
    font-weight: 700;
    color: var(--primary-dark);
    font-size: 0.95rem;
    margin-bottom: 0.25rem;
}

.class-name-mobile {
    font-size: 0.85rem;
    color: #2c3e50;
    margin-bottom: 0.5rem;
    line-height: 1.3;
}

.class-room-mobile {
    font-size: 0.8rem;
    color: #6c757d;
}

.class-room-mobile i {
    margin-right: 0.25rem;
    color: var(--primary-color);
}

@media (max-width: 768px) {
    .timetable-table {
        font-size: 0.8rem;
    }
    
    .time-cell {
        width: 80px;
        font-size: 0.75rem;
    }
    
    .day-header {
        min-width: 100px;
    }
    
    .timetable-class {
        padding: 0.5rem;
        font-size: 0.75rem;
    }
    
    .class-code {
        font-size: 0.85rem;
    }
    
    .class-name {
        font-size: 0.7rem;
    }
    
    .page-header {
        padding: 1.5rem;
    }
    
    .page-header .btn-group {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .page-header .btn-group .btn {
        font-size: 0.85rem;
        padding: 0.5rem 0.75rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
