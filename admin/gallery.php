<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Gallery Management';
$pageSubtitle = 'Manage photos, videos, and media content';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$albumId = $_GET['album_id'] ?? null;
$mediaId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'add_album') {
            $data = [
                'name' => sanitize($_POST['name']),
                'description' => sanitize($_POST['description']),
                'category' => sanitize($_POST['category']),
                'status' => 'active',
                'created_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('gallery_albums', $data)) {
                $message = 'Album created successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'upload' && $albumId) {
            $uploadDir = '../uploads/gallery/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $uploadedFiles = 0;
            $errors = [];
            
            foreach ($_FILES['files']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileName = $_FILES['files']['name'][$key];
                    $fileSize = $_FILES['files']['size'][$key];
                    $fileType = $_FILES['files']['type'][$key];
                    
                    // Validate file type
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'video/mp4', 'video/avi'];
                    if (!in_array($fileType, $allowedTypes)) {
                        $errors[] = "Invalid file type for $fileName";
                        continue;
                    }
                    
                    // Generate unique filename
                    $extension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $newFileName = uniqid() . '.' . $extension;
                    $filePath = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($tmpName, $filePath)) {
                        $mediaType = strpos($fileType, 'image') !== false ? 'image' : 'video';
                        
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
        } elseif ($action === 'delete_media' && $mediaId) {
            $media = $db->fetchOne("SELECT * FROM gallery_media WHERE id = ?", [$mediaId]);
            if ($media) {
                // Delete file
                $filePath = '../' . $media['file_path'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                if ($db->delete('gallery_media', 'id = ?', [$mediaId])) {
                    $message = 'Media deleted successfully';
                    $messageType = 'success';
                }
            }
        } elseif ($action === 'delete_album' && $albumId) {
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
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$albums = [];
$media = [];
$stats = [];

try {
    if ($action === 'list') {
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
    } elseif ($action === 'view' && $albumId) {
        $album = $db->fetchOne("SELECT * FROM gallery_albums WHERE id = ?", [$albumId]);
        if (!$album) {
            header('Location: gallery.php');
            exit;
        }
        
        $media = $db->fetchAll("
            SELECT m.*, u.email as uploader_email
            FROM gallery_media m
            LEFT JOIN users u ON m.uploaded_by = u.id
            WHERE m.album_id = ?
            ORDER BY m.created_at DESC
        ", [$albumId]);
    }
    
    $stats = [
        'total_albums' => $db->count('gallery_albums'),
        'total_media' => $db->count('gallery_media'),
        'total_images' => $db->count('gallery_media', 'media_type = ?', ['image']),
        'total_videos' => $db->count('gallery_media', 'media_type = ?', ['video'])
    ];
} catch (Exception $e) {
    $albums = [];
    $media = [];
    $stats = ['total_albums' => 0, 'total_media' => 0, 'total_images' => 0, 'total_videos' => 0];
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : ($messageType === 'warning' ? 'warning' : 'danger'); ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-folder"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total_albums']); ?></div>
            <div class="stats-card-label">Albums</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-file"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total_media']); ?></div>
            <div class="stats-card-label">Total Media</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-image"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total_images']); ?></div>
            <div class="stats-card-label">Images</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card red">
            <div class="stats-card-icon red"><i class="fas fa-video"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total_videos']); ?></div>
            <div class="stats-card-label">Videos</div>
        </div>
    </div>
</div>

<?php if ($action === 'list'): ?>
<!-- Albums List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-folder text-primary"></i> Gallery Albums
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" id="filterCategory" style="width: 150px;">
                <option value="">All Categories</option>
                <option value="events">Events</option>
                <option value="academic">Academic</option>
                <option value="sports">Sports</option>
                <option value="graduation">Graduation</option>
                <option value="facilities">Facilities</option>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search albums..." style="width: 300px;">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAlbumModal">
                <i class="fas fa-plus"></i> Add Album
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row" id="albumsGrid">
            <?php foreach ($albums as $album): ?>
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4" data-category="<?php echo $album['category']; ?>">
                <div class="card album-card">
                    <div class="card-img-top album-thumbnail">
                        <i class="fas fa-folder fa-3x text-muted"></i>
                    </div>
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($album['name']); ?></h6>
                        <p class="card-text text-muted small">
                            <?php echo htmlspecialchars(substr($album['description'], 0, 80)); ?>...
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-images"></i> <?php echo $album['media_count']; ?> items
                            </small>
                            <span class="badge badge-info"><?php echo ucfirst($album['category']); ?></span>
                        </div>
                        <div class="mt-2">
                            <a href="?action=view&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="?action=upload&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-success">
                                <i class="fas fa-upload"></i> Upload
                            </a>
                            <button class="btn btn-sm btn-danger" onclick="confirmDeleteAlbum(<?php echo $album['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php elseif ($action === 'view' && $albumId): ?>
<!-- Album Media View -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4><?php echo htmlspecialchars($album['name']); ?></h4>
        <p class="text-muted"><?php echo htmlspecialchars($album['description']); ?></p>
    </div>
    <div>
        <a href="?action=upload&album_id=<?php echo $albumId; ?>" class="btn btn-success">
            <i class="fas fa-upload"></i> Upload Media
        </a>
        <a href="?action=list" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Albums
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row" id="mediaGrid">
            <?php foreach ($media as $item): ?>
            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-4">
                <div class="media-item">
                    <?php if ($item['media_type'] === 'image'): ?>
                        <img src="../<?php echo $item['file_path']; ?>" class="img-fluid rounded" 
                             onclick="viewMedia('<?php echo $item['file_path']; ?>', '<?php echo $item['title']; ?>')">
                    <?php else: ?>
                        <div class="video-thumbnail" onclick="viewMedia('<?php echo $item['file_path']; ?>', '<?php echo $item['title']; ?>')">
                            <i class="fas fa-play-circle fa-3x"></i>
                            <video class="img-fluid rounded" muted>
                                <source src="../<?php echo $item['file_path']; ?>" type="<?php echo $item['file_type']; ?>">
                            </video>
                        </div>
                    <?php endif; ?>
                    <div class="media-overlay">
                        <button class="btn btn-sm btn-danger" onclick="confirmDeleteMedia(<?php echo $item['id']; ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted d-block"><?php echo htmlspecialchars($item['title']); ?></small>
                        <small class="text-muted"><?php echo formatFileSize($item['file_size']); ?></small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($media)): ?>
        <div class="text-center py-5">
            <i class="fas fa-images fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No Media Found</h5>
            <p class="text-muted">This album is empty. Upload some photos or videos to get started.</p>
            <a href="?action=upload&album_id=<?php echo $albumId; ?>" class="btn btn-primary">
                <i class="fas fa-upload"></i> Upload Media
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'upload' && $albumId): ?>
<!-- Upload Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-upload text-primary"></i> Upload Media
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group mb-3">
                <label class="form-label">Select Files *</label>
                <input type="file" class="form-control" name="files[]" multiple accept="image/*,video/*" required>
                <small class="form-text text-muted">Supported formats: JPEG, PNG, GIF, MP4, AVI</small>
            </div>
            
            <div id="filePreview" class="mb-3"></div>
            
            <div class="d-flex justify-content-between">
                <a href="?action=view&album_id=<?php echo $albumId; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Album
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-upload"></i> Upload Files
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Add Album Modal -->
<div class="modal fade" id="addAlbumModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_album">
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

<!-- Media Viewer Modal -->
<div class="modal fade" id="mediaViewerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mediaTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div id="mediaContent"></div>
            </div>
        </div>
    </div>
</div>

<style>
.album-card {
    transition: transform 0.2s;
}

.album-card:hover {
    transform: translateY(-5px);
}

.album-thumbnail {
    height: 150px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
}

.media-item {
    position: relative;
    cursor: pointer;
}

.media-overlay {
    position: absolute;
    top: 5px;
    right: 5px;
    opacity: 0;
    transition: opacity 0.2s;
}

.media-item:hover .media-overlay {
    opacity: 1;
}

.video-thumbnail {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.video-thumbnail i {
    position: absolute;
    color: white;
    text-shadow: 0 0 10px rgba(0,0,0,0.5);
}

.stats-card.blue .stats-card-icon {
    background: #007cba;
}

.stats-card.red .stats-card-icon {
    background: #dc3545;
}
</style>

<?php
$inlineJS = "
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const albums = document.querySelectorAll('#albumsGrid .col-lg-3');
    albums.forEach(album => {
        const text = album.textContent.toLowerCase();
        album.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

document.getElementById('filterCategory')?.addEventListener('change', function() {
    const category = this.value;
    const albums = document.querySelectorAll('#albumsGrid .col-lg-3');
    albums.forEach(album => {
        if (!category || album.dataset.category === category) {
            album.style.display = '';
        } else {
            album.style.display = 'none';
        }
    });
});

function viewMedia(filePath, title) {
    const modal = new bootstrap.Modal(document.getElementById('mediaViewerModal'));
    document.getElementById('mediaTitle').textContent = title;
    
    const content = document.getElementById('mediaContent');
    const isVideo = filePath.includes('.mp4') || filePath.includes('.avi');
    
    if (isVideo) {
        content.innerHTML = '<video controls class=\"img-fluid\"><source src=\"../' + filePath + '\"></video>';
    } else {
        content.innerHTML = '<img src=\"../' + filePath + '\" class=\"img-fluid\">';
    }
    
    modal.show();
}

function confirmDeleteAlbum(id) {
    if (confirm('Are you sure you want to delete this album and all its media?')) {
        window.location.href = '?action=delete_album&album_id=' + id;
    }
}

function confirmDeleteMedia(id) {
    if (confirm('Are you sure you want to delete this media?')) {
        window.location.href = '?action=delete_media&id=' + id;
    }
}

// File upload preview
document.querySelector('input[name=\"files[]\"]')?.addEventListener('change', function() {
    const preview = document.getElementById('filePreview');
    preview.innerHTML = '';
    
    Array.from(this.files).forEach((file, index) => {
        const div = document.createElement('div');
        div.className = 'mb-2 p-2 border rounded';
        div.innerHTML = '<strong>' + file.name + '</strong> (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        preview.appendChild(div);
    });
});
";

require_once 'includes/footer.php';
?>
