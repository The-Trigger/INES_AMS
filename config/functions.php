 <?php
/**
 * Utility Functions for Attendance Management System
 */

/**
 * Sanitize input data
 */
if (!function_exists('sanitize')) {
    function sanitize($data) {
        if (is_array($data)) {
            return array_map('sanitize', $data);
        }
        if ($data === null) {
            return '';
        }
        return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Validate email address
 */
if (!function_exists('isValidEmail')) {
    function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}

/**
 * Generate secure random token
 */
if (!function_exists('generateToken')) {
    function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
}

/**
 * Validate file upload
 */
if (!function_exists('validateFileUpload')) {
    function validateFileUpload($file, $allowedTypes = null, $maxSize = null) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'No file uploaded or invalid upload.'];
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'File upload error: ' . $file['error']];
        }
        
        $maxSize = $maxSize ?? MAX_FILE_SIZE;
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'message' => 'File size exceeds maximum allowed size.'];
        }
        
        if ($allowedTypes) {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $allowedTypes)) {
                return ['success' => false, 'message' => 'File type not allowed.'];
            }
        }
        
        return ['success' => true, 'message' => 'File validation passed.'];
    }
}

/**
 * Generate unique filename
 */
if (!function_exists('generateUniqueFilename')) {
    function generateUniqueFilename($originalName, $directory = '') {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $basename = pathinfo($originalName, PATHINFO_FILENAME);
        $basename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $basename);
        
        $filename = $basename . '.' . $extension;
        $counter = 1;
        
        while (file_exists($directory . $filename)) {
            $filename = $basename . '_' . $counter . '.' . $extension;
            $counter++;
        }
        
        return $filename;
    }
}

/**
 * Hash password securely
 */
if (!function_exists('hashPassword')) {
    function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

/**
 * Verify password
 */
if (!function_exists('verifyPassword')) {
    function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

/**
 * Send email helper (simple mail wrapper)
 */
if (!function_exists('sendEmail')) {
    function sendEmail($to, $subject, $htmlBody, $fromEmail = null) {
        $from = $fromEmail ?: getSetting('system_email') ?: SYSTEM_EMAIL_FALLBACK;
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: INES AMS <{$from}>\r\n";
        return @mail($to, $subject, $htmlBody, $headers);
    }
}

/**
 * Get application setting from DB
 */
if (!function_exists('getSetting')) {
    function getSetting($key) {
        try {
            $db = new Database();
            $row = $db->fetchRow("SELECT value FROM settings WHERE `key` = ?", [$key]);
            return $row ? $row['value'] : null;
        } catch (Exception $e) {
            return null;
        }
    }
}

/**
 * Build absolute URL helper
 */
if (!function_exists('appUrl')) {
    function appUrl($path = '') {
        $base = getSetting('app_url') ?: APP_URL;
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}

/**
 * Generate QR code data for student
 */
if (!function_exists('generateStudentQR')) {
    function generateStudentQR($student_id, $registration_number) {
        $data = [
            'type' => 'student',
            'id' => $student_id,
            'reg' => $registration_number,
            'timestamp' => time(),
            'hash' => hash('sha256', $student_id . $registration_number . JWT_SECRET)
        ];
        return base64_encode(json_encode($data));
    }
}

/**
 * Validate QR code data
 */
if (!function_exists('validateQR')) {
    function validateQR($qr_data) {
        try {
            $data = json_decode(base64_decode($qr_data), true);
            if (!$data || !isset($data['type'], $data['id'], $data['reg'], $data['hash'])) {
                return false;
            }
            
            $expected_hash = hash('sha256', $data['id'] . $data['reg'] . JWT_SECRET);
            return hash_equals($expected_hash, $data['hash']);
        } catch (Exception $e) {
            return false;
        }
    }
}

/**
 * Format date for display
 */
if (!function_exists('formatDate')) {
    function formatDate($date, $format = 'Y-m-d H:i:s') {
        if (empty($date)) return '';
        return date($format, strtotime($date));
    }
}

/**
 * Get time ago string
 */
if (!function_exists('timeAgo')) {
    function timeAgo($datetime) {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time/60) . ' minutes ago';
        if ($time < 86400) return floor($time/3600) . ' hours ago';
        if ($time < 2592000) return floor($time/86400) . ' days ago';
        if ($time < 31536000) return floor($time/2592000) . ' months ago';
        return floor($time/31536000) . ' years ago';
    }
}

/**
 * Generate slug from string
 */
if (!function_exists('generateSlug')) {
    function generateSlug($string) {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }
}

/**
 * Send JSON response
 */
if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $status_code = 200) {
        http_response_code($status_code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

/**
 * Check if user is logged in
 */
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

/**
 * Check if user has specific role
 */
if (!function_exists('hasRole')) {
    function hasRole($required_role) {
        if (!isLoggedIn()) return false;
        
        $user_role = $_SESSION['user_role'] ?? '';
        
        // Super admin has access to everything
        if ($user_role === 'super_admin') return true;
        
        // Check specific role
        if (is_array($required_role)) {
            return in_array($user_role, $required_role);
        }
        
        return $user_role === $required_role;
    }
}

/**
 * Redirect with message
 */
if (!function_exists('redirect')) {
    function redirect($url, $message = '', $type = 'info') {
        if (!empty($message)) {
            $_SESSION['flash_message'] = $message;
            $_SESSION['flash_type'] = $type;
        }
        
        // Clear any output buffer to prevent headers already sent error
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Location: ' . $url);
        exit;
    }
}

/**
 * Get and clear flash message
 */
if (!function_exists('getFlashMessage')) {
    function getFlashMessage() {
        if (isset($_SESSION['flash_message'])) {
            $raw = $_SESSION['flash_message'];

            // Support both formats: string or ['message' => ..., 'type' => ...]
            if (is_array($raw)) {
                $message = $raw['message'] ?? '';
                $type = $raw['type'] ?? 'info';
            } else {
                $message = $raw;
                $type = $_SESSION['flash_type'] ?? 'info';
            }

            // Clear stored flash entries
            unset($_SESSION['flash_message'], $_SESSION['flash_type']);

            // Ensure message is a string. If an array was stored accidentally, join its elements.
            if (is_array($message)) {
                // Flatten nested arrays and convert all values to strings
                $flat = [];
                $iterator = new RecursiveIteratorIterator(new RecursiveArrayIterator($message));
                foreach ($iterator as $val) {
                    $flat[] = (string)$val;
                }
                $message = trim(implode(' ', $flat));
            } else {
                // Cast other scalar types to string
                $message = (string)$message;
            }

            return ['message' => $message, 'type' => $type];
        }

        return null;
    }
}

/**
 * Generate academic year string
 */
if (!function_exists('generateAcademicYear')) {
    function generateAcademicYear($year = null) {
        $current_year = $year ?? date('Y');
        return $current_year . '-' . ($current_year + 1);
    }
}

/**
 * Get current academic year
 */
if (!function_exists('getCurrentAcademicYear')) {
    function getCurrentAcademicYear() {
        $month = (int)date('n');
        $year = (int)date('Y');
        
        // If we're in September or later, start new academic year
        if ($month >= 9) {
            return $year . '-' . ($year + 1);
        }
        
        // Otherwise we're in the previous academic year
        return ($year - 1) . '-' . $year;
    }
}

/**
 * Get current semester based on date
 */
if (!function_exists('getCurrentSemester')) {
    function getCurrentSemester() {
        $month = date('n');
        if ($month >= 9 || $month <= 1) {
            return 1; // First semester (September - January)
        } else {
            return 2; // Second semester (February - August)
        }
    }
}

/**
 * Calculate attendance percentage
 */
if (!function_exists('calculateAttendancePercentage')) {
    function calculateAttendancePercentage($present_count, $total_sessions) {
        if ($total_sessions == 0) return 0;
        return round(($present_count / $total_sessions) * 100, 2);
    }
}

/**
 * Get attendance status color
 */
if (!function_exists('getAttendanceStatusColor')) {
    function getAttendanceStatusColor($status) {
        switch (strtolower($status)) {
            case 'present': return 'success';
            case 'late': return 'warning';
            case 'partial': return 'info';
            case 'absent': return 'danger';
            default: return 'secondary';
        }
    }
}

/**
 * Get color class for device status
 */
if (!function_exists('getDeviceStatusColor')) {
    function getDeviceStatusColor($status) {
        switch (strtolower($status)) {
            case 'online': return 'success';
            case 'offline': return 'danger';
            case 'maintenance': return 'warning';
            default: return 'secondary';
        }
    }
}

/**
 * Log activity
 */
if (!function_exists('logActivity')) {
    function logActivity($user_id, $action, $details = '') {
        try {
            $db = new Database();
            $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $user_id,
                $action,
                $details,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch (Exception $e) {
            error_log('Failed to log activity: ' . $e->getMessage());
        }
    }
}

/**
 * Validate RFID tag format
 */
if (!function_exists('isValidRFID')) {
    function isValidRFID($rfid) {
        return preg_match('/^[A-Fa-f0-9]{8,14}$/', $rfid);
    }
}

/**
 * Generate pagination
 */
if (!function_exists('generatePagination')) {
    function generatePagination($current_page, $total_pages, $base_url) {
        if ($total_pages <= 1) return '';
        
        $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
        
        // Previous button
        if ($current_page > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page - 1) . '">Previous</a></li>';
        }
        
        // Page numbers
        $start = max(1, $current_page - 2);
        $end = min($total_pages, $current_page + 2);
        
        for ($i = $start; $i <= $end; $i++) {
            $active = ($i == $current_page) ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
        }
        
        // Next button
        if ($current_page < $total_pages) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page + 1) . '">Next</a></li>';
        }
        
        $html .= '</ul></nav>';
        return $html;
    }
}

/**
 * Format file size
 */
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) { $bytes /= 1024; }
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}

