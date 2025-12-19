<?php
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

echo "<h1>Creating Sample Timetables for Class ID 4</h1>";

// Sample timetable data for class_id 4
$sampleTimetables = [
    [
        'class_id' => 4,
        'module_id' => 1, // Introduction to Programming
        'lecturer_id' => 8,
        'room_id' => 2,
        'day_of_week' => 1, // Monday
        'schedule_date' => '2025-12-15',
        'start_time' => '08:00:00',
        'end_time' => '10:00:00',
        'category' => 'day',
        'academic_year' => '2025/2026',
        'semester' => 1,
        'status' => 'active'
    ],
    [
        'class_id' => 4,
        'module_id' => 3, // Web Development
        'lecturer_id' => 9,
        'room_id' => 3,
        'day_of_week' => 2, // Tuesday
        'schedule_date' => '2025-12-16',
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
        'category' => 'day',
        'academic_year' => '2025/2026',
        'semester' => 1,
        'status' => 'active'
    ],
    [
        'class_id' => 4,
        'module_id' => 4, // Business Mathematics
        'lecturer_id' => 5,
        'room_id' => 1,
        'day_of_week' => 3, // Wednesday
        'schedule_date' => '2025-12-17',
        'start_time' => '14:00:00',
        'end_time' => '16:00:00',
        'category' => 'day',
        'academic_year' => '2025/2026',
        'semester' => 1,
        'status' => 'active'
    ],
    [
        'class_id' => 4,
        'module_id' => 1, // Introduction to Programming (again)
        'lecturer_id' => 8,
        'room_id' => 2,
        'day_of_week' => 5, // Friday
        'schedule_date' => '2025-12-19',
        'start_time' => '08:00:00',
        'end_time' => '10:00:00',
        'category' => 'day',
        'academic_year' => '2025/2026',
        'semester' => 1,
        'status' => 'active'
    ],
    [
        'class_id' => 4,
        'module_id' => 7, // C++ Programming
        'lecturer_id' => 9,
        'room_id' => 7,
        'day_of_week' => 0, // Special class
        'schedule_date' => '2025-12-20',
        'start_time' => '09:00:00',
        'end_time' => '11:00:00',
        'category' => 'day',
        'academic_year' => '2025/2026',
        'semester' => 1,
        'status' => 'active'
    ]
];

$successCount = 0;
$errorCount = 0;

foreach ($sampleTimetables as $index => $timetable) {
    try {
        // Get next ID
        $result = $db->fetchRow("SELECT MAX(id) as max_id FROM timetables");
        $nextId = ($result['max_id'] ?? 0) + 1;
        
        $timetable['id'] = $nextId;
        $timetable['created_at'] = date('Y-m-d H:i:s');
        $timetable['updated_at'] = date('Y-m-d H:i:s');
        
        $db->insert('timetables', $timetable);
        $successCount++;
        
        echo "<div class='alert alert-success'>";
        echo "Created timetable #" . $nextId . ": Module " . $timetable['module_id'] . 
             " on " . ($timetable['day_of_week'] == 0 ? 'Special' : 'Day ' . $timetable['day_of_week']) . 
             " from " . $timetable['start_time'] . " to " . $timetable['end_time'];
        echo "</div>";
        
    } catch (Exception $e) {
        $errorCount++;
        echo "<div class='alert alert-danger'>";
        echo "Error creating timetable " . ($index + 1) . ": " . $e->getMessage();
        echo "</div>";
    }
}

echo "<h2>Summary</h2>";
echo "<div class='alert alert-info'>";
echo "Successfully created: $successCount timetables<br>";
echo "Errors: $errorCount";
echo "</div>";

// Verify the created timetables
$verifyTimetables = $db->fetchAll("SELECT * FROM timetables WHERE class_id = 4");
echo "<h2>Verification</h2>";
echo "<p>Total timetables for class_id 4: " . count($verifyTimetables) . "</p>";

if (!empty($verifyTimetables)) {
    echo "<table class='table table-bordered'>";
    echo "<thead><tr><th>ID</th><th>Module</th><th>Day</th><th>Time</th><th>Room</th></tr></thead>";
    echo "<tbody>";
    foreach ($verifyTimetables as $tt) {
        echo "<tr>";
        echo "<td>" . $tt['id'] . "</td>";
        echo "<td>" . $tt['module_id'] . "</td>";
        echo "<td>" . ($tt['day_of_week'] == 0 ? 'Special' : 'Day ' . $tt['day_of_week']) . "</td>";
        echo "<td>" . $tt['start_time'] . " - " . $tt['end_time'] . "</td>";
        echo "<td>" . $tt['room_id'] . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
}
?>
