<?php
$pageTitle = 'Notices';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Notices', 'url' => 'notices.php']
];
require_once '../includes/header.php';

$roleKey = strtolower($currentUser['role'] ?? '');
$isLecturer = in_array($roleKey, ['lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor'], true);
$isDeptHead = ($roleKey === 'department_head');
$isFacultyHead = in_array($roleKey, ['faculty_head', 'dean', 'faculty_secretary'], true);
$scope = getStaffScope();

if ($isFacultyHead) {
    // Faculty Head - Manage notices for faculty
    require_once __DIR__ . '/../../config/functions.php';
    $facultySecurity = new FacultySecurity();
    $facultySecurity->validateAccess();
    $db = $facultySecurity->getDatabase();
    $facultyId = $facultySecurity->getFacultyId();
    $facultyData = $facultySecurity->getFacultyData();

    // Get all departments in faculty
    $departments = $facultySecurity->getAssignedDepartments(true);

    // Get all staff in faculty departments
    $departmentIds = array_map(fn($d) => (int)$d['id'], $departments);
    if (!empty($departmentIds)) {
        $placeholders = implode(',', array_fill(0, count($departmentIds), '?'));
        $staff = $db->fetchAll(
            "SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.role
             FROM users u
             WHERE (u.department_id IN ({$placeholders}) OR u.faculty_id = ?)
             AND u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor', 'department_head', 'department_secretary')
             ORDER BY u.first_name, u.last_name",
            array_merge($departmentIds, [$facultyId])
        );
    } else {
        $staff = [];
    }

    // Get HoDs for each department
    $hodsByDepartment = [];
    foreach ($departments as $dept) {
        $deptId = (int)$dept['id'];
        $hods = $db->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email
             FROM users u
             WHERE u.department_id = ? AND u.role = 'department_head'
             ORDER BY u.first_name",
            [$deptId]
        );
        $hodsByDepartment[$deptId] = $hods;
    }

    // Get notices created by faculty head
    $notices = $db->fetchAll(
        "SELECT n.*
         FROM notices n
         WHERE n.created_by = ?
         ORDER BY n.created_at DESC
         LIMIT 100",
        [$currentUser['id']]
    );
} elseif ($isLecturer) {
    $lecturerSecurity = new LecturerSecurity();
    $lecturerSecurity->validateAccess();
    $db = $lecturerSecurity->getDatabase();

    $assignedClasses = $lecturerSecurity->getAssignedClasses(true);
    $classMap = [];
    $studentsByClass = [];
    foreach ($assignedClasses as $classRow) {
        $classId = (int)$classRow['id'];
        $classMap[$classId] = $classRow;
        $studentsByClass[$classId] = $db->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email
             FROM users u
             JOIN students s ON s.user_id = u.id
             WHERE s.class_id = ? AND u.role = 'student'
             ORDER BY u.first_name, u.last_name",
            [$classId]
        );
    }

    $notices = $db->fetchAll(
        "SELECT n.*
         FROM notices n
         WHERE n.created_by = ?
         ORDER BY n.created_at DESC
         LIMIT 100",
        [$currentUser['id']]
    );

    $staffRoles = [
        'department_head' => 'Head of Department',
        'department_secretary' => 'Department Secretary',
        'faculty_dean' => 'Dean',
        'finance' => 'Finance Office',
        'director_academics' => 'Director of Academics',
        'director_laboratories' => 'Laboratory Director',
        'ict_director' => 'ICT Director'
    ];
} elseif ($isDeptHead && $scope['type'] === 'department') {
    $db = new Database();
    $departmentId = (int)$scope['id'];
    
    // Get department classes and students
    $classes = $db->fetchAll("SELECT id, name, code FROM classes WHERE department_id = ? ORDER BY name", [$departmentId]);
    $studentsByClass = [];
    foreach ($classes as $class) {
        $classId = (int)$class['id'];
        $studentsByClass[$classId] = $db->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email
             FROM users u
             JOIN students s ON s.user_id = u.id
             WHERE s.class_id = ? AND u.role = 'student'
             ORDER BY u.first_name, u.last_name",
            [$classId]
        );
    }
    
    // Get lecturers in department
    $lecturers = $db->fetchAll(
        "SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.role
         FROM users u
         JOIN modules m ON m.assigned_lecturer_id = u.id
         JOIN classes c ON m.class_id = c.id
         WHERE u.role IN ('lecturer', 'senior_lecturer', 'head_lecturer', 'lecturer_supervisor') 
         AND c.department_id = ?
         ORDER BY u.first_name",
        [$departmentId]
    );
    
    // Staff roles for chatting
    $staffRoles = [
        'department_head' => 'Head of Department',
        'department_secretary' => 'Department Secretary',
        'faculty_dean' => 'Dean',
        'finance' => 'Finance Office',
        'director_academics' => 'Director of Academics',
        'director_laboratories' => 'Laboratory Director',
        'ict_director' => 'ICT Director'
    ];
    
    // Get notices created by HoD
    $notices = $db->fetchAll(
        "SELECT n.*
         FROM notices n
         WHERE n.created_by = ?
         ORDER BY n.created_at DESC
         LIMIT 100",
        [$currentUser['id']]
    );
    
    // Get messages for chatting
    $messages = $db->fetchAll(
        "SELECT m.*, 
                CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                u.role as sender_role
         FROM messages m
         LEFT JOIN users u ON m.sender_id = u.id
         WHERE (m.sender_id = ? OR 
                (m.recipient_type = 'role' AND m.recipient_id = ?) OR
                (m.recipient_type = 'department' AND m.recipient_id = ?))
         ORDER BY m.created_at DESC
         LIMIT 100",
        [$currentUser['id'], $roleKey, $departmentId]
    );
} else {
    $db = new Database();
    $notices = $db->fetchAll(
        "SELECT n.id, n.title, n.created_at, u.first_name, u.last_name
         FROM notices n
         LEFT JOIN users u ON u.id = n.created_by
         ORDER BY n.created_at DESC
         LIMIT 200"
    );
}
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-bullhorn"></i> Notices</h3>
    </div>
    <div class="card-content">
        <?php if (!$isFacultyHead && !$isLecturer && !($isDeptHead && $scope['type'] === 'department')): ?>
            <!-- Post Notice Button (Top Right) -->
            <div class="d-flex justify-content-end mb-3">
                <button type="button" class="btn btn-primary" id="postNoticeBtn">
                    <i class="fas fa-plus"></i> Post Notice
                </button>
            </div>
        <?php endif; ?>
        
        <?php if ($isFacultyHead): ?>
            <!-- Faculty Head Notices with Sidebar -->
            <div class="row">
                <!-- Left Sidebar - Recent Notices -->
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-list me-2"></i>Recent Notices</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush" id="noticesSidebar" style="max-height: 600px; overflow-y: auto;">
                                <?php if (empty($notices)): ?>
                                    <div class="list-group-item text-muted text-center py-4">
                                        <i class="fas fa-inbox"></i><br>
                                        <small>No notices yet</small>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notices as $notice):
                                        $createdDate = new DateTime($notice['created_at']);
                                        $now = new DateTime();
                                        $daysDiff = $now->diff($createdDate)->days;
                                        $canEdit = $daysDiff <= 3;
                                    ?>
                                        <a href="#" class="list-group-item list-group-item-action notice-item"
                                           data-notice-id="<?php echo (int)$notice['id']; ?>"
                                           data-notice-title="<?php echo htmlspecialchars($notice['title']); ?>"
                                           data-notice-body="<?php echo htmlspecialchars($notice['body']); ?>"
                                           data-can-edit="<?php echo $canEdit ? '1' : '0'; ?>">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1 text-truncate"><?php echo htmlspecialchars($notice['title']); ?></h6>
                                                <?php if (!$canEdit): ?>
                                                    <small><i class="fas fa-lock text-muted" title="Cannot edit (>3 days old)"></i></small>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted"><?php echo $createdDate->format('M d, Y'); ?></small>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content - Notice Form -->
                <div class="col-md-9">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0" id="formTitle"><i class="fas fa-plus-circle me-2"></i>New Notice</h5>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="newNoticeBtn">
                                    <i class="fas fa-plus"></i> New Notice
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <form id="facultyNoticeForm">
                                <input type="hidden" name="action" value="create" id="formAction">
                                <input type="hidden" name="notice_id" value="" id="noticeId">

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="title" id="noticeTitle" placeholder="Enter notice title" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Send To <span class="text-danger">*</span></label>
                                    <select class="form-select" id="facultySendToType" required>
                                        <option value="">-- Select Recipient Type --</option>
                                        <option value="departments">Department(s)</option>
                                        <option value="staff">Staff Member(s)</option>
                                        <option value="hod">Head of Department</option>
                                    </select>
                                </div>

                                <!-- Department Selection -->
                                <div class="mb-3 d-none" id="departmentSelectionContainer">
                                    <label class="form-label fw-semibold">Select Department(s)</label>
                                    <select class="form-select" id="departmentSelect" multiple size="5">
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo (int)$dept['id']; ?>">
                                                <?php echo htmlspecialchars($dept['name'] . ' (' . $dept['code'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Hold CTRL (or CMD) to select multiple departments</small>
                                </div>

                                <!-- Staff Selection -->
                                <div class="mb-3 d-none" id="staffSelectionContainer">
                                    <label class="form-label fw-semibold">Select Staff Member(s)</label>
                                    <input type="text" class="form-control mb-2" id="staffSearchInput" placeholder="Search staff by name...">
                                    <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                                        <?php if (empty($staff)): ?>
                                            <p class="text-muted mb-0">No staff found</p>
                                        <?php else: ?>
                                            <?php foreach ($staff as $staffMember): ?>
                                                <div class="form-check staff-checkbox">
                                                    <input class="form-check-input" type="checkbox" value="<?php echo (int)$staffMember['id']; ?>"
                                                           id="staff<?php echo (int)$staffMember['id']; ?>"
                                                           data-name="<?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?>">
                                                    <label class="form-check-label" for="staff<?php echo (int)$staffMember['id']; ?>">
                                                        <?php echo htmlspecialchars($staffMember['first_name'] . ' ' . $staffMember['last_name']); ?>
                                                        <small class="text-muted">(<?php echo htmlspecialchars(RoleAccess::getRoleDisplayName($staffMember['role'])); ?>)</small>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- HoD Selection -->
                                <div class="mb-3 d-none" id="hodSelectionContainer">
                                    <label class="form-label fw-semibold">Select Department (to send to HoD)</label>
                                    <select class="form-select" id="hodDepartmentSelect">
                                        <option value="">-- Select Department --</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo (int)$dept['id']; ?>">
                                                <?php echo htmlspecialchars($dept['name']); ?>
                                                <?php if (!empty($hodsByDepartment[(int)$dept['id']])): ?>
                                                    (<?php echo count($hodsByDepartment[(int)$dept['id']]); ?> HoD)
                                                <?php else: ?>
                                                    (No HoD assigned)
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                                    <!-- Custom Rich Text Editor -->
                                    <div class="border rounded">
                                        <div class="bg-light border-bottom p-2" id="richEditorToolbar">
                                            <div class="btn-group btn-group-sm me-2" role="group">
                                                <button type="button" class="btn btn-outline-secondary" data-command="bold" title="Bold">
                                                    <i class="fas fa-bold"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" data-command="italic" title="Italic">
                                                    <i class="fas fa-italic"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" data-command="underline" title="Underline">
                                                    <i class="fas fa-underline"></i>
                                                </button>
                                            </div>
                                            <div class="btn-group btn-group-sm me-2" role="group">
                                                <button type="button" class="btn btn-outline-secondary" data-command="insertUnorderedList" title="Bullet List">
                                                    <i class="fas fa-list-ul"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" data-command="insertOrderedList" title="Numbered List">
                                                    <i class="fas fa-list-ol"></i>
                                                </button>
                                            </div>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-secondary" id="addBorderBtn" title="Add Border">
                                                    <i class="fas fa-border-style"></i> Border
                                                </button>
                                            </div>
                                        </div>
                                        <div id="richEditor" contenteditable="true" class="p-3" style="min-height: 250px; max-height: 400px; overflow-y: auto;">
                                            <p>Type your message here...</p>
                                        </div>
                                    </div>
                                    <input type="hidden" name="body" id="noticeBody">
                                </div>

                                <div class="d-flex justify-content-between">
                                    <div>
                                        <button type="submit" class="btn btn-primary" id="submitBtn">
                                            <i class="fas fa-paper-plane"></i> Send Notice
                                        </button>
                                        <button type="button" class="btn btn-danger d-none" id="deleteBtn">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                    <span class="text-muted small" id="editWarning"></span>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($isLecturer): ?>
            <div class="border rounded p-3 mb-4 bg-light">
                <h5 class="mb-3 text-success"><i class="fas fa-edit me-2"></i>Compose Notice</h5>
                <form id="noticeForm" method="post" action="../api/notices.php">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="module_ids" value="">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" placeholder="Enter notice title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Send To</label>
                        <select class="form-select" id="noticeTargetType" required>
                            <option value="class">Assigned Classes</option>
                            <option value="student">Specific Students</option>
                            <option value="role">Key Staff Roles</option>
                        </select>
                    </div>
                    <div class="mb-3" id="classTargetContainer">
                        <label class="form-label">Select Classes</label>
                        <select class="form-select" id="classTargetSelect" multiple>
                            <?php foreach ($assignedClasses as $classRow): ?>
                                <option value="class:<?php echo (int)$classRow['id']; ?>"><?php echo htmlspecialchars($classRow['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Hold CTRL (or CMD) to select multiple classes.</small>
                    </div>
                    <div class="mb-3 d-none" id="studentTargetContainer">
                        <label class="form-label">Select Students</label>
                        <div class="accordion" id="studentAccordion">
                            <?php foreach ($studentsByClass as $classId => $students): ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="heading<?php echo $classId; ?>">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $classId; ?>" aria-expanded="false" aria-controls="collapse<?php echo $classId; ?>">
                                            <?php echo htmlspecialchars($classMap[$classId]['name'] ?? 'Class'); ?>
                                        </button>
                                    </h2>
                                    <div id="collapse<?php echo $classId; ?>" class="accordion-collapse collapse" data-bs-parent="#studentAccordion">
                                        <div class="accordion-body">
                                            <?php if (empty($students)): ?>
                                                <p class="text-muted mb-0">No students found.</p>
                                            <?php else: ?>
                                                <div class="row g-2">
                                                    <?php foreach ($students as $student): ?>
                                                        <div class="col-md-6">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" value="student:<?php echo (int)$student['id']; ?>" id="student<?php echo (int)$student['id']; ?>">
                                                                <label class="form-check-label" for="student<?php echo (int)$student['id']; ?>">
                                                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($student['email'] ?? ''); ?></small>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="mb-3 d-none" id="roleTargetContainer">
                        <label class="form-label">Select Roles</label>
                        <div class="row g-2">
                            <?php foreach ($staffRoles as $roleId => $label): ?>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="role:<?php echo htmlspecialchars($roleId); ?>" id="role<?php echo htmlspecialchars($roleId); ?>">
                                        <label class="form-check-label" for="role<?php echo htmlspecialchars($roleId); ?>"><?php echo htmlspecialchars($label); ?></label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" name="body" rows="5" placeholder="Write your notice message here" required></textarea>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-paper-plane me-1"></i>Send Notice
                        </button>
                    </div>
                </form>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-inbox me-2 text-success"></i>My Notices</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($notices)): ?>
                        <p class="text-muted mb-0">You have not posted any notices yet.</p>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($notices as $notice): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($notice['title']); ?></div>
                                        <small class="text-muted">Posted on <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($notice['created_at']))); ?></small>
                                        <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($notice['body'] ?? '')); ?></p>
                                    </div>
                                    <form method="post" action="../api/notices.php" class="ms-3">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$notice['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this notice?');">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($isDeptHead && $scope['type'] === 'department'): ?>
            <ul class="nav nav-tabs mb-3" id="noticesTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="create-tab" data-bs-toggle="tab" data-bs-target="#create" type="button" role="tab">
                        <i class="fas fa-edit me-1"></i> Create Notice
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="messages-tab" data-bs-toggle="tab" data-bs-target="#messages" type="button" role="tab">
                        <i class="fas fa-comments me-1"></i> Messages
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="my-notices-tab" data-bs-toggle="tab" data-bs-target="#my-notices" type="button" role="tab">
                        <i class="fas fa-inbox me-1"></i> My Notices
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="noticesTabContent">
                <!-- Create Notice Tab -->
                <div class="tab-pane fade show active" id="create" role="tabpanel">
                    <div class="border rounded p-4 bg-light">
                        <h5 class="mb-3 text-primary"><i class="fas fa-edit me-2"></i>Compose Notice</h5>
                        <form id="noticeForm" method="post" action="../api/notices.php">
                            <input type="hidden" name="action" value="create">
                            <div class="mb-3">
                                <label class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" placeholder="Enter notice title" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Send To <span class="text-danger">*</span></label>
                                <select class="form-select" id="noticeTargetType" required>
                                    <option value="">Select recipient type</option>
                                    <option value="role">Roles</option>
                                    <option value="class">Classes</option>
                                    <option value="student">Students</option>
                                </select>
                            </div>
                            <div class="mb-3 d-none" id="roleTargetContainer">
                                <label class="form-label">Select Roles</label>
                                <div class="row g-2">
                                    <?php foreach ($staffRoles as $roleId => $label): ?>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="role:<?php echo htmlspecialchars($roleId); ?>" id="role<?php echo htmlspecialchars($roleId); ?>">
                                                <label class="form-check-label" for="role<?php echo htmlspecialchars($roleId); ?>"><?php echo htmlspecialchars($label); ?></label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="mb-3 d-none" id="classTargetContainer">
                                <label class="form-label">Select Classes</label>
                                <select class="form-select" id="classTargetSelect" multiple>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="class:<?php echo (int)$class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Hold CTRL (or CMD) to select multiple classes.</small>
                            </div>
                            <div class="mb-3 d-none" id="studentTargetContainer">
                                <label class="form-label">Select Students</label>
                                <div class="accordion" id="studentAccordion">
                                    <?php foreach ($studentsByClass as $classId => $students): ?>
                                        <div class="accordion-item">
                                            <h2 class="accordion-header" id="heading<?php echo $classId; ?>">
                                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $classId; ?>">
                                                    <?php 
                                                    $classInfo = array_filter($classes, fn($c) => (int)$c['id'] === $classId);
                                                    $classInfo = !empty($classInfo) ? reset($classInfo) : null;
                                                    echo htmlspecialchars($classInfo['name'] ?? 'Class');
                                                    ?>
                                                </button>
                                            </h2>
                                            <div id="collapse<?php echo $classId; ?>" class="accordion-collapse collapse" data-bs-parent="#studentAccordion">
                                                <div class="accordion-body">
                                                    <?php if (empty($students)): ?>
                                                        <p class="text-muted mb-0">No students found.</p>
                                                    <?php else: ?>
                                                        <div class="row g-2">
                                                            <?php foreach ($students as $student): ?>
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox" value="student:<?php echo (int)$student['id']; ?>" id="student<?php echo (int)$student['id']; ?>">
                                                                        <label class="form-check-label" for="student<?php echo (int)$student['id']; ?>">
                                                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                                            <small class="text-muted d-block"><?php echo htmlspecialchars($student['email'] ?? ''); ?></small>
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Message <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="body" rows="5" placeholder="Write your notice message here" required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i>Send Notice
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Messages Tab -->
                <div class="tab-pane fade" id="messages" role="tabpanel">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Start Chat</h6>
                                </div>
                                <div class="card-body">
                                    <form id="messageForm" method="post" action="../api/messages.php">
                                        <input type="hidden" name="action" value="send">
                                        <div class="mb-3">
                                            <label class="form-label">Send To</label>
                                            <select class="form-select" name="recipient_type" id="msgRecipientType" required>
                                                <option value="">Select recipient type</option>
                                                <option value="role">Role</option>
                                                <option value="class">Class</option>
                                                <option value="student">Student</option>
                                            </select>
                                        </div>
                                        <div class="mb-3 d-none" id="msgRoleContainer">
                                            <label class="form-label">Select Role</label>
                                            <select class="form-select" name="recipient_id" id="msgRoleSelect">
                                                <option value="">Select role</option>
                                                <?php foreach ($staffRoles as $roleId => $label): ?>
                                                    <option value="<?php echo htmlspecialchars($roleId); ?>"><?php echo htmlspecialchars($label); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3 d-none" id="msgClassContainer">
                                            <label class="form-label">Select Class</label>
                                            <select class="form-select" name="recipient_id" id="msgClassSelect">
                                                <option value="">Select class</option>
                                                <?php foreach ($classes as $class): ?>
                                                    <option value="<?php echo (int)$class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3 d-none" id="msgStudentContainer">
                                            <label class="form-label">Select Student</label>
                                            <select class="form-select" name="recipient_id" id="msgStudentSelect">
                                                <option value="">Select student</option>
                                                <?php foreach ($studentsByClass as $classId => $students): ?>
                                                    <?php foreach ($students as $student): ?>
                                                        <option value="<?php echo (int)$student['id']; ?>">
                                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Message</label>
                                            <textarea class="form-control" name="body" rows="3" required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100">
                                            <i class="fas fa-paper-plane me-1"></i>Send Message
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Messages</h6>
                                </div>
                                <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                                    <?php if (empty($messages)): ?>
                                        <p class="text-muted">No messages yet.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($messages as $msg): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex justify-content-between">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($msg['sender_name'] ?? 'Unknown'); ?></strong>
                                                            <small class="text-muted">(<?php echo htmlspecialchars(RoleAccess::getRoleDisplayName($msg['sender_role'] ?? 'user')); ?>)</small>
                                                        </div>
                                                        <small class="text-muted"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($msg['created_at']))); ?></small>
                                                    </div>
                                                    <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($msg['body'])); ?></p>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- My Notices Tab -->
                <div class="tab-pane fade" id="my-notices" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-inbox me-2"></i>My Notices</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($notices)): ?>
                                <p class="text-muted mb-0">You have not posted any notices yet.</p>
                            <?php else: ?>
                                <div class="list-group">
                                    <?php foreach ($notices as $notice): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold"><?php echo htmlspecialchars($notice['title']); ?></div>
                                                <small class="text-muted">Posted on <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($notice['created_at']))); ?></small>
                                                <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($notice['body'] ?? '')); ?></p>
                                            </div>
                                            <form method="post" action="../api/notices.php" class="ms-3">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$notice['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this notice?');">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Recent Notices Section (Default View) -->
            <div id="recentNoticesSection">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list me-2 text-primary"></i>Recent Notices</h5>
                        <button type="button" class="btn btn-sm btn-primary" id="showPostNoticeBtn">
                            <i class="fas fa-plus"></i> Post Notice
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notices)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No notices posted yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>By</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($notices as $notice): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($notice['title']); ?></strong></td>
                                                <td><?php echo htmlspecialchars(trim(($notice['first_name'] ?? '') . ' ' . ($notice['last_name'] ?? '')) ?: 'User #'.$notice['id']); ?></td>
                                                <td><small class="text-muted"><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($notice['created_at']))); ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Post Notice Form (Hidden by default) -->
            <div id="postNoticeSection" class="d-none">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-edit me-2 text-primary"></i>Post Notice</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="backToNoticesBtn">
                            <i class="fas fa-arrow-left"></i> Back to Notices
                        </button>
                    </div>
                    <div class="card-body">
                        <form action="../api/notices.php" method="post" id="postNoticeForm">
                            <input type="hidden" name="action" value="create">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" placeholder="Enter notice title" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                                <textarea name="body" rows="6" class="form-control" placeholder="Write your notice message here" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Targets <span class="text-danger">*</span></label>
                                <select name="targets[]" class="form-select" multiple size="6" required>
                                    <option value="role:lecturer">Role: Lecturer</option>
                                    <option value="role:student_supporter">Role: Student Supporter</option>
                                    <option value="role:department_secretary">Role: Department Secretary</option>
                                    <option value="role:faculty_secretary">Role: Faculty Secretary</option>
                                    <option value="role:finance">Role: Finance</option>
                                    <option value="role:finance_assistant">Role: Finance Assistant</option>
                                    <option value="role:director_academics">Role: Director Academics</option>
                                    <option value="role:director_laboratories">Role: Director Laboratories</option>
                                </select>
                                <small class="text-muted">Hold CTRL (or CMD) to select multiple recipients.</small>
                            </div>
                            <div class="text-end">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-paper-plane me-1"></i> Send Notice
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isLecturer || ($isDeptHead && $scope['type'] === 'department')): ?>
<script>
const targetTypeSelect = document.getElementById('noticeTargetType');
const classContainer = document.getElementById('classTargetContainer');
const studentContainer = document.getElementById('studentTargetContainer');
const roleContainer = document.getElementById('roleTargetContainer');
const noticeForm = document.getElementById('noticeForm');