/**
 * Generate QR code for user
 */
if (!function_exists('generateQRCode')) {
    function generateQRCode($userId, $data) {
        // This would integrate with a QR code library
        // For now, return a placeholder
        return "qr_codes/user_{$userId}.png";
    }
}

/**
 * Get user avatar URL
 */
if (!function_exists('getUserAvatar')) {
    function getUserAvatar($userId, $email = null) {
        $avatarPath = "uploads/avatars/user_{$userId}.jpg";
        if (file_exists($avatarPath)) {
            return $avatarPath . '?v=' . filemtime($avatarPath);
        }
        
        // Fallback to Gravatar
        if ($email) {
            $hash = md5(strtolower(trim($email)));
            return "https://www.gravatar.com/avatar/{$hash}?d=identicon&s=150";
        }
        
        return 'assets/img/default-avatar.svg';
    }
}

/**
 * Export data to CSV
 */
if (!function_exists('exportToCSV')) {
    function exportToCSV($data, $filename, $headers = null) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        if ($headers && is_array($headers)) {
            fputcsv($output, $headers);
        } elseif (!empty($data) && is_array($data[0])) {
            fputcsv($output, array_keys($data[0]));
        }
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
}

/**
 * Panel-Specific Utility Functions
 */

// Finance-specific functions
if (!function_exists('formatCurrency')) {
    function formatCurrency($amount, $currency = DEFAULT_CURRENCY) {
        return CURRENCY_SYMBOL . ' ' . number_format($amount, DECIMAL_PLACES);
    }
}

if (!function_exists('getFeeStatusBadge')) {
    function getFeeStatusBadge($status) {
        $badges = [
            'paid' => 'success',
            'partial' => 'warning',
            'unpaid' => 'danger',
            'overdue' => 'danger',
            'waived' => 'info'
        ];
        return $badges[$status] ?? 'secondary';
    }
}

if (!function_exists('getPaymentMethodIcon')) {
    function getPaymentMethodIcon($method) {
        $icons = [
            'cash' => 'money-bill',
            'bank_transfer' => 'university',
            'mobile_money' => 'mobile-alt',
            'card' => 'credit-card',
            'check' => 'money-check',
            'scholarship' => 'graduation-cap',
            'waiver' => 'hand-holding'
        ];
        return $icons[$method] ?? 'money-bill';
    }
}

if (!function_exists('getTransactionTypeColor')) {
    function getTransactionTypeColor($type) {
        $colors = [
            'payment' => 'success',
            'refund' => 'warning',
            'adjustment' => 'info',
            'waiver' => 'secondary',
            'scholarship' => 'primary'
        ];
        return $colors[$type] ?? 'secondary';
    }
}

// Lecturer-specific functions
if (!function_exists('getAttendanceStatusBadge')) {
    function getAttendanceStatusBadge($status) {
        $badges = [
            'present' => 'success',
            'late' => 'warning',
            'partial' => 'info',
            'absent' => 'danger'
        ];
        return $badges[$status] ?? 'secondary';
    }
}

if (!function_exists('getGradeColor')) {
    function getGradeColor($grade) {
        $colors = [
            'A+' => '#28a745',
            'A' => '#28a745',
            'B+' => '#6f42c1',
            'B' => '#6f42c1',
            'C+' => '#fd7e14',
            'C' => '#fd7e14',
            'D' => '#ffc107',
            'F' => '#dc3545'
        ];
        return $colors[$grade] ?? '#6c757d';
    }
}

// General utility functions
if (!function_exists('calculateAge')) {
    function calculateAge($birthDate) {
        $today = new DateTime();
        $birth = new DateTime($birthDate);
        return $today->diff($birth)->y;
    }
}

if (!function_exists('generateRandomString')) {
    function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}

if (!function_exists('validateEmail')) {
    function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('validatePhone')) {
    function validatePhone($phone) {
        return preg_match('/^[+]?[0-9\s\-\(\)]{10,}$/', $phone);
    }
}

if (!function_exists('uploadFile')) {
    function uploadFile($file, $uploadPath = UPLOAD_PATH) {
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            return false;
        }
        
        $fileName = basename($file['name']);
        $targetPath = $uploadPath . $fileName;
        $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        
        // Check file size
        if ($file['size'] > MAX_FILE_SIZE) {
            return false;
        }
        
        // Check file type
        $allowedTypes = array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOCUMENT_TYPES);
        if (!in_array($fileType, $allowedTypes)) {
            return false;
        }
        
        // Create directory if it doesn't exist
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
        
        // Upload file
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $fileName;
        }
        
        return false;
    }
}

if (!function_exists('deleteFile')) {
    function deleteFile($fileName, $uploadPath = UPLOAD_PATH) {
        $filePath = $uploadPath . $fileName;
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        return false;
    }
}

/**
 * Panel-Specific Classes
 */

/**
 * Staff Security Helper Class
 */
if (!class_exists('StaffSecurity')) {
class StaffSecurity {
    private $db;
    private $auth;
    private $currentUser;
    private $assignedScope;
    
    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
        $this->currentUser = $this->auth->getCurrentUser();
        $this->assignedScope = $this->getAssignedScope();
    }
    
    public function validateAccess() {
        if (!$this->auth->isAuthenticated()) {
            $this->redirectWithError('../login.php', 'Authentication required');
        }
        
        // Ensure RoleAccess is available
        require_once __DIR__ . '/../classes/RoleAccess.php';
        
        $role = $this->currentUser['role'] ?? '';
        $isStaffRole = RoleAccess::isStaffRole($role);
        $isAdmin = in_array($role, ['admin', 'super_admin']);
        
        if (!$isStaffRole && !$isAdmin) {
            $this->redirectWithError('../admin/dashboard.php', 'Access denied. Staff access required.');
        }
        
        if (!$this->assignedScope) {
            $this->redirectWithError('../admin/dashboard.php', 'No assigned faculty or department found.');
        }
        
        return true;
    }
    
    public function getAssignedScope() {
        $role = $this->currentUser['role'];
        
        if (in_array($role, ['admin', 'super_admin'])) {
            return ['type' => 'all', 'id' => null];
        }
        
        if ($role === 'faculty_secretary') {
            try {
                $faculty = $this->db->fetchRow(
                    "SELECT f.* FROM faculties f 
                     JOIN users u ON f.secretary_email = u.email 
                     WHERE u.id = ? AND f.status = 'active'",
                    [$this->currentUser['id']]
                );
                
                if ($faculty) {
                    return ['type' => 'faculty', 'id' => $faculty['id'], 'data' => $faculty];
                }
            } catch (Exception $e) {
                // Column doesn't exist, fall back to default
            }
            // Return default faculty scope
            return ['type' => 'faculty', 'id' => 1, 'data' => ['name' => 'Default Faculty']];
        }
        
        if ($role === 'department_secretary') {
            try {
                $department = $this->db->fetchRow(
                    "SELECT d.*, f.name as faculty_name FROM departments d 
                     JOIN faculties f ON d.faculty_id = f.id
                     JOIN users u ON d.secretary_email = u.email 
                     WHERE u.id = ? AND d.status = 'active'",
                    [$this->currentUser['id']]
                );
                
                if ($department) {
                    return ['type' => 'department', 'id' => $department['id'], 'data' => $department];
                }
            } catch (Exception $e) {
                // Column doesn't exist, fall back to default
            }
            // Return default department scope
            return ['type' => 'department', 'id' => 1, 'data' => ['name' => 'Default Department']];
        }
        
        if ($role === 'staff_secretary') {
            return ['type' => 'limited', 'id' => null];
        }
        
        // For other staff roles, return limited scope
        return ['type' => 'limited', 'id' => null];
    }
    
    public function canAccess($resource, $resourceId = null) {
        $scope = $this->assignedScope;
        
        if ($scope['type'] === 'all') {
            return true;
        }
        
        switch ($resource) {
            case 'student':
                return $this->canAccessStudent($resourceId, $scope);
            case 'Lecturer':
                return $this->canAccessLecturer($resourceId, $scope);
            case 'class':
                return $this->canAccessClass($resourceId, $scope);
            case 'module':
                return $this->canAccessModule($resourceId, $scope);
            case 'attendance':
                return $this->canAccessAttendance($resourceId, $scope);
            default:
                return false;
        }
    }
    
    private function canAccessStudent($studentId, $scope) {
        if (!$studentId) return false;
        
        if ($scope['type'] === 'department') {
            $student = $this->db->fetchRow(
                "SELECT s.* FROM users s 
                 JOIN students st ON st.user_id = s.id
                 JOIN classes c ON st.class_id = c.id 
                 WHERE s.id = ? AND s.role = 'student' AND c.department_id = ?",
                [$studentId, $scope['id']]
            );
        } elseif ($scope['type'] === 'faculty') {
            $student = $this->db->fetchRow(
                "SELECT s.* FROM users s 
                 JOIN students st ON st.user_id = s.id
                 JOIN classes c ON st.class_id = c.id 
                 JOIN departments d ON c.department_id = d.id
                 WHERE s.id = ? AND s.role = 'student' AND d.faculty_id = ?",
                [$studentId, $scope['id']]
            );
        } else {
            return false;
        }
        
        return !empty($student);
    }
    
    private function canAccessLecturer($lecturerId, $scope) {
        if (!$lecturerId) return false;
        
        if ($scope['type'] === 'department') {
            $lecturer = $this->db->fetchRow(
                "SELECT DISTINCT u.* FROM users u 
                 JOIN modules m ON m.assigned_lecturer_id = u.id
                 JOIN classes c ON m.class_id = c.id
                 WHERE u.id = ? AND u.role = 'Lecturer' AND c.department_id = ?",
                [$lecturerId, $scope['id']]
            );
        } elseif ($scope['type'] === 'faculty') {
            $lecturer = $this->db->fetchRow(
                "SELECT DISTINCT u.* FROM users u 
                 JOIN modules m ON m.assigned_lecturer_id = u.id
                 JOIN classes c ON m.class_id = c.id
                 JOIN departments d ON c.department_id = d.id
                 WHERE u.id = ? AND u.role = 'Lecturer' AND d.faculty_id = ?",
                [$lecturerId, $scope['id']]
            );
        } else {
            return false;
        }
        
        return !empty($lecturer);
    }
    
    private function canAccessClass($classId, $scope) {
        if (!$classId) return false;
        
        if ($scope['type'] === 'department') {
            $class = $this->db->fetchRow(
                "SELECT * FROM classes WHERE id = ? AND department_id = ?",
                [$classId, $scope['id']]
            );
        } elseif ($scope['type'] === 'faculty') {
            $class = $this->db->fetchRow(
                "SELECT c.* FROM classes c 
                 JOIN departments d ON c.department_id = d.id
                 WHERE c.id = ? AND d.faculty_id = ?",
                [$classId, $scope['id']]
            );
        } else {
            return false;
        }
        
        return !empty($class);
    }
    
    private function canAccessModule($moduleId, $scope) {
        if (!$moduleId) return false;
        
        if ($scope['type'] === 'department') {
            $module = $this->db->fetchRow(
                "SELECT m.* FROM modules m 
                 JOIN classes c ON m.class_id = c.id
                 WHERE m.id = ? AND c.department_id = ?",
                [$moduleId, $scope['id']]
            );
        } elseif ($scope['type'] === 'faculty') {
            $module = $this->db->fetchRow(
                "SELECT m.* FROM modules m 
                 JOIN classes c ON m.class_id = c.id
                 JOIN departments d ON c.department_id = d.id
                 WHERE m.id = ? AND d.faculty_id = ?",
                [$moduleId, $scope['id']]
            );
        } else {
            return false;
        }
        
        return !empty($module);
    }
    
    private function canAccessAttendance($attendanceId, $scope) {
        if (!$attendanceId) return false;
        
        if ($scope['type'] === 'department') {
            $attendance = $this->db->fetchRow(
                "SELECT al.* FROM attendance_logs al 
                 JOIN users u ON al.user_id = u.id
                 LEFT JOIN students st ON st.user_id = u.id
                 JOIN classes c ON st.class_id = c.id
                 WHERE al.id = ? AND c.department_id = ?",
                [$attendanceId, $scope['id']]
            );
        } elseif ($scope['type'] === 'faculty') {
            $attendance = $this->db->fetchRow(
                "SELECT al.* FROM attendance_logs al 
                 JOIN users u ON al.user_id = u.id
                 LEFT JOIN students st ON st.user_id = u.id
                 JOIN classes c ON st.class_id = c.id
                 JOIN departments d ON c.department_id = d.id
                 WHERE al.id = ? AND d.faculty_id = ?",
                [$attendanceId, $scope['id']]
            );
        } else {
            return false;
        }
        
        return !empty($attendance);
    }
    
    public function validateCSRF() {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            if ($this->isAjaxRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            } else {
                $this->redirectWithError('', 'Invalid CSRF token');
            }
        }
        return true;
    }
    
    public function logActivity($action, $details = []) {
        $logData = [
            'user_id' => $this->currentUser['id'],
            'action' => $action,
            'details' => json_encode($details),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('staff_activity_logs', $logData);
    }
    
    public function getCurrentUser() {
        return $this->currentUser;
    }
    
    public function getDatabase() {
        return $this->db;
    }
    
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    private function redirectWithError($url, $message) {
        setFlashMessage($message, 'error');
        if ($url) {
            redirect($url);
        } else {
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        }
        exit;
    }
}

