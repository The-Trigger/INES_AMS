<?php
$pageTitle = 'Examinations';
$pageSubtitle = 'Manage department examinations and requests';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'scheduled';

// Handle POST before header
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Initialize database and security for POST handling
    $db = new Database();
    require_once '../../classes/HODSecurity.php';
    $hodSecurity = new HODSecurity($db);
    $departmentId = $hodSecurity->getDepartmentId();
    
    // Handle exam request
    if ($action === 'request' && isset($_POST['module_id'], $_POST['class_id'], $_POST['lecturer_id'])) {
        try {
            $moduleId = (int)$_POST['module_id'];
            $classId = (int)$_POST['class_id'];
            $lecturerId = (int)$_POST['lecturer_id'];

            // Validate resources belong to department
            if (!$hodSecurity->validateDepartmentResource('module', $moduleId) ||
                !$hodSecurity->validateDepartmentResource('class', $classId) ||
                !$hodSecurity->validateDepartmentResource('lecturer', $lecturerId)) {
                $_SESSION['toast_message'] = 'Access denied: Invalid resource selection';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }

            $data = [
                'module_id' => $moduleId,
                'class_id' => $classId,
                'lecturer_id' => $lecturerId,
                'exam_type' => sanitize($_POST['exam_type']),
                'preferred_date' => sanitize($_POST['preferred_date']),
                'duration_minutes' => (int)$_POST['duration_minutes'],
                'total_marks' => (int)$_POST['total_marks'],
                'passing_marks' => isset($_POST['passing_marks']) ? (int)$_POST['passing_marks'] : null,
                'instructions' => sanitize($_POST['instructions'] ?? ''),
                'requested_by' => $_SESSION['user_id'],
                'department_id' => $departmentId,
                'status' => 'pending'
            ];

            if ($db->insert('exam_requests', $data)) {
                $_SESSION['toast_message'] = 'Exam request submitted successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=requests');
        exit;
    }
    
    // Handle cancel request
    if ($action === 'cancel_request' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            
            // Validate request belongs to department
            $request = $db->fetchRow("
                SELECT er.* FROM exam_requests er
                WHERE er.id = ? AND er.department_id = ?
            ", [$requestId, $departmentId]);
            
            if (!$request) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            if ($request['status'] !== 'pending') {
                $_SESSION['toast_message'] = 'Cannot cancel request with status: ' . $request['status'];
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            $db->update('exam_requests', ['status' => 'cancelled'], 'id = ?', [$requestId]);
            $_SESSION['toast_message'] = 'Request cancelled successfully';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=requests');
        exit;
    }
    
    // Handle publish request
    if ($action === 'publish_request' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            
            // Validate request belongs to department and is approved or draft
            $request = $db->fetchRow("
                SELECT er.* FROM exam_requests er
                WHERE er.id = ? AND er.department_id = ? AND er.status IN ('approved', 'draft')
            ", [$requestId, $departmentId]);
            
            if (!$request) {
                $_SESSION['toast_message'] = 'Access denied or request cannot be published';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            // Check if exam already exists for this request
            $existingExam = $db->fetchRow("
                SELECT id FROM exams 
                WHERE module_id = ? AND exam_date = ? AND start_time = ?
            ", [$request['module_id'], $request['approved_date'], $request['approved_time']]);
            
            // Only create exam if it doesn't already exist
            if (!$existingExam && $request['approved_date'] && $request['approved_time']) {
                // Validate that room and lecturer are assigned
                if (!$request['room_id']) {
                    $_SESSION['toast_message'] = 'Error: Room must be assigned before publishing the exam';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: examinations.php?tab=requests');
                    exit;
                }
                
                if (!$request['lecturer_id']) {
                    $_SESSION['toast_message'] = 'Error: Lecturer must be assigned before publishing the exam';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: examinations.php?tab=requests');
                    exit;
                }
                
                // Get the scheduled date and time
                $examDate = $request['approved_date'];
                $examTime = $request['approved_time'];
                
                // Create exam entry
                $examData = [
                    'name' => $request['module_id'] . ' - Exam',
                    'module_id' => $request['module_id'],
                    'exam_date' => $examDate,
                    'start_time' => $examTime,
                    'end_time' => date('H:i:s', strtotime($examTime . ' +' . $request['duration_minutes'] . ' minutes')),
                    'duration' => $request['duration_minutes'],
                    'total_marks' => $request['total_marks'],
                    'passing_marks' => $request['passing_marks'] ?? round($request['total_marks'] * 0.4),
                    'room_id' => $request['room_id'],
                    'lecturer_id' => $request['lecturer_id'],
                    'academic_year' => date('Y') . '/' . (date('Y') + 1),
                    'semester' => 1,
                    'status' => 'scheduled'
                ];
                
                if ($db->insert('exams', $examData)) {
                    $examId = $db->getConnection()->lastInsertId();
                    
                    // Assign lecturer as chief invigilator
                    $db->insert('exam_assignments', [
                        'exam_id' => $examId,
                        'lecturer_id' => $request['lecturer_id'],
                        'role' => 'chief_invigilator'
                    ]);
                    
                    // Add to timetable if room is assigned
                    if ($request['room_id']) {
                        // Get or create time slot
                        $timeSlot = $db->fetchRow("
                            SELECT id FROM timetable_slots 
                            WHERE start_time <= ? AND end_time >= ?
                            LIMIT 1
                        ", [
                            $examTime,
                            date('H:i:s', strtotime($examTime . ' +' . $request['duration_minutes'] . ' minutes'))
                        ]);
                        
                        // If no time slot exists, create one
                        if (!$timeSlot) {
                            $endTime = date('H:i:s', strtotime($examTime . ' +' . $request['duration_minutes'] . ' minutes'));
                            $db->insert('timetable_slots', [
                                'name' => 'Exam Slot ' . date('H:i', strtotime($examTime)) . '-' . date('H:i', strtotime($endTime)),
                                'start_time' => $examTime,
                                'end_time' => $endTime,
                                'status' => 'active'
                            ]);
                            $timeSlot = $db->fetchRow("SELECT id FROM timetable_slots ORDER BY id DESC LIMIT 1");
                        }
                        
                        if ($timeSlot) {
                            $timetableData = [
                                'class_id' => $request['class_id'],
                                'module_id' => $request['module_id'],
                                'lecturer_id' => $request['lecturer_id'],
                                'room_id' => $request['room_id'],
                                'schedule_date' => $examDate,
                                'start_time' => $examTime,
                                'end_time' => date('H:i:s', strtotime($examTime . ' +' . $request['duration_minutes'] . ' minutes')),
                                'day_of_week' => (int)date('w', strtotime($examDate)),
                                'category' => 'day',
                                'academic_year' => date('Y') . '/' . (date('Y') + 1),
                                'semester' => 1,
                                'status' => 'active'
                            ];
                            
                            $db->insert('timetables', $timetableData);
                        }
                    }
                } else {
                    throw new Exception('Failed to create exam');
                }
            } elseif ($existingExam) {
                // Exam already exists, just update if needed
                $examId = $existingExam['id'];
            }
            
            // Update request status to published
            $db->update('exam_requests', [
                'status' => 'published',
                'published_by' => $_SESSION['user_id'],
                'published_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$requestId]);
            
            $_SESSION['toast_message'] = 'Exam published successfully and added to timetable';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=requests');
        exit;
    }
    
    // Handle delete exam
    if ($action === 'delete_exam' && isset($_POST['exam_id'])) {
        try {
            $examId = (int)$_POST['exam_id'];
            
            // Validate exam belongs to department
            $exam = $db->fetchRow("
                SELECT e.* FROM exams e
                JOIN modules m ON e.module_id = m.id
                WHERE e.id = ? AND m.department_id = ?
            ", [$examId, $departmentId]);
            
            if (!$exam) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=scheduled');
                exit;
            }
            
            if ($exam['status'] !== 'scheduled') {
                $_SESSION['toast_message'] = 'Cannot delete exam with status: ' . $exam['status'];
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=scheduled');
                exit;
            }
            
            // Delete related timetable entries
            $db->query("DELETE FROM timetables WHERE module_id = ? AND lecturer_id = ?", [$exam['module_id'], $exam['lecturer_id']]);
            
            // Delete related exam assignments
            $db->query("DELETE FROM exam_assignments WHERE exam_id = ?", [$examId]);
            
            // Delete the exam
            $db->query("DELETE FROM exams WHERE id = ?", [$examId]);
            
            $_SESSION['toast_message'] = 'Exam deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=scheduled');
        exit;
    }
    
    // Handle draft request
    if ($action === 'draft_request' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            
            // Validate request belongs to department
            $request = $db->fetchRow("
                SELECT er.* FROM exam_requests er
                WHERE er.id = ? AND er.department_id = ?
            ", [$requestId, $departmentId]);
            
            if (!$request) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            $db->update('exam_requests', ['status' => 'draft'], 'id = ?', [$requestId]);
            $_SESSION['toast_message'] = 'Request saved as draft';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=requests');
        exit;
    }
    
    // Handle delete request
    if ($action === 'delete_request' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            
            // Validate request belongs to department
            $request = $db->fetchRow("
                SELECT er.* FROM exam_requests er
                WHERE er.id = ? AND er.department_id = ?
            ", [$requestId, $departmentId]);
            
            if (!$request) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            // Allow deletion of draft, cancelled, rejected, pending, and approved requests
            // But not published requests (they have actual exams scheduled)
            if ($request['status'] === 'published') {
                $_SESSION['toast_message'] = 'Cannot delete published request. Please cancel the exam first.';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            if ($db->delete('exam_requests', 'id = ?', [$requestId])) {
                $_SESSION['toast_message'] = 'Request deleted successfully';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to delete request';
                $_SESSION['toast_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=requests');
        exit;
    }
    
    // Handle update request
    if ($action === 'update_request' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            
            // Validate request belongs to department
            $request = $db->fetchRow("
                SELECT er.* FROM exam_requests er
                WHERE er.id = ? AND er.department_id = ?
            ", [$requestId, $departmentId]);
            
            if (!$request) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            // Only allow editing of draft, cancelled, rejected, or pending requests
            if (!in_array($request['status'], ['draft', 'cancelled', 'rejected', 'pending'])) {
                $_SESSION['toast_message'] = 'Cannot edit request with status: ' . $request['status'];
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            // Validate resources belong to department
            if (!$hodSecurity->validateDepartmentResource('module', (int)$_POST['module_id']) ||
                !$hodSecurity->validateDepartmentResource('class', (int)$_POST['class_id']) ||
                !$hodSecurity->validateDepartmentResource('lecturer', (int)$_POST['lecturer_id'])) {
                $_SESSION['toast_message'] = 'Access denied: Invalid resource selection';
                $_SESSION['toast_type'] = 'error';
                header('Location: examinations.php?tab=requests');
                exit;
            }
            
            $updateData = [
                'module_id' => (int)$_POST['module_id'],
                'class_id' => (int)$_POST['class_id'],
                'lecturer_id' => (int)$_POST['lecturer_id'],
                'exam_type' => sanitize($_POST['exam_type']),
                'preferred_date' => sanitize($_POST['preferred_date']),
                'duration_minutes' => (int)$_POST['duration_minutes'],
                'total_marks' => (int)$_POST['total_marks'],
                'passing_marks' => isset($_POST['passing_marks']) ? (int)$_POST['passing_marks'] : null,
                'instructions' => sanitize($_POST['instructions'] ?? '')
            ];
            
            // Reset status to pending if it was approved but got edited
            if ($request['status'] === 'approved') {
                $updateData['status'] = 'pending';
                $updateData['approved_date'] = null;
                $updateData['approved_time'] = null;
                $updateData['approved_by'] = null;
            }
            
            if ($db->update('exam_requests', $updateData, 'id = ?', [$requestId])) {
                $statusMsg = ($request['status'] === 'approved') ? 'Request updated and resubmitted for approval' : 'Request updated successfully';
                $_SESSION['toast_message'] = $statusMsg;
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'Failed to update request';
                $_SESSION['toast_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php?tab=requests');
        exit;
    }
}

// Load header normally
require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();

// Store department ID in session for API access
$_SESSION['department_id'] = $departmentId;

// Get data
$scheduledExams = [];
$requests = [];
$stats = [];
$modules = [];
$classes = [];
$lecturers = [];

try {
    // Test query to see what's in classes table
    $testResult = $db->fetchAll("SELECT COUNT(*) as total FROM classes");
    error_log("Total classes in database: " . $testResult[0]['total']);
    
    // Test query to see department IDs in classes table
    $deptResult = $db->fetchAll("SELECT DISTINCT department_id FROM classes WHERE department_id IS NOT NULL");
    error_log("Department IDs in classes table: " . print_r($deptResult, true));
    
    // Get scheduled exams for department
    error_log("Fetching scheduled exams for department ID: $departmentId");
    
    // First, let's see if there are any exams at all
    $allExams = $db->fetchAll("SELECT COUNT(*) as total FROM exams");
    error_log("Total exams in database: " . $allExams[0]['total']);
    
    // Now get exams for this department with proper class and lecturer info - no duplicates
    $result = $db->fetchAll("
        SELECT DISTINCT e.*,
               m.name as module_name, m.code as module_code,
               COALESCE(c.name, 'TBA') as class_name,
               r.name as room_name,
               CONCAT(l_u.first_name, ' ', l_u.last_name) as lecturer_name,
               'exam' as exam_type
        FROM exams e
        JOIN modules m ON e.module_id = m.id
        LEFT JOIN exam_requests er ON e.module_id = er.module_id AND er.status = 'published' AND er.class_id IS NOT NULL
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN rooms r ON e.room_id = r.id
        LEFT JOIN lecturers l ON e.lecturer_id = l.user_id
        LEFT JOIN users l_u ON l.user_id = l_u.id
        WHERE m.department_id = ?
        ORDER BY e.exam_date DESC, e.start_time DESC
        LIMIT 100
    ", [$departmentId]);
    
    error_log("Scheduled exams query result count: " . count($result));
    if (!empty($result)) {
        error_log("First exam data: " . print_r($result[0], true));
    }
    
    $scheduledExams = is_array($result) ? $result : [];
} catch (Exception $e) {
    error_log('Error fetching scheduled exams: ' . $e->getMessage());
    $scheduledExams = [];
}

try {
    // Get exam requests
    $result = $db->fetchAll("
        SELECT er.*,
               m.name as module_name, m.code as module_code,
               c.name as class_name,
               CONCAT(u.first_name, ' ', u.last_name) as requested_by_name,
               CONCAT(lec_u.first_name, ' ', lec_u.last_name) as lecturer_name
        FROM exam_requests er
        JOIN modules m ON er.module_id = m.id
        JOIN classes c ON er.class_id = c.id
        JOIN users u ON er.requested_by = u.id
        LEFT JOIN lecturers lec ON er.lecturer_id = lec.id
        LEFT JOIN users lec_u ON lec.user_id = lec_u.id
        WHERE er.department_id = ?
        ORDER BY er.created_at DESC
    ", [$departmentId]);
    $requests = is_array($result) ? $result : [];
} catch (Exception $e) {
    error_log('Error fetching exam requests: ' . $e->getMessage());
    $requests = [];
}

try {
    // Get modules and classes for request form
    // Get all modules for this department
    // First try active modules, then fall back to all modules
    $result = $db->fetchAll("
        SELECT id, name, code
        FROM modules
        WHERE department_id = ? AND (status = 'active' OR status IS NULL OR status = '')
        ORDER BY code
    ", [$departmentId]);
    $modules = is_array($result) ? $result : [];
} catch (Exception $e) {
    error_log('Error fetching modules: ' . $e->getMessage());
    $modules = [];
}

try {
    // Debug: Log department ID being used
    error_log("Current department ID from HOD security: $departmentId");
    
    // Get all classes for this department
    // First try active classes, then fall back to all classes
    $result = $db->fetchAll("
        SELECT id, name, code, department_id
        FROM classes
        WHERE department_id = ? AND (status = 'active' OR status IS NULL OR status = '')
        ORDER BY name
    ", [$departmentId]);
    
    // If no results, get all classes regardless of status
    if (empty($result)) {
        error_log("No active classes found, trying all classes for department $departmentId");
        $result = $db->fetchAll("
            SELECT id, name, code, department_id
            FROM classes
            WHERE department_id = ?
            ORDER BY name
        ", [$departmentId]);
        error_log("All classes query result count: " . count($result));
    }
    
    $classes = is_array($result) ? $result : [];
    error_log("Final classes array: " . print_r($classes, true));
} catch (Exception $e) {
    error_log('Error fetching classes: ' . $e->getMessage());
    $classes = [];
}

try {
    // Get all lecturers for this department
    // First try active users, then fall back to all users
    $result = $db->fetchAll("
        SELECT l.id, CONCAT(u.first_name, ' ', u.last_name) as name
        FROM lecturers l
        JOIN users u ON l.user_id = u.id
        WHERE l.department_id = ? AND (u.status = 'active' OR u.status IS NULL OR u.status = '')
        ORDER BY u.first_name, u.last_name
    ", [$departmentId]);
    $lecturers = is_array($result) ? $result : [];
} catch (Exception $e) {
    error_log('Error fetching lecturers: ' . $e->getMessage());
    $lecturers = [];
}

// Get statistics
$stats = [
    'scheduled' => count(array_filter($scheduledExams, fn($e) => $e['status'] === 'scheduled')),
    'completed' => count(array_filter($scheduledExams, fn($e) => $e['status'] === 'completed')),
    'pending_requests' => count(array_filter($requests, fn($r) => $r['status'] === 'pending')),
    'approved_requests' => count(array_filter($requests, fn($r) => $r['status'] === 'approved'))
];
?>

<?php
$metricCards = [
    ['label' => 'Scheduled', 'value' => $stats['scheduled'], 'icon' => 'fas fa-calendar-check'],
    ['label' => 'Completed', 'value' => $stats['completed'], 'icon' => 'fas fa-check-circle'],
    ['label' => 'Pending Requests', 'value' => $stats['pending_requests'], 'icon' => 'fas fa-clock'],
    ['label' => 'Approved', 'value' => $stats['approved_requests'], 'icon' => 'fas fa-thumbs-up']
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($metricCards as $metric): ?>
    <div class="col-6 col-sm-6 col-md-3 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex">
                    <div>
                        <h3 class="mb-0"><?php echo number_format($metric['value']); ?></h3>
                        <h6 class="mb-0"><?php echo strtoupper($metric['label']); ?></h6>
                    </div>
                    <div class="stats-icon">
                        <i class="<?php echo $metric['icon']; ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tab Navigation -->
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tab === 'scheduled' ? 'active' : ''; ?>"
           href="examinations.php?tab=scheduled" role="tab">
            <i class="fas fa-calendar-alt"></i> Scheduled Exams
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tab === 'requests' ? 'active' : ''; ?>"
           href="examinations.php?tab=requests" role="tab">
            <i class="fas fa-paper-plane"></i> Exam Requests
        </a>
    </li>
</ul>

<!-- Tab Content -->
<div class="tab-content">
    <!-- Scheduled Exams Tab -->
    <div class="tab-pane fade <?php echo $tab === 'scheduled' ? 'show active' : ''; ?>" id="scheduled-tab">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-calendar-alt"></i> Scheduled Examinations - <?php echo htmlspecialchars($departmentData['name']); ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($scheduledExams)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No scheduled exams found.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="examsTable">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Class</th>
                                <th>Type</th>
                                <th>Date & Time</th>
                                <th>Room</th>
                                <th>Lecturer</th>
                                <th>Marks</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($scheduledExams as $exam): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($exam['module_code']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($exam['module_name']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($exam['class_name'] ?? 'TBA'); ?></td>
                                <td><?php echo ucfirst($exam['exam_type']); ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($exam['exam_date'])); ?><br>
                                    <small><?php echo date('H:i', strtotime($exam['start_time'])) . ' - ' . ($exam['end_time'] ? date('H:i', strtotime($exam['end_time'])) : 'TBA'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($exam['room_name'] ?? 'TBA'); ?></td>
                                <td><?php echo htmlspecialchars($exam['lecturer_name'] ?? 'TBA'); ?></td>
                                <td><?php echo $exam['total_marks']; ?> (Pass: <?php echo $exam['passing_marks']; ?>)</td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'scheduled' => 'primary',
                                        'ongoing' => 'warning',
                                        'completed' => 'success',
                                        'cancelled' => 'danger'
                                    ];
                                    $class = $statusClass[$exam['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $class; ?>">
                                        <?php echo ucfirst($exam['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($exam['status'] === 'scheduled'): ?>
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="confirmDeleteExam(<?php echo $exam['id']; ?>, '<?php echo htmlspecialchars($exam['module_code']); ?>')"
                                            title="Delete Exam">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Exam Requests Tab -->
    <div class="tab-pane fade <?php echo $tab === 'requests' ? 'show active' : ''; ?>" id="requests-tab">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> Exam Requests
                </h5>
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newExamRequestModal">
                        <i class="fas fa-plus"></i> Add Exam Request
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($requests)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No exam requests yet. Click "Add Exam Request" to submit a new request.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="requestsTable">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Class</th>
                                <th>Type</th>
                                <th>Preferred Date</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($request['module_code']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($request['module_name']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($request['class_name']); ?></td>
                                <td><?php echo ucfirst($request['exam_type']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($request['preferred_date'])); ?></td>
                                <td><?php echo $request['duration_minutes']; ?> min</td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'published' => 'primary',
                                        'draft' => 'secondary',
                                        'rejected' => 'danger',
                                        'cancelled' => 'secondary'
                                    ];
                                    $class = $statusClass[$request['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $class; ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                    <?php if ($request['status'] === 'approved' && $request['approved_date']): ?>
                                    <br><small class="text-muted">Approved: <?php echo date('M d, Y H:i', strtotime($request['approved_date'] . ' ' . ($request['approved_time'] ?? '00:00'))); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($request['status'] === 'pending'): ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick="editExamRequest(<?php echo $request['id']; ?>)"
                                                title="Edit Request">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning"
                                                title="Awaiting Admin Approval">
                                            <i class="fas fa-hourglass-half"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-secondary"
                                                onclick="confirmCancelRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['module_code']); ?>')"
                                                title="Cancel Request">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <?php elseif ($request['status'] === 'approved'): ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick="editExamRequest(<?php echo $request['id']; ?>)"
                                                title="Edit Request">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" action="examinations.php?tab=requests" style="display: inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" name="action" value="publish_request" class="btn btn-sm btn-success"
                                                    title="Publish to Timetable">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                            <button type="submit" name="action" value="draft_request" class="btn btn-sm btn-secondary"
                                                    title="Save as Draft">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                onclick="confirmDeleteRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['module_code']); ?>')"
                                                title="Delete Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <?php elseif ($request['status'] === 'draft'): ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick="editExamRequest(<?php echo $request['id']; ?>)"
                                                title="Edit Request">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" action="examinations.php?tab=requests" style="display: inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" name="action" value="publish_request" class="btn btn-sm btn-success"
                                                    title="Publish to Timetable">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                onclick="confirmDeleteRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['module_code']); ?>')"
                                                title="Delete Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <?php elseif ($request['status'] === 'rejected'): ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick="editExamRequest(<?php echo $request['id']; ?>)"
                                                title="Edit Request">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                onclick="confirmDeleteRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['module_code']); ?>')"
                                                title="Delete Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <?php elseif ($request['status'] === 'cancelled'): ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick="editExamRequest(<?php echo $request['id']; ?>)"
                                                title="Edit Request">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                onclick="confirmDeleteRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['module_code']); ?>')"
                                                title="Delete Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <?php elseif ($request['status'] === 'published'): ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success"
                                                title="Published">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                        <form method="POST" action="examinations.php?tab=requests" style="display: inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" name="action" value="draft_request" class="btn btn-sm btn-secondary"
                                                    title="Cancel to Draft">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                onclick="viewExamRequest(<?php echo $request['id']; ?>)"
                                                title="View Request">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick="editExamRequest(<?php echo $request['id']; ?>)"
                                                title="Edit Request">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                onclick="confirmDeleteRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['module_code']); ?>')"
                                                title="Delete Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- New Exam Request Modal -->
        <div class="modal fade" id="newExamRequestModal" tabindex="-1" aria-labelledby="newExamRequestLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form method="POST" action="examinations.php?action=request" id="examRequestForm" onsubmit="return validateExamForm()">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title" id="newExamRequestLabel">
                                <i class="fas fa-clipboard-list"></i> New Exam Request
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                        </div>
                        <div class="modal-body">
                            <!-- Form Instructions -->
                            <div class="alert alert-info mb-4">
                                <i class="fas fa-info-circle"></i>
                                <strong>Instructions:</strong> Fill in all required fields. Your request will be submitted to the department for approval.
                            </div>

                            <!-- Row 1: Basic Info -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="exam_type" class="form-label">Exam Type <span class="text-danger">*</span></label>
                                        <select class="form-select" id="exam_type" name="exam_type" required>
                                            <option value="">-- Select Type --</option>
                                            <option value="CAT">🎯 CAT (Continuous Assessment)</option>
                                            <option value="EXAM">📝 Final Examination</option>
                                        </select>
                                        <small class="form-text text-muted">Choose CAT for continuous assessments or Final Examination for end-of-semester exams</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="preferred_date" class="form-label">Preferred Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="preferred_date" name="preferred_date"
                                               min="<?php echo date('Y-m-d'); ?>" required>
                                        <small class="form-text text-muted">Select a future date when exam will be conducted</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 2: Class Selection (Primary) -->
                            <div class="mb-3">
                                <label for="class_id" class="form-label">Class <span class="text-danger">*</span></label>
                                <select class="form-select" id="class_id" name="class_id" required onchange="updateExamModalData()">
                                    <option value="">-- Select Class --</option>
                                    <?php 
                                    // Debug: Show if classes array is empty
                                    if (empty($classes)) {
                                        error_log("Classes array is empty in modal HTML");
                                    } else {
                                        error_log("Classes array has " . count($classes) . " items in modal HTML");
                                    }
                                    ?>
                                    <?php if (!empty($classes) && is_array($classes)): ?>
                                        <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo $class['id']; ?>">
                                            <?php echo htmlspecialchars($class['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option disabled>No classes available</option>
                                    <?php endif; ?>
                                </select>
                                <small class="form-text text-muted">Select the class that will take this exam.</small>
                                <div id="class_modules_info" class="mt-2"></div>
                            </div>

                            <!-- Row 3: Module & Lecturer -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="module_id" class="form-label">Module <span class="text-danger">*</span></label>
                                        <select class="form-select" id="module_id" name="module_id" required onchange="updateLecturersForModule()">
                                            <option value="">-- Select Module --</option>
                                            <?php if (!empty($modules) && is_array($modules)): ?>
                                                <?php foreach ($modules as $module): ?>
                                                <option value="<?php echo $module['id']; ?>">
                                                    <?php echo htmlspecialchars($module['code'] . ' - ' . $module['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <option disabled>No modules available</option>
                                            <?php endif; ?>
                                        </select>
                                        <small class="form-text text-muted">Module code and name for the exam</small>
                                        <div id="module_info" class="mt-2"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="lecturer_id" class="form-label">Staff/Lecturer <span class="text-danger">*</span></label>
                                        <select class="form-select" id="lecturer_id" name="lecturer_id" required>
                                            <option value="">-- Select Lecturer --</option>
                                            <?php if (!empty($lecturers) && is_array($lecturers)): ?>
                                                <?php foreach ($lecturers as $lecturer): ?>
                                                <option value="<?php echo $lecturer['id']; ?>">
                                                    <?php echo htmlspecialchars($lecturer['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <option disabled>No lecturers available</option>
                                            <?php endif; ?>
                                        </select>
                                        <small class="form-text text-muted">Lecturer who will invigilate the exam</small>
                                        <div id="lecturer_info" class="mt-2"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 4: Duration & Marks -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="duration_minutes" class="form-label">Duration <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="duration_minutes" name="duration_minutes"
                                                   value="120" min="30" max="300" step="15" required>
                                            <span class="input-group-text">minutes</span>
                                        </div>
                                        <small class="form-text text-muted">30-300 minutes (30 min intervals)</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="total_marks" class="form-label">Total Marks <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="total_marks" name="total_marks"
                                               value="100" min="1" max="1000" onchange="validatePassingMarks()" required>
                                        <small class="form-text text-muted">Maximum marks for exam</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="passing_marks" class="form-label">Passing Marks <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="passing_marks" name="passing_marks"
                                               value="50" min="1" max="1000" onchange="validatePassingMarks()" required>
                                        <small class="form-text text-muted" id="passingMarksHint">Must be ≤ total marks</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 5: Instructions -->
                            <div class="mb-3">
                                <label for="instructions" class="form-label">Special Instructions <span class="text-muted">(Optional)</span></label>
                                <textarea class="form-control" id="instructions" name="instructions" rows="3" placeholder="e.g., Use of calculator allowed, bring student ID, etc."></textarea>
                                <small class="form-text text-muted">Add any special instructions or requirements for the exam</small>
                            </div>

                            <!-- Form Summary -->
                            <div class="alert alert-light border">
                                <strong>Workflow:</strong>
                                <ol class="mb-0 small">
                                    <li>Submit this request → Status: <span class="badge bg-warning">Pending</span></li>
                                    <li>Wait for admin approval → Status: <span class="badge bg-success">Approved</span></li>
                                    <li>Publish to timetable → Status: <span class="badge bg-primary">Published</span></li>
                                </ol>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Request Form -->
<form id="cancelRequestForm" method="POST" style="display: none;">
    <input type="hidden" name="request_id" id="cancelRequestId">
</form>

<style>
/* Ensure modals are visible and closable */
.modal {
    z-index: 1060 !important;
}
.modal-backdrop {
    z-index: 1050 !important;
}
</style>

<script>
// Delete exam confirmation function - must be global for onclick handlers
function confirmDeleteExam(examId, moduleCode) {
    if (confirm(`Are you sure you want to delete the exam for ${moduleCode}? This action cannot be undone.`)) {
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'examinations.php';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_exam';
        
        const examIdInput = document.createElement('input');
        examIdInput.type = 'hidden';
        examIdInput.name = 'exam_id';
        examIdInput.value = examId;
        
        form.appendChild(actionInput);
        form.appendChild(examIdInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

$(document).ready(function() {
    $('#examsTable').DataTable({
        order: [[3, 'desc']],
        pageLength: 25
    });

    $('#requestsTable').DataTable({
        order: [[3, 'desc']],
        pageLength: 25
    });
});

// Modal instance
var newExamRequestModal = null;

// Validate form before submission
// Global functions - must be outside DOMContentLoaded for onclick handlers to work
window.validateExamForm = function() {
    const examType = document.getElementById('exam_type').value;
    const classId = document.getElementById('class_id').value;
    const moduleId = document.getElementById('module_id').value;
    const lecturerId = document.getElementById('lecturer_id').value;
    const preferredDate = document.getElementById('preferred_date').value;
    const durationMinutes = document.getElementById('duration_minutes').value;
    const totalMarks = document.getElementById('total_marks').value;
    const passingMarks = document.getElementById('passing_marks').value;

    // Validate all required fields
    if (!examType) {
        alert('Please select an exam type');
        return false;
    }
    if (!classId) {
        alert('Please select a class');
        return false;
    }
    if (!moduleId) {
        alert('Please select a module');
        return false;
    }
    if (!lecturerId) {
        alert('Please select a lecturer');
        return false;
    }
    if (!preferredDate) {
        alert('Please select a preferred date');
        return false;
    }
    if (!durationMinutes || durationMinutes < 30) {
        alert('Duration must be at least 30 minutes');
        return false;
    }
    if (!totalMarks || totalMarks < 1) {
        alert('Total marks must be greater than 0');
        return false;
    }
    if (!passingMarks || passingMarks < 1) {
        alert('Passing marks must be greater than 0');
        return false;
    }
    if (parseInt(passingMarks) > parseInt(totalMarks)) {
        alert('Passing marks cannot exceed total marks');
        return false;
    }

    return true;
}

// Validate passing marks is not greater than total marks
window.validatePassingMarks = function() {
    const totalMarks = parseInt(document.getElementById('total_marks').value) || 0;
    const passingMarks = parseInt(document.getElementById('passing_marks').value) || 0;
    const hint = document.getElementById('passingMarksHint');
    
    if (passingMarks > totalMarks) {
        document.getElementById('passing_marks').value = totalMarks;
        hint.innerHTML = '<span class="text-danger">⚠️ Cannot exceed total marks. Adjusted to ' + totalMarks + '</span>';
    } else if (passingMarks > 0) {
        const percentage = Math.round((passingMarks / totalMarks) * 100);
        hint.innerHTML = '✓ Pass percentage: ' + percentage + '%';
    }
}

// Modal instance
var newExamRequestModal = null;

// Initialize modal on page load
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('newExamRequestModal');

    if (modalEl) {
        // Create modal instance with proper options
        newExamRequestModal = new bootstrap.Modal(modalEl, {
            backdrop: 'static',
            keyboard: false
        });

        // Reset form when modal is hidden
        modalEl.addEventListener('hidden.bs.modal', function() {
            const form = modalEl.querySelector('form');
            if (form) {
                form.reset();
                // Reset all form fields to defaults
                document.getElementById('exam_type').value = '';
                document.getElementById('class_id').value = '';
                document.getElementById('preferred_date').value = '';
                document.getElementById('duration_minutes').value = '120';
                document.getElementById('total_marks').value = '100';
                document.getElementById('passing_marks').value = '50';
                document.getElementById('instructions').value = '';
                document.getElementById('passingMarksHint').innerHTML = 'Must be ≤ total marks';
            }
        });
    }
});

window.confirmCancelRequest = function(requestId, moduleCode) {
    if (confirm('Are you sure you want to cancel the exam request for "' + moduleCode + '"?')) {
        document.getElementById('cancelRequestId').value = requestId;
        document.getElementById('cancelRequestForm').action = 'examinations.php?action=cancel_request&tab=requests';
        document.getElementById('cancelRequestForm').submit();
    }
}

// Enhanced exam modal data update functions
window.updateExamModalData = function() {
    const classId = document.getElementById('class_id').value;
    
    if (!classId) {
        resetExamModalData();
        return;
    }
    
    // Show class modules and update available modules
    showClassModules(classId);
    updateModulesForClass(classId);
}

window.showClassModules = function(classId) {
    fetch(`../../api/get-class-modules.php?class_id=${classId}`)
        .then(response => {
            if (!response.ok) throw new Error(`API returned ${response.status}`);
            return response.json();
        })
        .then(data => {
            const infoDiv = document.getElementById('class_modules_info');
            if (data.success && data.modules && data.modules.length > 0) {
                const modulesList = data.modules.map(m => 
                    `${m.code} - ${m.name} (${m.lecturer_name})`
                ).join(', ');
                infoDiv.innerHTML = `
                    <small class="text-info">
                        <i class="fas fa-info-circle"></i> 
                        Currently assigned: ${modulesList}
                    </small>
                `;
            } else {
                infoDiv.innerHTML = `
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i> 
                        No modules currently assigned to this class
                    </small>
                `;
            }
        })
        .catch(error => {
            console.error('Error fetching class modules:', error);
            document.getElementById('class_modules_info').innerHTML = '';
        });
}

window.updateModulesForClass = function(classId) {
    // Update modules dropdown based on selected class
    fetch(`../../api/get-department-modules.php?class_id=${classId}`)
        .then(response => {
            if (!response.ok) throw new Error(`API returned ${response.status}`);
            return response.json();
        })
        .then(data => {
            const moduleSelect = document.getElementById('module_id');
            moduleSelect.innerHTML = '<option value="">-- Select Module --</option>';
            
            if (data.success && data.modules && data.modules.length > 0) {
                data.modules.forEach(module => {
                    const classModuleOption = document.createElement('option');
                    classModuleOption.value = module.id;
                    classModuleOption.textContent = module.code + ' - ' + module.name;
                    moduleSelect.appendChild(classModuleOption);
                });
            } else {
                moduleSelect.innerHTML = '<option disabled>No modules available for this class</option>';
            }
        })
        .catch(error => {
            console.error('Error fetching modules:', error);
        });
}

window.updateLecturersForModule = function() {
    const moduleId = document.getElementById('module_id').value;
    const classId = document.getElementById('class_id').value;
    
    if (!moduleId) {
        resetLecturers();
        return;
    }
    
    // Show module info and update lecturers
    showModuleInfo(moduleId);
    updateLecturersForModuleClass(moduleId, classId);
}

window.showModuleInfo = function(moduleId) {
    fetch(`../../api/get-module-info.php?module_id=${moduleId}`)
        .then(response => {
            if (!response.ok) throw new Error(`API returned ${response.status}`);
            return response.json();
        })
        .then(data => {
            const infoDiv = document.getElementById('module_info');
            if (data.success && data.module) {
                infoDiv.innerHTML = `
                    <small class="text-info">
                        <i class="fas fa-book"></i> 
                        Credits: ${data.module.credits || 'N/A'} | 
                        Semester: ${data.module.semester || 'N/A'}
                    </small>
                `;
            }
        })
        .catch(error => {
            console.error('Error fetching module info:', error);
        });
}

window.updateLecturersForModuleClass = function(moduleId, classId) {
    // Get lecturers who can teach this module for this class
    fetch(`../../api/get-module-lecturers.php?module_id=${moduleId}&class_id=${classId}`)
        .then(response => {
            if (!response.ok) throw new Error(`API returned ${response.status}`);
            return response.json();
        })
        .then(data => {
            const lecturerSelect = document.getElementById('lecturer_id');
            lecturerSelect.innerHTML = '<option value="">-- Select Lecturer --</option>';
            
            if (data.success && data.lecturers && data.lecturers.length > 0) {
                data.lecturers.forEach(lecturer => {
                    const moduleLecturerOption = document.createElement('option');
                    moduleLecturerOption.value = lecturer.id;
                    moduleLecturerOption.textContent = lecturer.name;
                    if (lecturer.current_load) {
                        moduleLecturerOption.textContent += ` (${lecturer.current_load})`;
                    }
                    lecturerSelect.appendChild(moduleLecturerOption);
                });
            } else {
                lecturerSelect.innerHTML = '<option disabled>No lecturers available for this module</option>';
            }
        })
        .catch(error => {
            console.error('Error fetching lecturers:', error);
        });
}

window.showLecturerInfo = function(lecturerId) {
    fetch(`../../api/get-lecturer-modules.php?lecturer_id=${lecturerId}`)
        .then(response => {
            if (!response.ok) throw new Error(`API returned ${response.status}`);
            return response.json();
        })
        .then(data => {
            const infoDiv = document.getElementById('lecturer_info');
            if (data.success && data.modules) {
                const modulesList = data.modules.map(m => 
                    `${m.code} - ${m.name}`
                ).join(', ');
                infoDiv.innerHTML = `
                    <small class="text-info">
                        <i class="fas fa-user"></i> 
                        Currently teaching (${data.modules.length}/3): ${modulesList}
                    </small>
                `;
            }
        })
        .catch(error => {
            console.error('Error fetching lecturer info:', error);
        });
}

window.resetExamModalData = function() {
    document.getElementById('class_modules_info').innerHTML = '';
    document.getElementById('module_info').innerHTML = '';
    document.getElementById('lecturer_info').innerHTML = '';
    resetModulesAndLecturers();
}

window.resetModulesAndLecturers = function() {
    // Reset modules to all department modules
    const moduleSelect = document.getElementById('module_id');
    moduleSelect.innerHTML = '<option value="">-- Select Module --</option>';
    <?php if (!empty($modules) && is_array($modules)): ?>
        <?php foreach ($modules as $module): ?>
        {
            const resetModuleOption = document.createElement('option');
            resetModuleOption.value = "<?php echo $module['id']; ?>";
            resetModuleOption.textContent = "<?php echo htmlspecialchars($module['code'] . ' - ' . $module['name']); ?>";
            moduleSelect.appendChild(resetModuleOption);
        }
        <?php endforeach; ?>
    <?php else: ?>
        moduleSelect.innerHTML = '<option disabled>No modules available</option>';
    <?php endif; ?>
    
    // Reset lecturers to all department lecturers
    resetLecturers();
}

window.resetLecturers = function() {
    const lecturerSelect = document.getElementById('lecturer_id');
    lecturerSelect.innerHTML = '<option value="">-- Select Lecturer --</option>';
    <?php if (!empty($lecturers) && is_array($lecturers)): ?>
        <?php foreach ($lecturers as $lecturer): ?>
        {
            const resetLecturerOption = document.createElement('option');
            resetLecturerOption.value = "<?php echo $lecturer['id']; ?>";
            resetLecturerOption.textContent = "<?php echo htmlspecialchars($lecturer['name']); ?>";
            lecturerSelect.appendChild(resetLecturerOption);
        }
        <?php endforeach; ?>
    <?php else: ?>
        lecturerSelect.innerHTML = '<option disabled>No lecturers available</option>';
    <?php endif; ?>
    
    document.getElementById('lecturer_info').innerHTML = '';
}

// Global functions - must be outside DOMContentLoaded for onclick handlers to work
window.viewExamRequest = function(requestId) {
    console.log('viewExamRequest called with ID:', requestId);
    
    // Fetch request data and show in modal
    fetch(`../../api/get-exam-request.php?id=${requestId}`)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) throw new Error(`API returned ${response.status}`);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                populateViewModal(data.request);
                // Show view modal (reuse new modal with different title and readonly fields)
                const modal = new bootstrap.Modal(document.getElementById('newExamRequestModal'));
                document.querySelector('#newExamRequestModal .modal-title').innerHTML = '<i class="fas fa-eye"></i> View Exam Request';
                document.querySelector('#newExamRequestModal form').action = '#';
                
                // Make all fields readonly
                const form = document.querySelector('#newExamRequestModal form');
                const inputs = form.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    input.setAttribute('readonly', true);
                    input.setAttribute('disabled', true);
                });
                
                // Hide submit buttons and show close button only
                const modalFooter = document.querySelector('#newExamRequestModal .modal-footer');
                modalFooter.innerHTML = '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>';
                
                modal.show();
            } else {
                alert('Error: ' + (data.message || 'Could not load request data'));
            }
        })
        .catch(error => {
            console.error('Error loading request data:', error);
            alert('Error loading request data: ' + error.message);
        });
};

// Populate view modal with request data (readonly)
window.populateViewModal = function(request) {
    document.getElementById('exam_type').value = request.exam_type || '';
    document.getElementById('class_id').value = request.class_id || '';
    document.getElementById('module_id').value = request.module_id || '';
    document.getElementById('lecturer_id').value = request.lecturer_id || '';
    document.getElementById('preferred_date').value = request.preferred_date || '';
    document.getElementById('duration_minutes').value = request.duration_minutes || '';
    document.getElementById('total_marks').value = request.total_marks || '';
    document.getElementById('passing_marks').value = request.passing_marks || '';
    document.getElementById('instructions').value = request.instructions || '';
    
    // Update dependent fields
    updateExamModalData();
};

// Edit exam request function
window.editExamRequest = function(requestId) {
    console.log('editExamRequest called with ID:', requestId);
    
    // Fetch request data and populate edit modal
    fetch(`../../api/get-exam-request.php?id=${requestId}`)
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                populateEditModal(data.request);
                // Show edit modal (reuse new modal with different title)
                const modal = new bootstrap.Modal(document.getElementById('newExamRequestModal'));
                document.querySelector('#newExamRequestModal .modal-title').innerHTML = '<i class="fas fa-edit"></i> Edit Exam Request';
                document.querySelector('#newExamRequestModal form').action = `examinations.php?action=update_request&tab=requests&id=${requestId}`;
                
                // Make all fields editable
                const form = document.querySelector('#newExamRequestModal form');
                const inputs = form.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    input.removeAttribute('readonly');
                    input.removeAttribute('disabled');
                });
                
                // Restore modal footer with submit buttons
                const modalFooter = document.querySelector('#newExamRequestModal .modal-footer');
                modalFooter.innerHTML = `
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Request
                    </button>
                `;
                
                modal.show();
            } else {
                alert('Error: ' + (data.message || 'Could not load request data'));
            }
        })
        .catch(error => {
            console.error('Error loading request data:', error);
            alert('Error loading request data: ' + error.message);
        });
};

// Populate edit modal with request data
window.populateEditModal = function(request) {
    document.getElementById('exam_type').value = request.exam_type || '';
    document.getElementById('class_id').value = request.class_id || '';
    document.getElementById('module_id').value = request.module_id || '';
    document.getElementById('lecturer_id').value = request.lecturer_id || '';
    document.getElementById('preferred_date').value = request.preferred_date || '';
    document.getElementById('duration_minutes').value = request.duration_minutes || '';
    document.getElementById('total_marks').value = request.total_marks || '';
    document.getElementById('passing_marks').value = request.passing_marks || '';
    document.getElementById('instructions').value = request.instructions || '';
    
    // Update dependent fields
    updateExamModalData();
};

// Confirm delete request function
window.confirmDeleteRequest = function(requestId, moduleCode) {
    console.log('confirmDeleteRequest called with ID:', requestId, 'Module:', moduleCode);
    
    if (confirm(`Are you sure you want to delete the exam request for ${moduleCode}?\n\nThis action cannot be undone.`)) {
        console.log('User confirmed deletion');
        
        // Create and submit form
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'examinations.php?tab=requests';
        form.style.display = 'none';
        
        const requestIdInput = document.createElement('input');
        requestIdInput.type = 'hidden';
        requestIdInput.name = 'request_id';
        requestIdInput.value = requestId;
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_request';
        
        form.appendChild(requestIdInput);
        form.appendChild(actionInput);
        document.body.appendChild(form);
        
        console.log('Submitting delete form');
        form.submit();
    } else {
        console.log('User cancelled deletion');
    }
};

// Add event listener for lecturer selection
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, JavaScript is working');
    
    // Test button functionality
    const testButtons = document.querySelectorAll('button[onclick*="editExamRequest"], button[onclick*="confirmDeleteRequest"], button[onclick*="viewExamRequest"]');
    console.log('Found edit/delete/view buttons:', testButtons.length);
    
    const lecturerSelect = document.getElementById('lecturer_id');
    if (lecturerSelect) {
        lecturerSelect.addEventListener('change', function() {
            const lecturerId = this.value;
            if (lecturerId) {
                showLecturerInfo(lecturerId);
            } else {
                document.getElementById('lecturer_info').innerHTML = '';
            }
        });
    }
    
    // Reset modal when it's closed
    const modal = document.getElementById('newExamRequestModal');
    if (modal) {
        modal.addEventListener('hidden.bs.modal', function () {
            // Reset form
            document.getElementById('examRequestForm').reset();
            
            // Reset title and action
            document.querySelector('#newExamRequestModal .modal-title').innerHTML = '<i class="fas fa-clipboard-list"></i> New Exam Request';
            document.querySelector('#newExamRequestModal form').action = 'examinations.php?action=request';
            
            // Make all fields editable again
            const form = document.querySelector('#newExamRequestModal form');
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.removeAttribute('readonly');
                input.removeAttribute('disabled');
            });
            
            // Restore modal footer with original submit buttons
            const modalFooter = document.querySelector('#newExamRequestModal .modal-footer');
            modalFooter.innerHTML = `
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Request
                </button>
            `;
            
            // Reset dependent fields
            resetExamModalData();
        });
    }
    
    // Test authentication on page load
    fetch('../../api/test-auth.php')
        .then(response => response.json())
        .then(data => {
            console.log('Auth test result:', data);
        })
        .catch(error => {
            console.error('Auth test error:', error);
        });
});
</script>

<?php require_once '../includes/footer.php'; ?>


