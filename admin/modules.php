<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Module Management';
$pageSubtitle = 'Manage academic modules and courses';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$moduleId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST && $action !== 'list') {
    try {
        $data = [
            'name' => sanitize($_POST['name']),
            'code' => strtoupper(sanitize($_POST['code'])),
            'description' => sanitize($_POST['description']),
            'credits' => (int)$_POST['credits'],
            'semester' => sanitize($_POST['semester']),
            'academic_year' => sanitize($_POST['academic_year']),
            'faculty_id' => (int)$_POST['faculty_id'],
            'department_id' => (int)$_POST['department_id'],
            'status' => sanitize($_POST['status'])
        ];
        
        if ($action === 'add') {
            $data['created_at'] = date('Y-m-d H:i:s');
            if ($db->insert('modules', $data)) {
                $message = 'Module created successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'edit' && $moduleId) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            if ($db->update('modules', $data, 'id = ?', [$moduleId])) {
                $message = 'Module updated successfully';
                $messageType = 'success';
                $action = 'list';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$modules = [];
$stats = [];
$faculties = [];
$departments = [];

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    
    $modules = $db->fetchAll("
        SELECT m.*, 
               f.name as faculty_name,
               d.name as department_name
        FROM modules m
        LEFT JOIN faculties f ON m.faculty_id = f.id
        LEFT JOIN departments d ON m.department_id = d.id
        ORDER BY f.name, d.name, m.name
    ");
    
    // Add counts separately if tables exist
    foreach ($modules as &$mod) {
        try {
            $mod['timetable_count'] = $db->count('timetables', 'module_id = ?', [$mod['id']]);
            $mod['exam_count'] = $db->count('exams', 'module_id = ?', [$mod['id']]);
        } catch (Exception $e) {
            $mod['timetable_count'] = 0;
            $mod['exam_count'] = 0;
        }
    }
    
    $stats = [
        'total' => $db->count('modules'),
        'active' => $db->count('modules', 'status = ?', ['active']),
        'inactive' => $db->count('modules', 'status = ?', ['inactive'])
    ];
    
    try {
        $result = $db->fetchRow('SELECT COUNT(DISTINCT module_id) as count FROM timetables');
        $stats['assigned'] = $result['count'] ?? 0;
    } catch (Exception $e) {
        $stats['assigned'] = 0;
    }
} catch (Exception $e) {
    $modules = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'assigned' => 0];
}

// Get module for editing
$module = null;
$selectedDeptJs = 'null';
if ($action === 'edit' && $moduleId) {
    $module = $db->fetchRow("SELECT * FROM modules WHERE id = ?", [$moduleId]);
    $selectedDeptJs = $module ? json_encode($module['department_id']) : 'null';
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-book"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stats-card-label">Total Modules</div>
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
            <div class="stats-card-icon yellow"><i class="fas fa-calendar-check"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['assigned']); ?></div>
            <div class="stats-card-label">Assigned</div>
        </div>
    </div>
</div>

<!-- Module Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-book text-primary"></i> Module Management
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" style="width: 200px;" onchange="filterByFaculty(this.value)">
                <option value="">All Faculties</option>
                <?php foreach ($faculties as $faculty): ?>
                    <option value="<?php echo $faculty['id']; ?>">
                        <?php echo htmlspecialchars($faculty['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search modules..." style="width: 300px;">
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Module
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="modulesTable">
                <thead>
                    <tr>
                        <th>Module Info</th>
                        <th>Faculty/Department</th>
                        <th>Academic Info</th>
                        <th>Teaching Days</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modules as $mod): ?>
                    <tr data-faculty="<?php echo $mod['faculty_id']; ?>">
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($mod['name']); ?></h6>
                            <small class="text-muted">Code: <strong><?php echo htmlspecialchars($mod['code']); ?></strong></small>
                            <?php if ($mod['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($mod['description'], 0, 60)); ?>...</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-primary" style="color: #000; font-weight: bold;"><?php echo htmlspecialchars($mod['faculty_name']); ?></span><br>
                            <span class="badge badge-info"><?php echo htmlspecialchars($mod['department_name']); ?></span>
                        </td>
                        <td>
                            <div class="academic-info">
                                <small><strong>Credits:</strong> <?php echo $mod['credits']; ?></small><br>
                                <small><strong>Semester:</strong> <?php echo $mod['semester']; ?></small><br>
                                <small><strong>Year:</strong> <?php echo htmlspecialchars($mod['academic_year']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="usage-info">
                                <span class="badge badge-success"><?php echo $mod['timetable_count']; ?> schedules</span><br>
                                <span class="badge badge-info"><?php echo $mod['exam_count']; ?> exams</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $mod['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($mod['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-info" onclick="viewModule(<?php echo $mod['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="?action=edit&id=<?php echo $mod['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="assigned.php?module_id=<?php echo $mod['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-calendar"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> text-primary"></i>
            <?php echo $action === 'add' ? 'Add New Module' : 'Edit Module'; ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">Module Information</h6>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Module Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($module['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Module Code *</label>
                        <input type="text" class="form-control" name="code" 
                               value="<?php echo htmlspecialchars($module['code'] ?? ''); ?>" 
                               style="text-transform: uppercase;" maxlength="10" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <div id="descriptionEditor" style="height: 200px;"><?php echo htmlspecialchars($module['description'] ?? ''); ?></div>
                        <textarea name="description" id="descriptionHidden" style="display: none;"><?php echo htmlspecialchars($module['description'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">Rich text editor with bullets, lists, bold, etc.</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Credits *</label>
                        <input type="number" class="form-control" name="credits" min="1" max="10" 
                               value="<?php echo htmlspecialchars($module['credits'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-primary mb-3">Academic Details</h6>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" required onchange="loadDepartments(this.value)">
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo ($module['faculty_id'] ?? '') == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <select class="form-control" name="department_id" required id="departmentSelect">
                            <option value="">Select Department</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-control" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1" <?php echo ($module['semester'] ?? '') == '1' ? 'selected' : ''; ?>>Semester 1</option>
                            <option value="2" <?php echo ($module['semester'] ?? '') == '2' ? 'selected' : ''; ?>>Semester 2</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select class="form-control" name="academic_year" required>
                            <option value="">Select Academic Year</option>
                            <?php for ($year = date('Y'); $year <= date('Y') + 2; $year++): ?>
                                <option value="<?php echo $year . '-' . ($year + 1); ?>" 
                                        <?php echo ($module['academic_year'] ?? '') == $year . '-' . ($year + 1) ? 'selected' : ''; ?>>
                                    <?php echo $year . '-' . ($year + 1); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo ($module['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($module['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Module' : 'Update Module'; ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Module Details Modal -->
<div class="modal fade" id="moduleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Module Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="moduleModalBody">
                <!-- Module details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<style>
.academic-info {
    line-height: 1.4;
}

.usage-info {
    line-height: 1.4;
}

.usage-info .badge {
    font-size: 0.7rem;
    margin-bottom: 2px;
}

#descriptionEditor {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    padding: 0.375rem 0.75rem;
}

.ql-toolbar {
    border-top: 1px solid #ced4da;
    border-left: 1px solid #ced4da;
    border-right: 1px solid #ced4da;
    border-top-left-radius: 0.375rem;
    border-top-right-radius: 0.375rem;
}

.ql-container {
    border-bottom: 1px solid #ced4da;
    border-left: 1px solid #ced4da;
    border-right: 1px solid #ced4da;
    border-bottom-left-radius: 0.375rem;
    border-bottom-right-radius: 0.375rem;
}
</style>

<!-- Include Quill.js for rich text editor -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>

<?php
$inlineJS = "
let quill;

document.addEventListener('DOMContentLoaded', function() {
    initializeRichTextEditor();
    initializeSearch();
});

function initializeRichTextEditor() {
    if (document.getElementById('descriptionEditor')) {
        quill = new Quill('#descriptionEditor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            }
        });
        
        // Update hidden textarea when form is submitted
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function() {
                document.getElementById('descriptionHidden').value = quill.root.innerHTML;
            });
        }
    }
    
    // Load departments if faculty is already selected (for edit mode)
    const facultySelect = document.getElementById('faculty_id');
    if (facultySelect && facultySelect.value) {
        const selectedDept = <?php echo $selectedDeptJs; ?>;
        loadDepartments(facultySelect.value, selectedDept);
    }
}

function initializeSearch() {
    document.getElementById('searchInput')?.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('#modulesTable tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
}

function filterByFaculty(facultyId) {
    const rows = document.querySelectorAll('#modulesTable tbody tr');
    rows.forEach(row => {
        if (!facultyId || row.getAttribute('data-faculty') === facultyId) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function loadDepartments(facultyId, selectedDeptId = '') {
    if (!facultyId) return;
    
    fetch('../api/get-departments.php?faculty_id=' + facultyId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.departments) {
                const select = document.getElementById('departmentSelect');
                select.innerHTML = '<option value=\"\">Select Department</option>';
                data.departments.forEach(dept => {
                    const selected = dept.id == selectedDeptId ? ' selected' : '';
                    select.innerHTML += '<option value=\"' + dept.id + '\"' + selected + '>' + dept.name + '</option>';
                });
            }
        })
        .catch(error => console.error('Error loading departments:', error));
}

function viewModule(moduleId) {
    fetch('../api/module-details.php?id=' + moduleId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('moduleModalBody').innerHTML = data.html;
                new bootstrap.Modal(document.getElementById('moduleModal')).show();
            }
        })
        .catch(error => console.error('Error loading module details:', error));
}
";

require_once 'includes/footer.php';
?>
