<?php
// Simple test to check exams without authentication
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

echo "<h2>Exam Debug Test</h2>";

// Check all exams
$allExams = $db->fetchAll("
    SELECT e.id, e.name, e.exam_date, e.start_time,
           m.name as module_name, m.code as module_code,
           m.department_id as module_department_id,
           d.name as department_name
    FROM exams e
    JOIN modules m ON e.module_id = m.id
    LEFT JOIN departments d ON m.department_id = d.id
    ORDER BY e.exam_date, e.start_time
");

echo "<h3>All Exams:</h3>";
if (empty($allExams)) {
    echo "<p>No exams found in database.</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Exam ID</th><th>Exam Name</th><th>Date</th><th>Time</th><th>Module</th><th>Department</th></tr>";
    foreach ($allExams as $exam) {
        echo "<tr>";
        echo "<td>" . $exam['id'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['name']) . "</td>";
        echo "<td>" . $exam['exam_date'] . "</td>";
        echo "<td>" . $exam['start_time'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['module_code'] . ' - ' . $exam['module_name']) . "</td>";
        echo "<td>" . $exam['module_department_id'] . ' - ' . htmlspecialchars($exam['department_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check departments
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY id");
echo "<h3>Departments:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th></tr>";
foreach ($departments as $dept) {
    echo "<tr>";
    echo "<td>" . $dept['id'] . "</td>";
    echo "<td>" . htmlspecialchars($dept['name']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test the exact query from get_exams.php for department 1
echo "<h3>Test Query for Department 1:</h3>";
$dept1Exams = $db->fetchAll("
    SELECT e.id, e.name, e.exam_date, e.start_time, e.duration,
           m.name as module_name, m.code as module_code,
           c.name as class_name, r.name as room_name
    FROM exams e
    JOIN modules m ON e.module_id = m.id
    LEFT JOIN classes c ON e.module_id IN (SELECT module_id FROM class_modules WHERE class_id = c.id)
    LEFT JOIN rooms r ON e.room_id = r.id
    WHERE m.department_id = ?
    ORDER BY e.exam_date, e.start_time
", [1]);

if (empty($dept1Exams)) {
    echo "<p>No exams found for department 1.</p>";
} else {
    echo "<p>Found " . count($dept1Exams) . " exams for department 1:</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Exam ID</th><th>Name</th><th>Date</th><th>Time</th><th>Module</th></tr>";
    foreach ($dept1Exams as $exam) {
        echo "<tr>";
        echo "<td>" . $exam['id'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['name']) . "</td>";
        echo "<td>" . $exam['exam_date'] . "</td>";
        echo "<td>" . $exam['start_time'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['module_code'] . ' - ' . $exam['module_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test for department 2
echo "<h3>Test Query for Department 2:</h3>";
$dept2Exams = $db->fetchAll("
    SELECT e.id, e.name, e.exam_date, e.start_time, e.duration,
           m.name as module_name, m.code as module_code,
           c.name as class_name, r.name as room_name
    FROM exams e
    JOIN modules m ON e.module_id = m.id
    LEFT JOIN classes c ON e.module_id IN (SELECT module_id FROM class_modules WHERE class_id = c.id)
    LEFT JOIN rooms r ON e.room_id = r.id
    WHERE m.department_id = ?
    ORDER BY e.exam_date, e.start_time
", [2]);

if (empty($dept2Exams)) {
    echo "<p>No exams found for department 2.</p>";
} else {
    echo "<p>Found " . count($dept2Exams) . " exams for department 2:</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Exam ID</th><th>Name</th><th>Date</th><th>Time</th><th>Module</th></tr>";
    foreach ($dept2Exams as $exam) {
        echo "<tr>";
        echo "<td>" . $exam['id'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['name']) . "</td>";
        echo "<td>" . $exam['exam_date'] . "</td>";
        echo "<td>" . $exam['start_time'] . "</td>";
        echo "<td>" . htmlspecialchars($exam['module_code'] . ' - ' . $exam['module_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>
