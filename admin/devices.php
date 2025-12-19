<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'IoT Device Management';
$pageSubtitle = 'Manage ESP32 devices and monitor connection status';

require_once 'includes/header.php';

$db = new Database();

// Handle device actions
$action = $_GET['action'] ?? 'list';
$deviceId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

if ($_POST) {
    switch ($action) {
        case 'add':
        case 'edit':
            $deviceData = [
                'device_name' => sanitize($_POST['device_name']),
                'device_id' => sanitize($_POST['device_id']),
                'location' => sanitize($_POST['location']),
                'description' => sanitize($_POST['description']),
                'ip_address' => sanitize($_POST['ip_address']),
                'mac_address' => sanitize($_POST['mac_address']),
                'firmware_version' => sanitize($_POST['firmware_version']),
                'device_type' => sanitize($_POST['device_type']),
                'room_id' => !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null,
                'latitude' => !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null,
                'longitude' => !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null,
                'status' => sanitize($_POST['status']),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($action === 'add') {
                $deviceData['created_at'] = date('Y-m-d H:i:s');
                $deviceData['last_seen'] = date('Y-m-d H:i:s');
                
                if ($db->insert('devices', $deviceData)) {
                    $message = 'Device added successfully';
                    $messageType = 'success';
                    $action = 'list';
                } else {
                    $message = 'Error adding device';
                    $messageType = 'error';
                }
            } else {
                if ($db->update('devices', $deviceData, 'id = ?', [$deviceId])) {
                    $message = 'Device updated successfully';
                    $messageType = 'success';
                    $action = 'list';
                } else {
                    $message = 'Error updating device';
                    $messageType = 'error';
                }
            }
            break;
            
        case 'delete':
            if ($db->delete('devices', 'id = ?', [$deviceId])) {
                $message = 'Device deleted successfully';
                $messageType = 'success';
            } else {
                $message = 'Error deleting device';
                $messageType = 'error';
            }
            $action = 'list';
            break;
    }
}

// Get device for editing
$device = null;
if ($action === 'edit' && $deviceId) {
    $device = $db->fetchRow("SELECT * FROM devices WHERE id = ?", [$deviceId]);
    if (!$device) {
        $action = 'list';
        $message = 'Device not found';
        $messageType = 'error';
    }
}

// Get all devices for listing
$devices = [];
$deviceStats = [];
if ($action === 'list') {
    try {
        $devices = $db->fetchAll("
            SELECT d.*, r.name as room_name, r.location as room_location
            FROM devices d
            LEFT JOIN rooms r ON d.room_id = r.id
            ORDER BY d.created_at DESC
        ");
        
        $deviceStats = [
            'total' => $db->count('devices'),
            'online' => $db->count('devices', 'status = ? AND last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)', ['online']),
            'offline' => $db->count('devices', 'status = ? OR last_seen < DATE_SUB(NOW(), INTERVAL 5 MINUTE)', ['offline']),
            'maintenance' => $db->count('devices', 'status = ?', ['maintenance'])
        ];
    } catch (Exception $e) {
        $devices = [];
        $deviceStats = ['total' => 0, 'online' => 0, 'offline' => 0, 'maintenance' => 0];
    }
}

// Get rooms for dropdown
$rooms = [];
try {
    $rooms = $db->fetchAll("SELECT id, name, location FROM rooms WHERE status = 'active' ORDER BY name");
} catch (Exception $e) {
    $rooms = [];
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Device Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-microchip"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($deviceStats['total']); ?></div>
            <div class="stats-card-label">Total Devices</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-wifi"></i>
            </div>
            <div class="stats-card-number" id="online-count"><?php echo number_format($deviceStats['online']); ?></div>
            <div class="stats-card-label">Online</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stats-card-number" id="offline-count"><?php echo number_format($deviceStats['offline']); ?></div>
            <div class="stats-card-label">Offline</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card red">
            <div class="stats-card-icon red">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($deviceStats['maintenance']); ?></div>
            <div class="stats-card-label">Maintenance</div>
        </div>
    </div>
</div>

<!-- Device Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-microchip text-primary"></i>
            IoT Devices
            <span class="real-time-indicator"></span>
        </h5>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshDeviceStatus()">
                <i class="fas fa-sync-alt"></i>
                Refresh Status
            </button>
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Add Device
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($devices)): ?>
            <div class="text-center py-5">
                <i class="fas fa-microchip fa-3x text-muted mb-3"></i>
                <h5>No Devices Found</h5>
                <p class="text-muted">Start by adding your first IoT device to the system.</p>
                <a href="?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add First Device
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="devicesTable">
                    <thead>
                        <tr>
                            <th>Device Info</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Last Seen</th>
                            <th>Connection</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($devices as $dev): ?>
                        <tr data-device-id="<?php echo $dev['id']; ?>">
                            <td>
                                <div class="device-info">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($dev['device_name']); ?></h6>
                                    <small class="text-muted">
                                        ID: <?php echo htmlspecialchars($dev['device_id']); ?><br>
                                        Type: <?php echo htmlspecialchars($dev['device_type']); ?>
                                    </small>
                                </div>
                            </td>
                            <td>
                                <div class="location-info">
                                    <?php if ($dev['room_name']): ?>
                                        <strong><?php echo htmlspecialchars($dev['room_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($dev['room_location']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted"><?php echo htmlspecialchars($dev['location']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($dev['latitude'] && $dev['longitude']): ?>
                                        <br><small class="text-info">
                                            <i class="fas fa-map-marker-alt"></i>
                                            GPS: <?php echo $dev['latitude']; ?>, <?php echo $dev['longitude']; ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo getDeviceStatusColor($dev['status']); ?> device-status" 
                                      data-device-id="<?php echo $dev['id']; ?>">
                                    <?php echo ucfirst($dev['status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="last-seen" data-device-id="<?php echo $dev['id']; ?>">
                                    <?php echo timeAgo($dev['last_seen']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="connection-info">
                                    <?php if ($dev['ip_address']): ?>
                                        <small class="text-muted">
                                            IP: <?php echo htmlspecialchars($dev['ip_address']); ?><br>
                                            FW: v<?php echo htmlspecialchars($dev['firmware_version']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewDevice(<?php echo $dev['id']; ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="?action=edit&id=<?php echo $dev['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-success" onclick="pingDevice(<?php echo $dev['id']; ?>)" title="Ping Device">
                                        <i class="fas fa-satellite-dish"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteDevice(<?php echo $dev['id']; ?>)" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Device Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> text-primary"></i>
            <?php echo $action === 'add' ? 'Add New Device' : 'Edit Device'; ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" class="device-form">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="device_name" class="form-label">Device Name *</label>
                        <input type="text" class="form-control" id="device_name" name="device_name" 
                               value="<?php echo htmlspecialchars($device['device_name'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="device_id" class="form-label">Device ID *</label>
                        <input type="text" class="form-control" id="device_id" name="device_id" 
                               value="<?php echo htmlspecialchars($device['device_id'] ?? ''); ?>" required>
                        <small class="form-text text-muted">Unique identifier for the ESP32 device</small>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="device_type" class="form-label">Device Type *</label>
                        <select class="form-control" id="device_type" name="device_type" required>
                            <option value="">Select Type</option>
                            <option value="rfid_reader" <?php echo ($device['device_type'] ?? '') === 'rfid_reader' ? 'selected' : ''; ?>>RFID Reader</option>
                            <option value="fingerprint_scanner" <?php echo ($device['device_type'] ?? '') === 'fingerprint_scanner' ? 'selected' : ''; ?>>Fingerprint Scanner</option>
                            <option value="qr_scanner" <?php echo ($device['device_type'] ?? '') === 'qr_scanner' ? 'selected' : ''; ?>>QR Code Scanner</option>
                            <option value="access_control" <?php echo ($device['device_type'] ?? '') === 'access_control' ? 'selected' : ''; ?>>Access Control</option>
                            <option value="environmental" <?php echo ($device['device_type'] ?? '') === 'environmental' ? 'selected' : ''; ?>>Environmental Sensor</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="online" <?php echo ($device['status'] ?? 'online') === 'online' ? 'selected' : ''; ?>>Online</option>
                            <option value="offline" <?php echo ($device['status'] ?? '') === 'offline' ? 'selected' : ''; ?>>Offline</option>
                            <option value="maintenance" <?php echo ($device['status'] ?? '') === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="room_id" class="form-label">Room Assignment</label>
                        <select class="form-control" id="room_id" name="room_id">
                            <option value="">Select Room</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['id']; ?>" 
                                        <?php echo ($device['room_id'] ?? '') == $room['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($room['name'] . ' - ' . $room['location']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="location" class="form-label">Location Description</label>
                        <input type="text" class="form-control" id="location" name="location" 
                               value="<?php echo htmlspecialchars($device['location'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($device['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="ip_address" class="form-label">IP Address</label>
                        <input type="text" class="form-control" id="ip_address" name="ip_address" 
                               value="<?php echo htmlspecialchars($device['ip_address'] ?? ''); ?>"
                               pattern="^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="mac_address" class="form-label">MAC Address</label>
                        <input type="text" class="form-control" id="mac_address" name="mac_address" 
                               value="<?php echo htmlspecialchars($device['mac_address'] ?? ''); ?>"
                               pattern="^([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})$">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label for="firmware_version" class="form-label">Firmware Version</label>
                        <input type="text" class="form-control" id="firmware_version" name="firmware_version" 
                               value="<?php echo htmlspecialchars($device['firmware_version'] ?? '1.0.0'); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label for="latitude" class="form-label">Latitude</label>
                        <input type="number" class="form-control" id="latitude" name="latitude" 
                               value="<?php echo $device['latitude'] ?? ''; ?>" step="any" min="-90" max="90">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label for="longitude" class="form-label">Longitude</label>
                        <input type="number" class="form-control" id="longitude" name="longitude" 
                               value="<?php echo $device['longitude'] ?? ''; ?>" step="any" min="-180" max="180">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <button type="button" class="btn btn-info" onclick="getCurrentLocation()">
                    <i class="fas fa-map-marker-alt"></i>
                    Get Current Location
                </button>
                <button type="button" class="btn btn-secondary" onclick="showMap()">
                    <i class="fas fa-map"></i>
                    Select on Map
                </button>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $action === 'add' ? 'Add Device' : 'Update Device'; ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Device Details Modal -->
<div class="modal fade" id="deviceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Device Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="deviceModalBody">
                <!-- Device details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Map Modal -->
<div class="modal fade" id="mapModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Device Location</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="map" style="height: 400px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="confirmLocation()">Confirm Location</button>
            </div>
        </div>
    </div>
</div>

<style>
    .device-info h6 {
        color: var(--primary-green);
        font-weight: 600;
    }
    
    .location-info {
        line-height: 1.4;
    }
    
    .connection-info {
        font-size: 0.875rem;
    }
    
    .real-time-indicator {
        display: inline-block;
        width: 8px;
        height: 8px;
        background: #28a745;
        border-radius: 50%;
        animation: pulse 2s infinite;
        margin-left: 0.5rem;
    }
    
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
    
    .device-form .form-control:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }
    
    .stats-card.red .stats-card-icon {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
    }
</style>

<?php
$inlineJS = "
// Device management JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh device status every 30 seconds
    setInterval(refreshDeviceStatus, 30000);
    
    // Initialize form validation
    initializeFormValidation();
    
    console.log('Device management loaded');
});

function refreshDeviceStatus() {
    fetch('../api/device-status-all.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDeviceStatuses(data.devices);
                updateDeviceStats(data.stats);
            }
        })
        .catch(error => console.error('Error refreshing device status:', error));
}

function updateDeviceStatuses(devices) {
    devices.forEach(device => {
        const row = document.querySelector('[data-device-id=\"' + device.id + '\"]');
        if (row) {
            const statusBadge = row.querySelector('.device-status');
            const lastSeenSpan = row.querySelector('.last-seen');
            
            if (statusBadge) {
                statusBadge.className = 'badge badge-' + getStatusColor(device.status) + ' device-status';
                statusBadge.textContent = device.status.charAt(0).toUpperCase() + device.status.slice(1);
            }
            
            if (lastSeenSpan) {
                lastSeenSpan.textContent = device.last_seen_ago;
            }
        }
    });
}

function updateDeviceStats(stats) {
    const onlineCount = document.getElementById('online-count');
    const offlineCount = document.getElementById('offline-count');
    
    if (onlineCount) onlineCount.textContent = stats.online.toLocaleString();
    if (offlineCount) offlineCount.textContent = stats.offline.toLocaleString();
}

function getStatusColor(status) {
    switch (status) {
        case 'online': return 'success';
        case 'offline': return 'danger';
        case 'maintenance': return 'warning';
        default: return 'secondary';
    }
}

function viewDevice(deviceId) {
    fetch('../api/device-details.php?id=' + deviceId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('deviceModalBody').innerHTML = data.html;
                new bootstrap.Modal(document.getElementById('deviceModal')).show();
            }
        })
        .catch(error => console.error('Error loading device details:', error));
}

function pingDevice(deviceId) {
    const button = event.target.closest('button');
    const originalContent = button.innerHTML;
    
    button.innerHTML = '<i class=\"fas fa-spinner fa-spin\"></i>';
    button.disabled = true;
    
    fetch('../api/ping-device.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({device_id: deviceId})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Device pinged successfully', 'success');
        } else {
            showToast('Failed to ping device: ' + data.message, 'error');
        }
    })
    .catch(error => {
        showToast('Error pinging device', 'error');
    })
    .finally(() => {
        button.innerHTML = originalContent;
        button.disabled = false;
    });
}

