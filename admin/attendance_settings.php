<?php
require_once '../includes/header.php';
require_once '../classes/Database.php';

$db = new Database();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_before = (int)$_POST['exam_present_before'];
    $exam_after = (int)$_POST['exam_present_after'];
    $exam_late = (int)$_POST['exam_late_start'];
    
    $class_before = (int)$_POST['class_present_before'];
    $class_after = (int)$_POST['class_present_after'];
    $class_late = (int)$_POST['class_late_start'];
    
    $event_before = (int)$_POST['event_present_before'];
    $event_after = (int)$_POST['event_present_after'];
    $event_late = (int)$_POST['event_late_start'];
    
    // Update exam settings
    $db->update('attendance_settings', [
        'present_before_minutes' => $exam_before,
        'present_after_minutes' => $exam_after,
        'late_start_minutes' => $exam_late
    ], 'setting_type = ?', ['exam']);
    
    // Update class settings
    $db->update('attendance_settings', [
        'present_before_minutes' => $class_before,
        'present_after_minutes' => $class_after,
        'late_start_minutes' => $class_late
    ], 'setting_type = ?', ['class']);
    
    // Update event settings
    $db->update('attendance_settings', [
        'present_before_minutes' => $event_before,
        'present_after_minutes' => $event_after,
        'late_start_minutes' => $event_late
    ], 'setting_type = ?', ['event']);
    
    $_SESSION['toast_message'] = 'Attendance settings updated successfully';
    $_SESSION['toast_type'] = 'success';
    header('Location: attendance_settings.php');
    exit;
}

// Get current settings
$settings = [];
$types = ['exam', 'class', 'event'];
foreach ($types as $type) {
    $setting = $db->fetchRow("SELECT * FROM attendance_settings WHERE setting_type = ?", [$type]);
    $settings[$type] = $setting ?: [
        'present_before_minutes' => 30,
        'present_after_minutes' => 10,
        'late_start_minutes' => 11
    ];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-clock me-2"></i>
                        Attendance Time Settings
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST">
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
                                                   value="<?php echo $settings['exam']['present_before_minutes']; ?>" min="0" max="120">
                                            <small class="text-muted">Minutes before exam start to mark as Present</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Present After (minutes)</label>
                                            <input type="number" class="form-control" name="exam_present_after" 
                                                   value="<?php echo $settings['exam']['present_after_minutes']; ?>" min="0" max="60">
                                            <small class="text-muted">Minutes after exam start to mark as Present</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Late Starts After (minutes)</label>
                                            <input type="number" class="form-control" name="exam_late_start" 
                                                   value="<?php echo $settings['exam']['late_start_minutes']; ?>" min="0" max="120">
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
                                                   value="<?php echo $settings['class']['present_before_minutes']; ?>" min="0" max="120">
                                            <small class="text-muted">Minutes before class start to mark as Present</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Present After (minutes)</label>
                                            <input type="number" class="form-control" name="class_present_after" 
                                                   value="<?php echo $settings['class']['present_after_minutes']; ?>" min="0" max="60">
                                            <small class="text-muted">Minutes after class start to mark as Present</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Late Starts After (minutes)</label>
                                            <input type="number" class="form-control" name="class_late_start" 
                                                   value="<?php echo $settings['class']['late_start_minutes']; ?>" min="0" max="120">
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
                                                   value="<?php echo $settings['event']['present_before_minutes']; ?>" min="0" max="120">
                                            <small class="text-muted">Minutes before event start to mark as Present</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Present After (minutes)</label>
                                            <input type="number" class="form-control" name="event_present_after" 
                                                   value="<?php echo $settings['event']['present_after_minutes']; ?>" min="0" max="60">
                                            <small class="text-muted">Minutes after event start to mark as Present</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Late Starts After (minutes)</label>
                                            <input type="number" class="form-control" name="event_late_start" 
                                                   value="<?php echo $settings['event']['late_start_minutes']; ?>" min="0" max="120">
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
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Save Settings
                                </button>
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
