<?php
/**
 * Student Settings Page
 * Manage account settings, preferences, and notifications
 */

$pageTitle = 'Settings';
require_once 'includes/header.php';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $security->validateCSRF();
    
    if (isset($_POST['update_preferences'])) {
        // Update notification preferences
        $preferences = [
            'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
            'sms_notifications' => isset($_POST['sms_notifications']) ? 1 : 0,
            'assignment_reminders' => isset($_POST['assignment_reminders']) ? 1 : 0,
            'grade_notifications' => isset($_POST['grade_notifications']) ? 1 : 0,
            'attendance_alerts' => isset($_POST['attendance_alerts']) ? 1 : 0,
            'announcement_notifications' => isset($_POST['announcement_notifications']) ? 1 : 0,
            'theme_preference' => sanitize($_POST['theme_preference'] ?? 'light'),
            'language' => sanitize($_POST['language'] ?? 'en'),
            'timezone' => sanitize($_POST['timezone'] ?? 'UTC')
        ];
        
        // Save preferences to database
        foreach ($preferences as $key => $value) {
            $security->getDatabase()->query(
                "INSERT INTO user_preferences (user_id, preference_key, preference_value) 
                 VALUES (?, ?, ?) 
                 ON DUPLICATE KEY UPDATE preference_value = VALUES(preference_value)",
                [$currentUser['id'], $key, $value]
            );
        }
        
        $security->logActivity('preferences_updated', $preferences);
        setFlashMessage('Preferences updated successfully!', 'success');
        redirect('settings.php');
    }
    
    if (isset($_POST['change_password'])) {
        // Password change logic (already handled in profile.php, but included here for completeness)
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (!password_verify($currentPassword, $currentUser['password'])) {
            setFlashMessage('Current password is incorrect.', 'error');
        } elseif ($newPassword !== $confirmPassword) {
            setFlashMessage('New passwords do not match.', 'error');
        } elseif (strlen($newPassword) < 8) {
            setFlashMessage('New password must be at least 8 characters long.', 'error');
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $result = $security->getDatabase()->update(
                'users',
                ['password' => $hashedPassword, 'updated_at' => date('Y-m-d H:i:s')],
                'id = ?',
                [$currentUser['id']]
            );
            
            if ($result) {
                $security->logActivity('password_changed');
                setFlashMessage('Password changed successfully!', 'success');
                redirect('settings.php');
            } else {
                setFlashMessage('Failed to change password. Please try again.', 'error');
            }
        }
    }
}

// Get current preferences
$currentPreferences = [];
$preferences = $security->getDatabase()->fetchAll(
    "SELECT preference_key, preference_value FROM user_preferences WHERE user_id = ?",
    [$currentUser['id']]
);

foreach ($preferences as $pref) {
    $currentPreferences[$pref['preference_key']] = $pref['preference_value'];
}

// Default values
$defaults = [
    'email_notifications' => 1,
    'sms_notifications' => 0,
    'assignment_reminders' => 1,
    'grade_notifications' => 1,
    'attendance_alerts' => 1,
    'announcement_notifications' => 1,
    'theme_preference' => 'light',
    'language' => 'en',
    'timezone' => 'UTC'
];

foreach ($defaults as $key => $value) {
    if (!isset($currentPreferences[$key])) {
        $currentPreferences[$key] = $value;
    }
}
?>