if (targetTypeSelect) {
    function updateTargetVisibility() {
        const type = targetTypeSelect.value;
        if (classContainer) classContainer.classList.toggle('d-none', type !== 'class');
        if (studentContainer) studentContainer.classList.toggle('d-none', type !== 'student');
        if (roleContainer) roleContainer.classList.toggle('d-none', type !== 'role');
    }

    targetTypeSelect.addEventListener('change', updateTargetVisibility);
    updateTargetVisibility();

    if (noticeForm) {
        noticeForm.addEventListener('submit', (event) => {
            const targets = [];
            if (targetTypeSelect.value === 'class') {
                const classSelect = document.getElementById('classTargetSelect');
                if (classSelect) {
                    Array.from(classSelect.selectedOptions).forEach(opt => targets.push(opt.value));
                }
            } else if (targetTypeSelect.value === 'student') {
                document.querySelectorAll('#studentTargetContainer input[type="checkbox"]:checked').forEach(cb => targets.push(cb.value));
            } else if (targetTypeSelect.value === 'role') {
                document.querySelectorAll('#roleTargetContainer input[type="checkbox"]:checked').forEach(cb => targets.push(cb.value));
            }

            if (targets.length === 0) {
                event.preventDefault();
                alert('Select at least one recipient.');
                return;
            }

            targets.forEach(value => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'targets[]';
                input.value = value;
                noticeForm.appendChild(input);
            });
        });
    }
}

