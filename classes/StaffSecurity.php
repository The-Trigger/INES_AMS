<?php
/**
 * Staff Security Class
 * Manages access control and data filtering for Staff
 */

// Prevent class redeclaration
if (!class_exists('StaffSecurity')) {

class StaffSecurity {
    private $db;
    private $userId;
    private $scope;
    private $userData;

    public function __construct() {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $this->db = new Database();
        $this->userId = $_SESSION['user_id'] ?? null;
        $this->loadUserData();
        $this->loadScope();
    }

    private function loadUserData() {
        if ($this->userId) {
            // Check if user has a staff role (using RoleAccess class)
            require_once __DIR__ . '/RoleAccess.php';
            
            $user = $this->db->fetchRow(
                "SELECT * FROM users WHERE id = ? AND status = 'active'",
                [$this->userId]
            );
            
            if (!$user) {
                header('Location: /INES/login.php?error=invalid_access');
                exit();
            }
            
            // Check if role is a staff role
            if (!RoleAccess::isStaffRole($user['role'])) {
                header('Location: /INES/login.php?error=invalid_access');
                exit();
            }
            
            $this->userData = $user;
        }
    }

    private function loadScope() {
        if ($this->userId) {
            $scopeData = $this->db->fetchRow(
                "SELECT scope_type, scope_id FROM staff_assignments WHERE user_id = ?",
                [$this->userId]
            );
            
            if ($scopeData) {
                $this->scope = [
                    'type' => $scopeData['scope_type'],
                    'id' => $scopeData['scope_id'],
                    'data' => $this->getScopeData($scopeData['scope_type'], $scopeData['scope_id'])
                ];
            } else {
                $this->scope = ['type' => 'limited', 'id' => null, 'data' => null];
            }
        }
    }

    private function getScopeData($type, $id) {
        if (!$id) return null;

        switch ($type) {
            case 'department':
                return $this->db->fetchRow(
                    "SELECT * FROM departments WHERE id = ?",
                    [$id]
                );
            case 'faculty':
                return $this->db->fetchRow(
                    "SELECT * FROM faculties WHERE id = ?",
                    [$id]
                );
            default:
                return null;
        }
    }

    public function getCurrentUser() {
        return $this->userData;
    }

    public function getAssignedScope() {
        return $this->scope;
    }

    public function getDatabase() {
        return $this->db;
    }

    public function validateAccess($requiredScope = null) {
        if (!$this->userData) {
            return false;
        }

        if ($requiredScope && $this->scope['type'] !== $requiredScope) {
            return false;
        }

        return true;
    }
} // End of StaffSecurity class

} // End of class_exists check
