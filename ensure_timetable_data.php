<?php
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

echo "<h1>Ensure Timetable Data Exists</h1>";

// Get student's class (user_id 63)
$student = $db->fetchRow("SELECT class_id FROM students WHERE user_id = 63", []);
$classId = $student['class_id'] ?? 4;

echo "<p>Student's Class ID: $classId</p>";

// Check if timetables exist for this class
$count = $db->fetchRow("SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", [$classId]);
echo "<p>Current timetables for class $classId: " . $count['count'] . "</p>";

if ($count['count'] == 0) {
    echo "<h3>Creating sample timetables...</h3>";
    
    // Get time slots
    $timeSlots = $db->fetchAll("SELECT * FROM timetable_slots WHERE status = 'active' ORDER BY start_time");
    
    // Sample data
    $assignments = [
        ['module_id' => 1, 'lecturer_id' => 8, 'room_id' => 2, 'slot_id' => 1, 'day_of_week' => 1],
        ['module_id' => 3, 'lecturer_id' => 9, 'room_id' => 3, 'slot_id' => 2, 'day_of_week' => 2],
        ['module_id' => 4, 'lecturer_id' => 5, 'room_id' => 1, 'slot_id' => 1, 'day_of_week' => 3],
        ['module_id' => 7, 'lecturer_id' => 9, 'room_id' => 7, 'slot_id' => 8, 'day_of_week' => 6],
        ['module_id' => 1, 'lecturer_id' => 8, 'room_id' => 2, 'slot_id' => 2, 'day_of_week' => 5],
    ];
    
    foreach ($assignments as $assignment) {
        $slot = $timeSlots[array_search($assignment['slot_id'], array_column($timeSlots, 'id'))];
        
        if ($slot) {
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
            echo "<div class='alert alert-success'>Created timetable entry</div>";
        }
    }
}

echo "<p><a href='/INES/student/timetable.php' class='btn btn-primary'>View Timetable</a></p>";
?>
