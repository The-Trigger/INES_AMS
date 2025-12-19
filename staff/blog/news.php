<?php
// Include config first for database and session
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$itemId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle POST-based actions (form submissions) BEFORE header output
if ($_POST) {
    $postAction = $_POST['action'] ?? $action;
    $postItemId = $_POST['id'] ?? $itemId;
    
    if ($postAction === 'edit' && $postItemId) {
        $itemId = $postItemId;
        try {
            $title = sanitize($_POST['title'] ?? '');
            $content = $_POST['content'] ?? '';
            $excerpt = sanitize($_POST['excerpt'] ?? '');
            $category = sanitize($_POST['category'] ?? 'general');
            $status = sanitize($_POST['status'] ?? 'draft');
            $featured = isset($_POST['featured']) ? 1 : 0;
            
            $newsData = [
                'title' => $title,
                'content' => $content,
                'excerpt' => $excerpt,
                'category' => $category,
                'status' => $status,
                'featured' => $featured,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Update published_at if status changed to published
            $existing = $db->fetchRow("SELECT status FROM news WHERE id = ?", [$itemId]);
            if ($existing && $existing['status'] !== 'published' && $status === 'published') {
                $newsData['published_at'] = date('Y-m-d H:i:s');
            }
            
            // Handle featured image upload
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
                $uploadDir = __DIR__ . '/../../uploads/news/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                
                $extension = pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION);
                $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
                if ($safeExtension) {
                    $filename = 'news_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                    $targetPath = $uploadDir . $filename;
                    if (@move_uploaded_file($_FILES['featured_image']['tmp_name'], $targetPath)) {
                        $newsData['featured_image'] = 'uploads/news/' . $filename;
                    }
                }
            }
            
            if ($db->update('news', $newsData, 'id = ?', [$itemId])) {
                $_SESSION['toast_message'] = 'News article updated successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: news.php');
                exit;
            } else {
                $_SESSION['toast_message'] = 'Failed to update news article';
                $_SESSION['toast_type'] = 'error';
                header('Location: news.php?action=edit&id=' . $itemId);
                exit;
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: news.php?action=edit&id=' . $itemId);
            exit;
        }
    } elseif ($postAction === 'add') {
        try {
            $title = sanitize($_POST['title'] ?? '');
            $slug = generateSlug($title) . '-' . substr(md5(uniqid('', true)), 0, 6);
            $content = $_POST['content'] ?? '';
            $excerpt = sanitize($_POST['excerpt'] ?? '');
            $category = sanitize($_POST['category'] ?? 'general');
            $status = sanitize($_POST['status'] ?? 'draft');
            $featured = isset($_POST['featured']) ? 1 : 0;
            
            $newsData = [
                'title' => $title,
                'slug' => $slug,
                'content' => $content,
                'excerpt' => $excerpt,
                'category' => $category,
                'status' => $status,
                'featured' => $featured,
                'author_id' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($status === 'published') {
                $newsData['published_at'] = date('Y-m-d H:i:s');
            }
            
            // Handle featured image upload
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
                $uploadDir = __DIR__ . '/../../uploads/news/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                
                $extension = pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION);
                $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
                if ($safeExtension) {
                    $filename = 'news_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                    $targetPath = $uploadDir . $filename;
                    if (@move_uploaded_file($_FILES['featured_image']['tmp_name'], $targetPath)) {
                        $newsData['featured_image'] = 'uploads/news/' . $filename;
                    }
                }
            }
            
            if ($db->insert('news', $newsData)) {
                $_SESSION['toast_message'] = 'News article created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: news.php');
                exit;
            } else {
                $_SESSION['toast_message'] = 'Failed to create news article';
                $_SESSION['toast_type'] = 'error';
                header('Location: news.php?action=add');
                exit;
                    }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: news.php?action=add');
                exit;
            }
    } elseif ($postAction === 'delete' && $itemId) {
        try {
            if ($db->delete('news', 'id = ?', [$itemId])) {
                $_SESSION['toast_message'] = 'News article deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete news article';
                $_SESSION['toast_type'] = 'error';
            }
            header('Location: news.php');
            exit;
    } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
            header('Location: news.php');
            exit;
        }
    }
}

$pageTitle = 'News & Announcements';
$pageSubtitle = 'Manage news articles and announcements';

require_once '../includes/header.php';


// Get news articles
$news = [];
$stats = [];
$item = null;

