<?php
// Include config first for database and session
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/functions.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'manage';
$albumId = $_GET['album_id'] ?? null;
$mediaId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle POST-based actions (form submissions) BEFORE header output
if ($_POST) {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add_album') {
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
                header('Location: gallery.php?tab=manage');
                exit;
            } else {
                $_SESSION['toast_message'] = 'Failed to create album';
                $_SESSION['toast_type'] = 'error';
                header('Location: gallery.php?tab=manage');
                exit;
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: gallery.php?tab=manage');
            exit;
        }
    } elseif ($postAction === 'add_public_item') {
        try {
            $mediaId = (int)($_POST['media_id'] ?? 0);
            if (!$mediaId) {
                throw new Exception('Please select a media item');
            }
            
            // Get media item
            $mediaItem = $db->fetchOne("SELECT * FROM gallery_media WHERE id = ?", [$mediaId]);
            if (!$mediaItem) {
                throw new Exception('Media item not found');
            }
            
            // Check if already exists in public gallery
            $existing = $db->fetchOne("SELECT * FROM gallery WHERE file_path = ?", [$mediaItem['file_path']]);
            if ($existing) {
                throw new Exception('This item is already in the public gallery');
            }
            
            // Get album info
            $album = $db->fetchOne("SELECT * FROM gallery_albums WHERE id = ?", [$mediaItem['album_id']]);
            
            // Add to public gallery
            $data = [
                'title' => sanitize($_POST['title'] ?? $mediaItem['title'] ?? 'Untitled'),
                'description' => sanitize($_POST['description'] ?? $mediaItem['description'] ?? ''),
                'file_path' => $mediaItem['file_path'],
                'file_type' => $mediaItem['file_type'],
                'category' => sanitize($_POST['category'] ?? $album['category'] ?? 'general'),
                'year' => sanitize($_POST['year'] ?? date('Y')),
                'event_date' => sanitize($_POST['event_date'] ?? date('Y-m-d')),
                'album_id' => $mediaItem['album_id'],
                'uploaded_by' => $_SESSION['user_id'],
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('gallery', $data)) {
                $_SESSION['toast_message'] = 'Item added to public gallery successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: gallery.php?tab=public');
                exit;
            } else {
                throw new Exception('Failed to add item to public gallery');
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: gallery.php?tab=public');
            exit;
        }
    } elseif ($postAction === 'update_public_item') {
        try {
            $itemId = (int)($_POST['item_id'] ?? 0);
            if (!$itemId) {
                throw new Exception('Invalid item ID');
            }
            
            $data = [
                'title' => sanitize($_POST['title'] ?? ''),
                'description' => sanitize($_POST['description'] ?? ''),
                'category' => sanitize($_POST['category'] ?? ''),
                'year' => sanitize($_POST['year'] ?? date('Y')),
                'event_date' => sanitize($_POST['event_date'] ?? date('Y-m-d')),
                'status' => sanitize($_POST['status'] ?? 'active')
            ];
            
            if ($db->update('gallery', $data, 'id = ?', [$itemId])) {
                $_SESSION['toast_message'] = 'Public gallery item updated successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: gallery.php?tab=public');
                exit;
            } else {
                throw new Exception('Failed to update item');
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: gallery.php?tab=public');
            exit;
        }
    }
}

