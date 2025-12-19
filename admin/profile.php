<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Profile Management';
$pageSubtitle = 'Manage your account settings and preferences';

require_once 'includes/header.php';

$db = new Database();
$tab = $_GET['tab'] ?? 'profile';
$message = '';
$messageType = '';

// Get current user data
$currentUser = null;
$userProfile = null;

try {
    $currentUser = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
    
    // Get profile data based on user role
    if ($currentUser['role'] === 'Lecturer') {
        $userProfile = $db->fetchOne("
            SELECT t.*, d.name as department_name, f.name as faculty_name
            FROM lecturers t
            LEFT JOIN departments d ON t.department_id = d.id
            LEFT JOIN faculties f ON t.faculty_id = f.id
            WHERE t.user_id = ?
        ", [$_SESSION['user_id']]);
    } elseif ($currentUser['role'] === 'student') {
        $userProfile = $db->fetchOne("
            SELECT s.*, c.name as class_name, d.name as department_name, f.name as faculty_name
            FROM students s
            LEFT JOIN classes c ON s.class_id = c.id
            LEFT JOIN departments d ON s.department_id = d.id
            LEFT JOIN faculties f ON s.faculty_id = f.id
            WHERE s.user_id = ?
        ", [$_SESSION['user_id']]);
    }
} catch (Exception $e) {
    $currentUser = null;
    $userProfile = null;
}

// Handle form submissions
if ($_POST) {
    try {
        if ($tab === 'profile') {
            // Update basic profile info
            $updateData = [
                'email' => sanitize($_POST['email'])
            ];
            
            if ($db->update('users', $updateData, 'id = ?', [$_SESSION['user_id']])) {
                // Update role-specific profile data
                if ($currentUser['role'] === 'Lecturer') {
                    $profileData = [
                        'first_name' => sanitize($_POST['first_name']),
                        'last_name' => sanitize($_POST['last_name']),
                        'personal_email' => sanitize($_POST['personal_email']),
                        'phone' => sanitize($_POST['phone']),
                        'specialization' => sanitize($_POST['specialization']),
                        'position' => sanitize($_POST['position'])
                    ];
                    $db->update('lecturers', $profileData, 'user_id = ?', [$_SESSION['user_id']]);
                } elseif ($currentUser['role'] === 'student') {
                    $profileData = [
                        'first_name' => sanitize($_POST['first_name']),
                        'last_name' => sanitize($_POST['last_name']),
                        'personal_email' => sanitize($_POST['personal_email']),
                        'phone' => sanitize($_POST['phone'])
                    ];
                    $db->update('students', $profileData, 'user_id = ?', [$_SESSION['user_id']]);
                }
                
                $message = 'Profile updated successfully';
                $messageType = 'success';
                
                // Refresh data
                $currentUser = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
                if ($currentUser['role'] === 'Lecturer') {
                    $userProfile = $db->fetchOne("
                        SELECT t.*, d.name as department_name, f.name as faculty_name
                        FROM lecturers t
                        LEFT JOIN departments d ON t.department_id = d.id
                        LEFT JOIN faculties f ON t.faculty_id = f.id
                        WHERE t.user_id = ?
                    ", [$_SESSION['user_id']]);
                } elseif ($currentUser['role'] === 'student') {
                    $userProfile = $db->fetchOne("
                        SELECT s.*, c.name as class_name, d.name as department_name, f.name as faculty_name
                        FROM students s
                        LEFT JOIN classes c ON s.class_id = c.id
                        LEFT JOIN departments d ON s.department_id = d.id
                        LEFT JOIN faculties f ON s.faculty_id = f.id
                        WHERE s.user_id = ?
                    ", [$_SESSION['user_id']]);
                }
            }
        } elseif ($tab === 'password') {
            // Change password
            $currentPassword = $_POST['current_password'];
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            if (!password_verify($currentPassword, $currentUser['password'])) {
                $message = 'Current password is incorrect';
                $messageType = 'error';
            } elseif ($newPassword !== $confirmPassword) {
                $message = 'New passwords do not match';
                $messageType = 'error';
            } elseif (strlen($newPassword) < 6) {
                $message = 'Password must be at least 6 characters long';
                $messageType = 'error';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($db->update('users', ['password' => $hashedPassword], 'id = ?', [$_SESSION['user_id']])) {
                    $message = 'Password changed successfully';
                    $messageType = 'success';
                }
            }
        } elseif ($tab === 'preferences') {
            // Update preferences (store in JSON format)
            $preferences = [
                'theme' => sanitize($_POST['theme']),
                'language' => sanitize($_POST['language']),
                'timezone' => sanitize($_POST['timezone']),
                'notifications' => [
                    'email' => isset($_POST['email_notifications']),
                    'sms' => isset($_POST['sms_notifications']),
                    'push' => isset($_POST['push_notifications'])
                ],
                'dashboard_widgets' => $_POST['dashboard_widgets'] ?? []
            ];
            
            if ($db->update('users', ['preferences' => json_encode($preferences)], 'id = ?', [$_SESSION['user_id']])) {
                $message = 'Preferences updated successfully';
                $messageType = 'success';
                $currentUser['preferences'] = json_encode($preferences);
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Parse preferences
$preferences = json_decode($currentUser['preferences'] ?? '{}', true) ?: [];
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Tab Navigation -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?tab=profile" class="btn btn-<?php echo $tab === 'profile' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-user"></i> Profile
            </a>
            <a href="?tab=password" class="btn btn-<?php echo $tab === 'password' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-lock"></i> Password
            </a>
            <a href="?tab=preferences" class="btn btn-<?php echo $tab === 'preferences' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-cog"></i> Preferences
            </a>
            <a href="?tab=activity" class="btn btn-<?php echo $tab === 'activity' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-history"></i> Activity
            </a>
        </div>
    </div>
</div>

<?php if ($tab === 'profile'): ?>
<!-- Profile Tab -->
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="profile-avatar mb-3">
                    <img src="<?php echo $userProfile['photo'] ?? '../assets/img/default-avatar.svg'; ?>" 
                         class="rounded-circle" width="120" height="120" style="object-fit: cover;">
                </div>
                <h5><?php echo htmlspecialchars(($userProfile['first_name'] ?? '') . ' ' . ($userProfile['last_name'] ?? '')); ?></h5>
                <p class="text-muted"><?php echo ucfirst($currentUser['role']); ?></p>
                
                <?php if ($userProfile): ?>
                <div class="profile-info mt-3">
                    <?php if ($currentUser['role'] === 'Lecturer'): ?>
                        <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($userProfile['badge_id'] ?? 'N/A'); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($userProfile['department_name'] ?? 'N/A'); ?></p>
                        <p><strong>Faculty:</strong> <?php echo htmlspecialchars($userProfile['faculty_name'] ?? 'N/A'); ?></p>
                    <?php elseif ($currentUser['role'] === 'student'): ?>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($userProfile['student_id'] ?? 'N/A'); ?></p>
                        <p><strong>Class:</strong> <?php echo htmlspecialchars($userProfile['class_name'] ?? 'N/A'); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($userProfile['department_name'] ?? 'N/A'); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="mt-3">
                    <span class="badge badge-<?php echo $currentUser['status'] === 'active' ? 'success' : 'warning'; ?>">
                        <?php echo ucfirst($currentUser['status']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-edit text-primary"></i> Edit Profile
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" 
                                       value="<?php echo htmlspecialchars($userProfile['first_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" 
                                       value="<?php echo htmlspecialchars($userProfile['last_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">School Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Personal Email</label>
                                <input type="email" class="form-control" name="personal_email" 
                                       value="<?php echo htmlspecialchars($userProfile['personal_email'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="phone" 
                                       value="<?php echo htmlspecialchars($userProfile['phone'] ?? ''); ?>">
                            </div>
                            
                            <?php if ($currentUser['role'] === 'Lecturer'): ?>
                            <div class="form-group mb-3">
                                <label class="form-label">Specialization</label>
                                <input type="text" class="form-control" name="specialization" 
                                       value="<?php echo htmlspecialchars($userProfile['specialization'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Position</label>
                                <input type="text" class="form-control" name="position" 
                                       value="<?php echo htmlspecialchars($userProfile['position'] ?? ''); ?>">
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'password'): ?>
<!-- Password Tab -->
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-lock text-primary"></i> Change Password
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" class="form-control" name="new_password" required minlength="6">
                        <small class="form-text text-muted">Password must be at least 6 characters long</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" required minlength="6">
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'preferences'): ?>
<!-- Preferences Tab -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-cog text-primary"></i> System Preferences
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-secondary mb-3">Appearance</h6>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Theme</label>
                                <select class="form-control" name="theme">
                                    <option value="light" <?php echo ($preferences['theme'] ?? 'light') === 'light' ? 'selected' : ''; ?>>Light</option>
                                    <option value="dark" <?php echo ($preferences['theme'] ?? '') === 'dark' ? 'selected' : ''; ?>>Dark</option>
                                    <option value="auto" <?php echo ($preferences['theme'] ?? '') === 'auto' ? 'selected' : ''; ?>>Auto</option>
                                </select>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Language</label>
                                <select class="form-control" name="language">
                                    <option value="en" <?php echo ($preferences['language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>English</option>
                                    <option value="fr" <?php echo ($preferences['language'] ?? '') === 'fr' ? 'selected' : ''; ?>>French</option>
                                    <option value="rw" <?php echo ($preferences['language'] ?? '') === 'rw' ? 'selected' : ''; ?>>Kinyarwanda</option>
                                </select>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Timezone</label>
                                <select class="form-control" name="timezone">
                                    <option value="Africa/Kigali" <?php echo ($preferences['timezone'] ?? 'Africa/Kigali') === 'Africa/Kigali' ? 'selected' : ''; ?>>Africa/Kigali</option>
                                    <option value="UTC" <?php echo ($preferences['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-secondary mb-3">Notifications</h6>
                            
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" name="email_notifications" 
                                       <?php echo ($preferences['notifications']['email'] ?? true) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Email Notifications</label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" name="sms_notifications" 
                                       <?php echo ($preferences['notifications']['sms'] ?? false) ? 'checked' : ''; ?>>
                                <label class="form-check-label">SMS Notifications</label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" name="push_notifications" 
                                       <?php echo ($preferences['notifications']['push'] ?? true) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Push Notifications</label>
                            </div>
                            
                            <h6 class="text-secondary mb-3 mt-4">Dashboard Widgets</h6>
                            
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" name="dashboard_widgets[]" value="attendance" 
                                       <?php echo in_array('attendance', $preferences['dashboard_widgets'] ?? ['attendance', 'stats']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Attendance Summary</label>
                            </div>
                            
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" name="dashboard_widgets[]" value="stats" 
                                       <?php echo in_array('stats', $preferences['dashboard_widgets'] ?? ['attendance', 'stats']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Statistics Cards</label>
                            </div>
                            
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" name="dashboard_widgets[]" value="recent" 
                                       <?php echo in_array('recent', $preferences['dashboard_widgets'] ?? []) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Recent Activities</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Preferences
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">Account Information</h6>
            </div>
            <div class="card-body">
                <div class="account-info">
                    <p><strong>Account Created:</strong><br>
                    <small class="text-muted"><?php echo date('M j, Y', strtotime($currentUser['created_at'])); ?></small></p>
                    
                    <p><strong>Last Login:</strong><br>
                    <small class="text-muted"><?php echo $currentUser['last_login'] ? date('M j, Y g:i A', strtotime($currentUser['last_login'])) : 'Never'; ?></small></p>
                    
                    <p><strong>Account Status:</strong><br>
                    <span class="badge badge-<?php echo $currentUser['status'] === 'active' ? 'success' : 'warning'; ?>">
                        <?php echo ucfirst($currentUser['status']); ?>
                    </span></p>
                    
                    <p><strong>Role:</strong><br>
                    <span class="badge badge-primary"><?php echo ucfirst($currentUser['role']); ?></span></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Activity Tab -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-history text-primary"></i> Recent Activity
        </h5>
    </div>
    <div class="card-body">
        <div class="activity-timeline">
            <div class="activity-item">
                <div class="activity-icon bg-success">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="activity-content">
                    <h6>Logged in</h6>
                    <small class="text-muted"><?php echo $currentUser['last_login'] ? timeAgo($currentUser['last_login']) : 'Never'; ?></small>
                </div>
            </div>
            
            <div class="activity-item">
                <div class="activity-icon bg-info">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div class="activity-content">
                    <h6>Profile updated</h6>
                    <small class="text-muted"><?php echo timeAgo($currentUser['updated_at'] ?? $currentUser['created_at']); ?></small>
                </div>
            </div>
            
            <div class="activity-item">
                <div class="activity-icon bg-primary">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="activity-content">
                    <h6>Account created</h6>
                    <small class="text-muted"><?php echo timeAgo($currentUser['created_at']); ?></small>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.profile-avatar img {
    border: 3px solid #e9ecef;
}

.profile-info p {
    margin-bottom: 0.5rem;
}

.activity-timeline {
    position: relative;
}

.activity-item {
    display: flex;
    align-items: center;
    margin-bottom: 1.5rem;
    position: relative;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 1rem;
}

.activity-content h6 {
    margin-bottom: 0.25rem;
}

.account-info p {
    margin-bottom: 1rem;
}
</style>

<?php
require_once 'includes/footer.php';
?>
