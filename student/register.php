<?php
require_once '../config/config.php';

$message = '';
$status = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = sanitize($_POST['first_name'] ?? '');
    $last = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $program = sanitize($_POST['program'] ?? '');

    // Enhanced validation
    $errors = [];

    if (empty($first)) {
        $errors[] = 'First name is required';
    }

    if (empty($last)) {
        $errors[] = 'Last name is required';
    }

    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!isValidEmail($email)) {
        $errors[] = 'Please enter a valid email address';
    }

    if (empty($errors)) {
        $db = new Database();

        // Check if email already exists in registrations
        $existing = $db->fetchRow("SELECT id FROM student_registrations WHERE email = ? AND status != 'rejected'", [$email]);
        if ($existing) {
            $message = 'This email is already registered or pending approval.';
            $status = 'error';
        } else {
            // Create a pending registration
            $db->insert('student_registrations', [
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'phone' => $phone,
                'program' => $program,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // Notify system email
            $systemEmail = getSetting('system_email') ?: SYSTEM_EMAIL_FALLBACK;
            $subject = 'New Student Registration Pending Approval';
            $body = '<p>A new student registration has been submitted and is pending approval:</p>'
                  . '<p><strong>Name:</strong> ' . htmlspecialchars($first . ' ' . $last) . '<br>'
                  . '<strong>Email:</strong> ' . htmlspecialchars($email) . '<br>'
                  . '<strong>Phone:</strong> ' . htmlspecialchars($phone ?: 'Not provided') . '<br>'
                  . '<strong>Program:</strong> ' . htmlspecialchars($program ?: 'Not specified') . '</p>'
                  . '<p>Please login to the admin panel to review and approve this registration.</p>';
            sendEmail($systemEmail, $subject, $body);

            $message = 'Registration submitted successfully! You will receive an email confirmation once your registration is approved by Academics & Registration.';
            $status = 'success';
        }
    } else {
        $message = implode('<br>', $errors);
        $status = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../uploads/ines.png">
    <title>Student Registration - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: url('../uploads/imag.jpg') no-repeat center center fixed;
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
            padding: 12px 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: var(--transition);
            z-index: 10;
            box-shadow: var(--shadow-sm);
        }

        .back-home:hover {
            background: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: var(--primary-green-dark);
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            width: 100%;
            max-width: 480px;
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

        .form-control {
            padding-left: 3rem;
            height: 50px;
            border: 2px solid var(--border-color);
            transition: var(--transition);
            width: 100%;
            border-radius: var(--border-radius);
            padding: 0.75rem 1rem 0.75rem 3rem;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            outline: none;
        }

        .register-btn {
            width: 100%;
            height: 50px;
            background: var(--secondary-yellow);
            border: none;
            color: #212529;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .register-btn:hover {
            background: #e0a800;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .register-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .alert {
            margin-bottom: 1.5rem;
            padding: 1rem;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid #dc3545;
            color: #721c24;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid var(--primary-green);
            color: var(--primary-green-dark);
        }

        .alert-info {
            background: rgba(23, 162, 184, 0.1);
            border: 1px solid #17a2b8;
            color: #0c5460;
        }

        .login-footer {
            background: var(--light-gray);
            padding: 1.5rem 2rem;
            text-align: center;
            font-size: 0.875rem;
            color: var(--medium-gray);
        }

        .back-to-login {
            text-align: center;
            margin-top: 1rem;
        }

        .back-to-login a {
            color: var(--primary-green);
            text-decoration: none;
            font-weight: 500;
        }

        .back-to-login a:hover {
            text-decoration: underline;
        }

        .form-control.error {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }

        .loading {
            display: none;
            text-align: center;
            margin-top: 1rem;
        }

        .loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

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
        }

        @media (max-width: 480px) {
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

            .back-home {
                top: 10px;
                left: 10px;
                padding: 8px 12px;
                font-size: 0.875rem;
            }
        }

        .required-field::after {
            content: ' *';
            color: #dc3545;
            font-weight: bold;
        }

        .form-info {
            background: rgba(23, 162, 184, 0.1);
            border: 1px solid #17a2b8;
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }

        .form-info i {
            color: #17a2b8;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="auth-layout">
        <!-- Left Side Content -->
        <div class="auth-left">
            <div class="welcome-content">
                <h1>Join Our Community</h1>
                <p>Start your academic journey with INES Attendance Management System. Register now to access personalized student features and stay connected with your educational progress.</p>
                
                <div class="welcome-features">
                    <div class="feature-item">
                        <i class="fas fa-user-check"></i>
                        <span>Easy registration process</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-envelope"></i>
                        <span>Email confirmation</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Academic excellence</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side Form -->
        <div class="auth-right">
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <img src="../uploads/ines.png" alt="INES AMS Logo" class="logo-image">
                <div class="logo-text">
                    <h1>Student Registration</h1>
                </div>
            </div>
        </div>

        <div class="login-body">
            <div class="form-info">
                <i class="fas fa-info-circle"></i>
                <strong>Note:</strong> All fields marked with <span style="color: #dc3545;">*</span> are required.
                You will receive an email confirmation once your registration is approved.
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $status === 'success' ? 'success' : ($status === 'error' ? 'danger' : 'info'); ?>">
                    <i class="fas fa-<?php echo $status === 'success' ? 'check-circle' : ($status === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="registration-form">
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input class="form-control" type="text" name="first_name"
                           placeholder="First Name" required
                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                    <label class="required-field" style="position: absolute; top: -20px; left: 3rem; font-size: 0.75rem; color: var(--medium-gray);">First Name</label>
                </div>

                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input class="form-control" type="text" name="last_name"
                           placeholder="Last Name" required
                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                    <label class="required-field" style="position: absolute; top: -20px; left: 3rem; font-size: 0.75rem; color: var(--medium-gray);">Last Name</label>
                </div>

                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input class="form-control" type="email" name="email"
                           placeholder="Email Address" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    <label class="required-field" style="position: absolute; top: -20px; left: 3rem; font-size: 0.75rem; color: var(--medium-gray);">Email</label>
                </div>

                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input class="form-control" type="tel" name="phone"
                           placeholder="Phone Number (Optional)"
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    <label style="position: absolute; top: -20px; left: 3rem; font-size: 0.75rem; color: var(--medium-gray);">Phone</label>
                </div>

                <div class="form-group">
                    <i class="fas fa-graduation-cap"></i>
                    <input class="form-control" type="text" name="program"
                           placeholder="Program/Department (Optional)"
                           value="<?php echo htmlspecialchars($_POST['program'] ?? ''); ?>">
                    <label style="position: absolute; top: -20px; left: 3rem; font-size: 0.75rem; color: var(--medium-gray);">Program</label>
                </div>

                <button class="register-btn" type="submit">
                    <i class="fas fa-paper-plane"></i> Submit Registration
                </button>
            </form>

            <div class="back-to-login">
                <a href="../login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>

        <div class="login-footer">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.registration-form');
            const submitBtn = document.querySelector('.register-btn');
            const inputs = document.querySelectorAll('.form-control');

            // Real-time validation
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    validateField(this);
                });

                input.addEventListener('input', function() {
                    if (this.classList.contains('error')) {
                        validateField(this);
                    }
                });
            });

            function validateField(field) {
                const value = field.value.trim();
                let isValid = true;

                // Required field validation
                if (field.hasAttribute('required') && value === '') {
                    isValid = false;
                }

                // Email validation
                if (field.type === 'email' && value !== '') {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    isValid = emailRegex.test(value);
                }

                // Phone validation (basic)
                if (field.type === 'tel' && value !== '') {
                    const phoneRegex = /^[\+]?[\d\s\-\(\)]{8,}$/;
                    isValid = phoneRegex.test(value);
                }

                if (isValid) {
                    field.classList.remove('error');
                } else {
                    field.classList.add('error');
                }

                return isValid;
            }

            // Form submission with validation
            form.addEventListener('submit', function(e) {
                let isFormValid = true;

                inputs.forEach(input => {
                    if (!validateField(input)) {
                        isFormValid = false;
                    }
                });

                if (!isFormValid) {
                    e.preventDefault();
                    alert('Please correct the highlighted fields.');
                    return false;
                }

                // Show loading state
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                submitBtn.disabled = true;

                // Reset after 10 seconds if no response
                setTimeout(() => {
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Registration';
                    submitBtn.disabled = false;
                }, 10000);
            });

            // Auto-focus on first name field
            document.querySelector('input[name="first_name"]').focus();
        });
    </script>
</body>
</html>


