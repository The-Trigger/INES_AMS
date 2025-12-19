<?php
/**
 * Notifications API Endpoint
 * Handles user notifications
 */

// Start output buffering BEFORE anything else
ob_start();

// Suppress all error output to prevent JSON corruption
ini_set('display_errors', 0);
error_reporting(0);

// Set JSON header first, before ANY output
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Capture any errors in a variable instead of outputting them
$errors = [];
set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$errors) {
    $errors[] = $errstr;
    return true;
});

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200);
    exit;
}

try {
    // Check if user is logged in
    if (!isset($_SESSION) || session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    
    // Clear any output buffered so far
    ob_end_clean();
    
    if (!isset($_SESSION['user_id'])) {
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required',
            'notifications' => [],
            'unread_count' => 0
        ]);
        exit;
    }
    
    // Load database class directly without config
    require_once '../classes/Database.php';
    
    // Clear any output from includes
    ob_end_clean();
    
    $db = new Database();
    $userId = $_SESSION['user_id'];
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // Get user notifications
        $limit = min(50, (int)($_GET['limit'] ?? 20));
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        
        try {
            // Get notifications
            $notifications = $db->fetchAll("
                SELECT * FROM notifications
                WHERE user_id = ? OR user_id IS NULL
                ORDER BY created_at DESC
                LIMIT {$limit} OFFSET {$offset}
            ", [$userId]);
            
            // Get unread count
            $unreadResult = $db->fetchRow("
                SELECT COUNT(*) as count
                FROM notifications
                WHERE (user_id = ? OR user_id IS NULL) AND read_status = 0
            ", [$userId]);
            
            $unreadCount = $unreadResult['count'] ?? 0;
            
            // Format notifications
            $formattedNotifications = [];
            if (is_array($notifications)) {
                foreach ($notifications as $notification) {
                    $formattedNotifications[] = [
                        'id' => $notification['id'] ?? null,
                        'title' => $notification['title'] ?? '',
                        'message' => $notification['message'] ?? '',
                        'type' => $notification['type'] ?? 'info',
                        'read' => (bool)($notification['read_status'] ?? false),
                        'created_at' => $notification['created_at'] ?? date('Y-m-d H:i:s')
                    ];
                }
            }
            
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'notifications' => $formattedNotifications,
                'unread_count' => (int)$unreadCount,
                'total' => count($formattedNotifications)
            ]);
        } catch (Exception $e) {
            http_response_code(200);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to fetch notifications',
                'notifications' => [],
                'unread_count' => 0
            ]);
        }
        exit;
        
    } elseif ($method === 'PUT') {
        // Mark notification as read
        $input = json_decode(file_get_contents('php://input'), true);
        $notificationId = $input['id'] ?? null;
        
        if (!$notificationId) {
            http_response_code(200);
            echo json_encode(['success' => false, 'message' => 'Notification ID required']);
            exit;
        }
        
        try {
            // Mark as read
            $updated = $db->update(
                'notifications',
                ['read_status' => 1, 'read_at' => date('Y-m-d H:i:s')],
                'id = ? AND (user_id = ? OR user_id IS NULL)',
                [$notificationId, $userId]
            );
            
            if ($updated) {
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
            } else {
                http_response_code(200);
                echo json_encode(['success' => false, 'message' => 'Notification not found']);
            }
        } catch (Exception $e) {
            http_response_code(200);
            echo json_encode(['success' => false, 'message' => 'Error updating notification']);
        }
        exit;
        
    } elseif ($method === 'POST') {
        // Create new notification
        $input = json_decode(file_get_contents('php://input'), true);
        
        $requiredFields = ['title', 'message'];
        foreach ($requiredFields as $field) {
            if (empty($input[$field])) {
                http_response_code(200);
                echo json_encode(['success' => false, 'message' => "Missing required field: {$field}"]);
                exit;
            }
        }
        
        try {
            $notificationData = [
                'user_id' => $input['user_id'] ?? null,
                'title' => substr($input['title'] ?? '', 0, 255),
                'message' => $input['message'] ?? '',
                'type' => $input['type'] ?? 'info',
                'created_at' => date('Y-m-d H:i:s'),
                'read_status' => 0
            ];
            
            $notificationId = $db->insert('notifications', $notificationData);
            
            if ($notificationId) {
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'message' => 'Notification created successfully',
                    'id' => $notificationId
                ]);
            } else {
                http_response_code(200);
                echo json_encode(['success' => false, 'message' => 'Failed to create notification']);
            }
        } catch (Exception $e) {
            http_response_code(200);
            echo json_encode(['success' => false, 'message' => 'Error creating notification']);
        }
        exit;
        
    } else {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }
    
} catch (Exception $e) {
    // Return error response
    http_response_code(200);
    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'notifications' => [],
        'unread_count' => 0
    ]);
    exit;
} finally {
    // Restore error handler
    restore_error_handler();
}