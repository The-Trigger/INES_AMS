<?php
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$formData = $_SESSION['class_form'] ?? [];
?>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Add New Class</h4>
                    <div class="step-indicator">
                        <div class="step <?php echo $step >= 1 ? 'active' : ''; ?>">1</div>
                        <div class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</div>
                        <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (isset($message) && $message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($step === 1): ?>
                    <!-- Step 1: Basic Information -->
                    <h5 class="mb-4">Step 1: Basic Information</h5>
                    <form method="POST" action="classes.php?action=add&step=1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Class Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($formData['name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code" class="form-label">Class Code *</label>
                                    <input type="text" class="form-control" id="code" name="code" value="<?php echo htmlspecialchars($formData['code'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="student_count" class="form-label">Student Count *</label>
                                    <input type="number" class="form-control" id="student_count" name="student_count" value="<?php echo htmlspecialchars($formData['student_count'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($formData['description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="classes.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Next</button>
                        </div>
                    </form>

                <?php elseif ($step === 2): ?>
                    <!-- Step 2: Academic Details -->
                    <h5 class="mb-4">Step 2: Academic Details</h5>
                    <form method="POST" action="classes.php?action=add&step=2">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="faculty_id" class="form-label">Faculty *</label>
                                    <select class="form-select" id="faculty_id" name="faculty_id" required>
                                        <option value="">Select Faculty</option>
                                        <?php foreach ($faculties as $faculty): ?>
                                            <option value="<?php echo $faculty['id']; ?>" <?php echo (isset($formData['faculty_id']) && $formData['faculty_id'] == $faculty['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($faculty['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="department_id" class="form-label">Department</label>
                                    <select class="form-select" id="departmentSelect" name="department_id">
                                        <option value="">Select Department</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="semester" class="form-label">Semester *</label>
                                    <select class="form-select" id="semester" name="semester" required>
                                        <option value="">Select Semester</option>
                                        <option value="Fall" <?php echo (isset($formData['semester']) && $formData['semester'] === 'Fall') ? 'selected' : ''; ?>>Fall</option>
                                        <option value="Spring" <?php echo (isset($formData['semester']) && $formData['semester'] === 'Spring') ? 'selected' : ''; ?>>Spring</option>
                                        <option value="Summer" <?php echo (isset($formData['semester']) && $formData['semester'] === 'Summer') ? 'selected' : ''; ?>>Summer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="academic_year" class="form-label">Academic Year *</label>
                                    <input type="text" class="form-control" id="academic_year" name="academic_year" value="<?php echo htmlspecialchars($formData['academic_year'] ?? ''); ?>" placeholder="e.g., 2023-2024" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="program" class="form-label">Program *</label>
                                    <select class="form-select" id="program" name="program" required>
                                        <option value="">Select Program</option>
                                        <option value="day" <?php echo (isset($formData['program']) && $formData['program'] === 'day') ? 'selected' : ''; ?>>Day</option>
                                        <option value="evening" <?php echo (isset($formData['program']) && $formData['program'] === 'evening') ? 'selected' : ''; ?>>Evening</option>
                                        <option value="weekend" <?php echo (isset($formData['program']) && $formData['program'] === 'weekend') ? 'selected' : ''; ?>>Weekend</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="time_slot" class="form-label">Time Slot</label>
                                    <select class="form-select" id="timeSlotSelect" name="time_slot">
                                        <option value="">Select Time Slot</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="classes.php?action=add&step=1" class="btn btn-secondary">Back</a>
                            <button type="submit" class="btn btn-primary">Next</button>
                        </div>
                    </form>

                <?php elseif ($step === 3): ?>
                    <!-- Step 3: Class Leaders -->
                    <h5 class="mb-4">Step 3: Class Leaders</h5>
                    <form method="POST" action="classes.php?action=add&amp;step=3">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="boy_leader" class="form-label">Boy Leader</label>
                                    <input type="text" class="form-control" id="boy_leader" name="boy_leader" value="<?php echo htmlspecialchars($formData['boy_leader'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="boy_leader_contact" class="form-label">Boy Leader Contact</label>
                                    <input type="text" class="form-control" id="boy_leader_contact" name="boy_leader_contact" value="<?php echo htmlspecialchars($formData['boy_leader_contact'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="girl_leader" class="form-label">Girl Leader</label>
                                    <input type="text" class="form-control" id="girl_leader" name="girl_leader" value="<?php echo htmlspecialchars($formData['girl_leader'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="girl_leader_contact" class="form-label">Girl Leader Contact</label>
                                    <input type="text" class="form-control" id="girl_leader_contact" name="girl_leader_contact" value="<?php echo htmlspecialchars($formData['girl_leader_contact'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="classes.php?action=add&step=2" class="btn btn-secondary">Back</a>
                            <button type="submit" name="final_submit" value="Create Class" class="btn btn-success">Create Class</button>
                        </div>
                    </form>
                <?php endif; ?>
                
                <?php if (isset($redirectToList)): ?>
                <script>
                    window.location.href = 'classes.php';
                </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
