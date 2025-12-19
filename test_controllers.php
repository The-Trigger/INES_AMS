<?php
// Test the controllers directly
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simulate user login for testing
$_SESSION['user_id'] = 63; // Test student user ID

echo "<h1>Controller Tests</h1>";

// Test notification controller
echo "<h2>Testing Notification Controller</h2>";
echo "<iframe src='student/controllers/notificationController.php?action=getUnread' width='100%' height='200'></iframe>";

// Test assignment controller
echo "<h2>Testing Assignment Controller</h2>";
echo "<iframe src='student/controllers/assignmentController.php?action=checkUpdates' width='100%' height='200'></iframe>";

// Test message controller
echo "<h2>Testing Message Controller</h2>";
echo "<iframe src='student/controllers/messageController.php?action=checkNew' width='100%' height='200'></iframe>";

echo "<p>If you see JSON responses above, the controllers are working. If you see errors, check the error messages.</p>";
?>
