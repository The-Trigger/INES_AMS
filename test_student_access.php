<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Test Student Access</h1>";

// Check session
echo "<h2>Session Data</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-danger'>No user_id in session. Please log in as a student.</div>";
    exit;
}

// Load files
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/RoleAccess.php';
require_once 'classes/StudentSecurity.php';

echo "<h2>Testing StudentSecurity Class</h2>";

try {
    $security = new StudentSecurity();
    echo "<div class='alert alert-success'>StudentSecurity object created successfully</div>";
    
    $currentUser = $security->getCurrentUser();
    echo "<h3>Current User</h3>";
    echo "<pre>";
    print_r($currentUser);
    echo "</pre>";
    
    $studentData = $security->getStudentData();
    echo "<h3>Student Data</h3>";
    echo "<pre>";
    print_r($studentData);
    echo "</pre>";
    
    if ($studentData && isset($studentData['class_id'])) {
        echo "<div class='alert alert-info'>Class ID found: " . $studentData['class_id'] . "</div>";
        
        // Test database connection
        $db = $security->getDatabase();
        $testQuery = $db->fetchAll("SELECT COUNT(*) as count FROM timetables WHERE class_id = ?", [$studentData['class_id']]);
        
        echo "<h3>Database Query Test</h3>";
        echo "<p>Timetables for class " . $studentData['class_id'] . ": " . $testQuery[0]['count'] . "</p>";
        
        if ($testQuery[0]['count'] > 0) {
            echo "<div class='alert alert-success'>Timetable data exists! The page should work.</div>";
        } else {
            echo "<div class='alert alert-warning'>No timetable data for this class.</div>";
        }
    } else {
        echo "<div class='alert alert-danger'>No valid student data or class_id</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h3>Error in StudentSecurity:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Run <a href='/INES/quick_fix_timetable.php'>Quick Fix Timetable</a> to create data</li>";
echo "<li>Then visit <a href='/INES/student/timetable.php'>Student Timetable</a></li>";
echo "<li>If still not working, run <a href='/INES/debug_timetable.php'>Debug Timetable</a></li>";
echo "</ol>";
?>
