<?php
$pageTitle = 'My Timetable (Debug)';
require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

// Debug information
echo "<div class='alert alert-info'>";
echo "<h3>Debug Information</h3>";
echo "<p><strong>User ID:</strong> " . htmlspecialchars($currentUser['id'] ?? 'null') . "</p>";
echo "<p><strong>Student ID:</strong> " . htmlspecialchars($studentData['id'] ?? 'null') . "</p>";
echo "<p><strong>Class ID:</strong> " . htmlspecialchars($studentData['class_id'] ?? 'null') . "</p>";
echo "<p><strong>Class Name:</strong> " . htmlspecialchars($studentData['class_name'] ?? 'null') . "</p>";
echo "</div>";

// Get current week dates
$currentWeek = $_GET['week'] ?? date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week', strtotime($currentWeek)));
$weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($currentWeek)));

// Debug the SQL query
$classId = $studentData['class_id'] ?? 0;
echo "<div class='alert alert-warning'>";
echo "<h3>SQL Query Debug</h3>";
echo "<p><strong>Class ID used in query:</strong> " . htmlspecialchars($classId) . "</p>";
echo "<p><strong>SQL Query:</strong></p>";
echo "<pre>";
echo "SELECT t.*,
        COALESCE(m.name, 'Unknown Module') as module_name,
        COALESCE(m.code, 'N/A') as module_code,
        COALESCE(r.name, 'TBA') as room_name,
        COALESCE(r.location, '') as room_location,
        COALESCE(u.first_name, '') as lecturer_first_name,
        COALESCE(u.last_name, '') as lecturer_last_name
 FROM timetables t
 LEFT JOIN modules m ON t.module_id = m.id
 LEFT JOIN rooms r ON t.room_id = r.id
 LEFT JOIN lecturers l ON t.lecturer_id = l.id
 LEFT JOIN users u ON l.user_id = u.id
 WHERE t.class_id = ? AND t.day_of_week BETWEEN 1 AND 7 AND t.status = 'active'
 ORDER BY t.day_of_week, t.start_time";
echo "</pre>";
echo "</div>";

// Get timetable data
try {
    $timetableData = $security->getDatabase()->fetchAll(
        "SELECT t.*,
                COALESCE(m.name, 'Unknown Module') as module_name,
                COALESCE(m.code, 'N/A') as module_code,
                COALESCE(r.name, 'TBA') as room_name,
                COALESCE(r.location, '') as room_location,
                COALESCE(u.first_name, '') as lecturer_first_name,
                COALESCE(u.last_name, '') as lecturer_last_name
         FROM timetables t
         LEFT JOIN modules m ON t.module_id = m.id
         LEFT JOIN rooms r ON t.room_id = r.id
         LEFT JOIN lecturers l ON t.lecturer_id = l.id
         LEFT JOIN users u ON l.user_id = u.id
         WHERE t.class_id = ? AND t.day_of_week BETWEEN 1 AND 7 AND t.status = 'active'
         ORDER BY t.day_of_week, t.start_time",
        [$classId]
    );
    
    echo "<div class='alert alert-success'>";
    echo "<h3>Query Results</h3>";
    echo "<p><strong>Number of records found:</strong> " . count($timetableData) . "</p>";
    
    if (!empty($timetableData)) {
        echo "<table class='table table-bordered'>";
        echo "<thead><tr><th>ID</th><th>Class ID</th><th>Module</th><th>Day</th><th>Time</th><th>Room</th></tr></thead>";
        echo "<tbody>";
        foreach ($timetableData as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['class_id'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['module_name'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['day_of_week'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['start_time'] ?? '') . " - " . htmlspecialchars($row['end_time'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['room_name'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    } else {
        echo "<p class='text-danger'>No timetable records found for this class.</p>";
        
        // Check if there are any timetables at all
        $allTimetables = $security->getDatabase()->fetchAll("SELECT COUNT(*) as count FROM timetables");
        echo "<p><strong>Total timetables in database:</strong> " . $allTimetables[0]['count'] . "</p>";
        
        // Check timetables for this class_id
        $classTimetables = $security->getDatabase()->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", [$classId]);
        echo "<p><strong>Timetables for class_id $classId:</strong> " . $classTimetables[0]['count'] . "</p>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h3>Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    $timetableData = [];
}

// Check if there are any students with class assignments
$studentCheck = $security->getDatabase()->fetchAll(
    "SELECT COUNT(*) as count FROM students WHERE class_id IS NOT NULL AND class_id > 0"
);
echo "<div class='alert alert-info'>";
echo "<h3>Student Class Assignments</h3>";
echo "<p><strong>Students with class assignments:</strong> " . $studentCheck[0]['count'] . "</p>";
echo "</div>";

// Check what classes exist
$classesCheck = $security->getDatabase()->fetchAll("SELECT id, name, status FROM classes LIMIT 10");
echo "<div class='alert alert-info'>";
echo "<h3>Available Classes (First 10)</h3>";
echo "<table class='table table-bordered'>";
echo "<thead><tr><th>ID</th><th>Name</th><th>Status</th></tr></thead>";
echo "<tbody>";
foreach ($classesCheck as $class) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($class['id']) . "</td>";
    echo "<td>" . htmlspecialchars($class['name']) . "</td>";
    echo "<td>" . htmlspecialchars($class['status']) . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";
echo "</div>";

require_once 'includes/footer.php';
?>
