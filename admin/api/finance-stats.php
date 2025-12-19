<?php
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

$db = new Database();
$auth = new Auth();

if (!$auth->isAuthenticated()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

try {
    $month = $_GET['month'] ?? date('Y-m');
    
    // Get financial statistics for the month
    $financialStats = $db->fetchRow("
        SELECT
            COUNT(*) as total_payments,
            SUM(amount) as total_amount,
            AVG(amount) as average_payment,
            MAX(amount) as highest_payment,
            MIN(amount) as lowest_payment
        FROM payments
        WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
    ", [$month]) ?? ['total_payments' => 0, 'total_amount' => 0, 'average_payment' => 0, 'highest_payment' => 0, 'lowest_payment' => 0];
    
    // Get payment status breakdown
    $paymentStatus = $db->fetchAll("
        SELECT 
            status,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM payments
        WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
        GROUP BY status
    ", [$month]);
    
    // Get payment method breakdown
    $paymentMethods = $db->fetchAll("
        SELECT 
            payment_method,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM payments
        WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
        GROUP BY payment_method
    ", [$month]);
    
    // Get payment type breakdown
    $paymentTypes = $db->fetchAll("
        SELECT 
            payment_type,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM payments
        WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
        GROUP BY payment_type
    ", [$month]);
    
    // Get top paying students
    $topStudents = $db->fetchAll("
        SELECT 
            s.registration_number,
            u.first_name,
            u.last_name,
            COUNT(p.id) as payment_count,
            SUM(p.amount) as total_paid
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN payments p ON s.id = p.student_id
        WHERE DATE_FORMAT(p.payment_date, '%Y-%m') = ?
        GROUP BY s.id
        ORDER BY total_paid DESC
        LIMIT 10
    ", [$month]);
    
    jsonResponse([
        'success' => true,
        'month' => $month,
        'stats' => $financialStats,
        'by_status' => $paymentStatus ?? [],
        'by_method' => $paymentMethods ?? [],
        'by_type' => $paymentTypes ?? [],
        'top_students' => $topStudents ?? [],
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Error fetching finance statistics',
        'error' => $e->getMessage()
    ], 500);
}
?>