function deleteDevice(deviceId) {
    if (confirm('Are you sure you want to delete this device? This action cannot be undone.')) {
        window.location.href = '?action=delete&id=' + deviceId;
    }
}

function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            document.getElementById('latitude').value = position.coords.latitude.toFixed(6);
            document.getElementById('longitude').value = position.coords.longitude.toFixed(6);
            showToast('Location obtained successfully', 'success');
        }, function(error) {
            showToast('Error getting location: ' + error.message, 'error');
        });
    } else {
        showToast('Geolocation is not supported by this browser', 'error');
    }
}

function showMap() {
    // Initialize Google Maps (requires Google Maps API)
    new bootstrap.Modal(document.getElementById('mapModal')).show();
}

function confirmLocation() {
    // Implement map location confirmation
    bootstrap.Modal.getInstance(document.getElementById('mapModal')).hide();
}

function initializeFormValidation() {
    const form = document.querySelector('.device-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateDeviceForm()) {
                e.preventDefault();
            }
        });
    }
}

function validateDeviceForm() {
    const deviceId = document.getElementById('device_id').value.trim();
    const deviceName = document.getElementById('device_name').value.trim();
    
    if (!deviceId || !deviceName) {
        showToast('Please fill in all required fields', 'error');
        return false;
    }
    
    const ipAddress = document.getElementById('ip_address').value.trim();
    if (ipAddress && !isValidIP(ipAddress)) {
        showToast('Please enter a valid IP address', 'error');
        return false;
    }
    
    return true;
}

function isValidIP(ip) {
    const ipRegex = /^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/;
    return ipRegex.test(ip);
}

function showToast(message, type) {
    // Implement toast notification
    console.log(type + ': ' + message);
}
";

require_once 'includes/footer.php';
?>
