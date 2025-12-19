<?php
/**
 * Get News Article API Endpoint
 * Returns detailed news article information
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';

try {
    $db = new Database();
    
    // Only allow GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
    $newsId = $_GET['id'] ?? null;
    
    if (!$newsId) {
        jsonResponse(['success' => false, 'message' => 'News ID is required'], 400);
    }
    
    // Get news article with author information
    $news = $db->fetchRow("
        SELECT n.*, u.first_name, u.last_name, u.email
        FROM news n
        JOIN users u ON n.author_id = u.id
        WHERE n.id = ? AND n.status = 'published'
    ", [$newsId]);
    
    if (!$news) {
        jsonResponse(['success' => false, 'message' => 'News article not found'], 404);
    }
    
    // Format the response
    $response = [
        'success' => true,
        'news' => [
            'id' => $news['id'],
            'title' => $news['title'],
            'slug' => $news['slug'],
            'content' => $news['content'],
            'excerpt' => $news['excerpt'],
            'category' => $news['category'],
            'featured_image' => $news['featured_image'],
            'featured' => (bool)$news['featured'],
            'published_at' => $news['published_at'],
            'first_name' => $news['first_name'],
            'last_name' => $news['last_name'],
            'author_email' => $news['email']
        ]
    ];
    
    jsonResponse($response);
    
} catch (Exception $e) {
    error_log('Get News API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}
?>
