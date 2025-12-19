<?php
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

$db = new Database();

try {
    // Get all devices with updated status
    $devices = $db->fetchAll("
        SELECT id, device_name, device_id, status, last_seen,
               CASE 
                   WHEN last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 'online'
                   ELSE 'offline'
               END as real_status
        FROM devices
        ORDER BY device_name
    ");
    
    // Calculate time ago for each device
    foreach ($devices as &$device) {
        $device['last_seen_ago'] = timeAgo($device['last_seen']);
        
        // Update status based on last seen time
        if ($device['status'] !== 'maintenance') {
            $device['status'] = $device['real_status'];
        }
    }
    
    // Get updated statistics
    $stats = [
        'total' => count($devices),
        'online' => count(array_filter($devices, function($d) { return $d['status'] === 'online'; })),
        'offline' => count(array_filter($devices, function($d) { return $d['status'] === 'offline'; })),
        'maintenance' => count(array_filter($devices, function($d) { return $d['status'] === 'maintenance'; }))
    ];
    
    jsonResponse([
        'success' => true,
        'devices' => $devices,
        'stats' => $stats,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Error fetching device status',
        'error' => $e->getMessage()
    ], 500);
}

?>
