<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Class Management</h4>
                    <a href="classes.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Class
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['total']; ?></h3>
                                <p class="mb-0">Total Classes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['active']; ?></h3>
                                <p class="mb-0">Active Classes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['inactive']; ?></h3>
                                <p class="mb-0">Inactive Classes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['students']; ?></h3>
                                <p class="mb-0">Total Students</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search classes...">
                    </div>
                    <div class="col-md-6">
                        <select id="facultyFilter" class="form-select">
                            <option value="">All Faculties</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>"><?php echo htmlspecialchars($faculty['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Classes Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="classesTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Faculty</th>
                                <th>Department</th>
                                <th>Program</th>
                                <th>Semester</th>
                                <th>Students</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($classes)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="fas fa-school fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No classes found</h5>
                                            <p class="text-muted mb-3">Get started by adding your first class.</p>
                                            <a href="classes.php?action=add" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Add New Class
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($classes as $class): ?>
                                    <tr data-faculty="<?php echo $class['faculty_id']; ?>">
                                        <td><?php echo htmlspecialchars($class['name']); ?></td>
                                        <td><code><?php echo htmlspecialchars($class['code']); ?></code></td>
                                        <td>
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($class['faculty_name']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-info"><?php echo htmlspecialchars($class['department_name']); ?></span>
                                        </td>
                                        <td><?php echo ucfirst(htmlspecialchars($class['program'])); ?></td>
                                        <td><?php echo htmlspecialchars($class['semester']); ?></td>
                                        <td>
                                            <span class="badge badge-success"><?php echo $class['student_count_actual']; ?>/<?php echo $class['student_count']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $class['status'] === 'active' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($class['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="classes.php?action=edit&id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $class['id']; ?>)" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
