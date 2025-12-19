<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Events Management';
$pageSubtitle = 'Manage school events, announcements, and activities';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$eventId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'add') {
            $data = [
                'title' => sanitize($_POST['title']),
                'description' => sanitize($_POST['description']),
                'event_type' => sanitize($_POST['event_type']),
                'start_date' => sanitize($_POST['start_date']),
                'end_date' => sanitize($_POST['end_date']),
                'start_time' => sanitize($_POST['start_time']),
                'end_time' => sanitize($_POST['end_time']),
                'location' => sanitize($_POST['location']),
                'organizer' => sanitize($_POST['organizer']),
                'max_participants' => (int)$_POST['max_participants'],
                'registration_required' => isset($_POST['registration_required']) ? 1 : 0,
                'registration_deadline' => sanitize($_POST['registration_deadline']),
                'status' => 'active',
                'created_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('events', $data)) {
                $message = 'Event created successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'edit' && $eventId) {
            $data = [
                'title' => sanitize($_POST['title']),
                'description' => sanitize($_POST['description']),
                'event_type' => sanitize($_POST['event_type']),
                'start_date' => sanitize($_POST['start_date']),
                'end_date' => sanitize($_POST['end_date']),
                'start_time' => sanitize($_POST['start_time']),
                'end_time' => sanitize($_POST['end_time']),
                'location' => sanitize($_POST['location']),
                'organizer' => sanitize($_POST['organizer']),
                'max_participants' => (int)$_POST['max_participants'],
                'registration_required' => isset($_POST['registration_required']) ? 1 : 0,
                'registration_deadline' => sanitize($_POST['registration_deadline']),
                'status' => sanitize($_POST['status']),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->update('events', $data, 'id = ?', [$eventId])) {
                $message = 'Event updated successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'delete' && $eventId) {
            if ($db->delete('events', 'id = ?', [$eventId])) {
                $message = 'Event deleted successfully';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$events = [];
$stats = [];

try {
    if ($action === 'list') {
        $events = $db->fetchAll("
            SELECT e.*, u.email as creator_email
            FROM events e
            LEFT JOIN users u ON e.created_by = u.id
            ORDER BY e.start_date DESC, e.start_time DESC
        ");
    } elseif ($action === 'edit' && $eventId) {
        $event = $db->fetchOne("SELECT * FROM events WHERE id = ?", [$eventId]);
        if (!$event) {
            header('Location: events.php');
            exit;
        }
    }
    
    $stats = [
        'total' => $db->count('events'),
        'upcoming' => $db->count('events', 'start_date >= CURDATE()'),
        'ongoing' => $db->count('events', 'start_date <= CURDATE() AND end_date >= CURDATE()'),
        'completed' => $db->count('events', 'end_date < CURDATE()')
    ];
} catch (Exception $e) {
    $events = [];
    $stats = ['total' => 0, 'upcoming' => 0, 'ongoing' => 0, 'completed' => 0];
}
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
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Events</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['upcoming']); ?></div>
            <div class="stats-card-label">Upcoming</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-play"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['ongoing']); ?></div>
            <div class="stats-card-label">Ongoing</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-check"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['completed']); ?></div>
            <div class="stats-card-label">Completed</div>
        </div>
    </div>
</div>

<!-- Events List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-calendar-alt text-primary"></i> Events Management
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" id="filterType" style="width: 150px;">
                <option value="">All Types</option>
                <option value="academic">Academic</option>
                <option value="social">Social</option>
                <option value="sports">Sports</option>
                <option value="cultural">Cultural</option>
                <option value="meeting">Meeting</option>
                <option value="workshop">Workshop</option>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search events..." style="width: 300px;">
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Event
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="eventsTable">
                <thead>
                    <tr>
                        <th>Event Details</th>
                        <th>Date & Time</th>
                        <th>Location</th>
                        <th>Participants</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                    <tr data-type="<?php echo htmlspecialchars($event['event_type'] ?? 'unknown'); ?>">
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($event['title'] ?? ''); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars(substr($event['description'], 0, 100)); ?>...</small><br>
                            <span class="badge badge-info"><?php echo ucfirst($event['event_type'] ?? 'unknown'); ?></span>
                        </td>
                        <td>
                            <strong><?php echo date('M j, Y', strtotime($event['start_date'])); ?></strong><br>
                            <small class="text-muted">
                                <?php echo date('g:i A', strtotime($event['start_time'])); ?> - 
                                <?php echo date('g:i A', strtotime($event['end_time'])); ?>
                            </small>
                            <?php if ($event['start_date'] !== $event['end_date']): ?>
                                <br><small class="text-info">to <?php echo date('M j, Y', strtotime($event['end_date'])); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <i class="fas fa-map-marker-alt text-muted"></i>
                            <?php echo htmlspecialchars($event['location'] ?? ''); ?><br>
                            <small class="text-muted">Organizer: <?php echo htmlspecialchars($event['organizer'] ?? ''); ?></small>
                        </td>
                        <td>
                            <?php if (!empty($event['max_participants'] ?? '')): ?>
                                <span class="badge badge-secondary"><?php echo htmlspecialchars($event['max_participants'] ?? '0'); ?> max</span><br>
                            <?php endif; ?>
                            <?php if (!empty($event['registration_required'] ?? '')): ?>
                                <small class="text-warning"><i class="fas fa-user-plus"></i> Registration Required</small>
                            <?php else: ?>
                                <small class="text-success"><i class="fas fa-users"></i> Open Event</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $now = date('Y-m-d');
                            $statusClass = 'secondary';
                            $statusText = 'Scheduled';
                            
                            if ($event['start_date'] <= $now && $event['end_date'] >= $now) {
                                $statusClass = 'success';
                                $statusText = 'Ongoing';
                            } elseif ($event['end_date'] < $now) {
                                $statusClass = 'info';
                                $statusText = 'Completed';
                            } elseif ($event['status'] === 'cancelled') {
                                $statusClass = 'danger';
                                $statusText = 'Cancelled';
                            }
                            ?>
                            <span class="badge badge-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=view&id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?action=edit&id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $event['id']; ?>)">
                                    <i class="fas fa-trash"></i>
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

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Event Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> text-primary"></i> 
            <?php echo $action === 'add' ? 'Add New Event' : 'Edit Event'; ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="id" value="<?php echo $eventId; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Event Title *</label>
                        <input type="text" class="form-control" name="title" 
                               value="<?php echo htmlspecialchars($event['title'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Event Type *</label>
                        <select class="form-control" name="event_type" required>
                            <option value="">Select Type</option>
                            <option value="academic" <?php echo ($event['event_type'] ?? '') === 'academic' ? 'selected' : ''; ?>>Academic</option>
                            <option value="social" <?php echo ($event['event_type'] ?? '') === 'social' ? 'selected' : ''; ?>>Social</option>
                            <option value="sports" <?php echo ($event['event_type'] ?? '') === 'sports' ? 'selected' : ''; ?>>Sports</option>
                            <option value="cultural" <?php echo ($event['event_type'] ?? '') === 'cultural' ? 'selected' : ''; ?>>Cultural</option>
                            <option value="meeting" <?php echo ($event['event_type'] ?? '') === 'meeting' ? 'selected' : ''; ?>>Meeting</option>
                            <option value="workshop" <?php echo ($event['event_type'] ?? '') === 'workshop' ? 'selected' : ''; ?>>Workshop</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description *</label>
                        <textarea class="form-control" name="description" rows="4" required><?php echo htmlspecialchars($event['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Location *</label>
                        <input type="text" class="form-control" name="location" 
                               value="<?php echo htmlspecialchars($event['location'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Organizer *</label>
                        <input type="text" class="form-control" name="organizer" 
                               value="<?php echo htmlspecialchars($event['organizer'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Start Date *</label>
                                <input type="date" class="form-control" name="start_date" 
                                       value="<?php echo $event['start_date'] ?? ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">End Date *</label>
                                <input type="date" class="form-control" name="end_date" 
                                       value="<?php echo $event['end_date'] ?? ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Start Time *</label>
                                <input type="time" class="form-control" name="start_time" 
                                       value="<?php echo $event['start_time'] ?? ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">End Time *</label>
                                <input type="time" class="form-control" name="end_time" 
                                       value="<?php echo $event['end_time'] ?? ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Maximum Participants</label>
                        <input type="number" class="form-control" name="max_participants" 
                               value="<?php echo $event['max_participants'] ?? ''; ?>" min="0">
                        <small class="form-text text-muted">Leave empty for unlimited</small>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="registration_required" 
                               <?php echo ($event['registration_required'] ?? false) ? 'checked' : ''; ?>>
                        <label class="form-check-label">Registration Required</label>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Registration Deadline</label>
                        <input type="date" class="form-control" name="registration_deadline" 
                               value="<?php echo $event['registration_deadline'] ?? ''; ?>">
                    </div>
                    
                    <?php if ($action === 'edit'): ?>
                    <div class="form-group mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="active" <?php echo ($event['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="cancelled" <?php echo ($event['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Event' : 'Save Changes'; ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
.stats-card.blue .stats-card-icon {
    background: #007cba;
}
</style>

<?php
$inlineJS = "
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#eventsTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

document.getElementById('filterType')?.addEventListener('change', function() {
    const type = this.value;
    const rows = document.querySelectorAll('#eventsTable tbody tr');
    rows.forEach(row => {
        if (!type || row.dataset.type === type) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this event?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type=\"hidden\" name=\"action\" value=\"delete\">';
        document.body.appendChild(form);
        
        window.location.href = '?action=delete&id=' + id;
    }
}
";

require_once 'includes/footer.php';
?>