try {
    if ($action === 'list') {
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
    } elseif ($action === 'edit' && $itemId) {
        $item = $db->fetchRow("SELECT * FROM news WHERE id = ?", [$itemId]);
        if (!$item) {
            header('Location: news.php');
            exit;
        }
    }
} catch (Exception $e) {
    $stats = ['total' => 0, 'published' => 0, 'draft' => 0, 'featured' => 0];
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
    ['label' => 'Total Articles', 'value' => $stats['total'], 'icon' => 'fas fa-newspaper'],
    ['label' => 'Published', 'value' => $stats['published'], 'icon' => 'fas fa-check-circle'],
    ['label' => 'Drafts', 'value' => $stats['draft'], 'icon' => 'fas fa-edit'],
    ['label' => 'Featured', 'value' => $stats['featured'], 'icon' => 'fas fa-star']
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

<!-- News List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-newspaper"></i> News & Announcements
        </h5>
        <a href="?action=add" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Create Article
        </a>
    </div>
    <div class="card-body">
        <?php if (empty($news)): ?>
            <div class="empty-state">
                <i class="fas fa-newspaper"></i>
                <p>No news articles found. Create your first article to get started.</p>
                <a href="?action=add" class="btn btn-primary">Create First Article</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news as $article): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($article['featured_image']): ?>
                                        <img src="../../<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                             class="rounded me-3" width="60" height="40" style="object-fit: cover;"
                                             onerror="this.src='../../assets/img/default-news.jpg'">
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($article['title']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars(substr($article['excerpt'] ?? '', 0, 100)); ?>...</small>
                                        <?php if ($article['featured'] ?? 0): ?>
                                            <span class="badge bg-warning ms-2">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($article['first_name'] . ' ' . $article['last_name']); ?></td>
                            <td><span class="badge bg-info"><?php echo ucfirst($article['category']); ?></span></td>
                            <td>
                                <span class="badge bg-<?php echo $article['status'] === 'published' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($article['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($article['created_at'])); ?></td>
                            <td class="text-end actions-cell">
                                <div class="action-pill-group">
                                    <button type="button" class="action-pill action-pill-view" title="View"
                                            onclick="viewNews(<?php echo $article['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-edit" title="Edit"
                                            onclick="location.href='news.php?action=edit&id=<?php echo $article['id']; ?>'">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="action-pill action-pill-delete" title="Delete"
                                            onclick="if(confirm('Are you sure you want to delete this article?')) { location.href='news.php?action=delete&id=<?php echo $article['id']; ?>'; }">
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
<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?>"></i>
            <?php echo $action === 'add' ? 'Create' : 'Edit'; ?> News Article
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <?php if ($action === 'edit' && $itemId): ?>
                <input type="hidden" name="id" value="<?php echo $itemId; ?>">
            <?php endif; ?>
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
                        <div class="form-control" id="contentEditor" contenteditable="true" style="min-height: 400px; padding: 10px; overflow: auto;"><?php echo isset($item['content']) ? $item['content'] : ''; ?></div>
                        <!-- Hidden textarea to store content for form submission -->
                        <textarea id="content" name="content" style="display: none;" required><?php echo htmlspecialchars($item['content'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="form-group mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="draft" <?php echo ($item['status'] ?? 'draft') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo ($item['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="archived" <?php echo ($item['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-control" id="category" name="category">
                            <option value="general" <?php echo ($item['category'] ?? 'general') === 'general' ? 'selected' : ''; ?>>General</option>
                            <option value="academic" <?php echo ($item['category'] ?? '') === 'academic' ? 'selected' : ''; ?>>Academic</option>
                            <option value="events" <?php echo ($item['category'] ?? '') === 'events' ? 'selected' : ''; ?>>Events</option>
                            <option value="announcements" <?php echo ($item['category'] ?? '') === 'announcements' ? 'selected' : ''; ?>>Announcements</option>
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
                                <img src="../../<?php echo htmlspecialchars($item['featured_image']); ?>" class="img-thumbnail" width="150"
                                     onerror="this.src='../../assets/img/default-news.jpg'">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="news.php" class="btn btn-secondary">Back to List</a>
                <button type="submit" class="btn btn-primary" onclick="syncEditorContent(); return true;">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Article' : 'Update Article'; ?>
                </button>
            </div>
        </form>
        
        <script>
        // Rich text editor functions
        function formatText(command, value = null) {
            document.execCommand(command, false, value);
            document.getElementById('contentEditor').focus();
        }

        function insertList(ordered) {
            const command = ordered ? 'insertOrderedList' : 'insertUnorderedList';
            document.execCommand(command, false, null);
            document.getElementById('contentEditor').focus();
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
            document.getElementById('contentEditor').focus();
        }

        function changeFontFamily(font) {
            document.execCommand('fontName', false, font);
            document.getElementById('contentEditor').focus();
        }

        function insertLink() {
            const url = prompt('Enter URL:');
            if (url) {
                document.execCommand('createLink', false, url);
                document.getElementById('contentEditor').focus();
            }
        }

        function insertImage() {
            const url = prompt('Enter image URL:');
            if (url) {
                document.execCommand('insertImage', false, url);
                document.getElementById('contentEditor').focus();
            }
        }

        function insertHR() {
            document.execCommand('insertHorizontalRule', false, null);
            document.getElementById('contentEditor').focus();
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
            document.getElementById('contentEditor').focus();
        }

        function clearFormatting() {
            document.execCommand('removeFormat', false, null);
            document.getElementById('contentEditor').focus();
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
            document.getElementById('contentEditor').focus();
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
            document.getElementById('contentEditor').focus();
        }

        // Sync contenteditable div content to hidden textarea before form submission
        function syncEditorContent() {
            const editor = document.getElementById('contentEditor');
            const textarea = document.getElementById('content');
            if (editor && textarea) {
                textarea.value = editor.innerHTML;
            }
        }

        // Initialize editor
        document.addEventListener('DOMContentLoaded', function() {
            const editor = document.getElementById('contentEditor');
            if (editor) {
                editor.style.minHeight = '400px';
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

<!-- View News Modal -->
<div class="modal fade" id="viewNewsModal" tabindex="-1" aria-labelledby="viewNewsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewNewsModalLabel">
                    <i class="fas fa-newspaper"></i> News Article Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="newsModalContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modalEditNewsLink" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Article
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// Convert news to JSON for JavaScript (only if we have news data)
if ($action === 'list' && !empty($news)) {
    $newsJson = json_encode($news);

    $inlineJS = "
(function() {
    const newsData = " . $newsJson . ";
    const newsById = {};
    newsData.forEach(article => {
        newsById[article.id] = article;
    });

    window.viewNews = function(articleId) {
    const article = newsById[articleId];
    if (!article) {
        console.warn('Article not found', articleId);
        return;
    }

    const modalEl = document.getElementById('viewNewsModal');
    const contentEl = document.getElementById('newsModalContent');
    const editLink = document.getElementById('modalEditNewsLink');
    
    if (!modalEl || !contentEl) return;

    // Format date
    const createdDate = new Date(article.created_at);
    const dateStr = createdDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    const timeStr = createdDate.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });

    // Build modal content
    let imageHtml = '';
    if (article.featured_image) {
        imageHtml = `<img src=\"../../\${article.featured_image}\" class=\"img-fluid rounded mb-3\" alt=\"Featured Image\" onerror=\"this.src='../../assets/img/default-news.jpg'\">`;
    }

    contentEl.innerHTML = `
        <div class=\"row g-3\">
            <div class=\"col-12\">
                <h4 class=\"mb-3\">\${article.title || 'N/A'}</h4>
                <div class=\"mb-3\">
                    <span class=\"badge bg-\${article.status === 'published' ? 'success' : 'warning'}\">\${article.status ? article.status.charAt(0).toUpperCase() + article.status.slice(1) : 'N/A'}</span>
                    <span class=\"badge bg-info ms-2\">\${article.category ? article.category.charAt(0).toUpperCase() + article.category.slice(1) : 'N/A'}</span>
                    \${article.featured ? '<span class=\"badge bg-warning ms-2\">Featured</span>' : ''}
                </div>
                \${imageHtml}
            </div>
            <div class=\"col-12\">
                <h6 class=\"text-secondary\">Excerpt</h6>
                <p class=\"text-muted\">\${article.excerpt || 'No excerpt provided.'}</p>
            </div>
            <div class=\"col-12\">
                <h6 class=\"text-secondary\">Content</h6>
                <div class=\"border rounded p-3\" style=\"max-height: 400px; overflow-y: auto;\">
                    \${article.content || 'No content provided.'}
                </div>
            </div>
            <div class=\"col-md-6\">
                <h6 class=\"text-secondary\">Author</h6>
                <p>\${article.first_name || ''} \${article.last_name || ''}</p>
            </div>
            <div class=\"col-md-6\">
                <h6 class=\"text-secondary\">Published Date</h6>
                <p>\${dateStr} at \${timeStr}</p>
            </div>
        </div>
    `;

    if (editLink) {
        editLink.href = 'news.php?action=edit&id=' + articleId;
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
    }
    };
})();
";

    if (isset($inlineJS)) {
        echo '<script>' . $inlineJS . '</script>';
    }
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
