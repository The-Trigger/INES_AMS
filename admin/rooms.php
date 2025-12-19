<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Room Management';
$pageSubtitle = 'Manage rooms and facilities';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$roomId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        $currentStep = isset($_POST['current_step']) ? (int)$_POST['current_step'] : (is_numeric($step) ? (int)$step : 1);
        $currentStep = max(1, min(3, $currentStep));
        $step = $currentStep;

        if ($action === 'add' && $currentStep === 3) {
            // Prepare coordinates JSON if GPS data exists
            $coordinates = null;
            if (!empty($_SESSION['room_form']['gps_corner1_lat'])) {
                $coordinates = json_encode([
                    'corner1' => ['lat' => (float)$_SESSION['room_form']['gps_corner1_lat'], 'lng' => (float)$_SESSION['room_form']['gps_corner1_lng']],
                    'corner2' => ['lat' => (float)$_SESSION['room_form']['gps_corner2_lat'], 'lng' => (float)$_SESSION['room_form']['gps_corner2_lng']],
                    'corner3' => ['lat' => (float)$_SESSION['room_form']['gps_corner3_lat'], 'lng' => (float)$_SESSION['room_form']['gps_corner3_lng']],
                    'corner4' => ['lat' => (float)$_SESSION['room_form']['gps_corner4_lat'], 'lng' => (float)$_SESSION['room_form']['gps_corner4_lng']]
                ]);
            }
            
            // Prepare equipment as comma-separated string
            $equipment = '';
            if (!empty($_SESSION['room_form']['equipment']) && is_array($_SESSION['room_form']['equipment'])) {
                $equipment = implode(', ', $_SESSION['room_form']['equipment']);
            }
            
            $data = [
                'name' => sanitize($_SESSION['room_form']['name']),
                'number' => sanitize($_SESSION['room_form']['number']),
                'floor' => sanitize($_SESSION['room_form']['floor']),
                'coordinates' => $coordinates,
                'capacity' => (int)$_SESSION['room_form']['capacity'],
                'category' => sanitize($_SESSION['room_form']['category']),
                'equipment' => $equipment,
                'status' => 'active'
            ];
            
            if ($db->insert('rooms', $data)) {
                unset($_SESSION['room_form']);
                $message = 'Room created successfully';
                $messageType = 'success';
                $action = 'list';
            } else {
                $message = 'Failed to create room. Please try again.';
                $messageType = 'error';
            }
        } else {
            // Store form data in session
            if (!isset($_SESSION['room_form'])) {
                $_SESSION['room_form'] = [];
            }
            
            foreach ($_POST as $key => $value) {
                if ($key === 'equipment' && is_array($value)) {
                    $_SESSION['room_form'][$key] = array_values(array_filter(array_map('sanitize', $value)));
                } elseif (is_array($value)) {
                    $_SESSION['room_form'][$key] = $value;
                } else {
                    $_SESSION['room_form'][$key] = sanitize($value);
                }
            }

            // Clear old equipment values
            if (isset($_SESSION['room_form']['equipment'])) {
                $_SESSION['room_form']['equipment'] = array_values(array_filter($_SESSION['room_form']['equipment']));
            }

            if ($currentStep < 3) {
                $step = $currentStep + 1;
            } else {
                $step = 3;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$rooms = [];
$stats = [];

try {
    $rooms = $db->fetchAll("
        SELECT r.*,
               (SELECT COUNT(*) FROM module_assignments ma WHERE ma.room_id = r.id) AS timetable_count
        FROM rooms r
        ORDER BY r.floor, r.number
    ");
    
    $stats = [
        'total' => $db->count('rooms'),
        'teaching' => $db->count('rooms', 'category = ?', ['teaching']),
        'lab' => $db->count('rooms', 'category = ?', ['computer_lab']),
        'other' => $db->count('rooms', 'category NOT IN (?, ?)', ['teaching', 'computer_lab'])
    ];
} catch (Exception $e) {
    $rooms = [];
    $stats = ['total' => 0, 'teaching' => 0, 'lab' => 0, 'other' => 0];
    $message = 'Error fetching rooms: ' . $e->getMessage();
    $messageType = 'error';
}

// Equipment lists by category
$equipmentLists = [
    'teaching' => ['Projector', 'Whiteboard', 'Speakers', 'Air Conditioning', 'Chairs', 'Tables'],
    'computer_lab' => ['Computers', 'Network Equipment', 'Lab Benches', 'Power Outlets', 'Safety Equipment', 'Storage'],
    'lab' => ['Lab Equipment', 'Safety Equipment', 'Lab Benches', 'Power Outlets', 'Storage', 'Ventilation'],
    'library' => ['Bookshelves', 'Reading Tables', 'Computers', 'Printers', 'Study Rooms', 'WiFi'],
    'workshop' => ['Tools', 'Workbenches', 'Safety Equipment', 'Storage', 'Ventilation', 'Power Tools']
];
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-door-open"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Rooms</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-chalkboard"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['teaching']); ?></div>
            <div class="stats-card-label">Teaching Rooms</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-flask"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['lab']); ?></div>
            <div class="stats-card-label">Laboratories</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-tools"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['other']); ?></div>
            <div class="stats-card-label">Other Facilities</div>
        </div>
    </div>
</div>

<!-- Room Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-door-open text-primary"></i> Room Management
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" style="width: 200px;" onchange="filterByCategory(this.value)">
                <option value="">All Categories</option>
                <option value="teaching_room">Teaching Rooms</option>
                <option value="lab">Laboratories</option>
                <option value="library">Library</option>
                <option value="workshop">Workshop</option>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search rooms..." style="width: 300px;">
            <a href="?action=add&step=1" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Room
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="roomsTable">
                <thead>
                    <tr>
                        <th>Room Info</th>
                        <th>Location</th>
                        <th>Category</th>
                        <th>Capacity</th>
                        <th>Equipment</th>
                        <th>Usage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $room): ?>
                    <tr data-category="<?php echo htmlspecialchars($room['category']); ?>">
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($room['name']); ?></h6>
                            <small class="text-muted">Room: <strong><?php echo htmlspecialchars($room['number']); ?></strong></small>
                        </td>
                        <td>
                            <div class="location-info">
                                <?php if (!empty($room['location'])): ?>
                                    <small><i class="fas fa-building"></i> <?php echo htmlspecialchars($room['location']); ?></small><br>
                                <?php endif; ?>
                                <small><i class="fas fa-layer-group"></i> Floor <?php echo htmlspecialchars($room['floor'] ?? 'N/A'); ?></small>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo getRoomCategoryColor($room['category']); ?>">
                                <?php echo ucwords(str_replace('_', ' ', $room['category'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo $room['capacity']; ?> people</span>
                        </td>
                        <td>
                            <div class="equipment-list">
                                <?php 
                                $equipmentRaw = $room['equipment'] ?? '';
                                if (is_string($equipmentRaw) && trim($equipmentRaw) !== '') {
                                    $equipment = array_filter(array_map('trim', explode(',', $equipmentRaw)));
                                } else {
                                    $equipment = is_array($equipmentRaw) ? $equipmentRaw : [];
                                }
                                foreach (array_slice($equipment, 0, 3) as $item): 
                                ?>
                                    <small class="badge badge-secondary me-1"><?php echo htmlspecialchars($item); ?></small>
                                <?php endforeach; ?>
                                <?php if (count($equipment) > 3): ?>
                                    <small class="text-muted">+<?php echo count($equipment) - 3; ?> more</small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-success"><?php echo (int)($room['timetable_count'] ?? 0); ?> schedules</span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-info" onclick="viewRoom(<?php echo $room['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="?action=edit&id=<?php echo $room['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-success" onclick="showMap(<?php echo $room['id']; ?>)">
                                    <i class="fas fa-map"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Multi-step Form -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus text-primary"></i> Add New Room
            </h5>
            <div class="step-indicator">
                <span class="step <?php echo $step >= 1 ? 'active' : ''; ?>">1</span>
                <span class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</span>
                <span class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if ($step == 1): ?>
        <!-- Step 1: Basic Info & GPS -->
        <h6 class="text-primary mb-3">Step 1: Room Information & GPS Coordinates</h6>
        <form method="POST">
            <input type="hidden" name="current_step" value="2">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-secondary mb-3">Basic Information</h6>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Room Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($_SESSION['room_form']['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Room Number *</label>
                        <input type="text" class="form-control" name="number" 
                               value="<?php echo htmlspecialchars($_SESSION['room_form']['number'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Location/Building *</label>
                        <input type="text" class="form-control" name="location" 
                               value="<?php echo htmlspecialchars($_SESSION['room_form']['location'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Floor *</label>
                        <select class="form-control" name="floor" required>
                            <option value="">Select Floor</option>
                            <option value="Ground" <?php echo ($_SESSION['room_form']['floor'] ?? '') == 'Ground' ? 'selected' : ''; ?>>Ground Floor</option>
                            <option value="1" <?php echo ($_SESSION['room_form']['floor'] ?? '') == '1' ? 'selected' : ''; ?>>1st Floor</option>
                            <option value="2" <?php echo ($_SESSION['room_form']['floor'] ?? '') == '2' ? 'selected' : ''; ?>>2nd Floor</option>
                            <option value="3" <?php echo ($_SESSION['room_form']['floor'] ?? '') == '3' ? 'selected' : ''; ?>>3rd Floor</option>
                            <option value="4" <?php echo ($_SESSION['room_form']['floor'] ?? '') == '4' ? 'selected' : ''; ?>>4th Floor</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-secondary mb-3">GPS Coordinates (4 Corners)</h6>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 1 - Latitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner1_lat" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner1_lat'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 1 - Longitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner1_lng" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner1_lng'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 2 - Latitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner2_lat" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner2_lat'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 2 - Longitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner2_lng" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner2_lng'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 3 - Latitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner3_lat" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner3_lat'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 3 - Longitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner3_lng" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner3_lng'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 4 - Latitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner4_lat" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner4_lat'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Corner 4 - Longitude</label>
                                <input type="number" step="0.000001" class="form-control" name="gps_corner4_lng" 
                                       value="<?php echo htmlspecialchars($_SESSION['room_form']['gps_corner4_lng'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="getCurrentLocation()">
                        <i class="fas fa-location-arrow"></i> Get Current Location
                    </button>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php elseif ($step == 2): ?>
        <!-- Step 2: Capacity & Category -->
        <h6 class="text-primary mb-3">Step 2: Capacity & Category</h6>
        <form method="POST">
            <input type="hidden" name="current_step" value="1">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Capacity *</label>
                        <input type="number" class="form-control" name="capacity" min="1" 
                               value="<?php echo htmlspecialchars($_SESSION['room_form']['capacity'] ?? ''); ?>" required>
                        <small class="form-text text-muted">Maximum number of people</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-control" name="category" required onchange="loadEquipment(this.value)">
                            <option value="">Select Category</option>
                            <option value="teaching" <?php echo ($_SESSION['room_form']['category'] ?? '') == 'teaching' ? 'selected' : ''; ?>>Teaching Room</option>
                            <option value="computer_lab" <?php echo ($_SESSION['room_form']['category'] ?? '') == 'computer_lab' ? 'selected' : ''; ?>>Computer Lab</option>
                            <option value="library" <?php echo ($_SESSION['room_form']['category'] ?? '') == 'library' ? 'selected' : ''; ?>>Library</option>
                            <option value="lab" <?php echo ($_SESSION['room_form']['category'] ?? '') == 'lab' ? 'selected' : ''; ?>>Laboratory</option>
                            <option value="workshop" <?php echo ($_SESSION['room_form']['category'] ?? '') == 'workshop' ? 'selected' : ''; ?>>Workshop</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-secondary mb-3">Equipment Available</h6>
                    <div id="equipmentList">
                        <p class="text-muted">Select a category to load equipment options</p>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=1" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php elseif ($step == 3): ?>
        <!-- Step 3: Review & Confirm -->
        <h6 class="text-primary mb-3">Step 3: Review & Confirm</h6>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-secondary">Room Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Room Name:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['name'] ?? ''); ?></td></tr>
                    <tr><td><strong>Room Number:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['number'] ?? ''); ?></td></tr>
                    <tr><td><strong>Location:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['location'] ?? ''); ?></td></tr>
                    <tr><td><strong>Floor:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['floor'] ?? ''); ?></td></tr>
                    <tr><td><strong>Capacity:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['capacity'] ?? ''); ?> people</td></tr>
                    <tr><td><strong>Category:</strong></td><td><?php echo ucwords(str_replace('_', ' ', $_SESSION['room_form']['category'] ?? '')); ?></td></tr>
                </table>
                
                <h6 class="text-secondary mt-3">Equipment</h6>
                <div class="equipment-preview">
                    <?php 
                    $equipment = $_SESSION['room_form']['equipment'] ?? [];
                    foreach ($equipment as $item): 
                    ?>
                        <span class="badge badge-secondary me-1"><?php echo htmlspecialchars($item); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <h6 class="text-secondary">GPS Coordinates</h6>
                <table class="table table-sm">
                    <tr><td><strong>Corner 1:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['gps_corner1_lat'] ?? ''); ?>, <?php echo htmlspecialchars($_SESSION['room_form']['gps_corner1_lng'] ?? ''); ?></td></tr>
                    <tr><td><strong>Corner 2:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['gps_corner2_lat'] ?? ''); ?>, <?php echo htmlspecialchars($_SESSION['room_form']['gps_corner2_lng'] ?? ''); ?></td></tr>
                    <tr><td><strong>Corner 3:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['gps_corner3_lat'] ?? ''); ?>, <?php echo htmlspecialchars($_SESSION['room_form']['gps_corner3_lng'] ?? ''); ?></td></tr>
                    <tr><td><strong>Corner 4:</strong></td><td><?php echo htmlspecialchars($_SESSION['room_form']['gps_corner4_lat'] ?? ''); ?>, <?php echo htmlspecialchars($_SESSION['room_form']['gps_corner4_lng'] ?? ''); ?></td></tr>
                </table>
            </div>
        </div>
        
        <form method="POST">
            <input type="hidden" name="current_step" value="3">
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=2" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Room
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<style>
.step-indicator {
    display: flex;
    gap: 10px;
}

