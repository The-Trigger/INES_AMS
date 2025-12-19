<?php
require_once 'config/config.php';

$auth = new Auth();
$result = $auth->logout();

// Redirect to root login page after logout
header('Location: /INES/login.php');
exit();
?>
