<?php
/**
 * Role-Based Access Control Class
 * Manages feature access based on user roles
 */

// Prevent class redeclaration
if (!class_exists('RoleAccess')) {

class RoleAccess {
    private static $roleFeatures = [
        // Department Secretary
        'department_secretary' => [
            'dashboard',
            'drafts',
            'submissions',
            'students',
            'lecturers',
            'timetable',
            'attendance',
            'classes',
            'modules',
            'reports',
            'notices',
            'messages',
            'profile'
        ],
        
        // Faculty Secretary
        'faculty_secretary' => [
            'dashboard',
            'drafts',
            'submissions',
            'students',
            'lecturers',
            'timetable',
            'attendance',
            'classes',
            'modules',
            'reports',
            'notices',
            'messages',
            'profile'
        ],
        
        // Finance Secretary
        'finance_secretary' => [
            'dashboard',
            'students',
            'classes',
            'finance',
            'fees',
            'payments',
            'examinations',
            'fee_structure',
            'messages',
            'notices',
            'reports',
            'profile'
        ],
        
        // Finance Assistant
        'finance_assistant' => [
            'dashboard',
            'students',
            'classes',
            'finance',
            'fees',
            'payments',
            'examinations',
            'fee_structure',
            'messages',
            'notices',
            'reports',
            'profile'
        ],
        
        // Finance (Full Access)
        'finance' => [
            'dashboard',
            'students',
            'classes',
            'finance',
            'fees',
            'payments',
            'examinations',
            'fee_structure',
            'messages',
            'notices',
            'reports',
            'profile'
        ],
        
        // Lecturer
        'lecturer' => [
            'dashboard',
            'attendance',
            'students',
            'timetable',
            'modules',
            'assignments',
            'grades',
            'reports',
            'notices',
            'profile'
        ],
        
        // Examinator
        'examinator' => [
            'dashboard',
            'examinations',
            'students',
            'grades',
            'classes',
            'reports',
            'profile'
        ],
        
        // Lecturer Supervisor
        'lecturer_supervisor' => [
            'dashboard',
            'attendance',
            'students',
            'timetable',
            'modules',
            'assignments',
            'grades',
            'lecturers',
            'reports',
            'notices',
            'profile'
        ],
        
        // Blog Manager / Content Manager
        'blog_manager' => [
            'dashboard',
            'blog',
            'news',
            'events',
            'gallery',
            'notices',
            'profile'
        ],
        
        // Internal Security Officer
        'internal_security_officer' => [
            'dashboard',
            'security',
            'logs',
            'users',
            'devices',
            'reports',
            'profile'
        ],
        
        // Student Supporter
        'student_supporter' => [
            'dashboard',
            'students',
            'attendance',
            'reports',
            'notices',
            'profile'
        ],
        
        // ICT Director
        'ict_director' => [
            'dashboard',
            'ict',
            'devices',
            'systems',
            'reports',
            'profile'
        ],
        
        // Director of Academics and Registration
        'director_academics' => [
            'dashboard',
            'academics',
            'students',
            'classes',
            'lecturers',
            'modules',
            'timetable',
            'examinations',
            'messages',
            'notices',
            'reports',
            'registration',
            'profile'
        ],
        
        // Director of Laboratories
        'director_laboratories' => [
            'dashboard',
            'laboratories',
            'devices',
            'equipment',
            'reports',
            'profile'
        ],
        
        // Legacy roles (for backward compatibility)
        'staff' => [
            'dashboard',
            'drafts',
            'submissions',
            'students',
            'lecturers',
            'timetable',
            'attendance',
            'notices',
            'reports',
            'profile'
        ],
        
        // 'Lecturer' and 'bursar' removed (use 'lecturer' and 'finance' respectively)
        
        'department_head' => [
            'dashboard',
            'department',
            'classes',
            'lecturers',
            'students',
            'modules',
            'timetable',
            'attendance',
            'examinations',
            'reports',
            'notices',
            'messages',
            'profile'
        ],
        
        'faculty_head' => [
            'dashboard',
            'faculty',
            'departments',
            'classes',
            'lecturers',
            'students',
            'modules',
            'timetable',
            'attendance',
            'examinations',
            'reports',
            'profile'
        ]
    ];
    
    /**
     * Check if user has access to a feature
     */
    public static function hasAccess($userRole, $feature) {
        if (!isset(self::$roleFeatures[$userRole])) {
            return false;
        }
        
        return in_array($feature, self::$roleFeatures[$userRole]);
    }
    
    /**
     * Get all features for a role
     */
    public static function getFeatures($userRole) {
        return self::$roleFeatures[$userRole] ?? [];
    }
    
    /**
     * Check if role is a staff role (should use staff panel)
     */
    public static function isStaffRole($role) {
        $staffRoles = [
            'staff',
            'department_secretary',
            'faculty_secretary',
            'finance_secretary',
            'lecturer',
            'examinator',
            'lecturer_supervisor',
            'blog_manager',
            'internal_security_officer',
            'finance_assistant',
            'finance',
            'student_supporter',
            'ict_director',
            'director_academics',
            'director_laboratories',
            'faculty_head',
            'department_head'
        ];
        
        return in_array($role, $staffRoles);
    }
    
    /**
     * Get role display name
     */
    public static function getRoleDisplayName($role) {
        if (!is_string($role) || empty($role)) {
            return 'Unknown Role';
        }
        
        $displayNames = [
            'department_secretary' => 'Department Secretary',
            'faculty_secretary' => 'Faculty Secretary',
            'finance_secretary' => 'Finance Secretary',
            'lecturer' => 'Lecturer',
            'examinator' => 'Examinator',
            'lecturer_supervisor' => 'Lecturer Supervisor',
            'blog_manager' => 'Blog/Content Manager',
            'internal_security_officer' => 'Internal Security Officer',
            'finance_assistant' => 'Finance Assistant',
            'finance' => 'Finance Officer',
            'student_supporter' => 'Student Supporter',
            'ict_director' => 'Director of ICT',
            'director_academics' => 'Director of Academics & Registration',
            'director_laboratories' => 'Director of Laboratories',
            'staff' => 'Staff',
            'faculty_head' => 'Faculty Head',
            'department_head' => 'Department Head'
        ];
        
        return $displayNames[$role] ?? ucfirst(str_replace('_', ' ', $role));
    }
} // End of RoleAccess class

} // End of class_exists check
