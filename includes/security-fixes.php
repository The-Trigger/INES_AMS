<?php
function sanitizeInput($input, $type = 'string') {
    if (is_array($input)) return array_map('sanitizeInput', $input);
    switch ($type) {
        case 'int': return (int)$input;
        case 'float': return (float)$input;
        case 'email': return filter_var($input, FILTER_SANITIZE_EMAIL);
        case 'url': return filter_var($input, FILTER_SANITIZE_URL);
        default: return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
    }
}

class CSRFProtection {
    public static function generateToken() { if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }
    public static function validateToken($token) { return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token); }
    public static function field() { return '<input type="hidden" name="csrf_token" value="' . self::generateToken() . '">'; }
}

function secureSessionStart() {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    if (isset($_SERVER['HTTPS'])) ini_set('session.cookie_secure', 1);
    if (PHP_VERSION_ID >= 70300) ini_set('session.cookie_samesite', 'Strict');
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}
?>


