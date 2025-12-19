<?php // Access restriction removed for super admin pages ?>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-users"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Classes</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['active']); ?></div>
            <div class="stats-card-label">Active</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-pause-circle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['inactive']); ?></div>
            <div class="stats-card-label">Inactive</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-user-graduate"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['students']); ?></div>
            <div class="stats-card-label">Total Students</div>
        </div>
    </div>
</div>

<!-- Class Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-users text-primary"></i> Class Management
        </h5>
        <div class="d-flex gap-2">
            <input type="text" class="form-control" id="searchInput" placeholder="Search classes..." style="width: 300px;">
            <a href="?action=add&step=1" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Class
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="classesTable">
                <thead>
                    <tr>
                        <th>Class Info</th>
                        <th>Faculty/Department</th>
                        <th>Leaders</th>
                        <th>Program</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $class): ?>
                    <tr>
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($class['name']); ?></h6>
                            <small class="text-muted">Code: <strong><?php echo htmlspecialchars($class['code']); ?></strong></small>
                            <?php if (!empty($class['description'] ?? '')): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($class['description'], 0, 50)); ?>...</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-primary" style="color: #000; font-weight: bold;"><?php echo htmlspecialchars($class['faculty_name']); ?></span><br>
                            <span class="badge badge-info"><?php echo htmlspecialchars($class['department_name']); ?></span>
                        </td>
                        <td>
                            <?php if (!empty($class['boy_leader'] ?? '')): ?>
                                <small><strong>Boy:</strong> <?php echo htmlspecialchars($class['boy_leader']); ?></small><br>
                            <?php endif; ?>
                            <?php if (!empty($class['girl_leader'] ?? '')): ?>
                                <small><strong>Girl:</strong> <?php echo htmlspecialchars($class['girl_leader']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $program = $class['program'] ?? 'regular';
                            $badge_class = match($program) {
                                'day' => 'success',
                                'evening' => 'warning',
                                default => 'info'
                            };
                            ?>
                            <span class="badge badge-<?php echo $badge_class; ?>">
                                <?php echo ucfirst($program); ?>
                            </span>
                            <?php if (!empty($class['time_slot'] ?? '')): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($class['time_slot']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-success"><?php echo $class['student_count_actual']; ?> / <?php echo $class['student_count']; ?></span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $class['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($class['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=edit&id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="students.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-user-graduate"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $class['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>