<div class="settings-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="mb-2">Settings</h2>
                <p class="text-muted mb-0">Manage your account preferences and security settings</p>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Settings Navigation -->
        <div class="col-lg-3">
            <div class="settings-nav">
                <div class="nav flex-column nav-pills" id="settingsTab" role="tablist">
                    <button class="nav-link active" id="notifications-tab" data-bs-toggle="pill" 
                            data-bs-target="#notifications" type="button" role="tab">
                        <i class="fas fa-bell me-2"></i>Notifications
                    </button>
                    <button class="nav-link" id="appearance-tab" data-bs-toggle="pill" 
                            data-bs-target="#appearance" type="button" role="tab">
                        <i class="fas fa-palette me-2"></i>Appearance
                    </button>
                    <button class="nav-link" id="security-tab" data-bs-toggle="pill" 
                            data-bs-target="#security" type="button" role="tab">
                        <i class="fas fa-shield-alt me-2"></i>Security
                    </button>
                    <button class="nav-link" id="privacy-tab" data-bs-toggle="pill" 
                            data-bs-target="#privacy" type="button" role="tab">
                        <i class="fas fa-user-shield me-2"></i>Privacy
                    </button>
                    <button class="nav-link" id="account-tab" data-bs-toggle="pill" 
                            data-bs-target="#account" type="button" role="tab">
                        <i class="fas fa-user-cog me-2"></i>Account
                    </button>
                </div>
            </div>
        </div>

        <!-- Settings Content -->
        <div class="col-lg-9">
            <div class="tab-content" id="settingsTabContent">
                
                <!-- Notifications Tab -->
                <div class="tab-pane fade show active" id="notifications" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-bell text-primary me-2"></i>
                                Notification Preferences
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <?php echo CSRFProtection::field(); ?>
                                <input type="hidden" name="update_preferences" value="1">
                                
                                <div class="notification-section mb-4">
                                    <h6 class="section-title">Delivery Methods</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="email_notifications" 
                                                       name="email_notifications" <?php echo $currentPreferences['email_notifications'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="email_notifications">
                                                    <strong>Email Notifications</strong>
                                                    <br><small class="text-muted">Receive notifications via email</small>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="sms_notifications" 
                                                       name="sms_notifications" <?php echo $currentPreferences['sms_notifications'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="sms_notifications">
                                                    <strong>SMS Notifications</strong>
                                                    <br><small class="text-muted">Receive urgent notifications via SMS</small>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="notification-section mb-4">
                                    <h6 class="section-title">Academic Notifications</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="assignment_reminders" 
                                                       name="assignment_reminders" <?php echo $currentPreferences['assignment_reminders'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="assignment_reminders">
                                                    <strong>Assignment Reminders</strong>
                                                    <br><small class="text-muted">Get reminded about upcoming assignments</small>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="grade_notifications" 
                                                       name="grade_notifications" <?php echo $currentPreferences['grade_notifications'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="grade_notifications">
                                                    <strong>Grade Notifications</strong>
                                                    <br><small class="text-muted">Be notified when grades are posted</small>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="attendance_alerts" 
                                                       name="attendance_alerts" <?php echo $currentPreferences['attendance_alerts'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="attendance_alerts">
                                                    <strong>Attendance Alerts</strong>
                                                    <br><small class="text-muted">Alerts for low attendance</small>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="announcement_notifications" 
                                                       name="announcement_notifications" <?php echo $currentPreferences['announcement_notifications'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="announcement_notifications">
                                                    <strong>Announcements</strong>
                                                    <br><small class="text-muted">New announcements from faculty</small>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" class="btn btn-warning text-dark">
                                        <i class="fas fa-save me-2"></i>Save Preferences
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Appearance Tab -->
                <div class="tab-pane fade" id="appearance" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-palette text-primary me-2"></i>
                                Appearance Settings
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <?php echo CSRFProtection::field(); ?>
                                <input type="hidden" name="update_preferences" value="1">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="theme_preference" class="form-label">Theme</label>
                                            <select class="form-select" id="theme_preference" name="theme_preference">
                                                <option value="light" <?php echo $currentPreferences['theme_preference'] === 'light' ? 'selected' : ''; ?>>Light Theme</option>
                                                <option value="dark" <?php echo $currentPreferences['theme_preference'] === 'dark' ? 'selected' : ''; ?>>Dark Theme</option>
                                                <option value="auto" <?php echo $currentPreferences['theme_preference'] === 'auto' ? 'selected' : ''; ?>>Auto (System)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="language" class="form-label">Language</label>
                                            <select class="form-select" id="language" name="language">
                                                <option value="en" <?php echo $currentPreferences['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                                <option value="es" <?php echo $currentPreferences['language'] === 'es' ? 'selected' : ''; ?>>Spanish</option>
                                                <option value="fr" <?php echo $currentPreferences['language'] === 'fr' ? 'selected' : ''; ?>>French</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="timezone" class="form-label">Timezone</label>
                                            <select class="form-select" id="timezone" name="timezone">
                                                <option value="UTC" <?php echo $currentPreferences['timezone'] === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                                <option value="America/New_York" <?php echo $currentPreferences['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                                                <option value="America/Chicago" <?php echo $currentPreferences['timezone'] === 'America/Chicago' ? 'selected' : ''; ?>>Central Time</option>
                                                <option value="America/Denver" <?php echo $currentPreferences['timezone'] === 'America/Denver' ? 'selected' : ''; ?>>Mountain Time</option>
                                                <option value="America/Los_Angeles" <?php echo $currentPreferences['timezone'] === 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Settings
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Security Tab -->
                <div class="tab-pane fade" id="security" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-shield-alt text-primary me-2"></i>
                                Security Settings
                            </h5>
                        </div>
                        <div class="card-body">
                            <!-- Change Password -->
                            <div class="security-section mb-4">
                                <h6 class="section-title">Change Password</h6>
                                <form method="POST" class="needs-validation" novalidate>
                                    <?php echo CSRFProtection::field(); ?>
                                    <input type="hidden" name="change_password" value="1">
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="current_password" class="form-label">Current Password</label>
                                                <input type="password" class="form-control" id="current_password" 
                                                       name="current_password" required>
                                                <div class="invalid-feedback">Please enter your current password.</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="new_password" class="form-label">New Password</label>
                                                <input type="password" class="form-control" id="new_password" 
                                                       name="new_password" minlength="8" required>
                                                <div class="invalid-feedback">Password must be at least 8 characters.</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                                <input type="password" class="form-control" id="confirm_password" 
                                                       name="confirm_password" minlength="8" required>
                                                <div class="invalid-feedback">Please confirm your password.</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                            
                            <!-- Login Activity -->
                            <div class="security-section">
                                <h6 class="section-title">Recent Login Activity</h6>
                                <div class="activity-list">
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-desktop text-success"></i>
                                        </div>
                                        <div class="activity-info">
                                            <div class="activity-title">Current Session</div>
                                            <div class="activity-details">
                                                <small class="text-muted">
                                                    <?php echo $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Device'; ?>
                                                    • <?php echo $_SERVER['REMOTE_ADDR'] ?? 'Unknown IP'; ?>
                                                    • Active now
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Privacy Tab -->
                <div class="tab-pane fade" id="privacy" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-user-shield text-primary me-2"></i>
                                Privacy Settings
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="privacy-section mb-4">
                                <h6 class="section-title">Profile Visibility</h6>
                                <p class="text-muted">Control who can see your profile information.</p>
                                
                                <div class="privacy-options">
                                    <div class="privacy-item">
                                        <div class="privacy-info">
                                            <strong>Profile Picture</strong>
                                            <br><small class="text-muted">Who can see your profile picture</small>
                                        </div>
                                        <select class="form-select form-select-sm" style="width: auto;">
                                            <option>Everyone</option>
                                            <option>Students & Faculty</option>
                                            <option>Faculty Only</option>
                                        </select>
                                    </div>
                                    
                                    <div class="privacy-item">
                                        <div class="privacy-info">
                                            <strong>Contact Information</strong>
                                            <br><small class="text-muted">Who can see your email and phone</small>
                                        </div>
                                        <select class="form-select form-select-sm" style="width: auto;">
                                            <option>Faculty Only</option>
                                            <option>Students & Faculty</option>
                                            <option>No One</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="privacy-section">
                                <h6 class="section-title">Data & Analytics</h6>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="analytics_consent" checked>
                                    <label class="form-check-label" for="analytics_consent">
                                        <strong>Usage Analytics</strong>
                                        <br><small class="text-muted">Help improve the platform by sharing anonymous usage data</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Tab -->
                <div class="tab-pane fade" id="account" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-user-cog text-primary me-2"></i>
                                Account Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="account-info">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-group">
                                            <label class="info-label">Student ID</label>
                                            <div class="info-value"><?php echo htmlspecialchars($studentData['student_id'] ?? $studentData['id']); ?></div>
                                        </div>
                                        
                                        <div class="info-group">
                                            <label class="info-label">Full Name</label>
                                            <div class="info-value"><?php echo htmlspecialchars($studentData['first_name'] . ' ' . $studentData['last_name']); ?></div>
                                        </div>
                                        
                                        <div class="info-group">
                                            <label class="info-label">Email Address</label>
                                            <div class="info-value"><?php echo htmlspecialchars($studentData['email']); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="info-group">
                                            <label class="info-label">Faculty</label>
                                            <div class="info-value"><?php echo htmlspecialchars($studentData['faculty_name'] ?? 'Not Assigned'); ?></div>
                                        </div>
                                        
                                        <div class="info-group">
                                            <label class="info-label">Department</label>
                                            <div class="info-value"><?php echo htmlspecialchars($studentData['department_name'] ?? 'Not Assigned'); ?></div>
                                        </div>
                                        
                                        <div class="info-group">
                                            <label class="info-label">Class</label>
                                            <div class="info-value"><?php echo htmlspecialchars($studentData['class_name'] ?? 'Not Assigned'); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="account-actions mt-4">
                                <div class="alert alert-info">
                                    <h6 class="alert-heading">Need to update your information?</h6>
                                    <p class="mb-0">To change your personal information, please contact the academic office or use the <a href="profile.php">Profile</a> page for editable fields.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.settings-nav {
    position: sticky;
    top: 20px;
}

.settings-nav .nav-link {
    border-radius: 8px;
    margin-bottom: 0.5rem;
    color: #6c757d;
    border: 1px solid transparent;
    transition: all 0.3s ease;
}

.settings-nav .nav-link:hover {
    background: #f8f9fa;
    color: var(--student-primary);
}

.settings-nav .nav-link.active {
    background: var(--student-primary);
    color: white;
    border-color: var(--student-primary);
}

.section-title {
    color: var(--student-dark);
    font-weight: 600;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

.notification-section {
    padding: 1rem 0;
    border-bottom: 1px solid #e9ecef;
}

.notification-section:last-child {
    border-bottom: none;
}

.form-check-label strong {
    color: var(--student-dark);
}

.security-section {
    padding: 1rem 0;
    border-bottom: 1px solid #e9ecef;
}

.security-section:last-child {
    border-bottom: none;
}

.activity-list {
    max-height: 300px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 0.75rem;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    margin-bottom: 0.5rem;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 0.75rem;
}

.activity-info {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    color: var(--student-dark);
}

.privacy-section {
    padding: 1rem 0;
    border-bottom: 1px solid #e9ecef;
}

.privacy-section:last-child {
    border-bottom: none;
}

.privacy-options {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.privacy-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    background: #f8f9fa;
}

.privacy-info strong {
    color: var(--student-dark);
}

.account-info {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
}

.info-group {
    margin-bottom: 1rem;
}

.info-label {
    font-weight: 600;
    color: #6c757d;
    font-size: 0.9rem;
    display: block;
    margin-bottom: 0.25rem;
}

.info-value {
    color: var(--student-dark);
    font-size: 1rem;
}

@media (max-width: 768px) {
    .settings-nav {
        position: static;
        margin-bottom: 2rem;
    }
    
    .settings-nav .nav {
        flex-direction: row;
        overflow-x: auto;
    }
    
    .settings-nav .nav-link {
        white-space: nowrap;
        margin-right: 0.5rem;
        margin-bottom: 0;
    }
    
    .privacy-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
}
</style>

<script>
// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

// Theme change handler
document.getElementById('theme_preference').addEventListener('change', function() {
    const theme = this.value;
    if (theme === 'dark') {
        document.body.classList.add('dark-theme');
    } else if (theme === 'light') {
        document.body.classList.remove('dark-theme');
    } else {
        // Auto theme - check system preference
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.body.classList.add('dark-theme');
        } else {
            document.body.classList.remove('dark-theme');
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
