<?php
/**
 * Lecturer Security Class
 * Manages access control and data filtering for Lecturers
 */

// Prevent class redeclaration
if (!class_exists('LecturerSecurity')) {

class LecturerSecurity extends StaffSecurity {
    public function __construct() {
        parent::__construct();
    }

    public function validateAccess($requiredScope = null) {
        $user = $this->getCurrentUser();
        if (!$user || !in_array($user['role'], ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'])) {
            header('Location: /INES/login.php?error=invalid_access');
            exit();
        }
        return true;
    }

    public function canAccess($resourceType, $resourceId) {
        $user = $this->getCurrentUser();
        if (!$user) return false;

        $db = $this->getDatabase();
        switch ($resourceType) {
            case 'module':
                $isAssigned = $db->fetchRow(
                    "SELECT 1 FROM lecturer_modules WHERE lecturer_id = ? AND module_id = ?",
                    [$user['id'], $resourceId]
                );
                return !empty($isAssigned);
            default:
                return false;
        }
    }

    public function getAssignedModules($activeOnly = false) {
        $user = $this->getCurrentUser();
        if (!$user) return [];

        $db = $this->getDatabase();
        $sql = "SELECT m.* FROM modules m
                JOIN lecturer_modules lm ON m.id = lm.module_id
                WHERE lm.lecturer_id = ?";
        
        if ($activeOnly) {
            $sql .= " AND m.status = 'active'";
        }
        
        return $db->fetchAll($sql, [$user['id']]);
    }

    public function getAssignedClasses($activeOnly = false) {
        $user = $this->getCurrentUser();
        if (!$user) return [];

        $db = $this->getDatabase();
        $sql = "SELECT DISTINCT c.* FROM classes c
                JOIN modules m ON c.id = m.class_id
                JOIN lecturer_modules lm ON m.id = lm.module_id
                WHERE lm.lecturer_id = ?";
        
        if ($activeOnly) {
            $sql .= " AND c.status = 'active'";
        }
        
        return $db->fetchAll($sql, [$user['id']]);
    }
}

}