// Message form handling
const msgRecipientType = document.getElementById('msgRecipientType');
const msgRoleContainer = document.getElementById('msgRoleContainer');
const msgClassContainer = document.getElementById('msgClassContainer');
const msgStudentContainer = document.getElementById('msgStudentContainer');
const messageForm = document.getElementById('messageForm');

if (msgRecipientType) {
    function updateMessageRecipientVisibility() {
        const type = msgRecipientType.value;
        if (msgRoleContainer) msgRoleContainer.classList.toggle('d-none', type !== 'role');
        if (msgClassContainer) msgClassContainer.classList.toggle('d-none', type !== 'class');
        if (msgStudentContainer) msgStudentContainer.classList.toggle('d-none', type !== 'student');
        
        // Clear and disable other selects
        if (type !== 'role' && document.getElementById('msgRoleSelect')) {
            document.getElementById('msgRoleSelect').value = '';
            document.getElementById('msgRoleSelect').removeAttribute('name');
        } else if (type === 'role' && document.getElementById('msgRoleSelect')) {
            document.getElementById('msgRoleSelect').setAttribute('name', 'recipient_id');
        }
        
        if (type !== 'class' && document.getElementById('msgClassSelect')) {
            document.getElementById('msgClassSelect').value = '';
            document.getElementById('msgClassSelect').removeAttribute('name');
        } else if (type === 'class' && document.getElementById('msgClassSelect')) {
            document.getElementById('msgClassSelect').setAttribute('name', 'recipient_id');
        }
        
        if (type !== 'student' && document.getElementById('msgStudentSelect')) {
            document.getElementById('msgStudentSelect').value = '';
            document.getElementById('msgStudentSelect').removeAttribute('name');
        } else if (type === 'student' && document.getElementById('msgStudentSelect')) {
            document.getElementById('msgStudentSelect').setAttribute('name', 'recipient_id');
        }
    }

    msgRecipientType.addEventListener('change', updateMessageRecipientVisibility);
    updateMessageRecipientVisibility();
}

