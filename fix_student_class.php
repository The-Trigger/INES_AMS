<?php
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

echo "<h1>Fix Student Class Assignment</h1>";

// Get the student with user_id 63
$student = $db->fetchRow(
    "SELECT s.*, u.first_name, u.last_name 
     FROM students s 
     JOIN users u ON s.user_id = u.id 
     WHERE s.user_id = 63",
    []
);

if ($student) {
    echo "<h2>Current Student Data</h2>";
    echo "<pre>";
    print_r($student);
    echo "</pre>";
    
    echo "<p>Current class_id: " . $student['class_id'] . "</p>";
    
    // Check timetables for current class
    $timetables = $db->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = ? AND status = 'active'", [$student['class_id']]);
    echo "<p>Timetables for class_id " . $student['class_id'] . ": " . $timetables[0]['count'] . "</p>";
    
    // Check timetables for class_id 1 (which has data)
    $timetables1 = $db->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = 1 AND status = 'active'", []);
    echo "<p>Timetables for class_id 1: " . $timetables1[0]['count'] . "</p>";
    
    if ($timetables[0]['count'] == 0 && $timetables1[0]['count'] > 0) {
        echo "<h3>Option: Move student to class_id 1 (has timetables)</h3>";
        
        // Get class info for class_id 1
        $class1 = $db->fetchRow("SELECT * FROM classes WHERE id = 1", []);
        
        if ($class1) {
            echo "<p>Class 1 info: " . htmlspecialchars($class1['name']) . "</p>";
            
            // Update student's class
            try {
                $db->update('students', [
                    'class_id' => 1,
                    'department_id' => $class1['department_id'],
                    'faculty_id' => $class1['faculty_id']
                ], 'user_id = ?', [63]);
                
                echo "<div class='alert alert-success'>";
                echo "Successfully moved student to class_id 1";
                echo "</div>";
                
                // Verify the update
                $updatedStudent = $db->fetchRow(
                    "SELECT s.*, c.name as class_name 
                     FROM students s 
                     LEFT JOIN classes c ON s.class_id = c.id 
                     WHERE s.user_id = 63",
                    []
                );
                
                echo "<h3>Updated Student Data</h3>";
                echo "<pre>";
                print_r($updatedStudent);
                echo "</pre>";
                
            } catch (Exception $e) {
                echo "<div class='alert alert-danger'>";
                echo "Error updating student: " . $e->getMessage();
                echo "</div>";
            }
        }
    }
} else {
    echo "<div class='alert alert-warning'>No student found with user_id 63</div>";
}

// Show all students and their class timetables
echo "<h2>All Students and Their Class Timetables</h2>";
$students = $db->fetchAll(
    "SELECT s.user_id, u.first_name, u.last_name, s.class_id, c.name as class_name,
            (SELECT COUNT(*) FROM timetables tt WHERE tt.class_id = s.class_id AND tt.status = 'active') as timetable_count
     FROM students s
     JOIN users u ON s.user_id = u.id
     LEFT JOIN classes c ON s.class_id = c.id
     WHERE s.status = 'active'
     ORDER BY s.user_id"
);

echo "<table class='table table-bordered'>";
echo "<thead><tr><th>User ID</th><th>Name</th><th>Class ID</th><th>Class Name</th><th>Timetable Count</th></tr></thead>";
echo "<tbody>";
foreach ($students as $stu) {
    $rowClass = $stu['timetable_count'] == 0 ? 'table-warning' : '';
    echo "<tr class='$rowClass'>";
    echo "<td>" . $stu['user_id'] . "</td>";
    echo "<td>" . htmlspecialchars($stu['first_name'] . ' ' . $stu['last_name']) . "</td>";
    echo "<td>" . $stu['class_id'] . "</td>";
    echo "<td>" . htmlspecialchars($stu['class_name'] ?? 'N/A') . "</td>";
    echo "<td>" . $stu['timetable_count'] . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";
?>