// Handle GET-based actions (delete operations) BEFORE header output
if ($action === 'delete_media' && $mediaId) {
    try {
        $media = $db->fetchOne("SELECT * FROM gallery_media WHERE id = ?", [$mediaId]);
        if ($media) {
            // Delete file
            $filePath = '../../' . $media['file_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            if ($db->delete('gallery_media', 'id = ?', [$mediaId])) {
                $_SESSION['toast_message'] = 'Media deleted successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: gallery.php?tab=manage&action=view&album_id=' . $media['album_id']);
                exit;
            }
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: gallery.php?tab=manage');
        exit;
    }
} elseif ($action === 'delete_album' && $albumId) {
    try {
        // Delete all media in album first
        $mediaItems = $db->fetchAll("SELECT * FROM gallery_media WHERE album_id = ?", [$albumId]);
        foreach ($mediaItems as $media) {
            $filePath = '../../' . $media['file_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        
        $db->delete('gallery_media', 'album_id = ?', [$albumId]);
        if ($db->delete('gallery_albums', 'id = ?', [$albumId])) {
            $_SESSION['toast_message'] = 'Album and all media deleted successfully';
            $_SESSION['toast_type'] = 'success';
            header('Location: gallery.php?tab=manage');
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: gallery.php?tab=manage');
        exit;
    }
} elseif ($action === 'delete_public_item' && $mediaId) {
    try {
        $item = $db->fetchOne("SELECT * FROM gallery WHERE id = ?", [$mediaId]);
        if ($item) {
            if ($db->delete('gallery', 'id = ?', [$mediaId])) {
                $_SESSION['toast_message'] = 'Public gallery item deleted successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: gallery.php?tab=public');
                exit;
            }
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: gallery.php?tab=public');
        exit;
    }
}

$pageTitle = 'Gallery Management';
$pageSubtitle = 'Manage photos, videos, and media content';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Gallery', 'url' => 'gallery.php']
];
require_once '../includes/header.php';

// Handle form submissions (upload only - add_album is handled above)
if ($_POST) {
    try {
        $postAction = $_POST['action'] ?? '';
        
        if ($postAction === 'upload' && ($_POST['album_id'] ?? $albumId)) {
            $albumId = $_POST['album_id'] ?? $albumId;
            $uploadDir = '../../uploads/gallery/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            // Maximum file size: 50MB (50 * 1024 * 1024 bytes)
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
                        $errors[] = "$fileName: File size (" . formatFileSize($fileSize) . ") exceeds maximum allowed size of 50MB.";
                        continue;
                    }
                    
                    // Validate file type
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/avi', 'video/quicktime', 'video/x-msvideo'];
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'avi', 'mov'];
                    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    if (!in_array($fileType, $allowedTypes) && !in_array($extension, $allowedExtensions)) {
                        $errors[] = "Invalid file type for $fileName. Allowed types: Images (JPEG, PNG, GIF, WEBP) and Videos (MP4, AVI, MOV).";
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
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$albums = [];
$media = [];
$publicGalleryItems = [];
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
            header('Location: gallery.php?tab=manage');
            exit;
        }
        
        $media = $db->fetchAll("
            SELECT m.*, u.email as uploader_email
            FROM gallery_media m
            LEFT JOIN users u ON m.uploaded_by = u.id
            WHERE m.album_id = ?
            ORDER BY m.created_at DESC
        ", [$albumId]);
    } elseif ($action === 'get_album_media' && $albumId) {
        // AJAX endpoint to get media from album
        header('Content-Type: application/json');
        try {
            $media = $db->fetchAll("
                SELECT id, title, original_name, file_path, media_type
                FROM gallery_media
                WHERE album_id = ? AND status = 'active'
                ORDER BY created_at DESC
            ", [$albumId]);
            echo json_encode(['success' => true, 'media' => $media]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'public_gallery') {
        // Get public gallery items
        $publicGalleryItems = $db->fetchAll("
            SELECT g.*, u.first_name, u.last_name, ga.name as album_name
            FROM gallery g
            LEFT JOIN users u ON g.uploaded_by = u.id
            LEFT JOIN gallery_albums ga ON g.album_id = ga.id
            ORDER BY g.created_at DESC
        ");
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
        <?php
        $metricCards = [
            ['label' => 'Albums', 'value' => $stats['total_albums'], 'icon' => 'fas fa-folder'],
            ['label' => 'Total Media', 'value' => $stats['total_media'], 'icon' => 'fas fa-file'],
            ['label' => 'Images', 'value' => $stats['total_images'], 'icon' => 'fas fa-image'],
            ['label' => 'Videos', 'value' => $stats['total_videos'], 'icon' => 'fas fa-video']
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

<!-- Tab Navigation -->
<div class="card mb-4">
    <div class="card-body p-0">
        <ul class="nav nav-tabs" id="galleryTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link <?php echo $tab === 'manage' ? 'active' : ''; ?>" 
                   id="manage-tab" href="gallery.php?tab=manage" role="tab">
                    <i class="fas fa-cog"></i> Manage Gallery
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?php echo $tab === 'public' ? 'active' : ''; ?>" 
                   id="public-tab" href="gallery.php?tab=public" role="tab">
                    <i class="fas fa-eye"></i> Public Gallery
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Tab Content -->
<div class="tab-content" id="galleryTabContent">
    <!-- Manage Gallery Tab -->
    <div class="tab-pane fade <?php echo $tab === 'manage' ? 'show active' : ''; ?>" 
         id="manage" role="tabpanel" aria-labelledby="manage-tab">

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
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-outline-secondary" id="viewGrid" onclick="switchView('grid')" title="Grid View">
                    <i class="fas fa-th"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="viewTable" onclick="switchView('table')" title="Table View">
                    <i class="fas fa-table"></i>
                </button>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAlbumModal">
                <i class="fas fa-plus"></i> Add Album
            </button>
        </div>
    </div>
    <div class="card-body">
        <!-- Grid View -->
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
                            <a href="?tab=manage&action=view&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-primary">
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
        
        <!-- Table View -->
        <div class="table-responsive" id="albumsTable" style="display: none;">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Album</th>
                        <th>Category</th>
                        <th>Media Count</th>
                        <th>Created By</th>
                        <th>Created Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($albums as $album): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border-radius: 8px;">
                                    <i class="fas fa-folder fa-2x text-muted"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($album['name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr($album['description'] ?? '', 0, 80)); ?>...</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo ucfirst($album['category']); ?></span>
                        </td>
                        <td>
                            <span class="text-muted">
                                <i class="fas fa-images"></i> <?php echo $album['media_count']; ?> items
                            </span>
                        </td>
                        <td>
                            <small class="text-muted"><?php echo htmlspecialchars($album['creator_email'] ?? 'N/A'); ?></small>
                        </td>
                        <td>
                            <small class="text-muted"><?php echo date('M j, Y', strtotime($album['created_at'])); ?></small>
                        </td>
                        <td class="text-end">
                            <div class="btn-group">
                                <a href="?action=view&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-outline-primary" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?action=upload&album_id=<?php echo $album['id']; ?>" class="btn btn-sm btn-outline-success" title="Upload">
                                    <i class="fas fa-upload"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteAlbum(<?php echo $album['id']; ?>)" title="Delete">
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
                        <img src="../../<?php echo $item['file_path']; ?>" class="img-fluid rounded" 
                             onclick="viewMedia('<?php echo $item['file_path']; ?>', '<?php echo $item['title']; ?>')">
                    <?php else: ?>
                        <div class="video-thumbnail" onclick="viewMedia('<?php echo $item['file_path']; ?>', '<?php echo $item['title']; ?>')">
                            <i class="fas fa-play-circle fa-3x"></i>
                            <video class="img-fluid rounded" muted>
                                <source src="../../<?php echo $item['file_path']; ?>" type="<?php echo $item['file_type']; ?>">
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
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="album_id" value="<?php echo $albumId; ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="52428800">
            
            <div class="form-group mb-3">
                <label class="form-label">Select Files *</label>
                <input type="file" class="form-control" name="files[]" id="fileInput" multiple accept="image/*,video/*" required>
                <small class="form-text text-muted">Supported formats: JPEG, PNG, GIF, WEBP, MP4, AVI, MOV (Max: 50MB per file)</small>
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

    </div> <!-- End Manage Gallery Tab -->
    
    <!-- Public Gallery Tab -->
    <div class="tab-pane fade <?php echo $tab === 'public' ? 'show active' : ''; ?>" 
         id="public" role="tabpanel" aria-labelledby="public-tab">

<?php if ($action === 'public_gallery' || $action === 'list'): ?>
<!-- Public Gallery Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-eye text-primary"></i> Public Gallery Management
        </h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPublicItemModal">
            <i class="fas fa-plus"></i> Add from Album
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="publicGalleryTable">
                <thead>
                    <tr>
                        <th>Thumbnail</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Year</th>
                        <th>Event Date</th>
                        <th>Album</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($publicGalleryItems)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="fas fa-images fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No items in public gallery yet.</p>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPublicItemModal">
                                <i class="fas fa-plus"></i> Add from Album
                            </button>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($publicGalleryItems as $item): ?>
                        <tr>
                            <td>
                                <?php if (strpos($item['file_type'], 'image') !== false): ?>
                                    <img src="../../<?php echo $item['file_path']; ?>" 
                                         class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center" 
                                         style="width: 60px; height: 60px;">
                                        <i class="fas fa-video"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($item['title'] ?? 'Untitled'); ?></td>
                            <td>
                                <span class="badge badge-info"><?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($item['year'] ?? date('Y')); ?></td>
                            <td><?php echo $item['event_date'] ? date('M j, Y', strtotime($item['event_date'])) : 'N/A'; ?></td>
                            <td><?php echo htmlspecialchars($item['album_name'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $item['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($item['status']); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-primary" 
                                        onclick="editPublicItem(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" 
                                        onclick="confirmDeletePublicItem(<?php echo $item['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

    </div> <!-- End Public Gallery Tab -->
</div> <!-- End Tab Content -->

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

.btn-group .btn.active {
    background: linear-gradient(135deg, #ffc107, #ffb300);
    color: #212529;
    border-color: #ffc107;
}

#albumsTable .table th {
    background: #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
    border-bottom: 2px solid #dee2e6;
}

#albumsTable .table tbody tr:hover {
    background: #f8f9fa;
}
</style>

<?php
$inlineJS = "
// View switcher
function switchView(view) {
    const gridView = document.getElementById('albumsGrid');
    const tableView = document.getElementById('albumsTable');
    const gridBtn = document.getElementById('viewGrid');
    const tableBtn = document.getElementById('viewTable');
    
    if (view === 'table') {
        gridView.style.display = 'none';
        tableView.style.display = 'block';
        gridBtn.classList.remove('active');
        tableBtn.classList.add('active');
        localStorage.setItem('galleryView', 'table');
    } else {
        gridView.style.display = 'block';
        tableView.style.display = 'none';
        gridBtn.classList.add('active');
        tableBtn.classList.remove('active');
        localStorage.setItem('galleryView', 'grid');
    }
}

// Load saved view preference
document.addEventListener('DOMContentLoaded', function() {
    const savedView = localStorage.getItem('galleryView') || 'grid';
    // Set initial button states
    const gridBtn = document.getElementById('viewGrid');
    const tableBtn = document.getElementById('viewTable');
    if (savedView === 'table') {
        gridBtn.classList.remove('active');
        tableBtn.classList.add('active');
    } else {
        gridBtn.classList.add('active');
        tableBtn.classList.remove('active');
    }
    switchView(savedView);
});

document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const currentView = localStorage.getItem('galleryView') || 'grid';
    
    if (currentView === 'table') {
        // Search in table
        const rows = document.querySelectorAll('#albumsTable tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    } else {
        // Search in grid
        const albums = document.querySelectorAll('#albumsGrid .col-lg-3');
        albums.forEach(album => {
            const text = album.textContent.toLowerCase();
            album.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    }
});

document.getElementById('filterCategory')?.addEventListener('change', function() {
    const category = this.value;
    const currentView = localStorage.getItem('galleryView') || 'grid';
    
    if (currentView === 'table') {
        // Filter in table
        const rows = document.querySelectorAll('#albumsTable tbody tr');
        rows.forEach(row => {
            const rowCategory = row.querySelector('.badge')?.textContent.toLowerCase() || '';
            if (!category || rowCategory.includes(category.toLowerCase())) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    } else {
        // Filter in grid
        const albums = document.querySelectorAll('#albumsGrid .col-lg-3');
        albums.forEach(album => {
            if (!category || album.dataset.category === category) {
                album.style.display = '';
            } else {
                album.style.display = 'none';
            }
        });
    }
});

function viewMedia(filePath, title) {
    const modal = new bootstrap.Modal(document.getElementById('mediaViewerModal'));
    document.getElementById('mediaTitle').textContent = title;
    
    const content = document.getElementById('mediaContent');
    const isVideo = filePath.includes('.mp4') || filePath.includes('.avi');
    
    if (isVideo) {
        content.innerHTML = '<video controls class=\"img-fluid\"><source src=\"../../' + filePath + '\"></video>';
    } else {
        content.innerHTML = '<img src=\"../../' + filePath + '\" class=\"img-fluid\">';
    }
    
    modal.show();
}

function confirmDeleteAlbum(id) {
    if (confirm('Are you sure you want to delete this album and all its media?')) {
        window.location.href = '?tab=manage&action=delete_album&album_id=' + id;
    }
}

// Load media from selected album
function loadAlbumMedia(albumId) {
    const mediaSelect = document.getElementById('selectMedia');
    mediaSelect.innerHTML = '<option value=\"\">Loading...</option>';
    mediaSelect.disabled = true;
    
    if (!albumId) {
        mediaSelect.innerHTML = '<option value=\"\">Select an album first</option>';
        return;
    }
    
    fetch('gallery.php?action=get_album_media&album_id=' + albumId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.media) {
                mediaSelect.innerHTML = '<option value=\"\">Select Media</option>';
                data.media.forEach(media => {
                    const option = document.createElement('option');
                    option.value = media.id;
                    option.textContent = media.title || media.original_name || 'Untitled';
                    mediaSelect.appendChild(option);
                });
                mediaSelect.disabled = false;
            } else {
                mediaSelect.innerHTML = '<option value=\"\">No media found in this album</option>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mediaSelect.innerHTML = '<option value=\"\">Error loading media</option>';
        });
}

// Edit public gallery item
function editPublicItem(item) {
    document.getElementById('edit_item_id').value = item.id;
    document.getElementById('edit_title').value = item.title || '';
    document.getElementById('edit_description').value = item.description || '';
    document.getElementById('edit_category').value = item.category || 'general';
    document.getElementById('edit_year').value = item.year || new Date().getFullYear();
    document.getElementById('edit_event_date').value = item.event_date || '';
    document.getElementById('edit_status').value = item.status || 'active';
    
    const modal = new bootstrap.Modal(document.getElementById('editPublicItemModal'));
    modal.show();
}

// Confirm delete public gallery item
function confirmDeletePublicItem(id) {
    if (confirm('Are you sure you want to delete this item from the public gallery?')) {
        window.location.href = '?tab=public&action=delete_public_item&id=' + id;
    }
}

function confirmDeleteMedia(id) {
    if (confirm('Are you sure you want to delete this media?')) {
        window.location.href = '?tab=manage&action=delete_media&id=' + id;
    }
}

// File upload preview and validation
const fileInput = document.getElementById('fileInput');
const uploadForm = document.getElementById('uploadForm');
const submitBtn = uploadForm ? uploadForm.querySelector('button[type=\"submit\"]') : null;

if (fileInput) {
    const maxFileSize = 50 * 1024 * 1024; // 50MB
    
    fileInput.addEventListener('change', function() {
        const preview = document.getElementById('filePreview');
        if (!preview) return;
        
        preview.innerHTML = '';
        const errors = [];
        
        Array.from(this.files).forEach((file, index) => {
            const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
            const div = document.createElement('div');
            div.className = 'mb-2 p-2 border rounded';
            
            // Check file size
            if (file.size > maxFileSize) {
                div.className += ' border-danger';
                div.innerHTML = '<strong class=\"text-danger\">' + file.name + '</strong> (' + fileSizeMB + ' MB) - <span class=\"text-danger\">File too large (max 50MB)</span>';
                errors.push(file.name);
            } else {
                div.innerHTML = '<strong>' + file.name + '</strong> (' + fileSizeMB + ' MB)';
            }
            
            preview.appendChild(div);
        });
        
        // Disable submit if there are errors
        if (submitBtn) {
            if (errors.length > 0) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class=\"fas fa-exclamation-triangle\"></i> Fix Errors First';
                submitBtn.className = 'btn btn-danger';
            } else {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class=\"fas fa-upload\"></i> Upload Files';
                submitBtn.className = 'btn btn-success';
            }
        }
    });
    
    // Validate on form submit
    if (uploadForm) {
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
                alert('Some files are too large (max 50MB per file):\\n' + errorFiles.join('\\n'));
                return false;
            }
        });
    }
}
";

require_once '../includes/footer.php';
?>
