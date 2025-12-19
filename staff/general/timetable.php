<?php
$pageTitle = 'Timetable';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Timetable', 'url' => 'timetable.php']
];
require_once '../includes/header.php';

$db = new Database();
$scope = getStaffScope();
$roleKey = strtolower($currentUser['role'] ?? '');
$lecturerRoles = ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'];
$isLecturer = in_array($roleKey, $lecturerRoles, true);
$isDeptHead = ($roleKey === 'department_head');
$isFacultyHead = in_array($roleKey, ['faculty_head', 'dean', 'faculty_secretary'], true);

$classes = [];
$departments = [];
$selectedDepartmentId = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : 0;
$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$selectedModuleId = isset($_GET['module_id']) ? (int)$_GET['module_id'] : 0;
$modules = [];
$timetableData = [];
$weekDays = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

if ($isLecturer) {
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();

    $classes = $lecturerSecurity->getAssignedClasses(true);
    if (!$selectedClassId && !empty($classes)) {
        $selectedClassId = (int)$classes[0]['id'];
    }

    if ($selectedClassId && !$lecturerSecurity->canAccess('class', $selectedClassId)) {
        $selectedClassId = 0;
        $selectedModuleId = 0;
    }

    if ($selectedClassId) {
        $modules = $lecturerSecurity->getModulesForClass($selectedClassId, true);
        $moduleIds = array_map(function($module) {
            return (int)$module['id'];
        }, $modules);

        if ($selectedModuleId && !in_array($selectedModuleId, $moduleIds, true)) {
            $selectedModuleId = 0;
        }

        $filters = [$selectedClassId];
        $moduleClause = '';
        if (!empty($moduleIds)) {
            $placeholders = implode(',', array_fill(0, count($moduleIds), '?'));
            $moduleClause = " AND t.module_id IN ({$placeholders})";
            $filters = array_merge($filters, $moduleIds);
        }

        if ($selectedModuleId) {
            $moduleClause = " AND t.module_id = ?";
            $filters = [$selectedClassId, $selectedModuleId];
        }

        try {
            $timetableData = $db->fetchAll(
                "SELECT 
                    t.*, 
                    COALESCE(m.name, 'Unknown Module') as module_name,
                    COALESCE(m.code, 'N/A') as module_code,
                    COALESCE(r.name, 'TBA') as room_name,
                    COALESCE(r.location, '') as room_location
                 FROM timetables t
                 LEFT JOIN modules m ON m.id = t.module_id
                 LEFT JOIN rooms r ON r.id = t.room_id
                 WHERE t.class_id = ? AND t.status = 'active'
                 {$moduleClause}
                 ORDER BY t.day_of_week, t.start_time",
                $filters
            );
        } catch (Exception $e) {
            // Fallback to legacy timetable table if new table unavailable
            try {
                $filters = [$selectedClassId];
                if (!empty($moduleIds)) {
                    $placeholders = implode(',', array_fill(0, count($moduleIds), '?'));
                    $moduleClause = " AND t.module_id IN ({$placeholders})";
                    $filters = array_merge($filters, $moduleIds);
                }
                if ($selectedModuleId) {
                    $moduleClause = " AND t.module_id = ?";
                    $filters = [$selectedClassId, $selectedModuleId];
                }

                $timetableData = $db->fetchAll(
                    "SELECT
                        t.*,
                        COALESCE(m.name, 'Unknown Module') as module_name,
                        COALESCE(m.code, 'N/A') as module_code,
                        COALESCE(r.name, 'TBA') as room_name,
                        COALESCE(r.location, '') as room_location
                     FROM timetable t
                     LEFT JOIN modules m ON m.id = t.module_id
                     LEFT JOIN rooms r ON r.id = t.room_id
                     WHERE t.class_id = ?
                     {$moduleClause}
                     ORDER BY t.day_of_week, t.start_time",
                    $filters
                );
            } catch (Exception $fallbackException) {
                $timetableData = [];
            }
        }
    }
} elseif ($isFacultyHead) {
    // Faculty Head: View timetables for each department in faculty
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();

    $facultyId = $facultySecurity->getFacultyId();
    $departments = $facultySecurity->getAssignedDepartments(true);

    // Auto-select first department if none selected
    if (!$selectedDepartmentId && !empty($departments)) {
        $selectedDepartmentId = (int)$departments[0]['id'];
    }

    // Validate department access
    if ($selectedDepartmentId && !$facultySecurity->canAccessDepartment($selectedDepartmentId)) {
        $selectedDepartmentId = 0;
    }

    // Load classes for selected department
    if ($selectedDepartmentId) {
        $classes = $db->fetchAll("
            SELECT id, name, code
            FROM classes
            WHERE department_id = ?
            ORDER BY name
        ", [$selectedDepartmentId]);

        if (!$selectedClassId && !empty($classes)) {
            $selectedClassId = (int)$classes[0]['id'];
        }

        if ($selectedClassId) {
            // Get modules for selected class
            $modules = $db->fetchAll("
                SELECT m.id, m.name, m.code
                FROM modules m
                WHERE m.class_id = ?
                ORDER BY m.name
            ", [$selectedClassId]);

            $moduleIds = array_map(function($module) {
                return (int)$module['id'];
            }, $modules);

            if ($selectedModuleId && !in_array($selectedModuleId, $moduleIds, true)) {
                $selectedModuleId = 0;
            }

            $filters = [$selectedClassId];
            $moduleClause = '';
            if ($selectedModuleId) {
                $moduleClause = " AND t.module_id = ?";
                $filters = [$selectedClassId, $selectedModuleId];
            }

            try {
                $timetableData = $db->fetchAll("
                    SELECT
                        t.*,
                        COALESCE(m.name, 'Unknown Module') as module_name,
                        COALESCE(m.code, 'N/A') as module_code,
                        COALESCE(r.name, 'TBA') as room_name,
                        COALESCE(r.location, '') as room_location,
                        CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                     FROM timetables t
                     LEFT JOIN modules m ON m.id = t.module_id
                     LEFT JOIN rooms r ON r.id = t.room_id
                     LEFT JOIN lecturers l ON t.lecturer_id = l.id
                     LEFT JOIN users u ON l.user_id = u.id
                     WHERE t.class_id = ? AND t.status = 'active'
                     {$moduleClause}
                     ORDER BY t.day_of_week, t.start_time
                ", $filters);
            } catch (Exception $e) {
                // Fallback to legacy timetable table
                try {
                    $filters = [$selectedClassId];
                    if ($selectedModuleId) {
                        $moduleClause = " AND t.module_id = ?";
                        $filters = [$selectedClassId, $selectedModuleId];
                    } else {
                        $moduleClause = '';
                    }

                    $timetableData = $db->fetchAll("
                        SELECT
                            t.*,
                            COALESCE(m.name, 'Unknown Module') as module_name,
                            COALESCE(m.code, 'N/A') as module_code,
                            COALESCE(r.name, 'TBA') as room_name,
                            COALESCE(r.location, '') as room_location,
                            CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                         FROM timetable t
                         LEFT JOIN modules m ON m.id = t.module_id
                         LEFT JOIN rooms r ON r.id = t.room_id
                         LEFT JOIN users u ON u.id = m.assigned_lecturer_id
                         WHERE t.class_id = ?
                         {$moduleClause}
                         ORDER BY t.day_of_week, t.start_time
                    ", $filters);
                } catch (Exception $fallbackException) {
                    $timetableData = [];
                }
            }
        }
    }
} elseif ($isDeptHead && $scope['type'] === 'department') {
    // HoD: Load all classes in their department
    $classes = $db->fetchAll("
        SELECT id, name, code
        FROM classes
        WHERE department_id = ?
        ORDER BY name
    ", [$scope['id']]);
    
    if (!$selectedClassId && !empty($classes)) {
        $selectedClassId = (int)$classes[0]['id'];
    }
    
    if ($selectedClassId) {
        // Get modules for selected class
        $modules = $db->fetchAll("
            SELECT m.id, m.name, m.code
            FROM modules m
            WHERE m.class_id = ?
            ORDER BY m.name
        ", [$selectedClassId]);
        
        $moduleIds = array_map(function($module) {
            return (int)$module['id'];
        }, $modules);
        
        if ($selectedModuleId && !in_array($selectedModuleId, $moduleIds, true)) {
            $selectedModuleId = 0;
        }
        
        $filters = [$selectedClassId];
        $moduleClause = '';
        if ($selectedModuleId) {
            $moduleClause = " AND t.module_id = ?";
            $filters = [$selectedClassId, $selectedModuleId];
        }
        
        try {
            $timetableData = $db->fetchAll("
                SELECT
                    t.*,
                    COALESCE(m.name, 'Unknown Module') as module_name,
                    COALESCE(m.code, 'N/A') as module_code,
                    COALESCE(r.name, 'TBA') as room_name,
                    COALESCE(r.location, '') as room_location,
                    CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                 FROM timetables t
                 LEFT JOIN modules m ON m.id = t.module_id
                 LEFT JOIN rooms r ON r.id = t.room_id
                 LEFT JOIN lecturers l ON t.lecturer_id = l.id
                 LEFT JOIN users u ON l.user_id = u.id
                 WHERE t.class_id = ? AND t.status = 'active'
                 {$moduleClause}
                 ORDER BY t.day_of_week, t.start_time
            ", $filters);
        } catch (Exception $e) {
            // Fallback to legacy timetable table
            try {
                $filters = [$selectedClassId];
                if ($selectedModuleId) {
                    $moduleClause = " AND t.module_id = ?";
                    $filters = [$selectedClassId, $selectedModuleId];
                } else {
                    $moduleClause = '';
                }

                $timetableData = $db->fetchAll("
                    SELECT
                        t.*,
                        COALESCE(m.name, 'Unknown Module') as module_name,
                        COALESCE(m.code, 'N/A') as module_code,
                        COALESCE(r.name, 'TBA') as room_name,
                        COALESCE(r.location, '') as room_location,
                        CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                     FROM timetable t
                     LEFT JOIN modules m ON m.id = t.module_id
                     LEFT JOIN rooms r ON r.id = t.room_id
                     LEFT JOIN users u ON u.id = m.assigned_lecturer_id
                     WHERE t.class_id = ?
                     {$moduleClause}
                     ORDER BY t.day_of_week, t.start_time
                ", $filters);
            } catch (Exception $fallbackException) {
                $timetableData = [];
            }
        }
    }
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-calendar-alt"></i> Timetable</h3>
    </div>
    <div class="card-content">
        <?php if ($isFacultyHead): ?>
            <?php if (empty($departments)): ?>
                <div class="empty-state">
                    <i class="fas fa-building"></i>
                    <p>No departments found in your faculty.</p>
                </div>
            <?php else: ?>
                <div class="border rounded p-3 mb-3 bg-light">
                    <form class="row g-3 align-items-end" method="get">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-primary">Department</label>
                            <select name="dept_id" class="form-select" onchange="this.form.submit()">
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo (int)$dept['id']; ?>" <?php echo $selectedDepartmentId === (int)$dept['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-primary">Class</label>
                            <select name="class_id" class="form-select" onchange="this.form.submit()">
                                <?php if (empty($classes)): ?>
                                    <option value="">No classes</option>
                                <?php else: ?>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo (int)$class['id']; ?>" <?php echo $selectedClassId === (int)$class['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['name'] ?? ('Class #' . $class['id'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-primary">Module</label>
                            <select name="module_id" class="form-select" onchange="this.form.submit()">
                                <option value="">All Modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo (int)$module['id']; ?>" <?php echo $selectedModuleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(($module['code'] ?? 'MOD') . ' • ' . ($module['name'] ?? 'Module')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <div class="alert alert-info mb-0 py-2">
                                <i class="fas fa-info-circle me-2"></i>
                                Faculty-wide timetable view
                            </div>
                        </div>
                    </form>
                </div>
        <?php endif; ?>
        <?php elseif ($isLecturer): ?>
            <?php if (empty($classes)): ?>
                <div class="empty-state">
                    <i class="fas fa-school"></i>
                    <p>No classes have been assigned to you yet.</p>
                </div>
            <?php else: ?>
                <div class="border rounded p-3 mb-3 bg-light">
                    <form class="row g-3 align-items-end" method="get">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-success">Class</label>
                            <select name="class_id" class="form-select" onchange="this.form.submit()">
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo (int)$class['id']; ?>" <?php echo $selectedClassId === (int)$class['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['name'] ?? ('Class #' . $class['id'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-success">Module</label>
                            <select name="module_id" class="form-select" onchange="this.form.submit()">
                                <option value="">All Modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo (int)$module['id']; ?>" <?php echo $selectedModuleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(($module['code'] ?? 'MOD') . ' • ' . ($module['name'] ?? 'Module')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="alert alert-success mb-0 py-2">
                                <i class="fas fa-info-circle me-2"></i>
                                Showing sessions for your assigned modules only.
                            </div>
                        </div>
                    </form>
                </div>

                <?php
                $timetableByDay = [];
                foreach ($weekDays as $dayNum => $dayName) {
                    $timetableByDay[$dayNum] = array_filter($timetableData, function ($item) use ($dayNum) {
                        return (int)$item['day_of_week'] === $dayNum;
                    });
                }
                ?>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-week me-2"></i>Weekly Schedule</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive timetable-table-wrapper">
                            <table class="table table-bordered mb-0 timetable-table">
                                <thead>
                                    <tr>
                                        <th class="time-header">Time</th>
                                        <?php foreach ($weekDays as $dayNum => $dayName): ?>
                                            <th class="day-header text-center">
                                                <?php echo $dayName; ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $timeSlots = [];
                                    for ($hour = 8; $hour <= 18; $hour++) {
                                        $timeSlots[] = sprintf('%02d:00', $hour);
                                    }
                                    foreach ($timeSlots as $timeSlot):
                                    ?>
                                        <tr>
                                            <td class="time-cell fw-semibold text-center align-middle">
                                                <?php echo date('g:i A', strtotime($timeSlot)); ?>
                                            </td>
                                            <?php foreach ($weekDays as $dayNum => $dayName): ?>
                                                <td class="schedule-cell">
                                                    <?php
                                                    $dayClasses = array_filter($timetableByDay[$dayNum], function ($session) use ($timeSlot) {
                                                        $start = date('H:i', strtotime($session['start_time']));
                                                        $end = date('H:i', strtotime($session['end_time']));
                                                        return $timeSlot >= $start && $timeSlot < $end;
                                                    });
                                                    foreach ($dayClasses as $session):
                                                    ?>
                                                        <div class="schedule-card">
                                                            <div class="module-code"><?php echo htmlspecialchars($session['module_code']); ?></div>
                                                            <div class="module-name"><?php echo htmlspecialchars($session['module_name']); ?></div>
                                                            <div class="module-meta">
                                                                <span><i class="fas fa-clock me-1"></i><?php echo date('g:i A', strtotime($session['start_time'])) . ' - ' . date('g:i A', strtotime($session['end_time'])); ?></span><br>
                                                                <span><i class="fas fa-location-dot me-1"></i><?php echo htmlspecialchars($session['room_name']); ?></span>
                                                            </div>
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

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-list-ul me-2 text-success"></i>Upcoming Sessions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($timetableData)): ?>
                            <p class="text-muted mb-0">No timetable entries available for the selected filters.</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($timetableData as $session): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($session['module_name']); ?></div>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar-day me-1"></i><?php echo $weekDays[(int)$session['day_of_week']] ?? 'Day'; ?> • 
                                                <i class="fas fa-clock me-1"></i><?php echo date('g:i A', strtotime($session['start_time'])) . ' - ' . date('g:i A', strtotime($session['end_time'])); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-location-dot me-1 text-success"></i><?php echo htmlspecialchars($session['room_name']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($isDeptHead && $scope['type'] === 'department'): ?>
            <?php if (empty($classes)): ?>
                <div class="empty-state">
                    <i class="fas fa-school"></i>
                    <p>No classes found in your department.</p>
                </div>
            <?php else: ?>
                <div class="border rounded p-3 mb-3 bg-light">
                    <form class="row g-3 align-items-end" method="get">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-primary">Class</label>
                            <select name="class_id" class="form-select" onchange="this.form.submit()">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo (int)$class['id']; ?>" <?php echo $selectedClassId === (int)$class['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['name'] ?? ('Class #' . $class['id'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-primary">Module</label>
                            <select name="module_id" class="form-select" onchange="this.form.submit()">
                                <option value="">All Modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo (int)$module['id']; ?>" <?php echo $selectedModuleId === (int)$module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(($module['code'] ?? 'MOD') . ' • ' . ($module['name'] ?? 'Module')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="alert alert-primary mb-0 py-2">
                                <i class="fas fa-info-circle me-2"></i>
                                Showing timetable for department classes.
                            </div>
                        </div>
                    </form>
                </div>

                <?php
                $timetableByDay = [];
                foreach ($weekDays as $dayNum => $dayName) {
                    $timetableByDay[$dayNum] = array_filter($timetableData, function ($item) use ($dayNum) {
                        return (int)$item['day_of_week'] === $dayNum;
                    });
                }
                ?>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-week me-2"></i>Department Timetable</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive timetable-table-wrapper">
                            <table class="table table-bordered mb-0 timetable-table">
                                <thead>
                                    <tr>
                                        <th class="time-header">Time</th>
                                        <?php foreach ($weekDays as $dayNum => $dayName): ?>
                                            <th class="day-header text-center">
                                                <?php echo $dayName; ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $timeSlots = [];
                                    for ($hour = 8; $hour <= 18; $hour++) {
                                        $timeSlots[] = sprintf('%02d:00', $hour);
                                    }
                                    foreach ($timeSlots as $timeSlot):
                                    ?>
                                        <tr>
                                            <td class="time-cell fw-semibold text-center align-middle">
                                                <?php echo date('g:i A', strtotime($timeSlot)); ?>
                                            </td>
                                            <?php foreach ($weekDays as $dayNum => $dayName): ?>
                                                <td class="schedule-cell">
                                                    <?php
                                                    $dayClasses = array_filter($timetableByDay[$dayNum], function ($session) use ($timeSlot) {
                                                        $start = date('H:i', strtotime($session['start_time']));
                                                        $end = date('H:i', strtotime($session['end_time']));
                                                        return $timeSlot >= $start && $timeSlot < $end;
                                                    });
                                                    foreach ($dayClasses as $session):
                                                    ?>
                                                        <div class="schedule-card">
                                                            <div class="module-code"><?php echo htmlspecialchars($session['module_code']); ?></div>
                                                            <div class="module-name"><?php echo htmlspecialchars($session['module_name']); ?></div>
                                                            <div class="module-meta">
                                                                <span><i class="fas fa-clock me-1"></i><?php echo date('g:i A', strtotime($session['start_time'])) . ' - ' . date('g:i A', strtotime($session['end_time'])); ?></span><br>
                                                                <span><i class="fas fa-location-dot me-1"></i><?php echo htmlspecialchars($session['room_name']); ?></span>
                                                                <?php if (!empty($session['lecturer_name'])): ?>
                                                                    <br><span><i class="fas fa-chalkboard-teacher me-1"></i><?php echo htmlspecialchars($session['lecturer_name']); ?></span>
                                                                <?php endif; ?>
                                                            </div>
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

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-list-ul me-2 text-primary"></i>All Sessions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($timetableData)): ?>
                            <p class="text-muted mb-0">No timetable entries available for the selected filters.</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($timetableData as $session): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($session['module_name']); ?></div>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar-day me-1"></i><?php echo $weekDays[(int)$session['day_of_week']] ?? 'Day'; ?> • 
                                                <i class="fas fa-clock me-1"></i><?php echo date('g:i A', strtotime($session['start_time'])) . ' - ' . date('g:i A', strtotime($session['end_time'])); ?>
                                                <?php if (!empty($session['lecturer_name'])): ?>
                                                    • <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($session['lecturer_name']); ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-location-dot me-1 text-primary"></i><?php echo htmlspecialchars($session['room_name']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-calendar"></i>
                <p>Timetable view coming soon.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php if ($isLecturer || ($isDeptHead && $scope['type'] === 'department')): ?>
<style>
.timetable-table-wrapper {
    min-width: 720px;
}
.timetable-table .time-header {
    width: 120px;
    background: #f8f9fa;
}
.timetable-table .day-header {
    background: #f1f8f4;
    font-weight: 600;
}
.timetable-table .time-cell {
    background: #f8f9fa;
}
.schedule-cell {
    min-width: 150px;
    height: 120px;
    padding: 0.5rem;
}
.schedule-card {
    background: #e9f7ef;
    border: 1px solid #c8e6c9;
    border-radius: 8px;
    padding: 0.5rem;
    margin-bottom: 0.5rem;
    font-size: 0.85rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.schedule-card:last-child {
    margin-bottom: 0;
}
.schedule-card .module-code {
    font-weight: 700;
    color: #2e7d32;
    text-transform: uppercase;
}
.schedule-card .module-name {
    font-weight: 600;
    margin-bottom: 0.25rem;
}
.schedule-card .module-meta {
    font-size: 0.75rem;
    color: #4b5563;
}
</style>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
