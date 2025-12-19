<?php
$db = new Database();
$scope = getStaffScope();
$departmentId = (int)$scope['id'];
$deptInfo = $db->fetchRow("SELECT faculty_id FROM departments WHERE id = ?", [$departmentId]);
$faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
$departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' AND id = ? ORDER BY name", [$departmentId]);
?>

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus text-primary"></i> Add New Class
            </h5>
            <div class="step-indicator">
                <span class="step <?php echo $step >= 1 ? 'active' : ''; ?>">1</span>
                <span class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</span>
                <span class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if ($step == 1) { ?>
        <!-- Step 1: Basic Info -->
        <h6 class="text-primary mb-3">Step 1: Basic Information</h6>
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Class Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Class Code *</label>
                        <input type="text" class="form-control" name="code" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['code'] ?? ''); ?>" 
                               style="text-transform: uppercase;" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Expected Student Count *</label>
                        <input type="number" class="form-control" name="student_count" min="1" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['student_count'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($_SESSION['class_form']['description'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-secondary mb-3">Class Leaders</h6>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Boy Leader Name</label>
                        <input type="text" class="form-control" name="boy_leader" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['boy_leader'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Boy Leader Contact</label>
                        <input type="text" class="form-control" name="boy_leader_contact" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['boy_leader_contact'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Boy Leader Email</label>
                        <input type="email" class="form-control" name="boy_leader_email" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['boy_leader_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Girl Leader Name</label>
                        <input type="text" class="form-control" name="girl_leader" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['girl_leader'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Girl Leader Contact</label>
                        <input type="text" class="form-control" name="girl_leader_contact" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['girl_leader_contact'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Girl Leader Email</label>
                        <input type="email" class="form-control" name="girl_leader_email" 
                               value="<?php echo htmlspecialchars($_SESSION['class_form']['girl_leader_email'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php } else if ($step == 2) { ?>
        <!-- Step 2: Academic Info -->
        <h6 class="text-primary mb-3">Step 2: Academic Information</h6>
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo ($_SESSION['class_form']['faculty_id'] ?? $deptInfo['faculty_id'] ?? '') == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" name="department_id" required id="departmentSelect" disabled>
                            <option value="<?php echo $departmentId; ?>" selected>
                                <?php 
                                $deptName = $db->fetchRow("SELECT name FROM departments WHERE id = ?", [$departmentId]);
                                echo htmlspecialchars($deptName['name'] ?? 'Department');
                                ?>
                            </option>
                        </select>
                        <input type="hidden" name="department_id" value="<?php echo $departmentId; ?>">
                        <small class="text-muted">Department is automatically set to your department.</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-control" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1" <?php echo ($_SESSION['class_form']['semester'] ?? '') == '1' ? 'selected' : ''; ?>>Semester 1</option>
                            <option value="2" <?php echo ($_SESSION['class_form']['semester'] ?? '') == '2' ? 'selected' : ''; ?>>Semester 2</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select class="form-control" name="academic_year" required>
                            <option value="">Select Academic Year</option>
                            <?php for ($year = date('Y'); $year <= date('Y') + 2; $year++): ?>
                                <option value="<?php echo $year . '-' . ($year + 1); ?>" 
                                        <?php echo ($_SESSION['class_form']['academic_year'] ?? '') == $year . '-' . ($year + 1) ? 'selected' : ''; ?>>
                                    <?php echo $year . '-' . ($year + 1); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Program *</label>
                        <select class="form-control" name="program" required onchange="toggleTimeSlot(this.value)">
                            <option value="">Select Program</option>
                            <option value="day" <?php echo ($_SESSION['class_form']['program'] ?? '') == 'day' ? 'selected' : ''; ?>>Day</option>
                            <option value="evening" <?php echo ($_SESSION['class_form']['program'] ?? '') == 'evening' ? 'selected' : ''; ?>>Evening</option>
                            <option value="weekend" <?php echo ($_SESSION['class_form']['program'] ?? '') == 'weekend' ? 'selected' : ''; ?>>Weekend</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3" id="timeSlotGroup">
                        <label class="form-label">Time Slot</label>
                        <select class="form-control" name="time_slot" id="timeSlotSelect">
                            <option value="">Select Time Slot</option>
                            <!-- Will be populated via JavaScript -->
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=1" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
        
        <?php } else if ($step == 3) { ?>
        <!-- Step 3: Review & Confirm -->
        <h6 class="text-primary mb-3">Step 3: Review & Confirm</h6>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-secondary">Basic Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Class Name:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['name'] ?? ''); ?></td></tr>
                    <tr><td><strong>Class Code:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['code'] ?? ''); ?></td></tr>
                    <tr><td><strong>Student Count:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['student_count'] ?? ''); ?></td></tr>
                    <tr><td><strong>Description:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['description'] ?? 'N/A'); ?></td></tr>
                </table>
                
                <h6 class="text-secondary mt-3">Class Leaders</h6>
                <table class="table table-sm">
                    <tr><td><strong>Boy Leader:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['boy_leader'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Boy Contact:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['boy_leader_contact'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Boy Email:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['boy_leader_email'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Girl Leader:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['girl_leader'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Girl Contact:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['girl_leader_contact'] ?? 'N/A'); ?></td></tr>
                    <tr><td><strong>Girl Email:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['girl_leader_email'] ?? 'N/A'); ?></td></tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <h6 class="text-secondary">Academic Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Faculty:</strong></td><td>
                        <?php 
                        if (isset($_SESSION['class_form']['faculty_id'])) {
                            $fac = $db->fetchRow('SELECT name FROM faculties WHERE id = ?', [$_SESSION['class_form']['faculty_id']]);
                            echo htmlspecialchars($fac['name'] ?? 'N/A');
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </td></tr>
                    <tr><td><strong>Department:</strong></td><td>
                        <?php 
                        $deptName = $db->fetchRow('SELECT name FROM departments WHERE id = ?', [$departmentId]);
                        echo htmlspecialchars($deptName['name'] ?? 'N/A');
                        ?>
                    </td></tr>
                    <tr><td><strong>Semester:</strong></td><td>Semester <?php echo htmlspecialchars($_SESSION['class_form']['semester'] ?? ''); ?></td></tr>
                    <tr><td><strong>Academic Year:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['academic_year'] ?? ''); ?></td></tr>
                    <tr><td><strong>Program:</strong></td><td><?php echo ucfirst(htmlspecialchars($_SESSION['class_form']['program'] ?? '')); ?></td></tr>
                    <tr><td><strong>Time Slot:</strong></td><td><?php echo htmlspecialchars($_SESSION['class_form']['time_slot'] ?? 'N/A'); ?></td></tr>
                </table>
            </div>
        </div>
        
        <form method="POST">
            <input type="hidden" name="final_submit" value="1">
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=2" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Class
                </button>
            </div>
        </form>
        <?php } ?>
    </div>
</div>

