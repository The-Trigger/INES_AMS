<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Debug Timetable Issue</h1>";

// Check if user is logged in
echo "<h2>Session Check</h2>";
if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-danger'>No user_id in session. Please log in first.</div>";
    echo "<p><a href='/INES/login.php'>Go to Login</a></p>";
    exit();
} else {
    echo "<div class='alert alert-success'>User logged in: " . $_SESSION['user_id'] . "</div>";
}

// Load required files
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/StudentSecurity.php';

try {
    // Create security object
    $security = new StudentSecurity();
    
    // Get user and student data
    $currentUser = $security->getCurrentUser();
    $studentData = $security->getStudentData();
    
    echo "<h2>User & Student Data</h2>";
    echo "<table class='table table-bordered'>";
    echo "<tr><th>User ID</th><td>" . ($currentUser['id'] ?? 'null') . "</td></tr>";
    echo "<tr><th>Name</th><td>" . htmlspecialchars(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) . "</td></tr>";
    echo "<tr><th>Student ID</th><td>" . ($studentData['id'] ?? 'null') . "</td></tr>";
    echo "<tr><th>Class ID</th><td>" . ($studentData['class_id'] ?? 'null') . "</td></tr>";
    echo "<tr><th>Class Name</th><td>" . htmlspecialchars($studentData['class_name'] ?? 'null') . "</td></tr>";
    echo "</table>";
    
    $classId = $studentData['class_id'] ?? 0;
    
    if ($classId == 0) {
        echo "<div class='alert alert-warning'>Student has no class_id assigned!</div>";
    } else {
        echo "<h3>Checking Timetables for Class ID: $classId</h3>";
        
        // Check timetables table
        $db = new Database();
        $allTimetables = $db->fetchAll("SELECT COUNT(*) as count FROM timetables");
        echo "<p>Total timetables in database: " . $allTimetables[0]['count'] . "</p>";
        
        $classTimetables = $db->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", [$classId]);
        echo "<p>Timetables for class_id $classId: " . $classTimetables[0]['count'] . "</p>";
        
        // Show actual timetables for this class
        $timetables = $db->fetchAll("SELECT * FROM timetables WHERE class_id = ? LIMIT 5", [$classId]);
        
        if (!empty($timetables)) {
            echo "<h4>Sample Timetables for Class $classId:</h4>";
            echo "<table class='table table-bordered'>";
            echo "<thead><tr><th>ID</th><th>Module</th><th>Day</th><th>Time</th><th>Room</th></tr></thead>";
            echo "<tbody>";
            foreach ($timetables as $tt) {
                echo "<tr>";
                echo "<td>" . $tt['id'] . "</td>";
                echo "<td>" . $tt['module_id'] . "</td>";
                echo "<td>" . ($tt['day_of_week'] == 0 ? 'Special' : 'Day ' . $tt['day_of_week']) . "</td>";
                echo "<td>" . $tt['start_time'] . " - " . $tt['end_time'] . "</td>";
                echo "<td>" . $tt['room_id'] . "</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<div class='alert alert-warning'>No timetables found for class_id $classId</div>";
            
            // Show which classes have timetables
            $classesWithTimetables = $db->fetchAll(
                "SELECT class_id, COUNT(*) as count FROM timetables GROUP BY class_id ORDER BY count DESC"
            );
            
            echo "<h4>Classes with Timetables:</h4>";
            echo "<table class='table table-bordered'>";
            echo "<thead><tr><th>Class ID</th><th>Count</th></tr></thead>";
            echo "<tbody>";
            foreach ($classesWithTimetables as $c) {
                $rowClass = $c['class_id'] == $classId ? 'table-success' : '';
                echo "<tr class='$rowClass'>";
                echo "<td>" . $c['class_id'] . "</td>";
                echo "<td>" . $c['count'] . "</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
            
            echo "<div class='alert alert-info'>";
            echo "<strong>Solution:</strong> Run <code>/create_proper_timetables.php</code> to create timetables for class_id $classId";
            echo "</div>";
        }
        
        // Check time slots
        $timeSlots = $db->fetchAll("SELECT * FROM timetable_slots WHERE status = 'active'");
        echo "<h4>Available Time Slots:</h4>";
        echo "<table class='table table-bordered'>";
        echo "<thead><tr><th>ID</th><th>Name</th><th>Time</th><th>Type</th></tr></thead>";
        echo "<tbody>";
        foreach ($timeSlots as $slot) {
            echo "<tr>";
            echo "<td>" . $slot['id'] . "</td>";
            echo "<td>" . htmlspecialchars($slot['name']) . "</td>";
            echo "<td>" . $slot['start_time'] . " - " . $slot['end_time'] . "</td>";
            echo "<td>" . htmlspecialchars($slot['program_type']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h3>Error:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}
?>
