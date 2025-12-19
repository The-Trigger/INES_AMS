<?php
/**
 * Student Security Class
 * Manages access control and data filtering for Students
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/RoleAccess.php';

// Prevent class redeclaration
if (!class_exists('StudentSecurity')) {

class StudentSecurity {
    private $db;
    private $auth;
    private $userId;
    private $userData;
    private $studentId;
    private $studentData;
    private $classId;
    private $classData;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $this->db = new Database();
        $this->auth = new Auth();
        $this->userId = $_SESSION['user_id'] ?? null;
        
        $this->loadUserData();
        $this->loadStudentData();
        $this->loadClassData();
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
        
        // Check if user has student role
        if ($user['role'] !== 'student') {
            $this->redirectToLogin('Access denied: Not a student');
        }
        
        $this->userData = $user;
    }

    /**
     * Load student data
     */
    private function loadStudentData() {
        $student = $this->db->fetchRow(
            "SELECT s.*, 
                    c.id as class_id, c.name as class_name, c.code as class_code,
                    d.id as department_id, d.name as department_name,
                    f.id as faculty_id, f.name as faculty_name
             FROM students s
             LEFT JOIN classes c ON s.class_id = c.id
             LEFT JOIN departments d ON c.department_id = d.id
             LEFT JOIN faculties f ON d.faculty_id = f.id
             WHERE s.user_id = ? AND s.status = 'active'",
            [$this->userId]
        );
        
        if (!$student) {
            $this->redirectToLogin('Student record not found or inactive');
        }
        
        $this->studentId = $student['id'];
        $this->classId = $student['class_id'];
        $this->studentData = $student;
    }

    /**
     * Load class data
     */
    private function loadClassData() {
        if (!$this->classId) {
            return;
        }
        
        $class = $this->db->fetchRow(
            "SELECT c.*, 
                    d.id as department_id, d.name as department_name,
                    f.id as faculty_id, f.name as faculty_name
             FROM classes c
             LEFT JOIN departments d ON c.department_id = d.id
             LEFT JOIN faculties f ON d.faculty_id = f.id
             WHERE c.id = ? AND c.status = 'active'",
            [$this->classId]
        );
        
        if ($class) {
            $this->classData = $class;
        }
    }

    /**
     * Validate access to student panel
     */
    public function validateAccess() {
        if (!$this->userData || !$this->studentId) {
            $this->redirectToLogin('Invalid access');
        }
        return true;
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
     * Get student data
     */
    public function getStudentData() {
        return $this->studentData;
    }

    /**
     * Get student ID
     */
    public function getStudentId() {
        return $this->studentId;
    }

    /**
     * Get class ID
     */
    public function getClassId() {
        return $this->classId;
    }

    /**
     * Get class data
     */
    public function getClassData() {
        return $this->classData;
    }

    /**
     * Get department ID
     */
    public function getDepartmentId() {
        return $this->classData['department_id'] ?? null;
    }

    /**
     * Get department name
     */
    public function getDepartmentName() {
        return $this->classData['department_name'] ?? null;
    }

    /**
     * Get faculty ID
     */
    public function getFacultyId() {
        return $this->classData['faculty_id'] ?? null;
    }

    /**
     * Get faculty name
     */
    public function getFacultyName() {
        return $this->classData['faculty_name'] ?? null;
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
        return RoleAccess::hasAccess('student', $feature);
    }

    /**
     * Get student-scoped WHERE clause for queries
     */
    public function getStudentWhereClause($tableAlias = '') {
        $prefix = $tableAlias ? $tableAlias . '.' : '';
        return $prefix . "student_id = " . $this->studentId;
    }

    /**
     * Validate if a resource belongs to student's class
     */
    public function validateClassResource($resourceType, $resourceId) {
        $queries = [
            'module' => "SELECT id FROM modules WHERE id = ? AND (class_id = ? OR id IN (SELECT module_id FROM module_assignments WHERE class_id = ?))",
            'assignment' => "SELECT id FROM assignments WHERE id = ? AND module_id IN (SELECT id FROM modules WHERE class_id = ? OR id IN (SELECT module_id FROM module_assignments WHERE class_id = ?))",
            'timetable' => "SELECT id FROM timetables WHERE id = ? AND class_id = ?",
        ];
        
        if (!isset($queries[$resourceType])) {
            return false;
        }
        
        $result = $this->db->fetchRow($queries[$resourceType], [$resourceId, $this->classId, $this->classId]);
        return $result !== null;
    }

    /**
     * Get student's modules
     */
    public function getStudentModules() {
        return $this->db->fetchAll(
            "SELECT DISTINCT m.* FROM modules m
             WHERE m.class_id = ? OR m.id IN (
                SELECT module_id FROM module_assignments WHERE class_id = ?
             )
             ORDER BY m.name",
            [$this->classId, $this->classId]
        );
    }

    /**
     * Get student's assignments
     */
    public function getStudentAssignments() {
        return $this->db->fetchAll(
            "SELECT a.*, m.name as module_name, m.code as module_code
             FROM assignments a
             JOIN modules m ON a.module_id = m.id
             WHERE m.class_id = ? OR m.id IN (
                SELECT module_id FROM module_assignments WHERE class_id = ?
             )
             ORDER BY a.due_date DESC",
            [$this->classId, $this->classId]
        );
    }

    /**
     * Get student's timetable
     */
    public function getStudentTimetable() {
        return $this->db->fetchAll(
            "SELECT t.*, m.name as module_name, m.code as module_code,
                    CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                    r.name as room_name, r.number as room_number
             FROM timetables t
             JOIN modules m ON t.module_id = m.id
             LEFT JOIN lecturers l ON t.lecturer_id = l.id
             LEFT JOIN users u ON l.user_id = u.id
             LEFT JOIN rooms r ON t.room_id = r.id
             WHERE t.class_id = ?
             ORDER BY t.day_of_week, t.start_time",
            [$this->classId]
        );
    }

    /**
     * Get assigned modules for student
     */
    public function getAssignedModules($withDetails = false) {
        if ($withDetails) {
            return $this->db->fetchAll(
                "SELECT DISTINCT m.* FROM modules m
                 WHERE m.class_id = ? OR m.id IN (
                    SELECT module_id FROM module_assignments WHERE class_id = ?
                 )
                 ORDER BY m.name",
                [$this->classId, $this->classId]
            );
        }
        return $this->getStudentModules();
    }

    /**
     * Get assignments for student
     */
    public function getAssignments($moduleId = null, $status = null) {
        $query = "SELECT a.*, m.name as module_name, m.code as module_code
                  FROM assignments a
                  JOIN modules m ON a.module_id = m.id
                  WHERE (m.class_id = ? OR m.id IN (
                     SELECT module_id FROM module_assignments WHERE class_id = ?
                  ))";
        
        $params = [$this->classId, $this->classId];
        
        if ($moduleId) {
            $query .= " AND a.module_id = ?";
            $params[] = $moduleId;
        }
        
        if ($status) {
            $query .= " AND a.status = ?";
            $params[] = $status;
        }
        
        $query .= " ORDER BY a.due_date DESC";
        
        return $this->db->fetchAll($query, $params);
    }

    /**
     * Get attendance records for student
     */
    public function getAttendanceRecords($moduleId = null, $startDate = null, $endDate = null) {
        try {
            $query = "SELECT a.*, m.name as module_name, m.code as module_code,
                             c.name as class_name
                      FROM attendance_logs a
                      LEFT JOIN modules m ON a.module_id = m.id
                      LEFT JOIN classes c ON a.class_id = c.id
                      WHERE a.user_id = ?";
            
            $params = [$this->userId];
            
            if ($moduleId) {
                $query .= " AND a.module_id = ?";
                $params[] = $moduleId;
            }
            
            if ($startDate) {
                $query .= " AND DATE(a.check_in_time) >= ?";
                $params[] = $startDate;
            }
            
            if ($endDate) {
                $query .= " AND DATE(a.check_in_time) <= ?";
                $params[] = $endDate;
            }
            
            $query .= " ORDER BY a.check_in_time DESC";
            
            return $this->db->fetchAll($query, $params);
        } catch (Exception $e) {
            // Return empty array if attendance table doesn't exist
            return [];
        }
    }

    /**
     * Get payment status for student
     */
    public function getPaymentStatus() {
        try {
            $payments = $this->db->fetchAll(
                "SELECT p.*
                 FROM payments p
                 WHERE p.student_id = ?
                 ORDER BY p.created_at DESC",
                [$this->studentId]
            );
            
            $totalDue = 0;
            $totalPaid = 0;
            $status = 'active';
            
            foreach ($payments as $payment) {
                if ($payment['status'] === 'completed') {
                    $totalPaid += $payment['amount'] ?? 0;
                } else if ($payment['status'] === 'pending') {
                    $totalDue += $payment['amount'] ?? 0;
                }
            }
            
            return [
                'total_due' => $totalDue,
                'total_paid' => $totalPaid,
                'balance' => $totalDue, // Alias for compatibility
                'status' => $status,
                'payments' => $payments
            ];
        } catch (Exception $e) {
            // Return default status if payments table doesn't exist
            return [
                'total_due' => 0,
                'total_paid' => 0,
                'balance' => 0,
                'status' => 'active',
                'payments' => []
            ];
        }
    }

    /**
     * Get grades for student
     */
    public function getGrades() {
        try {
            return $this->db->fetchAll(
                "SELECT g.*, m.name as module_name, m.code as module_code,
                        CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                 FROM grades g
                 LEFT JOIN modules m ON g.module_id = m.id
                 LEFT JOIN users u ON g.created_by = u.id
                 WHERE g.student_id = ?
                 ORDER BY g.created_at DESC",
                [$this->studentId]
            );
        } catch (Exception $e) {
            // Return empty array if grades table doesn't exist or query fails
            return [];
        }
    }

    /**
     * Check if student is eligible for exams
     */
    public function isEligibleForExams() {
        try {
            // Check payment status - no pending payments
            $paymentStatus = $this->getPaymentStatus();
            if ($paymentStatus['total_due'] > 0) {
                return false; // Has outstanding payments
            }

            // Check attendance - minimum 75% attendance required
            $recentAttendance = $this->getAttendanceRecords(null, date('Y-m-d', strtotime('-60 days')), date('Y-m-d'));
            if (empty($recentAttendance)) {
                return true; // No attendance data, allow exam
            }

            $totalAttendance = count($recentAttendance);
            $presentCount = 0;
            
            foreach ($recentAttendance as $record) {
                if (in_array($record['status'], ['present', 'late', 'partial'])) {
                    $presentCount++;
                }
            }

            $attendancePercentage = ($presentCount / $totalAttendance) * 100;
            if ($attendancePercentage < 75) {
                return false; // Attendance below 75%
            }

            // Check academic standing
            $userData = $this->userData;
            if ($userData['status'] !== 'active') {
                return false; // Student account is not active
            }

            return true; // Eligible for exams
        } catch (Exception $e) {
            // If any error occurs, assume eligible to be safe
            return true;
        }
    }
} // End of StudentSecurity class

} // End of class_exists check
