<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Edit Class</h4>
                    <a href="classes.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Classes
                    </a>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="classes.php?action=edit&id=<?php echo $classId; ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Class Name *</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($class['name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="code" class="form-label">Class Code *</label>
                                <input type="text" class="form-control" id="code" name="code" value="<?php echo htmlspecialchars($class['code']); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="student_count" class="form-label">Student Count *</label>
                                <input type="number" class="form-control" id="student_count" name="student_count" value="<?php echo htmlspecialchars($class['student_count']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($class['description']); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="faculty_id" class="form-label">Faculty *</label>
                                <select class="form-select" id="faculty_id" name="faculty_id" required>
                                    <option value="">Select Faculty</option>
                                    <?php foreach ($faculties as $faculty): ?>
                                        <option value="<?php echo $faculty['id']; ?>" <?php echo ($class['faculty_id'] == $faculty['id']) ? 'selected' : ''; ?>>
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
                                    <option value="Fall" <?php echo ($class['semester'] === 'Fall') ? 'selected' : ''; ?>>Fall</option>
                                    <option value="Spring" <?php echo ($class['semester'] === 'Spring') ? 'selected' : ''; ?>>Spring</option>
                                    <option value="Summer" <?php echo ($class['semester'] === 'Summer') ? 'selected' : ''; ?>>Summer</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="academic_year" class="form-label">Academic Year *</label>
                                <input type="text" class="form-control" id="academic_year" name="academic_year" value="<?php echo htmlspecialchars($class['academic_year']); ?>" placeholder="e.g., 2023-2024" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="program" class="form-label">Program *</label>
                                <select class="form-select" id="program" name="program" required>
                                    <option value="">Select Program</option>
                                    <option value="day" <?php echo ($class['program'] === 'day') ? 'selected' : ''; ?>>Day</option>
                                    <option value="evening" <?php echo ($class['program'] === 'evening') ? 'selected' : ''; ?>>Evening</option>
                                    <option value="weekend" <?php echo ($class['program'] === 'weekend') ? 'selected' : ''; ?>>Weekend</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="time_slot" class="form-label">Time Slot</label>
                                <select class="form-select" id="timeSlotSelect" name="time_slot">
                                    <option value="">Select Time Slot</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status *</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active" <?php echo ($class['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($class['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="boy_leader" class="form-label">Boy Leader</label>
                                <input type="text" class="form-control" id="boy_leader" name="boy_leader" value="<?php echo htmlspecialchars($class['boy_leader'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="boy_leader_contact" class="form-label">Boy Leader Contact</label>
                                <input type="text" class="form-control" id="boy_leader_contact" name="boy_leader_contact" value="<?php echo htmlspecialchars($class['boy_leader_contact'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="girl_leader" class="form-label">Girl Leader</label>
                                <input type="text" class="form-control" id="girl_leader" name="girl_leader" value="<?php echo htmlspecialchars($class['girl_leader'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="girl_leader_contact" class="form-label">Girl Leader Contact</label>
                                <input type="text" class="form-control" id="girl_leader_contact" name="girl_leader_contact" value="<?php echo htmlspecialchars($class['girl_leader_contact'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="classes.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Update Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if (isset($redirectToList)): ?>
<script>
    window.location.href = 'classes.php';
</script>
<?php endif; ?>