if (messageForm) {
    messageForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch('api/messages.php', {
            method: 'POST',
            body: formData,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alert('Message sent successfully');
                location.reload();
            } else {
                alert(res.message || 'Failed to send message');
            }
        })
        .catch(() => alert('Error sending message'));
    });
}

// Faculty Head - Custom Rich Editor and Notice Management
<?php if ($isFacultyHead): ?>
const richEditor = document.getElementById('richEditor');
const noticeBody = document.getElementById('noticeBody');
const facultyNoticeForm = document.getElementById('facultyNoticeForm');
const facultySendToType = document.getElementById('facultySendToType');
const newNoticeBtn = document.getElementById('newNoticeBtn');
const submitBtn = document.getElementById('submitBtn');
const deleteBtn = document.getElementById('deleteBtn');
const formTitle = document.getElementById('formTitle');
const editWarning = document.getElementById('editWarning');

// Rich Editor Toolbar
document.querySelectorAll('#richEditorToolbar button[data-command]').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const command = this.getAttribute('data-command');
        document.execCommand(command, false, null);
        richEditor.focus();
    });
});

// Add Border Button
document.getElementById('addBorderBtn').addEventListener('click', function(e) {
    e.preventDefault();
    const selection = window.getSelection();
    if (selection.rangeCount > 0) {
        const range = selection.getRangeAt(0);
        const selectedContent = range.extractContents();
        const span = document.createElement('span');
        span.style.border = '2px solid #007bff';
        span.style.padding = '5px 10px';
        span.style.display = 'inline-block';
        span.style.borderRadius = '4px';
        span.appendChild(selectedContent);
        range.insertNode(span);
    }
    richEditor.focus();
});

