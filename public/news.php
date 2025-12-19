<?php
define('PUBLIC_ACCESS', true);
$pageTitle = 'News & Announcements';
$pageDescription = 'Latest news, announcements and updates';

require_once 'includes/header.php';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Filters
$categoryFilter = $_GET['category'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Build query conditions
$whereConditions = ["n.status = 'published'"];
$params = [];

if (!empty($categoryFilter)) {
    $whereConditions[] = 'n.category = ?';
    $params[] = $categoryFilter;
}

if (!empty($searchTerm)) {
    $whereConditions[] = '(n.title LIKE ? OR n.content LIKE ? OR n.excerpt LIKE ?)';
    $params[] = "%{$searchTerm}%";
    $params[] = "%{$searchTerm}%";
    $params[] = "%{$searchTerm}%";
}

$whereClause = implode(' AND ', $whereConditions);

// Get total count for pagination
$totalNews = $db->fetchRow("
    SELECT COUNT(*) as total 
    FROM news n 
    WHERE {$whereClause}
", $params)['total'];

$totalPages = ceil($totalNews / $perPage);

// Get news articles
$news = $db->fetchAll("
    SELECT n.*, u.first_name, u.last_name
    FROM news n
    JOIN users u ON n.author_id = u.id
    WHERE {$whereClause}
    ORDER BY n.published_at DESC
    LIMIT {$perPage} OFFSET {$offset}
", $params);

// Get categories for filter
$categories = $db->fetchAll("
    SELECT DISTINCT category 
    FROM news 
    WHERE status = 'published' 
    ORDER BY category
");

// Get latest news (no featured column)
$featuredNews = $db->fetchAll("
    SELECT n.*, u.first_name, u.last_name
    FROM news n
    JOIN users u ON n.author_id = u.id
    WHERE n.status = 'published'
    ORDER BY n.published_at DESC
    LIMIT 3
");

?>

<!-- Additional CSS for news page -->
<style>
        .news-hero {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            color: var(--white);
            padding: 3rem 0;
            text-align: center;
        }
        
        .news-filters {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 2rem 0;
        }
        
        .filter-row {
            display: grid;
            grid-template-columns: 1fr 200px 150px;
            gap: 1rem;
            align-items: end;
        }
        
        .search-group {
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-green);
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--medium-gray);
        }
        
        .featured-section {
            margin: 3rem 0;
        }
        
        .featured-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .featured-card {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition);
            border-left: 4px solid var(--secondary-yellow);
        }
        
        .featured-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .news-card {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
        }
        
        .news-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }
        
        .news-image {
            height: 200px;
            background: var(--light-gray);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--medium-gray);
            font-size: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .news-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .news-card:hover .news-image img {
            transform: scale(1.05);
        }
        
        .news-content {
            padding: 1.5rem;
        }
        
        .news-category {
            display: inline-block;
            background: var(--primary-green);
            color: var(--white);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 1rem;
        }
        
        .news-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 0.75rem;
            line-height: 1.4;
        }
        
        .news-excerpt {
            color: var(--medium-gray);
            margin-bottom: 1rem;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .news-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.875rem;
            color: var(--medium-gray);
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .news-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .news-date {
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
        
        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Modal Styles */
        .news-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .modal-content {
            background: var(--white);
            max-width: 800px;
            margin: 2rem auto;
            border-radius: var(--border-radius);
            position: relative;
        }
        
        .modal-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 2rem;
            color: var(--medium-gray);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .modal-close:hover {
            color: var(--dark-gray);
        }
        
        .modal-body {
            padding: 2rem;
            line-height: 1.8;
        }
        
        .modal-body img {
            max-width: 100%;
            height: auto;
            border-radius: var(--border-radius);
            margin: 1rem 0;
        }
        
        @media (max-width: 768px) {
            .filter-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .featured-grid,
            .news-grid {
                grid-template-columns: 1fr;
            }
            
            .news-meta {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
            }
            
            .modal-content {
                margin: 1rem;
                max-width: none;
            }
            
            .modal-header,
            .modal-body {
                padding: 1rem;
            }
        }
</style>
    
    <!-- Hero Section -->
    <section class="news-hero">
        <div class="container">
            <h1>News & Announcements</h1>
            <p>Stay updated with the latest happenings and important announcements</p>
        </div>
    </section>
    
    <main class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
        
        <!-- Filters -->
        <div class="news-filters">
            <form method="GET" class="filter-form">
                <div class="filter-row">
                    <div class="search-group">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search news and announcements..." 
                               value="<?php echo htmlspecialchars($searchTerm); ?>">
                    </div>
                    
                    <select name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                    <?php echo $categoryFilter === $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Featured News -->
        <?php if (!empty($featuredNews) && empty($searchTerm) && empty($categoryFilter)): ?>
        <section class="featured-section">
            <h2 class="section-title">Featured News</h2>
            <div class="featured-grid">
                <?php foreach ($featuredNews as $featured): ?>
                    <article class="featured-card" onclick="openNewsModal(<?php echo $featured['id']; ?>)">
                        <div class="news-image">
                            <?php if ($featured['featured_image']): ?>
                                <img src="../<?php echo htmlspecialchars($featured['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($featured['title']); ?>">
                            <?php else: ?>
                                <i class="fas fa-newspaper"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="news-content">
                            <span class="news-category"><?php echo ucfirst(str_replace('_', ' ', $featured['category'])); ?></span>
                            <h3 class="news-title"><?php echo htmlspecialchars($featured['title']); ?></h3>
                            <p class="news-excerpt">
                                <?php echo htmlspecialchars(substr($featured['excerpt'] ?? $featured['content'], 0, 150)); ?>...
                            </p>
                            
                            <div class="news-meta">
                                <div class="news-author">
                                    <i class="fas fa-user"></i>
                                    <span><?php echo htmlspecialchars($featured['first_name'] . ' ' . $featured['last_name']); ?></span>
                                </div>
                                <div class="news-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo $featured['published_at'] ? date('M d, Y', strtotime($featured['published_at'])) : 'N/A'; ?></span>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- All News -->
        <section>
            <h2 class="section-title">
                <?php if ($searchTerm): ?>
                    Search Results for "<?php echo htmlspecialchars($searchTerm); ?>"
                <?php elseif ($categoryFilter): ?>
                    <?php echo ucfirst(str_replace('_', ' ', $categoryFilter)); ?> News
                <?php else: ?>
                    All News
                <?php endif; ?>
                <span style="font-size: 1rem; font-weight: normal; color: var(--medium-gray);">
                    (<?php echo $totalNews; ?> articles)
                </span>
            </h2>
            
            <?php if (!empty($news)): ?>
                <div class="news-grid">
                    <?php foreach ($news as $article): ?>
                        <article class="news-card" onclick="openNewsModal(<?php echo $article['id']; ?>)">
                            <div class="news-image">
                                <?php if ($article['featured_image']): ?>
                                    <img src="../<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($article['title']); ?>">
                                <?php else: ?>
                                    <i class="fas fa-newspaper"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="news-content">
                                <span class="news-category"><?php echo ucfirst(str_replace('_', ' ', $article['category'])); ?></span>
                                <h3 class="news-title"><?php echo htmlspecialchars($article['title']); ?></h3>
                                <p class="news-excerpt">
                                    <?php echo htmlspecialchars(substr($article['excerpt'] ?? $article['content'], 0, 120)); ?>...
                                </p>
                                
                                <div class="news-meta">
                                    <div class="news-author">
                                        <i class="fas fa-user"></i>
                                        <span><?php echo htmlspecialchars($article['first_name'] . ' ' . $article['last_name']); ?></span>
                                    </div>
                                <div class="news-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo $article['published_at'] ? date('M d, Y', strtotime($article['published_at'])) : 'N/A'; ?></span>
                                </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($searchTerm); ?>&category=<?php echo urlencode($categoryFilter); ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($searchTerm); ?>&category=<?php echo urlencode($categoryFilter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($searchTerm); ?>&category=<?php echo urlencode($categoryFilter); ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="text-center" style="padding: 3rem;">
                    <i class="fas fa-newspaper fa-3x" style="color: var(--border-color); margin-bottom: 1rem;"></i>
                    <h3>No News Found</h3>
                    <p style="color: var(--medium-gray);">
                        <?php if ($searchTerm || $categoryFilter): ?>
                            No articles match your current filters. Try adjusting your search criteria.
                        <?php else: ?>
                            No news articles have been published yet.
                        <?php endif; ?>
                    </p>
                    <?php if ($searchTerm || $categoryFilter): ?>
                        <a href="news.php" class="btn btn-primary">View All News</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    
    <!-- News Modal -->
    <div class="news-modal" id="newsModal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeNewsModal()">
                <i class="fas fa-times"></i>
            </button>
            <div class="modal-header">
                <div id="modalCategory" class="news-category"></div>
                <h2 id="modalTitle" class="news-title"></h2>
                <div class="news-meta">
                    <div class="news-author">
                        <i class="fas fa-user"></i>
                        <span id="modalAuthor"></span>
                    </div>
                    <div class="news-date">
                        <i class="fas fa-calendar"></i>
                        <span id="modalDate"></span>
                    </div>
                </div>
            </div>
            <div class="modal-body">
                <div id="modalImage" style="text-align: center; margin-bottom: 2rem;"></div>
                <div id="modalContent"></div>
            </div>
        </div>
    </div>
    
    <script>
        // Open news modal
        function openNewsModal(newsId) {
            fetch(`../api/get_news.php?id=${newsId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const news = data.news;
                        
                        document.getElementById('modalCategory').textContent = 
                            news.category.charAt(0).toUpperCase() + news.category.slice(1).replace('_', ' ');
                        document.getElementById('modalTitle').textContent = news.title;
                        document.getElementById('modalAuthor').textContent = 
                            news.first_name + ' ' + news.last_name;
                        document.getElementById('modalDate').textContent = 
                            new Date(news.published_at).toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            });
                        
                        // Set image
                        const modalImage = document.getElementById('modalImage');
                        if (news.featured_image) {
                            modalImage.innerHTML = `<img src="../${news.featured_image}" alt="${news.title}" style="max-width: 100%; border-radius: var(--border-radius);">`;
                        } else {
                            modalImage.innerHTML = '';
                        }
                        
                        // Set content
                        document.getElementById('modalContent').innerHTML = news.content.replace(/\n/g, '<br>');
                        
                        // Show modal
                        document.getElementById('newsModal').style.display = 'block';
                        document.body.style.overflow = 'hidden';
                    }
                })
                .catch(error => {
                    console.error('Error loading news:', error);
                });
        }
        
        // Close news modal
        function closeNewsModal() {
            document.getElementById('newsModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Close modal when clicking outside
        document.getElementById('newsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeNewsModal();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeNewsModal();
            }
        });
        
        // Auto-submit search form on Enter
        document.querySelector('.search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.closest('form').submit();
            }
        });
    </script>

<?php
$inlineJS = "
// News-specific JavaScript initialization
console.log('News page loaded successfully');
";

require_once 'includes/footer.php';
?>
