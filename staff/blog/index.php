<?php
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle AJAX fetch requests BEFORE header output
if (isset($_GET['fetch'])) {
    header('Content-Type: application/json');
    
    try {
        $db = new Database();
        
        if ($_GET['fetch'] === 'recent_blogs') {
            try {
                $recentBlogs = $db->fetchAll("
                    SELECT id, title, status, created_at, COALESCE(body, content, '') as body
                    FROM blog_posts 
                    ORDER BY created_at DESC 
                    LIMIT 5
                ");
            } catch (Exception $e) {
                try {
                    $recentBlogs = $db->fetchAll("
                        SELECT id, title, status, created_at, body
                        FROM blog_posts 
                        ORDER BY created_at DESC 
                        LIMIT 5
                    ");
                } catch (Exception $e2) {
                    $recentBlogs = $db->fetchAll("
                        SELECT id, title, status, created_at, content as body
                        FROM blog_posts 
                        ORDER BY created_at DESC 
                        LIMIT 5
                    ");
                }
            }
            echo json_encode(['success' => true, 'posts' => $recentBlogs]);
            exit;
        } elseif ($_GET['fetch'] === 'upcoming_events') {
            $upcomingEvents = [];
            
            try {
                // Fetch only ongoing events
                $upcomingEvents = $db->fetchAll("
                    SELECT id, title, start_date, start_time, end_date, location, status
                    FROM events 
                    WHERE status = 'ongoing'
                    ORDER BY start_date ASC, start_time ASC
                    LIMIT 10
                ");
            } catch (Exception $e) {
                error_log("Error fetching upcoming events (AJAX): " . $e->getMessage());
                $upcomingEvents = [];
            }
            
            echo json_encode(['success' => true, 'events' => $upcomingEvents]);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

$pageTitle = 'Blog Dashboard';
$pageSubtitle = 'Content Management Overview';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php']
];

$db = new Database();

// Fetch statistics
try {
    $stats = [
        'total_blog' => $db->count('blog_posts'),
        'published_blog' => $db->count('blog_posts', 'status = ?', ['published']),
        'draft_blog' => $db->count('blog_posts', 'status = ?', ['draft']),
        'total_news' => $db->count('news'),
        'published_news' => $db->count('news', 'status = ?', ['published']),
        'draft_news' => $db->count('news', 'status = ?', ['draft']),
        'total_events' => $db->count('events'),
        'upcoming_events' => $db->count('events', 'start_date >= ? AND status != ?', [date('Y-m-d'), 'cancelled']),
        'total_albums' => $db->count('gallery_albums'),
        'total_media' => $db->count('gallery_media'),
        'total_images' => $db->count('gallery_media', 'media_type = ?', ['image']),
        'total_videos' => $db->count('gallery_media', 'media_type = ?', ['video'])
    ];
    
    // Fetch recent blog posts - try both body and content columns
    try {
        $recentBlogs = $db->fetchAll("
            SELECT id, title, status, created_at, COALESCE(body, content, '') as body
            FROM blog_posts 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
    } catch (Exception $e) {
        // If COALESCE fails, try individual columns
        try {
            $recentBlogs = $db->fetchAll("
                SELECT id, title, status, created_at, body
                FROM blog_posts 
                ORDER BY created_at DESC 
                LIMIT 5
            ");
        } catch (Exception $e2) {
            $recentBlogs = $db->fetchAll("
                SELECT id, title, status, created_at, content as body
                FROM blog_posts 
                ORDER BY created_at DESC 
                LIMIT 5
            ");
        }
    }
    
    // Fetch recent news
    $recentNews = $db->fetchAll("
        SELECT id, title, status, created_at, excerpt
        FROM news 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    
    // Fetch upcoming events - only ongoing status
    $currentDate = date('Y-m-d');
    $upcomingEvents = [];
    
    try {
        // Fetch only ongoing events
        $upcomingEvents = $db->fetchAll("
            SELECT id, title, start_date, start_time, end_date, location, status
            FROM events 
            WHERE status = 'ongoing'
            ORDER BY start_date ASC, start_time ASC
            LIMIT 10
        ");
    } catch (Exception $e) {
        error_log("Error fetching upcoming events: " . $e->getMessage());
        $upcomingEvents = [];
    }
    
    // Fetch recent events (past events or all recent events)
    $recentEvents = $db->fetchAll("
        SELECT id, title, start_date, start_time, end_date, location, status
        FROM events 
        ORDER BY start_date DESC, start_time DESC
        LIMIT 4
    ");
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = [
        'total_blog' => 0, 'published_blog' => 0, 'draft_blog' => 0,
        'total_news' => 0, 'published_news' => 0, 'draft_news' => 0,
        'total_events' => 0, 'upcoming_events' => 0,
        'total_albums' => 0, 'total_media' => 0, 'total_images' => 0, 'total_videos' => 0
    ];
    $recentBlogs = [];
    $recentNews = [];
    $upcomingEvents = [];
    $recentEvents = [];
}

require_once '../includes/header.php';
?>

<!-- Statistics -->
<?php
$metricCards = [
    ['label' => 'Blog Posts', 'value' => $stats['total_blog'], 'icon' => 'fas fa-blog', 'color' => 'primary', 'link' => 'blog.php'],
    ['label' => 'Published', 'value' => $stats['published_blog'], 'icon' => 'fas fa-check-circle', 'color' => 'success', 'link' => 'blog.php'],
    ['label' => 'Drafts', 'value' => $stats['draft_blog'], 'icon' => 'fas fa-edit', 'color' => 'warning', 'link' => 'blog.php'],
    ['label' => 'News Articles', 'value' => $stats['total_news'], 'icon' => 'fas fa-newspaper', 'color' => 'info', 'link' => 'news.php'],
    ['label' => 'Events', 'value' => $stats['total_events'], 'icon' => 'fas fa-calendar-alt', 'color' => 'danger', 'link' => 'events.php'],
    ['label' => 'Gallery Albums', 'value' => $stats['total_albums'], 'icon' => 'fas fa-images', 'color' => 'secondary', 'link' => 'gallery.php']
];
?>
<div class="stats-grid">
    <?php foreach ($metricCards as $metric): ?>
    <div class="stat-card" onclick="window.location.href='<?php echo $metric['link']; ?>'" style="cursor: pointer;">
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

<div class="row">
    <!-- Upcoming Events -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-calendar-alt text-warning"></i> Upcoming Events
                </h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="fetchUpcomingEvents()" title="Refresh">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <a href="events.php" class="btn btn-sm btn-warning">
                        <i class="fas fa-arrow-right"></i> View All
                    </a>
                </div>
                        </div>
            <div class="card-body" id="upcomingEventsContainer">
                <?php if (empty($upcomingEvents)): ?>
                    <div class="text-center py-4" id="upcomingEventsEmpty">
                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No ongoing events.</p>
                        <a href="events.php?action=add" class="btn btn-warning">
                            <i class="fas fa-plus"></i> Create Event
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row" id="upcomingEventsList">
                        <?php foreach ($upcomingEvents as $event): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <a href="events.php?action=edit&id=<?php echo $event['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($event['title']); ?>
                                        </a>
                                    </h6>
                                    <p class="card-text small text-muted mb-2">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['location'] ?? 'TBA'); ?>
                                    </p>
                                    <p class="card-text small mb-2">
                                        <i class="fas fa-calendar"></i> 
                                        <?php echo date('M j, Y', strtotime($event['start_date'])); ?>
                                        <?php if ($event['start_time']): ?>
                                            <br><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($event['start_time'])); ?>
                                        <?php endif; ?>
                                        <?php if ($event['end_date'] && $event['end_date'] != $event['start_date']): ?>
                                            <br><i class="fas fa-calendar-check"></i> Until <?php echo date('M j, Y', strtotime($event['end_date'])); ?>
                                        <?php endif; ?>
                                    </p>
                                    <span class="badge bg-success">
                                        <?php echo ucfirst($event['status']); ?>
                                    </span>
                </div>
            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Blog Posts -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-blog text-primary"></i> Recent Blog Posts
                </h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="fetchRecentBlogs()" title="Refresh">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <a href="blog.php" class="btn btn-sm btn-primary">
                        <i class="fas fa-arrow-right"></i> View All
                    </a>
                </div>
            </div>
            <div class="card-body" id="recentBlogsContainer">
                <?php if (empty($recentBlogs)): ?>
                    <div class="text-center py-4" id="recentBlogsEmpty">
                        <i class="fas fa-blog fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No blog posts yet.</p>
                        <a href="blog.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create First Post
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row" id="recentBlogsList">
                        <?php foreach ($recentBlogs as $post): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <a href="blog.php" class="text-decoration-none"><?php echo htmlspecialchars($post['title']); ?></a>
                                    </h6>
                                    <p class="card-text small text-muted mb-2">
                                        <?php echo htmlspecialchars(substr(strip_tags($post['body'] ?? ''), 0, 100)); ?>...
                                    </p>
                                    <p class="card-text small mb-2">
                                        <i class="fas fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?>
                                    </p>
                                    <span class="badge bg-<?php echo $post['status'] === 'published' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($post['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
                    </div>
    </div>
</div>

<div class="row">
    <!-- Recent Events -->
    <div class="col-lg-12 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history text-info"></i> Recent Events
                </h5>
                <a href="events.php" class="btn btn-sm btn-info">
                    <i class="fas fa-arrow-right"></i> View All Events
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recentEvents)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No recent events found.</p>
                        <a href="events.php?action=add" class="btn btn-info">
                            <i class="fas fa-plus"></i> Create Event
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($recentEvents as $event): ?>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <a href="events.php?action=edit&id=<?php echo $event['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($event['title']); ?>
                                        </a>
                                    </h6>
                                    <p class="card-text small text-muted mb-2">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['location'] ?? 'TBA'); ?>
                                    </p>
                                    <p class="card-text small mb-2">
                                        <i class="fas fa-calendar"></i> 
                                        <?php echo date('M j, Y', strtotime($event['start_date'])); ?>
                                        <?php if ($event['start_time']): ?>
                                            <br><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($event['start_time'])); ?>
                                        <?php endif; ?>
                                        <?php if ($event['end_date'] && $event['end_date'] != $event['start_date']): ?>
                                            <br><i class="fas fa-calendar-check"></i> Until <?php echo date('M j, Y', strtotime($event['end_date'])); ?>
                                        <?php endif; ?>
                                    </p>
                                    <span class="badge bg-<?php 
                                        echo $event['status'] === 'scheduled' ? 'info' : 
                                            ($event['status'] === 'ongoing' ? 'success' : 
                                            ($event['status'] === 'completed' ? 'secondary' : 'warning')); 
                                    ?>">
                                        <?php echo ucfirst($event['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Quick Actions -->
    <div class="col-lg-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt text-info"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-3">
                        <a href="blog.php" class="btn btn-outline-primary w-100 text-start">
                            <i class="fas fa-blog"></i> Manage Blog Posts
                        </a>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <a href="news.php?action=add" class="btn btn-outline-success w-100 text-start">
                            <i class="fas fa-plus"></i> Create News Article
                        </a>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <a href="events.php?action=add" class="btn btn-outline-warning w-100 text-start">
                            <i class="fas fa-calendar-plus"></i> Create Event
                        </a>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <a href="gallery.php" class="btn btn-outline-info w-100 text-start">
                            <i class="fas fa-images"></i> Manage Gallery
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    border-left: 4px solid #28a745;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.stat-icon {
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

.stat-content {
    flex-grow: 1;
}

.stat-content h3 {
    margin: 0;
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
}

.stat-content p {
    margin: 5px 0 0 0;
    font-size: 0.85rem;
    color: #6c757d;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.list-group-item {
    border-left: none;
    border-right: none;
    padding: 15px 0;
}

.list-group-item:first-child {
    border-top: none;
    padding-top: 0;
}

.list-group-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.list-group-item:hover {
    background-color: #f8f9fa;
}

.btn-outline-primary:hover .fa-sync-alt,
.btn-outline-warning:hover .fa-sync-alt {
    animation: spin 0.6s linear;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<script>
// Function to fetch recent blog posts
function fetchRecentBlogs() {
    const container = document.getElementById('recentBlogsContainer');
    const btn = event.target.closest('button');
    const icon = btn.querySelector('i');
    
    // Add loading state
    icon.classList.add('fa-spin');
    btn.disabled = true;
    container.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    
    fetch('index.php?fetch=recent_blogs')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.posts) {
                renderRecentBlogs(data.posts);
            } else {
                container.innerHTML = '<div class="text-center py-4"><p class="text-muted">No blog posts found.</p></div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="alert alert-danger">Error loading blog posts. Please try again.</div>';
        })
        .finally(() => {
            icon.classList.remove('fa-spin');
            btn.disabled = false;
        });
}

// Function to render recent blog posts
function renderRecentBlogs(posts) {
    const container = document.getElementById('recentBlogsContainer');
    
    if (posts.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4" id="recentBlogsEmpty">
                <i class="fas fa-blog fa-3x text-muted mb-3"></i>
                <p class="text-muted">No blog posts yet.</p>
                <a href="blog.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create First Post
                </a>
            </div>
        `;
        return;
    }
    
    let html = '<div class="row" id="recentBlogsList">';
    posts.forEach(post => {
        const bodyText = post.body ? post.body.replace(/<[^>]*>/g, '').substring(0, 100) : '';
        const date = new Date(post.created_at);
        const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + 
                              date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        const statusClass = post.status === 'published' ? 'success' : 'warning';
        
        html += `
            <div class="col-md-6 mb-3">
                <div class="card h-100 border">
                    <div class="card-body">
                        <h6 class="card-title">
                            <a href="blog.php" class="text-decoration-none">${escapeHtml(post.title)}</a>
                        </h6>
                        <p class="card-text small text-muted mb-2">
                            ${escapeHtml(bodyText)}...
                        </p>
                        <p class="card-text small mb-2">
                            <i class="fas fa-clock"></i> ${formattedDate}
                        </p>
                        <span class="badge bg-${statusClass}">
                            ${post.status.charAt(0).toUpperCase() + post.status.slice(1)}
                        </span>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    container.innerHTML = html;
}

// Function to fetch upcoming events
function fetchUpcomingEvents() {
    const container = document.getElementById('upcomingEventsContainer');
    const btn = event.target.closest('button');
    const icon = btn.querySelector('i');
    
    // Add loading state
    icon.classList.add('fa-spin');
    btn.disabled = true;
    container.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-warning" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    
    fetch('index.php?fetch=upcoming_events')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.events) {
                renderUpcomingEvents(data.events);
            } else {
                container.innerHTML = '<div class="text-center py-4"><p class="text-muted">No upcoming events found.</p></div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="alert alert-danger">Error loading events. Please try again.</div>';
        })
        .finally(() => {
            icon.classList.remove('fa-spin');
            btn.disabled = false;
        });
}

// Function to render upcoming events
function renderUpcomingEvents(events) {
    const container = document.getElementById('upcomingEventsContainer');
    
    if (events.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4" id="upcomingEventsEmpty">
                <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                <p class="text-muted">No ongoing events.</p>
                <a href="events.php?action=add" class="btn btn-warning">
                    <i class="fas fa-plus"></i> Create Event
                </a>
            </div>
        `;
        return;
    }
    
    let html = '<div class="row" id="upcomingEventsList">';
    events.forEach(event => {
        const eventDate = new Date(event.start_date);
        const formattedDate = eventDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        let timeHtml = '';
        if (event.start_time) {
            const time = new Date('1970-01-01T' + event.start_time);
            timeHtml = `<br><i class="fas fa-clock"></i> ${time.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}`;
        }
        let endDateHtml = '';
        if (event.end_date && event.end_date !== event.start_date) {
            const endDate = new Date(event.end_date);
            endDateHtml = `<br><i class="fas fa-calendar-check"></i> Until ${endDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}`;
        }
        
        html += `
            <div class="col-md-6 mb-3">
                <div class="card h-100 border">
                    <div class="card-body">
                        <h6 class="card-title">
                            <a href="events.php?action=edit&id=${event.id}" class="text-decoration-none">${escapeHtml(event.title)}</a>
                        </h6>
                        <p class="card-text small text-muted mb-2">
                            <i class="fas fa-map-marker-alt"></i> ${escapeHtml(event.location || 'TBA')}
                        </p>
                        <p class="card-text small mb-2">
                            <i class="fas fa-calendar"></i> ${formattedDate}${timeHtml}${endDateHtml}
                        </p>
                        <span class="badge bg-success">
                            ${event.status.charAt(0).toUpperCase() + event.status.slice(1)}
                        </span>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    container.innerHTML = html;
}

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php require_once '../includes/footer.php'; ?>
