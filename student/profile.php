<?php
/**
 * Student Profile Page
 * View and edit student profile information
 */

$pageTitle = 'My Profile';
require_once 'includes/header.php';

// Handle form submission - Only allow editing username and phone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['change_password'])) {
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (empty($username)) {
        $_SESSION['toast_message'] = 'Username cannot be empty';
        $_SESSION['toast_type'] = 'error';
    } else {
        // Check if username is already taken by another user
        $existingUser = $security->getDatabase()->fetchRow(
            "SELECT id FROM users WHERE username = ? AND id != ?",
            [$username, $currentUser['id']]
        );

        if ($existingUser) {
            $_SESSION['toast_message'] = 'Username is already taken';
            $_SESSION['toast_type'] = 'error';
        } else {
            $updateData = [
                'username' => $username,
                'phone' => $phone,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            try {
                $security->getDatabase()->query(
                    "UPDATE users SET username = ?, phone = ?, updated_at = ? WHERE id = ?",
                    [$username, $phone, $updateData['updated_at'], $currentUser['id']]
                );
                $_SESSION['toast_message'] = 'Profile updated successfully!';
                $_SESSION['toast_type'] = 'success';
                header('Location: profile.php');
                exit;
            } catch (Exception $e) {
                $_SESSION['toast_message'] = 'Failed to update profile: ' . $e->getMessage();
                $_SESSION['toast_type'] = 'error';
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $security->validateCSRF();
    
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validate current password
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
            redirect('profile.php');
        } else {
            setFlashMessage('Failed to change password. Please try again.', 'error');
        }
    }
}

// Refresh student data
$studentData = $security->getStudentData();
?>

<div class="profile-container">
    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user text-primary me-2"></i>
                        Personal Information
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <?php echo CSRFProtection::field(); ?>
                        
                        <div class="row">
                            <!-- Profile Picture -->
                            <div class="col-md-12 mb-4">
                                <div class="profile-picture-section text-center">
                                    <div class="current-picture mb-3">
                                        <?php if (!empty($studentData['profile_picture'])): ?>
                                            <img src="../uploads/profiles/<?php echo htmlspecialchars($studentData['profile_picture']); ?>" 
                                                 alt="Profile Picture" class="profile-img">
                                        <?php else: ?>
                                            <div class="profile-placeholder">
                                                <i class="fas fa-user fa-4x"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="upload-section">
                                        <label for="profile_picture" class="btn btn-outline-primary">
                                            <i class="fas fa-camera me-2"></i>Change Picture
                                        </label>
                                        <input type="file" id="profile_picture" name="profile_picture" 
                                               accept="image/*" class="d-none">
                                        <small class="form-text text-muted d-block mt-2">
                                            Max file size: 2MB. Supported formats: JPG, PNG, GIF
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- First Name (Read-only) -->
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">
                                    First Name <span class="badge bg-secondary">Read-only</span>
                                </label>
                                <input type="text" class="form-control bg-light" id="first_name"
                                       value="<?php echo htmlspecialchars($currentUser['first_name']); ?>" readonly>
                                <small class="form-text text-muted">Contact admin to change this information</small>
                            </div>

                            <!-- Last Name (Read-only) -->
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">
                                    Last Name <span class="badge bg-secondary">Read-only</span>
                                </label>
                                <input type="text" class="form-control bg-light" id="last_name"
                                       value="<?php echo htmlspecialchars($currentUser['last_name']); ?>" readonly>
                                <small class="form-text text-muted">Contact admin to change this information</small>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Email (Read-only) -->
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">
                                    Email Address <span class="badge bg-secondary">Read-only</span>
                                </label>
                                <input type="email" class="form-control bg-light" id="email"
                                       value="<?php echo htmlspecialchars($currentUser['email']); ?>" readonly>
                                <small class="form-text text-muted">Contact admin to change this information</small>
                            </div>

                            <!-- Registration Number (Read-only) -->
                            <div class="col-md-6 mb-3">
                                <label for="registration_number" class="form-label">
                                    Registration Number <span class="badge bg-secondary">Read-only</span>
                                </label>
                                <input type="text" class="form-control bg-light" id="registration_number"
                                       value="<?php echo htmlspecialchars($studentData['registration_number'] ?? 'N/A'); ?>" readonly>
                                <small class="form-text text-muted">Contact admin to change this information</small>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Username (Editable) -->
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">
                                    Username <span class="badge bg-success">Editable</span>
                                </label>
                                <input type="text" class="form-control" id="username" name="username"
                                       value="<?php echo htmlspecialchars($currentUser['username']); ?>" required>
                                <small class="form-text text-muted">You can change your username</small>
                            </div>

                            <!-- Phone (Editable) -->
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">
                                    Phone Number <span class="badge bg-success">Editable</span>
                                </label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                                <small class="form-text text-muted">You can change your phone number</small>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Role (Read-only) -->
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">
                                    Role <span class="badge bg-secondary">Read-only</span>
                                </label>
                                <input type="text" class="form-control bg-light" id="role"
                                       value="<?php echo htmlspecialchars(ucfirst($currentUser['role'])); ?>" readonly>
                            </div>

                            <!-- Status (Read-only) -->
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">
                                    Status <span class="badge bg-secondary">Read-only</span>
                                </label>
                                <input type="text" class="form-control bg-light" id="status"
                                       value="<?php echo htmlspecialchars(ucfirst($currentUser['status'] ?? 'active')); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Academic Information & Password Change -->
        <div class="col-lg-4">
            <!-- Academic Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-graduation-cap text-success me-2"></i>
                        Academic Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="academic-info">
                        <div class="info-item mb-3">
                            <label class="fw-bold">Faculty:</label>
                            <div><?php echo htmlspecialchars($studentData['faculty_name'] ?? 'Not Assigned'); ?></div>
                        </div>
                        
                        <div class="info-item mb-3">
                            <label class="fw-bold">Department:</label>
                            <div><?php echo htmlspecialchars($studentData['department_name'] ?? 'Not Assigned'); ?></div>
                        </div>
                        
                        <div class="info-item mb-3">
                            <label class="fw-bold">Class:</label>
                            <div><?php echo htmlspecialchars($studentData['class_name'] ?? 'Not Assigned'); ?></div>
                        </div>
                        
                        <div class="info-item mb-3">
                            <label class="fw-bold">Academic Year:</label>
                            <div><?php echo getCurrentAcademicYear(); ?></div>
                        </div>
                        
                        <div class="info-item mb-3">
                            <label class="fw-bold">Current Semester:</label>
                            <div><?php echo getCurrentSemester(); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <label class="fw-bold">Enrollment Date:</label>
                            <div><?php echo formatDate($studentData['created_at'] ?? '', 'M j, Y'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-lock text-warning me-2"></i>
                        Change Password
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <?php echo CSRFProtection::field(); ?>
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                            <div class="invalid-feedback">Please enter your current password.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" 
                                   minlength="8" required>
                            <div class="invalid-feedback">Password must be at least 8 characters long.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                   minlength="8" required>
                            <div class="invalid-feedback">Please confirm your new password.</div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #e9ecef;
}

.profile-placeholder {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6c757d;
    border: 4px solid #e9ecef;
    margin: 0 auto;
}

.academic-info .info-item {
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #e9ecef;
}

.academic-info .info-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.academic-info label {
    color: #495057;
    font-size: 0.9rem;
}

.academic-info div {
    color: #212529;
    font-size: 1rem;
    margin-top: 0.25rem;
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

// Profile picture preview
document.getElementById('profile_picture').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const currentPicture = document.querySelector('.current-picture');
            currentPicture.innerHTML = `<img src="${e.target.result}" alt="Profile Picture" class="profile-img">`;
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
