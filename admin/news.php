<?php
define('ADMIN_ACCESS', true);

// Include config first for database and session
require_once '../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$itemId = $_GET['id'] ?? null;
$type = $_GET['type'] ?? 'news'; // news or gallery
$message = '';
$messageType = '';

// Handle POST-based actions (form submissions) BEFORE header output
if ($_POST) {
    $postAction = $_POST['action'] ?? '';
    $postType = $_POST['type'] ?? $type;
    
    if ($postType === 'gallery' && $postAction === 'add_album') {
        try {
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'description' => sanitize($_POST['description'] ?? ''),
                'category' => sanitize($_POST['category'] ?? ''),
                'status' => 'active',
                'created_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('gallery_albums', $data)) {
                $_SESSION['toast_message'] = 'Album created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: news.php?type=gallery');
                exit;
            } else {
                $_SESSION['toast_message'] = 'Failed to create album';
                $_SESSION['toast_type'] = 'error';
                header('Location: news.php?type=gallery');
                exit;
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: news.php?type=gallery');
            exit;
        }
    }
}

$pageTitle = 'News & Gallery Manager';
$pageSubtitle = 'Manage announcements and media content';

require_once 'includes/header.php';

// Handle form submissions (upload and other actions)
if ($_POST) {
    if ($type === 'news') {
        $newsData = [
            'title' => sanitize($_POST['title'] ?? ''),
            'excerpt' => sanitize($_POST['excerpt'] ?? ''),
            'content' => $_POST['content'] ?? '', // Rich content
            'category' => sanitize($_POST['category'] ?? 'General'),
            'status' => sanitize($_POST['status'] ?? 'draft'),
            'featured' => isset($_POST['featured']) ? 1 : 0,
            'author_id' => $_SESSION['user_id'],
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Handle image upload
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
            $uploadDir = '../uploads/news/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $fileName = time() . '_' . $_FILES['featured_image']['name'];
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $uploadPath)) {
                $newsData['featured_image'] = 'uploads/news/' . $fileName;
            }
        }
        
        if ($action === 'add') {
            $newsData['created_at'] = date('Y-m-d H:i:s');
            if ($newsData['status'] === 'published') {
                $newsData['published_at'] = date('Y-m-d H:i:s');
            }
            
            if ($db->insert('news', $newsData)) {
                $message = 'News article created successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'edit') {
            if ($db->update('news', $newsData, 'id = ?', [$itemId])) {
                $message = 'News article updated successfully';
                $messageType = 'success';
                $action = 'list';
            }
        }
    } elseif ($type === 'gallery') {
        // Handle gallery uploads (add_album is handled above before header)
        if ($action === 'upload' && isset($_POST['album_id'])) {
            $albumId = $_POST['album_id'];
            $uploadDir = '../uploads/gallery/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $maxFileSize = 50 * 1024 * 1024; // 50MB
            $uploadedFiles = 0;
            $errors = [];
            
            foreach ($_FILES['files']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileName = $_FILES['files']['name'][$key];
                    $fileSize = $_FILES['files']['size'][$key];
                    $fileType = $_FILES['files']['type'][$key];
                    
                    // Validate file size
                    if ($fileSize > $maxFileSize) {
                        $errors[] = "$fileName: File size exceeds 50MB limit.";
                        continue;
                    }
                    
                    // Validate file type
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/avi', 'video/quicktime', 'video/x-msvideo'];
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'avi', 'mov'];
                    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    if (!in_array($fileType, $allowedTypes) && !in_array($extension, $allowedExtensions)) {
                        $errors[] = "Invalid file type for $fileName";
                        continue;
                    }
                    
                    // Generate unique filename
                    $newFileName = uniqid() . '_' . time() . '.' . $extension;
                    $filePath = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($tmpName, $filePath)) {
                        $mediaType = (strpos($fileType, 'image') !== false || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) ? 'image' : 'video';
                        
                        $data = [
                            'album_id' => $albumId,
                            'filename' => $newFileName,
                            'original_name' => $fileName,
                            'file_path' => 'uploads/gallery/' . $newFileName,
                            'file_size' => $fileSize,
                            'file_type' => $fileType,
                            'media_type' => $mediaType,
                            'title' => sanitize($_POST['title'][$key] ?? pathinfo($fileName, PATHINFO_FILENAME)),
                            'description' => sanitize($_POST['description'][$key] ?? ''),
                            'status' => 'active',
                            'uploaded_by' => $_SESSION['user_id'],
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        
                        if ($db->insert('gallery_media', $data)) {
                            $uploadedFiles++;
                        }
                    } else {
                        $errors[] = "Failed to upload $fileName";
                }
            }
            }
            
            if ($uploadedFiles > 0) {
                $message = "$uploadedFiles file(s) uploaded successfully";
                $messageType = 'success';
            }
            if (!empty($errors)) {
                $message .= ($message ? '. ' : '') . 'Errors: ' . implode(', ', $errors);
                $messageType = $uploadedFiles > 0 ? 'warning' : 'error';
            }
        } elseif ($action === 'delete_album' && isset($_GET['album_id'])) {
            $albumId = $_GET['album_id'];
            // Delete all media in album first
            $mediaItems = $db->fetchAll("SELECT * FROM gallery_media WHERE album_id = ?", [$albumId]);
            foreach ($mediaItems as $media) {
                $filePath = '../' . $media['file_path'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
            $db->delete('gallery_media', 'album_id = ?', [$albumId]);
            if ($db->delete('gallery_albums', 'id = ?', [$albumId])) {
                $message = 'Album and all media deleted successfully';
                $messageType = 'success';
            }
        } elseif ($action === 'delete_media' && isset($_GET['media_id'])) {
            $mediaId = $_GET['media_id'];
            $media = $db->fetchOne("SELECT * FROM gallery_media WHERE id = ?", [$mediaId]);
            if ($media) {
                $filePath = '../' . $media['file_path'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                if ($db->delete('gallery_media', 'id = ?', [$mediaId])) {
                    $message = 'Media deleted successfully';
            $messageType = 'success';
                    $albumId = $_GET['album_id'] ?? $media['album_id'];
                    header('Location: ?action=view&type=gallery&album_id=' . $albumId);
                    exit;
                }
            }
        }
    }
}

// Get news articles
$news = [];
$gallery = [];
$stats = [];

try {
    if ($type === 'news') {
        $news = $db->fetchAll("
            SELECT n.*, u.first_name, u.last_name
            FROM news n
            JOIN users u ON n.author_id = u.id
            ORDER BY n.created_at DESC
        ");
        
        $stats = [
            'total' => $db->count('news'),
            'published' => $db->count('news', 'status = ?', ['published']),
            'draft' => $db->count('news', 'status = ?', ['draft']),
            'featured' => $db->count('news', 'featured = ?', [1])
        ];
    } else {
        // Get albums with media counts
        $albums = $db->fetchAll("
            SELECT a.*, 
                   COUNT(m.id) as media_count,
                   u.email as creator_email
            FROM gallery_albums a
            LEFT JOIN gallery_media m ON a.id = m.album_id
            LEFT JOIN users u ON a.created_by = u.id
            GROUP BY a.id
            ORDER BY a.created_at DESC
        ");
        
        // Get media for specific album if viewing
        $gallery = [];
        $albumId = $_GET['album_id'] ?? null;
        if ($action === 'view' && $albumId) {
            $gallery = $db->fetchAll("
                SELECT m.*, u.email as uploader_email
                FROM gallery_media m
                LEFT JOIN users u ON m.uploaded_by = u.id
                WHERE m.album_id = ?
                ORDER BY m.created_at DESC
            ", [$albumId]);
        }
        
        $stats = [
            'total' => $db->count('gallery_albums'),
            'images' => $db->count('gallery_media', 'media_type = ?', ['image']),
            'videos' => $db->count('gallery_media', 'media_type = ?', ['video']),
            'active' => $db->count('gallery_albums', 'status = ?', ['active'])
        ];
    }
} catch (Exception $e) {
    $stats = ['total' => 0, 'published' => 0, 'draft' => 0, 'featured' => 0];
}

// Get item for editing
$item = null;
if ($action === 'edit' && $itemId) {
    $table = $type === 'news' ? 'news' : 'gallery';
    $item = $db->fetchRow("SELECT * FROM $table WHERE id = ?", [$itemId]);
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Type Selector -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?type=news" class="btn btn-<?php echo $type === 'news' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-newspaper"></i> News & Announcements
            </a>
            <a href="?type=gallery" class="btn btn-<?php echo $type === 'gallery' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-images"></i> Gallery Manager
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-<?php echo $type === 'news' ? 'newspaper' : 'images'; ?>"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total <?php echo ucfirst($type); ?></div>
        </div>
    </div>
    
    <?php if ($type === 'news'): ?>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['published']); ?></div>
            <div class="stats-card-label">Published</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-edit"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['draft']); ?></div>
            <div class="stats-card-label">Drafts</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-star"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['featured']); ?></div>
            <div class="stats-card-label">Featured</div>
        </div>
    </div>
    <?php else: ?>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-image"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['images']); ?></div>
            <div class="stats-card-label">Images</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-video"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['videos']); ?></div>
            <div class="stats-card-label">Videos</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-eye"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['active']); ?></div>
            <div class="stats-card-label">Active</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
<!-- Main Content -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $type === 'news' ? 'newspaper' : 'images'; ?> text-primary"></i>
            <?php echo $type === 'news' ? 'News & Announcements' : 'Gallery Items'; ?>
        </h5>
        <div class="d-flex gap-2">
            <?php if ($type === 'gallery'): ?>
            <a href="?action=add_album&type=gallery" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAlbumModal">
                <i class="fas fa-plus"></i> Add Album
            </a>
            <?php else: ?>
            <a href="?action=add&type=<?php echo $type; ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Article
            </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if ($type === 'news'): ?>
            <?php if (empty($news)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                    <h5>No News Articles</h5>
                    <p class="text-muted">Start by creating your first news article.</p>
                    <a href="?action=add&type=news" class="btn btn-primary">Create First Article</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($news as $article): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($article['featured_image']): ?>
                                            <img src="../<?php echo $article['featured_image']; ?>" 
                                                 class="rounded me-3" width="60" height="40" style="object-fit: cover;">
                                        <?php endif; ?>
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($article['title']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr($article['excerpt'], 0, 100)); ?>...</small>
                                            <?php if ($article['featured'] ?? 0): ?>
                                                <span class="badge badge-warning ms-2">Featured</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($article['first_name'] . ' ' . $article['last_name']); ?></td>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($article['category']); ?></span></td>
                                <td>
                                    <span class="badge badge-<?php echo $article['status'] === 'published' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($article['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($article['created_at'], 'M j, Y'); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="?action=edit&type=news&id=<?php echo $article['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="deleteItem('news', <?php echo $article['id']; ?>)">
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
        <?php else: ?>
            <?php if ($action === 'view' && isset($albumId)): ?>
                <!-- Album Media View -->
                <?php 
                $album = $db->fetchOne("SELECT * FROM gallery_albums WHERE id = ?", [$albumId]);
                if ($album): ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4><?php echo htmlspecialchars($album['name']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($album['description']); ?></p>
                    </div>
                    <div>
                        <a href="?action=upload&type=gallery&album_id=<?php echo $albumId; ?>" class="btn btn-success">
                            <i class="fas fa-upload"></i> Upload Media
                        </a>
                        <a href="?type=gallery" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Albums
                        </a>
                    </div>
                </div>
                
                <div class="row">
                    <?php if (empty($gallery)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-images fa-3x text-muted mb-3"></i>
                            <h5>No Media Found</h5>
                            <p class="text-muted">This album is empty. Upload some photos or videos.</p>
                            <a href="?action=upload&type=gallery&album_id=<?php echo $albumId; ?>" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Media
                            </a>
                        </div>
                    <?php else: ?>
                    <?php foreach ($gallery as $item): ?>
                        <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-4">
                        <div class="gallery-item">
                            <div class="gallery-preview">
                                    <?php if ($item['media_type'] === 'image'): ?>
                                    <img src="../<?php echo $item['file_path']; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                <?php else: ?>
                                        <video preload="metadata">
                                            <source src="../<?php echo $item['file_path']; ?>" type="<?php echo $item['file_type']; ?>">
                                    </video>
                                        <div class="media-overlay">
                                            <i class="fas fa-play-circle" style="font-size: 3rem; color: white;"></i>
                                        </div>
                                <?php endif; ?>
                                <div class="gallery-overlay">
                                    <div class="gallery-actions">
                                            <button class="btn btn-sm btn-danger" onclick="deleteItem('gallery_media', <?php echo $item['id']; ?>, '<?php echo $albumId; ?>')">
                                                <i class="fas fa-trash"></i>
                                        </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="gallery-info">
                                    <h6 class="small"><?php echo htmlspecialchars($item['title']); ?></h6>
                                    <small class="text-muted"><?php echo formatFileSize($item['file_size'] ?? 0); ?></small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Albums List -->
                <?php if (empty($albums)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-images fa-3x text-muted mb-3"></i>
                        <h5>No Gallery Albums</h5>
                        <p class="text-muted">Create your first album to organize photos and videos.</p>
                        <a href="?action=add_album&type=gallery" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAlbumModal">
                            <i class="fas fa-plus"></i> Create First Album
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($albums as $album): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                            <div class="gallery-item">
                                <div class="gallery-preview" style="height: 150px; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                                    <i class="fas fa-folder fa-3x text-muted"></i>
                                </div>
                                <div class="gallery-info">
                                    <h6><?php echo htmlspecialchars($album['name']); ?></h6>
                                    <p class="text-muted small"><?php echo htmlspecialchars(substr($album['description'] ?? '', 0, 50)); ?>...</p>
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <small class="text-muted">
                                            <i class="fas fa-images"></i> <?php echo $album['media_count']; ?> items
                                        </small>
                                        <span class="badge bg-info"><?php echo ucfirst($album['category']); ?></span>
                                    </div>
                                    <div class="mt-2">
                                        <a href="?action=view&type=gallery&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="?action=upload&type=gallery&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-success">
                                            <i class="fas fa-upload"></i> Upload
                                        </a>
                                        <button class="btn btn-sm btn-danger" onclick="deleteItem('gallery_album', <?php echo $album['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'upload' && $type === 'gallery' && isset($_GET['album_id'])): ?>
<!-- Upload Form -->
<?php $albumId = $_GET['album_id']; ?>
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-upload text-primary"></i> Upload Media
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="type" value="gallery">
            <input type="hidden" name="album_id" value="<?php echo $albumId; ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="52428800">
            
            <div class="form-group mb-3">
                <label class="form-label">Select Files *</label>
                <input type="file" class="form-control" name="files[]" id="fileInput" multiple accept="image/*,video/*" required>
                <small class="form-text text-muted">Supported formats: JPEG, PNG, GIF, WEBP, MP4, AVI, MOV (Max: 50MB per file)</small>
            </div>
            
            <div id="filePreview" class="mb-3"></div>
            
            <div class="d-flex justify-content-between">
                <a href="?action=view&type=gallery&album_id=<?php echo $albumId; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Album
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-upload"></i> Upload Files
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <?php echo $action === 'add' ? 'Create' : 'Edit'; ?> 
            <?php echo $type === 'news' ? 'News Article' : 'Gallery Item'; ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if ($type === 'news'): ?>
        <form method="POST" enctype="multipart/form-data" class="news-form">
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-3">
                        <label for="title" class="form-label">Article Title *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo htmlspecialchars($item['title'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="excerpt" class="form-label">Excerpt *</label>
                        <textarea class="form-control" id="excerpt" name="excerpt" rows="3" required><?php echo htmlspecialchars($item['excerpt'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">Brief summary for previews</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="content" class="form-label">Content *</label>
                        <textarea class="form-control rich-editor" id="content" name="content" rows="10" required><?php echo htmlspecialchars($item['content'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="draft" <?php echo ($item['status'] ?? 'draft') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo ($item['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-control" id="category" name="category">
                            <option value="General" <?php echo ($item['category'] ?? 'General') === 'General' ? 'selected' : ''; ?>>General</option>
                            <option value="Academic" <?php echo ($item['category'] ?? '') === 'Academic' ? 'selected' : ''; ?>>Academic</option>
                            <option value="Events" <?php echo ($item['category'] ?? '') === 'Events' ? 'selected' : ''; ?>>Events</option>
                            <option value="Announcements" <?php echo ($item['category'] ?? '') === 'Announcements' ? 'selected' : ''; ?>>Announcements</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="featured" name="featured" 
                                   <?php echo ($item['featured'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featured">Featured Article</label>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="featured_image" class="form-label">Featured Image</label>
                        <input type="file" class="form-control" id="featured_image" name="featured_image" accept="image/*">
                        <?php if ($item['featured_image'] ?? false): ?>
                            <div class="mt-2">
                                <img src="../<?php echo $item['featured_image']; ?>" class="img-thumbnail" width="150">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="?type=news" class="btn btn-secondary">Back to List</a>
                <button type="submit" class="btn btn-primary">
                    <?php echo $action === 'add' ? 'Create Article' : 'Update Article'; ?>
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Add Album Modal -->
<div class="modal fade" id="addAlbumModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_album">
                <input type="hidden" name="type" value="gallery">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Album</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Album Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-control" name="category" required>
                            <option value="">Select Category</option>
                            <option value="events">Events</option>
                            <option value="academic">Academic</option>
                            <option value="sports">Sports</option>
                            <option value="graduation">Graduation</option>
                            <option value="facilities">Facilities</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Album</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Upload Modal for Gallery -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Files</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="type" value="gallery">
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-control" name="category">
                            <option value="Campus">Campus</option>
                            <option value="Events">Events</option>
                            <option value="Facilities">Facilities</option>
                            <option value="Student Life">Student Life</option>
                            <option value="Academic">Academic</option>
                        </select>
                    </div>
                    
                    <div class="upload-area" id="uploadArea">
                        <div class="upload-placeholder">
                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                            <h5>Drag & Drop Files Here</h5>
                            <p class="text-muted">Or click to select files</p>
                            <input type="file" id="fileInput" name="files[]" multiple accept="image/*,video/*" style="display: none;">
                        </div>
                        <div id="filePreview" class="file-preview"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitUpload()">Upload Files</button>
            </div>
        </div>
    </div>
</div>

<style>
.gallery-item {
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    overflow: hidden;
    transition: var(--transition);
}

.gallery-item:hover {
    box-shadow: var(--shadow-lg);
}

.gallery-preview {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.gallery-preview img,
.gallery-preview video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.gallery-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: var(--transition);
}

.gallery-item:hover .gallery-overlay {
    opacity: 1;
}

.gallery-info {
    padding: 1rem;
}

.upload-area {
    border: 2px dashed var(--border-color);
    border-radius: var(--border-radius);
    padding: 2rem;
    text-align: center;
    transition: var(--transition);
    cursor: pointer;
}

.upload-area:hover {
    border-color: var(--primary-green);
    background: rgba(40, 167, 69, 0.05);
}

.file-preview {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.file-preview-item {
    position: relative;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    overflow: hidden;
}

.file-preview-item img {
    width: 100%;
    height: 100px;
    object-fit: cover;
}

.rich-editor {
    min-height: 300px;
}
</style>

<?php
$inlineJS = <<<'JS'
document.addEventListener('DOMContentLoaded', function() {
    initializeUploadArea();
    initializeRichEditor();
    initializeFileUploadPreview();
});

// File upload preview for gallery upload form
function initializeFileUploadPreview() {
    const fileInput = document.getElementById('fileInput');
    const uploadForm = document.getElementById('uploadForm');
    const filePreview = document.getElementById('filePreview');
    
    if (fileInput && uploadForm && filePreview) {
        const maxFileSize = 50 * 1024 * 1024; // 50MB
        
        fileInput.addEventListener('change', function() {
            filePreview.innerHTML = '';
            const errors = [];
            
            Array.from(this.files).forEach((file, index) => {
                const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
                const div = document.createElement('div');
                div.className = 'mb-2 p-2 border rounded';
                
                // Check file size
                if (file.size > maxFileSize) {
                    div.className += ' border-danger';
                    div.innerHTML = '<strong class="text-danger">' + file.name + '</strong> (' + fileSizeMB + ' MB) - <span class="text-danger">File too large (max 50MB)</span>';
                    errors.push(file.name);
                } else {
                    div.innerHTML = '<strong>' + file.name + '</strong> (' + fileSizeMB + ' MB)';
                }
                
                filePreview.appendChild(div);
            });
        });
        
        // Validate on form submit
        uploadForm.addEventListener('submit', function(e) {
            const maxFileSize = 50 * 1024 * 1024; // 50MB
            let hasErrors = false;
            const errorFiles = [];
            
            Array.from(fileInput.files).forEach((file) => {
                if (file.size > maxFileSize) {
                    hasErrors = true;
                    errorFiles.push(file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)');
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
                alert('Some files are too large (max 50MB per file):\n' + errorFiles.join('\n'));
                return false;
            }
        });
    }
}

function showUploadModal() {
    new bootstrap.Modal(document.getElementById('uploadModal')).show();
}

function initializeUploadArea() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('fileInput');
    
    if (uploadArea && fileInput) {
        uploadArea.addEventListener('click', () => fileInput.click());
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--primary-green)';
        });
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = 'var(--border-color)';
        });
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--border-color)';
            handleFiles(e.dataTransfer.files);
        });
        
        fileInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
        });
    }
}

function handleFiles(files) {
    const preview = document.getElementById('filePreview');
    preview.innerHTML = '';
    
    Array.from(files).forEach((file, index) => {
        const item = document.createElement('div');
        item.className = 'file-preview-item';
        
        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            item.appendChild(img);
        }
        
        const info = document.createElement('div');
        info.innerHTML = `
            <input type='text' class='form-control form-control-sm mt-1' 
                   name='titles[]' placeholder='Title' value='${file.name}'>
            <input type='text' class='form-control form-control-sm mt-1' 
                   name='descriptions[]' placeholder='Description'>
        `;
        item.appendChild(info);
        preview.appendChild(item);
    });
}

function submitUpload() {
    document.getElementById('uploadForm').submit();
}

function initializeRichEditor() {
    // Initialize rich text editor (could use TinyMCE, CKEditor, etc.)
    const editor = document.getElementById('content');
    if (editor) {
        // Simple implementation - could be enhanced with a proper rich text editor
        editor.style.fontFamily = 'monospace';
    }
}

function deleteItem(type, id, albumId = null) {
    let confirmMsg = 'Are you sure you want to delete this item?';
    if (type === 'gallery_album') {
        confirmMsg = 'Are you sure you want to delete this album and all its media?';
    } else if (type === 'gallery_media') {
        confirmMsg = 'Are you sure you want to delete this media?';
    }
    
    if (confirm(confirmMsg)) {
        if (type === 'gallery_album') {
            window.location.href = `?action=delete_album&type=gallery&album_id=${id}`;
        } else if (type === 'gallery_media') {
            window.location.href = `?action=delete_media&type=gallery&media_id=${id}${albumId ? '&album_id=' + albumId : ''}`;
        } else {
        window.location.href = `?action=delete&type=${type}&id=${id}`;
        }
    }
}

function viewItem(id) {
    // Implement item viewing functionality
    console.log('View item:', id);
}
JS;

require_once 'includes/footer.php';
?>
