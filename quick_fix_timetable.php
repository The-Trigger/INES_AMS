<?php
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

echo "<h1>Quick Fix - Create Timetables for Student's Class</h1>";

// Get the student's class (user_id 63)
$student = $db->fetchRow("SELECT class_id FROM students WHERE user_id = 63", []);
$classId = $student['class_id'] ?? 4;

echo "<h2>Creating timetables for Class ID: $classId</h2>";

// First, delete any existing timetables for this class to avoid duplicates
$db->query("DELETE FROM timetables WHERE class_id = ?", [$classId]);
echo "<div class='alert alert-warning'>Cleared existing timetables for class $classId</div>";

// Get time slots
$timeSlots = $db->fetchAll("SELECT * FROM timetable_slots WHERE status = 'active' ORDER BY start_time");

// Create timetables using the time slots
$assignments = [
    ['module_id' => 1, 'lecturer_id' => 8, 'room_id' => 2, 'slot_id' => 1, 'day_of_week' => 1], // Monday Period 1
    ['module_id' => 3, 'lecturer_id' => 9, 'room_id' => 3, 'slot_id' => 2, 'day_of_week' => 2], // Tuesday Period 2
    ['module_id' => 4, 'lecturer_id' => 5, 'room_id' => 1, 'slot_id' => 1, 'day_of_week' => 3], // Wednesday Period 1
    ['module_id' => 7, 'lecturer_id' => 9, 'room_id' => 7, 'slot_id' => 8, 'day_of_week' => 6], // Saturday Weekend 1
    ['module_id' => 1, 'lecturer_id' => 8, 'room_id' => 2, 'slot_id' => 2, 'day_of_week' => 5], // Friday Period 2
];

$successCount = 0;
foreach ($assignments as $index => $assignment) {
    $slot = $timeSlots[array_search($assignment['slot_id'], array_column($timeSlots, 'id'))];
    
    if ($slot) {
        try {
            $timetableData = [
                'class_id' => $classId,
                'module_id' => $assignment['module_id'],
                'lecturer_id' => $assignment['lecturer_id'],
                'room_id' => $assignment['room_id'],
                'day_of_week' => $assignment['day_of_week'],
                'schedule_date' => date('Y-m-d', strtotime('next ' . ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'][$assignment['day_of_week']-1])),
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
            echo "Created: Module " . $assignment['module_id'] . 
                 " on Day " . $assignment['day_of_week'] . 
                 " during " . htmlspecialchars($slot['name']);
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    }
}

echo "<h3>Created $successCount timetables</h3>";

// Verify
$verify = $db->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", [$classId]);
echo "<div class='alert alert-info'>Total timetables for class $classId: " . $verify[0]['count'] . "</div>";

echo "<p><a href='/INES/student/timetable.php'>Go to Timetable</a></p>";
echo "<p><a href='/INES/debug_timetable.php'>Run Debug</a></p>";
?>
