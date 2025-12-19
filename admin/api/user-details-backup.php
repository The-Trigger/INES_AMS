<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);
require_once '../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

ob_end_clean();

$db = new Database();
$userId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'User details API']);