// Send To Type Change
facultySendToType.addEventListener('change', function() {
    const type = this.value;
    document.getElementById('departmentSelectionContainer').classList.toggle('d-none', type !== 'departments');
    document.getElementById('staffSelectionContainer').classList.toggle('d-none', type !== 'staff');
    document.getElementById('hodSelectionContainer').classList.toggle('d-none', type !== 'hod');
});

// Staff Search
const staffSearchInput = document.getElementById('staffSearchInput');
if (staffSearchInput) {
    staffSearchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        document.querySelectorAll('.staff-checkbox').forEach(checkbox => {
            const name = checkbox.querySelector('input').getAttribute('data-name').toLowerCase();
            checkbox.style.display = name.includes(searchTerm) ? 'block' : 'none';
        });
    });
}

// Notice Sidebar Click
document.querySelectorAll('.notice-item').forEach(item => {
    item.addEventListener('click', function(e) {
        e.preventDefault();
        const noticeId = this.getAttribute('data-notice-id');
        const title = this.getAttribute('data-notice-title');
        const body = this.getAttribute('data-notice-body');
        const canEdit = this.getAttribute('data-can-edit') === '1';

        // Update form
        document.getElementById('formAction').value = canEdit ? 'update' : 'view';
        document.getElementById('noticeId').value = noticeId;
        document.getElementById('noticeTitle').value = title;
        richEditor.innerHTML = body;

        // Update UI
        formTitle.innerHTML = canEdit ? '<i class="fas fa-edit me-2"></i>Edit Notice' : '<i class="fas fa-eye me-2"></i>View Notice';
        submitBtn.textContent = canEdit ? 'Update Notice' : 'View Only';
        submitBtn.disabled = !canEdit;
        deleteBtn.classList.toggle('d-none', !canEdit);

        if (!canEdit) {
            richEditor.setAttribute('contenteditable', 'false');
            richEditor.style.backgroundColor = '#f8f9fa';
            document.getElementById('noticeTitle').setAttribute('readonly', true);
            facultySendToType.setAttribute('disabled', true);
            editWarning.textContent = 'This notice is more than 3 days old and cannot be edited.';
        } else {
            richEditor.setAttribute('contenteditable', 'true');
            richEditor.style.backgroundColor = 'white';
            document.getElementById('noticeTitle').removeAttribute('readonly');
            facultySendToType.removeAttribute('disabled');
            editWarning.textContent = '';
        }

        // Highlight active notice
        document.querySelectorAll('.notice-item').forEach(n => n.classList.remove('active'));
        this.classList.add('active');
    });
});

