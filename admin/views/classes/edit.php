<?php // Access restriction removed for super admin pages ?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit text-primary"></i> Edit Class
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo $classId; ?>">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Class Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($class['name']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Class Code *</label>
                        <input type="text" class="form-control" name="code" 
                               value="<?php echo htmlspecialchars($class['code']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Student Count *</label>
                        <input type="number" class="form-control" name="student_count" 
                               value="<?php echo htmlspecialchars($class['student_count']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description"><?php echo htmlspecialchars($class['description']); ?></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="active" <?php echo $class['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $class['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" required onchange="loadDepartments(this.value)">
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo $class['faculty_id'] == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" name="department_id" required id="departmentSelect">
                            <option value="">Select Department</option>
                            <!-- Will be populated via JavaScript -->
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Program *</label>
                        <select class="form-control" name="program" required onchange="toggleTimeSlot(this.value)">
                            <option value="day" <?php echo $class['program'] === 'day' ? 'selected' : ''; ?>>Day</option>
                            <option value="evening" <?php echo $class['program'] === 'evening' ? 'selected' : ''; ?>>Evening</option>
                            <option value="weekend" <?php echo $class['program'] === 'weekend' ? 'selected' : ''; ?>>Weekend</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Time Slot</label>
                        <select class="form-control" name="time_slot" id="timeSlotSelect">
                            <option value="">Select Time Slot</option>
                            <!-- Will be populated via JavaScript -->
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select class="form-control" name="academic_year" required>
                            <?php for ($year = date('Y'); $year >= date('Y') - 2; $year--): ?>
                                <option value="<?php echo $year . '-' . ($year + 1); ?>" 
                                        <?php echo $class['academic_year'] === $year . '-' . ($year + 1) ? 'selected' : ''; ?>>
                                    <?php echo $year . '-' . ($year + 1); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-control" name="semester" required>
                            <option value="1" <?php echo $class['semester'] === '1' ? 'selected' : ''; ?>>Semester 1</option>
                            <option value="2" <?php echo $class['semester'] === '2' ? 'selected' : ''; ?>>Semester 2</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>