/**
 * Draft Management Helper
 */
class DraftManager {
    private $db;
    private $security;
    
    public function __construct() {
        $this->db = new Database();
        $this->security = new StaffSecurity();
    }
    
    public function createDraft($data) {
        $draftData = [
            'user_id' => $this->security->getCurrentUser()['id'],
            'title' => sanitizeInput($data['title']),
            'content' => sanitizeInput($data['content']),
            'type' => sanitizeInput($data['type']),
            'status' => 'draft',
            'scope_type' => $this->security->getAssignedScope()['type'],
            'scope_id' => $this->security->getAssignedScope()['id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $draftId = $this->db->insert('staff_drafts', $draftData);
        
        if ($draftId) {
            $this->security->logActivity('draft_created', [
                'draft_id' => $draftId,
                'title' => $draftData['title'],
                'type' => $draftData['type']
            ]);
        }
        
        return $draftId;
    }
    
    public function updateDraft($draftId, $data) {
        $updateData = [
            'title' => sanitizeInput($data['title']),
            'content' => sanitizeInput($data['content']),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $updated = $this->db->update('staff_drafts', $updateData, 
            'id = ? AND user_id = ? AND status = "draft"', 
            [$draftId, $this->security->getCurrentUser()['id']]
        );
        
        if ($updated) {
            $this->security->logActivity('draft_updated', [
                'draft_id' => $draftId,
                'title' => $updateData['title']
            ]);
        }
        
        return $updated;
    }
    
    public function submitDraft($draftId) {
        $updated = $this->db->update('staff_drafts', 
            ['status' => 'pending', 'submitted_at' => date('Y-m-d H:i:s')], 
            'id = ? AND user_id = ? AND status = "draft"', 
            [$draftId, $this->security->getCurrentUser()['id']]
        );
        
        if ($updated) {
            $this->security->logActivity('draft_submitted', [
                'draft_id' => $draftId
            ]);
        }
        
        return $updated;
    }
    
    public function getDrafts($filters = []) {
        $whereConditions = ['user_id = ?'];
        $params = [$this->security->getCurrentUser()['id']];
        
        if (!empty($filters['type'])) {
            $whereConditions[] = 'type = ?';
            $params[] = $filters['type'];
        }
        
        if (!empty($filters['status'])) {
            $whereConditions[] = 'status = ?';
            $params[] = $filters['status'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        return $this->db->fetchAll(
            "SELECT * FROM staff_drafts 
             WHERE {$whereClause} 
             ORDER BY updated_at DESC",
            $params
        );
    }
}

} // End class_exists check for StaffSecurity

// Global helper functions for staff
if (!function_exists('validateStaffAccess')) {
    function validateStaffAccess() {
        $security = new StaffSecurity();
        return $security->validateAccess();
    }
}

if (!function_exists('getStaffScope')) {
    function getStaffScope() {
        $security = new StaffSecurity();
        return $security->getAssignedScope();
    }
}

if (!function_exists('canAccessResource')) {
    function canAccessResource($resource, $resourceId = null) {
        $security = new StaffSecurity();
        return $security->canAccess($resource, $resourceId);
    }
}

/**
 * Lecturer Security Helper Class
 */
if (!class_exists('LecturerSecurity')) {
class LecturerSecurity {
    private $db;
    private $auth;
    private $currentUser;
    private $lecturerRow;
    private $moduleLecturerColumn;
    private $assignmentLecturerColumn;
    private $gradeLecturerColumn;
    private $assignmentCacheLoaded = false;
    private $assignedModuleMap = [];
    private $assignedClassMap = [];
    private $classModuleIndex = [];
    private $assignedModuleDetails;
    private $assignedClassDetails;

    private static $tableExistsCache = [];
    private static $columnExistsCache = [];

    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
        $this->currentUser = $this->auth->getCurrentUser();

        $this->moduleLecturerColumn = $this->resolveColumn('modules', [
            'assigned_lecturer_id',
            'assigned_teacher_id',
            'lecturer_id',
            'teacher_id'
        ]);

        $this->assignmentLecturerColumn = $this->resolveColumn('assignments', [
            'lecturer_id',
            'teacher_id',
            'created_by'
        ]);

        $this->gradeLecturerColumn = $this->resolveColumn('grades', [
            'lecturer_id',
            'graded_by'
        ]);

        $this->lecturerRow = $this->loadLecturerRow();
    }

    public function validateAccess() {
        if (!$this->auth->isAuthenticated() || !$this->currentUser) {
            $this->redirectWithError('../login.php', 'Authentication required');
        }

        $role = strtolower($this->currentUser['role'] ?? '');
        $allowedRoles = [
            'lecturer',
            'senior_lecturer',
            'head_lecturer',
            'lecturer_supervisor',
            'admin',
            'super_admin'
        ];

        if (!in_array($role, $allowedRoles, true)) {
            $this->redirectWithError('../admin/dashboard.php', 'Access denied. Lecturer access required.');
        }

        if (in_array($role, ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'], true) && !$this->lecturerRow) {
            $this->redirectWithError('../admin/dashboard.php', 'Lecturer profile not found.');
        }

        return true;
    }

    public function getLecturerData() {
        if (!$this->currentUser) {
            return null;
        }

        $this->loadAssignments();

        $lecturer = $this->currentUser;
        $lecturer['module_count'] = count($this->assignedModuleMap);
        $lecturer['class_count'] = count($this->assignedClassMap);
        $lecturer['modules'] = $this->getAssignedModules(true);
        $lecturer['classes'] = $this->getAssignedClasses(true);
        $lecturer['lecturer_profile'] = $this->lecturerRow;

        return $lecturer;
    }

    public function getAssignedClasses($withDetails = false) {
        $this->loadAssignments();

        if (!$withDetails) {
            return array_keys($this->assignedClassMap);
        }

        if ($this->assignedClassDetails !== null) {
            return $this->assignedClassDetails;
        }

        if (empty($this->assignedClassMap)) {
            $this->assignedClassDetails = [];
            return $this->assignedClassDetails;
        }

        $classIds = array_keys($this->assignedClassMap);
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));

        try {
            $rows = $this->db->fetchAll(
                "SELECT c.* 
                 FROM classes c 
                 WHERE c.id IN ({$placeholders})
                 ORDER BY c.name",
                $classIds
            );
        } catch (Exception $e) {
            $rows = [];
        }

        $this->assignedClassDetails = $rows;
        return $this->assignedClassDetails;
    }

    public function getAssignedModules($withDetails = false) {
        $this->loadAssignments();

        if (!$withDetails) {
            return array_keys($this->assignedModuleMap);
        }

        if ($this->assignedModuleDetails !== null) {
            return $this->assignedModuleDetails;
        }

        if (empty($this->assignedModuleMap)) {
            $this->assignedModuleDetails = [];
            return $this->assignedModuleDetails;
        }

        $moduleIds = array_keys($this->assignedModuleMap);
        $placeholders = implode(',', array_fill(0, count($moduleIds), '?'));

        try {
            $rows = $this->db->fetchAll(
                "SELECT m.*, c.name as class_name, c.code as class_code
                 FROM modules m
                 LEFT JOIN classes c ON c.id = m.class_id
                 WHERE m.id IN ({$placeholders})
                 ORDER BY m.name",
                $moduleIds
            );
        } catch (Exception $e) {
            $rows = [];
        }

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int)$row['id']] = $row;
        }

        // Maintain order of moduleIds
        $details = [];
        foreach ($moduleIds as $moduleId) {
            if (isset($indexed[$moduleId])) {
                $details[] = $indexed[$moduleId];
            }
        }

        $this->assignedModuleDetails = $details;
        return $this->assignedModuleDetails;
    }

