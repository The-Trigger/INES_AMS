<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/HODSecurity.php';

$db = new Database();
$hodSecurity = new HODSecurity($db);

// Check if user is authenticated
if (!$hodSecurity->isAuthenticated()) {
    echo "User not authenticated<br>";
    exit;
}

if (!$hodSecurity->isHOD()) {
    echo "User is not HOD<br>";
    exit;
}

$departmentId = $hodSecurity->getDepartmentId();
echo "HOD Department ID: " . $departmentId . "<br>";

// Get all exams without department filter
$allExams = $db->fetchAll("
    SELECT e.id, e.name, e.exam_date, e.start_time,
           m.name as module_name, m.code as module_code,
           m.department_id as module_department_id
    FROM exams e
    JOIN modules m ON e.module_id = m.id
    ORDER BY e.exam_date, e.start_time
");

echo "<h3>All Exams in Database:</h3>";
echo "<table border='1'>";
echo "<tr><th>Exam ID</th><th>Exam Name</th><th>Date</th><th>Time</th><th>Module</th><th>Module Department</th></tr>";
foreach ($allExams as $exam) {
    echo "<tr>";
    echo "<td>" . $exam['id'] . "</td>";
    echo "<td>" . htmlspecialchars($exam['name']) . "</td>";
    echo "<td>" . $exam['exam_date'] . "</td>";
    echo "<td>" . $exam['start_time'] . "</td>";
    echo "<td>" . htmlspecialchars($exam['module_code'] . ' - ' . $exam['module_name']) . "</td>";
    echo "<td>" . $exam['module_department_id'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Get exams for HOD's department
$hodExams = $db->fetchAll("
    SELECT e.id, e.name, e.exam_date, e.start_time,
           m.name as module_name, m.code as module_code,
           m.department_id as module_department_id
    FROM exams e
    JOIN modules m ON e.module_id = m.id
    WHERE m.department_id = ?
    ORDER BY e.exam_date, e.start_time
", [$departmentId]);

echo "<h3>Exams for HOD's Department (ID: $departmentId):</h3>";
if (empty($hodExams)) {
    echo "<p>No exams found for this department.</p>";
} else {
    echo "<table border='1'>";
    echo "<tr><th>Exam ID</th><th>Exam Name</th><th>Date</th><th>Time</th><th>Module</th><th>Module Department</th></tr>";
    foreach ($hodExams as $exam) {
        echo "<tr>";
        echo "<td>" . $exam['id'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['name']) . "</td>";
        echo "<td>" . $exam['exam_date'] . "</td>";
        echo "<td>" . $exam['start_time'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['module_code'] . ' - ' . $exam['module_name']) . "</td>";
        echo "<td>" . $exam['module_department_id'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Get all departments
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
echo "<h3>All Departments:</h3>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Name</th></tr>";
foreach ($departments as $dept) {
    echo "<tr>";
    echo "<td>" . $dept['id'] . "</td>";
    echo "<td>" . htmlspecialchars($dept['name']) . "</td>";
    echo "</tr>";
}
echo "</table>";
?>
