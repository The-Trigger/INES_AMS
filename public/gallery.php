<?php
define('PUBLIC_ACCESS', true);
$pageTitle = 'Gallery';
$pageDescription = 'Photo and video gallery of events and activities';

require_once 'includes/header.php';

// Get filters
$yearFilter = $_GET['year'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$typeFilter = $_GET['type'] ?? '';

// Get available years
$years = $db->fetchAll("
    SELECT DISTINCT year 
    FROM gallery 
    WHERE status = 'active' 
    ORDER BY year DESC
");

// Get available categories
$categories = $db->fetchAll("
    SELECT DISTINCT category 
    FROM gallery 
    WHERE status = 'active' AND category IS NOT NULL AND category != ''
    ORDER BY category
");

// Build query conditions
$whereConditions = ["g.status = 'active'"];
$params = [];

if (!empty($yearFilter)) {
    $whereConditions[] = 'g.year = ?';
    $params[] = $yearFilter;
}

if (!empty($categoryFilter)) {
    $whereConditions[] = 'g.category = ?';
    $params[] = $categoryFilter;
}

if (!empty($typeFilter)) {
    $whereConditions[] = 'g.file_type = ?';
    $params[] = $typeFilter;
}

$whereClause = implode(' AND ', $whereConditions);

// Get gallery items with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 24;
$offset = ($page - 1) * $perPage;

$totalItems = $db->fetchRow("
    SELECT COUNT(*) as total 
    FROM gallery g
    WHERE {$whereClause}
", $params)['total'];

$totalPages = ceil($totalItems / $perPage);

$galleryItems = $db->fetchAll("
    SELECT g.*, u.first_name, u.last_name
    FROM gallery g
    LEFT JOIN users u ON g.uploaded_by = u.id
    WHERE {$whereClause}
    ORDER BY g.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
", $params);

$pageTitle = 'Gallery - ' . ($settings['school_name'] ?? 'INES AMS');

// Add additional CSS for gallery-specific styles
$additionalCSS = [];
?>

<style>
        .gallery-hero {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            color: var(--white);
            padding: 3rem 0;
            text-align: center;
        }
        
        .gallery-filters {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 2rem 0;
        }
        
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-gray);
        }
        
        .filter-group select {
            padding: 0.75rem;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            background: var(--white);
            transition: var(--transition);
        }
        
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary-green);
        }
        
        .filter-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        .gallery-stats {
            text-align: center;
            margin: 2rem 0;
            color: var(--medium-gray);
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        
        .gallery-item {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
        }
        
        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .gallery-media {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: var(--light-gray);
        }
        
        .gallery-media img,
        .gallery-media video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .gallery-item:hover .gallery-media img,
        .gallery-item:hover .gallery-media video {
            transform: scale(1.05);
        }
        
        .media-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: var(--transition);
        }
        
        .gallery-item:hover .media-overlay {
            opacity: 1;
        }
        
        .media-play-btn {
            color: var(--white);
            font-size: 3rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        
        .media-type-badge {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: rgba(0,0,0,0.7);
            color: var(--white);
            padding: 0.25rem 0.5rem;
            border-radius: var(--border-radius);
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .gallery-info {
            padding: 1.5rem;
        }
        
        .gallery-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }
        
        .gallery-event {
            color: var(--primary-green);
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .gallery-description {
            color: var(--medium-gray);
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .gallery-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.75rem;
            color: var(--medium-gray);
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .gallery-date {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .gallery-author {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        /* Lightbox Styles */
        .lightbox {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 1000;
            overflow: hidden;
        }
        
        .lightbox-content {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .lightbox-media {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }
        
        .lightbox-close {
            position: absolute;
            top: 2rem;
            right: 2rem;
            color: var(--white);
            font-size: 2rem;
            cursor: pointer;
            z-index: 1001;
            background: rgba(0,0,0,0.5);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .lightbox-close:hover {
            background: rgba(0,0,0,0.8);
        }
        
        .lightbox-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            color: var(--white);
            font-size: 2rem;
            cursor: pointer;
            background: rgba(0,0,0,0.5);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            z-index: 1001;
        }
        
        .lightbox-nav:hover {
            background: rgba(0,0,0,0.8);
        }
        
        .lightbox-prev {
            left: 2rem;
        }
        
        .lightbox-next {
            right: 2rem;
        }
        
        .lightbox-info {
            position: absolute;
            bottom: 2rem;
            left: 2rem;
            right: 2rem;
            background: rgba(0,0,0,0.7);
            color: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            z-index: 1001;
        }
        
        .lightbox-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .lightbox-description {
            margin-bottom: 0.5rem;
            line-height: 1.5;
        }
        
        .lightbox-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            opacity: 0.8;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin: 3rem 0;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            text-decoration: none;
            color: var(--dark-gray);
            transition: var(--transition);
        }
        
        .pagination a:hover {
            background: var(--primary-green);
            color: var(--white);
            border-color: var(--primary-green);
        }
        
        .pagination .current {
            background: var(--primary-green);
            color: var(--white);
            border-color: var(--primary-green);
        }
        
        .loading-placeholder {
            width: 100%;
            height: 200px;
            background: linear-gradient(90deg, var(--light-gray) 25%, rgba(255,255,255,0.5) 50%, var(--light-gray) 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }
        
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        @media (max-width: 768px) {
            .filter-row {
                grid-template-columns: 1fr;
            }
            
            .filter-actions {
                flex-direction: column;
            }
            
            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 1rem;
            }
            
            .lightbox-close,
            .lightbox-nav {
                width: 40px;
                height: 40px;
                font-size: 1.5rem;
            }
            
            .lightbox-close {
                top: 1rem;
                right: 1rem;
            }
            
            .lightbox-prev {
                left: 1rem;
            }
            
            .lightbox-next {
                right: 1rem;
            }
            
            .lightbox-info {
                bottom: 1rem;
                left: 1rem;
                right: 1rem;
                padding: 1rem;
            }
            
            .lightbox-title {
                font-size: 1.1rem;
            }
            
            .lightbox-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>

    <!-- Hero Section -->
    <section class="gallery-hero">
        <div class="container">
            <h1>Photo & Video Gallery</h1>
            <p>Explore memories and moments from our events and activities</p>
        </div>
    </section>
    
    <main class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
        
        <!-- Filters -->
        <div class="gallery-filters">
            <form method="GET" class="filter-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="year">Year</label>
                        <select name="year" id="year">
                            <option value="">All Years</option>
                            <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year['year']; ?>" 
                                        <?php echo $yearFilter == $year['year'] ? 'selected' : ''; ?>>
                                    <?php echo $year['year']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="category">Category</label>
                        <select name="category" id="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category['category']); ?>" 
                                        <?php echo $categoryFilter === $category['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="type">Media Type</label>
                        <select name="type" id="type">
                            <option value="">All Types</option>
                            <option value="image" <?php echo $typeFilter === 'image' ? 'selected' : ''; ?>>Photos</option>
                            <option value="video" <?php echo $typeFilter === 'video' ? 'selected' : ''; ?>>Videos</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Apply Filters
                    </button>
                    <a href="gallery.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Clear Filters
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Gallery Stats -->
        <div class="gallery-stats">
            <p>Showing <?php echo count($galleryItems); ?> of <?php echo $totalItems; ?> items</p>
        </div>
        
        <!-- Gallery Grid -->
        <?php if (!empty($galleryItems)): ?>
            <div class="gallery-grid" id="galleryGrid">
                <?php foreach ($galleryItems as $index => $item): ?>
                    <div class="gallery-item" onclick="openLightbox(<?php echo $index; ?>)" data-item='<?php echo json_encode($item); ?>'>
                        <div class="gallery-media">
                            <?php if ($item['file_type'] === 'image'): ?>
                                <img src="../<?php echo htmlspecialchars($item['file_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <video preload="metadata">
                                    <source src="../<?php echo htmlspecialchars($item['file_path']); ?>" type="video/mp4">
                                </video>
                                <div class="media-overlay">
                                    <i class="fas fa-play-circle media-play-btn"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="media-type-badge">
                                <?php echo $item['file_type'] === 'image' ? 'Photo' : 'Video'; ?>
                            </div>
                        </div>
                        
                        <div class="gallery-info">
                            <h3 class="gallery-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                            
                            <?php if ($item['category']): ?>
                                <div class="gallery-event"><?php echo htmlspecialchars($item['category']); ?></div>
                            <?php endif; ?>
                            
                            <?php if ($item['description']): ?>
                                <p class="gallery-description"><?php echo htmlspecialchars($item['description']); ?></p>
                            <?php endif; ?>
                            
                            <div class="gallery-meta">
                                <div class="gallery-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                                </div>
                                
                                <?php if ($item['first_name']): ?>
                                    <div class="gallery-author">
                                        <i class="fas fa-user"></i>
                                        <span><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&year=<?php echo urlencode($yearFilter); ?>&category=<?php echo urlencode($categoryFilter); ?>&type=<?php echo urlencode($typeFilter); ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&year=<?php echo urlencode($yearFilter); ?>&category=<?php echo urlencode($categoryFilter); ?>&type=<?php echo urlencode($typeFilter); ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&year=<?php echo urlencode($yearFilter); ?>&category=<?php echo urlencode($categoryFilter); ?>&type=<?php echo urlencode($typeFilter); ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="text-center" style="padding: 3rem;">
                <i class="fas fa-images fa-3x" style="color: var(--border-color); margin-bottom: 1rem;"></i>
                <h3>No Media Found</h3>
                <p style="color: var(--medium-gray);">
                    <?php if ($yearFilter || $categoryFilter || $typeFilter): ?>
                        No media matches your current filters. Try adjusting your search criteria.
                    <?php else: ?>
                        No photos or videos have been uploaded yet.
                    <?php endif; ?>
                </p>
                <?php if ($yearFilter || $categoryFilter || $typeFilter): ?>
                    <a href="gallery.php" class="btn btn-primary">View All Media</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <!-- Lightbox -->
    <div class="lightbox" id="lightbox">
        <div class="lightbox-content">
            <div class="lightbox-close" onclick="closeLightbox()">
                <i class="fas fa-times"></i>
            </div>
            
            <div class="lightbox-nav lightbox-prev" onclick="previousMedia()">
                <i class="fas fa-chevron-left"></i>
            </div>
            
            <div class="lightbox-nav lightbox-next" onclick="nextMedia()">
                <i class="fas fa-chevron-right"></i>
            </div>
            
            <div id="lightboxMedia"></div>
            
            <div class="lightbox-info" id="lightboxInfo">
                <div class="lightbox-title" id="lightboxTitle"></div>
                <div class="lightbox-description" id="lightboxDescription"></div>
                <div class="lightbox-meta">
                    <div id="lightboxEvent"></div>
                    <div id="lightboxDate"></div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let currentMediaIndex = 0;
        let galleryData = [];
        
        // Initialize gallery data
        document.addEventListener('DOMContentLoaded', function() {
            const galleryItems = document.querySelectorAll('.gallery-item');
            galleryData = Array.from(galleryItems).map(item => JSON.parse(item.dataset.item));
            
            // Lazy load images
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            if (img.dataset.src) {
                                img.src = img.dataset.src;
                                img.removeAttribute('data-src');
                                observer.unobserve(img);
                            }
                        }
                    });
                });
                
                document.querySelectorAll('img[data-src]').forEach(img => {
                    imageObserver.observe(img);
                });
            }
        });
        
        // Open lightbox
        function openLightbox(index) {
            currentMediaIndex = index;
            const item = galleryData[index];
            
            // Set media
            const mediaContainer = document.getElementById('lightboxMedia');
            if (item.file_type === 'image') {
                mediaContainer.innerHTML = `<img src="../${item.file_path}" alt="${item.title}" class="lightbox-media">`;
            } else {
                mediaContainer.innerHTML = `
                    <video class="lightbox-media" controls autoplay>
                        <source src="../${item.file_path}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                `;
            }
            
            // Set info
            document.getElementById('lightboxTitle').textContent = item.title;
            document.getElementById('lightboxDescription').textContent = item.description || '';
            document.getElementById('lightboxEvent').textContent = item.category || '';
            document.getElementById('lightboxDate').textContent = new Date(item.created_at).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            // Show lightbox
            document.getElementById('lightbox').style.display = 'block';
            document.body.style.overflow = 'hidden';
            
            // Update navigation visibility
            updateNavigationVisibility();
        }
        
        // Close lightbox
        function closeLightbox() {
            document.getElementById('lightbox').style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Pause any playing videos
            const video = document.querySelector('#lightboxMedia video');
            if (video) {
                video.pause();
            }
        }
        
        // Previous media
        function previousMedia() {
            if (currentMediaIndex > 0) {
                openLightbox(currentMediaIndex - 1);
            }
        }
        
        // Next media
        function nextMedia() {
            if (currentMediaIndex < galleryData.length - 1) {
                openLightbox(currentMediaIndex + 1);
            }
        }
        
        // Update navigation visibility
        function updateNavigationVisibility() {
            const prevBtn = document.querySelector('.lightbox-prev');
            const nextBtn = document.querySelector('.lightbox-next');
            
            prevBtn.style.display = currentMediaIndex > 0 ? 'flex' : 'none';
            nextBtn.style.display = currentMediaIndex < galleryData.length - 1 ? 'flex' : 'none';
        }
        
        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (document.getElementById('lightbox').style.display === 'block') {
                switch(e.key) {
                    case 'Escape':
                        closeLightbox();
                        break;
                    case 'ArrowLeft':
                        previousMedia();
                        break;
                    case 'ArrowRight':
                        nextMedia();
                        break;
                }
            }
        });
        
        // Close lightbox when clicking outside media
        document.getElementById('lightbox').addEventListener('click', function(e) {
            if (e.target === this) {
                closeLightbox();
            }
        });
        
        // Touch/swipe support for mobile
        let touchStartX = 0;
        let touchEndX = 0;
        
        document.getElementById('lightbox').addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        });
        
        document.getElementById('lightbox').addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });
        
        function handleSwipe() {
            const swipeThreshold = 50;
            const swipeDistance = touchEndX - touchStartX;
            
            if (Math.abs(swipeDistance) > swipeThreshold) {
                if (swipeDistance > 0) {
                    previousMedia(); // Swipe right
                } else {
                    nextMedia(); // Swipe left
                }
            }
        }
        
        // Preload adjacent images for better performance
        function preloadAdjacentImages() {
            const preloadIndexes = [currentMediaIndex - 1, currentMediaIndex + 1];
            
            preloadIndexes.forEach(index => {
                if (index >= 0 && index < galleryData.length) {
                    const item = galleryData[index];
                    if (item.file_type === 'image') {
                        const img = new Image();
                        img.src = `../${item.file_path}`;
                    }
                }
            });
        }
        
        // Call preload when opening lightbox
        document.addEventListener('DOMContentLoaded', function() {
            const originalOpenLightbox = window.openLightbox;
            window.openLightbox = function(index) {
                originalOpenLightbox(index);
                setTimeout(preloadAdjacentImages, 100);
            };
        });
    </script>

<?php
$inlineJS = "
// Gallery-specific JavaScript initialization
console.log('Gallery page loaded successfully');
";

require_once 'includes/footer.php';
?>
