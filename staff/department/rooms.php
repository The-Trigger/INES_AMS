<?php
$pageTitle = 'Rooms Management';
$pageSubtitle = 'View and manage room information';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';

// Load header
require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();

// Get rooms data
$rooms = [];
$stats = [];
$filterCategory = $_GET['category'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// Build where clause
$whereConditions = [];
$params = [];

if ($filterCategory) {
    $whereConditions[] = "r.category = ?";
    $params[] = $filterCategory;
}

if ($filterStatus) {
    $whereConditions[] = "r.status = ?";
    $params[] = $filterStatus;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

try {
    $rooms = $db->fetchAll("
        SELECT r.*,
               COUNT(DISTINCT t.id) as usage_count
        FROM rooms r
        LEFT JOIN timetables t ON r.id = t.room_id
        $whereClause
        GROUP BY r.id
        ORDER BY r.name
    ", $params);
    
    $stats = [
        'total' => $db->count('rooms'),
        'active' => $db->count('rooms', 'status = ?', ['active']),
        'maintenance' => $db->count('rooms', 'status = ?', ['maintenance']),
        'inactive' => $db->count('rooms', 'status = ?', ['inactive'])
    ];
} catch (Exception $e) {
    $stats = ['total' => 0, 'active' => 0, 'maintenance' => 0, 'inactive' => 0];
}

// Get categories for filter
$categories = ['Classroom', 'Laboratory', 'Lecture Hall', 'Seminar Room', 'Computer Lab', 'Library', 'Office', 'Other'];
?>

<?php
$metricCards = [
    ['label' => 'Total Rooms', 'value' => $stats['total'], 'icon' => 'fas fa-door-open'],
    ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'fas fa-check-circle'],
    ['label' => 'Maintenance', 'value' => $stats['maintenance'], 'icon' => 'fas fa-tools'],
    ['label' => 'Inactive', 'value' => $stats['inactive'], 'icon' => 'fas fa-times-circle']
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($metricCards as $metric): ?>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo number_format($metric['value']); ?></h3>
                        <h6 class="mb-0"><?php echo strtoupper($metric['label']); ?></h6>
                    </div>
                    <div class="stats-icon">
                        <i class="<?php echo $metric['icon']; ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Rooms List -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-door-open"></i> Rooms & Facilities
        </h5>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="category" class="form-label">Category</label>
                <select class="form-control" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo $filterCategory === $cat ? 'selected' : ''; ?>>
                        <?php echo $cat; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="status" class="form-label">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="maintenance" <?php echo $filterStatus === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    <option value="inactive" <?php echo $filterStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </form>

        <!-- Rooms Table -->
        <?php if (empty($rooms)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No rooms found matching the selected filters.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="roomsTable">
                <thead>
                    <tr>
                        <th>Room Name</th>
                        <th>Number</th>
                        <th>Floor</th>
                        <th>Category</th>
                        <th>Capacity</th>
                        <th>Equipment</th>
                        <th>Usage</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($room['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($room['number'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($room['floor'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($room['category'] ?? 'N/A'); ?></td>
                        <td>
                            <i class="fas fa-users"></i> <?php echo $room['capacity'] ?? 'N/A'; ?>
                        </td>
                        <td>
                            <?php if (!empty($room['equipment'])): ?>
                            <small><?php echo htmlspecialchars(substr($room['equipment'], 0, 50)); ?><?php echo strlen($room['equipment']) > 50 ? '...' : ''; ?></small>
                            <?php else: ?>
                            <span class="text-muted">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($room['usage_count'] > 0): ?>
                            <span class="badge bg-info"><?php echo $room['usage_count']; ?> sessions</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Not scheduled</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $statusClass = [
                                'active' => 'success',
                                'maintenance' => 'warning',
                                'inactive' => 'secondary'
                            ];
                            $class = $statusClass[$room['status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?php echo $class; ?>">
                                <?php echo ucfirst($room['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="alert alert-info mt-3">
    <i class="fas fa-info-circle"></i> <strong>Note:</strong> Rooms are managed institution-wide.
    To request changes or additions, please contact the administration.
</div>

<script>
$(document).ready(function() {
    $('#roomsTable').DataTable({
        order: [[0, 'asc']],
        pageLength: 25
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