// New Notice Button
newNoticeBtn.addEventListener('click', function() {
    document.getElementById('formAction').value = 'create';
    document.getElementById('noticeId').value = '';
    document.getElementById('noticeTitle').value = '';
    richEditor.innerHTML = '<p>Type your message here...</p>';
    facultySendToType.value = '';
    facultySendToType.dispatchEvent(new Event('change'));

    formTitle.innerHTML = '<i class="fas fa-plus-circle me-2"></i>New Notice';
    submitBtn.textContent = 'Send Notice';
    submitBtn.disabled = false;
    deleteBtn.classList.add('d-none');

    richEditor.setAttribute('contenteditable', 'true');
    richEditor.style.backgroundColor = 'white';
    document.getElementById('noticeTitle').removeAttribute('readonly');
    facultySendToType.removeAttribute('disabled');
    editWarning.textContent = '';

    document.querySelectorAll('.notice-item').forEach(n => n.classList.remove('active'));
});

// Delete Button
deleteBtn.addEventListener('click', function() {
    if (!confirm('Are you sure you want to delete this notice?')) return;

    const noticeId = document.getElementById('noticeId').value;
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('notice_id', noticeId);

    fetch('api/notices.php', {
        method: 'POST',
        body: formData,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert('Notice deleted successfully');
            location.reload();
        } else {
            alert(res.message || 'Failed to delete notice');
        }
    })
    .catch(() => alert('Error deleting notice'));
});

