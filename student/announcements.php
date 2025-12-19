<?php
$pageTitle = 'Announcements';
require_once 'includes/header.php';

// Get current user and student data
$currentUser = $security->getCurrentUser();
$studentData = $security->getStudentData();

// Get filter parameters
$categoryFilter = $_GET['category'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$searchQuery = $_GET['search'] ?? '';

// Build query conditions
$whereConditions = ["(a.target_audience = 'all' OR a.target_audience = 'students' OR a.class_id = ? OR a.department_id = ?)"];
$params = [$studentData['class_id'] ?? 0, $studentData['department_id'] ?? 0];

if ($categoryFilter) {
    $whereConditions[] = "a.category = ?";
    $params[] = $categoryFilter;
}

if ($priorityFilter) {
    $whereConditions[] = "a.priority = ?";
    $params[] = $priorityFilter;
}

if ($searchQuery) {
    $whereConditions[] = "(a.title LIKE ? OR a.content LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$whereClause = implode(' AND ', $whereConditions);

// Get announcements from both announcements and staff_drafts tables
try {
    // Get from announcements table
    $announcementsData = $security->getDatabase()->fetchAll(
        "SELECT a.*, 
                COALESCE(u.first_name, '') as author_first_name,
                COALESCE(u.last_name, '') as author_last_name,
                COALESCE(d.name, '') as department_name,
                COALESCE(c.name, '') as class_name,
                'announcement' as source_type
         FROM announcements a
         LEFT JOIN users u ON a.created_by = u.id
         LEFT JOIN departments d ON a.department_id = d.id
         LEFT JOIN classes c ON a.class_id = c.id
         WHERE $whereClause AND a.status = 'published'
         ORDER BY a.priority DESC, a.created_at DESC",
        $params
    );
    
    // Get student's faculty_id from classes table
    $classInfo = $security->getDatabase()->fetchRow(
        "SELECT faculty_id, department_id FROM classes WHERE id = ?",
        [$studentData['class_id'] ?? 0]
    );
    $facultyId = $classInfo['faculty_id'] ?? 0;
    
    // Get from staff_drafts table - ALL scope types (department, faculty, all)
    $staffDraftsData = $security->getDatabase()->fetchAll(
        "SELECT 
                sd.id,
                sd.title,
                sd.content as content,
                'published' as target_audience,
                sd.scope_id as target_id,
                'high' as priority,
                sd.status,
                sd.user_id as created_by,
                sd.created_at as published_at,
                NULL as expires_at,
                sd.created_at,
                sd.updated_at,
                CONCAT(u.first_name, ' ', u.last_name) as author_full_name,
                u.first_name as author_first_name,
                u.last_name as author_last_name,
                COALESCE(d.name, f.name, 'System') as department_name,
                NULL as class_name,
                'staff_draft' as source_type
         FROM staff_drafts sd
         LEFT JOIN users u ON sd.user_id = u.id
         LEFT JOIN departments d ON (sd.scope_type = 'department' AND sd.scope_id = d.id)
         LEFT JOIN faculties f ON (sd.scope_type = 'faculty' AND sd.scope_id = f.id)
         WHERE sd.status = 'published'
         AND (
            (sd.scope_type = 'all') OR
            (sd.scope_type = 'department' AND sd.scope_id = ?) OR
            (sd.scope_type = 'faculty' AND sd.scope_id = ?)
         )
         ORDER BY sd.created_at DESC",
        [$studentData['department_id'] ?? 0, $facultyId]
    );
    
    // Merge all datasets
    $announcements = array_merge($announcementsData ?? [], $staffDraftsData ?? []);
    
    // Sort merged results by date (newest first)
    usort($announcements, function($a, $b) {
        $timeA = strtotime($a['created_at'] ?? $a['published_at'] ?? 0);
        $timeB = strtotime($b['created_at'] ?? $b['published_at'] ?? 0);
        return $timeB - $timeA;
    });
    
} catch (Exception $e) {
    $announcements = [];
}

// Get announcement statistics
try {
    // Count from announcements table
    $announcementCount = $security->getDatabase()->fetchRow(
        "SELECT 
            COUNT(*) as total_announcements,
            SUM(CASE WHEN a.priority = 'high' THEN 1 ELSE 0 END) as urgent_announcements,
            SUM(CASE WHEN DATE(a.created_at) = CURDATE() THEN 1 ELSE 0 END) as today_announcements,
            SUM(CASE WHEN DATE(a.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week_announcements
         FROM announcements a
         WHERE $whereClause AND a.status = 'published'",
        $params
    );
    
    // Count from staff_drafts table
    $staffDraftsCount = $security->getDatabase()->fetchRow(
        "SELECT 
            COUNT(*) as total_announcements,
            SUM(CASE WHEN sd.status = 'published' THEN 1 ELSE 0 END) as urgent_announcements,
            SUM(CASE WHEN DATE(sd.created_at) = CURDATE() THEN 1 ELSE 0 END) as today_announcements,
            SUM(CASE WHEN DATE(sd.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week_announcements
         FROM staff_drafts sd
         WHERE sd.status = 'published'
         AND (
            (sd.scope_type = 'all') OR
            (sd.scope_type = 'department' AND sd.scope_id = ?) OR
            (sd.scope_type = 'faculty' AND sd.scope_id = ?)
         )",
        [$studentData['department_id'] ?? 0, $facultyId]
    );
    
    // Merge statistics
    $announcementStats = [
        'total_announcements' => ($announcementCount['total_announcements'] ?? 0) + ($staffDraftsCount['total_announcements'] ?? 0),
        'urgent_announcements' => ($announcementCount['urgent_announcements'] ?? 0) + ($staffDraftsCount['urgent_announcements'] ?? 0),
        'today_announcements' => ($announcementCount['today_announcements'] ?? 0) + ($staffDraftsCount['today_announcements'] ?? 0),
        'week_announcements' => ($announcementCount['week_announcements'] ?? 0) + ($staffDraftsCount['week_announcements'] ?? 0)
    ];
} catch (Exception $e) {
    $announcementStats = [
        'total_announcements' => 0,
        'urgent_announcements' => 0,
        'today_announcements' => 0,
        'week_announcements' => 0
    ];
}

// Helper functions
function getPriorityColor($priority) {
    switch ($priority) {
        case 'high': return 'danger';
        case 'medium': return 'warning';
        case 'low': return 'info';
        default: return 'secondary';
    }
}

function getCategoryIcon($category) {
    switch ($category) {
        case 'academic': return 'fas fa-graduation-cap';
        case 'administrative': return 'fas fa-cog';
        case 'event': return 'fas fa-calendar-alt';
        case 'exam': return 'fas fa-clipboard-list';
        case 'general': return 'fas fa-bullhorn';
        default: return 'fas fa-info-circle';
    }
}

?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Announcements</h1>
            <p class="text-muted">Stay updated with the latest news and information</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="markAllAsRead()">
                <i class="fas fa-check-double"></i> Mark All Read
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $announcementStats['total_announcements']; ?></h3>
                    <p class="stat-label">Total Announcements</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $announcementStats['urgent_announcements']; ?></h3>
                    <p class="stat-label">Urgent Announcements</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $announcementStats['today_announcements']; ?></h3>
                    <p class="stat-label">Today's Announcements</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo $announcementStats['week_announcements']; ?></h3>
                    <p class="stat-label">This Week</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-filter text-primary me-2"></i>
                Search & Filters
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" name="search" id="search" class="form-control" 
                               placeholder="Search announcements..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label">Category</label>
                    <select name="category" id="category" class="form-select">
                        <option value="">All Categories</option>
                        <option value="academic" <?php echo $categoryFilter === 'academic' ? 'selected' : ''; ?>>Academic</option>
                        <option value="administrative" <?php echo $categoryFilter === 'administrative' ? 'selected' : ''; ?>>Administrative</option>
                        <option value="event" <?php echo $categoryFilter === 'event' ? 'selected' : ''; ?>>Events</option>
                        <option value="exam" <?php echo $categoryFilter === 'exam' ? 'selected' : ''; ?>>Examinations</option>
                        <option value="general" <?php echo $categoryFilter === 'general' ? 'selected' : ''; ?>>General</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="priority" class="form-label">Priority</label>
                    <select name="priority" id="priority" class="form-select">
                        <option value="">All Priorities</option>
                        <option value="high" <?php echo $priorityFilter === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $priorityFilter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $priorityFilter === 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="announcements.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Announcements List -->
    <?php if (!empty($announcements)): ?>
        <?php foreach ($announcements as $announcement): ?>
            <div class="card mb-3 announcement-card" data-id="<?php echo $announcement['id']; ?>">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex align-items-start mb-2">
                                <div class="announcement-icon me-3">
                                    <i class="<?php echo getCategoryIcon($announcement['category']); ?> text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-1">
                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                            <?php if ($announcement['priority'] === 'high'): ?>
                                                <span class="badge bg-danger ms-2">
                                                    <i class="fas fa-exclamation"></i> Urgent
                                                </span>
                                            <?php endif; ?>
                                        </h5>
                                    </div>
                                    
                                    <div class="announcement-meta mb-3">
                                        <span class="badge bg-<?php echo getPriorityColor($announcement['priority']); ?> me-2">
                                            <?php echo ucfirst($announcement['category']); ?>
                                        </span>
                                        <small class="text-muted">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars($announcement['author_first_name'] . ' ' . $announcement['author_last_name']); ?>
                                        </small>
                                        <small class="text-muted ms-3">
                                            <i class="fas fa-clock"></i>
                                            <?php echo timeAgo($announcement['created_at']); ?>
                                        </small>
                                        <?php if ($announcement['target_audience'] !== 'all'): ?>
                                            <small class="text-muted ms-3">
                                                <i class="fas fa-users"></i>
                                                <?php 
                                                if ($announcement['class_name']) {
                                                    echo htmlspecialchars($announcement['class_name']);
                                                } elseif ($announcement['department_name']) {
                                                    echo htmlspecialchars($announcement['department_name']);
                                                } else {
                                                    echo ucfirst($announcement['target_audience']);
                                                }
                                                ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="announcement-content">
                                        <p class="card-text"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                                    </div>
                                    
                                    <?php if (!empty($announcement['attachments'])): ?>
                                        <div class="announcement-attachments mt-3">
                                            <h6 class="small text-muted mb-2">
                                                <i class="fas fa-paperclip"></i> Attachments
                                            </h6>
                                            <?php
                                            $attachments = json_decode($announcement['attachments'], true);
                                            if ($attachments):
                                                foreach ($attachments as $attachment):
                                            ?>
                                                <a href="<?php echo htmlspecialchars($attachment['url']); ?>" 
                                                   class="btn btn-sm btn-outline-primary me-2 mb-1" target="_blank">
                                                    <i class="fas fa-download"></i>
                                                    <?php echo htmlspecialchars($attachment['name']); ?>
                                                </a>
                                            <?php 
                                                endforeach;
                                            endif;
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="announcement-sidebar">
                                <?php if (!empty($announcement['expires_at'])): ?>
                                    <div class="alert alert-warning py-2 mb-3">
                                        <small>
                                            <i class="fas fa-hourglass-end"></i>
                                            <strong>Expires:</strong> <?php echo date('M j, Y g:i A', strtotime($announcement['expires_at'])); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="announcement-actions d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-primary" onclick="shareAnnouncement(<?php echo $announcement['id']; ?>)">
                                        <i class="fas fa-share"></i> Share
                                    </button>
                                    <button class="btn btn-sm btn-outline-success" onclick="markAsRead(<?php echo $announcement['id']; ?>)">
                                        <i class="fas fa-check"></i> Mark Read
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Load More Button -->
        <div class="text-center mt-4">
            <button class="btn btn-outline-primary" onclick="loadMoreAnnouncements()">
                <i class="fas fa-plus"></i> Load More Announcements
            </button>
        </div>
    <?php else: ?>
        <!-- No Announcements Message -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Announcements Found</h5>
                <p class="text-muted">
                    <?php if ($searchQuery || $categoryFilter || $priorityFilter): ?>
                        No announcements match your current filters. Try adjusting your search criteria.
                    <?php else: ?>
                        There are no announcements available at the moment. Check back later for updates.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.announcement-card {
    transition: all 0.3s ease;
    border-left: 4px solid #007bff;
}

.announcement-card:hover {
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.announcement-card.urgent {
    border-left-color: #dc3545;
}

.announcement-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    border-radius: 50%;
}

.announcement-content {
    max-height: 200px;
    overflow: hidden;
    position: relative;
}

.announcement-content.expanded {
    max-height: none;
}

.announcement-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
}

.announcement-sidebar {
    text-align: right;
}

@media (max-width: 768px) {
    .announcement-sidebar {
        text-align: left;
        margin-top: 1rem;
    }
    
    .announcement-meta {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<script>
function markAsRead(announcementId) {
    // Mark announcement as read
    fetch('api/announcements.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken
        },
        body: JSON.stringify({
            action: 'mark_read',
            announcement_id: announcementId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector(`[data-id="${announcementId}"]`).style.opacity = '0.7';
            StudentPortal.showToast('Announcement marked as read', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        StudentPortal.showToast('Failed to mark as read', 'error');
    });
}

function markAllAsRead() {
    if (confirm('Mark all announcements as read?')) {
        fetch('api/announcements.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken
            },
            body: JSON.stringify({
                action: 'mark_all_read'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelectorAll('.announcement-card').forEach(card => {
                    card.style.opacity = '0.7';
                });
                StudentPortal.showToast('All announcements marked as read', 'success');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            StudentPortal.showToast('Failed to mark all as read', 'error');
        });
    }
}

function shareAnnouncement(announcementId) {
    const url = `${window.location.origin}${window.location.pathname}#announcement-${announcementId}`;
    
    if (navigator.share) {
        navigator.share({
            title: 'INES Announcement',
            url: url
        });
    } else {
        navigator.clipboard.writeText(url).then(() => {
            StudentPortal.showToast('Link copied to clipboard', 'success');
        });
    }
}

function loadMoreAnnouncements() {
    // Implementation for loading more announcements
    StudentPortal.showToast('Loading more announcements...', 'info');
}
</script>

<?php require_once 'includes/footer.php'; ?>
