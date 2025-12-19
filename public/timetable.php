<?php
define('PUBLIC_ACCESS', true);
$pageTitle = 'Timetable';
$pageDescription = 'View class schedules and timetables';

require_once 'includes/header.php';

// Get filters
$facultyFilter = $_GET['faculty'] ?? '';
$departmentFilter = $_GET['department'] ?? '';
$classFilter = $_GET['class'] ?? '';
$dayFilter = $_GET['day'] ?? '';
$dateFilter = $_GET['date'] ?? '';

// Initialize date variable
$selectedDate = null;
if ($dateFilter) {
    try {
        $selectedDate = new DateTime($dateFilter);
    } catch (Exception $e) {
        $selectedDate = null;
        $dateFilter = '';
    }
}

// Get faculties for filter
$faculties = $db->fetchAll("SELECT * FROM faculties WHERE status = 'active' ORDER BY name");

// Get departments for filter
$departments = [];
if ($facultyFilter) {
    $departments = $db->fetchAll("SELECT * FROM departments WHERE faculty_id = ? AND status = 'active' ORDER BY name", [$facultyFilter]);
} else {
    $departments = $db->fetchAll("SELECT d.*, f.name as faculty_name FROM departments d JOIN faculties f ON d.faculty_id = f.id WHERE d.status = 'active' ORDER BY f.name, d.name");
}

// Get classes for filter
$classes = [];
if ($departmentFilter) {
    $classes = $db->fetchAll("SELECT * FROM classes WHERE department_id = ? AND status = 'active' ORDER BY name", [$departmentFilter]);
} else {
    $classes = $db->fetchAll("SELECT c.*, d.name as department_name, f.name as faculty_name FROM classes c JOIN departments d ON c.department_id = d.id JOIN faculties f ON d.faculty_id = f.id WHERE c.status = 'active' ORDER BY f.name, d.name, c.name");
}

// Build timetable query
$whereConditions = [];
$params = [];

if ($facultyFilter) {
    $whereConditions[] = 'f.id = ?';
    $params[] = $facultyFilter;
}

if ($departmentFilter) {
    $whereConditions[] = 'd.id = ?';
    $params[] = $departmentFilter;
}

if ($classFilter) {
    $whereConditions[] = 'c.id = ?';
    $params[] = $classFilter;
}

if ($dayFilter) {
    $whereConditions[] = 'ma.day_of_week = ?';
    $params[] = strtolower($dayFilter);
}

