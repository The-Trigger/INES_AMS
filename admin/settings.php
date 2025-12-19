<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'System Settings';
$pageSubtitle = 'Configure system-wide settings and preferences';

require_once 'includes/header.php';

// Check super admin access
if (!hasRole(['super_admin'])) {
    redirect('dashboard.php');
}

$db = new Database();
$tab = $_GET['tab'] ?? 'general';
$message = '';
$messageType = '';

// Handle hero image removal
if (isset($_GET['remove_hero_image']) && $_GET['remove_hero_image'] == '1') {
    $oldImage = getLocalSetting('hero_background_image');
    if ($oldImage && file_exists('../' . $oldImage)) {
        unlink('../' . $oldImage);
    }
    
    $db->query("DELETE FROM settings WHERE setting_key = 'hero_background_image'");
    $message = 'Hero background image removed successfully';
    $messageType = 'success';
    
    // Redirect to prevent refresh
    header('Location: ?tab=general');
    exit;
}

// Handle form submissions
if ($_POST) {
    try {
        if ($tab === 'general') {
            // Handle hero background image upload
            $heroBackgroundImage = getLocalSetting('hero_background_image');
            if (isset($_FILES['hero_background_image']) && $_FILES['hero_background_image']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!in_array($_FILES['hero_background_image']['type'], $allowedTypes)) {
                    throw new Exception('Invalid file type. Only JPG, PNG, and WebP images are allowed.');
                }
                
                if ($_FILES['hero_background_image']['size'] > $maxSize) {
                    throw new Exception('File size too large. Maximum size is 5MB.');
                }
                
                $uploadDir = '../uploads/hero/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileName = 'hero_bg_' . time() . '.' . pathinfo($_FILES['hero_background_image']['name'], PATHINFO_EXTENSION);
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['hero_background_image']['tmp_name'], $uploadPath)) {
                    $heroBackgroundImage = 'uploads/hero/' . $fileName;
                    
                    // Delete old image if exists
                    $oldImage = getLocalSetting('hero_background_image');
                    if ($oldImage && file_exists('../' . $oldImage)) {
                        unlink('../' . $oldImage);
                    }
                } else {
                    throw new Exception('Failed to upload image.');
                }
            }
            
            $settings = [
                'school_name' => sanitize($_POST['school_name']),
                'site_name' => sanitize($_POST['site_name']),
                'academic_year' => sanitize($_POST['academic_year']),
                'default_required_amount' => (float)$_POST['default_required_amount'],
                'attendance_threshold' => (int)$_POST['attendance_threshold'],
                'currency' => sanitize($_POST['currency']),
                'timezone' => sanitize($_POST['timezone']),
                'email' => sanitize($_POST['email']),
                'phone' => sanitize($_POST['phone']),
                'address' => sanitize($_POST['address']),
                'hero_background_image' => $heroBackgroundImage
            ];
            
            foreach ($settings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (:setting_key, :setting_value) 
                     ON DUPLICATE KEY UPDATE setting_value = :update_value",
                    [
                        ':setting_key' => $key,
                        ':setting_value' => $value,
                        ':update_value' => $value
                    ]
                );
            }
            
        } elseif ($tab === 'seo') {
            $seoSettings = [
                'site_title' => sanitize($_POST['site_title']),
                'site_description' => sanitize($_POST['site_description']),
                'site_keywords' => sanitize($_POST['site_keywords']),
                'og_title' => sanitize($_POST['og_title']),
                'og_description' => sanitize($_POST['og_description']),
                'twitter_handle' => sanitize($_POST['twitter_handle'])
            ];
            
            foreach ($seoSettings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (:setting_key, :setting_value) 
                     ON DUPLICATE KEY UPDATE setting_value = :update_value",
                    [
                        ':setting_key' => $key,
                        ':setting_value' => $value,
                        ':update_value' => $value
                    ]
                );
            }
            
        } elseif ($tab === 'attendance') {
            // Handle attendance method settings (existing)
            $attendanceSettings = [
                'rfid_enabled' => isset($_POST['rfid_enabled']) ? 1 : 0,
                'fingerprint_enabled' => isset($_POST['fingerprint_enabled']) ? 1 : 0,
                'qr_enabled' => isset($_POST['qr_enabled']) ? 1 : 0,
                'manual_enabled' => isset($_POST['manual_enabled']) ? 1 : 0,
                'student_rfid' => isset($_POST['student_rfid']) ? 1 : 0,
                'student_fingerprint' => isset($_POST['student_fingerprint']) ? 1 : 0,
                'student_qr' => isset($_POST['student_qr']) ? 1 : 0,
                'Lecturer_rfid' => isset($_POST['Lecturer_rfid']) ? 1 : 0,
                'Lecturer_fingerprint' => isset($_POST['Lecturer_fingerprint']) ? 1 : 0,
                'Lecturer_qr' => isset($_POST['Lecturer_qr']) ? 1 : 0,
                'iot_endpoint' => sanitize($_POST['iot_endpoint']),
                'server_url' => sanitize($_POST['server_url'])
            ];
            
            foreach ($attendanceSettings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (:setting_key, :setting_value) 
                     ON DUPLICATE KEY UPDATE setting_value = :update_value",
                    [
                        ':setting_key' => $key,
                        ':setting_value' => $value,
                        ':update_value' => $value
                    ]
                );
            }
            
            // Handle attendance time settings (new)
            $timeSettings = [
                'exam_present_before' => (int)$_POST['exam_present_before'],
                'exam_present_after' => (int)$_POST['exam_present_after'],
                'exam_late_start' => (int)$_POST['exam_late_start'],
                'class_present_before' => (int)$_POST['class_present_before'],
                'class_present_after' => (int)$_POST['class_present_after'],
                'class_late_start' => (int)$_POST['class_late_start'],
                'event_present_before' => (int)$_POST['event_present_before'],
                'event_present_after' => (int)$_POST['event_present_after'],
                'event_late_start' => (int)$_POST['event_late_start']
            ];
            
            // Update attendance_settings table
            $db->update('attendance_settings', [
                'present_before_minutes' => $timeSettings['exam_present_before'],
                'present_after_minutes' => $timeSettings['exam_present_after'],
                'late_start_minutes' => $timeSettings['exam_late_start']
            ], 'setting_type = ?', ['exam']);
            
            $db->update('attendance_settings', [
                'present_before_minutes' => $timeSettings['class_present_before'],
                'present_after_minutes' => $timeSettings['class_present_after'],
                'late_start_minutes' => $timeSettings['class_late_start']
            ], 'setting_type = ?', ['class']);
            
            $db->update('attendance_settings', [
                'present_before_minutes' => $timeSettings['event_present_before'],
                'present_after_minutes' => $timeSettings['event_present_after'],
                'late_start_minutes' => $timeSettings['event_late_start']
            ], 'setting_type = ?', ['event']);
            
            // Also save to settings table for backup
            foreach ($timeSettings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (:setting_key, :setting_value) 
                     ON DUPLICATE KEY UPDATE setting_value = :update_value",
                    [
                        ':setting_key' => $key,
                        ':setting_value' => $value,
                        ':update_value' => $value
                    ]
                );
            }
            
        } elseif ($tab === 'notices') {
            $noticeSettings = [
                'notice_edit_days_limit' => (int)$_POST['notice_edit_days_limit'],
                'notice_delete_days_limit' => (int)$_POST['notice_delete_days_limit']
            ];
            
            foreach ($noticeSettings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (:setting_key, :setting_value) 
                     ON DUPLICATE KEY UPDATE setting_value = :update_value",
                    [
                        ':setting_key' => $key,
                        ':setting_value' => $value,
                        ':update_value' => $value
                    ]
                );
            }
        }
        
        $message = 'Settings updated successfully';
        $messageType = 'success';
        
    } catch (Exception $e) {
        $message = 'Error updating settings: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get current settings
$currentSettings = [];
try {
    $settings = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
    foreach ($settings as $setting) {
        $currentSettings[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (Exception $e) {
    // Settings table might not exist or is empty - use defaults
    error_log('Settings table error: ' . $e->getMessage());
    $currentSettings = [];
}

// Default values
$defaults = [
    'school_name' => 'INES Attendance Management System',
    'site_name' => 'INES AMS',
    'academic_year' => getCurrentAcademicYear(),
    'default_required_amount' => 500000,
    'attendance_threshold' => 75,
    'currency' => 'RWF',
    'timezone' => 'Africa/Kigali',
    'email' => 'info@ines.ac.rw',
    'phone' => '+250 788 123 456',
    'address' => 'Musanze, Rwanda',
    'site_title' => 'INES - Leading Technology University',
    'site_description' => 'Institut d\'Enseignement Supérieur de Ruhengeri - Leading technology university in Rwanda',
    'rfid_enabled' => 1,
    'fingerprint_enabled' => 1,
    'qr_enabled' => 1,
    'manual_enabled' => 1,
    'student_rfid' => 1,
    'student_fingerprint' => 1,
    'student_qr' => 1,
    'Lecturer_rfid' => 1,
    'Lecturer_fingerprint' => 1,
    'Lecturer_qr' => 1,
    'iot_endpoint' => 'http://localhost:3000/api/attendance',
    'server_url' => 'http://localhost/INES',
    'notice_edit_days_limit' => 3,
    'notice_delete_days_limit' => 3
];

function getLocalSetting($key, $default = '') {
    global $currentSettings, $defaults;
    return $currentSettings[$key] ?? $defaults[$key] ?? $default;
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="container-fluid">
<!-- Settings Navigation -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <ul class="nav nav-pills nav-justified">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'general' ? 'active' : ''; ?>" href="?tab=general">
                            <i class="fas fa-cog"></i>
                            General Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'seo' ? 'active' : ''; ?>" href="?tab=seo">
                            <i class="fas fa-search"></i>
                            Public SEO
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'attendance' ? 'active' : ''; ?>" href="?tab=attendance">
                            <i class="fas fa-fingerprint"></i>
                            Attendance Methods
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'notices' ? 'active' : ''; ?>" href="?tab=notices">
                            <i class="fas fa-bullhorn"></i>
                            Notice Settings
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Settings Content -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $tab === 'general' ? 'cog' : ($tab === 'seo' ? 'search' : ($tab === 'attendance' ? 'fingerprint' : 'bullhorn')); ?> text-primary"></i>
            <?php 
            echo $tab === 'general' ? 'General Settings' : 
                ($tab === 'seo' ? 'Public Website SEO' : 
                ($tab === 'attendance' ? 'Attendance Methods Configuration' : 'Notice Management Settings'));
            ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" class="settings-form" enctype="multipart/form-data">
            <?php if ($tab === 'general'): ?>
            <!-- General Settings -->
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">School Information</h6>
                    
                    <div class="form-group mb-3">
                        <label for="school_name" class="form-label">School Name *</label>
                        <input type="text" class="form-control" id="school_name" name="school_name" 
                               value="<?php echo htmlspecialchars(getLocalSetting('school_name')); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="site_name" class="form-label">Site Name *</label>
                        <input type="text" class="form-control" id="site_name" name="site_name" 
                               value="<?php echo htmlspecialchars(getLocalSetting('site_name')); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="academic_year" class="form-label">Academic Year *</label>
                        <input type="text" class="form-control" id="academic_year" name="academic_year" 
                               value="<?php echo htmlspecialchars(getLocalSetting('academic_year')); ?>" 
                               placeholder="2024-2025" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="email" class="form-label">Contact Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars(getLocalSetting('email')); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="phone" class="form-label">Contact Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars(getLocalSetting('phone')); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars(getLocalSetting('address')); ?></textarea>
                    </div>
                    
                    <h6 class="text-primary mb-3 mt-4">Hero Section</h6>
                    
                    <div class="form-group mb-3">
                        <label for="hero_background_image" class="form-label">Hero Background Image</label>
                        <input type="file" class="form-control" id="hero_background_image" name="hero_background_image" 
                               accept="image/jpeg,image/jpg,image/png,image/webp">
                        <div class="form-text">
                            Upload a background image for the hero section. Recommended size: 1920x800px. Max size: 5MB.
                            Formats: JPG, PNG, WebP.
                        </div>
                        <?php if (getLocalSetting('hero_background_image')): ?>
                            <div class="mt-2">
                                <small class="text-muted">Current image:</small><br>
                                <img src="../<?php echo htmlspecialchars(getLocalSetting('hero_background_image')); ?>" 
                                     alt="Current hero background" 
                                     style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;"
                                     class="mt-1">
                                <br>
                                <small class="text-muted">
                                    <a href="?tab=general&remove_hero_image=1" class="text-danger" 
                                       onclick="return confirm('Are you sure you want to remove the hero background image?')">
                                        <i class="fas fa-trash"></i> Remove current image
                                    </a>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">System Configuration</h6>
                    
                    <div class="form-group mb-3">
                        <label for="default_required_amount" class="form-label">Default Required Amount</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="default_required_amount" 
                                   name="default_required_amount" step="0.01"
                                   value="<?php echo getLocalSetting('default_required_amount'); ?>">
                            <span class="input-group-text"><?php echo getLocalSetting('currency'); ?></span>
                        </div>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="attendance_threshold" class="form-label">Attendance Threshold (%)</label>
                        <input type="number" class="form-control" id="attendance_threshold" 
                               name="attendance_threshold" min="0" max="100"
                               value="<?php echo getLocalSetting('attendance_threshold'); ?>">
                        <small class="form-text text-muted">Minimum attendance percentage required</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="currency" class="form-label">Currency</label>
                        <select class="form-control" id="currency" name="currency">
                            <option value="RWF" <?php echo getLocalSetting('currency') === 'RWF' ? 'selected' : ''; ?>>Rwandan Franc (RWF)</option>
                            <option value="USD" <?php echo getLocalSetting('currency') === 'USD' ? 'selected' : ''; ?>>US Dollar (USD)</option>
                            <option value="EUR" <?php echo getLocalSetting('currency') === 'EUR' ? 'selected' : ''; ?>>Euro (EUR)</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="timezone" class="form-label">Timezone</label>
                        <select class="form-control" id="timezone" name="timezone">
                            <option value="Africa/Kigali" <?php echo getLocalSetting('timezone') === 'Africa/Kigali' ? 'selected' : ''; ?>>Africa/Kigali</option>
                            <option value="UTC" <?php echo getLocalSetting('timezone') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                            <option value="Africa/Nairobi" <?php echo getLocalSetting('timezone') === 'Africa/Nairobi' ? 'selected' : ''; ?>>Africa/Nairobi</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <?php elseif ($tab === 'seo'): ?>
            <!-- SEO Settings -->
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">Basic SEO</h6>
                    
                    <div class="form-group mb-3">
                        <label for="site_title" class="form-label">Site Title</label>
                        <input type="text" class="form-control" id="site_title" name="site_title" 
                               value="<?php echo htmlspecialchars(getLocalSetting('site_title')); ?>">
                        <small class="form-text text-muted">Appears in browser tab and search results</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="site_description" class="form-label">Site Description</label>
                        <textarea class="form-control" id="site_description" name="site_description" 
                                  rows="4"><?php echo htmlspecialchars(getLocalSetting('site_description')); ?></textarea>
                        <small class="form-text text-muted">Brief description for search engines (150-160 characters)</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="site_keywords" class="form-label">Keywords</label>
                        <input type="text" class="form-control" id="site_keywords" name="site_keywords" 
                               value="<?php echo htmlspecialchars(getLocalSetting('site_keywords')); ?>">
                        <small class="form-text text-muted">Comma-separated keywords</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">Social Media</h6>
                    
                    <div class="form-group mb-3">
                        <label for="og_title" class="form-label">Open Graph Title</label>
                        <input type="text" class="form-control" id="og_title" name="og_title" 
                               value="<?php echo htmlspecialchars(getLocalSetting('og_title')); ?>">
                        <small class="form-text text-muted">Title when shared on social media</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="og_description" class="form-label">Open Graph Description</label>
                        <textarea class="form-control" id="og_description" name="og_description" 
                                  rows="3"><?php echo htmlspecialchars(getLocalSetting('og_description')); ?></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="twitter_handle" class="form-label">Twitter Handle</label>
                        <div class="input-group">
                            <span class="input-group-text">@</span>
                            <input type="text" class="form-control" id="twitter_handle" name="twitter_handle" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('twitter_handle')); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <?php elseif ($tab === 'attendance'): ?>
            <!-- Attendance Methods & Time Settings -->
            <div class="row">
                <div class="col-12">
                    <ul class="nav nav-tabs mb-4" id="attendanceSubTabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#methods-tab">
                                <i class="fas fa-fingerprint me-2"></i>Attendance Methods
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#time-settings-tab">
                                <i class="fas fa-clock me-2"></i>Time Settings
                            </a>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="attendanceSubTabsContent">
                        <!-- Attendance Methods Tab -->
                        <div class="tab-pane fade show active" id="methods-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary mb-3">Global Method Settings</h6>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="rfid_enabled" name="rfid_enabled" 
                                               <?php echo getLocalSetting('rfid_enabled') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="rfid_enabled">
                                            <i class="fas fa-id-card text-info"></i> Enable RFID
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="fingerprint_enabled" name="fingerprint_enabled" 
                                               <?php echo getLocalSetting('fingerprint_enabled') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="fingerprint_enabled">
                                            <i class="fas fa-fingerprint text-success"></i> Enable Fingerprint
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="qr_enabled" name="qr_enabled" 
                                               <?php echo getLocalSetting('qr_enabled') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="qr_enabled">
                                            <i class="fas fa-qrcode text-warning"></i> Enable QR Code
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="manual_enabled" name="manual_enabled" 
                                               <?php echo getLocalSetting('manual_enabled') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="manual_enabled">
                                            <i class="fas fa-pen text-secondary"></i> Enable Manual Entry
                                        </label>
                                    </div>
                                    
                                    <h6 class="text-primary mb-3 mt-4">IoT Configuration</h6>
                                    
                                    <div class="form-group mb-3">
                                        <label for="iot_endpoint" class="form-label">IoT Endpoint URL</label>
                                        <input type="url" class="form-control" id="iot_endpoint" name="iot_endpoint" 
                                               value="<?php echo htmlspecialchars(getLocalSetting('iot_endpoint')); ?>">
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label for="server_url" class="form-label">Server URL</label>
                                        <input type="url" class="form-control" id="server_url" name="server_url" 
                                               value="<?php echo htmlspecialchars(getLocalSetting('server_url')); ?>">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="text-primary mb-3">Role-based Permissions</h6>
                                    
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <h6 class="mb-0">Students</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="student_rfid" name="student_rfid" 
                                                       <?php echo getLocalSetting('student_rfid') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="student_rfid">RFID Access</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="student_fingerprint" name="student_fingerprint" 
                                                       <?php echo getLocalSetting('student_fingerprint') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="student_fingerprint">Fingerprint Access</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="student_qr" name="student_qr" 
                                                       <?php echo getLocalSetting('student_qr') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="student_qr">QR Code Access</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <h6 class="mb-0">Lecturers & Staff</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="lecturer_rfid" name="lecturer_rfid" 
                                                       <?php echo getLocalSetting('Lecturer_rfid') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="lecturer_rfid">RFID Access</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="lecturer_fingerprint" name="lecturer_fingerprint" 
                                                       <?php echo getLocalSetting('Lecturer_fingerprint') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="lecturer_fingerprint">Fingerprint Access</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="lecturer_qr" name="lecturer_qr" 
                                                       <?php echo getLocalSetting('Lecturer_qr') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="lecturer_qr">QR Code Access</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Time Settings Tab -->
                        <div class="tab-pane fade" id="time-settings-tab">
                            <?php
                            // Get current time settings from attendance_settings table
                            $timeSettings = [];
                            $settingTypes = ['exam', 'class', 'event'];
                            foreach ($settingTypes as $type) {
                                $setting = $db->fetchRow("SELECT * FROM attendance_settings WHERE setting_type = ?", [$type]);
                                $timeSettings[$type] = $setting ?: [
                                    'present_before_minutes' => ($type === 'exam' ? 30 : ($type === 'class' ? 15 : 45)),
                                    'present_after_minutes' => ($type === 'exam' ? 10 : ($type === 'class' ? 5 : 15)),
                                    'late_start_minutes' => ($type === 'exam' ? 11 : ($type === 'class' ? 6 : 16))
                                ];
                            }
                            ?>
                            
                            <div class="row">
                                <!-- Exam Settings -->
                                <div class="col-md-4">
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <h6 class="mb-0">
                                                <i class="fas fa-file-alt me-2"></i>
                                                Exam Settings
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Present Before (minutes)</label>
                                                <input type="number" class="form-control" name="exam_present_before" 
                                                       value="<?php echo $timeSettings['exam']['present_before_minutes']; ?>" min="0" max="120">
                                                <small class="text-muted">Minutes before exam start to mark as Present</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Present After (minutes)</label>
                                                <input type="number" class="form-control" name="exam_present_after" 
                                                       value="<?php echo $timeSettings['exam']['present_after_minutes']; ?>" min="0" max="60">
                                                <small class="text-muted">Minutes after exam start to mark as Present</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Late Starts After (minutes)</label>
                                                <input type="number" class="form-control" name="exam_late_start" 
                                                       value="<?php echo $timeSettings['exam']['late_start_minutes']; ?>" min="0" max="120">
                                                <small class="text-muted">Minutes after exam start when Late period begins</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Class Settings -->
                                <div class="col-md-4">
                                    <div class="card border-success">
                                        <div class="card-header bg-success text-white">
                                            <h6 class="mb-0">
                                                <i class="fas fa-chalkboard-teacher me-2"></i>
                                                Class Settings
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Present Before (minutes)</label>
                                                <input type="number" class="form-control" name="class_present_before" 
                                                       value="<?php echo $timeSettings['class']['present_before_minutes']; ?>" min="0" max="120">
                                                <small class="text-muted">Minutes before class start to mark as Present</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Present After (minutes)</label>
                                                <input type="number" class="form-control" name="class_present_after" 
                                                       value="<?php echo $timeSettings['class']['present_after_minutes']; ?>" min="0" max="60">
                                                <small class="text-muted">Minutes after class start to mark as Present</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Late Starts After (minutes)</label>
                                                <input type="number" class="form-control" name="class_late_start" 
                                                       value="<?php echo $timeSettings['class']['late_start_minutes']; ?>" min="0" max="120">
                                                <small class="text-muted">Minutes after class start when Late period begins</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Event Settings -->
                                <div class="col-md-4">
                                    <div class="card border-info">
                                        <div class="card-header bg-info text-white">
                                            <h6 class="mb-0">
                                                <i class="fas fa-calendar-event me-2"></i>
                                                Event Settings
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Present Before (minutes)</label>
                                                <input type="number" class="form-control" name="event_present_before" 
                                                       value="<?php echo $timeSettings['event']['present_before_minutes']; ?>" min="0" max="120">
                                                <small class="text-muted">Minutes before event start to mark as Present</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Present After (minutes)</label>
                                                <input type="number" class="form-control" name="event_present_after" 
                                                       value="<?php echo $timeSettings['event']['present_after_minutes']; ?>" min="0" max="60">
                                                <small class="text-muted">Minutes after event start to mark as Present</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Late Starts After (minutes)</label>
                                                <input type="number" class="form-control" name="event_late_start" 
                                                       value="<?php echo $timeSettings['event']['late_start_minutes']; ?>" min="0" max="120">
                                                <small class="text-muted">Minutes after event start when Late period begins</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        <h6><i class="fas fa-info-circle me-2"></i>How Attendance Status is Determined:</h6>
                                        <ul class="mb-0">
                                            <li><strong>Present:</strong> Check-in between (start time - present_before) and (start time + present_after)</li>
                                            <li><strong>Late:</strong> Check-in after (start time + late_start) but before end time</li>
                                            <li><strong>Absent:</strong> No check-in recorded, or check-in after end time</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php elseif ($tab === 'notices'): ?>
            <!-- Notice Settings -->
            <div class="row">
                <div class="col-md-12">
                    <h6 class="text-primary mb-3">
                        <i class="fas fa-bullhorn me-2"></i>Notice Management Settings
                    </h6>
                    <p class="text-muted mb-4">Configure how long notices can be edited or deleted after creation.</p>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="notice_edit_days_limit" class="form-label">
                                    <i class="fas fa-edit me-1"></i>Edit Notice Days Limit
                                </label>
                                <input type="number" 
                                       id="notice_edit_days_limit" 
                                       name="notice_edit_days_limit" 
                                       class="form-control" 
                                       value="<?php echo getLocalSetting('notice_edit_days_limit'); ?>" 
                                       min="1" 
                                       max="365" 
                                       required>
                                <small class="form-text text-muted">
                                    Number of days after creation when notices can still be edited.
                                </small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="notice_delete_days_limit" class="form-label">
                                    <i class="fas fa-trash me-1"></i>Delete Notice Days Limit
                                </label>
                                <input type="number" 
                                       id="notice_delete_days_limit" 
                                       name="notice_delete_days_limit" 
                                       class="form-control" 
                                       value="<?php echo getLocalSetting('notice_delete_days_limit'); ?>" 
                                       min="1" 
                                       max="365" 
                                       required>
                                <small class="form-text text-muted">
                                    Number of days after creation when notices can still be deleted.
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Current Settings:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Notices can be edited for <strong><?php echo getLocalSetting('notice_edit_days_limit'); ?> days</strong> after creation</li>
                            <li>Notices can be deleted for <strong><?php echo getLocalSetting('notice_delete_days_limit'); ?> days</strong> after creation</li>
                        </ul>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.nav-pills .nav-link {
    color: var(--medium-gray);
    border-radius: var(--border-radius);
    transition: var(--transition);
}

.nav-pills .nav-link.active {
    background: var(--primary-green);
    color: var(--white);
}

.nav-pills .nav-link:hover:not(.active) {
    background: var(--light-gray);
}

.form-check-label {
    font-weight: 500;
}

.form-check-label i {
    margin-right: 0.5rem;
}

.card-header h6 {
    color: var(--primary-green);
}
</style>

<?php
$inlineJS = "
document.addEventListener('DOMContentLoaded', function() {
    initializeSettingsForm();
});

function initializeSettingsForm() {
    // Form validation and interactions
    const form = document.querySelector('.settings-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
            }
        });
    }
    
    // Dynamic interactions based on tab
    const tab = '" . $tab . "';
    if (tab === 'attendance') {
        initializeAttendanceSettings();
    }
}

function validateForm() {
    const requiredFields = document.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

function initializeAttendanceSettings() {
    // Handle method dependencies
    const globalMethods = ['rfid_enabled', 'fingerprint_enabled', 'qr_enabled'];
    const roleMethods = ['student_rfid', 'student_fingerprint', 'student_qr', 'Lecturer_rfid', 'Lecturer_fingerprint', 'Lecturer_qr'];
    
    globalMethods.forEach(method => {
        const checkbox = document.getElementById(method);
        if (checkbox) {
            checkbox.addEventListener('change', function() {
                updateRoleMethodsAvailability();
            });
        }
    });
    
    updateRoleMethodsAvailability();
}

function updateRoleMethodsAvailability() {
    const rfidEnabled = document.getElementById('rfid_enabled').checked;
    const fingerprintEnabled = document.getElementById('fingerprint_enabled').checked;
    const qrEnabled = document.getElementById('qr_enabled').checked;
    
    // Update student methods
    document.getElementById('student_rfid').disabled = !rfidEnabled;
    document.getElementById('student_fingerprint').disabled = !fingerprintEnabled;
    document.getElementById('student_qr').disabled = !qrEnabled;
    
    // Update Lecturer methods
    document.getElementById('Lecturer_rfid').disabled = !rfidEnabled;
    document.getElementById('Lecturer_fingerprint').disabled = !fingerprintEnabled;
    document.getElementById('Lecturer_qr').disabled = !qrEnabled;
    
    // Uncheck disabled options
    if (!rfidEnabled) {
        document.getElementById('student_rfid').checked = false;
        document.getElementById('Lecturer_rfid').checked = false;
    }
    if (!fingerprintEnabled) {
        document.getElementById('student_fingerprint').checked = false;
        document.getElementById('Lecturer_fingerprint').checked = false;
    }
    if (!qrEnabled) {
        document.getElementById('student_qr').checked = false;
        document.getElementById('Lecturer_qr').checked = false;
    }
}
";
?>

</div><!-- End of container-fluid -->

<?php require_once 'includes/footer.php'; ?>
