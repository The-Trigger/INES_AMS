<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Public Website Manager';
$pageSubtitle = 'Manage public website content and settings';

require_once 'includes/header.php';

// Check super admin access
if (!hasRole(['super_admin'])) {
    redirect('dashboard.php');
}

$db = new Database();
$tab = $_GET['tab'] ?? 'homepage';
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($tab === 'homepage') {
            $settings = [
                'homepage_title' => sanitize($_POST['homepage_title']),
                'homepage_subtitle' => sanitize($_POST['homepage_subtitle']),
                'homepage_description' => sanitize($_POST['homepage_description']),
                'homepage_hero_image' => sanitize($_POST['homepage_hero_image'] ?? ''),
                'homepage_features_enabled' => isset($_POST['homepage_features_enabled']) ? 1 : 0
            ];
            
            foreach ($settings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                     ON DUPLICATE KEY UPDATE setting_value = ?",
                    [$key, $value, $value]
                );
            }
            
            $message = 'Homepage settings updated successfully';
            $messageType = 'success';
            
        } elseif ($tab === 'about') {
            $settings = [
                'about_title' => sanitize($_POST['about_title']),
                'about_content' => sanitize($_POST['about_content']),
                'about_mission' => sanitize($_POST['about_mission']),
                'about_vision' => sanitize($_POST['about_vision']),
                'about_values' => sanitize($_POST['about_values'])
            ];
            
            foreach ($settings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                     ON DUPLICATE KEY UPDATE setting_value = ?",
                    [$key, $value, $value]
                );
            }
            
            $message = 'About page updated successfully';
            $messageType = 'success';
            
        } elseif ($tab === 'contact') {
            $settings = [
                'contact_email' => sanitize($_POST['contact_email']),
                'contact_phone' => sanitize($_POST['contact_phone']),
                'contact_address' => sanitize($_POST['contact_address']),
                'contact_city' => sanitize($_POST['contact_city']),
                'contact_country' => sanitize($_POST['contact_country']),
                'contact_latitude' => sanitize($_POST['contact_latitude']),
                'contact_longitude' => sanitize($_POST['contact_longitude']),
                'contact_map_enabled' => isset($_POST['contact_map_enabled']) ? 1 : 0
            ];
            
            foreach ($settings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                     ON DUPLICATE KEY UPDATE setting_value = ?",
                    [$key, $value, $value]
                );
            }
            
            $message = 'Contact information updated successfully';
            $messageType = 'success';
            
        } elseif ($tab === 'admissions') {
            $settings = [
                'admissions_title' => sanitize($_POST['admissions_title']),
                'admissions_description' => sanitize($_POST['admissions_description']),
                'admissions_requirements' => sanitize($_POST['admissions_requirements']),
                'admissions_deadline' => sanitize($_POST['admissions_deadline']),
                'admissions_portal_url' => sanitize($_POST['admissions_portal_url']),
                'admissions_enabled' => isset($_POST['admissions_enabled']) ? 1 : 0
            ];
            
            foreach ($settings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                     ON DUPLICATE KEY UPDATE setting_value = ?",
                    [$key, $value, $value]
                );
            }
            
            $message = 'Admissions information updated successfully';
            $messageType = 'success';
            
        } elseif ($tab === 'social') {
            $settings = [
                'social_facebook' => sanitize($_POST['social_facebook']),
                'social_twitter' => sanitize($_POST['social_twitter']),
                'social_instagram' => sanitize($_POST['social_instagram']),
                'social_linkedin' => sanitize($_POST['social_linkedin']),
                'social_youtube' => sanitize($_POST['social_youtube']),
                'social_enabled' => isset($_POST['social_enabled']) ? 1 : 0
            ];
            
            foreach ($settings as $key => $value) {
                $db->query(
                    "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                     ON DUPLICATE KEY UPDATE setting_value = ?",
                    [$key, $value, $value]
                );
            }
            
            $message = 'Social media links updated successfully';
            $messageType = 'success';
        }
        
        // Log the activity
        $db->query(
            "INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())",
            [$_SESSION['user_id'], 'public_website_update', 'Updated ' . $tab . ' settings']
        );
        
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
    $currentSettings = [];
}

function getLocalSetting($key, $default = '') {
    global $currentSettings;
    return $currentSettings[$key] ?? $default;
}

// Get content statistics
$contentStats = [];
try {
    $contentStats = [
        'total_news' => $db->count('news', 'status = ?', ['published']) ?? 0,
        'total_events' => $db->count('events', 'status = ?', ['published']) ?? 0,
        'total_gallery' => $db->count('gallery', 'status = ?', ['active']) ?? 0,
        'total_pages' => 5
    ];
} catch (Exception $e) {
    $contentStats = ['total_news' => 0, 'total_events' => 0, 'total_gallery' => 0, 'total_pages' => 5];
}
?>

