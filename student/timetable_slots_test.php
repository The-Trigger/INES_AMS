<?php
$pageTitle = 'Timetable with Slots Test';
require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

echo "<div class='alert alert-info'>";
echo "<h3>Student Information</h3>";
echo "<p><strong>Student:</strong> " . htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) . "</p>";
echo "<p><strong>Class ID:</strong> " . htmlspecialchars($studentData['class_id'] ?? 'null') . "</p>";
echo "<p><strong>Class Name:</strong> " . htmlspecialchars($studentData['class_name'] ?? 'null') . "</p>";
echo "</div>";

// Get time slots
$timeSlots = $security->getDatabase()->fetchAll(
    "SELECT * FROM timetable_slots WHERE status = 'active' ORDER BY start_time"
);

echo "<div class='alert alert-secondary'>";
echo "<h3>Available Time Slots</h3>";
echo "<table class='table table-sm'>";
echo "<thead><tr><th>Name</th><th>Time</th><th>Type</th></tr></thead>";
echo "<tbody>";
foreach ($timeSlots as $slot) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($slot['name']) . "</td>";
    echo "<td>" . $slot['start_time'] . " - " . $slot['end_time'] . "</td>";
    echo "<td>" . htmlspecialchars($slot['program_type']) . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";
echo "</div>";

// Get timetable data with slots
$classId = $studentData['class_id'] ?? 0;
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
    [$classId]
);

echo "<div class='alert alert-primary'>";
echo "<h3>Timetable Data for Class $classId</h3>";
echo "<p><strong>Records found:</strong> " . count($timetableData) . "</p>";

if (!empty($timetableData)) {
    echo "<table class='table table-bordered'>";
    echo "<thead><tr><th>Module</th><th>Day</th><th>Slot</th><th>Time</th><th>Room</th><th>Lecturer</th></tr></thead>";
    echo "<tbody>";
    foreach ($timetableData as $row) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['module_name']) . "</td>";
        echo "<td>" . ($row['day_of_week'] == 0 ? 'Special' : 'Day ' . $row['day_of_week']) . "</td>";
        echo "<td>" . htmlspecialchars($row['slot_name'] ?? 'No Slot') . "</td>";
        echo "<td>" . $row['start_time'] . " - " . $row['end_time'] . "</td>";
        echo "<td>" . htmlspecialchars($row['room_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['lecturer_first_name'] . ' ' . $row['lecturer_last_name']) . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
    
    // Group by day
    $weekDays = [
        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 
        4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'
    ];
    
    echo "<h4>Classes by Day:</h4>";
    foreach ($weekDays as $dayNum => $dayName) {
        $dayClasses = array_filter($timetableData, function($row) use ($dayNum) {
            return $row['day_of_week'] == $dayNum;
        });
        
        if (!empty($dayClasses)) {
            echo "<div class='mb-3'>";
            echo "<strong>$dayName:</strong><br>";
            foreach ($dayClasses as $class) {
                echo "- " . htmlspecialchars($class['module_name']) . 
                     " (" . htmlspecialchars($class['slot_name'] ?? 'No Slot') . 
                     " - " . $class['start_time'] . " to " . $class['end_time'] . ")<br>";
            }
            echo "</div>";
        }
    }
} else {
    echo "<p class='text-warning'>No timetable data found for this class.</p>";
    
    // Check if there are any timetables at all
    $allTimetables = $security->getDatabase()->fetchAll("SELECT COUNT(*) as count FROM timetables");
    echo "<p>Total timetables in database: " . $allTimetables[0]['count'] . "</p>";
    
    // Check timetables for this class
    $classTimetables = $security->getDatabase()->fetchAll(
        "SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", 
        [$classId]
    );
    echo "<p>Timetables for class_id $classId: " . $classTimetables[0]['count'] . "</p>";
    
    // Show some sample timetables
    $sampleTimetables = $security->getDatabase()->fetchAll(
        "SELECT class_id, COUNT(*) as count FROM timetables GROUP BY class_id ORDER BY count DESC LIMIT 5"
    );
    echo "<h4>Timetables by Class:</h4>";
    echo "<table class='table table-sm'>";
    echo "<thead><tr><th>Class ID</th><th>Count</th></tr></thead>";
    echo "<tbody>";
    foreach ($sampleTimetables as $st) {
        echo "<tr>";
        echo "<td>" . $st['class_id'] . "</td>";
        echo "<td>" . $st['count'] . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
}
echo "</div>";

require_once 'includes/footer.php';
?>
