<?php
require_once 'config/config.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isAuthenticated()) {
    $userRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'admin';

    // Use RoleAccess to determine redirect
    require_once 'classes/RoleAccess.php';

    if ($userRole === 'student') {
        redirect('student/index.php');
    } elseif ($userRole === 'super_admin' || $userRole === 'admin') {
        redirect(ADMIN_URL . '/dashboard.php');
    } elseif (RoleAccess::isStaffRole($userRole)) {
        // All staff roles go to unified staff panel
        redirect('staff/index.php');
    } else {
        // Default to admin for unknown roles
        redirect(ADMIN_URL . '/dashboard.php');
    }
}

$error = '';
$success = '';

if ($_POST) {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    // Enhanced validation
    $errors = [];

    if (empty($username)) {
        $errors[] = 'Username or email is required';
    }

    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 3) {
        $errors[] = 'Password must be at least 3 characters long';
    }

    if (empty($errors)) {
        $result = $auth->login($username, $password, $remember);
        if ($result['success']) {
            // Redirect based on user role
            $userRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'admin';

            // Use RoleAccess to determine redirect
            require_once 'classes/RoleAccess.php';

            if ($userRole === 'student') {
                redirect('student/index.php');
            } elseif ($userRole === 'super_admin' || $userRole === 'admin') {
                redirect(ADMIN_URL . '/dashboard.php');
            } elseif (RoleAccess::isStaffRole($userRole)) {
                // All staff roles go to unified staff panel
                redirect('staff/index.php');
            } else {
                // Default to admin for unknown roles
                redirect(ADMIN_URL . '/dashboard.php');
            }
        } else {
            // Enhanced error messages based on login result
            $loginError = $result['message'];

            if (strpos(strtolower($loginError), 'invalid') !== false) {
                $error = '  Invalid username/email or password. Please check your credentials and try again.';
            } elseif (strpos(strtolower($loginError), 'locked') !== false) {
                $error = 'Your account has been temporarily locked due to too many failed login attempts. Please try again later or contact support.';
            } elseif (strpos(strtolower($loginError), 'suspended') !== false) {
                $error = 'Your account has been suspended. Please contact the administrator for assistance.';
            } else {
                $error = 'Login failed. ' . $loginError . ' Please try again or contact support if the problem persists.';
            }
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$flash = getFlashMessage();
if ($flash) {
    if ($flash['type'] === 'error') {
        $error = is_array($flash['message']) ? implode(' ', $flash['message']) : $flash['message'];
    } else {
        $success = is_array($flash['message']) ? implode(' ', $flash['message']) : $flash['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/ines.png">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script src="assets/js/main.js"></script>
    <style>
        body {
            background: url('uploads/imag.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            margin: 0;
            padding: 0;
        }

        /* Split layout container */
        .auth-layout {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Left side content */
        .auth-left {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            z-index: 2;
        }

        .welcome-content {
            text-align: center;
            color: var(--white);
            max-width: 500px;
            animation: fadeInUp 1s ease-out 0.3s both;
        }

        .welcome-content h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7);
            color: var(--secondary-yellow);
            animation: slideInLeft 1s ease-out 0.5s both;
        }

        .welcome-content p {
            font-size: clamp(1.1rem, 2.5vw, 1.5rem);
            margin-bottom: 2rem;
            opacity: 0.8;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
            line-height: 1.6;
            animation: fadeInUp 1s ease-out 0.7s both;
        }

        .welcome-features {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            animation: fadeInUp 1s ease-out 0.9s both;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 1.1rem;
            opacity: 0.8;
            animation: slideInRight 0.8s ease-out 1.1s both;
        }

        .feature-item:nth-child(1) {
            animation-delay: 1.1s;
        }

        .feature-item:nth-child(2) {
            animation-delay: 1.3s;
        }

        .feature-item:nth-child(3) {
            animation-delay: 1.5s;
        }

        .feature-item i {
            color: var(--secondary-yellow);
            font-size: 1.5rem;
            width: 24px;
        }

        /* Animation keyframes */
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInLeft {
            0% {
                opacity: 0;
                transform: translateX(-50px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            0% {
                opacity: 0;
                transform: translateX(50px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Right side form */
        .auth-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            z-index: 2;
        }

        /* Overlay to make text more readable */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 1;
        }

        .back-home {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-green);
            border: none;
            border-radius: var(--border-radius);
            padding: 10px 15px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: var(--transition);
            z-index: 10;
        }

        .back-home:hover {
            background: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            width: 100%;
            max-width: 420px;
            margin: 2rem;
            position: relative;
            z-index: 2;
        }

        .login-header {
            background: var(--primary-green);
            color: var(--white);
            padding: 2rem;
            text-align: center;
        }

        .login-header .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
            justify-content: center;
        }

        .logo-image {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .logo-text {
            text-align: center;
        }

        .logo-text h1 {
            color: var(--white);
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .logo-text p {
            color: var(--white);
            font-size: 0.9rem;
            margin: 0.25rem 0 0 0;
            opacity: 0.9;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .login-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.875rem;
        }

        .login-body {
            padding: 2rem;
        }

        .form-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .form-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--medium-gray);
            z-index: 2;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--medium-gray);
            z-index: 2;
        }

        .password-toggle:hover {
            color: var(--primary-green);
        }

        .form-control {
            padding-left: 3rem;
            height: 50px;
            border: 2px solid var(--border-color);
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .forgot-password {
            color: var(--primary-green);
            text-decoration: none;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .login-btn {
            width: 100%;
            height: 50px;
            background: var(--primary-green);
            border: none;
            color: var(--white);
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 1rem;
        }

        .login-btn:hover {
            background: var(--primary-green-dark);
        }

        .login-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .register-section {
            text-align: center;
            margin: 1.5rem 0 1rem 0;
        }

        .register-prompt {
            font-size: 0.875rem;
            color: var(--medium-gray);
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .create-account-link {
            color: var(--primary-green);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.2);
        }

        .create-account-link:hover {
            color: var(--primary-green-dark);
            background: rgba(40, 167, 69, 0.15);
            border-color: rgba(40, 167, 69, 0.3);
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
        }

        .create-account-link i {
            font-size: 0.75rem;
            transition: var(--transition);
        }

        .create-account-link:hover i {
            transform: scale(1.1);
        }

        .google-btn-top {
            width: 100%;
            height: 50px;
            background: #ffffff;
            border: 2px solid #dadce0;
            color: #3c4043;
            font-size: 1rem;
            font-weight: 500;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .google-btn-top:hover {
            background: #f8f9fa;
            border-color: #c4c7c5;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            transform: translateY(-1px);
        }

        .google-btn-top i {
            color: #4285f4;
            font-size: 1.1rem;
        }

        .alert {
            margin-bottom: 1.5rem;
            padding: 1rem 1.25rem;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            position: relative;
            overflow: hidden;
            animation: slideDown 0.3s ease-out;
            border-left: 4px solid;
            box-shadow: var(--shadow-sm);
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 100%);
            pointer-events: none;
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.05) 100%);
            border-left-color: #dc3545;
            color: #721c24;
            border: 1px solid rgba(220, 53, 69, 0.2);
        }

        .alert-danger i {
            color: #dc3545;
            margin-right: 0.5rem;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(40, 167, 69, 0.05) 100%);
            border-left-color: var(--primary-green);
            color: var(--primary-green-dark);
            border: 1px solid rgba(40, 167, 69, 0.2);
        }

        .alert-success i {
            color: var(--primary-green);
            margin-right: 0.5rem;
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(23, 162, 184, 0.1) 0%, rgba(23, 162, 184, 0.05) 100%);
            border-left-color: #17a2b8;
            color: #0c5460;
            border: 1px solid rgba(23, 162, 184, 0.2);
        }

        .alert-info i {
            color: #17a2b8;
            margin-right: 0.5rem;
        }

        .alert-warning {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.1) 0%, rgba(255, 193, 7, 0.05) 100%);
            border-left-color: #ffc107;
            color: #856404;
            border: 1px solid rgba(255, 193, 7, 0.2);
        }

        .alert-warning i {
            color: #856404;
            margin-right: 0.5rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert .alert-content {
            display: flex;
            align-items: flex-start;
            position: relative;
            z-index: 2;
        }

        .alert .alert-close {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: none;
            border: none;
            cursor: pointer;
            color: inherit;
            opacity: 0.6;
            font-size: 1rem;
            padding: 0.25rem;
            line-height: 1;
        }

        .alert .alert-close:hover {
            opacity: 1;
        }

        .field-error {
            color: #dc3545;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            margin-left: 3rem;
            display: flex;
            align-items: center;
            animation: fadeIn 0.2s ease-out;
        }

        .field-error i {
            margin-right: 0.25rem;
            font-size: 0.625rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .login-footer {
            background: var(--light-gray);
            padding: 1.5rem 2rem;
            text-align: center;
            font-size: 0.875rem;
            color: var(--medium-gray);
        }

        .footer-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .back-home-link {
            color: #ffc107;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 2px solid #ffc107;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(255, 193, 7, 0.2);
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .back-home-link:hover {
            color: #212529;
            background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);
            border-color: #e0a800;
            transform: translateY(-1px) scale(1.05);
            box-shadow: 0 4px 20px rgba(255, 193, 7, 0.4);
        }

        .back-home-link:active {
            transform: translateY(-1px) scale(1.02);
            box-shadow: 0 2px 12px rgba(255, 193, 7, 0.3);
        }

        .back-home-link i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }

        .back-home-link:hover i {
            transform: rotate(-1deg);
        }

        .password-toggle:hover {
            color: var(--primary-green);
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
            text-align: center;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-color);
        }

        .divider span {
            padding: 0 1rem;
            color: var(--medium-gray);
            font-size: 0.875rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .auth-layout {
                flex-direction: column;
            }
            
            .auth-left {
                display: none; /* Hide left content on mobile */
            }
            
            .auth-right {
                flex: 1;
                padding: 1rem;
            }
            
            .login-container {
                margin: 1rem;
            }

            .login-header,
            .login-body {
                padding: 1.5rem;
            }

            .login-header .logo {
                flex-direction: column;
                gap: 0.75rem;
            }

            .logo-image {
                width: 50px;
                height: 50px;
            }

            .logo-text h1 {
                font-size: 1.25rem;
            }

            .logo-text p {
                font-size: 0.8rem;
            }

            .register-prompt {
                font-size: 0.8rem;
                flex-direction: column;
                gap: 0.5rem;
            }

            .create-account-link {
                padding: 0.625rem 1.25rem;
                font-size: 0.875rem;
            }

            .login-footer {
                padding: 1rem;
            }

            .footer-content {
                gap: 0.75rem;
            }

            .back-home-link {
                padding: 0.625rem 1.25rem;
                font-size: 0.85rem;
                margin-top: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-layout">
        <!-- Left Side Content -->
        <div class="auth-left">
            <div class="welcome-content">
                <h1>Welcome Back</h1>
                <p>Sign in to access your INES Attendance Management System account and manage your academic activities.</p>
                
                <div class="welcome-features">
                    <div class="feature-item">
                        <i class="fas fa-calendar-check"></i>
                        <span>Track attendance effortlessly</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span>View detailed analytics</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-users"></i>
                        <span>Connect with your community</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side Form -->
        <div class="auth-right">

    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <img src="uploads/ines.png" alt="INES AMS Logo" class="logo-image">
                <div class="logo-text">
                    <h1>INES AMS</h1>
                </div>
            </div>
        </div>

        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger" id="error-alert">
                    <button type="button" class="alert-close" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="alert-content">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div><?php echo nl2br(htmlspecialchars($error)); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" id="success-alert">
                    <button type="button" class="alert-close" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="alert-content">
                        <i class="fas fa-check-circle"></i>
                        <div><?php echo nl2br(htmlspecialchars($success)); ?></div>
                </div>
            <?php endif; ?>

            <!-- Google Sign-In Button -->
            <div id="g_id_onload"
                 data-client_id="<?php echo htmlspecialchars(getSetting('google_client_id') ?: GOOGLE_CLIENT_ID); ?>"
                 data-login_uri="<?php echo htmlspecialchars(appUrl('oauth/google.php')); ?>"
                 data-auto_prompt="false">
            </div>

            <div class="g_id_signin"
                 data-type="standard"
                 data-size="large"
                 data-theme="outline"
                 data-text="continue_with"
                 data-shape="rectangular"
                 data-logo_alignment="left">
            </div>
            
            <div class="divider">
                <span>or</span>
            </div>


            <form id="login-form" method="POST" action="">
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" class="form-control" placeholder="Username or Email"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Password" required>
                    <i class="fas fa-eye password-toggle" onclick="togglePassword()"></i>
                </div>

                <div class="remember-forgot">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" value="1">
                        Remember me
                    </label>
                    <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
                </div>

                <button type="submit" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
                
            </form>

            <div class="register-section">
                <p class="register-prompt">
                    Don't have an account?
                    <a href="student/register.php" class="create-account-link">
                        <i class="fas fa-user-plus"></i> Create
                    </a>
                </p>
                    <a href="index.php" class="back-home-link">
                    <i class="fas fa-home"></i> Back to Home
                </a>
           
        </div>

        <div class="login-footer">
            <div class="footer-content">
                <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Password toggle functionality
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle');

            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Enhanced form validation and submission
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('login-form');
            const submitBtn = document.querySelector('.login-btn');
            const usernameField = document.querySelector('input[name="username"]');
            const passwordField = document.querySelector('input[name="password"]');
            const errorContainer = document.querySelector('.alert-danger');

            // Prevent error messages from auto-clearing
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                // Keep alerts visible, only hide when user clicks close button
                // Remove any existing auto-hide timers
            });

            // Real-time validation
            usernameField.addEventListener('blur', function() {
                validateUsername(this);
            });

            usernameField.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    validateUsername(this);
                }
            });

            passwordField.addEventListener('blur', function() {
                validatePassword(this);
            });

            passwordField.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    validatePassword(this);
                }
            });

            function validateUsername(field) {
                const value = field.value.trim();

                if (value === '') {
                    showFieldError(field, 'Username or email is required');
                    return false;
                }

                // Basic email format check if it looks like an email
                if (value.includes('@') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                    showFieldError(field, 'Please enter a valid email address');
                    return false;
                }

                hideFieldError(field);
                return true;
            }

            function validatePassword(field) {
                const value = field.value;

                if (value === '') {
                    showFieldError(field, 'Password is required');
                    return false;
                }

                if (value.length < 3) {
                    showFieldError(field, 'Password must be at least 3 characters long');
                    return false;
                }

                hideFieldError(field);
                return true;
            }

            function showFieldError(field, message) {
                field.classList.add('error');

                // Create or update error message
                let errorDiv = field.parentNode.querySelector('.field-error');
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'field-error';
                    field.parentNode.appendChild(errorDiv);
                }
                errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + message;
            }

            function hideFieldError(field) {
                field.classList.remove('error');
                const errorDiv = field.parentNode.querySelector('.field-error');
                if (errorDiv) {
                    errorDiv.remove();
                }
            }

            // Form submission with validation
            if (form) {
                form.addEventListener('submit', function(e) {
                const usernameValid = validateUsername(usernameField);
                const passwordValid = validatePassword(passwordField);

                if (!usernameValid || !passwordValid) {
                    e.preventDefault();

                    // Clear any existing server error messages only when there are client-side validation errors
                    if (errorContainer) {
                        errorContainer.style.display = 'none';
                    }

                    // Focus on first invalid field
                    if (!usernameValid) {
                        usernameField.focus();
                    } else if (!passwordValid) {
                        passwordField.focus();
                    }

                    return false;
                }

                // Show loading state
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
                submitBtn.disabled = true;

                // Reset after 10 seconds if no response (only for loading state, not error messages)
                setTimeout(() => {
                    submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
                    submitBtn.disabled = false;
                }, 10000);
            });

            // Auto-focus on username field
            usernameField.focus();

            // Enter key handling (only if form exists)
            if (form) {
                document.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        form.submit();
                    }
                });
            }
        });
    </script>
</body>
</html>