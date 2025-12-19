<?php
/**
 * IoT Device Status API Endpoint
 * Handles device registration, status updates, and health checks
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';

try {
    $db = new Database();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // Get device status
        $deviceId = $_GET['device_id'] ?? null;
        
        if (!$deviceId) {
            jsonResponse(['success' => false, 'message' => 'Device ID required'], 400);
        }
        
        $device = $db->fetchRow("SELECT * FROM devices WHERE device_id = ?", [$deviceId]);
        
        if (!$device) {
            jsonResponse(['success' => false, 'message' => 'Device not found'], 404);
        }
        
        // Update last seen
        $db->update('devices', ['last_seen' => date('Y-m-d H:i:s')], 'device_id = ?', [$deviceId]);
        
        jsonResponse([
            'success' => true,
            'data' => [
                'device_id' => $device['device_id'],
                'name' => $device['name'],
                'type' => $device['type'],
                'location' => $device['location'],
                'status' => $device['status'],
                'last_seen' => $device['last_seen'],
                'firmware_version' => $device['firmware_version']
            ]
        ]);
        
    } elseif ($method === 'POST') {
        // Register new device or update existing
        $input = json_decode(file_get_contents('php://input'), true);
        
        $requiredFields = ['device_id', 'name', 'type'];
        foreach ($requiredFields as $field) {
            if (empty($input[$field])) {
                jsonResponse(['success' => false, 'message' => "Missing required field: {$field}"], 400);
            }
        }
        
        $deviceData = [
            'device_id' => sanitize($input['device_id']),
            'name' => sanitize($input['name']),
            'type' => sanitize($input['type']),
            'location' => sanitize($input['location'] ?? ''),
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'mac_address' => sanitize($input['mac_address'] ?? ''),
            'firmware_version' => sanitize($input['firmware_version'] ?? ''),
            'status' => 'online',
            'last_seen' => date('Y-m-d H:i:s')
        ];
        
        // Check if device exists
        $existingDevice = $db->fetchRow("SELECT * FROM devices WHERE device_id = ?", [$deviceData['device_id']]);
        
        if ($existingDevice) {
            // Update existing device
            $deviceData['updated_at'] = date('Y-m-d H:i:s');
            unset($deviceData['device_id']); // Don't update device_id
            
            $updated = $db->update('devices', $deviceData, 'device_id = ?', [$input['device_id']]);
            
            if ($updated) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Device updated successfully',
                    'action' => 'updated'
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Failed to update device'], 500);
            }
        } else {
            // Register new device
            $deviceData['created_at'] = date('Y-m-d H:i:s');
            $deviceId = $db->insert('devices', $deviceData);
            
            if ($deviceId) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Device registered successfully',
                    'action' => 'registered',
                    'id' => $deviceId
                ], 201);
            } else {
                jsonResponse(['success' => false, 'message' => 'Failed to register device'], 500);
            }
        }
        
    } elseif ($method === 'PUT') {
        // Update device status
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (empty($input['device_id'])) {
            jsonResponse(['success' => false, 'message' => 'Device ID required'], 400);
        }
        
        $deviceId = sanitize($input['device_id']);
        $status = sanitize($input['status'] ?? 'online');
        
        // Validate status
        $validStatuses = ['online', 'offline', 'maintenance'];
        if (!in_array($status, $validStatuses)) {
            jsonResponse(['success' => false, 'message' => 'Invalid status'], 400);
        }
        
        $updateData = [
            'status' => $status,
            'last_seen' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Add optional fields
        if (isset($input['firmware_version'])) {
            $updateData['firmware_version'] = sanitize($input['firmware_version']);
        }
        
        if (isset($input['location'])) {
            $updateData['location'] = sanitize($input['location']);
        }
        
        $updated = $db->update('devices', $updateData, 'device_id = ?', [$deviceId]);
        
        if ($updated) {
            jsonResponse([
                'success' => true,
                'message' => 'Device status updated successfully'
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Device not found or update failed'], 404);
        }
        
    } else {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Device Status API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}
?>