<div class="page-header">
    <div class="header-content">
        <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
        <p class="subtitle"><?php echo htmlspecialchars($pageSubtitle); ?></p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="container-fluid">
    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-newspaper"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $contentStats['total_news']; ?></h3>
                    <p>Published News</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $contentStats['total_events']; ?></h3>
                    <p>Published Events</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-images"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $contentStats['total_gallery']; ?></h3>
                    <p>Gallery Items</p>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-file"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $contentStats['total_pages']; ?></h3>
                    <p>Manageable Pages</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link <?php echo $tab === 'homepage' ? 'active' : ''; ?>" 
                       href="?tab=homepage">
                        <i class="fas fa-home"></i> Homepage
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $tab === 'about' ? 'active' : ''; ?>" 
                       href="?tab=about">
                        <i class="fas fa-info-circle"></i> About
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $tab === 'contact' ? 'active' : ''; ?>" 
                       href="?tab=contact">
                        <i class="fas fa-envelope"></i> Contact
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $tab === 'admissions' ? 'active' : ''; ?>" 
                       href="?tab=admissions">
                        <i class="fas fa-graduation-cap"></i> Admissions
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $tab === 'social' ? 'active' : ''; ?>" 
                       href="?tab=social">
                        <i class="fas fa-share-alt"></i> Social Media
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <form method="POST">
                <!-- Homepage Tab -->
                <?php if ($tab === 'homepage'): ?>
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label class="form-label">Homepage Title</label>
                            <input type="text" name="homepage_title" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('homepage_title', 'Welcome to INES')); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="homepage_subtitle" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('homepage_subtitle', 'Leading Technology University')); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="homepage_description" class="form-control" rows="5"><?php echo htmlspecialchars(getLocalSetting('homepage_description')); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Hero Image URL</label>
                            <input type="text" name="homepage_hero_image" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('homepage_hero_image')); ?>"
                                   placeholder="https://example.com/image.jpg">
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="homepage_features_enabled" class="form-check-input" 
                                   <?php echo getLocalSetting('homepage_features_enabled') ? 'checked' : ''; ?>>
                            <label class="form-check-label">Enable Features Section</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6>Preview</h6>
                                <div class="preview-box">
                                    <h4><?php echo htmlspecialchars(getLocalSetting('homepage_title', 'Welcome to INES')); ?></h4>
                                    <p class="text-muted"><?php echo htmlspecialchars(getLocalSetting('homepage_subtitle', 'Leading Technology University')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- About Tab -->
                <?php elseif ($tab === 'about'): ?>
                <div class="mb-3">
                    <label class="form-label">About Page Title</label>
                    <input type="text" name="about_title" class="form-control" 
                           value="<?php echo htmlspecialchars(getLocalSetting('about_title', 'About INES')); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">About Content</label>
                    <textarea name="about_content" class="form-control" rows="6"><?php echo htmlspecialchars(getLocalSetting('about_content')); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Mission</label>
                            <textarea name="about_mission" class="form-control" rows="4"><?php echo htmlspecialchars(getLocalSetting('about_mission')); ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Vision</label>
                            <textarea name="about_vision" class="form-control" rows="4"><?php echo htmlspecialchars(getLocalSetting('about_vision')); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Core Values</label>
                    <textarea name="about_values" class="form-control" rows="4"><?php echo htmlspecialchars(getLocalSetting('about_values')); ?></textarea>
                </div>

                <!-- Contact Tab -->
                <?php elseif ($tab === 'contact'): ?>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="contact_email" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_email')); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="contact_phone" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_phone')); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Street Address</label>
                            <input type="text" name="contact_address" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_address')); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="contact_city" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_city')); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" name="contact_country" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_country')); ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Latitude</label>
                            <input type="text" name="contact_latitude" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_latitude')); ?>"
                                   placeholder="-1.9536">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Longitude</label>
                            <input type="text" name="contact_longitude" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('contact_longitude')); ?>"
                                   placeholder="29.7589">
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="contact_map_enabled" class="form-check-input" 
                                   <?php echo getLocalSetting('contact_map_enabled') ? 'checked' : ''; ?>>
                            <label class="form-check-label">Enable Map Display</label>
                        </div>
                    </div>
                </div>

                <!-- Admissions Tab -->
                <?php elseif ($tab === 'admissions'): ?>
                <div class="mb-3">
                    <label class="form-label">Admissions Title</label>
                    <input type="text" name="admissions_title" class="form-control" 
                           value="<?php echo htmlspecialchars(getLocalSetting('admissions_title', 'Apply Now')); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="admissions_description" class="form-control" rows="4"><?php echo htmlspecialchars(getLocalSetting('admissions_description')); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Requirements</label>
                    <textarea name="admissions_requirements" class="form-control" rows="4"><?php echo htmlspecialchars(getLocalSetting('admissions_requirements')); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Application Deadline</label>
                            <input type="date" name="admissions_deadline" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('admissions_deadline')); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Portal URL</label>
                            <input type="url" name="admissions_portal_url" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('admissions_portal_url')); ?>"
                                   placeholder="https://admissions.ines.ac.rw">
                        </div>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="admissions_enabled" class="form-check-input" 
                           <?php echo getLocalSetting('admissions_enabled') ? 'checked' : ''; ?>>
                    <label class="form-check-label">Enable Admissions Section</label>
                </div>

                <!-- Social Media Tab -->
                <?php elseif ($tab === 'social'): ?>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="fab fa-facebook"></i> Facebook</label>
                            <input type="url" name="social_facebook" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('social_facebook')); ?>"
                                   placeholder="https://facebook.com/ines">
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><i class="fab fa-twitter"></i> Twitter</label>
                            <input type="url" name="social_twitter" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('social_twitter')); ?>"
                                   placeholder="https://twitter.com/ines">
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><i class="fab fa-instagram"></i> Instagram</label>
                            <input type="url" name="social_instagram" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('social_instagram')); ?>"
                                   placeholder="https://instagram.com/ines">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="fab fa-linkedin"></i> LinkedIn</label>
                            <input type="url" name="social_linkedin" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('social_linkedin')); ?>"
                                   placeholder="https://linkedin.com/company/ines">
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><i class="fab fa-youtube"></i> YouTube</label>
                            <input type="url" name="social_youtube" class="form-control" 
                                   value="<?php echo htmlspecialchars(getLocalSetting('social_youtube')); ?>"
                                   placeholder="https://youtube.com/ines">
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="social_enabled" class="form-check-input" 
                                   <?php echo getLocalSetting('social_enabled') ? 'checked' : ''; ?>>
                            <label class="form-check-label">Enable Social Media Links</label>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="mt-4">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="public_manager.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
