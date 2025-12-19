<?php
$pageTitle = 'Department Settings';
$pageSubtitle = 'Manage department configuration and preferences';

require_once '../../config/config.php';
require_once '../../classes/HoDSecurity.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$hodSecurity = new HoDSecurity($db);
$hodSecurity->validateAccess();

$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();

// Create department_settings table if it doesn't exist
try {
    $db->query("
        CREATE TABLE IF NOT EXISTS `department_settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `department_id` int(11) NOT NULL,
            `setting_key` varchar(100) NOT NULL,
            `setting_value` longtext NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            UNIQUE KEY `unique_setting` (`department_id`, `setting_key`),
            FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ", []);
} catch (Exception $e) {
    // Table creation failed, continue anyway
    error_log("Department settings table creation error: " . $e->getMessage());
}

// Get current settings
$settings = [];
try {
    $settings = $db->fetchAll("
        SELECT * FROM department_settings 
        WHERE department_id = ?
    ", [$departmentId]);
} catch (Exception $e) {
    // Table doesn't exist yet, continue with empty settings
    error_log("Fetch department settings error: " . $e->getMessage());
}

$settingsArray = [];
foreach ($settings as $setting) {
    $settingsArray[$setting['setting_key']] = $setting['setting_value'];
}

// Handle settings update
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    try {
        // Update general settings
        $generalSettings = [
            'department_phone' => sanitize($_POST['department_phone'] ?? ''),
            'department_email' => sanitize($_POST['department_email'] ?? ''),
            'department_office' => sanitize($_POST['department_office'] ?? ''),
            'department_hours' => sanitize($_POST['department_hours'] ?? ''),
            'department_description' => sanitize($_POST['department_description'] ?? '')
        ];

        foreach ($generalSettings as $key => $value) {
            try {
                $existing = $db->fetchColumn("
                    SELECT id FROM department_settings 
                    WHERE department_id = ? AND setting_key = ?
                ", [$departmentId, $key]);

                if ($existing) {
                    $db->update('department_settings', ['setting_value' => $value], 
                        'department_id = ? AND setting_key = ?', [$departmentId, $key]);
                } else {
                    $db->insert('department_settings', [
                        'department_id' => $departmentId,
                        'setting_key' => $key,
                        'setting_value' => $value,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            } catch (Exception $e) {
                error_log("Error updating setting $key: " . $e->getMessage());
            }
        }

        // Update academic settings
        $academicSettings = [
            'min_gpa_threshold' => (float)($_POST['min_gpa_threshold'] ?? 0),
            'attendance_threshold' => (int)($_POST['attendance_threshold'] ?? 75),
            'max_courses_per_semester' => (int)($_POST['max_courses_per_semester'] ?? 6),
            'exam_scheduling_days_advance' => (int)($_POST['exam_scheduling_days_advance'] ?? 14)
        ];

        foreach ($academicSettings as $key => $value) {
            try {
                $existing = $db->fetchColumn("
                    SELECT id FROM department_settings 
                    WHERE department_id = ? AND setting_key = ?
                ", [$departmentId, $key]);

                if ($existing) {
                    $db->update('department_settings', ['setting_value' => $value], 
                        'department_id = ? AND setting_key = ?', [$departmentId, $key]);
                } else {
                    $db->insert('department_settings', [
                        'department_id' => $departmentId,
                        'setting_key' => $key,
                        'setting_value' => $value,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            } catch (Exception $e) {
                error_log("Error updating setting $key: " . $e->getMessage());
            }
        }

        $message = 'Settings updated successfully';
        $messageType = 'success';

        // Refresh settings
        try {
            $settings = $db->fetchAll("
                SELECT * FROM department_settings 
                WHERE department_id = ?
            ", [$departmentId]);
        } catch (Exception $e) {
            error_log("Refresh settings error: " . $e->getMessage());
        }

        $settingsArray = [];
        foreach ($settings as $setting) {
            $settingsArray[$setting['setting_key']] = $setting['setting_value'];
        }

    } catch (Exception $e) {
        $message = 'Error updating settings: ' . $e->getMessage();
        $messageType = 'error';
    }
}

require_once '../includes/header.php';
?>

<div class="row">
    <!-- Main Content -->
    <div class="col-lg-8">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : 'success'; ?> alert-dismissible">
            <i class="fas fa-<?php echo $messageType === 'error' ? 'exclamation-circle' : 'check-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>

        <form method="POST" id="settingsForm">
            <input type="hidden" name="action" value="update_settings">

            <!-- General Settings Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cog"></i> General Settings
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department Phone</label>
                            <input type="tel" class="form-control" name="department_phone" 
                                   value="<?php echo htmlspecialchars($settingsArray['department_phone'] ?? ''); ?>"
                                   placeholder="e.g., +1-555-0123">
                            <small class="form-text text-muted">Contact number for the department</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department Email</label>
                            <input type="email" class="form-control" name="department_email" 
                                   value="<?php echo htmlspecialchars($settingsArray['department_email'] ?? ''); ?>"
                                   placeholder="e.g., dept@university.edu">
                            <small class="form-text text-muted">Official email for the department</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Office Location</label>
                            <input type="text" class="form-control" name="department_office" 
                                   value="<?php echo htmlspecialchars($settingsArray['department_office'] ?? ''); ?>"
                                   placeholder="e.g., Building A, Room 101">
                            <small class="form-text text-muted">Physical location of department office</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Office Hours</label>
                            <input type="text" class="form-control" name="department_hours" 
                                   value="<?php echo htmlspecialchars($settingsArray['department_hours'] ?? ''); ?>"
                                   placeholder="e.g., Mon-Fri: 9:00 AM - 5:00 PM">
                            <small class="form-text text-muted">Operating hours of the department</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department Description</label>
                        <textarea class="form-control" name="department_description" rows="3" 
                                  placeholder="Brief description of the department..."><?php echo htmlspecialchars($settingsArray['department_description'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">Overview or mission statement</small>
                    </div>
                </div>
            </div>

            <!-- Academic Settings Card -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-graduation-cap"></i> Academic Settings
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Minimum GPA Threshold</label>
                            <input type="number" class="form-control" name="min_gpa_threshold" 
                                   value="<?php echo htmlspecialchars($settingsArray['min_gpa_threshold'] ?? '2.0'); ?>"
                                   min="0" max="4" step="0.1">
                            <small class="form-text text-muted">Minimum GPA required to stay in good standing</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Attendance Threshold (%)</label>
                            <input type="number" class="form-control" name="attendance_threshold" 
                                   value="<?php echo htmlspecialchars($settingsArray['attendance_threshold'] ?? '75'); ?>"
                                   min="0" max="100" step="1">
                            <small class="form-text text-muted">Minimum attendance percentage required</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Max Courses Per Semester</label>
                            <input type="number" class="form-control" name="max_courses_per_semester" 
                                   value="<?php echo htmlspecialchars($settingsArray['max_courses_per_semester'] ?? '6'); ?>"
                                   min="1" max="20" step="1">
                            <small class="form-text text-muted">Maximum number of courses a student can take</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Exam Scheduling Notice (Days)</label>
                            <input type="number" class="form-control" name="exam_scheduling_days_advance" 
                                   value="<?php echo htmlspecialchars($settingsArray['exam_scheduling_days_advance'] ?? '14'); ?>"
                                   min="1" max="60" step="1">
                            <small class="form-text text-muted">Days in advance to schedule exams</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="card">
                <div class="card-body d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Department Info Card -->
        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <h6 class="card-title mb-0">
                    <i class="fas fa-building"></i> Department Info
                </h6>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-5">Department:</dt>
                    <dd class="col-sm-7">
                        <strong><?php echo htmlspecialchars($departmentData['name'] ?? 'N/A'); ?></strong>
                    </dd>
                    
                    <dt class="col-sm-5">Faculty:</dt>
                    <dd class="col-sm-7">
                        <?php echo htmlspecialchars($departmentData['faculty_name'] ?? 'N/A'); ?>
                    </dd>
                    
                    <dt class="col-sm-5">Head:</dt>
                    <dd class="col-sm-7">
                        <?php echo htmlspecialchars($departmentData['hod_name'] ?? 'N/A'); ?>
                    </dd>
                </dl>
            </div>
        </div>

        <!-- Settings Info Card -->
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h6 class="card-title mb-0">
                    <i class="fas fa-info-circle"></i> Settings Info
                </h6>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    <i class="fas fa-check-circle text-success"></i>
                    <strong>General Settings</strong><br>
                    <small>Contact information and office details</small>
                </p>
                <p class="mb-2">
                    <i class="fas fa-check-circle text-success"></i>
                    <strong>Academic Settings</strong><br>
                    <small>GPA thresholds and attendance requirements</small>
                </p>
                <hr>
                <p class="text-muted mb-0">
                    <small><i class="fas fa-lightbulb"></i> All changes are saved automatically and will apply to all students and courses in this department.</small>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
