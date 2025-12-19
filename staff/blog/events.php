<?php
$pageTitle = 'Events Management';
$pageSubtitle = 'Manage school events, announcements, and activities';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
                'description' => $_POST['description'] ?? '', // Keep HTML for rich text
                'category' => sanitize($_POST['event_type'] ?? 'academic'),
                'start_date' => sanitize($_POST['start_date']),
                'end_date' => sanitize($_POST['end_date'] ?? $_POST['start_date']),
                'start_time' => sanitize($_POST['start_time']),
                'end_time' => sanitize($_POST['end_time']),
                'location' => sanitize($_POST['location']),
                'organizer' => sanitize($_POST['organizer']),
                'max_participants' => !empty($_POST['max_participants']) ? (int)$_POST['max_participants'] : null,
                'registration_required' => isset($_POST['registration_required']) ? 1 : 0,
                'registration_deadline' => !empty($_POST['registration_deadline']) ? sanitize($_POST['registration_deadline']) : null,
                'status' => 'scheduled',
                'created_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('events', $data)) {
                $_SESSION['toast_message'] = 'Event created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: events.php');
                exit;
            }
        } elseif ($action === 'edit' && $eventId) {
            $data = [
                'title' => sanitize($_POST['title']),
                'description' => $_POST['description'] ?? '', // Keep HTML for rich text
                'category' => sanitize($_POST['event_type'] ?? 'academic'),
                'start_date' => sanitize($_POST['start_date']),
                'end_date' => sanitize($_POST['end_date'] ?? $_POST['start_date']),
                'start_time' => sanitize($_POST['start_time']),
                'end_time' => sanitize($_POST['end_time']),
                'location' => sanitize($_POST['location']),
                'organizer' => sanitize($_POST['organizer']),
                'max_participants' => !empty($_POST['max_participants']) ? (int)$_POST['max_participants'] : null,
                'registration_required' => isset($_POST['registration_required']) ? 1 : 0,
                'registration_deadline' => !empty($_POST['registration_deadline']) ? sanitize($_POST['registration_deadline']) : null,
                'status' => sanitize($_POST['status'] ?? 'scheduled'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->update('events', $data, 'id = ?', [$eventId])) {
                $_SESSION['toast_message'] = 'Event updated successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: events.php');
                exit;
            }
        } elseif ($action === 'delete' && $eventId) {
            if ($db->delete('events', 'id = ?', [$eventId])) {
                $_SESSION['toast_message'] = 'Event deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete event';
                $_SESSION['toast_type'] = 'error';
            }
            header('Location: events.php');
            exit;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$events = [];
$stats = [];
$event = null;

try {
    if ($action === 'list') {
        $events = $db->fetchAll("
            SELECT e.*, u.email as creator_email
            FROM events e
            LEFT JOIN users u ON e.created_by = u.id
            ORDER BY e.start_date DESC, e.start_time DESC
        ");
    } elseif ($action === 'edit' && $eventId) {
        $event = $db->fetchRow("SELECT * FROM events WHERE id = ?", [$eventId]);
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

require_once '../includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<?php
$metricCards = [
    ['label' => 'Total Events', 'value' => $stats['total'], 'icon' => 'fas fa-calendar-alt'],
    ['label' => 'Upcoming', 'value' => $stats['upcoming'], 'icon' => 'fas fa-clock'],
    ['label' => 'Ongoing', 'value' => $stats['ongoing'], 'icon' => 'fas fa-play'],
    ['label' => 'Completed', 'value' => $stats['completed'], 'icon' => 'fas fa-check']
];
?>
<div class="stats-grid">
    <?php foreach ($metricCards as $metric): ?>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="<?php echo $metric['icon']; ?>"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($metric['value']); ?></h3>
            <p><?php echo strtoupper($metric['label']); ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Events List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-calendar-alt"></i> Events Management
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control form-control-sm" id="filterType" style="width: 150px;">
                <option value="">All Types</option>
                <option value="academic">Academic</option>
                <option value="social">Social</option>
                <option value="sports">Sports</option>
                <option value="cultural">Cultural</option>
                <option value="administrative">Administrative</option>
            </select>
            <input type="text" class="form-control form-control-sm" id="searchInput" placeholder="Search events..." style="width: 250px;">
            <a href="?action=add" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add Event
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($events)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-alt"></i>
                <p>No events found. Create your first event to get started.</p>
                <a href="?action=add" class="btn btn-primary">Create First Event</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="eventsTable">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                        <tr data-type="<?php echo htmlspecialchars($event['category'] ?? 'unknown'); ?>" data-event-id="<?php echo $event['id']; ?>">
                            <td>
                                <h6 class="mb-0"><?php echo htmlspecialchars($event['title'] ?? ''); ?></h6>
                            </td>
                            <td>
                                <i class="fas fa-map-marker-alt text-muted"></i>
                                <?php echo htmlspecialchars($event['location'] ?? ''); ?>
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
                                } elseif ($event['status'] === 'ongoing') {
                                    $statusClass = 'success';
                                    $statusText = 'Ongoing';
                                } elseif ($event['status'] === 'completed') {
                                    $statusClass = 'info';
                                    $statusText = 'Completed';
                                }
                                ?>
                                <span class="badge bg-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                            </td>
                            <td class="text-end actions-cell">
                                <div class="action-pill-group">
                                    <button type="button" class="action-pill action-pill-view" title="View"
                                            onclick="viewEvent(<?php echo $event['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-edit" title="Edit"
                                            onclick="location.href='events.php?action=edit&id=<?php echo $event['id']; ?>'">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-delete" title="Delete"
                                            onclick="if(confirm('Are you sure you want to delete this event?')) { location.href='events.php?action=delete&id=<?php echo $event['id']; ?>'; }">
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
<!-- Add/Edit Event Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?>"></i>
            <?php echo $action === 'add' ? 'Add New Event' : 'Edit Event'; ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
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
                            <option value="academic" <?php echo ($event['category'] ?? '') === 'academic' ? 'selected' : ''; ?>>Academic</option>
                            <option value="social" <?php echo ($event['category'] ?? '') === 'social' ? 'selected' : ''; ?>>Social</option>
                            <option value="sports" <?php echo ($event['category'] ?? '') === 'sports' ? 'selected' : ''; ?>>Sports</option>
                            <option value="cultural" <?php echo ($event['category'] ?? '') === 'cultural' ? 'selected' : ''; ?>>Cultural</option>
                            <option value="administrative" <?php echo ($event['category'] ?? '') === 'administrative' ? 'selected' : ''; ?>>Administrative</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description *</label>
                        <!-- Custom Toolbar -->
                        <div class="editor-toolbar mb-2 p-2 bg-light border rounded" style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                            <!-- Undo/Redo -->
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('undo')" title="Undo">
                                <i class="fas fa-undo"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('redo')" title="Redo">
                                <i class="fas fa-redo"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Headers -->
                            <select class="form-select form-select-sm" onchange="formatText('formatBlock', this.value); this.value='';" style="width: auto;" title="Heading">
                                <option value="">Header</option>
                                <option value="h1">H1</option>
                                <option value="h2">H2</option>
                                <option value="h3">H3</option>
                                <option value="h4">H4</option>
                                <option value="h5">H5</option>
                                <option value="h6">H6</option>
                                <option value="p">Normal</option>
                            </select>
                            
                            <!-- Font Size -->
                            <select class="form-select form-select-sm" onchange="changeFontSize(parseInt(this.value)); this.value='';" style="width: auto;" title="Font Size">
                                <option value="">Size</option>
                                <option value="8">8px</option>
                                <option value="10">10px</option>
                                <option value="12">12px</option>
                                <option value="14">14px</option>
                                <option value="16">16px</option>
                                <option value="18">18px</option>
                                <option value="20">20px</option>
                                <option value="24">24px</option>
                                <option value="28">28px</option>
                                <option value="32">32px</option>
                                <option value="36">36px</option>
                                <option value="48">48px</option>
                            </select>
                            
                            <!-- Font Family -->
                            <select class="form-select form-select-sm" onchange="changeFontFamily(this.value); this.value='';" style="width: auto;" title="Font">
                                <option value="">Font</option>
                                <option value="Arial">Arial</option>
                                <option value="Times New Roman">Times</option>
                                <option value="Courier New">Courier</option>
                                <option value="Georgia">Georgia</option>
                                <option value="Verdana">Verdana</option>
                                <option value="Comic Sans MS">Comic Sans</option>
                            </select>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Text Formatting -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('bold')" title="Bold">
                                <i class="fas fa-bold"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('italic')" title="Italic">
                                <i class="fas fa-italic"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('underline')" title="Underline">
                                <i class="fas fa-underline"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('strikeThrough')" title="Strikethrough">
                                <i class="fas fa-strikethrough"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Superscript/Subscript -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('superscript')" title="Superscript">
                                X<sup>2</sup>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('subscript')" title="Subscript">
                                X<sub>2</sub>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Text Color -->
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Text Color">
                                    <i class="fas fa-palette"></i>
                                </button>
                                <ul class="dropdown-menu p-2" style="min-width: 200px;">
                                    <li class="d-flex flex-wrap gap-1">
                                        <button type="button" class="btn btn-sm" style="background-color: #000000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#000000')" title="Black"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #FF0000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF0000')" title="Red"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #00FF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FF00')" title="Green"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #0000FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#0000FF')" title="Blue"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #FFFF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFFF00')" title="Yellow"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #FF00FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF00FF')" title="Magenta"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #00FFFF; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FFFF')" title="Cyan"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #FFA500; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFA500')" title="Orange"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #800080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#800080')" title="Purple"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #FFC0CB; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFC0CB')" title="Pink"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #A52A2A; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#A52A2A')" title="Brown"></button>
                                        <button type="button" class="btn btn-sm" style="background-color: #808080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#808080')" title="Gray"></button>
                                    </li>
                                </ul>
                            </div>
                            
                            <!-- Background Color -->
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Background Color">
                                    <i class="fas fa-fill-drip"></i>
                                </button>
                                <ul class="dropdown-menu p-2" style="min-width: 200px;">
                                    <li class="d-flex flex-wrap gap-1">
                                        <button type="button" class="btn btn-sm border" style="background-color: #FFFFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFFFF')" title="White"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #FFFF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFF00')" title="Yellow"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #00FF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FF00')" title="Green"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #00FFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FFFF')" title="Cyan"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #FF00FF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FF00FF')" title="Magenta"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #FFA500; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFA500')" title="Orange"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #FFC0CB; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFC0CB')" title="Pink"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #E6E6FA; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#E6E6FA')" title="Lavender"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #F0E68C; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#F0E68C')" title="Khaki"></button>
                                        <button type="button" class="btn btn-sm border" style="background-color: #D3D3D3; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#D3D3D3')" title="Light Gray"></button>
                                    </li>
                                </ul>
                            </div>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Alignment -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyLeft')" title="Align Left">
                                <i class="fas fa-align-left"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyCenter')" title="Align Center">
                                <i class="fas fa-align-center"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyRight')" title="Align Right">
                                <i class="fas fa-align-right"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyFull')" title="Justify">
                                <i class="fas fa-align-justify"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Lists -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(false)" title="Bullet List">
                                <i class="fas fa-list-ul"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(true)" title="Numbered List">
                                <i class="fas fa-list-ol"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Indent -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('indent')" title="Increase Indent">
                                <i class="fas fa-indent"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('outdent')" title="Decrease Indent">
                                <i class="fas fa-outdent"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Insert -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertLink()" title="Insert Link">
                                <i class="fas fa-link"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertImage()" title="Insert Image">
                                <i class="fas fa-image"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertHR()" title="Horizontal Rule">
                                <i class="fas fa-minus"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Spacing -->
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Spacing">
                                    <i class="fas fa-text-height"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="insertSpacing('linebreak'); return false;">Line Break</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="insertSpacing('paragraph'); return false;">Paragraph</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="insertSpacing('nbsp'); return false;">Non-breaking Space</a></li>
                                </ul>
                            </div>
                            
                            <!-- Border -->
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleBorder()" title="Toggle Border">
                                <i class="fas fa-border-style"></i>
                            </button>
                            
                            <div class="border-start ps-2 ms-1"></div>
                            
                            <!-- Case -->
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Change Case">
                                    <i class="fas fa-font"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="changeCase('uppercase'); return false;">UPPERCASE</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="changeCase('lowercase'); return false;">lowercase</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="changeCase('capitalize'); return false;">Capitalize</a></li>
                                </ul>
                            </div>
                            
                            <!-- Clear Formatting -->
                            <button type="button" class="btn btn-sm btn-outline-warning" onclick="clearFormatting()" title="Clear Formatting">
                                <i class="fas fa-eraser"></i>
                            </button>
                        </div>
                        
                        <!-- Contenteditable div for rich text editing -->
                        <div class="form-control" id="descriptionEditor" contenteditable="true" style="min-height: 300px; padding: 10px; overflow: auto;"><?php echo isset($event['description']) ? $event['description'] : ''; ?></div>
                        <!-- Hidden textarea to store content for form submission -->
                        <textarea id="description" name="description" style="display: none;" required><?php echo htmlspecialchars($event['description'] ?? ''); ?></textarea>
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
                                       value="<?php echo $event['end_date'] ?? $event['start_date'] ?? ''; ?>" required>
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
                            <option value="scheduled" <?php echo ($event['status'] ?? '') === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                            <option value="ongoing" <?php echo ($event['status'] ?? '') === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                            <option value="completed" <?php echo ($event['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo ($event['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="events.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary" onclick="syncEditorContent(); return true;">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Event' : 'Save Changes'; ?>
                </button>
            </div>
        </form>
        
        <script>
        // Rich text editor functions
        function formatText(command, value = null) {
            document.execCommand(command, false, value);
            document.getElementById('descriptionEditor').focus();
        }

        function insertList(ordered) {
            const command = ordered ? 'insertOrderedList' : 'insertUnorderedList';
            document.execCommand(command, false, null);
            document.getElementById('descriptionEditor').focus();
        }

        function changeFontSize(size) {
            const selection = window.getSelection();
            if (selection.rangeCount > 0) {
                const range = selection.getRangeAt(0);
                const span = document.createElement('span');
                span.style.fontSize = size + 'px';
                try {
                    range.surroundContents(span);
                } catch(e) {
                    span.textContent = range.toString();
                    range.deleteContents();
                    range.insertNode(span);
                }
            }
            document.getElementById('descriptionEditor').focus();
        }

        function changeFontFamily(font) {
            document.execCommand('fontName', false, font);
            document.getElementById('descriptionEditor').focus();
        }

        function insertLink() {
            const url = prompt('Enter URL:');
            if (url) {
                document.execCommand('createLink', false, url);
                document.getElementById('descriptionEditor').focus();
            }
        }

        function insertImage() {
            const url = prompt('Enter image URL:');
            if (url) {
                document.execCommand('insertImage', false, url);
                document.getElementById('descriptionEditor').focus();
            }
        }

        function insertHR() {
            document.execCommand('insertHorizontalRule', false, null);
            document.getElementById('descriptionEditor').focus();
        }

        function changeCase(command) {
            const selection = window.getSelection();
            if (selection.rangeCount > 0) {
                const range = selection.getRangeAt(0);
                const text = range.toString();
                let newText = '';
                
                switch(command) {
                    case 'uppercase':
                        newText = text.toUpperCase();
                        break;
                    case 'lowercase':
                        newText = text.toLowerCase();
                        break;
                    case 'capitalize':
                        newText = text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
                        break;
                }
                
                range.deleteContents();
                range.insertNode(document.createTextNode(newText));
            }
            document.getElementById('descriptionEditor').focus();
        }

        function clearFormatting() {
            document.execCommand('removeFormat', false, null);
            document.getElementById('descriptionEditor').focus();
        }

        function toggleBorder() {
            const selection = window.getSelection();
            if (selection.rangeCount > 0) {
                const range = selection.getRangeAt(0);
                const selectedElement = range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE ? 
                    range.commonAncestorContainer : range.commonAncestorContainer.parentElement;
                
                if (selectedElement.style.border) {
                    selectedElement.style.border = '';
                } else {
                    selectedElement.style.border = '1px solid #ccc';
                    selectedElement.style.padding = '5px';
                }
            }
            document.getElementById('descriptionEditor').focus();
        }

        function insertSpacing(type) {
            switch(type) {
                case 'linebreak':
                    document.execCommand('insertLineBreak', false, null);
                    break;
                case 'paragraph':
                    document.execCommand('insertParagraph', false, null);
                    break;
                case 'nbsp':
                    document.execCommand('insertHTML', false, '&nbsp;');
                    break;
            }
            document.getElementById('descriptionEditor').focus();
        }

        // Sync contenteditable div content to hidden textarea before form submission
        function syncEditorContent() {
            const editor = document.getElementById('descriptionEditor');
            const textarea = document.getElementById('description');
            if (editor && textarea) {
                textarea.value = editor.innerHTML;
            }
        }

        // Initialize editor
        document.addEventListener('DOMContentLoaded', function() {
            const editor = document.getElementById('descriptionEditor');
            if (editor) {
                editor.style.minHeight = '300px';
                editor.style.border = '1px solid #ced4da';
                editor.style.padding = '10px';
                editor.style.borderRadius = '4px';
                editor.style.backgroundColor = '#fff';
                editor.style.overflow = 'auto';
                
                // Sync content on input
                editor.addEventListener('input', function() {
                    syncEditorContent();
                });
            }
            
            // Sync before form submission
            const form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    syncEditorContent();
                });
            }
        });
        </script>
    </div>
</div>
<?php endif; ?>

<!-- View Event Modal -->
<div class="modal fade" id="viewEventModal" tabindex="-1" aria-labelledby="viewEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewEventModalLabel">
                    <i class="fas fa-calendar-alt"></i> Event Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="eventModalContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modalEditLink" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Event
                </a>
    </div>
        </div>
    </div>
</div>

<?php
// Convert events to JSON for JavaScript
$eventsJson = json_encode($events);

$inlineJS = "
const eventsData = " . $eventsJson . ";
const eventsById = {};
eventsData.forEach(event => {
    eventsById[event.id] = event;
});

function viewEvent(eventId) {
    const event = eventsById[eventId];
    if (!event) {
        console.warn('Event not found', eventId);
        return;
    }

    const modalEl = document.getElementById('viewEventModal');
    const contentEl = document.getElementById('eventModalContent');
    const editLink = document.getElementById('modalEditLink');
    
    if (!modalEl || !contentEl) return;

    // Calculate status
    const now = new Date().toISOString().split('T')[0];
    let statusClass = 'secondary';
    let statusText = 'Scheduled';
    
    if (event.start_date <= now && event.end_date >= now) {
        statusClass = 'success';
        statusText = 'Ongoing';
    } else if (event.end_date < now) {
        statusClass = 'info';
        statusText = 'Completed';
    } else if (event.status === 'cancelled') {
        statusClass = 'danger';
        statusText = 'Cancelled';
    } else if (event.status === 'ongoing') {
        statusClass = 'success';
        statusText = 'Ongoing';
    } else if (event.status === 'completed') {
        statusClass = 'info';
        statusText = 'Completed';
    }

    // Format dates
    const startDate = new Date(event.start_date + 'T' + (event.start_time || '00:00:00'));
    const endDate = new Date(event.end_date + 'T' + (event.end_time || '00:00:00'));
    const startDateStr = startDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    const endDateStr = endDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    const startTimeStr = startDate.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    const endTimeStr = endDate.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });

    // Build modal content
    contentEl.innerHTML = `
        <div class=\"row g-3\">
            <div class=\"col-12\">
                <h4 class=\"mb-3\">\${event.title || 'N/A'}</h4>
                <div class=\"mb-3\">
                    <span class=\"badge bg-\${statusClass}\">\${statusText}</span>
                    <span class=\"badge bg-info ms-2\">\${event.category ? event.category.charAt(0).toUpperCase() + event.category.slice(1) : 'N/A'}</span>
                </div>
            </div>
            <div class=\"col-md-6\">
                <h6 class=\"text-secondary\">Description</h6>
                <p>\${event.description || 'No description provided.'}</p>
            </div>
            <div class=\"col-md-6\">
                <h6 class=\"text-secondary\">Event Details</h6>
                <ul class=\"list-unstyled\">
                    <li><strong>Start Date:</strong> \${startDateStr}</li>
                    <li><strong>Start Time:</strong> \${startTimeStr}</li>
                    <li><strong>End Date:</strong> \${endDateStr}</li>
                    <li><strong>End Time:</strong> \${endTimeStr}</li>
                </ul>
            </div>
            <div class=\"col-md-6\">
                <h6 class=\"text-secondary\">Location & Organizer</h6>
                <ul class=\"list-unstyled\">
                    <li><i class=\"fas fa-map-marker-alt text-muted\"></i> <strong>Location:</strong> \${event.location || 'N/A'}</li>
                    <li><i class=\"fas fa-user text-muted\"></i> <strong>Organizer:</strong> \${event.organizer || 'N/A'}</li>
                </ul>
            </div>
            <div class=\"col-md-6\">
                <h6 class=\"text-secondary\">Registration</h6>
                <ul class=\"list-unstyled\">
                    <li><strong>Max Participants:</strong> \${event.max_participants || 'Unlimited'}</li>
                    <li><strong>Registration Required:</strong> \${event.registration_required ? 'Yes' : 'No'}</li>
                    \${event.registration_deadline ? '<li><strong>Registration Deadline:</strong> ' + new Date(event.registration_deadline).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) + '</li>' : ''}
                </ul>
            </div>
        </div>
    `;

    if (editLink) {
        editLink.href = '?action=edit&id=' + eventId;
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const filterType = document.getElementById('filterType');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#eventsTable tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
    
    if (filterType) {
        filterType.addEventListener('change', function() {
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
    }
});
";

if (isset($inlineJS)) {
    echo '<script>' . $inlineJS . '</script>';
}
?>

<style>
.stats-card {
    border-left: 4px solid #28a745;
    transition: all 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.stats-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #a73728ff, #f7fd52ff);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: auto;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.action-pill-group {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background-color: #f2f3f5;
    padding: 0.25rem 0.55rem;
    border-radius: 12px;
}

.action-pill {
    width: 34px;
    height: 34px;
    border: none;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.action-pill i {
    pointer-events: none;
}

.action-pill-view {
    background-color: #11c5e8;
    color: #012132;
}

.action-pill-edit {
    background-color: #ffc107;
    color: #3d2c00;
}

.action-pill-delete {
    background-color: #f44336;
    color: #fff;
}

.action-pill:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
}
</style>

<?php require_once '../includes/footer.php'; ?>
