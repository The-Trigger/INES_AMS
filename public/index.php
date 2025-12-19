<?php
define('PUBLIC_ACCESS', true);
$pageTitle = 'Home';
$pageDescription = 'Modern academic management system with IoT attendance tracking';

require_once 'includes/header.php';

// Get statistics
$stats = [
    'students' => $db->count('students', 'status = ?', ['active']),
    'lecturers' => $db->count('lecturers', 'status = ?', ['active']),
    'faculties' => $db->count('faculties', 'status = ?', ['active']),
    'departments' => $db->count('departments', 'status = ?', ['active'])
];

// Get recent news
$recentNews = $db->fetchAll("
    SELECT n.*, u.first_name, u.last_name
    FROM news n
    JOIN users u ON n.author_id = u.id
    WHERE n.status = 'published'
    ORDER BY n.published_at DESC
    LIMIT 6
");

// Get upcoming events
$upcomingEvents = $db->fetchAll("
    SELECT * FROM events
    WHERE start_date >= CURDATE() AND status = 'scheduled'
    ORDER BY start_date ASC, start_time ASC
    LIMIT 5
");

// Get gallery items for homepage (with error handling)
$galleryItems = [];
try {
    $tableExists = $db->query("SHOW TABLES LIKE 'gallery'")->fetch();
    if ($tableExists) {
        $galleryItems = $db->fetchAll("
            SELECT * FROM gallery
            WHERE status = 'active'
            ORDER BY created_at DESC
            LIMIT 8
        ");
    }
} catch (Exception $e) {
    error_log("Gallery query error: " . $e->getMessage());
}

// Get today's timetable highlights (with error handling)
$todayTimetable = [];
try {
    // Get day of week as number (1=Monday, 7=Sunday)
    $dayOfWeek = date('N');

    // Try new timetables table first
    $tableExists = $db->query("SHOW TABLES LIKE 'timetables'")->fetch();

    if ($tableExists) {
        $todayTimetable = $db->fetchAll("
            SELECT t.*,
                   m.name as module_name, m.code as module_code,
                   c.name as class_name,
                   CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
            FROM timetables t
            LEFT JOIN modules m ON t.module_id = m.id
            LEFT JOIN classes c ON t.class_id = c.id
            LEFT JOIN lecturers l ON t.lecturer_id = l.id
            LEFT JOIN users u ON l.user_id = u.id
            WHERE t.day_of_week = ? AND t.status = 'active'
            ORDER BY t.start_time ASC
            LIMIT 6
        ", [$dayOfWeek]);
    } else {
        // Fallback to legacy timetable table
        $tableExists = $db->query("SHOW TABLES LIKE 'timetable'")->fetch();
        if ($tableExists) {
            $todayTimetable = $db->fetchAll("
                SELECT t.*, s.subject_name, s.subject_code, c.class_name,
                       CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                FROM timetable t
                JOIN subjects s ON t.subject_id = s.id
                JOIN classes c ON t.class_id = c.id
                JOIN lecturers te ON t.lecturer_id = te.id
                JOIN users u ON te.user_id = u.id
                WHERE t.day_of_week = ? AND t.status = 'active'
                ORDER BY t.start_time ASC
                LIMIT 6
            ", [date('l')]);
        }
    }
} catch (Exception $e) {
    // Silently handle the error - timetable will be empty
    error_log("Timetable query error: " . $e->getMessage());
}

?>

<?php
// Get hero background image setting
$heroBackgroundImage = getLocalSetting('hero_background_image');
?>

<!-- Additional CSS for homepage -->
<style>
    /* Hero Section */
    .hero-section {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
        color: var(--white);
        padding: clamp(3rem, 8vw, 6rem) 0;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    
    .hero-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        opacity: 0.3;
        z-index: 0;
        <?php if ($heroBackgroundImage): ?>
            background-image: url('<?php echo htmlspecialchars($heroBackgroundImage); ?>');
        <?php endif; ?>
    }
    
    .hero-content {
        max-width: 800px;
        margin: 0 auto;
        padding: 0 clamp(1rem, 3vw, 2rem);
        position: relative;
        z-index: 1;
    }
    
    .hero-content h1 {
        font-size: clamp(2rem, 5vw, 3.5rem);
        font-weight: 700;
        margin-bottom: 1.5rem;
        line-height: 1.2;
    }
    
    .hero-content p {
        font-size: clamp(1rem, 2.5vw, 1.25rem);
        margin-bottom: 2.5rem;
        opacity: 0.9;
        line-height: 1.6;
    }
    
    .hero-buttons {
        display: flex;
        gap: 1rem;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .btn-hero {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 1rem 2rem;
        border-radius: var(--border-radius);
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition);
        font-size: 1rem;
        min-width: 180px;
        justify-content: center;
    }
    
    .btn-hero.primary {
        background: var(--secondary-yellow);
        color: var(--dark-gray);
    }
    
    .btn-hero.primary:hover {
        background: var(--secondary-yellow-dark);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255, 193, 7, 0.3);
    }
    
    .btn-hero.secondary {
        background: transparent;
        color: var(--white);
        border: 2px solid var(--white);
    }
    
    .btn-hero.secondary:hover {
        background: var(--white);
        color: var(--primary-green);
        transform: translateY(-2px);
    }
    
    /* Statistics Section */
    .stats-section {
        padding: clamp(3rem, 6vw, 5rem) 0;
        background: var(--light-gray);
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: clamp(1.5rem, 3vw, 2rem);
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 clamp(1rem, 3vw, 2rem);
    }
    
    .stat-card {
        background: var(--white);
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        text-align: center;
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-green), var(--secondary-yellow));
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }
    
    .stat-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
    }
    
    .stat-icon.green {
        background: rgba(40, 167, 69, 0.1);
        color: var(--primary-green);
    }
    
    .stat-icon.yellow {
        background: rgba(255, 193, 7, 0.1);
        color: var(--secondary-yellow-dark);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--dark-gray);
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        font-size: 1rem;
        color: var(--medium-gray);
        font-weight: 500;
    }
    
    /* Content Sections */
    .content-section {
        padding: clamp(3rem, 6vw, 5rem) 0;
    }
    
    .section-header {
        text-align: center;
        margin-bottom: clamp(2rem, 4vw, 3rem);
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .section-title {
        font-size: clamp(2rem, 4vw, 2.5rem);
        font-weight: 700;
        color: var(--dark-gray);
        margin-bottom: 1rem;
    }
    
    .section-subtitle {
        font-size: clamp(1rem, 2vw, 1.1rem);
        color: var(--medium-gray);
        line-height: 1.6;
    }
    
    /* Card Grid */
    .card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: clamp(1.5rem, 3vw, 2rem);
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 clamp(1rem, 3vw, 2rem);
    }
    
    .content-card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        overflow: hidden;
        transition: var(--transition);
        display: flex;
        flex-direction: column;
    }
    
    .content-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-lg);
    }
    
    .card-image {
        height: 200px;
        background: var(--light-gray);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--medium-gray);
        font-size: 3rem;
        overflow: hidden;
    }
    
    .card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .card-body {
        padding: 1.5rem;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    
    .card-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--dark-gray);
        margin-bottom: 0.75rem;
        line-height: 1.3;
    }
    
    .card-text {
        color: var(--medium-gray);
        line-height: 1.6;
        margin-bottom: 1rem;
        flex: 1;
    }
    
    .card-meta {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-size: 0.875rem;
        color: var(--medium-gray);
        margin-top: auto;
        flex-wrap: wrap;
    }
    
    .card-date, .card-author {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    /* CTA Section */
    .cta-section {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
        color: var(--white);
        padding: clamp(3rem, 6vw, 5rem) 0;
        text-align: center;
    }
    
    .cta-content {
        max-width: 600px;
        margin: 0 auto;
        padding: 0 clamp(1rem, 3vw, 2rem);
    }
    
    .cta-title {
        font-size: clamp(1.75rem, 4vw, 2.25rem);
        font-weight: 700;
        margin-bottom: 1rem;
    }
    
    .cta-text {
        font-size: clamp(1rem, 2vw, 1.1rem);
        margin-bottom: 2rem;
        opacity: 0.9;
    }
    
    .cta-buttons {
        display: flex;
        gap: 1rem;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .hero-buttons {
            flex-direction: column;
            align-items: center;
        }
        
        .btn-hero {
            width: 100%;
            max-width: 280px;
        }
        
        .stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        }
        
        .card-grid {
            grid-template-columns: 1fr;
        }
        
        .cta-buttons {
            flex-direction: column;
            align-items: center;
        }
        
        .card-meta {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .stat-card {
            padding: 1.5rem;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        .btn-hero {
            min-width: auto;
            width: 100%;
        }
    }
    
    /* Gallery Section */
    .gallery-section {
        padding: clamp(3rem, 6vw, 5rem) 0;
        background: var(--white);
    }
    
    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: clamp(1rem, 2vw, 1.5rem);
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 clamp(1rem, 3vw, 2rem);
    }
    
    .gallery-item {
        position: relative;
        border-radius: var(--border-radius);
        overflow: visible;
        box-shadow: var(--shadow);
        transition: var(--transition);
        cursor: pointer;
        background: var(--light-gray);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        min-height: 120px;
    }
    
    .gallery-item:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }
    
    .gallery-image {
        max-width: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        transition: var(--transition);
        border-radius: var(--border-radius);
    }
    
    .gallery-item:hover .gallery-image {
        transform: scale(1.02);
        box-shadow: var(--shadow);
    }
    
    .gallery-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(
            to bottom,
            rgba(0,0,0,0) 0%,
            rgba(0,0,0,0.3) 50%,
            rgba(0,0,0,0.8) 100%
        );
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 1.5rem;
        opacity: 0;
        transition: var(--transition);
    }
    
    .gallery-item:hover .gallery-overlay {
        opacity: 1;
    }
    
    .gallery-title {
        color: var(--white);
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        transform: translateY(20px);
        transition: var(--transition);
    }
    
    .gallery-item:hover .gallery-title {
        transform: translateY(0);
    }
    
    .gallery-meta {
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.875rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transform: translateY(20px);
        transition: var(--transition);
        transition-delay: 0.1s;
    }
    
    .gallery-item:hover .gallery-meta {
        transform: translateY(0);
    }
    
    .gallery-date, .gallery-category {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    .gallery-icon {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 60px;
        height: 60px;
        background: rgba(40, 167, 69, 0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--white);
        font-size: 1.5rem;
        opacity: 0;
        transition: var(--transition);
        transition-delay: 0.2s;
    }
    
    .gallery-item:hover .gallery-icon {
        opacity: 1;
        transform: translate(-50%, -50%) scale(1.1);
    }
    
    @media (max-width: 768px) {
        .gallery-grid {
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        }
        
        .gallery-item {
            padding: 0.75rem;
            min-height: 100px;
        }
        
        .gallery-overlay {
            opacity: 1;
            background: linear-gradient(
                to bottom,
                rgba(0,0,0,0) 60%,
                rgba(0,0,0,0.9) 100%
            );
        }
        
        .gallery-title,
        .gallery-meta {
            transform: translateY(0);
        }
    }
    
    @media (max-width: 480px) {
        .gallery-grid {
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }
        
        .gallery-item {
            padding: 0.5rem;
            min-height: 80px;
        }
        
        .gallery-overlay {
            padding: 1rem;
        }
        
        .gallery-title {
            font-size: 1rem;
        }
        
        .gallery-meta {
            font-size: 0.8rem;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.25rem;
        }
    }
    
    /* Today's Timetable Section */
    .timetable-highlights {
        padding: clamp(3rem, 6vw, 5rem) 0;
        background: var(--light-gray);
    }
    
    .timetable-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: clamp(1rem, 2vw, 1.5rem);
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 clamp(1rem, 3vw, 2rem);
    }
    
    .timetable-card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        padding: 1.5rem;
        transition: var(--transition);
        border-left: 4px solid var(--primary-green);
        position: relative;
        overflow: hidden;
    }
    
    .timetable-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 60px;
        height: 60px;
        background: rgba(40, 167, 69, 0.1);
        border-radius: 0 var(--border-radius) 0 50px;
    }
    
    .timetable-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-lg);
    }
    
    .timetable-time {
        background: var(--secondary-yellow);
        color: var(--dark-gray);
        padding: 0.5rem 1rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        font-size: 0.875rem;
        display: inline-block;
        margin-bottom: 1rem;
    }
    
    .timetable-subject {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--dark-gray);
        margin-bottom: 0.5rem;
    }
    
    .timetable-code {
        font-size: 0.875rem;
        color: var(--medium-gray);
        margin-bottom: 1rem;
    }
    
    .timetable-details {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .timetable-detail {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        color: var(--medium-gray);
    }
    
    .timetable-detail i {
        color: var(--primary-green);
        width: 16px;
    }
    
    .no-classes-today {
        text-align: center;
        padding: 3rem;
        color: var(--medium-gray);
        grid-column: 1 / -1;
    }
    
    .no-classes-today i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: var(--border-color);
    }
    
    @media (max-width: 768px) {
        .timetable-grid {
            grid-template-columns: 1fr;
        }
        
        .timetable-card {
            padding: 1rem;
        }
        
        .timetable-details {
            gap: 0.25rem;
        }
    }
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-hero {
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-hero.primary {
            background: var(--secondary-yellow);
            color: var(--dark-gray);
        }
        
        .btn-hero.primary:hover {
            background: var(--secondary-yellow-dark);
            transform: translateY(-2px);
        }
        
        .btn-hero.secondary {
            background: transparent;
            color: var(--white);
            border: 2px solid var(--white);
        }
        
        .btn-hero.secondary:hover {
            background: var(--white);
            color: var(--primary-green);
        }
        
        .stats-section {
            background: var(--white);
            padding: 4rem 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .stat-card {
            text-align: center;
            padding: 2rem;
            border-radius: var(--border-radius);
            background: var(--light-gray);
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--white);
            margin: 0 auto 1rem;
        }
        
        .stat-icon.green {
            background: var(--primary-green);
        }
        
        .stat-icon.yellow {
            background: var(--secondary-yellow);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-green);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .section {
            padding: 4rem 0;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-gray);
            margin-bottom: 1rem;
        }
        
        .section-subtitle {
            font-size: 1.1rem;
            color: var(--medium-gray);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .news-card {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .news-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .news-image {
            height: 200px;
            background: var(--light-gray);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--medium-gray);
            font-size: 3rem;
        }
        
        .news-content {
            padding: 1.5rem;
        }
        
        .news-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
        }
        
        .news-excerpt {
            color: var(--medium-gray);
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        
        .news-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.875rem;
            color: var(--medium-gray);
        }
        
        .footer {
            background: var(--dark-gray);
            color: var(--white);
            padding: 3rem 0 1rem;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .footer-section h4 {
            color: var(--secondary-yellow);
            margin-bottom: 1rem;
        }
        
        .footer-section ul {
            list-style: none;
            padding: 0;
        }
        
        .footer-section ul li {
            margin-bottom: 0.5rem;
        }
        
        .footer-section ul li a {
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .footer-section ul li a:hover {
            color: var(--secondary-yellow);
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1rem;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
        }
        
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .section-title {
                font-size: 2rem;
            }
        }
</style>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h1><?php echo htmlspecialchars($settings['school_name'] ?? 'INES Attendance Management System'); ?></h1>
                <p>Modern academic management with IoT-powered attendance tracking, comprehensive student portal, and real-time analytics.</p>
                
                <div class="hero-buttons">
                    <a href="timetable.php" class="btn-hero primary">
                        <i class="fas fa-calendar-alt"></i>
                        View Timetable
                    </a>
                    <a href="../login.php" class="btn-hero secondary">
                        <i class="fas fa-sign-in-alt"></i>
                        Student Portal
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['students']); ?></div>
                <div class="stat-label">Active Students</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon yellow">
                    <i class="fas fa-chalkboard-Lecturer"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['lecturers']); ?></div>
                <div class="stat-label">Teaching Staff</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-building"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['faculties']); ?></div>
                <div class="stat-label">Faculties</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon yellow">
                    <i class="fas fa-sitemap"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['departments']); ?></div>
                <div class="stat-label">Departments</div>
            </div>
        </div>
    </section>

    <!-- Today's Timetable Highlights -->
    <section class="timetable-highlights">
        <div class="section-header">
            <h2 class="section-title">Today's Timetable Highlights</h2>
            <p class="section-subtitle">Current classes and lectures scheduled for <?php echo date('l, F j, Y'); ?></p>
        </div>
        
        <?php if (!empty($todayTimetable)): ?>
        <div class="timetable-grid">
            <?php foreach ($todayTimetable as $class): ?>
            <div class="timetable-card">
                <div class="timetable-time">
                    <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                    <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                </div>
                
                <h3 class="timetable-subject"><?php echo htmlspecialchars($class['subject_name'] ?? $class['module_name'] ?? 'N/A'); ?></h3>
                <div class="timetable-code"><?php echo htmlspecialchars($class['subject_code'] ?? $class['module_code'] ?? 'N/A'); ?></div>
                
                <div class="timetable-details">
                    <div class="timetable-detail">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span><?php echo htmlspecialchars($class['lecturer_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="timetable-detail">
                        <i class="fas fa-users"></i>
                        <span><?php echo htmlspecialchars($class['class_name'] ?? 'N/A'); ?></span>
                    </div>
                    <?php if (!empty($class['room'])): ?>
                    <div class="timetable-detail">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($class['room'] ?? 'N/A'); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-classes-today">
            <i class="fas fa-calendar-times"></i>
            <h3>No Classes Scheduled Today</h3>
            <p>Enjoy your free day! Check back tomorrow for upcoming classes.</p>
        </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 2rem;">
            <a href="timetable.php" class="btn btn-primary btn-lg">
                <i class="fas fa-calendar-alt"></i>
                View Full Timetable
            </a>
        </div>
    </section>

    <!-- News Section -->
    <?php if (!empty($recentNews)): ?>
    <section class="section" style="background: var(--light-gray);">
        <div class="section-header">
            <h2 class="section-title">Latest News & Announcements</h2>
            <p class="section-subtitle">Stay updated with the latest happenings and important announcements from our institution.</p>
        </div>
        
        <div class="news-grid">
            <?php foreach ($recentNews as $news): ?>
            <article class="news-card">
                <div class="news-image">
                    <?php if (!empty($news['featured_image'])): ?>
                        <img src="../<?php echo htmlspecialchars($news['featured_image'] ?? ''); ?>" 
                             alt="<?php echo htmlspecialchars($news['title'] ?? 'News Article'); ?>" 
                             style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <i class="fas fa-newspaper"></i>
                    <?php endif; ?>
                </div>
                
                <div class="news-content">
                    <h3 class="news-title"><?php echo htmlspecialchars($news['title'] ?? 'Untitled'); ?></h3>
                    <p class="news-excerpt">
                        <?php echo htmlspecialchars(substr($news['excerpt'] ?? $news['content'] ?? '', 0, 120)); ?>...
                    </p>
                    
                    <div class="news-meta">
                        <span>
                            <i class="fas fa-user"></i>
                            <?php echo htmlspecialchars(($news['first_name'] ?? '') . ' ' . ($news['last_name'] ?? 'Admin')); ?>
                        </span>
                        <span>
                            <i class="fas fa-calendar"></i>
                            <?php echo formatDate($news['published_at'], 'M d, Y'); ?>
                        </span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="news.php" class="btn btn-primary btn-lg">
                <i class="fas fa-newspaper"></i>
                View All News
            </a>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Events Section -->
    <?php if (!empty($upcomingEvents)): ?>
    <section class="section">
        <div class="section-header">
            <h2 class="section-title">Upcoming Events</h2>
            <p class="section-subtitle">Don't miss out on these important upcoming events and activities.</p>
        </div>
        
        <div class="container">
            <div class="row">
                <?php foreach ($upcomingEvents as $event): ?>
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($event['title'] ?? 'Untitled Event'); ?></h5>
                                    <p class="card-text text-muted">
                                        <?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 100)); ?>...
                                    </p>
                                    <?php if (!empty($event['location'])): ?>
                                        <p class="card-text">
                                            <i class="fas fa-map-marker-alt text-primary"></i>
                                            <?php echo htmlspecialchars($event['location'] ?? ''); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <div class="badge badge-primary mb-1">
                                        <?php echo formatDate($event['start_date'], 'M d'); ?>
                                    </div>
                                    <?php if ($event['start_time']): ?>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo formatDate($event['start_time'], 'H:i'); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="events.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-calendar"></i>
                    View All Events
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Gallery Section -->
    <?php if (!empty($galleryItems)): ?>
    <section class="gallery-section">
        <div class="section-header">
            <h2 class="section-title">Campus Gallery</h2>
            <p class="section-subtitle">Explore our vibrant campus life through photos and videos of events, activities, and memorable moments.</p>
        </div>
        
        <div class="gallery-grid">
            <?php foreach ($galleryItems as $item): ?>
            <div class="gallery-item" onclick="openGalleryModal('<?php echo $item['id']; ?>')">
                <?php if (!empty($item['file_type']) && $item['file_type'] === 'image'): ?>
                    <img src="../<?php echo htmlspecialchars($item['file_path'] ?? ''); ?>" 
                         alt="<?php echo htmlspecialchars($item['title'] ?? 'Gallery Item'); ?>" 
                         class="gallery-image"
                         loading="lazy">
                <?php else: ?>
                    <video class="gallery-image" preload="metadata">
                        <source src="../<?php echo htmlspecialchars($item['file_path'] ?? ''); ?>" type="video/mp4">
                    </video>
                <?php endif; ?>
                
                <div class="gallery-overlay">
                    <h3 class="gallery-title"><?php echo htmlspecialchars($item['title'] ?? 'Untitled'); ?></h3>
                    <div class="gallery-meta">
                        <?php if (!empty($item['category'])): ?>
                        <div class="gallery-category">
                            <i class="fas fa-tag"></i>
                            <?php echo htmlspecialchars($item['category'] ?? 'General'); ?>
                        </div>
                        <?php endif; ?>
                        <div class="gallery-date">
                            <i class="fas fa-calendar"></i>
                            <?php echo date('M Y', strtotime($item['created_at'])); ?>
                        </div>
                    </div>
                </div>
                
                <div class="gallery-icon">
                    <?php if ($item['file_type'] === 'image'): ?>
                        <i class="fas fa-search-plus"></i>
                    <?php else: ?>
                        <i class="fas fa-play"></i>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 2rem;">
            <a href="gallery.php" class="btn btn-primary btn-lg">
                <i class="fas fa-images"></i>
                View Full Gallery
            </a>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Gallery Lightbox Modal -->
    <div id="galleryLightbox" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); z-index: 2000; overflow: hidden;">
        <div style="position: relative; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
            <button onclick="closeGalleryLightbox()" style="position: absolute; top: 20px; right: 30px; background: none; border: none; color: white; font-size: 40px; cursor: pointer; z-index: 2001;">
                <i class="fas fa-times"></i>
            </button>
            
            <div id="lightboxContent" style="max-width: 90%; max-height: 90%; display: flex; align-items: center; justify-content: center;">
                <!-- Image or video will be inserted here -->
            </div>
            
            <div id="lightboxInfo" style="position: absolute; bottom: 30px; left: 30px; right: 30px; background: rgba(0,0,0,0.7); color: white; padding: 20px; border-radius: 8px; max-width: 600px;">
                <h3 id="lightboxTitle" style="margin: 0 0 10px 0; font-size: 1.25rem;"></h3>
                <p id="lightboxDescription" style="margin: 0; font-size: 0.95rem; opacity: 0.9;"></p>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../assets/js/main.js"></script>
    <script>
        // Store gallery data
        let galleryData = <?php echo json_encode($galleryItems); ?>;
        
        // Public website specific JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
            
            // Add loading animation to buttons
            document.querySelectorAll('.btn-hero').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!this.href.includes('#')) {
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    }
                });
            });
        });
        
        // Gallery modal functionality
        function openGalleryModal(itemId) {
            const item = galleryData.find(i => i.id == itemId);
            if (!item) return;
            
            const lightbox = document.getElementById('galleryLightbox');
            const content = document.getElementById('lightboxContent');
            
            // Clear previous content
            content.innerHTML = '';
            
            // Add media
            if (item.file_type === 'image') {
                const img = document.createElement('img');
                img.src = '../' + item.file_path;
                img.alt = item.title;
                img.style.maxWidth = '100%';
                img.style.maxHeight = '85vh';
                img.style.objectFit = 'contain';
                content.appendChild(img);
            } else {
                const video = document.createElement('video');
                video.controls = true;
                video.autoplay = true;
                video.style.maxWidth = '100%';
                video.style.maxHeight = '85vh';
                const source = document.createElement('source');
                source.src = '../' + item.file_path;
                source.type = 'video/mp4';
                video.appendChild(source);
                content.appendChild(video);
            }
            
            // Set info
            document.getElementById('lightboxTitle').textContent = item.title;
            document.getElementById('lightboxDescription').textContent = item.description || '';
            
            // Show lightbox
            lightbox.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeGalleryLightbox() {
            document.getElementById('galleryLightbox').style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Stop video if playing
            const video = document.querySelector('#lightboxContent video');
            if (video) {
                video.pause();
            }
        }
        
        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeGalleryLightbox();
            }
        });
        
        // Close on outside click
        document.getElementById('galleryLightbox').addEventListener('click', function(e) {
            if (e.target === this) {
                closeGalleryLightbox();
            }
        });
        
        // Add hover effects for gallery items
        document.addEventListener('DOMContentLoaded', function() {
            const galleryItems = document.querySelectorAll('.gallery-item');
            
            galleryItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.02)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>

<?php
$inlineJS = "
// Homepage-specific JavaScript initialization
console.log('Homepage loaded successfully');
";

require_once 'includes/footer.php';
?>
