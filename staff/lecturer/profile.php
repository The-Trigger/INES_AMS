<?php
$pageTitle = 'My Profile';
$pageSubtitle = 'View and edit your profile information';

// Initialize before header to allow redirects
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$message = '';
$messageType = '';

// Role formatting function
function formatRole($role) {
    $roleMap = [
        'director_academics' => 'Director of Academics',
        'hod' => 'Department Head',
        'lecturer' => 'Lecturer',
        'admin' => 'Administrator',
        'staff' => 'Staff',
        'student' => 'Student'
    ];
    
    return $roleMap[$role] ?? ucfirst(str_replace('_', ' ', $role));
}

// Handle form submission (BEFORE header include to allow redirects)
if ($_POST && isset($_POST['update_profile'])) {
    $userId = $_SESSION['user_id'];
    
    try {
        $updateData = [];
        
        // Handle avatar upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $avatarFile = $_FILES['avatar'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            // Validate file type
            if (!in_array($avatarFile['type'], $allowedTypes)) {
                $_SESSION['toast_message'] = 'Invalid file type. Please upload JPG, PNG, GIF, or WebP images.';
                $_SESSION['toast_type'] = 'error';
                header('Location: profile.php');
                exit;
            }
            
            // Validate file size
            if ($avatarFile['size'] > $maxSize) {
                $_SESSION['toast_message'] = 'File too large. Maximum size is 5MB.';
                $_SESSION['toast_type'] = 'error';
                header('Location: profile.php');
                exit;
            }
            
            // Create uploads directory if it doesn't exist
            $uploadDir = '../uploads/avatars/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $fileName = 'avatar_' . $userId . '_' . time() . '.' . pathinfo($avatarFile['name'], PATHINFO_EXTENSION);
            $uploadPath = $uploadDir . $fileName;
            
            // Move uploaded file
            if (move_uploaded_file($avatarFile['tmp_name'], $uploadPath)) {
                // Delete old avatar if exists
                $currentProfile = $db->fetchRow("SELECT avatar FROM users WHERE id = ?", [$userId]);
                if ($currentProfile && !empty($currentProfile['avatar'])) {
                    $oldAvatarPath = '../' . $currentProfile['avatar'];
                    if (file_exists($oldAvatarPath)) {
                        unlink($oldAvatarPath);
                    }
                }
                
                // Update database with new avatar path
                $updateData['avatar'] = 'uploads/avatars/' . $fileName;
            }
        }
        
        // Only allow editing username, phone, and password
        if (isset($_POST['username']) && !empty(trim($_POST['username']))) {
            $newUsername = sanitize($_POST['username']);
            
            // Check if username is taken by another user
            $existingUser = $db->fetchRow("SELECT id FROM users WHERE username = ? AND id != ?", [$newUsername, $userId]);
            if ($existingUser) {
                $_SESSION['toast_message'] = 'Username already taken';
                $_SESSION['toast_type'] = 'error';
                header('Location: profile.php');
                exit;
            }
            
            $updateData['username'] = $newUsername;
        }
        
        if (isset($_POST['phone']) && !empty(trim($_POST['phone']))) {
            $updateData['phone'] = sanitize($_POST['phone']);
        }
        
        // Handle password change
        if (!empty($_POST['new_password'])) {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Verify current password
            $user = $db->fetchRow("SELECT password FROM users WHERE id = ?", [$userId]);
            if (!password_verify($currentPassword, $user['password'])) {
                $_SESSION['toast_message'] = 'Current password is incorrect';
                $_SESSION['toast_type'] = 'error';
                header('Location: profile.php');
                exit;
            }
            
            // Validate new password
            if (strlen($newPassword) < 6) {
                $_SESSION['toast_message'] = 'New password must be at least 6 characters';
                $_SESSION['toast_type'] = 'error';
                header('Location: profile.php');
                exit;
            }
            
            if ($newPassword !== $confirmPassword) {
                $_SESSION['toast_message'] = 'New password and confirmation do not match';
                $_SESSION['toast_type'] = 'error';
                header('Location: profile.php');
                exit;
            }
            
            $updateData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        
        // Update user data
        if (!empty($updateData)) {
            if ($db->update('users', $updateData, 'id = :id', [':id' => $userId])) {
                $_SESSION['toast_message'] = 'Profile updated successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to update profile';
                $_SESSION['toast_type'] = 'error';
            }
        } else {
            $_SESSION['toast_message'] = 'No changes to update';
            $_SESSION['toast_type'] = 'info';
        }
        
        header('Location: profile.php');
        exit;
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Now load header normally
require_once '../includes/header.php';

$userId = $_SESSION['user_id'];
$departmentData = null;
if (isset($hodSecurity) && $hodSecurity) {
    $departmentData = $hodSecurity->getDepartmentData();
}

// Get user profile data
$profile = $db->fetchRow("
    SELECT u.*, l.employee_id, l.qualifications, l.degree, l.specialization, l.hire_date, l.position
    FROM users u
    LEFT JOIN lecturers l ON u.id = l.user_id
    WHERE u.id = ?
", [$userId]);

if (!$profile) {
    $_SESSION['toast_message'] = 'Profile not found';
    $_SESSION['toast_type'] = 'error';
    header('Location: dashboard.php');
    exit;
}
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Profile Information Card -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="mb-3">
                    <?php if (!empty($profile['avatar'])): ?>
                        <img src="../<?php echo htmlspecialchars($profile['avatar']); ?>" 
                             alt="Profile" class="rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
                    <?php else: ?>
                        <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" 
                             style="width: 150px; height: 150px; font-size: 3rem;">
                            <?php echo strtoupper(substr($profile['first_name'], 0, 1) . substr($profile['last_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <h5 class="mb-1"><?php echo htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']); ?></h5>
                <p class="text-muted mb-2"><?php echo formatRole($profile['role']); ?></p>
                <span class="badge bg-success"><?php echo ucfirst($profile['status']); ?></span>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0">Department Information</h6>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>Department:</strong><br><?php echo htmlspecialchars($departmentData['name'] ?? 'N/A'); ?></p>
                <p class="mb-2"><strong>Code:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($departmentData['code'] ?? 'N/A'); ?></span></p>
                <p class="mb-0"><strong>Faculty:</strong><br><?php echo htmlspecialchars($departmentData['faculty_name'] ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>

    <!-- Profile Details and Edit Form -->
    <div class="col-lg-8 mb-4">
        <!-- Read-Only Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle"></i> Profile Information (Read-Only)
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">First Name</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['first_name']); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Last Name</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['last_name']); ?></p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Email</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['email']); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Role</label>
                        <p class="form-control-plaintext">
                            <span class="badge bg-primary"><?php echo formatRole($profile['role']); ?></span>
                        </p>
                    </div>
                </div>

                <?php if (!empty($profile['employee_id'])): ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Employee ID</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['employee_id']); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Hire Date</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['hire_date'] ?? 'N/A'); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($profile['qualifications']) || !empty($profile['specialization'])): ?>
                <div class="row">
                    <?php if (!empty($profile['qualifications'])): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Qualification</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['qualifications']); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($profile['specialization'])): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Specialization</label>
                        <p class="form-control-plaintext"><?php echo htmlspecialchars($profile['specialization']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle"></i>
                    These fields are read-only. Contact the administrator to update this information.
                </div>
            </div>
        </div>

        <!-- Editable Information -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-edit"></i> Editable Information
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">

                    <!-- Profile Image Upload -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <label class="form-label">Profile Image</label>
                            <div class="d-flex align-items-center gap-3">
                                <div class="text-center">
                                    <?php if (!empty($profile['avatar'])): ?>
                                        <img src="../<?php echo htmlspecialchars($profile['avatar']); ?>" 
                                             alt="Current Profile" class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #dee2e6;">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-secondary text-white d-inline-flex align-items-center justify-content-center" 
                                             style="width: 80px; height: 80px; font-size: 1.5rem;">
                                            <?php echo strtoupper(substr($profile['first_name'], 0, 1) . substr($profile['last_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" class="form-control" name="avatar" accept="image/*" id="avatarInput">
                                    <small class="text-muted">Upload a new profile image (JPG, PNG, GIF, WebP - Max 5MB)</small>
                                    <div id="imagePreview" class="mt-2"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username"
                                   value="<?php echo htmlspecialchars($profile['username']); ?>" required>
                            <small class="text-muted">Used for login</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" name="phone"
                                   value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h6 class="text-primary mb-3">Change Password (Optional)</h6>
                    <p class="text-muted small">Leave blank if you don't want to change your password</p>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password" id="currentPassword">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" id="newPassword">
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" id="confirmPassword">
                        </div>
                    </div>

                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        To change your password, you must enter your current password and the new password twice.
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Image preview functionality
document.getElementById('avatarInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    
    if (file) {
        // Check file size (5MB limit)
        if (file.size > 5 * 1024 * 1024) {
            preview.innerHTML = '<div class="alert alert-warning">File too large. Maximum size is 5MB.</div>';
            e.target.value = '';
            return;
        }
        
        // Check file type
        if (!file.type.startsWith('image/')) {
            preview.innerHTML = '<div class="alert alert-warning">Please select an image file.</div>';
            e.target.value = '';
            return;
        }
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <img src="${e.target.result}" alt="Preview" class="rounded-circle" style="width: 60px; height: 60px; object-fit: cover;">
                    <span class="text-success"><i class="fas fa-check-circle"></i> Image ready to upload</span>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearImage()">Clear</button>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '';
    }
});

function clearImage() {
    document.getElementById('avatarInput').value = '';
    document.getElementById('imagePreview').innerHTML = '';
}

// Password validation
document.querySelector('form')?.addEventListener('submit', function(e) {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const currentPassword = document.getElementById('currentPassword').value;

    // If user is trying to change password
    if (newPassword || confirmPassword) {
        if (!currentPassword) {
            e.preventDefault();
            alert('Please enter your current password to change your password');
            return false;
        }

        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New password and confirmation do not match');
            return false;
        }

        if (newPassword.length < 6) {
            e.preventDefault();
            alert('New password must be at least 6 characters');
            return false;
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