    public function getAssignedStudents($classId) {
        $classId = (int)$classId;
        if ($classId <= 0 || !$this->canAccess('class', $classId)) {
            return [];
        }

        try {
            return $this->db->fetchAll(
                "SELECT 
                    u.id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.phone,
                    u.status as account_status,
                    u.avatar as profile_picture,
                    COALESCE(st.registration_number, u.username) as student_identifier,
                    COALESCE(st.status, 'active') as academic_status,
                    st.class_id
                 FROM users u
                 LEFT JOIN students st ON st.user_id = u.id
                 WHERE u.role = 'student' 
                   AND st.class_id = ?
                 ORDER BY u.first_name, u.last_name",
                [$classId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    public function getModulesForClass($classId, $withDetails = false) {
        $classId = (int)$classId;
        if ($classId <= 0) {
            return [];
        }

        $this->loadAssignments();
        if (!isset($this->classModuleIndex[$classId])) {
            return [];
        }

        $moduleIds = array_keys($this->classModuleIndex[$classId]);
        if (!$withDetails) {
            return $moduleIds;
        }

        $details = $this->getAssignedModules(true);
        $indexed = [];
        foreach ($details as $detail) {
            $indexed[(int)$detail['id']] = $detail;
        }

        $filtered = [];
        foreach ($moduleIds as $moduleId) {
            if (isset($indexed[$moduleId])) {
                $filtered[] = $indexed[$moduleId];
            }
        }

        return $filtered;
    }

    public function canAccess($resource, $resourceId = null) {
        $resourceId = $resourceId !== null ? (int)$resourceId : null;

        switch ($resource) {
            case 'student':
                return $this->canAccessStudent($resourceId);
            case 'class':
                return $this->canAccessClass($resourceId);
            case 'module':
                return $this->canAccessModule($resourceId);
            case 'attendance':
                return $this->canAccessAttendance($resourceId);
            case 'assignment':
                return $this->canAccessAssignment($resourceId);
            case 'grade':
                return $this->canAccessGrade($resourceId);
            default:
                return false;
        }
    }

    private function canAccessStudent($studentId) {
        if (!$studentId) {
            return false;
        }

        $this->loadAssignments();

        try {
            $row = $this->db->fetchRow(
                "SELECT st.class_id
                 FROM users u
                 LEFT JOIN students st ON st.user_id = u.id
                 WHERE u.id = ? AND u.role = 'student'
                 LIMIT 1",
                [$studentId]
            );
        } catch (Exception $e) {
            $row = null;
        }

        if (!$row || empty($row['class_id'])) {
            return false;
        }

        return isset($this->assignedClassMap[(int)$row['class_id']]);
    }

    private function canAccessClass($classId) {
        if (!$classId) {
            return false;
        }
        $this->loadAssignments();
        return isset($this->assignedClassMap[$classId]);
    }

    private function canAccessModule($moduleId) {
        if (!$moduleId) {
            return false;
        }
        $this->loadAssignments();
        return isset($this->assignedModuleMap[$moduleId]);
    }

    private function canAccessAttendance($attendanceId) {
        if (!$attendanceId) {
            return false;
        }

        $this->loadAssignments();

        try {
            $row = $this->db->fetchRow(
                "SELECT al.user_id, al.class_id, al.module_id
                 FROM attendance_logs al
                 WHERE al.id = ?
                 LIMIT 1",
                [$attendanceId]
            );
        } catch (Exception $e) {
            $row = null;
        }

        if (!$row) {
            return false;
        }

        // Allow access to personal attendance
        if ((int)($row['user_id'] ?? 0) === (int)($this->currentUser['id'] ?? 0)) {
            return true;
        }

        if (!empty($row['module_id']) && $this->canAccessModule((int)$row['module_id'])) {
            return true;
        }

        if (!empty($row['class_id']) && $this->canAccessClass((int)$row['class_id'])) {
            return true;
        }

        // Check student class if class_id missing
        if (!empty($row['user_id'])) {
            return $this->canAccessStudent((int)$row['user_id']);
        }

        return false;
    }

    private function canAccessAssignment($assignmentId) {
        if (!$assignmentId) {
            return false;
        }

        $this->loadAssignments();

        $columns = 'a.*';
        if ($this->assignmentLecturerColumn) {
            $columns .= ", a.{$this->assignmentLecturerColumn} AS owner_id";
        }

        try {
            $assignment = $this->db->fetchRow(
                "SELECT {$columns}
                 FROM assignments a
                 WHERE a.id = ?
                 LIMIT 1",
                [$assignmentId]
            );
        } catch (Exception $e) {
            $assignment = null;
        }

        if (!$assignment) {
            return false;
        }

        if (!empty($assignment['owner_id']) && $this->matchesLecturerOwnership($assignment['owner_id'])) {
            return true;
        }

        if (!empty($assignment['module_id']) && $this->canAccessModule((int)$assignment['module_id'])) {
            return true;
        }

        return false;
    }

    private function canAccessGrade($gradeId) {
        if (!$gradeId) {
            return false;
        }

        $this->loadAssignments();

        $columns = 'g.*, g.assignment_id, g.module_id';
        if ($this->gradeLecturerColumn) {
            $columns .= ", g.{$this->gradeLecturerColumn} AS owner_id";
        }

        try {
            $grade = $this->db->fetchRow(
                "SELECT {$columns}
                 FROM grades g
                 WHERE g.id = ?
                 LIMIT 1",
                [$gradeId]
            );
        } catch (Exception $e) {
            $grade = null;
        }

        if (!$grade) {
            return false;
        }

        if (!empty($grade['owner_id']) && $this->matchesLecturerOwnership($grade['owner_id'])) {
            return true;
        }

        if (!empty($grade['assignment_id']) && $this->canAccessAssignment((int)$grade['assignment_id'])) {
            return true;
        }

        if (!empty($grade['module_id']) && $this->canAccessModule((int)$grade['module_id'])) {
            return true;
        }

        return false;
    }

    public function validateCSRF() {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            if ($this->isAjaxRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $this->redirectWithError('', 'Invalid CSRF token');
        }
        return true;
    }

    public function logActivity($action, $details = []) {
        if (!$this->currentUser) {
            return;
        }

        $logData = [
            'user_id' => $this->currentUser['id'],
            'action' => $action,
            'details' => json_encode($details),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];

        try {
            $this->db->insert('lecturer_activity_logs', $logData);
        } catch (Exception $e) {
            // Silently ignore if logging table does not exist
        }
    }

    public function getCurrentUser() {
        return $this->currentUser;
    }

    public function getDatabase() {
        return $this->db;
    }

    private function loadAssignments() {
        if ($this->assignmentCacheLoaded || !$this->currentUser) {
            return;
        }

        $userId = (int)$this->currentUser['id'];

        // Modules assigned directly via modules table
        if ($this->moduleLecturerColumn && $this->columnExists('modules', $this->moduleLecturerColumn)) {
            try {
                $rows = $this->db->fetchAll(
                    "SELECT id, class_id 
                     FROM modules 
                     WHERE {$this->moduleLecturerColumn} = ?",
                    [$userId]
                );

                foreach ($rows as $row) {
                    $this->registerModuleAssignment((int)$row['id'], $row['class_id'] ?? null);
                }
            } catch (Exception $e) {
                // ignore
            }
        }

        $lecturerRecord = $this->lecturerRow;

        // Modules assigned via lecturer_modules table (lecturer scoped)
        if ($lecturerRecord && $this->tableExists('lecturer_modules')) {
            try {
                $rows = $this->db->fetchAll(
                    "SELECT module_id 
                     FROM lecturer_modules 
                     WHERE lecturer_id = ? 
                       AND (status IS NULL OR status = 'active')",
                    [$lecturerRecord['id']]
                );

                foreach ($rows as $row) {
                    $this->registerModuleAssignment((int)$row['module_id'], null);
                }
            } catch (Exception $e) {
                // ignore
            }
        }

        // Class-module assignments
        if ($lecturerRecord && $this->tableExists('class_modules')) {
            try {
                $rows = $this->db->fetchAll(
                    "SELECT module_id, class_id 
                     FROM class_modules 
                     WHERE lecturer_id = ? 
                       AND (status IS NULL OR status = 'active')",
                    [$lecturerRecord['id']]
                );

                foreach ($rows as $row) {
                    $this->registerModuleAssignment((int)$row['module_id'], $row['class_id'] ?? null);
                }
            } catch (Exception $e) {
                // ignore
            }
        }

        // Ensure module-class mapping is complete
        $missingClassLookup = [];
        foreach ($this->assignedModuleMap as $moduleId => $meta) {
            if (empty($meta['class_id'])) {
                $missingClassLookup[] = $moduleId;
            } elseif (!empty($meta['class_id'])) {
                $this->assignedClassMap[(int)$meta['class_id']] = true;
                $this->classModuleIndex[(int)$meta['class_id']][$moduleId] = true;
            }
        }

        if (!empty($missingClassLookup)) {
            $placeholders = implode(',', array_fill(0, count($missingClassLookup), '?'));
            try {
                $rows = $this->db->fetchAll(
                    "SELECT id, class_id 
                     FROM modules 
                     WHERE id IN ({$placeholders})",
                    $missingClassLookup
                );
                foreach ($rows as $row) {
                    $this->registerModuleAssignment((int)$row['id'], $row['class_id'] ?? null);
                }
            } catch (Exception $e) {
                // ignore
            }
        }

        // Finalize class maps
        foreach ($this->assignedModuleMap as $moduleId => $meta) {
            if (!empty($meta['class_id'])) {
                $classId = (int)$meta['class_id'];
                $this->assignedClassMap[$classId] = true;
                $this->classModuleIndex[$classId][$moduleId] = true;
            }
        }

        $this->assignmentCacheLoaded = true;
    }

    private function registerModuleAssignment($moduleId, $classId = null) {
        if ($moduleId <= 0) {
            return;
        }

        if (!isset($this->assignedModuleMap[$moduleId])) {
            $this->assignedModuleMap[$moduleId] = [
                'class_id' => $classId ? (int)$classId : null
            ];
        } elseif ($classId && empty($this->assignedModuleMap[$moduleId]['class_id'])) {
            $this->assignedModuleMap[$moduleId]['class_id'] = (int)$classId;
        }

        if ($classId) {
            $classId = (int)$classId;
            $this->assignedClassMap[$classId] = true;
            if (!isset($this->classModuleIndex[$classId])) {
                $this->classModuleIndex[$classId] = [];
            }
            $this->classModuleIndex[$classId][$moduleId] = true;
        }
    }

    private function matchesLecturerOwnership($value) {
        $value = (int)$value;
        $userId = (int)($this->currentUser['id'] ?? 0);
        if ($value === $userId) {
            return true;
        }

        if ($this->lecturerRow && $value === (int)$this->lecturerRow['id']) {
            return true;
        }

        return false;
    }

    private function loadLecturerRow() {
        if (!$this->currentUser || !$this->tableExists('lecturers')) {
            return null;
        }

        try {
            return $this->db->fetchRow(
                "SELECT * FROM lecturers WHERE user_id = ? LIMIT 1",
                [$this->currentUser['id']]
            );
        } catch (Exception $e) {
            return null;
        }
    }

    private function resolveColumn($table, array $candidates) {
        foreach ($candidates as $column) {
            if ($this->columnExists($table, $column)) {
                return $column;
            }
        }
        return null;
    }

    private function tableExists($table) {
        if (isset(self::$tableExistsCache[$table])) {
            return self::$tableExistsCache[$table];
        }

        try {
            $this->db->fetchRow("SELECT 1 FROM {$table} LIMIT 1");
            self::$tableExistsCache[$table] = true;
        } catch (Exception $e) {
            self::$tableExistsCache[$table] = false;
        }

        return self::$tableExistsCache[$table];
    }

    private function columnExists($table, $column) {
        $cacheKey = "{$table}:{$column}";
        if (isset(self::$columnExistsCache[$cacheKey])) {
            return self::$columnExistsCache[$cacheKey];
        }

        try {
            $result = $this->db->fetchAll(
                "SHOW COLUMNS FROM {$table} LIKE ?",
                [$column]
            );
            $exists = !empty($result);
        } catch (Exception $e) {
            $exists = false;
        }

        self::$columnExistsCache[$cacheKey] = $exists;
        return $exists;
    }

    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function redirectWithError($url, $message) {
        setFlashMessage($message, 'error');
        if ($url) {
            redirect($url);
        } else {
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        }
        exit;
    }
}

/**
 * IoT Integration Helper
 */
class IoTIntegration {
    private $db;
    private $lecturerId;
    
    public function __construct($lecturerId) {
        $this->db = new Database();
        $this->LecturerId = $lecturerId;
    }
    
    public function syncAttendance() {
        try {
            $response = file_get_contents(IOT_API_URL . '?lecturer_id=' . $this->LecturerId);
            $data = json_decode($response, true);
            
            if ($data && $data['success']) {
                foreach ($data['attendance'] as $record) {
                    $this->processAttendanceRecord($record);
                }
                return true;
            }
        } catch (Exception $e) {
            error_log('IoT Sync Error: ' . $e->getMessage());
        }
        
        return false;
    }
    
    private function processAttendanceRecord($record) {
        $existing = $this->db->fetchRow(
            "SELECT id FROM attendance_logs 
             WHERE user_id = ? AND device_id = ? AND DATE(created_at) = CURDATE()",
            [$record['user_id'], $record['device_id']]
        );
        
        if (!$existing) {
            $attendanceData = [
                'user_id' => $record['user_id'],
                'user_type' => 'student',
                'attendance_type' => 'class',
                'module_id' => $record['module_id'] ?? null,
                'class_id' => $record['class_id'] ?? null,
                'room_id' => $record['room_id'] ?? null,
                'method' => $record['method'],
                'device_id' => $record['device_id'],
                'status' => $record['status'],
                'check_in_time' => $record['timestamp'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert('attendance_logs', $attendanceData);
        }
    }
    
    public function getRealTimeAttendance($filters = []) {
        $whereConditions = ['al.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'];
        $params = [];
        
        if (!empty($filters['class_id'])) {
            $whereConditions[] = 'al.class_id = ?';
            $params[] = $filters['class_id'];
        }
        
        if (!empty($filters['module_id'])) {
            $whereConditions[] = 'al.module_id = ?';
            $params[] = $filters['module_id'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        return $this->db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name, u.email,
                    c.name as class_name, m.name as module_name
             FROM attendance_logs al
             JOIN users u ON al.user_id = u.id
             LEFT JOIN classes c ON al.class_id = c.id
             LEFT JOIN modules m ON al.module_id = m.id
             WHERE {$whereClause}
             ORDER BY al.created_at DESC",
            $params
        );
    }
}
} // End class_exists check for LecturerSecurity

/**
 * Grade Management Helper
 */
class GradeManager {
    private $db;
    private $lecturerId;
    
    public function __construct($lecturerId) {
        $this->db = new Database();
        $this->LecturerId = $lecturerId;
    }
    
    public function calculateLetterGrade($percentage) {
        foreach (GRADE_SCALE as $grade => $range) {
            if ($percentage >= $range[0] && $percentage <= $range[1]) {
                return $grade;
            }
        }
        return 'F';
    }
    
    public function calculateGPA($letterGrade) {
        $gpaScale = [
            'A+' => 4.0,
            'A' => 3.7,
            'B+' => 3.3,
            'B' => 3.0,
            'C+' => 2.7,
            'C' => 2.3,
            'D' => 2.0,
            'F' => 0.0
        ];
        
        return $gpaScale[$letterGrade] ?? 0.0;
    }
    
    public function submitGrades($assignmentId, $grades) {
        $this->db->beginTransaction();
        
        try {
            foreach ($grades as $studentId => $gradeData) {
                $gradeRecord = [
                    'assignment_id' => $assignmentId,
                    'student_id' => $studentId,
                    'lecturer_id' => $this->LecturerId,
                    'marks' => $gradeData['marks'],
                    'percentage' => $gradeData['percentage'],
                    'letter_grade' => $this->calculateLetterGrade($gradeData['percentage']),
                    'gpa' => $this->calculateGPA($this->calculateLetterGrade($gradeData['percentage'])),
                    'remarks' => $gradeData['remarks'] ?? '',
                    'submitted_at' => date('Y-m-d H:i:s'),
                    'status' => 'submitted'
                ];
                
                $this->db->insert('grades', $gradeRecord);
            }
            
            $this->db->update('assignments', 
                ['status' => 'graded', 'graded_at' => date('Y-m-d H:i:s')], 
                'id = ?', 
                [$assignmentId]
            );
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log('Grade submission error: ' . $e->getMessage());
            return false;
        }
    }
}

// Global helper functions for Lecturer
if (!function_exists('validateLecturerAccess')) {
    function validateLecturerAccess() {
        $security = new LecturerSecurity();
        return $security->validateAccess();
    }
}

if (!function_exists('getLecturerData')) {
    function getLecturerData() {
        $security = new LecturerSecurity();
        return $security->getLecturerData();
    }
}

/**
 * Finance Security Helper Class
 */
if (!class_exists('FinanceSecurity')) {
class FinanceSecurity {
    private $db;
    private $auth;
    private $currentUser;
    private $financeData;
    
    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
        $this->currentUser = $this->auth->getCurrentUser();
        $this->financeData = $this->getFinanceData();
    }
    
    public function validateAccess() {
        if (!$this->auth->isAuthenticated()) {
            $this->redirectWithError('../login.php', 'Authentication required');
        }
        
        if (!in_array($this->currentUser['role'], ['finance', 'bursar', 'accountant', 'admin', 'super_admin'])) {
            $this->redirectWithError('../admin/dashboard.php', 'Access denied. Finance access required.');
        }
        
        if (!$this->financeData) {
            $this->redirectWithError('../admin/dashboard.php', 'Finance profile not found.');
        }
        
        return true;
    }
    
    public function getFinanceData() {
        $finance = $this->db->fetchRow(
            "SELECT u.*, 
                    COUNT(DISTINCT p.student_id) as student_count,
                    COUNT(DISTINCT p.id) as transaction_count
             FROM users u
             LEFT JOIN payments p ON p.created_by = u.id
             WHERE u.id = ? AND u.role IN ('finance', 'bursar', 'accountant')
             GROUP BY u.id",
            [$this->currentUser['id']]
        );
        
        return $finance;
    }
    
    public function canAccess($resource, $resourceId = null) {
        switch ($resource) {
            case 'student':
                return $this->canAccessStudent($resourceId);
            case 'fee':
                return $this->canAccessFee($resourceId);
            case 'transaction':
                return $this->canAccessTransaction($resourceId);
            case 'invoice':
                return $this->canAccessInvoice($resourceId);
            case 'report':
                return $this->canAccessReport($resourceId);
            default:
                return false;
        }
    }
    
    private function canAccessStudent($studentId) {
        if (!$studentId) return false;
        
        $student = $this->db->fetchRow(
            "SELECT * FROM users WHERE id = ? AND role = 'student'",
            [$studentId]
        );
        
        return !empty($student);
    }
    
    private function canAccessFee($feeId) {
        if (!$feeId) return false;
        
        $fee = $this->db->fetchRow(
            "SELECT * FROM student_fees WHERE id = ?",
            [$feeId]
        );
        
        return !empty($fee);
    }
    
    private function canAccessTransaction($transactionId) {
        if (!$transactionId) return false;
        
        $transaction = $this->db->fetchRow(
            "SELECT * FROM transactions WHERE id = ?",
            [$transactionId]
        );
        
        return !empty($transaction);
    }
    
    private function canAccessInvoice($invoiceId) {
        if (!$invoiceId) return false;
        
        $invoice = $this->db->fetchRow(
            "SELECT * FROM invoices WHERE id = ?",
            [$invoiceId]
        );
        
        return !empty($invoice);
    }
    
    private function canAccessReport($reportId) {
        return true;
    }
    
    public function validateCSRF() {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            if ($this->isAjaxRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            } else {
                $this->redirectWithError('', 'Invalid CSRF token');
            }
        }
        return true;
    }
    
    public function logActivity($action, $details = []) {
        $logData = [
            'user_id' => $this->currentUser['id'],
            'action' => $action,
            'details' => json_encode($details),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('finance_activity_logs', $logData);
    }
    
    public function getCurrentUser() {
        return $this->currentUser;
    }
    
    public function getDatabase() {
        return $this->db;
    }
    
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    private function redirectWithError($url, $message) {
        setFlashMessage($message, 'error');
        if ($url) {
            redirect($url);
        } else {
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        }
        exit;
    }
}

/**
 * Finance Management Helper Class
 */
class FinanceManager {
    private $db;
    private $financeId;
    
    public function __construct($financeId) {
        $this->db = new Database();
        $this->financeId = $financeId;
    }
    
    public function generateInvoiceNumber() {
        $year = date('Y');
        $month = date('m');
        
        $lastInvoice = $this->db->fetchRow(
            "SELECT invoice_number FROM invoices 
             WHERE invoice_number LIKE ? 
             ORDER BY invoice_number DESC LIMIT 1",
            [INVOICE_PREFIX . $year . $month . '%']
        );
        
        if ($lastInvoice) {
            $lastNumber = intval(substr($lastInvoice['invoice_number'], -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return INVOICE_PREFIX . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
    
    public function generateReceiptNumber() {
        $year = date('Y');
        $month = date('m');
        
        $lastReceipt = $this->db->fetchRow(
            "SELECT receipt_number FROM receipts 
             WHERE receipt_number LIKE ? 
             ORDER BY receipt_number DESC LIMIT 1",
            [RECEIPT_PREFIX . $year . $month . '%']
        );
        
        if ($lastReceipt) {
            $lastNumber = intval(substr($lastReceipt['receipt_number'], -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return RECEIPT_PREFIX . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
    
    public function generateTransactionId() {
        $year = date('Y');
        $month = date('m');
        
        $lastTransaction = $this->db->fetchRow(
            "SELECT transaction_id FROM transactions 
             WHERE transaction_id LIKE ? 
             ORDER BY transaction_id DESC LIMIT 1",
            [TRANSACTION_PREFIX . $year . $month . '%']
        );
        
        if ($lastTransaction) {
            $lastNumber = intval(substr($lastTransaction['transaction_id'], -6));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return TRANSACTION_PREFIX . $year . $month . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }
    
    public function calculateStudentBalance($studentId, $academicYear = null) {
        if (!$academicYear) {
            $academicYear = $this->getCurrentAcademicYear();
        }
        
        $totalFees = $this->db->fetchRow(
            "SELECT SUM(amount) as total FROM student_fees 
             WHERE student_id = ? AND academic_year = ?",
            [$studentId, $academicYear]
        );
        
        $totalPayments = $this->db->fetchRow(
            "SELECT SUM(amount) as total FROM transactions 
             WHERE student_id = ? AND academic_year = ? AND type = 'payment'",
            [$studentId, $academicYear]
        );
        
        $totalFeesAmount = $totalFees['total'] ?? 0;
        $totalPaymentsAmount = $totalPayments['total'] ?? 0;
        
        return [
            'total_fees' => $totalFeesAmount,
            'total_payments' => $totalPaymentsAmount,
            'balance' => $totalFeesAmount - $totalPaymentsAmount
        ];
    }
    
    public function getCurrentAcademicYear() {
        $currentYear = date('Y');
        $currentMonth = date('n');
        
        if ($currentMonth >= 9) {
            return $currentYear . '/' . ($currentYear + 1);
        } else {
            return ($currentYear - 1) . '/' . $currentYear;
        }
    }
    
    public function recordPayment($studentId, $amount, $paymentMethod, $description = '') {
        $this->db->beginTransaction();
        
        try {
            $transactionId = $this->generateTransactionId();
            
            $transactionData = [
                'transaction_id' => $transactionId,
                'student_id' => $studentId,
                'type' => 'payment',
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'description' => $description,
                'created_by' => $this->financeId,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert('transactions', $transactionData);
            
            $this->updateStudentFeeStatus($studentId);
            
            $this->db->commit();
            return $transactionId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log('Payment recording error: ' . $e->getMessage());
            return false;
        }
    }
    
    private function updateStudentFeeStatus($studentId) {
        $balance = $this->calculateStudentBalance($studentId);
        
        $status = 'paid';
        if ($balance['balance'] > 0) {
            $status = $balance['total_payments'] > 0 ? 'partial' : 'unpaid';
        }
        
        $this->db->update('student_fees', 
            ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')], 
            'student_id = ?', 
            [$studentId]
        );
    }
}
} // End class_exists check for FinanceSecurity

// Global helper functions for finance
if (!function_exists('validateFinanceAccess')) {
    function validateFinanceAccess() {
        $security = new FinanceSecurity();
        return $security->validateAccess();
    }
}

if (!function_exists('getFinanceData')) {
    function getFinanceData() {
        $security = new FinanceSecurity();
        return $security->getFinanceData();
    }
}

if (!function_exists('canAccessFinanceResource')) {
    function canAccessFinanceResource($resource, $resourceId = null) {
        $security = new FinanceSecurity();
        return $security->canAccess($resource, $resourceId);
    }
}

/**
 * Faculty Security Helper Class
 * Provides faculty-scoped access control for Dean/Faculty Head role
 */
if (!class_exists('FacultySecurity')) {
class FacultySecurity {
    private $db;
    private $auth;
    private $currentUser;
    private $facultyId;
    private $facultyData;
    private $userId;

    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
        $this->currentUser = $this->auth->getCurrentUser();

        if (!$this->currentUser) {
            $this->redirectToLogin('Authentication required');
        }

        $this->userId = (int)$this->currentUser['id'];
        $this->loadFacultyAssignment();
    }

    /**
     * Validate that user has faculty access
     */
    public function validateAccess() {
        if (!$this->currentUser) {
            $this->redirectToLogin('Authentication required');
        }

        $role = strtolower($this->currentUser['role'] ?? '');
        $validRoles = ['faculty_head', 'dean', 'faculty_secretary'];

        if (!in_array($role, $validRoles, true)) {
            $this->redirectToLogin('Access denied. Faculty role required.');
        }

        if (!$this->facultyId || !$this->facultyData) {
            $this->redirectToLogin('No faculty assigned');
        }

        return true;
    }

    /**
     * Load faculty assignment for current user
     */
    private function loadFacultyAssignment() {
        // First, try to get faculty from users.faculty_id
        if (isset($this->currentUser['faculty_id']) && $this->currentUser['faculty_id']) {
            $faculty = $this->db->fetchRow(
                "SELECT * FROM faculties WHERE id = ? AND status = 'active'",
                [$this->currentUser['faculty_id']]
            );

            if ($faculty) {
                $this->facultyId = (int)$faculty['id'];
                $this->facultyData = $faculty;
                return;
            }
        }

        // Try to find by dean_email
        $faculty = $this->db->fetchRow(
            "SELECT * FROM faculties WHERE dean_email = ? AND status = 'active'",
            [$this->currentUser['email']]
        );

        if ($faculty) {
            $this->facultyId = (int)$faculty['id'];
            $this->facultyData = $faculty;
            return;
        }

        // Try to find by secretary_email (if column exists)
        try {
            $faculty = $this->db->fetchRow(
                "SELECT * FROM faculties WHERE secretary_email = ? AND status = 'active'",
                [$this->currentUser['email']]
            );

            if ($faculty) {
                $this->facultyId = (int)$faculty['id'];
                $this->facultyData = $faculty;
                return;
            }
        } catch (Exception $e) {
            // secretary_email column might not exist
        }

        // No faculty found
        $this->facultyId = null;
        $this->facultyData = null;
    }

    /**
     * Get assigned faculty ID
     */
    public function getFacultyId() {
        return $this->facultyId;
    }

    /**
     * Get assigned faculty data
     */
    public function getFacultyData() {
        return $this->facultyData;
    }

    /**
     * Get all departments in assigned faculty
     */
    public function getAssignedDepartments($includeDetails = false) {
        if (!$this->facultyId) {
            return [];
        }

        if ($includeDetails) {
            return $this->db->fetchAll(
                "SELECT d.*,
                        COUNT(DISTINCT c.id) as class_count,
                        COUNT(DISTINCT s.id) as student_count,
                        COUNT(DISTINCT m.id) as module_count
                 FROM departments d
                 LEFT JOIN classes c ON c.department_id = d.id AND c.status = 'active'
                 LEFT JOIN students s ON s.department_id = d.id AND s.status = 'active'
                 LEFT JOIN modules m ON m.department_id = d.id AND m.status = 'active'
                 WHERE d.faculty_id = ? AND d.status = 'active'
                 GROUP BY d.id
                 ORDER BY d.name",
                [$this->facultyId]
            );
        }

        return $this->db->fetchAll(
            "SELECT * FROM departments WHERE faculty_id = ? AND status = 'active' ORDER BY name",
            [$this->facultyId]
        );
    }

    /**
     * Get all classes in assigned faculty
     */
    public function getAssignedClasses($includeDetails = false) {
        if (!$this->facultyId) {
            return [];
        }

        if ($includeDetails) {
            return $this->db->fetchAll(
                "SELECT c.*, d.name as department_name, d.code as department_code,
                        COUNT(DISTINCT s.id) as student_count,
                        COUNT(DISTINCT m.id) as module_count
                 FROM classes c
                 JOIN departments d ON c.department_id = d.id
                 LEFT JOIN students s ON s.class_id = c.id AND s.status = 'active'
                 LEFT JOIN modules m ON m.class_id = c.id AND m.status = 'active'
                 WHERE c.faculty_id = ? AND c.status = 'active'
                 GROUP BY c.id
                 ORDER BY d.name, c.name",
                [$this->facultyId]
            );
        }

        return $this->db->fetchAll(
            "SELECT c.*, d.name as department_name
             FROM classes c
             JOIN departments d ON c.department_id = d.id
             WHERE c.faculty_id = ? AND c.status = 'active'
             ORDER BY d.name, c.name",
            [$this->facultyId]
        );
    }

    /**
     * Get all students in assigned faculty
     */
    public function getAssignedStudents($departmentId = null) {
        if (!$this->facultyId) {
            return [];
        }

        if ($departmentId) {
            return $this->db->fetchAll(
                "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.avatar,
                        c.name as class_name, d.name as department_name
                 FROM students s
                 JOIN users u ON s.user_id = u.id
                 JOIN classes c ON s.class_id = c.id
                 JOIN departments d ON s.department_id = d.id
                 WHERE s.faculty_id = ? AND s.department_id = ? AND s.status = 'active'
                 ORDER BY u.last_name, u.first_name",
                [$this->facultyId, $departmentId]
            );
        }

        return $this->db->fetchAll(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.avatar,
                    c.name as class_name, d.name as department_name
             FROM students s
             JOIN users u ON s.user_id = u.id
             JOIN classes c ON s.class_id = c.id
             JOIN departments d ON s.department_id = d.id
             WHERE s.faculty_id = ? AND s.status = 'active'
             ORDER BY d.name, c.name, u.last_name, u.first_name",
            [$this->facultyId]
        );
    }

    /**
     * Get all modules in assigned faculty
     */
    public function getAssignedModules($departmentId = null) {
        if (!$this->facultyId) {
            return [];
        }

        if ($departmentId) {
            return $this->db->fetchAll(
                "SELECT m.*, d.name as department_name, c.name as class_name
                 FROM modules m
                 JOIN departments d ON m.department_id = d.id
                 LEFT JOIN classes c ON m.class_id = c.id
                 WHERE m.faculty_id = ? AND m.department_id = ? AND m.status = 'active'
                 ORDER BY m.name",
                [$this->facultyId, $departmentId]
            );
        }

        return $this->db->fetchAll(
            "SELECT m.*, d.name as department_name, c.name as class_name
             FROM modules m
             JOIN departments d ON m.department_id = d.id
             LEFT JOIN classes c ON m.class_id = c.id
             WHERE m.faculty_id = ? AND m.status = 'active'
             ORDER BY d.name, m.name",
            [$this->facultyId]
        );
    }

    /**
     * Get current user data
     */
    public function getCurrentUser() {
        return $this->currentUser;
    }

    /**
     * Get database instance
     */
    public function getDatabase() {
        return $this->db;
    }

    /**
     * Check if user can access a specific department
     */
    public function canAccessDepartment($departmentId) {
        if (!$this->facultyId) {
            return false;
        }

        $department = $this->db->fetchRow(
            "SELECT id FROM departments WHERE id = ? AND faculty_id = ?",
            [$departmentId, $this->facultyId]
        );

        return !empty($department);
    }

    /**
     * Check if user can access a specific class
     */
    public function canAccessClass($classId) {
        if (!$this->facultyId) {
            return false;
        }

        $class = $this->db->fetchRow(
            "SELECT id FROM classes WHERE id = ? AND faculty_id = ?",
            [$classId, $this->facultyId]
        );

        return !empty($class);
    }

    /**
     * Redirect to login with error message
     */
    private function redirectToLogin($message) {
        $_SESSION['toast_message'] = $message;
        $_SESSION['toast_type'] = 'error';
        header('Location: ../login.php');
        exit;
    }
}
} // End class_exists check for FacultySecurity

/**
 * StudentSecurity Class
 * Handles security and data scoping for student users
 * Ensures students only access their own data and assigned class/department resources
 */
if (!class_exists('StudentSecurity')) {
class StudentSecurity {
    private $db;
    private $userId;
    private $studentId;
    private $studentData;
    private $classId;
    private $departmentId;
    private $facultyId;

    public function __construct() {
        $this->db = new Database();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->userId = $_SESSION['user_id'] ?? null;

        if (!$this->userId) {
            throw new RuntimeException('User not authenticated');
        }

        $this->loadStudentData();
    }

    /**
     * Validate student access
     * Ensures user has student role and is assigned to a class
     */
    public function validateAccess() {
        $userRole = $_SESSION['user_role'] ?? $_SESSION['role'] ?? '';

        if (strtolower($userRole) !== 'student') {
            throw new RuntimeException('Access denied: Student role required');
        }

        if (!$this->studentId) {
            throw new RuntimeException('Student record not found');
        }

        if (!$this->classId) {
            throw new RuntimeException('Student not assigned to a class');
        }

        return true;
    }

    /**
     * Load student data from database
     */
    private function loadStudentData() {
        $student = $this->db->fetchRow(
            "SELECT s.*, c.name as class_name, c.code as class_code,
                    d.name as department_name, d.code as department_code,
                    f.name as faculty_name, f.code as faculty_code
             FROM students s
             LEFT JOIN classes c ON s.class_id = c.id
             LEFT JOIN departments d ON s.department_id = d.id
             LEFT JOIN faculties f ON s.faculty_id = f.id
             WHERE s.user_id = ? AND s.status = 'active'",
            [$this->userId]
        );

        if ($student) {
            $this->studentId = (int)$student['id'];
            $this->classId = (int)$student['class_id'];
            $this->departmentId = (int)$student['department_id'];
            $this->facultyId = (int)$student['faculty_id'];
            $this->studentData = $student;
        }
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
     * Get department ID
     */
    public function getDepartmentId() {
        return $this->departmentId;
    }

    /**
     * Get faculty ID
     */
    public function getFacultyId() {
        return $this->facultyId;
    }

    /**
     * Get student data
     */
    public function getStudentData() {
        return $this->studentData;
    }

    /**
     * Get database instance
     */
    public function getDatabase() {
        return $this->db;
    }

    /**
     * Get assigned modules for student's class
     */
    public function getAssignedModules($includeDetails = false) {
        if (!$this->classId) {
            return [];
        }

        if ($includeDetails) {
            return $this->db->fetchAll(
                "SELECT m.*,
                        ma.lecturer_id,
                        CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                        u.email as lecturer_email,
                        u.phone as lecturer_phone
                 FROM modules m
                 INNER JOIN module_assignments ma ON m.id = ma.module_id
                 LEFT JOIN lecturers l ON ma.lecturer_id = l.id
                 LEFT JOIN users u ON l.user_id = u.id
                 WHERE ma.class_id = ? AND m.status = 'active'
                 ORDER BY m.name ASC",
                [$this->classId]
            );
        }

        return $this->db->fetchAll(
            "SELECT DISTINCT m.id, m.name, m.code
             FROM modules m
             INNER JOIN module_assignments ma ON m.id = ma.module_id
             WHERE ma.class_id = ? AND m.status = 'active'
             ORDER BY m.name ASC",
            [$this->classId]
        );
    }

    /**
     * Get classmates (students in same class)
     */
    public function getClassmates($includeDetails = false) {
        if (!$this->classId) {
            return [];
        }

        if ($includeDetails) {
            return $this->db->fetchAll(
                "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.username
                 FROM students s
                 INNER JOIN users u ON s.user_id = u.id
                 WHERE s.class_id = ? AND s.id != ? AND s.status = 'active'
                 ORDER BY u.first_name ASC, u.last_name ASC",
                [$this->classId, $this->studentId]
            );
        }

        return $this->db->fetchAll(
            "SELECT s.id, s.registration_number, u.first_name, u.last_name
             FROM students s
             INNER JOIN users u ON s.user_id = u.id
             WHERE s.class_id = ? AND s.id != ? AND s.status = 'active'
             ORDER BY u.first_name ASC, u.last_name ASC",
            [$this->classId, $this->studentId]
        );
    }

    /**
     * Get student's attendance records
     */
    public function getAttendanceRecords($moduleId = null, $startDate = null, $endDate = null) {
        $params = [$this->studentId];
        $whereConditions = ['student_id = ?'];

        if ($moduleId) {
            $whereConditions[] = 'module_id = ?';
            $params[] = $moduleId;
        }

        if ($startDate) {
            $whereConditions[] = 'date >= ?';
            $params[] = $startDate;
        }

        if ($endDate) {
            $whereConditions[] = 'date <= ?';
            $params[] = $endDate;
        }

        $whereClause = implode(' AND ', $whereConditions);

        return $this->db->fetchAll(
            "SELECT a.*, m.name as module_name, m.code as module_code,
                    CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
             FROM attendance a
             LEFT JOIN modules m ON a.module_id = m.id
             LEFT JOIN lecturers l ON a.lecturer_id = l.id
             LEFT JOIN users u ON l.user_id = u.id
             WHERE $whereClause
             ORDER BY a.date DESC, a.created_at DESC",
            $params
        );
    }

    /**
     * Get student's assignments
     */
    public function getAssignments($moduleId = null, $status = null) {
        $params = [$this->classId];
        $whereConditions = ['a.class_id = ?'];

        if ($moduleId) {
            $whereConditions[] = 'a.module_id = ?';
            $params[] = $moduleId;
        }

        if ($status) {
            $whereConditions[] = 'a.status = ?';
            $params[] = $status;
        }

        $whereClause = implode(' AND ', $whereConditions);

        return $this->db->fetchAll(
            "SELECT a.*, m.name as module_name, m.code as module_code,
                    CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                    (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) as submission_count
             FROM assignments a
             LEFT JOIN modules m ON a.module_id = m.id
             LEFT JOIN lecturers l ON a.lecturer_id = l.id
             LEFT JOIN users u ON l.user_id = u.id
             WHERE $whereClause
             ORDER BY a.due_date ASC, a.created_at DESC",
            array_merge($params, [$this->studentId])
        );
    }

    /**
     * Get student's submissions
     */
    public function getSubmissions($assignmentId = null) {
        $params = [$this->studentId];
        $whereConditions = ['student_id = ?'];

        if ($assignmentId) {
            $whereConditions[] = 'assignment_id = ?';
            $params[] = $assignmentId;
        }

        $whereClause = implode(' AND ', $whereConditions);

        return $this->db->fetchAll(
            "SELECT s.*, a.title as assignment_title, a.total_marks,
                    m.name as module_name, m.code as module_code
             FROM submissions s
             LEFT JOIN assignments a ON s.assignment_id = a.id
             LEFT JOIN modules m ON a.module_id = m.id
             WHERE $whereClause
             ORDER BY s.submitted_at DESC",
            $params
        );
    }

    /**
     * Get student's grades
     */
    public function getGrades($moduleId = null) {
        $params = [$this->studentId];
        $whereConditions = ['g.student_id = ?'];

        if ($moduleId) {
            $whereConditions[] = 'g.module_id = ?';
            $params[] = $moduleId;
        }

        $whereClause = implode(' AND ', $whereConditions);

        return $this->db->fetchAll(
            "SELECT g.*, m.name as module_name, m.code as module_code,
                    a.title as assignment_title
             FROM grades g
             LEFT JOIN modules m ON g.module_id = m.id
             LEFT JOIN assignments a ON g.assignment_id = a.id
             WHERE $whereClause
             ORDER BY g.created_at DESC",
            $params
        );
    }

    /**
     * Get class timetable
     */
    public function getTimetable() {
        if (!$this->classId) {
            return [];
        }

        // Try 'timetable' table first
        $timetable = $this->db->fetchAll(
            "SELECT t.*, m.name as module_name, m.code as module_code,
                    CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                    r.name as room_name, r.code as room_code
             FROM timetable t
             LEFT JOIN modules m ON t.module_id = m.id
             LEFT JOIN lecturers l ON t.lecturer_id = l.id
             LEFT JOIN users u ON l.user_id = u.id
             LEFT JOIN rooms r ON t.room_id = r.id
             WHERE t.class_id = ?
             ORDER BY
                FIELD(t.day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
                t.start_time ASC",
            [$this->classId]
        );

        // Fallback to 'timetables' table if empty
        if (empty($timetable)) {
            $timetable = $this->db->fetchAll(
                "SELECT t.*, m.name as module_name, m.code as module_code,
                        CONCAT(u.first_name, ' ', u.last_name) as lecturer_name,
                        r.name as room_name, r.code as room_code
                 FROM timetables t
                 LEFT JOIN modules m ON t.module_id = m.id
                 LEFT JOIN lecturers l ON t.lecturer_id = l.id
                 LEFT JOIN users u ON l.user_id = u.id
                 LEFT JOIN rooms r ON t.room_id = r.id
                 WHERE t.class_id = ?
                 ORDER BY
                    FIELD(t.day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
                    t.start_time ASC",
                [$this->classId]
            );
        }

        return $timetable;
    }

    /**
     * Check if student can access a specific module
     */
    public function canAccessModule($moduleId) {
        $moduleId = (int)$moduleId;
        $modules = $this->getAssignedModules();
        $moduleIds = array_column($modules, 'id');
        return in_array($moduleId, $moduleIds);
    }

    /**
     * Get lecturers for student's class
     */
    public function getClassLecturers() {
        if (!$this->classId) {
            return [];
        }

        return $this->db->fetchAll(
            "SELECT DISTINCT l.*, u.first_name, u.last_name, u.email, u.phone
             FROM lecturers l
             INNER JOIN module_assignments ma ON l.id = ma.lecturer_id
             INNER JOIN users u ON l.user_id = u.id
             WHERE ma.class_id = ?
             ORDER BY u.first_name ASC, u.last_name ASC",
            [$this->classId]
        );
    }

    /**
     * Get payment status
     */
    public function getPaymentStatus() {
        if (!$this->studentId) {
            return null;
        }

        return $this->db->fetchRow(
            "SELECT * FROM student_payments
             WHERE student_id = ?
             ORDER BY created_at DESC
             LIMIT 1",
            [$this->studentId]
        );
    }

    /**
     * Check if student is eligible for exams
     */
    public function isEligibleForExams() {
        // Check attendance threshold
        $attendanceRate = $this->getAttendanceRate();
        if ($attendanceRate < DEFAULT_ATTENDANCE_THRESHOLD) {
            return false;
        }

        // Check payment status (if finance_verified is required)
        if ($this->studentData['finance_verified'] == 0) {
            return false;
        }

        return true;
    }

    /**
     * Get attendance rate
     */
    public function getAttendanceRate() {
        $total = $this->db->count('attendance', 'student_id = ?', [$this->studentId]);
        if ($total == 0) {
            return 100; // No records yet
        }

        $present = $this->db->count('attendance', 'student_id = ? AND status = ?', [$this->studentId, 'present']);
        return round(($present / $total) * 100, 2);
    }
}
} // End class_exists check for StudentSecurity

// Include additional utility files
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security-fixes.php';
require_once __DIR__ . '/../includes/attendance-calculator.php';
require_once __DIR__ . '/../includes/business-logic.php';