<?php
require_once 'config/config.php';

$db = new Database();
$auth = new Auth();
$message = '';
$status = 'info';
$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if ($password === '' || $password !== $confirm || strlen($password) < PASSWORD_MIN_LENGTH) {
        $message = 'Passwords must match and meet minimum length.';
        $status = 'error';
    } else {
        // Find token
        $row = $db->fetchRow("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() ORDER BY id DESC", [$token]);
        if ($row) {
            $hashed = hashPassword($password);
            $db->update('users', ['password' => $hashed], 'id = ?', [$row['user_id']]);
            $db->delete('password_resets', 'user_id = ?', [$row['user_id']]);
            setFlashMessage('Password updated. Please login.', 'success');
            redirect('login.php');
        } else {
            $message = 'Invalid or expired token.';
            $status = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/ines.png">
    <title>Reset Password - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container" style="max-width:420px;margin:40px auto;">
        <div class="login-header">
            <div class="logo">
                <i class="fas fa-unlock"></i>
                Set New Password
            </div>
            <p>Enter your new password below.</p>
        </div>
        <div class="login-body">
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $status === 'success' ? 'success' : 'danger'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <div class="form-group">
                    <i class="fas fa-key"></i>
                    <input class="form-control" type="password" name="password" placeholder="New Password" required>
                </div>
                <div class="form-group">
                    <i class="fas fa-key"></i>
                    <input class="form-control" type="password" name="confirm" placeholder="Confirm Password" required>
                </div>
                <button class="login-btn" type="submit">
                    <i class="fas fa-save"></i> Update Password
                </button>
            </form>
            <div style="margin-top:10px;">
                <a href="login.php">Back to login</a>
            </div>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
<html>




