<?php
/**
 * Department Head (HoD) Security Class
 * Manages access control and data filtering for Department Heads
 */

require_once __DIR__ . '/RoleAccess.php';

// Prevent class redeclaration
if (!class_exists('HoDSecurity')) {

class HoDSecurity {
    private $db;
    private $auth;
    private $userId;
    private $userData;
    private $departmentId;
    private $departmentData;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $this->db = new Database();
        $this->auth = new Auth();
        $this->userId = $_SESSION['user_id'] ?? null;
        
        $this->loadUserData();
        $this->loadDepartmentData();
        $this->validateAccess();
    }

    /**
     * Load current user data
     */
    private function loadUserData() {
        if (!$this->userId) {
            $this->redirectToLogin('No user session found');
        }
        
        $user = $this->db->fetchRow(
            "SELECT * FROM users WHERE id = ? AND status = 'active'",
            [$this->userId]
        );
        
        if (!$user) {
            $this->redirectToLogin('User not found or inactive');
        }
        
        // Check if user has department_head role
        if ($user['role'] !== 'department_head') {
            $this->redirectToLogin('Access denied: Not a Department Head');
        }
        
        $this->userData = $user;
    }

    /**
     * Load department data for the HoD
     */
    private function loadDepartmentData() {
        // Try to find department by HoD email
        $department = $this->db->fetchRow(
            "SELECT d.*, f.name as faculty_name, f.id as faculty_id 
             FROM departments d
             LEFT JOIN faculties f ON d.faculty_id = f.id
             WHERE d.hod_email = ? AND d.status = 'active'",
            [$this->userData['email']]
        );
        
        if (!$department) {
            // Try to find by user_id in lecturers table (if HoD is also a lecturer)
            $lecturer = $this->db->fetchRow(
                "SELECT department_id FROM lecturers WHERE user_id = ? AND status = 'active'",
                [$this->userId]
            );
            
            if ($lecturer) {
                $department = $this->db->fetchRow(
                    "SELECT d.*, f.name as faculty_name, f.id as faculty_id 
                     FROM departments d
                     LEFT JOIN faculties f ON d.faculty_id = f.id
                     WHERE d.id = ? AND d.status = 'active'",
                    [$lecturer['department_id']]
                );
            }
        }
        
        if (!$department) {
            $this->redirectToLogin('No department assigned to this HoD');
        }
        
        $this->departmentId = $department['id'];
        $this->departmentData = $department;
    }

    /**
     * Validate access to HoD panel
     */
    public function validateAccess() {
        if (!$this->userData || !$this->departmentId) {
            $this->redirectToLogin('Invalid access');
        }
    }

    /**
     * Redirect to login with error message
     */
    private function redirectToLogin($message = '') {
        $errorParam = $message ? '?error=' . urlencode($message) : '';
        header('Location: /INES/login.php' . $errorParam);
        exit();
    }

    /**
     * Get current user data
     */
    public function getCurrentUser() {
        return $this->userData;
    }

    /**
     * Get assigned department ID
     */
    public function getDepartmentId() {
        return $this->departmentId;
    }

    /**
     * Get assigned department data
     */
    public function getDepartmentData() {
        return $this->departmentData;
    }

    /**
     * Get database instance
     */
    public function getDatabase() {
        return $this->db;
    }

    /**
     * Check if user has access to a specific feature
     */
    public function hasAccess($feature) {
        return RoleAccess::hasAccess('department_head', $feature);
    }

    /**
     * Get department-scoped WHERE clause for queries
     */
    public function getDepartmentWhereClause($tableAlias = '') {
        $prefix = $tableAlias ? $tableAlias . '.' : '';
        return $prefix . "department_id = " . $this->departmentId;
    }

    /**
     * Validate if a resource belongs to HoD's department
     */
    public function validateDepartmentResource($resourceType, $resourceId) {
        $queries = [
            'student' => "SELECT id FROM students WHERE id = ? AND class_id IN (SELECT id FROM classes WHERE department_id = ?)",
            'class' => "SELECT id FROM classes WHERE id = ? AND department_id = ?",
            'lecturer' => "SELECT id FROM lecturers WHERE id = ? AND department_id = ?",
            'module' => "SELECT id FROM modules WHERE id = ? AND department_id = ?",
        ];
        
        if (!isset($queries[$resourceType])) {
            return false;
        }
        
        $result = $this->db->fetchRow($queries[$resourceType], [$resourceId, $this->departmentId]);
        return $result !== null;
    }
} // End of HoDSecurity class

} // End of class_exists check

