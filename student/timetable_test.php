<?php
$pageTitle = 'My Timetable (Test)';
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

// Get timetable data
$classId = $studentData['class_id'] ?? 0;
echo "<div class='alert alert-warning'>";
echo "<h3>SQL Query Debug</h3>";
echo "<p><strong>Class ID used in query:</strong> " . htmlspecialchars($classId) . "</p>";
echo "</div>";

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
         WHERE t.class_id = ? AND t.status = 'active'
         ORDER BY CASE 
             WHEN t.day_of_week = 0 THEN 8 
             ELSE t.day_of_week 
         END, t.start_time",
        [$classId]
    );
    
    echo "<div class='alert alert-success'>";
    echo "<h3>Query Results</h3>";
    echo "<p><strong>Number of records found:</strong> " . count($timetableData) . "</p>";
    
    if (!empty($timetableData)) {
        echo "<table class='table table-bordered'>";
        echo "<thead><tr><th>ID</th><th>Class ID</th><th>Module</th><th>Day</th><th>Date</th><th>Time</th><th>Room</th></tr></thead>";
        echo "<tbody>";
        foreach ($timetableData as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['class_id'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['module_name'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['day_of_week'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['schedule_date'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['start_time'] ?? '') . " - " . htmlspecialchars($row['end_time'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['room_name'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        
        // Group by day_of_week
        $dayGroups = [];
        foreach ($timetableData as $row) {
            $day = $row['day_of_week'];
            if (!isset($dayGroups[$day])) {
                $dayGroups[$day] = [];
            }
            $dayGroups[$day][] = $row;
        }
        
        echo "<h4>Classes by Day:</h4>";
        foreach ($dayGroups as $day => $classes) {
            echo "<div class='mb-3'>";
            echo "<strong>Day " . $day . " (" . count($classes) . " classes):</strong><br>";
            foreach ($classes as $class) {
                echo "- " . htmlspecialchars($class['module_name']) . " (" . htmlspecialchars($class['start_time']) . ")";
                echo "<br>";
            }
            echo "</div>";
        }
    } else {
        echo "<p class='text-danger'>No timetable records found for this class.</p>";
        
        // Check if there are any timetables at all
        try {
            $allTimetables = $security->getDatabase()->fetchAll("SELECT COUNT(*) as count FROM timetables");
            echo "<p><strong>Total timetables in database:</strong> " . $allTimetables[0]['count'] . "</p>";
        } catch (Exception $e) {
            echo "<p class='text-danger'>Error counting timetables: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        
        // Check timetables for this class_id
        try {
            $classTimetables = $security->getDatabase()->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", [$classId]);
            echo "<p><strong>Timetables for class_id $classId:</strong> " . $classTimetables[0]['count'] . "</p>";
        } catch (Exception $e) {
            echo "<p class='text-danger'>Error counting class timetables: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h3>Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

require_once 'includes/footer.php';
?>