// Add date filter if specified
if ($dateFilter) {
    // Convert date to day of week for comparison
    $dateObj = new DateTime($dateFilter);
    $dayOfWeek = strtolower($dateObj->format('l'));
    $whereConditions[] = 'ma.day_of_week = ?';
    $params[] = $dayOfWeek;
    
    // Also filter by academic year/semester if date ranges exist
    $dateYear = $dateObj->format('Y');
    $dateMonth = $dateObj->format('n');
    
    // Determine academic year and semester based on date
    if ($dateMonth >= 9 && $dateMonth <= 12) {
        // September to December: Academic Year Y/Y+1, Semester 1
        $academicYear = $dateYear . '/' . ($dateYear + 1);
        $semester = 1;
    } elseif ($dateMonth >= 1 && $dateMonth <= 6) {
        // January to June: Academic Year Y-1/Y, Semester 2
        $academicYear = ($dateYear - 1) . '/' . $dateYear;
        $semester = 2;
    } else {
        // July to August: Academic Year Y-1/Y, Semester 2
        $academicYear = ($dateYear - 1) . '/' . $dateYear;
        $semester = 2;
    }
    
    $whereConditions[] = 'ma.academic_year = ?';
    $params[] = $academicYear;
    $whereConditions[] = 'ma.semester = ?';
    $params[] = $semester;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get timetable data
$timetable = $db->fetchAll("
    SELECT ma.*,
           m.name as module_name, m.code as module_code,
           c.name as class_name, c.code as class_code,
           d.name as department_name,
           f.name as faculty_name,
           r.name as room_name, r.number as room_number,
           u.first_name, u.last_name,
           ma.day_of_week, ma.start_time, ma.end_time
    FROM module_assignments ma
    JOIN modules m ON ma.module_id = m.id
    JOIN classes c ON ma.class_id = c.id
    JOIN departments d ON c.department_id = d.id
    JOIN faculties f ON d.faculty_id = f.id
    JOIN rooms r ON ma.room_id = r.id
    JOIN lecturers t ON ma.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    {$whereClause}
    AND ma.status = 'active'
    ORDER BY f.name, d.name, c.name, ma.start_time
", $params);

// Organize timetable by days
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
$organizedTimetable = [];

foreach ($timetable as $entry) {
    $day = $entry['day_of_week'];
    if (!isset($organizedTimetable[$day])) {
        $organizedTimetable[$day] = [];
    }
    $organizedTimetable[$day][] = $entry;
}

// If a date is selected, show only that day's schedule
$displayedDays = $selectedDayOfWeek ? [$selectedDayOfWeek] : $days;

?>

<!-- Additional CSS for timetable page -->
<style>
    .timetable-filters {
        background: var(--white);
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        margin-bottom: 2rem;
    }
    
    .filter-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .filter-group {
        display: flex;
        flex-direction: column;
    }
    
    .filter-group label {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--dark-gray);
    }
    
    .filter-group select {
        padding: 0.75rem;
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius);
        background: var(--white);
        transition: var(--transition);
    }
    
    .filter-group select,
    .filter-group input {
        padding: 0.75rem;
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius);
        background: var(--white);
        transition: var(--transition);
        width: 100%;
    }
    
    .filter-group select:focus,
    .filter-group input:focus {
        outline: none;
        border-color: var(--primary-green);
    }
    
    .day-tabs {
        display: flex;
        background: var(--light-gray);
        border-radius: var(--border-radius);
        padding: 0.25rem;
        margin-bottom: 2rem;
        overflow-x: auto;
    }
    
    .day-tab {
        flex: 1;
        padding: 0.75rem 1rem;
        background: transparent;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: var(--transition);
        white-space: nowrap;
        font-weight: 500;
    }
    
    .day-tab.active {
        background: var(--primary-green);
        color: var(--white);
    }
    
    .day-tab:hover:not(.active) {
        background: rgba(40, 167, 69, 0.1);
    }
    
    .timetable-grid {
        display: grid;
        gap: 1rem;
    }
    
    .timetable-entry {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        padding: 1.5rem;
        border-left: 4px solid var(--primary-green);
        transition: var(--transition);
    }
    
    .timetable-entry:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }
    
    .entry-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }
    
    .entry-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--dark-gray);
        margin-bottom: 0.25rem;
    }
    
    .entry-code {
        font-size: 0.875rem;
        color: var(--medium-gray);
    }
    
    .entry-time {
        background: var(--secondary-yellow);
        color: var(--dark-gray);
        padding: 0.5rem 1rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        font-size: 0.875rem;
    }
    
    .entry-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .entry-detail {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--medium-gray);
        font-size: 0.875rem;
    }
    
    .entry-detail i {
        color: var(--primary-green);
        width: 16px;
    }
    
    .no-classes {
        text-align: center;
        padding: 3rem;
        color: var(--medium-gray);
    }
    
    .no-classes i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: var(--border-color);
    }
    
    .refresh-btn {
        position: fixed;
        bottom: 2rem;
        right: 2rem;
        background: var(--primary-green);
        color: var(--white);
        border: none;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
        cursor: pointer;
        box-shadow: var(--shadow-lg);
        transition: var(--transition);
        z-index: 1000;
    }
    
    .refresh-btn:hover {
        background: var(--primary-green-dark);
        transform: scale(1.1);
    }
    
    .refresh-btn.spinning {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    @media (max-width: 768px) {
        .timetable-filters {
            padding: 1rem;
        }
        
        .filter-row {
            grid-template-columns: 1fr;
        }
        
        .filter-group select {
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            min-height: 44px; /* Touch-friendly size */
        }
        
        .filter-group input {
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            min-height: 44px; /* Touch-friendly size */
        }
        
        .day-tabs {
            flex-wrap: wrap;
            gap: 0.25rem;
        }
        
        .day-tab {
            flex: none;
            min-width: 80px;
        }
        
        .entry-header {
            flex-direction: column;
            gap: 1rem;
        }
        
        .entry-details {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 480px) {
        .timetable-filters {
            padding: 0.75rem;
        }
        
        .filter-group select {
            padding: 0.875rem;
            font-size: 0.95rem;
        }
        
        .filter-group input {
            padding: 0.875rem;
            font-size: 0.95rem;
        }
        
        .day-tab {
            min-width: 70px;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
        }
    }
</style>
    
    <main class="container" style="padding: 2rem; max-width: 1200px; margin: 0 auto;">
        <div class="section-header">
            <h1 class="section-title">Class Timetable</h1>
            <p class="section-subtitle">View class schedules and find your lectures</p>
        </div>
        
        <!-- Filters -->
        <div class="timetable-filters">
            <form method="GET" id="filterForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="faculty">Faculty</label>
                        <select name="faculty" id="faculty" onchange="updateDepartments()">
                            <option value="">All Faculties</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" <?php echo $facultyFilter == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="department">Department</label>
                        <select name="department" id="department" onchange="updateClasses()">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $department): ?>
                                <option value="<?php echo $department['id']; ?>" <?php echo $departmentFilter == $department['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($department['name']); ?>
                                    <?php if (!$facultyFilter && isset($department['faculty_name'])): ?>
                                        (<?php echo htmlspecialchars($department['faculty_name']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="class">Class</label>
                        <select name="class" id="class" onchange="document.getElementById('filterForm').submit()">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo $classFilter == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                    <?php if (!$departmentFilter && isset($class['department_name'])): ?>
                                        (<?php echo htmlspecialchars($class['department_name']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date">Select Date</label>
                        <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($dateFilter); ?>" onchange="document.getElementById('filterForm').submit()">
                    </div>
                    
                    <div class="filter-group">
                        <label for="date">Specific Date</label>
                        <input type="date" 
                               name="date" 
                               id="date" 
                               value="<?php echo htmlspecialchars($dateFilter); ?>" 
                               onchange="document.getElementById('filterForm').submit()"
                               class="form-control">
                    </div>
                    
                    <div class="filter-group">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-secondary" onclick="clearFilters()">
                            <i class="fas fa-times"></i>
                            Clear Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Day Tabs -->
        <div class="day-tabs">
            <?php if ($selectedDate): ?>
                <div style="width: 100%; padding: 0.75rem 1rem; background: var(--primary-green); color: white; border-radius: var(--border-radius); text-align: center; font-weight: 600;">
                    Schedule for <?php echo $selectedDate->format('l, F j, Y'); ?>
                </div>
            <?php else: ?>
                <?php foreach ($days as $day): ?>
                    <button class="day-tab <?php echo (!$dayFilter && $day === 'monday') || $dayFilter === $day ? 'active' : ''; ?>" 
                            onclick="showDay('<?php echo $day; ?>')">
                        <?php echo ucfirst($day); ?>
                    </button>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Timetable Content -->
        <div id="timetableContent">
            <?php foreach ($displayedDays as $day): ?>
                <div class="day-content" id="day-<?php echo $day; ?>" 
                     style="display: <?php echo (!$dayFilter && !$dateFilter && $day === 'monday') || $dayFilter === $day || $selectedDayOfWeek === $day ? 'block' : 'none'; ?>">
                    
                    <?php if (isset($organizedTimetable[$day]) && !empty($organizedTimetable[$day])): ?>
                        <div class="timetable-grid">
                            <?php foreach ($organizedTimetable[$day] as $entry): ?>
                                <div class="timetable-entry">
                                    <div class="entry-header">
                                        <div>
                                            <div class="entry-title"><?php echo htmlspecialchars($entry['module_name']); ?></div>
                                            <div class="entry-code"><?php echo htmlspecialchars($entry['module_code']); ?></div>
                                        </div>
                                        <div class="entry-time">
                                            <?php if ($entry['start_time'] && $entry['end_time']): ?>
                                                <?php echo date('H:i', strtotime($entry['start_time'])); ?> - 
                                                <?php echo date('H:i', strtotime($entry['end_time'])); ?>
                                            <?php else: ?>
                                                Time TBA
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="entry-details">
                                        <div class="entry-detail">
                                            <i class="fas fa-users"></i>
                                            <span><?php echo htmlspecialchars($entry['class_name']); ?></span>
                                        </div>
                                        
                                        <div class="entry-detail">
                                            <i class="fas fa-chalkboard-Lecturer"></i>
                                            <span><?php echo htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name']); ?></span>
                                        </div>
                                        
                                        <div class="entry-detail">
                                            <i class="fas fa-door-open"></i>
                                            <span><?php echo htmlspecialchars($entry['room_name']); ?> 
                                                  (<?php echo htmlspecialchars($entry['room_number']); ?>)</span>
                                        </div>
                                        
                                        <div class="entry-detail">
                                            <i class="fas fa-building"></i>
                                            <span><?php echo htmlspecialchars($entry['faculty_name']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-classes">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No Classes Scheduled</h3>
                            <p>There are no classes scheduled for <?php echo ucfirst($day); ?> with the current filters.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
    
    <!-- Auto-refresh button -->
    <button class="refresh-btn" onclick="refreshTimetable()" title="Refresh Timetable">
        <i class="fas fa-sync-alt"></i>
    </button>
    
    <script>
        // Show specific day
        function showDay(day) {
            // Hide all day contents
            document.querySelectorAll('.day-content').forEach(content => {
                content.style.display = 'none';
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.day-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected day content
            document.getElementById('day-' + day).style.display = 'block';
            
            // Add active class to selected tab
            event.target.classList.add('active');
            
            // Update URL without page reload
            const url = new URL(window.location);
            url.searchParams.set('day', day);
            window.history.pushState({}, '', url);
        }
        
        // Update departments based on faculty selection
        function updateDepartments() {
            const facultyId = document.getElementById('faculty').value;
            const departmentSelect = document.getElementById('department');
            const classSelect = document.getElementById('class');
            
            // Clear department and class selections
            departmentSelect.innerHTML = '<option value="">All Departments</option>';
            classSelect.innerHTML = '<option value="">All Classes</option>';
            
            if (facultyId) {
                // Fetch departments for selected faculty
                fetch(`../api/get_departments.php?faculty_id=${facultyId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.departments.forEach(dept => {
                                const option = document.createElement('option');
                                option.value = dept.id;
                                option.textContent = dept.name;
                                departmentSelect.appendChild(option);
                            });
                        }
                    });
            }
            
            // Submit form to update timetable
            document.getElementById('filterForm').submit();
        }
        
        // Update classes based on department selection
        function updateClasses() {
            const departmentId = document.getElementById('department').value;
            const classSelect = document.getElementById('class');
            
            // Clear class selection
            classSelect.innerHTML = '<option value="">All Classes</option>';
            
            if (departmentId) {
                // Fetch classes for selected department
                fetch(`../api/get_classes.php?department_id=${departmentId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.classes.forEach(cls => {
                                const option = document.createElement('option');
                                option.value = cls.id;
                                option.textContent = cls.name;
                                classSelect.appendChild(option);
                            });
                        }
                    });
            }
            
            // Submit form to update timetable
            document.getElementById('filterForm').submit();
        }
        
        // Clear all filters
        function clearFilters() {
            window.location.href = 'timetable.php';
        }
        
        // Set today's date when date field is cleared
        function setTodayIfEmpty() {
            const dateInput = document.getElementById('date');
            if (!dateInput.value) {
                const today = new Date().toISOString().split('T')[0];
                dateInput.value = today;
            }
        }
        
        // Refresh timetable
        function refreshTimetable() {
            const refreshBtn = document.querySelector('.refresh-btn i');
            refreshBtn.classList.add('spinning');
            
            // Reload the page to get fresh data
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }
        
        // Auto-refresh every 5 minutes
        setInterval(refreshTimetable, 300000);
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set active day from URL parameter
            const urlParams = new URLSearchParams(window.location.search);
            const dayParam = urlParams.get('day');
            
            if (dayParam) {
                showDay(dayParam);
            }
        });
    </script>

<?php
$inlineJS = "
// Timetable-specific JavaScript initialization
console.log('Timetable page loaded successfully');
";

require_once 'includes/footer.php';
?>
