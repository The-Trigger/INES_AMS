<?php
/**
 * Student Modules Page
 * View enrolled modules and course materials
 */

$pageTitle = 'My Modules';
require_once 'includes/header.php';

// Get student's enrolled modules with detailed information
$modules = $security->getDatabase()->fetchAll(
    "SELECT m.*, 
            u.first_name as lecturer_first_name, u.last_name as lecturer_last_name, u.email as lecturer_email,
            t.id as lecturer_id,
            COUNT(DISTINCT a.id) as assignment_count,
            COUNT(DISTINCT fu.id) as material_count,
            AVG(g.grade) as average_grade
     FROM modules m
     JOIN class_modules cm ON m.id = cm.module_id
     LEFT JOIN lecturer_modules tm ON m.id = tm.module_id AND tm.status = 'active'
     LEFT JOIN lecturers t ON tm.lecturer_id = t.id
     LEFT JOIN users u ON t.user_id = u.id
     LEFT JOIN assignments a ON a.module_id = m.id
     LEFT JOIN file_uploads fu ON fu.related_id = m.id AND fu.related_type = 'module'
     LEFT JOIN grades g ON g.module_id = m.id AND g.student_id = ?
     WHERE cm.class_id = ?
     GROUP BY m.id
     ORDER BY m.name",
    [$currentUser['id'], $studentData['class_id']]
);

// Get module materials for the selected module
$selectedModuleId = $_GET['module_id'] ?? null;
$moduleMaterials = [];
$moduleAssignments = [];

// Validate module access (check if module belongs to student's class)
$canAccessModule = false;
if ($selectedModuleId) {
    $moduleCheck = $security->getDatabase()->fetchRow(
        "SELECT m.id FROM modules m 
         WHERE m.id = ? AND (m.class_id = ? OR m.id IN (
            SELECT module_id FROM module_assignments WHERE class_id = ?
         ))",
        [$selectedModuleId, $studentData['class_id'], $studentData['class_id']]
    );
    $canAccessModule = !is_null($moduleCheck);
}

if ($selectedModuleId && $canAccessModule) {
    $moduleMaterials = $security->getDatabase()->fetchAll(
        "SELECT fu.*, u.first_name, u.last_name
         FROM file_uploads fu
         LEFT JOIN users u ON fu.user_id = u.id
         WHERE fu.related_id = ? AND fu.related_type = 'module'
         ORDER BY fu.created_at DESC",
        [$selectedModuleId]
    );
    
    $moduleAssignments = $security->getDatabase()->fetchAll(
        "SELECT a.*, 
                CASE 
                    WHEN s.id IS NOT NULL THEN 'submitted'
                    WHEN a.due_date < NOW() THEN 'overdue'
                    ELSE 'pending'
                END as submission_status,
                s.submitted_at, s.file_path as submission_file,
                g.grade, g.feedback
         FROM assignments a
         LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = ?
         LEFT JOIN grades g ON g.assignment_id = a.id AND g.student_id = ?
         WHERE a.module_id = ?
         ORDER BY a.due_date ASC",
        [$currentUser['id'], $currentUser['id'], $selectedModuleId]
    );
}
?>

