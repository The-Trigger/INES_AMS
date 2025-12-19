<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Module Assignments';
$pageSubtitle = 'Manage Lecturer-module and class-module assignments';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$type = $_GET['type'] ?? 'Lecturer';
$assignmentId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'add') {
            if ($type === 'Lecturer') {
                $data = [
                    'lecturer_id' => (int)$_POST['lecturer_id'],
                    'module_id' => (int)$_POST['module_id'],
                    'academic_year' => sanitize($_POST['academic_year']),
                    'semester' => sanitize($_POST['semester']),
                    'status' => 'active',
                    'assigned_date' => date('Y-m-d'),
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($db->insert('lecturer_modules', $data)) {
                    $message = 'Lecturer assignment created successfully';
                    $messageType = 'success';
                    $action = 'list';
                }
            } else {
                $data = [
                    'class_id' => (int)$_POST['class_id'],
                    'module_id' => (int)$_POST['module_id'],
                    'lecturer_id' => (int)$_POST['lecturer_id'],
                    'faculty_id' => (int)$_POST['faculty_id'],
                    'department_id' => (int)$_POST['department_id'],
                    'room_id' => (int)$_POST['room_id'],
                    'program' => sanitize($_POST['program']),
                    'time_slot' => sanitize($_POST['time_slot']),
                    'academic_year' => sanitize($_POST['academic_year']),
                    'semester' => sanitize($_POST['semester']),
                    'start_date' => $_POST['start_date'],
                    'end_date' => $_POST['end_date'],
                    'status' => 'active',
                    'assigned_date' => date('Y-m-d'),
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($db->insert('class_modules', $data)) {
                    // Insert into timetable
                    $timetableData = [
                        'class_id' => (int)$_POST['class_id'],
                        'module_id' => (int)$_POST['module_id'],
                        'lecturer_id' => (int)$_POST['lecturer_id'],
                        'room_id' => (int)$_POST['room_id'],
                        'time_slot' => sanitize($_POST['time_slot']),
                        'start_date' => $_POST['start_date'],
                        'end_date' => $_POST['end_date'],
                        'academic_year' => sanitize($_POST['academic_year']),
                        'semester' => sanitize($_POST['semester']),
                        'status' => 'active',
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                    
                    $db->insert('timetable', $timetableData);
                    
                    $message = 'Class assignment created successfully';
                    $messageType = 'success';
                    $action = 'list';
                }
            }
        } elseif ($action === 'delete' && $assignmentId) {
            $table = $type === 'Lecturer' ? 'lecturer_modules' : 'class_modules';
            if ($db->delete($table, 'id = ?', [$assignmentId])) {
                $message = 'Assignment deleted successfully';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$assignments = [];
$stats = [];
$lecturers = [];
$modules = [];
$classes = [];
$faculties = [];
$departments = [];
$rooms = [];

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' ORDER BY name");
    
    // Lecturers with department_id if exists
    try {
        $lecturers = $db->fetchAll("
            SELECT t.id, CONCAT(t.first_name, ' ', t.last_name) as name, t.badge_id, t.department_id
            FROM lecturers t 
            JOIN users u ON t.user_id = u.id 
            WHERE u.status = 'active' 
            ORDER BY t.first_name, t.last_name
        ");
    } catch (Exception $e) {
        $lecturers = $db->fetchAll("
            SELECT t.id, CONCAT(t.first_name, ' ', t.last_name) as name, t.badge_id
            FROM lecturers t 
            JOIN users u ON t.user_id = u.id 
            WHERE u.status = 'active' 
            ORDER BY t.first_name, t.last_name
        ");
        $lecturers = array_map(function($t) { $t['department_id'] = null; return $t; }, $lecturers);
    }
    
    // Modules with faculty_id, department_id if exists
    try {
        $modules = $db->fetchAll("SELECT id, name, code, faculty_id, department_id FROM modules WHERE status = 'active' ORDER BY name");
    } catch (Exception $e) {
        try {
            $modules = $db->fetchAll("SELECT id, name, code, faculty_id FROM modules WHERE status = 'active' ORDER BY name");
            $modules = array_map(function($m) { $m['department_id'] = null; return $m; }, $modules);
        } catch (Exception $e2) {
            $modules = $db->fetchAll("SELECT id, name, code FROM modules WHERE status = 'active' ORDER BY name");
            $modules = array_map(function($m) { $m['faculty_id'] = null; $m['department_id'] = null; return $m; }, $modules);
        }
    }
    
    // Classes with department_id if exists
    try {
        $classes = $db->fetchAll("SELECT id, name, department_id FROM classes ORDER BY name");
    } catch (Exception $e) {
        $classes = $db->fetchAll("SELECT id, name FROM classes ORDER BY name");
        $classes = array_map(function($c) { $c['department_id'] = null; return $c; }, $classes);
    }
    
    $rooms = $db->fetchAll("SELECT id, name, capacity, type FROM rooms WHERE status = 'active' ORDER BY name");
    
    if ($type === 'Lecturer') {
        $assignments = $db->fetchAll("
            SELECT tm.*, 
                   CONCAT(t.first_name, ' ', t.last_name) as Lecturer_name,
                   t.badge_id,
                   m.name as module_name, m.code as module_code
            FROM lecturer_modules tm
            JOIN lecturers t ON tm.lecturer_id = t.id
            JOIN modules m ON tm.module_id = m.id
            ORDER BY tm.created_at DESC
        ");
        
        $stats = [
            'total' => $db->count('lecturer_modules'),
            'active' => $db->count('lecturer_modules', 'status = ?', ['active']),
            'lecturers' => $db->count('SELECT DISTINCT lecturer_id FROM lecturer_modules'),
            'modules' => $db->count('SELECT DISTINCT module_id FROM lecturer_modules')
        ];
    } else {
        $assignments = $db->fetchAll("
            SELECT cm.*, 
                   c.name as class_name,
                   m.name as module_name, m.code as module_code,
                   CONCAT(t.first_name, ' ', t.last_name) as Lecturer_name
            FROM class_modules cm
            JOIN classes c ON cm.class_id = c.id
            JOIN modules m ON cm.module_id = m.id
            LEFT JOIN lecturers t ON cm.lecturer_id = t.id
            ORDER BY cm.created_at DESC
        ");
        
        $stats = [
            'total' => $db->count('class_modules'),
            'active' => $db->count('class_modules', 'status = ?', ['active']),
            'classes' => $db->count('SELECT DISTINCT class_id FROM class_modules'),
            'modules' => $db->count('SELECT DISTINCT module_id FROM class_modules')
        ];
    }
} catch (Exception $e) {
    $assignments = [];
    $stats = ['total' => 0, 'active' => 0, 'lecturers' => 0, 'classes' => 0, 'modules' => 0];
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Type Selector -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?type=Lecturer" class="btn btn-<?php echo $type === 'Lecturer' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-chalkboard-Lecturer"></i> Lecturer Assignments
            </a>
            <a href="?type=class" class="btn btn-<?php echo $type === 'class' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-users"></i> Class Assignments
            </a>
        </div>
    </div>
</div>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-tasks"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Assignments</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['active']); ?></div>
            <div class="stats-card-label">Active</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-<?php echo $type === 'Lecturer' ? 'chalkboard-Lecturer' : 'users'; ?>"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats[$type === 'Lecturer' ? 'lecturers' : 'classes']); ?></div>
            <div class="stats-card-label"><?php echo ucfirst($type === 'Lecturer' ? 'Lecturers' : 'Classes'); ?></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-book"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['modules']); ?></div>
            <div class="stats-card-label">Modules</div>
        </div>
    </div>
</div>

<!-- Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-tasks text-primary"></i> 
            <?php echo ucfirst($type); ?> Module Assignments
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" id="filterSemester" style="width: 150px;">
                <option value="">All Semesters</option>
                <option value="1">Semester 1</option>
                <option value="2">Semester 2</option>
            </select>
            <select class="form-control" id="filterYear" style="width: 150px;">
                <option value="">All Years</option>
                <option value="2024-2025">2024-2025</option>
                <option value="2023-2024">2023-2024</option>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search..." style="width: 300px;">
            <a href="?action=add&type=<?php echo $type; ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Assignment
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="assignmentsTable">
                <thead>
                    <tr>
                        <?php if ($type === 'Lecturer'): ?>
                            <th>Lecturer</th>
                            <th>Module</th>
                        <?php else: ?>
                            <th>Class</th>
                            <th>Module</th>
                            <th>Lecturer</th>
                        <?php endif; ?>
                        <th>Academic Period</th>
                        <th>Status</th>
                        <th>Assigned Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                    <tr data-semester="<?php echo $assignment['semester']; ?>" data-year="<?php echo $assignment['academic_year']; ?>">
                        <?php if ($type === 'Lecturer'): ?>
                            <td>
                                <h6 class="mb-1"><?php echo htmlspecialchars($assignment['Lecturer_name']); ?></h6>
                                <small class="text-muted">ID: <?php echo htmlspecialchars($assignment['badge_id']); ?></small>
                            </td>
                            <td>
                                <h6 class="mb-1"><?php echo htmlspecialchars($assignment['module_name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($assignment['module_code']); ?></small>
                            </td>
                        <?php else: ?>
                            <td>
                                <h6 class="mb-1"><?php echo htmlspecialchars($assignment['class_name']); ?></h6>
                            </td>
                            <td>
                                <h6 class="mb-1"><?php echo htmlspecialchars($assignment['module_name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($assignment['module_code']); ?></small>
                            </td>
                            <td>
                                <?php if ($assignment['Lecturer_name']): ?>
                                    <span class="text-primary"><?php echo htmlspecialchars($assignment['Lecturer_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td>
                            <span class="badge badge-info"><?php echo htmlspecialchars($assignment['academic_year']); ?></span><br>
                            <span class="badge badge-secondary">Semester <?php echo $assignment['semester']; ?></span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $assignment['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($assignment['status']); ?>
                            </span>
                        </td>
                        <td>
                            <small><?php echo date('M j, Y', strtotime($assignment['assigned_date'])); ?></small>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=edit&id=<?php echo $assignment['id']; ?>&type=<?php echo $type; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteAssignment(<?php echo $assignment['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Add Assignment Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-plus text-primary"></i> 
            Add New <?php echo ucfirst($type); ?> Assignment
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" id="assignmentForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" id="facultySelect" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>">
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" name="department_id" id="departmentSelect" required>
                            <option value="">Select Department</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" id="classSelect" required>
                            <option value="">Select Class</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Module *</label>
                        <select class="form-control" name="module_id" id="moduleSelect" required>
                            <option value="">Select Module</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Lecturer *</label>
                        <select class="form-control" name="lecturer_id" id="lecturerSelect" required>
                            <option value="">Select Lecturer</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Program *</label>
                        <select class="form-control" name="program" id="programSelect" required>
                            <option value="">Select Program</option>
                            <option value="day">Day</option>
                            <option value="evening">Evening</option>
                            <option value="weekend">Weekend</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Time Slot *</label>
                        <select class="form-control" name="time_slot" id="timeSlotSelect" required>
                            <option value="">Select Time Slot</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Room *</label>
                        <select class="form-control" name="room_id" id="roomSelect" required>
                            <option value="">Select Room</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select class="form-control" name="academic_year" required>
                            <option value="">Select Academic Year</option>
                            <option value="2024-2025" selected>2024-2025</option>
                            <option value="2023-2024">2023-2024</option>
                            <option value="2025-2026">2025-2026</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-control" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Start Date *</label>
                        <input type="date" class="form-control" name="start_date" id="startDate" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">End Date *</label>
                        <input type="date" class="form-control" name="end_date" id="endDate" required>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list&type=<?php echo $type; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Assignment
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$departmentsJson = json_encode($departments);
$classesJson = json_encode($classes);
$modulesJson = json_encode($modules);
$lecturersJson = json_encode($lecturers);
$roomsJson = json_encode($rooms);

$inlineJS = "
// Pre-loaded data
const allDepartments = " . $departmentsJson . ";
const allClasses = " . $classesJson . ";
const allModules = " . $modulesJson . ";
const allLecturers = " . $lecturersJson . ";
const allRooms = " . $roomsJson . ";

// DOM elements
const facultySelect = document.getElementById('facultySelect');
const departmentSelect = document.getElementById('departmentSelect');
const classSelect = document.getElementById('classSelect');
const moduleSelect = document.getElementById('moduleSelect');
const LecturerSelect = document.getElementById('LecturerSelect');
const programSelect = document.getElementById('programSelect');
const timeSlotSelect = document.getElementById('timeSlotSelect');
const roomSelect = document.getElementById('roomSelect');
const startDateInput = document.getElementById('startDate');
const endDateInput = document.getElementById('endDate');

document.addEventListener('DOMContentLoaded', function() {
    if (facultySelect) {
        facultySelect.addEventListener('change', function() {
            loadDepartments(this.value);
        });
    }
    
    if (departmentSelect) {
        departmentSelect.addEventListener('change', function() {
            loadClasses(this.value);
            loadLecturers(this.value);
        });
    }
    
    if (classSelect) {
        classSelect.addEventListener('change', function() {
            loadModules(this.value);
        });
    }
    
    if (programSelect) {
        programSelect.addEventListener('change', function() {
            loadTimeSlots(this.value);
        });
    }
    
    if (timeSlotSelect || startDateInput || endDateInput) {
        [timeSlotSelect, startDateInput, endDateInput].forEach(el => {
            if (el) el.addEventListener('change', loadAvailableRooms);
        });
    }
});

function loadDepartments(facultyId) {
    if (!facultyId || !departmentSelect) return;
    
    departmentSelect.innerHTML = '<option value=\"\">Select Department</option>';
    
    const filtered = allDepartments.filter(d => d.faculty_id == facultyId);
    filtered.forEach(dept => {
        const option = document.createElement('option');
        option.value = dept.id;
        option.textContent = dept.name;
        departmentSelect.appendChild(option);
    });
    
    // Reset dependent selects
    classSelect.innerHTML = '<option value=\"\">Select Class</option>';
    LecturerSelect.innerHTML = '<option value=\"\">Select Lecturer</option>';
    moduleSelect.innerHTML = '<option value=\"\">Select Module</option>';
}

function loadClasses(departmentId) {
    if (!classSelect) return;
    
    classSelect.innerHTML = '<option value=\"\">Select Class</option>';
    
    let filtered = allClasses;
    if (departmentId) {
        filtered = allClasses.filter(c => !c.department_id || c.department_id == departmentId);
        // If no classes match the department, show all classes
        if (filtered.length === 0) {
            filtered = allClasses;
        }
    }
    
    filtered.forEach(cls => {
        const option = document.createElement('option');
        option.value = cls.id;
        option.textContent = cls.name;
        classSelect.appendChild(option);
    });
    
    moduleSelect.innerHTML = '<option value=\"\">Select Module</option>';
}

function loadModules(classId) {
    if (!classId || !moduleSelect) return;
    
    // For now, load all modules, or filter by class department if needed
    moduleSelect.innerHTML = '<option value=\"\">Select Module</option>';
    
    allModules.forEach(mod => {
        const option = document.createElement('option');
        option.value = mod.id;
        option.textContent = mod.name + ' (' + mod.code + ')';
        moduleSelect.appendChild(option);
    });
}

function loadLecturers(departmentId) {
    if (!LecturerSelect) return;
    
    LecturerSelect.innerHTML = '<option value=\"\">Select Lecturer</option>';
    
    let filtered = allLecturers;
    if (departmentId) {
        filtered = allLecturers.filter(t => !t.department_id || t.department_id == departmentId);
        // If no lecturers match the department, show all lecturers
        if (filtered.length === 0) {
            filtered = allLecturers;
        }
    }
    
    filtered.forEach(Lecturer => {
        const option = document.createElement('option');
        option.value = Lecturer.id;
        option.textContent = Lecturer.name + ' (' + Lecturer.badge_id + ')';
        LecturerSelect.appendChild(option);
    });
}

function loadTimeSlots(program) {
    if (!program || !timeSlotSelect) return;
    
    timeSlotSelect.innerHTML = '<option value=\"\">Select Time Slot</option>';
    
    if (program === 'day') {
        addTimeSlotOption('8:00 - 13:00', '8:00-13:00');
        addTimeSlotOption('12:00 - 17:00', '12:00-17:00');
    } else if (program === 'evening') {
        addTimeSlotOption('17:30 - 22:00', '17:30-22:00');
    } else if (program === 'weekend') {
        addTimeSlotOption('8:00 - 12:00', '8:00-12:00');
        addTimeSlotOption('14:00 - 18:00', '14:00-18:00');
    }
}

function addTimeSlotOption(text, value) {
    const option = document.createElement('option');
    option.value = value;
    option.textContent = text;
    timeSlotSelect.appendChild(option);
}

function loadAvailableRooms() {
    const timeSlot = timeSlotSelect.value;
    const startDate = startDateInput.value;
    const endDate = endDateInput.value;
    
    if (!timeSlot || !startDate || !endDate || !roomSelect) return;
    
    fetch('api/get_available_rooms.php?time_slot=' + encodeURIComponent(timeSlot) + '&start_date=' + startDate + '&end_date=' + endDate)
        .then(response => response.json())
        .then(data => {
            roomSelect.innerHTML = '<option value=\"\">Select Room</option>';
            if (data.success && data.rooms) {
                data.rooms.forEach(room => {
                    const option = document.createElement('option');
                    option.value = room.id;
                    option.textContent = room.name + ' (' + room.capacity + ' seats, ' + room.type + ')';
                    roomSelect.appendChild(option);
                });
            }
        })
        .catch(error => console.error('Error loading rooms:', error));
}
";

require_once 'includes/footer.php';
?>