.step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #6c757d;
}

.step.active {
    background: var(--primary-green);
    color: white;
}

.equipment-list .badge {
    font-size: 0.7rem;
    margin-bottom: 2px;
}

.location-info {
    line-height: 1.6;
}
</style>

<?php
$inlineJS = "
const equipmentLists = " . json_encode($equipmentLists) . ";
const initialCategory = '" . addslashes($_SESSION['room_form']['category'] ?? '') . "';
const initialSelectedEquipment = " . json_encode(array_values($_SESSION['room_form']['equipment'] ?? [])) . ";

document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#roomsTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

function filterByCategory(category) {
    const rows = document.querySelectorAll('#roomsTable tbody tr');
    rows.forEach(row => {
        if (!category || row.getAttribute('data-category') === category) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function loadEquipment(category, selected = []) {
    const equipmentDiv = document.getElementById('equipmentList');
    if (!category || !equipmentLists[category]) {
        equipmentDiv.innerHTML = '<p class=\"text-muted\">Select a category to load equipment options</p>';
        return;
    }

    const selectedItems = Array.isArray(selected) ? selected : [];
    let html = '';
    equipmentLists[category].forEach(item => {
        const checkboxId = 'eq_' + item.replace(/\s+/g, '_');
        const isChecked = selectedItems.includes(item);
        html += '<div class=\"form-check\">';
        html += '<input class=\"form-check-input\" type=\"checkbox\" name=\"equipment[]\" value=\"' + item + '\" id=\"' + checkboxId + '\"' + (isChecked ? ' checked' : '') + '>';
        html += '<label class=\"form-check-label\" for=\"' + checkboxId + '\">' + item + '</label>';
        html += '</div>';
    });

    equipmentDiv.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function() {
    if (initialCategory) {
        loadEquipment(initialCategory, initialSelectedEquipment);
    }
});

function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            // Set all corners to current location (user can adjust)
            document.querySelector('[name=\"gps_corner1_lat\"]').value = lat;
            document.querySelector('[name=\"gps_corner1_lng\"]').value = lng;
            
            alert('Current location set to Corner 1. Please adjust other corners as needed.');
        });
    } else {
        alert('Geolocation is not supported by this browser.');
    }
}

function viewRoom(roomId) {
    // Implement room details view
    console.log('View room:', roomId);
}

function showMap(roomId) {
    // Implement map view
    console.log('Show map for room:', roomId);
}
";

function getRoomCategoryColor($category) {
    switch ($category) {
        case 'teaching_room': return 'primary';
        case 'lab': return 'success';
        case 'library': return 'info';
        case 'workshop': return 'warning';
        default: return 'secondary';
    }
}

require_once 'includes/footer.php';
?>
