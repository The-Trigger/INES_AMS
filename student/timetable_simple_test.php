<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Simple Timetable Test</h1>";

// Check if user is logged in
echo "<h2>Session Check</h2>";
echo "<pre>";
echo "Session data:\n";
print_r($_SESSION);
echo "</pre>";

if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-danger'>No user_id in session. Please log in first.</div>";
    exit();
}

// Load required files
require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/StudentSecurity.php';

try {
    // Create security object
    $security = new StudentSecurity();
    
    // Get user and student data
    $currentUser = $security->getCurrentUser();
    $studentData = $security->getStudentData();
    
    echo "<h2>User Data</h2>";
    echo "<pre>";
    echo "Current User:\n";
    print_r($currentUser);
    echo "\n\nStudent Data:\n";
    print_r($studentData);
    echo "</pre>";
    
    // Check class_id
    $classId = $studentData['class_id'] ?? 0;
    echo "<h2>Class ID: " . htmlspecialchars($classId) . "</h2>";
    
    if ($classId == 0) {
        echo "<div class='alert alert-warning'>Student has no class_id assigned!</div>";
    } else {
        // Query timetables directly
        $db = new Database();
        $timetables = $db->fetchAll("SELECT * FROM timetables WHERE class_id = ? AND status = 'active' LIMIT 5", [$classId]);
        
        echo "<h2>Timetable Records (First 5)</h2>";
        echo "<pre>";
        print_r($timetables);
        echo "</pre>";
        
        echo "<h3>Found " . count($timetables) . " timetable records</h3>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h3>Error:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}
?>