<div class="modules-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">My Assigned Modules</h2>
                <p class="text-muted mb-0">
                    View your enrolled modules, course materials, and assignments for 
                    <strong><?php echo getCurrentSemester(); ?>, <?php echo getCurrentAcademicYear(); ?></strong>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <div class="stats-summary">
                    <div class="stat-item">
                        <span class="stat-value"><?php echo count($modules); ?></span>
                        <span class="stat-label">Assigned Modules</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($modules)): ?>
        <!-- No Modules -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-book fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Modules Enrolled</h4>
                <p class="text-muted">You are not currently enrolled in any modules. Please contact your academic advisor.</p>
            </div>
        </div>
    <?php else: ?>
        <!-- Modules Grid -->
        <div class="row">
            <?php foreach ($modules as $module): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="module-card">
                        <div class="module-header">
                            <div class="module-info">
                                <h5 class="module-title"><?php echo htmlspecialchars($module['name']); ?></h5>
                                <span class="module-code"><?php echo htmlspecialchars($module['code']); ?></span>
                            </div>
                            <div class="module-credits">
                                <span class="credits-badge"><?php echo $module['credits'] ?? 3; ?> Credits</span>
                            </div>
                        </div>
                        
                        <div class="module-body">
                            <div class="module-description">
                                <p><?php echo htmlspecialchars(substr($module['description'] ?? 'No description available.', 0, 120)) . '...'; ?></p>
                            </div>
                            
                            <div class="module-lecturer">
                                <i class="fas fa-chalkboard-teacher me-2 text-success"></i>
                                <strong>Instructor:</strong>
                                <?php if ($module['lecturer_first_name']): ?>
                                    <span class="lecturer-name"><?php echo htmlspecialchars($module['lecturer_first_name'] . ' ' . $module['lecturer_last_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Not Assigned</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="module-stats">
                                <div class="stat-item-module">
                                    <i class="fas fa-tasks text-warning"></i>
                                    <span><?php echo $module['assignment_count']; ?> Assignments</span>
                                </div>
                                <div class="stat-item-module">
                                    <i class="fas fa-file-alt text-primary"></i>
                                    <span><?php echo $module['material_count']; ?> Materials</span>
                                </div>
                                <?php if ($module['average_grade']): ?>
                                    <div class="stat-item-module">
                                        <i class="fas fa-chart-line text-success"></i>
                                        <span><?php echo number_format($module['average_grade'], 1); ?>% Avg</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="module-actions">
                            <a href="?module_id=<?php echo $module['id']; ?>" class="btn btn-success btn-sm">
                                <i class="fas fa-eye me-1"></i>View Details
                            </a>
                            <a href="assignments.php?module_id=<?php echo $module['id']; ?>" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-tasks me-1"></i>Assignments
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($selectedModuleId): ?>
            <?php
            $selectedModule = array_filter($modules, function($m) use ($selectedModuleId) {
                return $m['id'] == $selectedModuleId;
            });
            $selectedModule = reset($selectedModule);
            ?>
            
            <!-- Module Details Modal/Section -->
            <div class="module-details mt-5">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-book text-primary me-2"></i>
                                <?php echo htmlspecialchars($selectedModule['name']); ?>
                                <span class="badge bg-primary ms-2"><?php echo htmlspecialchars($selectedModule['code']); ?></span>
                            </h4>
                            <a href="modules.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-1"></i>Close
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Module Information -->
                        <div class="row mb-4">
                            <div class="col-md-8">
                                <h6 class="text-muted mb-2">Description</h6>
                                <p><?php echo htmlspecialchars($selectedModule['description'] ?? 'No description available.'); ?></p>
                            </div>
                            <div class="col-md-4">
                                <div class="module-meta">
                                    <div class="meta-item">
                                        <strong>Credits:</strong> <?php echo $selectedModule['credits'] ?? 3; ?>
                                    </div>
                                    <div class="meta-item">
                                        <strong>Instructor:</strong> 
                                        <?php if ($selectedModule['lecturer_first_name']): ?>
                                            <?php echo htmlspecialchars($selectedModule['lecturer_first_name'] . ' ' . $selectedModule['lecturer_last_name']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not Assigned</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($selectedModule['lecturer_email']): ?>
                                        <div class="meta-item">
                                            <strong>Email:</strong> 
                                            <a href="mailto:<?php echo htmlspecialchars($selectedModule['lecturer_email']); ?>">
                                                <?php echo htmlspecialchars($selectedModule['lecturer_email']); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tabs for Materials and Assignments -->
                        <ul class="nav nav-tabs" id="moduleDetailsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="materials-tab" data-bs-toggle="tab" data-bs-target="#materials" type="button" role="tab">
                                    <i class="fas fa-file-alt me-2"></i>Course Materials (<?php echo count($moduleMaterials); ?>)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="assignments-tab" data-bs-toggle="tab" data-bs-target="#assignments" type="button" role="tab">
                                    <i class="fas fa-tasks me-2"></i>Assignments (<?php echo count($moduleAssignments); ?>)
                                </button>
                            </li>
                        </ul>
                        
                        <div class="tab-content" id="moduleDetailsTabContent">
                            <!-- Course Materials Tab -->
                            <div class="tab-pane fade show active" id="materials" role="tabpanel">
                                <div class="materials-list mt-3">
                                    <?php if (!empty($moduleMaterials)): ?>
                                        <?php foreach ($moduleMaterials as $material): ?>
                                            <div class="material-item">
                                                <div class="material-icon">
                                                    <?php
                                                    $extension = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
                                                    $iconClass = 'fas fa-file';
                                                    if (in_array($extension, ['pdf'])) $iconClass = 'fas fa-file-pdf text-danger';
                                                    elseif (in_array($extension, ['doc', 'docx'])) $iconClass = 'fas fa-file-word text-primary';
                                                    elseif (in_array($extension, ['ppt', 'pptx'])) $iconClass = 'fas fa-file-powerpoint text-warning';
                                                    elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) $iconClass = 'fas fa-file-image text-success';
                                                    ?>
                                                    <i class="<?php echo $iconClass; ?>"></i>
                                                </div>
                                                <div class="material-info">
                                                    <h6 class="material-title"><?php echo htmlspecialchars($material['title']); ?></h6>
                                                    <p class="material-description"><?php echo htmlspecialchars($material['description'] ?? ''); ?></p>
                                                    <small class="text-muted">
                                                        Uploaded by <?php echo htmlspecialchars($material['first_name'] . ' ' . $material['last_name']); ?>
                                                        on <?php echo formatDate($material['created_at'], 'M j, Y'); ?>
                                                    </small>
                                                </div>
                                                <div class="material-actions">
                                                    <a href="../uploads/materials/<?php echo htmlspecialchars($material['file_path']); ?>" 
                                                       class="btn btn-outline-primary btn-sm" target="_blank">
                                                        <i class="fas fa-download me-1"></i>Download
                                                    </a>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No course materials available yet.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Assignments Tab -->
                            <div class="tab-pane fade" id="assignments" role="tabpanel">
                                <div class="assignments-list mt-3">
                                    <?php if (!empty($moduleAssignments)): ?>
                                        <?php foreach ($moduleAssignments as $assignment): ?>
                                            <div class="assignment-card <?php echo $assignment['submission_status']; ?>">
                                                <div class="assignment-header">
                                                    <h6 class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></h6>
                                                    <span class="assignment-status status-<?php echo $assignment['submission_status']; ?>">
                                                        <?php echo ucfirst($assignment['submission_status']); ?>
                                                    </span>
                                                </div>
                                                <div class="assignment-meta">
                                                    <span><i class="fas fa-calendar me-1"></i>Due: <?php echo formatDate($assignment['due_date'], 'M j, Y g:i A'); ?></span>
                                                    <?php if ($assignment['grade']): ?>
                                                        <span><i class="fas fa-star me-1"></i>Grade: <?php echo $assignment['grade']; ?>%</span>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="assignment-description"><?php echo htmlspecialchars(substr($assignment['description'], 0, 150)) . '...'; ?></p>
                                                <div class="assignment-actions">
                                                    <a href="assignments.php?id=<?php echo $assignment['id']; ?>" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-eye me-1"></i>View Details
                                                    </a>
                                                    <?php if ($assignment['submission_status'] === 'pending'): ?>
                                                        <a href="assignments.php?id=<?php echo $assignment['id']; ?>&action=submit" class="btn btn-success btn-sm">
                                                            <i class="fas fa-upload me-1"></i>Submit
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No assignments available for this module.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.page-header {
    background: linear-gradient(135deg, var(--success-color) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
}

.page-header h2 {
    color: white;
    font-weight: 700;
}

.page-header .text-muted {
    color: rgba(255, 255, 255, 0.9) !important;
}

.stats-summary {
    text-align: center;
    background: rgba(255, 255, 255, 0.2);
    padding: 1rem;
    border-radius: 12px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: white;
}

.stat-label {
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.9);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.module-actions {
    padding: 1rem 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 0.5rem;
}

.module-actions .btn {
    flex: 1;
}

.module-meta .meta-item {
    margin-bottom: 0.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #e9ecef;
}

.module-meta .meta-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.module-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    margin-bottom: 20px;
    border: 2px solid transparent;
}

.module-card:hover {
    box-shadow: 0 4px 16px rgba(34, 197, 94, 0.2);
    transform: translateY(-3px);
    border-color: var(--primary-color);
}

.module-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.module-info {
    flex: 1;
}

.module-title {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: white;
}

.module-code {
    font-size: 0.9rem;
    opacity: 0.95;
    background: rgba(255, 255, 255, 0.2);
    padding: 0.25rem 0.75rem;
    border-radius: 6px;
    display: inline-block;
}

.module-credits {
    margin-left: 1rem;
}

.credits-badge {
    background: var(--yellow-accent);
    color: var(--black-color);
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.85rem;
}

.module-body {
    padding: 1.5rem;
}

.module-description {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.6;
    margin-bottom: 1rem;
    min-height: 60px;
}

.module-lecturer {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
    font-size: 0.9rem;
}

.lecturer-name {
    font-weight: 600;
    color: var(--primary-dark);
}

.module-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1rem;
}

.stat-item-module {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: #f8f9fa;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
}

.stat-item-module i {
    font-size: 1rem;
}

.material-item {
    display: flex;
    align-items: flex-start;
    padding: 1rem;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
}

.material-item:hover {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    transform: translateY(-1px);
}

.material-icon {
    font-size: 2rem;
    margin-right: 1rem;
    flex-shrink: 0;
}

.material-info {
    flex-grow: 1;
}

.material-title {
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.material-description {
    margin-bottom: 0.5rem;
    color: #6c757d;
}

.material-actions {
    flex-shrink: 0;
}

.assignment-card {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
    border-left: 4px solid transparent;
}

.assignment-card.pending { border-left-color: var(--yellow-accent); }
.assignment-card.submitted { border-left-color: var(--primary-color); }
.assignment-card.graded { border-left-color: var(--success-color); }
.assignment-card.overdue { border-left-color: var(--danger-color); }

.assignment-header {
    display: flex;
    justify-content: between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
}

.assignment-title {
    margin: 0;
    font-weight: 600;
}

.assignment-meta {
    display: flex;
    gap: 1rem;
    font-size: 0.85rem;
    color: #6c757d;
    margin-bottom: 0.75rem;
}

.assignment-description {
    color: #495057;
    margin-bottom: 1rem;
}

.assignment-actions {
    display: flex;
    gap: 0.5rem;
}

@media (max-width: 768px) {
    .assignment-header {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .assignment-meta {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .material-item {
        flex-direction: column;
        text-align: center;
    }
    
    .material-icon {
        margin-right: 0;
        margin-bottom: 1rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
