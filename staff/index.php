<?php
/**
 * Staff Panel Index - Smart Router
 * Routes users to their role-specific directories
 */

require_once '../config/config.php';

// Validate staff access
validateStaffAccess();

// Get current user information
$security = new StaffSecurity();
$user = $security->getCurrentUser();
$role = strtolower($user['role'] ?? 'staff');

// Role to directory mapping
$roleDirectoryMap = [
    // Department roles
    'department_head' => 'department',
    'department_secretary' => 'department',

    // ICT roles
    'ict_director' => 'ict',

    // Examination roles
    'examinator' => 'examination',

    // Finance roles
    'finance' => 'finance',
    'finance_secretary' => 'finance',
    'finance_assistant' => 'finance',

    // Faculty roles
    'faculty_head' => 'faculty',
    'faculty_secretary' => 'faculty',
    'dean' => 'faculty',

    // Laboratory roles
    'director_laboratories' => 'laboratory',

    // Lecturer roles
    'lecturer' => 'lecturer',
    'senior_lecturer' => 'lecturer',
    'head_lecturer' => 'lecturer',

    // Academic/Registration roles
    'director_academics' => 'registration',

    // Student support roles
    'student_supporter' => 'student-support',

    // Supervisor roles
    'lecturer_supervisor' => 'supervisor',

    // Blog/Content roles
    'blog_manager' => 'blog',

    // Security roles
    'internal_security_officer' => 'security',

    // Generic staff
    'staff' => 'general',
];

// Get the directory for this role (default to general)
$directory = $roleDirectoryMap[$role] ?? 'general';

// Log the routing for debugging
logActivity($user['id'], 'staff_routing', "Routed to {$directory} directory based on role: {$role}");

// Redirect to role-specific dashboard
header("Location: {$directory}/dashboard.php");
exit;
?>
