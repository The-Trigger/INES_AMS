<?php
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

echo "<h1>Creating Proper Timetables Using Time Slots</h1>";

// Get all time slots
$timeSlots = $db->fetchAll("SELECT * FROM timetable_slots WHERE status = 'active' ORDER BY start_time");

echo "<h2>Available Time Slots</h2>";
echo "<table class='table table-bordered'>";
echo "<thead><tr><th>ID</th><th>Name</th><th>Start Time</th><th>End Time</th><th>Program Type</th></tr></thead>";
echo "<tbody>";
foreach ($timeSlots as $slot) {
    echo "<tr>";
    echo "<td>" . $slot['id'] . "</td>";
    echo "<td>" . htmlspecialchars($slot['name']) . "</td>";
    echo "<td>" . $slot['start_time'] . "</td>";
    echo "<td>" . $slot['end_time'] . "</td>";
    echo "<td>" . $slot['program_type'] . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";

// Get student's class (user_id 63)
$student = $db->fetchRow("SELECT class_id FROM students WHERE user_id = 63", []);
$classId = $student['class_id'] ?? 4;

echo "<h2>Creating Timetables for Class ID: $classId</h2>";

// Sample timetable assignments using time slots
$assignments = [
    [
        'module_id' => 1, // Introduction to Programming
        'lecturer_id' => 8,
        'room_id' => 2,
        'slot_id' => 1, // Period 1: 08:00-12:30
        'day_of_week' => 1, // Monday
        'schedule_date' => '2025-12-15'
    ],
    [
        'module_id' => 3, // Web Development
        'lecturer_id' => 9,
        'room_id' => 3,
        'slot_id' => 2, // Period 2: 14:00-17:00
        'day_of_week' => 2, // Tuesday
        'schedule_date' => '2025-12-16'
    ],
    [
        'module_id' => 4, // Business Mathematics
        'lecturer_id' => 5,
        'room_id' => 1,
        'slot_id' => 1, // Period 1: 08:00-12:30
        'day_of_week' => 3, // Wednesday
        'schedule_date' => '2025-12-17'
    ],
    [
        'module_id' => 7, // C++ Programming
        'lecturer_id' => 9,
        'room_id' => 7,
        'slot_id' => 8, // Weekend 1: 08:00-10:00
        'day_of_week' => 6, // Saturday
        'schedule_date' => '2025-12-20'
    ],
    [
        'module_id' => 1, // Introduction to Programming (Lab)
        'lecturer_id' => 8,
        'room_id' => 2,
        'slot_id' => 2, // Period 2: 14:00-17:00
        'day_of_week' => 5, // Friday
        'schedule_date' => '2025-12-19'
    ]
];

$successCount = 0;
$errorCount = 0;

foreach ($assignments as $assignment) {
    // Get the time slot details
    $slot = $timeSlots[array_search($assignment['slot_id'], array_column($timeSlots, 'id'))];
    
    if (!$slot) {
        echo "<div class='alert alert-danger'>Time slot ID " . $assignment['slot_id'] . " not found</div>";
        $errorCount++;
        continue;
    }
    
    try {
        // Get next ID
        $result = $db->fetchRow("SELECT MAX(id) as max_id FROM timetables");
        $nextId = ($result['max_id'] ?? 0) + 1;
        
        $timetableData = [
            'id' => $nextId,
            'class_id' => $classId,
            'module_id' => $assignment['module_id'],
            'lecturer_id' => $assignment['lecturer_id'],
            'room_id' => $assignment['room_id'],
            'day_of_week' => $assignment['day_of_week'],
            'schedule_date' => $assignment['schedule_date'],
            'start_time' => $slot['start_time'],
            'end_time' => $slot['end_time'],
            'category' => $slot['program_type'],
            'academic_year' => '2025/2026',
            'semester' => 1,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('timetables', $timetableData);
        $successCount++;
        
        echo "<div class='alert alert-success'>";
        echo "Created timetable #" . $nextId . ": " . 
             "Module " . $assignment['module_id'] . 
             " on " . ($assignment['day_of_week'] == 0 ? 'Special' : 'Day ' . $assignment['day_of_week']) . 
             " during " . htmlspecialchars($slot['name']) . 
             " (" . $slot['start_time'] . " - " . $slot['end_time'] . ")";
        echo "</div>";
        
    } catch (Exception $e) {
        $errorCount++;
        echo "<div class='alert alert-danger'>";
        echo "Error creating timetable: " . $e->getMessage();
        echo "</div>";
    }
}

echo "<h2>Summary</h2>";
echo "<div class='alert alert-info'>";
echo "Successfully created: $successCount timetables<br>";
echo "Errors: $errorCount";
echo "</div>";

// Verify the created timetables
$verifyTimetables = $db->fetchAll(
    "SELECT t.*, ts.name as slot_name 
     FROM timetables t 
     LEFT JOIN timetable_slots ts ON t.start_time = ts.start_time AND t.end_time = ts.end_time
     WHERE t.class_id = ? 
     ORDER BY t.day_of_week, t.start_time", 
    [$classId]
);

echo "<h2>Verification - Timetables for Class $classId</h2>";
echo "<table class='table table-bordered'>";
echo "<thead><tr><th>ID</th><th>Module</th><th>Day</th><th>Time Slot</th><th>Time</th><th>Room</th></tr></thead>";
echo "<tbody>";
foreach ($verifyTimetables as $tt) {
    echo "<tr>";
    echo "<td>" . $tt['id'] . "</td>";
    echo "<td>" . $tt['module_id'] . "</td>";
    echo "<td>" . ($tt['day_of_week'] == 0 ? 'Special' : 'Day ' . $tt['day_of_week']) . "</td>";
    echo "<td>" . htmlspecialchars($tt['slot_name'] ?? 'N/A') . "</td>";
    echo "<td>" . $tt['start_time'] . " - " . $tt['end_time'] . "</td>";
    echo "<td>" . $tt['room_id'] . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";

// Test the query used in timetable.php
echo "<h2>Test Query (as used in timetable.php)</h2>";
try {
    $testData = $db->fetchAll(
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
    
    echo "<p>Query returned " . count($testData) . " records</p>";
    
    if (!empty($testData)) {
        echo "<table class='table table-bordered'>";
        echo "<thead><tr><th>Module</th><th>Day</th><th>Slot</th><th>Lecturer</th><th>Room</th></tr></thead>";
        echo "<tbody>";
        foreach ($testData as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['module_name']) . "</td>";
            echo "<td>" . ($row['day_of_week'] == 0 ? 'Special' : 'Day ' . $row['day_of_week']) . "</td>";
            echo "<td>" . htmlspecialchars($row['slot_name'] ?? 'No Slot') . "</td>";
            echo "<td>" . htmlspecialchars($row['lecturer_first_name'] . ' ' . $row['lecturer_last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['room_name']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    }
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "Query error: " . $e->getMessage();
    echo "</div>";
}
?>