// Form Submit
facultyNoticeForm.addEventListener('submit', function(e) {
    e.preventDefault();

    // Get rich editor content
    noticeBody.value = richEditor.innerHTML;

    const action = document.getElementById('formAction').value;
    const formData = new FormData();
    formData.append('action', action);
    formData.append('title', document.getElementById('noticeTitle').value);
    formData.append('body', noticeBody.value);

    if (action === 'update') {
        formData.append('notice_id', document.getElementById('noticeId').value);
    }

    // Get recipients based on send to type
    const sendToType = facultySendToType.value;
    if (sendToType === 'departments') {
        const selected = Array.from(document.getElementById('departmentSelect').selectedOptions).map(o => o.value);
        if (selected.length === 0) {
            alert('Please select at least one department');
            return;
        }
        formData.append('recipient_type', 'departments');
        formData.append('recipient_ids', JSON.stringify(selected));
    } else if (sendToType === 'staff') {
        const selected = Array.from(document.querySelectorAll('.staff-checkbox input:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Please select at least one staff member');
            return;
        }
        formData.append('recipient_type', 'staff');
        formData.append('recipient_ids', JSON.stringify(selected));
    } else if (sendToType === 'hod') {
        const deptId = document.getElementById('hodDepartmentSelect').value;
        if (!deptId) {
            alert('Please select a department');
            return;
        }
        formData.append('recipient_type', 'hod');
        formData.append('recipient_ids', JSON.stringify([deptId]));
    } else {
        alert('Please select a recipient type');
        return;
    }

    fetch('api/notices.php', {
        method: 'POST',
        body: formData,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert(action === 'create' ? 'Notice sent successfully' : 'Notice updated successfully');
            location.reload();
        } else {
            alert(res.message || 'Failed to save notice');
        }
    })
    .catch(() => alert('Error saving notice'));
});
<?php endif; ?>
</script>
<?php endif; ?>

