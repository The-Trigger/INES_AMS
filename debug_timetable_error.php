<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Debug Timetable Error</h1>";

// Check if user is logged in
echo "<h2>Session Check</h2>";
if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-danger'>No user_id in session. Please log in first.</div>";
    echo "<p><a href='/INES/login.php'>Go to Login</a></p>";
    exit();
} else {
    echo "<div class='alert alert-success'>User logged in: " . $_SESSION['user_id'] . "</div>";
}

// Try to load required files
echo "<h2>Loading Files</h2>";
try {
    require_once 'config/config.php';
    echo "<div class='alert alert-success'>config.php loaded</div>";
    
    require_once 'classes/Database.php';
    echo "<div class='alert alert-success'>Database.php loaded</div>";
    
    require_once 'classes/StudentSecurity.php';
    echo "<div class='alert alert-success'>StudentSecurity.php loaded</div>";
    
    require_once 'includes/header.php';
    echo "<div class='alert alert-success'>header.php loaded</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error loading files: " . $e->getMessage() . "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    exit();
}

// Try to create security object
echo "<h2>StudentSecurity Object</h2>";
try {
    $security = new StudentSecurity();
    echo "<div class='alert alert-success'>StudentSecurity object created</div>";
    
    $currentUser = $security->getCurrentUser();
    echo "<div class='alert alert-info'>Current user data loaded</div>";
    
    $studentData = $security->getStudentData();
    echo "<div class='alert alert-info'>Student data loaded</div>";
    
    echo "<h3>Student Data:</h3>";
    echo "<pre>";
    print_r($studentData);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error with StudentSecurity: " . $e->getMessage() . "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

// Try database connection
echo "<h2>Database Connection</h2>";
try {
    $db = new Database();
    echo "<div class='alert alert-success'>Database connection established</div>";
    
    // Test query
    $test = $db->fetchAll("SELECT 1 as test");
    echo "<div class='alert alert-success'>Test query successful</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Database error: " . $e->getMessage() . "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

// Check for JavaScript errors
echo "<h2>JavaScript Check</h2>";
echo "<p>The 'Uncaught (in promise) Object' error typically occurs when:</p>";
echo "<ul>";
echo "<li>JavaScript fetch() or async/await operations fail</li>";
echo "<li>Promise is rejected but not caught</li>";
echo "<li>API endpoints return errors</li>";
echo "<li>CORS issues with fetch requests</li>";
echo "</ul>";

// Check if there are any AJAX calls in the page
echo "<h2>Recommended Fixes</h2>";
echo "<ol>";
echo "<li>Check browser console (F12) for detailed error message</li>";
echo "<li>Look for failed network requests in Network tab</li>";
echo "<li>Ensure all API endpoints are working</li>";
echo "<li>Check for missing JavaScript dependencies</li>";
echo "</ol>";

echo "<p><a href='/INES/student/timetable.php'>Try loading timetable again</a></p>";
?>
