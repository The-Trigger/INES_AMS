<?php
/**
 * Attendance Management System Configuration
 * INES - Attendance Management System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'ines');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'INES Attendance Management System');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/INES');
define('ADMIN_URL', APP_URL . '/admin');
define('PUBLIC_URL', APP_URL . '/public');
define('API_URL', APP_URL . '/api');
define('GOOGLE_CLIENT_ID', ''); // set via settings to enable Google Sign-In
define('SYSTEM_EMAIL_FALLBACK', 'no-reply@ines.ac.rw');

// File Upload Configuration
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

// Security Configuration
define('JWT_SECRET', 'your-secret-key-change-in-production');
define('PASSWORD_MIN_LENGTH', 8);
define('DEFAULT_PASSWORD', 'ines12');
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Attendance Configuration
define('DEFAULT_ATTENDANCE_THRESHOLD', 75);
define('LATE_THRESHOLD_MINUTES', 15);

// CSRF Configuration
define('CSRF_TOKEN_LIFETIME', 3600);

// IoT Integration Constants
define('IOT_API_URL', APP_URL . '/api/iot_attendance.php');
define('IOT_SYNC_INTERVAL', 15); // seconds
define('IOT_DEVICE_TIMEOUT', 300); // 5 minutes

// Finance Constants
define('DEFAULT_CURRENCY', 'RWF');
define('CURRENCY_SYMBOL', 'â‚£');
define('DECIMAL_PLACES', 2);
define('INVOICE_PREFIX', 'INV');
define('RECEIPT_PREFIX', 'RCP');
define('TRANSACTION_PREFIX', 'TXN');

// Payment Methods
define('PAYMENT_METHODS', [
    'cash' => 'Cash',
    'bank_transfer' => 'Bank Transfer',
    'mobile_money' => 'Mobile Money',
    'card' => 'Credit/Debit Card',
    'check' => 'Check',
    'scholarship' => 'Scholarship',
    'waiver' => 'Waiver'
]);

// Fee Categories
define('FEE_CATEGORIES', [
    'tuition' => 'Tuition Fees',
    'registration' => 'Registration Fees',
    'library' => 'Library Fees',
    'laboratory' => 'Laboratory Fees',
    'hostel' => 'Hostel Fees',
    'examination' => 'Examination Fees',
    'sports' => 'Sports Fees',
    'transport' => 'Transport Fees',
    'other' => 'Other Fees'
]);

// Fee Status
define('FEE_STATUS', [
    'paid' => 'Paid',
    'partial' => 'Partially Paid',
    'unpaid' => 'Unpaid',
    'overdue' => 'Overdue',
    'waived' => 'Waived'
]);

// Transaction Types
define('TRANSACTION_TYPES', [
    'payment' => 'Payment',
    'refund' => 'Refund',
    'adjustment' => 'Adjustment',
    'waiver' => 'Waiver',
    'scholarship' => 'Scholarship'
]);

// Academic Terms
define('ACADEMIC_TERMS', [
    'semester_1' => 'Semester 1',
    'semester_2' => 'Semester 2',
    'trimester_1' => 'Trimester 1',
    'trimester_2' => 'Trimester 2',
    'trimester_3' => 'Trimester 3',
    'annual' => 'Annual'
]);

// Grading Constants
define('GRADE_SCALE', [
    'A+' => [90, 100],
    'A' => [80, 89],
    'B+' => [75, 79],
    'B' => [70, 74],
    'C+' => [65, 69],
    'C' => [60, 64],
    'D' => [50, 59],
    'F' => [0, 49]
]);

// Assessment Types
define('ASSESSMENT_TYPES', [
    'assignment' => 'Assignment',
    'quiz' => 'Quiz',
    'midterm' => 'Midterm Exam',
    'final' => 'Final Exam',
    'project' => 'Project',
    'presentation' => 'Presentation',
    'practical' => 'Practical'
]);

// Pagination Constants
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// Draft Management Constants
define('AUTO_SAVE_INTERVAL', 30); // seconds
define('DRAFT_EXPIRY_DAYS', 30);
define('MAX_DRAFTS_PER_USER', 100);

// Role Constants
define('STAFF_ROLES', [
    'staff_secretary' => 'Staff Secretary',
    'faculty_secretary' => 'Faculty Secretary',
    'department_secretary' => 'Department Secretary'
]);

define('Lecturer_ROLES', [
    'Lecturer' => 'Lecturer',
    'senior_Lecturer' => 'Senior Lecturer',
    'head_Lecturer' => 'Head Lecturer'
]);

// Status Constants
define('DRAFT_STATUSES', [
    'draft' => 'Draft',
    'pending' => 'Pending Approval',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'published' => 'Published'
]);

// Notification Types (consolidated from all panels)
define('NOTIFICATION_TYPES', [
    // Staff notifications
    'draft_approved' => 'Draft Approved',
    'draft_rejected' => 'Draft Rejected',
    'new_assignment' => 'New Assignment',
    'timetable_change' => 'Timetable Change',
    'attendance_alert' => 'Attendance Alert',
    // Lecturer notifications
    'assignment_due' => 'Assignment Due',
    'grade_submitted' => 'Grade Submitted',
    'notice_new' => 'New Notice',
    'message_received' => 'Message Received',
    // Finance notifications
    'payment_confirmation' => 'Payment Confirmation',
    'payment_deadline' => 'Payment Deadline',
    'unpaid_invoice' => 'Unpaid Invoice',
    'fee_reminder' => 'Fee Reminder',
    'receipt_generated' => 'Receipt Generated'
]);

// Report Types
define('REPORT_TYPES', [
    'fee_collection' => 'Fee Collection Summary',
    'outstanding_balances' => 'Outstanding Balances',
    'payment_receipts' => 'Payment Receipt Logs',
    'department_income' => 'Department Income Breakdown',
    'student_fees' => 'Student Fee Status',
    'transaction_log' => 'Transaction Log'
]);

// Panel-specific upload paths
define('STAFF_UPLOAD_PATH', UPLOAD_PATH . 'staff/');
define('Lecturer_UPLOAD_PATH', UPLOAD_PATH . 'Lecturer/');
define('FINANCE_UPLOAD_PATH', UPLOAD_PATH . 'finance/');

// Timezone Configuration
date_default_timezone_set('Africa/Kigali');

// Create uploads directory if it doesn't exist
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
    mkdir(UPLOAD_PATH . 'avatars/', 0755, true);
    mkdir(UPLOAD_PATH . 'documents/', 0755, true);
    mkdir(UPLOAD_PATH . 'gallery/', 0755, true);
    mkdir(UPLOAD_PATH . 'news/', 0755, true);
    mkdir(STAFF_UPLOAD_PATH, 0755, true);
    mkdir(Lecturer_UPLOAD_PATH, 0755, true);
    mkdir(FINANCE_UPLOAD_PATH, 0755, true);
}

// Autoload classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Include utility functions
require_once __DIR__ . '/functions.php';