<?php if (!$isFacultyHead && !$isLecturer && !($isDeptHead && $scope['type'] === 'department')): ?>
<script>
// Toggle between Recent Notices and Post Notice Form
const postNoticeBtn = document.getElementById('postNoticeBtn');
const showPostNoticeBtn = document.getElementById('showPostNoticeBtn');
const backToNoticesBtn = document.getElementById('backToNoticesBtn');
const recentNoticesSection = document.getElementById('recentNoticesSection');
const postNoticeSection = document.getElementById('postNoticeSection');
const postNoticeForm = document.getElementById('postNoticeForm');

function showPostNoticeForm() {
    if (recentNoticesSection) recentNoticesSection.classList.add('d-none');
    if (postNoticeSection) {
        postNoticeSection.classList.remove('d-none');
        // Scroll to top
        postNoticeSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function showRecentNotices() {
    if (postNoticeSection) postNoticeSection.classList.add('d-none');
    if (recentNoticesSection) {
        recentNoticesSection.classList.remove('d-none');
        // Scroll to top
        recentNoticesSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    // Reset form
    if (postNoticeForm) {
        postNoticeForm.reset();
    }
}

if (postNoticeBtn) {
    postNoticeBtn.addEventListener('click', showPostNoticeForm);
}

if (showPostNoticeBtn) {
    showPostNoticeBtn.addEventListener('click', showPostNoticeForm);
}

if (backToNoticesBtn) {
    backToNoticesBtn.addEventListener('click', showRecentNotices);
}

// Handle form submission
if (postNoticeForm) {
    postNoticeForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch('../api/notices.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Notice posted successfully!');
                // Switch back to notices view and reload
                showRecentNotices();
                setTimeout(() => {
                    location.reload();
                }, 500);
            } else {
                alert(data.message || 'Failed to post notice. Please try again.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    });
}
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>


